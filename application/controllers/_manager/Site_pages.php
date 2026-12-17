<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 소개 / 개인정보처리방침 편집 */
class Site_pages extends Manager_Controller
{
    public function index()
    {
        $this->render('_manager/pages', array('pages' => $this->db->get('pages')->result_array()), '안내 페이지');
    }

    public function save()
    {
        if ($this->input->method() !== 'post') redirect('_manager/site_pages');
        $slug = (string) $this->input->post('slug');
        if (! $this->db->get_where('pages', array('slug' => $slug))->row_array()) show_404();
        $this->db->update('pages', array('content' => (string) $this->input->post('content'), 'updated_at' => date('Y-m-d H:i:s')), array('slug' => $slug));
        $this->flash_ok('저장했습니다.');
        redirect('_manager/site_pages');
    }
}
