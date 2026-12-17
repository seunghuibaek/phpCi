<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 방문 통계의 '화면 열림' 신호 받기 (POST /seen). 세션·회원 확인 없이 가볍게 처리 */
class Seen extends CI_Controller
{
    public function index()
    {
        $this->output->set_header('Cache-Control: no-store')->set_header('X-Robots-Tag: noindex, nofollow');
        if (strtoupper($this->input->method()) !== 'POST') return $this->output->set_status_header(405);
        db_guard(TRUE);
        $this->load->library(array('settings', 'visit_logger'));
        $this->visit_logger->confirm($this->input->post('t'));
        $this->output->set_status_header(204);
    }
}
