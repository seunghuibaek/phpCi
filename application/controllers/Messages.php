<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 쪽지 (/messages). 로그인한 회원 본인 것만, 모두 noindex.
 *  - /messages        받은 쪽지     /messages/sent    보낸 쪽지
 *  - /messages/view/N 읽기          /messages/write   쓰기 (?to=회원번호)
 *  - POST send | delete/N | block | unblock
 */
class Messages extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('message_model');
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-diary pg-board';
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->require_login();
        if (! $this->message_model->ready()) show_404();
    }

    private function page_data($data)
    {
        return $data + array('csrf' => $this->csrf_token(), 'flash_ok' => $this->session->flashdata('ok'), 'flash_err' => $this->session->flashdata('err'));
    }

    private function post_only()
    {
        if ($this->input->method() !== 'post') redirect('messages');
        $this->verify_csrf();
    }

    private function active_member($id)
    {
        return (int) $id > 0 ? $this->db->select('id, nickname')->get_where('members', array('id' => (int) $id, 'status' => 'active'))->row_array() : NULL;
    }

    public function index() { $this->box('in'); }
    public function sent() { $this->box('out'); }

    private function box($box)
    {
        $mid = (int) $this->member['id'];
        $pages = max(1, (int) ceil($this->message_model->total($mid, $box) / Message_model::PER_PAGE));
        $page = min($pages, max(1, (int) $this->input->get('page')));
        $this->render('member/messages', $this->page_data(array('box' => $box, 'page' => $page, 'pages' => $pages,
            'rows' => $this->message_model->lists($mid, $box, $page), 'blocked' => $this->message_model->blocked_list($mid))));
    }

    public function view($id = 0)
    {
        $mid = (int) $this->member['id'];
        $m = $this->message_model->find($id, $mid);
        if (! $m) show_404();
        $mine = (int) $m['sender_id'] === $mid;
        if (! $mine && $m['read_at'] === NULL) $this->message_model->mark_read($m['id'], $mid);
        $other = (int) ($mine ? $m['receiver_id'] : $m['sender_id']);
        $this->render('member/message_view', $this->page_data(array('m' => $m, 'mine' => $mine, 'other' => $other,
            'other_active' => $other > 0 && ($mine ? $m['receiver_status'] : $m['sender_status']) === 'active',
            'is_blocked' => $other > 0 && $this->message_model->is_blocked($mid, $other))));
    }

    public function write()
    {
        $to = $this->active_member($this->input->get('to'));
        if ($to && (int) $to['id'] === (int) $this->member['id']) $to = NULL;
        $this->render('member/message_write', $this->page_data(array('to' => $to,
            'nick' => (string) $this->session->flashdata('to_nick'), 'body' => (string) $this->session->flashdata('draft'))));
    }

    public function send()
    {
        $this->post_only();
        $mid = (int) $this->member['id'];
        $to_id = (int) $this->input->post('to_id');
        $nick = trim((string) $this->input->post('nickname'));
        $body = trim(str_replace(array("\r\n", "\r"), "\n", (string) $this->input->post('body')));

        $fail = function ($msg) use ($to_id, $nick, $body) {
            $this->session->set_flashdata('err', $msg);
            $this->session->set_flashdata('to_nick', $nick);
            $this->session->set_flashdata('draft', mb_check_encoding($body, 'UTF-8') ? $body : '');
            redirect('messages/write' . ($to_id > 0 ? '?to=' . $to_id : ''));
        };
        if ($to_id > 0) $to = $this->active_member($to_id);
        else $to = $nick !== '' ? $this->db->select('id, nickname')->get_where('members', array('nickname' => $nick, 'status' => 'active'))->row_array() : NULL;

        if (! $to) $fail('받는 회원을 찾을 수 없어요. 닉네임을 확인해 주세요.');
        if ((int) $to['id'] === $mid) $fail('나에게는 쪽지를 보낼 수 없어요.');
        if (! mb_check_encoding($body, 'UTF-8')) $fail('올바르지 않은 문자가 들어 있어요.');
        if ($body === '') $fail('내용을 입력하세요.');
        if (mb_strlen($body) > Message_model::BODY_MAX) $fail('쪽지는 ' . Message_model::BODY_MAX . '자 이내로 써 주세요.');
        if ($this->message_model->is_blocked($mid, $to['id'])) $fail('차단한 회원이에요. 쪽지함에서 차단을 해제한 뒤 보내 주세요.');
        if ($this->message_model->is_blocked($to['id'], $mid)) $fail('이 회원에게는 쪽지를 보낼 수 없어요.');
        if ($this->message_model->seconds_since_last($mid) < Message_model::GAP) $fail('쪽지를 너무 빨리 보내고 있어요. 잠시 뒤에 다시 시도해 주세요.');
        if ($this->message_model->sent_today($mid) >= Message_model::DAILY) $fail('오늘 보낼 수 있는 쪽지 수(' . Message_model::DAILY . '통)를 넘었어요.');

        $this->load->library('content_filter');
        $f = $this->content_filter->filter_text($body);
        $this->message_model->send($mid, $to['id'], $f['text']);
        $this->session->set_flashdata('ok', $to['nickname'] . '님에게 쪽지를 보냈어요.' . ($f['hits'] > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌었어요.' : ''));
        redirect('messages/sent');
    }

    public function delete($id = 0)
    {
        $this->post_only();
        $mid = (int) $this->member['id'];
        $m = $this->message_model->find($id, $mid);
        if (! $m) show_404();
        $this->message_model->remove($m['id'], $mid);
        $this->session->set_flashdata('ok', '쪽지를 삭제했어요.');
        redirect((int) $m['sender_id'] === $mid ? 'messages/sent' : 'messages');
    }

    public function block()
    {
        $this->post_only();
        $other = $this->active_member($this->input->post('member_id'));
        if ($other && (int) $other['id'] !== (int) $this->member['id']) {
            $this->message_model->block($this->member['id'], $other['id']);
            $this->session->set_flashdata('ok', $other['nickname'] . '님을 차단했어요. 이제 이 회원의 쪽지는 받지 않아요.');
        }
        redirect('messages');
    }

    public function unblock()
    {
        $this->post_only();
        $this->message_model->unblock($this->member['id'], $this->input->post('member_id'));
        $this->session->set_flashdata('ok', '차단을 해제했어요.');
        redirect('messages');
    }
}
