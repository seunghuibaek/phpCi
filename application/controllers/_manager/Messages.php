<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 관리자 > 쪽지: 운영자가 회원 한 명에게 보내고, 보낸 내역·읽음 여부 확인. (회원끼리 주고받은 쪽지는 열람하지 않음) */
class Messages extends Manager_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('message_model');
    }

    public function index()
    {
        $ready = $this->message_model->ready();
        $total = $ready ? $this->message_model->admin_total() : 0;
        $pages = max(1, (int) ceil($total / Message_model::PER_PAGE));
        $page = min($pages, max(1, (int) $this->input->get('page')));
        $id = (int) $this->input->get('to');
        $this->render('_manager/messages', array(
            'ready' => $ready, 'rows' => $ready ? $this->message_model->admin_sent($page) : array(), 'page' => $page, 'pages' => $pages,
            'to' => $id > 0 ? $this->db->select('id, nickname')->get_where('members', array('id' => $id, 'status' => 'active'))->row_array() : NULL,
            'nick' => (string) $this->session->flashdata('to_nick'), 'body' => (string) $this->session->flashdata('draft'),
        ), '쪽지');
    }

    public function send()
    {
        if ($this->input->method() !== 'post' || ! $this->message_model->ready()) redirect('_manager/messages');
        $id = (int) $this->input->post('to_id');
        $nick = trim((string) $this->input->post('nickname'));
        $body = trim(str_replace(array("\r\n", "\r"), "\n", (string) $this->input->post('body')));
        $where = $id > 0 ? array('id' => $id) : array('nickname' => $nick);
        $to = ($id > 0 || $nick !== '') ? $this->db->select('id, nickname')->get_where('members', $where + array('status' => 'active'))->row_array() : NULL;

        $err = ! $to ? '활동 중인 회원을 찾을 수 없습니다.'
            : ($body === '' ? '내용을 입력하세요.' : (mb_strlen($body) > Message_model::BODY_MAX ? '내용은 ' . Message_model::BODY_MAX . '자 이내입니다.' : ''));
        if ($err !== '') {
            $this->flash_err($err);
            $this->session->set_flashdata('to_nick', $nick);
            $this->session->set_flashdata('draft', $body);
            redirect('_manager/messages' . ($id > 0 ? '?to=' . $id : ''));
        }
        $this->message_model->send(0, $to['id'], $body);
        $this->flash_ok('「' . $to['nickname'] . '」 회원에게 쪽지를 보냈습니다.');
        redirect('_manager/messages');
    }
}
