<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 주말 나들이 코스 /course?s[]=f:축제&s[]=p:장소&s[]=s:공연&t=코스이름
 * 축제·관광지 상세의 "코스 만들기"(views/partials/course_builder.php)에서 고른 곳을 순서대로 이어 보여 주고 공유합니다.
 * 조합이 무한하므로 검색엔진 색인 제외(noindex). 고르기·계산은 libraries/Course_builder.php.
 * 회원은 코스를 저장해 마이페이지 > 내 나들이 코스(/mypage/courses)에서 다시 볼 수 있음 (POST /course/save, /course/delete/N · Course_model, sql/migrate_courses.sql).
 * 비회원은 저장 없이 주소(링크) 공유만 가능.
 */
class Course extends Public_Controller
{
    public function index()
    {
        $this->load->library('course_builder');
        $keys = $this->input->get('s');
        if (! is_array($keys)) $keys = explode(',', (string) $keys);
        $stops = $this->course_builder->stops(array_slice($keys, 0, 10));
        $c = $this->course_builder->route($stops, (string) $this->input->get('t'), (string) $this->input->get('d'));   // d: 코스 날짜(토요일 Ymd)
        $names = array_map(function ($s) { return $s['title']; }, $c['stops']);
        $og = '';
        foreach ($c['stops'] as $s) if ($s['img'] !== '') { $og = $s['img']; break; }
        $this->meta = array(
            'description' => truncate_text($c['weekend'] . ' ' . implode(' → ', $names), 150),
            'noindex' => TRUE, 'wide' => TRUE, 'body_class' => 'pg-course',
        );
        if ($og !== '') $this->meta['og_image'] = $og;
        // 저장 상자: 회원이면 저장 버튼, 비회원이면 로그인 안내 (테이블 준비 전이면 숨김)
        $this->load->model('course_model');
        $save = array('ready' => $this->course_model->ready(), 'member' => $this->member !== NULL, 'csrf' => '', 'keys' => array_map(function ($s) { return $s['key']; }, $c['stops']),
            'title' => (string) $this->input->get('t'), 'd' => (string) $this->input->get('d'),
            'login' => site_url('login?next=' . rawurlencode('/' . trim($this->uri->uri_string(), '/') . '?' . (string) $this->input->server('QUERY_STRING'))), 'flash_err' => '');
        if ($this->member !== NULL) {
            $this->ensure_session();
            $save['csrf'] = $this->csrf_token();
            $save['flash_err'] = (string) $this->session->flashdata('err');
        }
        $this->render('course/view', array('c' => $c, 'names' => $names, 'save' => $save));
    }

    /** 코스 화면에서 보낸 값(s[]·t·d)을 다시 코스 경로로 (앞의 / 없이, redirect 용) */
    private function course_path(array $keys, $title, $d)
    {
        $q = array('s' => array_values($keys));
        if ($title !== '') $q['t'] = $title;
        if ($d !== '') $q['d'] = $d;
        return 'course?' . http_build_query($q);
    }

    /** POST /course/save : 회원이 코스를 내 코스로 저장 */
    public function save()
    {
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        if ($this->input->method() !== 'post') redirect('course');
        $keys = $this->input->post('s');
        $keys = is_array($keys) ? array_slice($keys, 0, 10) : array();
        $t = (string) $this->input->post('t');
        $d = (string) $this->input->post('d');
        $back = $this->course_path($keys, $t, $d);
        if ($this->member === NULL) redirect('login?next=' . rawurlencode('/' . $back));
        $this->verify_csrf();
        $fail = function ($msg) use ($back) { $this->session->set_flashdata('err', $msg); redirect($back); };
        $this->load->model('course_model');
        if (! $this->course_model->ready()) return $fail('아직 사용할 수 없는 기능이에요.');
        $this->load->library('course_builder');
        $stops = $this->course_builder->stops($keys);
        if (! $stops) return $fail('저장할 장소를 찾지 못했어요.');
        $c = $this->course_builder->route($stops, $t, $d);
        $names = implode(' → ', array_map(function ($s) { return $s['title']; }, $c['stops']));
        $sat = '';
        if (preg_match('/^\d{8}$/', $d)) { list($pk) = Course_builder::pick_weekend($d); if ($pk === $d) $sat = $d; }
        list($state) = $this->course_model->save($this->member['id'], mb_substr($c['title'], 0, 60), implode(',', array_map(function ($s) { return $s['key']; }, $stops)), $sat, mb_substr($names, 0, 400));
        if ($state === 'full') return $fail('코스는 ' . Course_model::MAX_PER_MEMBER . '개까지 저장할 수 있어요. 마이페이지에서 안 쓰는 코스를 지워 주세요.');
        $this->session->set_flashdata('ok', $state === 'new' ? '내 나들이 코스에 저장했어요.' : '이미 저장한 코스라서 이름만 새로 고쳤어요.');
        redirect('mypage/courses');
    }

    /** GET /mypage/courses : 내 나들이 코스 목록 */
    public function mine()
    {
        $this->require_login();
        $this->ensure_session();
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->load->model('course_model');
        $ready = $this->course_model->ready();
        $this->render('member/courses', array(
            'ready' => $ready, 'rows' => $ready ? $this->course_model->list_of($this->member['id']) : array(), 'csrf' => $this->csrf_token(),
            'flash_ok' => $this->session->flashdata('ok'), 'flash_err' => $this->session->flashdata('err'),
        ));
    }

    /** POST /course/delete/N : 내가 저장한 코스 삭제 */
    public function delete($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage/courses');
        $this->verify_csrf();
        $this->load->model('course_model');
        $this->session->set_flashdata('ok', $this->course_model->delete($this->member['id'], (int) $id) ? '코스를 지웠어요.' : '지울 코스를 찾지 못했어요.');
        redirect('mypage/courses');
    }
}
