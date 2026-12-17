<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 찜한 일정 (공연·축제)
 *  - POST /saved/toggle : 찜 ↔ 해제 (fetch 면 JSON, 아니면 원래 화면으로 돌아감)
 *  - GET  /mypage/saved : 내 찜 목록 (진행 중 / 시작 전 / 끝남)
 *  - POST /saved/clear  : 끝난 일정 정리
 * 데이터: Save_model (member_saves, sql/migrate_saves.sql). 회원 전용, 모두 noindex.
 */
class Saves extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('save_model');
        $this->meta['noindex'] = TRUE;
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
    }

    private function json($data, $status = 200)
    {
        $this->output->set_status_header($status)->set_header('Cache-Control: no-store')
            ->set_content_type('application/json', 'utf-8')->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /** 돌아갈 주소: 이 사이트 안의 경로만 (/show/PF123 같은), 아니면 찜 목록 */
    private function back($next)
    {
        $next = (string) $next;
        return (preg_match('~^/[A-Za-z0-9/_\-]{0,120}$~', $next) && strpos($next, '//') === FALSE) ? ltrim($next, '/') : 'mypage/saved';
    }

    public function toggle()
    {
        if ($this->input->method() !== 'post') redirect('mypage/saved');
        $ajax = $this->input->get_request_header('X-Requested-With') === 'fetch';
        $back = $this->back($this->input->post('next'));
        if ($this->member === NULL) {
            if ($ajax) return $this->json(array('ok' => FALSE, 'login' => site_url('login?next=' . rawurlencode('/' . $back)), 'message' => '로그인하면 찜할 수 있어요.'), 401);
            redirect('login?next=' . rawurlencode('/' . $back));
        }
        $this->verify_csrf($ajax);
        $fail = function ($msg, $code) use ($ajax, $back) {
            if ($ajax) return $this->json(array('ok' => FALSE, 'message' => $msg), $code);
            $this->session->set_flashdata('err', $msg);
            redirect($back);
        };
        if (! $this->save_model->ready()) return $fail('아직 사용할 수 없는 기능이에요.', 404);
        $type = (string) $this->input->post('type');
        $id = (string) $this->input->post('id');
        if (! in_array($type, Save_model::TYPES, TRUE) || ! preg_match('/^[0-9A-Za-z]{1,40}$/', $id)) return $fail('잘못된 요청이에요.', 400);
        // 찜할 때는 실제로 있는 공연·축제인지 확인 (해제는 정리된 일정도 가능)
        if (! $this->save_model->is_saved($this->member['id'], $type, $id)) {
            if ($type === 'show') {
                $this->load->model('show_model');
                $ok = $this->db->table_exists('shows') && $this->show_model->find($id);
            } else {
                $this->load->model('place_model');
                $p = $this->place_model->find($id);
                $ok = $p && $p['kind'] === 'festival';
            }
            if (! $ok) return $fail('찾을 수 없는 일정이에요.', 404);
        }
        $on = $this->save_model->toggle($this->member['id'], $type, $id);
        if ($on === NULL) return $fail('찜은 ' . Save_model::MAX_PER_MEMBER . '개까지 할 수 있어요. 끝난 일정을 정리해 주세요.', 409);
        $msg = $on ? '찜했어요. 마이페이지 > 찜한 일정에서 모아 볼 수 있어요.' : '찜을 해제했어요.';
        if ($ajax) return $this->json(array('ok' => TRUE, 'saved' => $on, 'message' => $msg));
        $this->session->set_flashdata('ok', $msg);
        redirect($back);
    }

    public function index()
    {
        $this->require_login();
        $this->ensure_session();
        $ready = $this->save_model->ready();
        $this->meta['wide'] = TRUE;
        $this->meta['body_class'] = 'pg-member pg-saved';
        $this->load->model('place_model');
        $this->render('member/saved', array(
            'ready' => $ready, 'items' => $ready ? $this->save_model->items($this->member['id']) : NULL,
            'regions' => $this->place_model->region_map(), 'today' => today_ymd(), 'csrf' => $this->csrf_token(),
            'flash_ok' => $this->session->flashdata('ok'), 'flash_err' => $this->session->flashdata('err'),
        ));
    }

    public function clear()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage/saved');
        $this->verify_csrf();
        $n = $this->save_model->clear_ended($this->member['id']);
        $this->session->set_flashdata('ok', $n ? "끝난 일정 {$n}개를 정리했어요." : '정리할 끝난 일정이 없어요.');
        redirect('mypage/saved');
    }
}
