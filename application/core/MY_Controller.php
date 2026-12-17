<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 공개 사이트 공통 컨트롤러: 방문 기록, 레이아웃 렌더링
 */
class Public_Controller extends CI_Controller
{
    protected $meta = array();
    /** 로그인한 회원 행 또는 NULL (세션 쿠키가 있을 때만 확인하므로 일반 방문자·봇은 세션을 만들지 않음) */
    protected $member = NULL;

    public function __construct()
    {
        parent::__construct();
        db_guard();   // DB 가 끊겼으면 503 안내 (app_helper)
        $this->load->library(array('settings', 'visit_logger'));
        $this->visit_logger->log();
        // 세션 쿠키나 '로그인 유지' 쿠키가 있는 방문자만 회원 확인 (일반 방문자·검색봇은 세션을 만들지 않음)
        $has_session = (string) $this->input->cookie(config_item('sess_cookie_name')) !== '';
        $has_remember = (string) $this->input->cookie('bs_rm') !== '';
        if ($has_session || $has_remember) {
            $this->load->library(array('session', 'member_auth'));
            $this->member = $this->member_auth->current();
            if ($this->member === NULL && $has_remember) $this->member = $this->member_auth->login_from_cookie();
            if ($this->member !== NULL) $this->mark_visit();
        }
    }

    /** 데일리 체크리스트 출석: 로그인한 회원이 그날 처음 연 화면에서 한 번 (세션에 날짜를 적어 두어 매 요청마다 쓰지 않음) */
    private function mark_visit()
    {
        $today = date('Y-m-d');
        if ($this->session->userdata('daily_seen') === $today) return;
        $this->load->model('daily_model');
        if (! $this->daily_model->ready()) return;   // sql/migrate_daily.sql 실행 전
        $this->daily_model->mark($this->member['id'], 'visit');
        $this->session->set_userdata('daily_seen', $today);
    }

    /** 데일리 체크리스트 기록 (로그인한 회원만). $what: fortune 등, Daily_model::mark 참고 */
    protected function mark_daily($what)
    {
        if ($this->member === NULL) return;
        $this->load->model('daily_model');
        $this->daily_model->mark($this->member['id'], $what);
    }

    // ------------------------------------------------------------ 회원 기능 공통 (CSRF / 로그인 확인 / 세션)
    /** 세션은 필요할 때만 시작 (일반 방문자·봇에게 세션을 만들지 않기 위해) */
    protected function ensure_session()
    {
        if (! isset($this->session)) $this->load->library('session');
        if (! isset($this->member_auth)) $this->load->library('member_auth');
    }

    protected function csrf_token()
    {
        $this->ensure_session();
        $t = $this->session->userdata('mcsrf');
        if (empty($t)) {
            $t = bin2hex(random_bytes(16));
            $this->session->set_userdata('mcsrf', $t);
        }
        return $t;
    }

    /** POST 의 csrf_token 필드 또는 X-CSRF-Token 헤더 확인. $json 이면 JSON 으로 응답 */
    protected function verify_csrf($json = FALSE)
    {
        $this->ensure_session();
        $sent = (string) $this->input->post('csrf_token');
        if ($sent === '') $sent = (string) $this->input->get_request_header('X-CSRF-Token');
        $t = (string) $this->session->userdata('mcsrf');
        if ($t === '' || $sent === '' || ! hash_equals($t, $sent)) {
            if ($json) {
                $this->output->set_status_header(403)->set_content_type('application/json', 'utf-8')
                    ->set_output(json_encode(array('ok' => FALSE, 'message' => '보안 토큰이 만료되었습니다. 새로고침한 뒤 다시 시도해 주세요.'), JSON_UNESCAPED_UNICODE));
                $this->output->_display();
                exit;
            }
            show_error('보안 토큰이 올바르지 않습니다. 이전 화면으로 돌아가 새로고침한 뒤 다시 시도하세요.', 403);
        }
    }

    /** 로그인 후 돌아갈 주소: 이 사이트 안의 경로만 허용 (오픈 리다이렉트 방지). 반환값은 앞의 / 를 뺀 경로 */
    protected function safe_next($n, $default = 'mypage')
    {
        $n = (string) $n;
        if ($n === '' || $n[0] !== '/' || strpos($n, '//') === 0 || strpos($n, '\\') !== FALSE || preg_match('/[\x00-\x1f]/', $n)) return $default;
        return ltrim($n, '/');
    }

    protected function require_login()
    {
        if ($this->member === NULL) {
            $qs = $this->input->method() === 'get' ? (string) $this->input->server('QUERY_STRING') : '';   // ?place=… 같은 값이 로그인 뒤에도 남도록
            redirect('login?next=' . rawurlencode('/' . trim($this->uri->uri_string(), '/') . ($qs !== '' ? '?' . $qs : '')));
        }
    }

    /**
     * ☆ 찜하기 버튼 상태 (views/partials/save_btn.php 에 넘김). $type: show | festival
     * 비회원은 csrf 가 빈 값이라 버튼이 로그인 링크가 됨. member_saves 테이블이 없으면 ready=FALSE 로 버튼을 숨김.
     */
    protected function save_state($type, $id)
    {
        $this->load->model('save_model');
        $here = '/' . trim($this->uri->uri_string(), '/');
        $st = array('ready' => $this->save_model->ready(), 'saved' => FALSE, 'csrf' => '', 'type' => (string) $type, 'id' => (string) $id,
            'next' => $here, 'login' => site_url('login?next=' . rawurlencode($here)));
        if ($st['ready'] && $this->member !== NULL) {
            $st['saved'] = $this->save_model->is_saved($this->member['id'], $type, $id);
            $st['csrf'] = $this->csrf_token();
        }
        return $st;
    }

    /** 검색봇·크롤러 요청인지 (외부 API 를 즉시 부르지 않게 할 때 씀: 공연 상세, 관광지 날씨) */
    protected function is_bot_request()
    {
        $this->load->library('visit_logger');
        return $this->visit_logger->is_bot((string) $this->input->user_agent());
    }

    /**
     * 레이아웃(헤더/푸터)과 함께 뷰를 출력
     * $this->meta 로 title, description, canonical, noindex, wide, body_class 지정
     */
    protected function render($view, $data = array())
    {
        $meta = array_merge(array(
            'description' => '사주·운세, 영화, 여행 정보와 무료 심리테스트, 로또 번호 조합기, 퍼즐·아케이드·보드게임을 즐기는 오늘.',
            'canonical'   => '',
            'noindex'     => FALSE,
            'wide'        => FALSE,
            'body_class'  => '',
            'og_image'    => '',
        ), $this->meta);
        $meta['member'] = $this->member;
        $meta['logout_csrf'] = $this->member !== NULL ? $this->csrf_token() : '';   // 헤더의 로그아웃 버튼용
        $this->load->library('member_icon');
        $this->member_icon->auto_approve();   // 대기 48시간이 지난 아이콘 자동 허용 (10분에 한 번만 확인)
        $this->load->library('updater');
        $meta['tick'] = $this->updater->is_due();
        $meta['adsense'] = $this->settings->get('adsense_head', '');
        $meta['kakao_js'] = $this->settings->api_key('KAKAO_JS_KEY');   // 카카오톡 공유 버튼용 (없으면 버튼 숨김)
        $meta['kakao_map'] = $this->settings->api_key('KAKAO_MAP_KEY');  // 페이지 안 카카오맵 전용 (없으면 지도도 공유 키 사용)
        $meta['seen'] = $this->visit_logger->token();   // 화면 열림 확인용 (방문 통계)
        // 놀이터 화면은 본문 맨 아래에 쿠팡 배너 (layout/footer). 다른 화면은 각 상세 뷰에서 넣음
        $meta['play_ad'] = in_array(strtolower($this->router->fetch_class()), array('play', 'arcade', 'quiz', 'lotto', 'saju', 'tarot', 'today', 'week', 'newyear'), TRUE);
        $this->load->view('layout/header', $meta);
        $this->load->view($view, $data);
        $this->load->view('layout/footer', $meta);
    }
}

/**
 * 관리자 공통 컨트롤러: 로그인 확인, CSRF, 레이아웃
 */
class Manager_Controller extends CI_Controller
{
    protected $admin = NULL;
    /** 로그인 없이 접근 가능한 메서드 이름 */
    protected $public_methods = array();

    public function __construct()
    {
        parent::__construct();
        db_guard();
        $this->output->set_header('X-Robots-Tag: noindex, nofollow, noarchive');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->load->library(array('session', 'settings', 'admin_auth'));
        $this->load->helper('manager');

        $method = $this->router->fetch_method();
        $this->admin = $this->admin_auth->current();
        if ($this->admin === NULL && ! in_array($method, $this->public_methods, TRUE)) {
            redirect('_manager/auth/login');
        }
        // 운영자 브라우저의 방문은 통계에서 제외 (1년, 관리자 화면을 열 때마다 갱신)
        if ($this->admin !== NULL) {
            $this->load->library('visit_logger');
            $this->input->set_cookie(Visit_logger::SKIP_COOKIE, '1', 31536000);
        }
        if ($this->input->method() === 'post') {
            $this->verify_csrf();
        }
    }

    protected function csrf_token()
    {
        $t = $this->session->userdata('csrf');
        if (empty($t)) {
            $t = bin2hex(random_bytes(16));
            $this->session->set_userdata('csrf', $t);
        }
        return $t;
    }

    protected function verify_csrf()
    {
        $sent = $this->input->post('csrf_token');
        if ($sent === NULL || $sent === '') {
            $sent = $this->input->get_request_header('X-CSRF-Token');
        }
        $t = $this->session->userdata('csrf');
        if (empty($t) || empty($sent) || ! hash_equals($t, (string) $sent)) {
            if ($this->input->is_ajax_request()) {
                $this->json(array('ok' => FALSE, 'message' => '보안 토큰이 만료되었습니다. 새로고침 후 다시 시도하세요.'), 403);
            }
            show_error('보안 토큰이 올바르지 않습니다. 이전 화면으로 돌아가 새로고침한 뒤 다시 시도하세요.', 403);
        }
    }

    protected function render($view, $data = array(), $title = '')
    {
        $data['admin'] = $this->admin;
        $data['csrf'] = $this->csrf_token();
        $data['page_title'] = $title;
        $data['flash_ok'] = $this->session->flashdata('ok');
        $data['flash_err'] = $this->session->flashdata('err');
        $data['active'] = $this->router->fetch_class();
        $this->load->view('_manager/layout_header', $data);
        $this->load->view($view, $data);
        $this->load->view('_manager/layout_footer', $data);
    }

    protected function json($data, $status = 200)
    {
        $this->output->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->output->_display();
        exit;
    }

    protected function flash_ok($msg) { $this->session->set_flashdata('ok', $msg); }
    protected function flash_err($msg) { $this->session->set_flashdata('err', $msg); }
}
