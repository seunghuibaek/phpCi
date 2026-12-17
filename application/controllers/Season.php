<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 시즌 기획 허브
 *  - /season       : 모든 시즌 (진행 중 먼저)
 *  - /season/{키}  : 한 시즌 (축제·공연·여행 테마·즐길 거리·매거진 글)
 * 시즌 정의는 config/seasons.php, 고르기·모으기는 libraries/Season_hub.php.
 * 진행 중이거나 30일 안에 시작하는 시즌만 내용을 채우고(미리 등록된 행사), 그 밖이거나 모인 축제·공연이 3개 미만이면 noindex.
 */
class Season extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('season_hub');
    }

    public function index()
    {
        $all = $this->season_hub->all();
        $this->meta = array(
            'title' => '시즌 기획: 지금 가 볼 만한 축제·공연 모음 | ' . $site,
            'description' => '크리스마스·연말, 해돋이, 겨울 축제, 벚꽃, 여름 바다, 가을 단풍까지 계절마다 가 볼 만한 축제와 공연을 모았어요.',
            'canonical' => site_url('season'), 'wide' => TRUE, 'body_class' => 'pg-season',
        );
        $this->render('season/index', array('seasons' => $all));
    }

    public function view($key = '')
    {
        $s = $this->season_hub->get((string) $key);
        if (! $s) show_404();
        $open = $this->season_hub->is_open($s);
        $data = $open ? $this->season_hub->collect($s) : array('fests' => array(), 'shows' => array('rows' => array(), 'count' => 0), 'posts' => array(), 'themes' => array(), 'links' => array());
        $n = count($data['fests']) + $data['shows']['count'];
        $others = array();
        foreach ($this->season_hub->active() as $k => $o) if ($k !== $s['key']) $others[$k] = $o;
        $this->meta = array(
            'title' => $s['title'] . ' | ' . $site,
            'description' => truncate_text($s['lead'] . ($s['active'] && $n ? ' 지금 축제 ' . count($data['fests']) . '곳, 공연 ' . $data['shows']['count'] . '편.' : ''), 150),
            'canonical' => site_url('season/' . $s['key']), 'wide' => TRUE, 'body_class' => 'pg-season',
            'noindex' => ! $this->season_hub->indexable($s, $data),
        );
        $this->load->model('place_model');
        $this->render('season/view', array_merge($data, array(
            's' => $s, 'open' => $open, 'others' => $others, 'today' => today_ymd(), 'regions' => $this->place_model->region_map(),
        )));
    }
}
