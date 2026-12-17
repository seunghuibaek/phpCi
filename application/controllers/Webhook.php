<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 외부 서비스가 호출하는 웹훅 (로그인 세션·쿠키를 쓰지 않음)
 *
 * 카카오 '연결 해제 웹훅': 사용자가 카카오 쪽(카카오계정 > 연결된 서비스 관리, 계정 탈퇴, 고객센터 등)에서 우리 앱과의 연결을 끊으면
 * 카카오가 GET 또는 POST 로 app_id, user_id, referrer_type 을 보내고, 헤더 'Authorization: KakaoAK {대표 어드민 키}' 로 인증합니다.
 * 우리는 3초 안에 200 으로 답해야 하며(회원이 없거나 처리 중 오류가 나도 200), 인증이 틀린 요청은 처리하지 않습니다.
 * (서비스가 직접 연결 해제 API 를 호출한 경우에는 카카오가 웹훅을 보내지 않습니다.)
 * 등록: 카카오 디벨로퍼스 > 내 애플리케이션 > 웹훅 > 연결 해제 웹훅 에 https://{사이트}/oauth/webhook/kakao
 */
class Webhook extends CI_Controller
{
    /** 카카오가 보내는 referrer_type (그 밖의 값이 와도 '연결이 끊겼다'는 뜻은 같으므로 처리는 함) */
    private static $KAKAO_TYPES = array('ACCOUNT_DELETE', 'FORCED_ACCOUNT_DELETE', 'UNLINK_FROM_ADMIN', 'UNLINK_FROM_APPS', 'INCOMPLETE_SIGN_UP');

    public function __construct()
    {
        parent::__construct();
        db_guard(TRUE);
        $this->load->library('settings');
        $this->output->set_header('Cache-Control: no-store');
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
    }

    private function reply($code)
    {
        $this->output->set_status_header($code)->set_content_type('text/plain', 'utf-8')->set_output('');
    }

    /** 서버 설정에 따라 Authorization 헤더가 들어오는 자리가 다름 */
    private function auth_header()
    {
        foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION') as $k) {
            if (! empty($_SERVER[$k])) return (string) $_SERVER[$k];
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $val) if (strtolower($name) === 'authorization') return (string) $val;
        }
        return '';
    }

    private function param($name)
    {
        $v = $this->input->post($name);
        if ($v === NULL) $v = $this->input->get($name);
        return is_string($v) ? $v : '';
    }

    /** /oauth/webhook/kakao */
    public function kakao()
    {
        $method = strtoupper($this->input->method());
        if ($method !== 'GET' && $method !== 'POST') return $this->reply(405);

        // 1) 카카오가 보낸 요청인지 확인: 대표 어드민 키(+ 설정했다면 앱 ID)
        $key = $this->settings->api_key('OAUTH_KAKAO_ADMIN_KEY');
        if ($key === '') {
            log_message('error', '카카오 연결 해제 웹훅: 대표 어드민 키가 설정되지 않아 요청을 처리하지 못했습니다. (관리자 > 설정 > SNS 로그인)');
            return $this->reply(503);
        }
        if (! hash_equals('KakaoAK ' . $key, $this->auth_header())) {
            log_message('error', '카카오 연결 해제 웹훅: 인증 헤더가 맞지 않는 요청을 거부했습니다.');
            return $this->reply(401);
        }
        $app = $this->settings->api_key('OAUTH_KAKAO_APP_ID');
        if ($app !== '' && ! hash_equals($app, $this->param('app_id'))) {
            log_message('error', '카카오 연결 해제 웹훅: app_id 가 설정과 달라 요청을 거부했습니다.');
            return $this->reply(401);
        }

        // 2) 처리 (인증된 요청이면 회원이 없거나 값이 이상해도 200 으로 답함: 카카오 요구 사항)
        $uid = $this->param('user_id');
        $type = $this->param('referrer_type');
        if (! preg_match('/^[0-9]{1,30}$/', $uid)) {
            log_message('error', '카카오 연결 해제 웹훅: user_id 형식이 올바르지 않아 건너뜁니다.');
            return $this->reply(200);
        }
        try {
            $this->load->library('member_purge');
            $res = $this->member_purge->kakao_unlinked($uid);
            // 개인정보(user_id)는 로그에 남기지 않고 결과만 기록
            log_message('info', '카카오 연결 해제 웹훅 처리: ' . $res . ' (' . (in_array($type, self::$KAKAO_TYPES, TRUE) ? $type : '알 수 없는 유형') . ')');
        } catch (Throwable $e) {
            log_message('error', '카카오 연결 해제 웹훅 처리 중 오류: ' . get_class($e));
        }
        return $this->reply(200);
    }
}
