<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 공연 정보 (KOPIS 공연예술통합전산망 데이터) */
class Show extends Public_Controller
{
    const PER_PAGE = 24;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('show_model');
    }

    public function index()
    {
        $state = (string) $this->input->get('state');
        if (! in_array($state, array('ongoing', 'upcoming', 'all'), TRUE)) $state = 'ongoing';
        $genres = $this->show_model->facet('genre');
        $areas = $this->show_model->facet('area');
        $genre = (string) $this->input->get('genre');
        $area = (string) $this->input->get('area');
        if (! isset($genres[$genre])) $genre = '';
        if (! isset($areas[$area])) $area = '';
        $q = mb_substr(trim((string) $this->input->get('q')), 0, 40);
        // 📌 관심 지역·장르 기본값: 브라우저 쿠키 pin_show = "지역|장르" (assets/js/pin.js 가 저장).
        // 아무 조건 없이 /show 로 들어왔을 때만 적용하고, 화면의 "전체" 링크는 ?all=1 로 기본값을 건너뜀. 검색봇은 쿠키가 없어 영향 없음.
        $pin = explode('|', (string) $this->input->cookie('pin_show'), 2) + array('', '');
        $pin_area = isset($areas[$pin[0]]) ? $pin[0] : '';
        $pin_genre = isset($genres[$pin[1]]) ? $pin[1] : '';
        $pinned = FALSE;
        if (! $this->input->get() && ($pin_area !== '' || $pin_genre !== '')) { $area = $pin_area; $genre = $pin_genre; $pinned = TRUE; }
        $pin_label = function ($a, $g) { return implode(' · ', array_filter(array($a !== '' ? show_area_short($a) : '', $g))); };

        $f = array('state' => $state, 'genre' => $genre, 'area' => $area, 'q' => $q);
        $total = $this->show_model->count($f);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, min($pages, (int) $this->input->get('page')));
        $rows = $this->show_model->search($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        $this->meta = array(
            'title' => ($genre !== '' ? $genre . ' ' : '') . '공연 정보 · 전국 공연 일정 | ' . $site,
            'description' => '지금 공연 중이거나 곧 시작하는 연극·뮤지컬·콘서트·클래식·무용 공연을 장르와 지역별로 모아 봅니다.',
            'canonical' => site_url('show'),
            'wide' => TRUE, 'body_class' => 'pg-tlist pg-show',
            'noindex' => ($q !== '' || $page > 1 || $area !== '' || $state !== 'ongoing'),   // 조합이 많은 필터 화면은 색인하지 않음
        );
        $this->render('show/index', array(
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'f' => $f, 'genres' => $genres, 'areas' => $areas, 'today' => today_ymd(), 'hub_links' => $this->hub_links(),
            'pin' => array('scope' => 'show', 'pinned' => $pinned, 'base' => site_url('show'), 'all' => site_url('show') . '?all=1',
                'cur' => ($area !== '' || $genre !== '') ? $area . '|' . $genre : '', 'cur_label' => $pin_label($area, $genre),
                'val' => ($pin_area !== '' || $pin_genre !== '') ? $pin_area . '|' . $pin_genre : '', 'val_label' => $pin_label($pin_area, $pin_genre),
                'hint' => '지역이나 장르를 고르면 📌 다음에도 그 조건으로 바로 보이게 할 수 있어요.'),
        ));
    }


    /** /show 아래쪽 '장르·지역별 공연 모아 보기' 칩: 공연이 많은 허브 순 (장르 전체 + 지역 전체) */
    private function hub_links()
    {
        $mx = $this->show_model->hub_matrix();
        $g = array(); $a = array();
        foreach ($mx['cells'] as $genre => $by) foreach ($by as $area => $n) { $g[$genre] = ($g[$genre] ?? 0) + $n; $a[$area] = ($a[$area] ?? 0) + $n; }
        arsort($g); arsort($a);
        $out = array();
        foreach ($g as $genre => $n) if ($n >= Show_model::HUB_MIN && ($p = show_hub_path($genre)) !== '') $out[] = array(show_genre_short($genre), $p, $n);
        foreach (array_slice($a, 0, 8, TRUE) as $area => $n) if ($n >= Show_model::HUB_MIN && ($p = show_hub_path('', $area)) !== '') $out[] = array($area . ' 공연', $p, $n);
        return $out;
    }

    /** 장르·지역 롱테일 허브: /show/genre/musical/seoul, /show/genre/musical, /show/area/seoul. 공연이 Show_model::HUB_MIN 개 미만이면 404 */
    public function hub($gs = '-', $as = '')
    {
        $gmap = array_flip(show_genre_slugs());
        $amap = array_flip(show_area_slugs());
        $genre = ''; $area = '';
        if ($gs !== '-') { if (! isset($gmap[$gs])) show_404(); $genre = $gmap[$gs]; }
        if ($as !== '') { if (! isset($amap[$as])) show_404(); $area = $amap[$as]; }
        if ($genre === '' && $area === '') show_404();
        $mx = $this->show_model->hub_matrix();
        $raw = $area !== '' ? ($mx['raw'][$area] ?? array()) : array();
        if ($area !== '' && ! $raw) show_404();
        $rows = $this->show_model->hub_rows($genre, $raw, 48);
        $count = $genre === '' ? array_sum(array_map(function ($c) use ($area) { return $c[$area] ?? 0; }, $mx['cells']))
            : ($area === '' ? array_sum($mx['cells'][$genre] ?? array()) : (int) ($mx['cells'][$genre][$area] ?? 0));
        if ($count < Show_model::HUB_MIN) show_404();

        $today = today_ymd();
        $label = trim(($area !== '' ? $area . ' ' : '') . ($genre !== '' ? show_genre_short($genre) : ''));
        $label = $genre === '' ? $area . ' 지역' : $label;
        $h1 = $genre === '' ? "{$area} 공연 일정" : trim(($area !== '' ? $area . ' ' : '') . show_genre_short($genre)) . ' 공연 일정';
        $names = implode(', ', array_map(function ($s) { return $s['title']; }, array_slice($rows, 0, 3)));
        $this->meta = array(
            'title' => "{$h1} ({$count}개) - 진행 중·예정 | {$site}",
            'description' => "{$label} 공연 {$count}개의 일정·공연장·가격을 한눈에. {$names} 등. 매일 갱신됩니다.",
            'wide' => TRUE, 'body_class' => 'pg-tlist pg-show',
        );
        // 다른 허브로 이동하는 칩: 장르 허브면 지역별, 지역 허브면 장르별
        $links = array();
        $short = array_keys(show_area_slugs());
        if ($genre !== '' && $area === '') {
            foreach ($mx['cells'][$genre] ?? array() as $a => $n) if ($n >= Show_model::HUB_MIN && ($p = show_hub_path($genre, $a)) !== '') $links[] = array($a, $p, $n);
        } elseif ($area !== '') {
            foreach ($mx['cells'] as $g => $by) if (($by[$area] ?? 0) >= Show_model::HUB_MIN && ($p = show_hub_path($g, $area)) !== '') $links[] = array(show_genre_short($g), $p, $by[$area]);
        }
        usort($links, function ($x, $y) { return $y[2] <=> $x[2]; });
        $this->render('show/hub', array(
            'rows' => $rows, 'count' => $count, 'genre' => $genre, 'area' => $area, 'h1' => $h1, 'label' => $label, 'today' => $today,
            'story' => show_hub_story($label, $rows, $today), 'links' => $links,
            'parent' => ($genre !== '' && $area !== '') ? array(show_genre_short($genre) . ' 전체', show_hub_path($genre)) : NULL,
            'sibling' => ($genre !== '' && $area !== '') ? array($area . ' 전체 공연', show_hub_path('', $area)) : NULL,
        ));
    }

    /** 예매 순위 TOP (장르별, KOPIS 예매상황판) */
    public function rank()
    {
        $this->load->library('kopis_api');
        $scopes = Kopis_api::$RANK_SCOPES;
        $scope = (string) $this->input->get('c');
        if (! isset($scopes[$scope])) $scope = 'ALL';
        $label = $scope === 'ALL' ? '' : $scopes[$scope] . ' ';
        $this->meta = array(
            'title' => "{$label}공연 예매 순위 TOP 50 | {$site}",
            'description' => '최근 일주일 동안 예매가 많았던 ' . $label . '공연 순위를 매일 갱신해 보여 드립니다. 뮤지컬·연극·콘서트·클래식 장르별 TOP 50.',
            'canonical' => site_url('show/rank') . ($scope !== 'ALL' ? '?c=' . $scope : ''),
            'wide' => TRUE, 'body_class' => 'pg-tlist pg-show pg-rank',
        );
        $this->render('show/rank', array(
            'rows' => $this->show_model->rank_rows($scope), 'meta_rank' => $this->show_model->rank_meta($scope),
            'scopes' => $scopes, 'scope' => $scope,
        ));
    }

    public function detail($id = '')
    {
        $id = preg_replace('/[^0-9A-Za-z]/', '', (string) $id);
        $s = $id !== '' ? $this->show_model->find($id) : NULL;
        if (! $s) show_404();
        // 아직 상세를 받지 못한 공연은 열어 본 순간 바로 받아 옴 (봇은 제외, 실패해도 목록 정보로 계속 보여 줌)
        // 로컬(localhost 등)에서는 외부 API 를 자동으로 호출하지 않음 (Updater::is_local)
        $this->load->library('updater');
        // 상세가 '데이터 없음'으로 기억된 공연은 묻지 않고, 즉시 호출은 사이트 전체 5초에 한 번까지(방화벽에 막히면 10분 쉼)
        if ($s['detail_at'] === NULL && $s['end_dt'] >= today_ymd() && ! $this->updater->is_local() && ! $this->is_bot_request()) {
            $this->load->library('kopis_api');
            if ($this->kopis_api->has_key() && ! $this->kopis_api->is_nodata($id) && $this->kopis_api->live_slot()) {
                try {
                    if ($this->kopis_api->fetch_detail($id, 8)) $s = $this->show_model->find($id);
                } catch (Exception $e) {
                    if (strpos($e->getMessage(), '방화벽') !== FALSE) $this->kopis_api->live_cooldown();
                    log_message('error', 'KOPIS 상세 즉시 수집 실패(' . $id . '): ' . $e->getMessage());
                }
            }
        }
        $today = today_ymd();
        $area = show_area_short($s['area']);
        list($seo_title, $seo_desc) = show_seo($s, $area, $today, $site);   // 이름 · 날짜 공연장 · 출연진 (app_helper)
        $this->meta = array(
            'title' => $seo_title,
            'description' => $seo_desc,
            'body_class' => 'pg-place pg-show', 'og_image' => show_img($s['poster']),
            'noindex' => ! show_indexable($s['end_dt'], $s['detail_at'] !== NULL, $today, mb_strlen(trim((string) $s['story']))),   // 상세 미수집·줄거리 짧음·끝난 지 14일 지난 공연은 색인 제외 (app_helper)
        );
        // 같이 볼 사람 찾기: 동행·모임 게시판이 켜져 있고 아직 끝나지 않은 공연일 때만
        $this->load->model(array('board_model', 'meetup_model'));
        $mb = ($this->board_model->ready() && $this->meetup_model->ready()) ? $this->board_model->board('meetup') : NULL;
        $on = $mb !== NULL && $mb['kind'] === 'meetup' && $s['end_dt'] >= $today;
        // 공연장 근처: 공연 기간에 열리는 축제(30km)와 가볼 만한 곳(5km). 공연장 좌표가 있을 때만
        $vlat = ! empty($s['venue_info']['lat']) ? (float) $s['venue_info']['lat'] : 0; $vlon = ! empty($s['venue_info']['lon']) ? (float) $s['venue_info']['lon'] : 0;
        $near_fest = array(); $near_spot = array();
        if ($vlat && $vlon && $s['end_dt'] >= $today) {
            $this->load->model('place_model');
            $pt = array('mapy' => $vlat, 'mapx' => $vlon, 'contentid' => '', 'start_dt' => max($s['start_dt'], $today), 'end_dt' => $s['end_dt']);
            $near_fest = festival_same_time($pt, $this->place_model->live_festivals(), $today, 3, 30);
            $near_spot = $this->place_model->near_geo($vlat, $vlon, 5, FALSE, 4);
        }
        $hub_links = array();
        if (($hp = show_hub_path($s['genre'], $s['area'])) !== '') $hub_links[] = array($area . ' ' . show_genre_short($s['genre']) . ' 공연 더 보기', $hp);
        if (($hp = show_hub_path('', $s['area'])) !== '') $hub_links[] = array($area . ' 공연 일정', $hp);
        if (($hp = show_hub_path($s['genre'])) !== '') $hub_links[] = array(show_genre_short($s['genre']) . ' 공연 모아 보기', $hp);
        $this->render('show/detail', array('s' => $s, 'area' => $area, 'today' => $today, 'related' => $this->show_model->related($s, 4),
            'near_fest' => $near_fest, 'near_spot' => $near_spot, 'hub_links' => $hub_links, 'regions' => isset($this->place_model) ? $this->place_model->region_map() : array(), 'save' => $this->save_state('show', $s['show_id']),
            'meetup_on' => $on, 'meetups' => $on ? $this->meetup_model->for_place($s['show_id'], 3, 'show') : array()));
    }
}
