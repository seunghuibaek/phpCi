<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends Public_Controller
{
    public function show($slug = '')
    {
        $page = $this->db->get_where('pages', array('slug' => $slug))->row_array();
        if (! $page) show_404();
        $this->render('pages/show', array('page' => $page));
    }
}
