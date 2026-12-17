<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 수집된 영화·축제 데이터 확인 및 축제 숨김 처리 */
class Data extends Manager_Controller
{
    const PER_PAGE = 30;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('movie_model', 'place_model'));
    }

    public function index()
    {
        $q = trim((string) $this->input->get('q'));
        $page = max(1, (int) $this->input->get('page'));
        $total = $this->place_model->admin_festival_count($q);
        $this->render('_manager/data', array(
            'movies' => $this->movie_model->latest_rows(), 'regions' => $this->place_model->region_map(),
            'fests' => $this->place_model->admin_festivals(self::PER_PAGE, ($page - 1) * self::PER_PAGE, $q),
            'q' => $q, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)), 'total' => $total, 'today' => today_ymd(),
        ), '수집 데이터');
    }

    public function hide($id = '')
    {
        if ($this->input->method() === 'post') $this->place_model->toggle_hidden($id);
        redirect($this->input->server('HTTP_REFERER') ? $this->input->server('HTTP_REFERER') : '_manager/data');
    }
}
