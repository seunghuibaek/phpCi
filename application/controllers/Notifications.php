<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 알림함 (/notifications): 모임 신청·승인·마감, 키워드 알림 등. 로그인한 회원 본인 것만 */
class Notifications extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('notification_model');
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-diary pg-board';
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    public function index()
    {
        $this->require_login();
        if (! $this->notification_model->ready()) show_404();
        $mid = (int) $this->member['id'];
        $this->notification_model->purge_old();
        $this->render('member/notifications', array('rows' => $this->notification_model->lists($mid), 'csrf' => $this->csrf_token()));
    }

    /** 알림을 읽음 처리하고 해당 화면으로 */
    public function go($id = 0)
    {
        $this->require_login();
        $n = $this->notification_model->find($id, $this->member['id']);
        if (! $n) show_404();
        $this->notification_model->mark_read($n['id'], $this->member['id']);
        $u = (string) $n['url'];
        redirect(($u !== '' && strpos($u, '://') === FALSE && $u[0] !== '/') ? $u : 'notifications');
    }

    public function read_all()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('notifications');
        $this->verify_csrf();
        $this->notification_model->mark_all_read($this->member['id']);
        redirect('notifications');
    }
}
