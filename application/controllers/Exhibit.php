<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 전시 (공연·영화 > 전시 탭). 문화포털(한국문화정보원) 전시 정보.
 *   /exhibit        무료 전시 목록 (기본) · ?free=0 전체 · ?state=upcoming 예정 · ?area= 지역
 *   /exhibit/123    소개글이 100자 이상인 전시만 상세 페이지 (나머지는 목록 카드가 바로 공식 링크로 연결)
 * sql/migrate_exhibits.sql 실행 전에는 404.
 */
class Exhibit extends Public_Controller
{
    const PER_PAGE = 24;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('exhibit_model');
        if (! $this->exhibit_model->ready()) show_404();
    }


    public function index()
    {
        $state = (string) $this->input->get('state');
        if (! in_array($state, array('ongoing', 'upcoming', 'all'), TRUE)) $state = 'ongoing';
        $free = $this->input->get('free') !== '0';   // 기본은 무료 전시
        $areas = $this->exhibit_model->areas($free);
        $area = (string) $this->input->get('area');
        if (! isset($areas[$area])) $area = '';
        $q = mb_substr(trim((string) $this->input->get('q')), 0, 40);
        $f = array('state' => $state, 'free' => $free, 'area' => $area, 'q' => $q);
        $total = $this->exhibit_model->count($f);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, min($pages, (int) $this->input->get('page')));
        $rows = $this->exhibit_model->search($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $this->meta = array(
            'title' => ($free ? '무료 전시' : '전시') . ' 정보 · 지금 가 볼 만한 전국 전시 | ' . $this->site(),
            'description' => '이번 주말 가 볼 만한 ' . ($free ? '무료 ' : '') . '전시를 지역별로 모았어요. 미술관·박물관·갤러리 전시 기간, 장소, 관람료를 매일 갱신합니다.',
            'canonical' => site_url('exhibit'),
            'wide' => TRUE, 'body_class' => 'pg-tlist pg-show pg-exhibit',
            'noindex' => ($q !== '' || $page > 1 || $area !== '' || $state !== 'ongoing' || ! $free),
        );
        $this->render('exhibit/index', array('rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'f' => $f, 'areas' => $areas, 'today' => today_ymd(), 'counts' => $this->exhibit_model->counts()));
    }

    public function detail($seq = 0)
    {
        $r = $this->exhibit_model->find((int) $seq);
        if (! $r) show_404();
        if (! Exhibit_model::has_page($r)) {   // 소개글이 짧은 전시는 사이트 안 페이지 없이 공식 링크로
            $l = Exhibit_model::link($r);
            if ($l) redirect($l[0], 'location', 302);
            show_404();
        }
        $lead = mb_substr(preg_replace('/\s+/u', ' ', $r['overview']), 0, 110);
        $this->meta = array(
            'title' => $r['title'] . ' - ' . $r['place'] . ' 전시 정보 | ' . $this->site(),
            'description' => truncate_text(show_period($r) . ' ' . $r['place'] . '. ' . ($r['is_free'] ? '무료 전시. ' : '') . $lead, 150),
            'wide' => TRUE, 'body_class' => 'pg-tlist pg-show pg-exhibit',
            'noindex' => $r['end_dt'] < today_ymd(),
        );
        $img = safe_img($r['img']);
        if ($img !== '') $this->meta['og_image'] = $img;
        $this->render('exhibit/detail', array('r' => $r, 'img' => $img, 'today' => today_ymd(), 'near' => $this->exhibit_model->nearby($r, 6)));
    }
}
