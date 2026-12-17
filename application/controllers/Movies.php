<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Movies extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('movie_model');
    }

    public function index()
    {
        $rows = $this->movie_model->latest_rows();
        $date = $rows ? $rows[0]['target_date'] : '';
        $this->meta = array(
            'description' => '가장 최근 집계된 일별 박스오피스 순위와 관객 수를 매일 오전 6시에 갱신해 보여 드립니다.',
            'body_class' => 'pg-movies',
        );
        $this->render('movies/index', array(
            'rows' => $rows, 'date' => $date,
            'infos' => $this->movie_model->infos(array_column($rows, 'movie_cd')),
            'updated_at' => $this->movie_model->updated_at(),
        ));
    }

    public function detail($code = '')
    {
        $code = preg_replace('/[^0-9A-Za-z]/', '', (string) $code);
        $date = $this->movie_model->latest_date();
        $row = ($code !== '' && $date) ? $this->movie_model->row_for($code, $date) : NULL;
        if (! $row && $code !== '') {
            // 순위에서 빠진 영화라도 가장 최근 기록이 있으면 보여 준다
            $row = $this->db->order_by('target_date', 'DESC')->limit(1)->get_where('movie_rank', array('movie_cd' => $code))->row_array();
        }
        if (! $row) show_404();
        $info = $this->movie_model->info($code) ?: array(
            'genres' => array(), 'nations' => array(), 'directors' => array(), 'actors' => array(), 'stills' => array(),
            'show_tm' => 0, 'watch_grade' => '', 'plot' => '', 'poster' => '', 'name_en' => '',
        );
        // 박스오피스 흐름: 매일 모은 순위 기록으로 계산 (기록이 2일 이상일 때만)
        $this->load->library('movie_trend');
        $hist = $this->movie_model->history($code);
        $this->meta = array(
            'description' => truncate_text(movie_story($row), 150),
            'body_class' => 'pg-movie', 'og_image' => safe_img($info['poster']),
            'noindex' => ! movie_indexable(trim((string) $info['plot']) !== '', count($hist)),
        );
        $trend = Movie_trend::analyze($hist, $this->movie_model->peers($row['open_dt']), $code);
        $this->render('movies/detail', array('row' => $row, 'info' => $info, 'is_current' => $row['target_date'] === $date, 'trend' => $trend,
            'related' => $this->movie_model->related($info, $code, 6)));
    }
}
