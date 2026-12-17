<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 404 페이지를 사이트 디자인으로 보여 준다 (routes: 404_override) */
class Errors_page extends Public_Controller
{
    public function index()
    {
        $this->output->set_status_header(404);
        $this->visit_logger->discard();   // 없는 주소는 방문으로 세지 않음
        $this->meta = array('title' => '페이지를 찾을 수 없습니다', 'noindex' => TRUE);
        $this->render('pages/404');
    }
}
