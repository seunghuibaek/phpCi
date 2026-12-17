<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Travel extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('place_model');
    }

    private function month_page($ym, $canonical = '')
    {
        $months = $this->place_model->available_months();
        if (! in_array($ym, $months, TRUE)) show_404();
        $fs = $this->place_model->festivals_in_month($ym);
        $m = (int) substr($ym, 5);
        $this->meta = array(
            'description' => "{$m}월 전국 축제와 행사 " . count($fs) . '개를 날짜별 캘린더로 확인하세요.',
            'canonical' => $canonical, 'wide' => TRUE, 'body_class' => 'pg-travel',
        );
        $regions = $this->place_model->region_map();
        $i = array_search($ym, $months, TRUE);
        $this->render('travel/month', array(
            'ym' => $ym, 'month' => $m, 'fs' => $fs, 'regions' => $regions,
            'weeks' => month_calendar($ym, $fs), 'story' => month_story($ym, $fs, $regions),
            'prev' => $i > 0 ? $months[$i - 1] : NULL, 'next' => ($i !== FALSE && $i < count($months) - 1) ? $months[$i + 1] : NULL,
            'today' => today_ymd(),
            'hub_regions' => $this->hub_regions($fs, $regions),
        ));
    }

    /** 한 달 행사 목록에서 지역 허브가 열리는(행사 HUB_MIN 개 이상) 지역 => 행사 수, 많은 순 */
    /** 상세 페이지 아래 '더 둘러보기' 칩: 같은 지역의 월별·이번 주말 허브 (조건을 통과한 허브만) */
    private function detail_hub_links($p, $region, $festival)
    {
        $out = array();
        $mx = $this->place_model->hub_matrix();
        $code = (string) $p['region'];
        $months = isset($mx[$code]) ? $mx[$code] : array();
        if ($festival && ! empty($p['start_dt'])) {
            $ym = substr(max($p['start_dt'], today_ymd()), 0, 4) . '-' . substr(max($p['start_dt'], today_ymd()), 4, 2);
            if (isset($months[$ym])) $out[] = array($region . ' ' . (int) substr($ym, 5) . '월 축제 모두 보기', 'travel/region/' . $code . '/' . $ym);
        } else {
            foreach (array_slice(array_keys($months), 0, 2) as $ym) $out[] = array($region . ' ' . (int) substr($ym, 5) . '월 축제', 'travel/region/' . $code . '/' . $ym);
        }
        $out[] = array('이번 주말 ' . $region . ' 가볼 만한 곳', 'travel/weekend/' . $code);
        $out[] = array($region . ' 축제와 관광지', 'travel/region/' . $code);
        return $out;
    }

    private function hub_regions($fs, $regions)
    {
        $by = array();
        foreach ($fs as $f) if (isset($regions[$f['region']])) $by[$f['region']] = (isset($by[$f['region']]) ? $by[$f['region']] : 0) + 1;
        $by = array_filter($by, function ($n) { return $n >= Place_model::HUB_MIN; });
        arsort($by);
        return $by;
    }

    public function calendar() { $this->month_page(date('Y-m'), site_url('travel/calendar')); }

    public function month($ym = '')
    {
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $ym)) show_404();
        $this->month_page($ym, $ym === date('Y-m') ? site_url('travel/calendar') : '');
    }

    /** 운세의 '좋은 방향' → 지방 묶음 (/travel/list?dir=south). 지역 코드는 regions 테이블 */
    const DIRECTIONS = array(
        'east' => array('동쪽', array('51', '47', '31')), 'south' => array('남쪽', array('26', '48', '12', '50')),
        'center' => array('중부', array('30', '36110', '43', '44')), 'west' => array('서쪽', array('28', '44', '52')),
        'north' => array('북쪽', array('11', '41', '51')),
    );

    public function lists()
    {
        $today = today_ymd();
        $regions = $this->place_model->region_map();
        $live = $this->place_model->live_festivals();
        $code = (string) $this->input->get('region');
        if ($code !== '' && ! isset($regions[$code])) $code = '';
        // 검색어(헤더 검색): 행사 이름·지역·주소에 들어 있으면
        $q = trim((string) $this->input->get('q'));
        $q = mb_check_encoding($q, 'UTF-8') ? mb_substr($q, 0, 30) : '';
        // 📌 관심 지역 기본값: 브라우저 쿠키 pin_travel = 지역 코드 (assets/js/pin.js). 아무 조건 없이 들어왔을 때만 적용, "전체"는 ?all=1
        $pin = (string) $this->input->cookie('pin_travel');
        if (! isset($regions[$pin])) $pin = '';
        $pinned = FALSE;
        if (! $this->input->get() && $pin !== '') { $code = $pin; $pinned = TRUE; }

        $dir = (string) $this->input->get('dir');
        $dir = ($code === '' && isset(self::DIRECTIONS[$dir])) ? $dir : '';

        $counts = array();
        foreach ($live as $f) $counts[$f['region']] = (isset($counts[$f['region']]) ? $counts[$f['region']] : 0) + 1;
        arsort($counts);

        $ongoing = array(); $upcoming = array();
        foreach ($live as $f) {
            if ($code !== '' && $f['region'] !== $code) continue;
            if ($dir !== '' && ! in_array((string) $f['region'], self::DIRECTIONS[$dir][1], TRUE)) continue;
            if ($q !== '' && mb_stripos($f['title'] . ' ' . region_label($f['region'], $regions) . ' ' . (string) $f['addr'], $q) === FALSE) continue;
            if (place_status($f, $today) === 'ongoing') $ongoing[] = $f; else $upcoming[] = $f;
        }
        usort($ongoing, function ($a, $b) { return strcmp($a['end_dt'], $b['end_dt']); });
        $this->meta = array(
            'description' => '오늘 진행 중인 축제와 곧 열릴 행사를 지역별로 골라 볼 수 있습니다.',
            'canonical' => site_url('travel/list'), 'wide' => TRUE, 'body_class' => 'pg-tlist', 'noindex' => $q !== '' || $dir !== '',
        );
        $this->render('travel/list', array(
            'ongoing' => $ongoing, 'upcoming' => $upcoming, 'regions' => $regions, 'counts' => $counts, 'total' => count($live),
            'code' => $code, 'today' => $today, 'q' => $q,
            'dir_label' => $dir !== '' ? self::DIRECTIONS[$dir][0] : '',
            'dir_regions' => $dir !== '' ? implode('·', array_filter(array_map(function ($c) use ($regions) { return region_label($c, $regions); }, self::DIRECTIONS[$dir][1]))) : '',
            'pin' => array('scope' => 'travel', 'pinned' => $pinned, 'base' => site_url('travel/list'), 'all' => site_url('travel/list') . '?all=1',
                'cur' => (string) $code, 'cur_label' => $code !== '' ? region_label($code, $regions) : '',
                'val' => $pin, 'val_label' => $pin !== '' ? region_label($pin, $regions) : '',
                'hint' => '지역을 고르면 📌 다음에도 그 지역 행사부터 바로 보이게 할 수 있어요.'),
        ));
    }

    const NEAR_RADII = array(10, 30, 50);

    /** 내 주변: 화면만. 위치는 브라우저가 near_list 로 POST (assets/js/near.js) */
    public function near()
    {
        $this->meta = array(
            'description' => '지금 있는 곳에서 가까운 축제, 관광지, 공연을 거리순으로 찾아보세요.',
            'canonical' => site_url('travel/near'), 'wide' => TRUE, 'body_class' => 'pg-tlist',
        );
        $this->render('travel/near', array('radii' => self::NEAR_RADII));
    }

    /** POST lat, lng, km → 결과 HTML 조각. 좌표는 저장하지 않음 */
    public function near_list()
    {
        if ($this->input->method() !== 'post') redirect('travel/near');
        $this->output->set_header('Cache-Control: no-store')->set_header('X-Robots-Tag: noindex, nofollow');
        $lat = round((float) $this->input->post('lat'), 3);
        $lng = round((float) $this->input->post('lng'), 3);
        $km = (int) $this->input->post('km');
        if (! in_array($km, self::NEAR_RADII, TRUE)) $km = 30;
        if ($lat < 33 || $lat > 39 || $lng < 124 || $lng > 132) {
            return $this->output->set_status_header(400)->set_content_type('text/plain', 'utf-8')->set_output('국내 위치에서만 찾을 수 있어요.');
        }
        $today = today_ymd();
        $here = array('mapy' => $lat, 'mapx' => $lng);
        $fests = array();
        foreach ($this->place_model->live_festivals() as $f) {
            if (! (float) $f['mapx'] || ! (float) $f['mapy']) continue;
            $f['dist'] = place_distance_km($here, $f);
            if ($f['dist'] <= $km) $fests[] = $f;
        }
        usort($fests, function ($a, $b) { return $a['dist'] <=> $b['dist']; });
        $this->load->model('show_model');
        $shows = $this->db->table_exists('shows') ? $this->show_model->near_period($lat, $lng, $today, date('Ymd', strtotime('+14 days')), $km, 8) : array();
        $this->load->view('travel/_near_list', array(
            'fests' => array_slice($fests, 0, 12), 'spots' => $this->place_model->near_geo($lat, $lng, $km, FALSE, 12), 'shows' => $shows,
            'km' => $km, 'today' => $today, 'regions' => $this->place_model->region_map(),
        ));
    }

    public function region($code = '')
    {
        $regions = $this->place_model->region_map();
        if (! isset($regions[$code])) show_404();
        $today = today_ymd();
        $fests = $this->place_model->live_festivals($code);
        $spots = $this->place_model->spots($code);
        $name = $regions[$code];
        $this->meta = array(
            'description' => "{$name}에서 진행 중인 축제와 대표 관광지", 'wide' => TRUE, 'body_class' => 'pg-region',
        );
        $this->render('travel/region', array(
            'code' => $code, 'name' => $name, 'regions' => $regions, 'fests' => $fests, 'spots' => $spots, 'today' => $today,
            'story' => region_story($code, $regions, $fests, $spots, $today),
            'hub_months' => (function ($mx) use ($code) { return isset($mx[$code]) ? $mx[$code] : array(); })($this->place_model->hub_matrix()),
        ));
    }

    /** 지역 × 월 허브: "서울 5월 축제". 행사가 Place_model::HUB_MIN 개 미만이면 404 */
    public function region_month($code = '', $ym = '')
    {
        $regions = $this->place_model->region_map();
        if (! isset($regions[$code]) || ! in_array($ym, $this->place_model->available_months(), TRUE)) show_404();
        $fs = $this->place_model->festivals_in_month_region($ym, $code);
        if (count($fs) < Place_model::HUB_MIN) show_404();
        $name = $regions[$code];
        $y = (int) substr($ym, 0, 4); $m = (int) substr($ym, 5);
        $this->meta = array(
            'title' => "{$y}년 {$m}월 {$name} 축제 " . count($fs) . "곳 - 일정·장소 | {$site}",
            'description' => "{$m}월에 {$name}에서 열리는 축제와 행사 " . count($fs) . '개를 날짜순으로 모았습니다. ' . implode(', ', array_map(function ($f) { return $f['title']; }, array_slice($fs, 0, 3))) . ' 등.',
            'wide' => TRUE, 'body_class' => 'pg-region',
        );
        $months = array();
        foreach ($this->place_model->hub_matrix() as $c => $list) if ($c === $code) $months = $list;
        $this->render('travel/region_month', array(
            'code' => $code, 'name' => $name, 'ym' => $ym, 'y' => $y, 'm' => $m, 'fs' => $fs, 'regions' => $regions, 'today' => today_ymd(),
            'story' => month_story($ym, $fs, $regions), 'months' => $months,
        ));
    }

    /** 이번 주말 가볼 만한 곳: /travel/weekend (전국 + 공연), /travel/weekend/{지역} (행사만). 주말 = 토·일 (Mood_picks::window) */
    public function weekend($code = '')
    {
        $regions = $this->place_model->region_map();
        if ($code !== '' && ! isset($regions[$code])) show_404();
        $this->load->library('mood_picks');
        $today = today_ymd();
        list($from, $to) = Mood_picks::window($today);
        $fs = $this->place_model->festivals_between($from, $to, $code !== '' ? $code : NULL);
        // 주말에 열리는 행사는 시작이 이른 순이 아니라 '이번 주말에 시작하거나 끝나는' 것을 앞에: 가볼 이유가 분명한 순서
        usort($fs, function ($a, $b) use ($from, $to) {
            $s = function ($f) use ($from, $to) { return ($f['start_dt'] >= $from && $f['start_dt'] <= $to ? 2 : 0) + ($f['end_dt'] >= $from && $f['end_dt'] <= $to ? 1 : 0); };
            return $s($b) <=> $s($a) ?: strcmp($a['start_dt'], $b['start_dt']);
        });
        $shows = array();
        if ($code === '' && $this->db->table_exists('shows')) {
            $this->load->model('show_model');
            $shows = array_slice($this->show_model->window_rows($from, $to, 60), 0, 8);
        }
        $name = $code !== '' ? $regions[$code] : '전국';
        $label = md_label($from) . ($to !== $from ? ' ~ ' . md_label($to) : '');
        $by = array();
        foreach ($this->place_model->festivals_between($from, $to) as $f) $by[$f['region']] = (isset($by[$f['region']]) ? $by[$f['region']] : 0) + 1;
        arsort($by);
        $this->meta = array(
            'title' => "이번 주말 {$name} 가볼 만한 곳 - 축제·공연 ({$label}) | {$site}",
            'description' => "{$label}에 {$name}에서 열리는 축제와 행사 " . count($fs) . '개' . ($shows ? '와 공연' : '') . '을 모았습니다. 매주 자동으로 새로 바뀝니다.',
            'wide' => TRUE, 'body_class' => 'pg-region',
            'noindex' => count($fs) < ($code !== '' ? Place_model::HUB_MIN : 1),   // 지역별인데 행사가 적으면 색인하지 않음
            'canonical' => site_url('travel/weekend' . ($code !== '' ? '/' . $code : '')),
        );
        $this->render('travel/weekend', array(
            'code' => $code, 'name' => $name, 'label' => $label, 'fs' => $fs, 'shows' => $shows, 'regions' => $regions, 'today' => $today,
            'region_counts' => $by, 'from' => $from, 'to' => $to,
        ));
    }

    public function festival($id = '')
    {
        $p = $this->place_model->find($id);
        if (! $p || $p['kind'] !== 'festival') show_404();
        $this->load->library('og_image_cache');
        if (strcmp((string) $p['end_dt'], today_ymd()) >= 0) $this->og_image_cache->ensure($p);   // 진행·예정 축제만
        $regions = $this->place_model->region_map();
        $today = today_ymd();
        $region = region_label($p['region'], $regions);
        $this->meta = array(
            'description' => truncate_text(region_title($region, $p['title']) . ' ' . place_period($p) . '. ' . $p['overview'], 150),
            'wide' => TRUE, 'body_class' => 'pg-place', 'og_image' => $this->og_image_cache->url($p),   // 우리 서버에 복사한 사진 우선 (libraries/Og_image_cache.php)
            'noindex' => ! festival_indexable($p['end_dt'], mb_strlen(trim((string) $p['overview'])), $today),
        );
        $this->load->model(array('board_model', 'meetup_model'));
        $mb = ($this->board_model->ready() && $this->meetup_model->ready()) ? $this->board_model->board('meetup') : NULL;
        $on = $mb !== NULL && $mb['kind'] === 'meetup';
        // 아직 끝나지 않은 축제만: 축제 기간 날씨(저장된 기상청 예보), 같은 기간 30km 안의 다른 축제·공연
        $live = strcmp((string) $p['end_dt'], $today) >= 0;
        $weather = NULL; $wx_now = NULL; $wx_air = NULL; $same_fest = array(); $same_show = array();
        if ($live) {
            $this->load->library('weather_kma');
            $weather = $this->weather_kma->for_festival($p, $today);
            $wx_now = $this->weather_kma->current($p, $today);   // 진행 중일 때만 (초단기실황, 1시간 단위 저장)
            $wx_air = $this->weather_kma->air($p, $today);       // 에어코리아 (활용신청 전이면 NULL)
            $same_fest = festival_same_time($p, $this->place_model->live_festivals(), $today, 4, 30);
            $this->load->model('show_model');
            $same_show = $this->show_model->near_period((float) $p['mapy'], (float) $p['mapx'], max($p['start_dt'], $today), $p['end_dt'], 30, 4);
        }
        // 지난 회차 (festival_editions, 테이블이 없으면 빈 배열)
        $this->load->library('festival_history');
        $editions = $this->festival_history->previous($p, 3);
        $this->render('travel/festival', array(
            'weather' => $weather, 'wx_now' => $wx_now, 'wx_air' => $wx_air, 'same_fest' => $same_fest, 'same_show' => $same_show,
            'editions' => $editions, 'edition_cmp' => $editions ? Festival_history::compare($p, $editions[0]) : array(),
            'meetup_on' => $on, 'meetups' => $on ? $this->meetup_model->for_place($p['contentid'], 3, 'festival') : array(),
            'p' => $p, 'region' => $region, 'regions' => $regions, 'today' => $today, 'save' => $this->save_state('festival', $p['contentid']),
            'course' => $live ? $this->course_candidates('f:' . $p['contentid'], $p) : NULL,   // 끝난 축제는 코스 만들기 없음
            'story' => place_festival_story($p, $regions, $today),
            'near' => place_nearby($p, $this->place_model->spots_with_geo(), 4),
            'hub_links' => $this->detail_hub_links($p, $region, TRUE),
        ));
    }

    // ---------------------------------------------------------------- 여행 정보 (테마별 추천)
    /** /travel/guide : 지금 달에 맞는 순서로 보여 주는 테마 목록 */
    public function guide()
    {
        $this->load->library('travel_guide');
        $month = (int) date('n');
        $ranked = $this->travel_guide->ranked($month);
        $this->meta = array(
            'description' => $month . '월에 가기 좋은 단풍·바다·계곡·설경 명소와 지역 먹거리 골목을 테마별로 모았습니다.',
            'canonical' => site_url('travel/guide'), 'wide' => TRUE, 'body_class' => 'pg-tlist pg-guide',
        );
        $this->render('travel/guide', array(
            'ranked' => $ranked, 'stats' => $this->travel_guide->ready() ? $this->place_model->theme_stats() : array(),
            'month' => $month, 'month_line' => $this->travel_guide->month_line($month, $ranked), 'ready' => $this->travel_guide->ready(),
        ));
    }

    /** /travel/guide/단풍 같은 테마 하나 (?region=지역코드) */
    public function theme($key = '')
    {
        $this->load->library('travel_guide');
        $themes = $this->travel_guide->themes();
        if (! isset($themes[(string) $key])) show_404();   // 웰니스 분야(w-…)는 /travel/wellness/ 에서
        $t = $themes[(string) $key];
        $month = (int) date('n');
        $regions = $this->place_model->region_map();
        $ready = $this->travel_guide->ready();
        $by_region = $ready ? $this->place_model->theme_regions($key) : array();
        $code = (string) $this->input->get('region');
        if (! isset($by_region[$code])) $code = '';
        $rows = $ready ? $this->place_model->trips($key, $code !== '' ? $code : NULL, 60) : array();
        $names = array();
        foreach (array_slice($rows, 0, 3) as $r) $names[] = $r['title'];
        $this->meta = array(
            'description' => truncate_text($t['tagline'] . '. ' . ($names ? implode(', ', $names) . ' 등을 소개합니다.' : ''), 150),
            'canonical' => site_url('travel/guide/' . $key), 'wide' => TRUE, 'body_class' => 'pg-tlist pg-guide',
            'og_image' => $rows ? place_image($rows[0]) : '',
        );
        $ranked = $this->travel_guide->ranked($month);
        $this->render('travel/theme', array(
            'key' => $key, 't' => $t, 'rows' => $rows, 'regions' => $regions, 'by_region' => $by_region, 'code' => $code,
            'weight' => $this->travel_guide->weight($t, $month), 'month' => $month, 'ranked' => $ranked, 'ready' => $ready,
        ));
    }

    /**
     * /travel/wellness (분야 카드 + 웰니스 커뮤니티·모임) , /travel/wellness/w-spa 같은 분야 하나 (?region=지역코드)
     * 장소: 한국관광공사 웰니스관광정보(Wellness_api, 작업 'wellness'). 분야 정의: config/wellness.php
     */
    public function wellness($key = '')
    {
        $this->load->library('travel_guide');
        $all = $this->travel_guide->wellness();
        $key = (string) $key;
        if ($key !== '' && ! isset($all[$key])) show_404();
        $ready = $this->travel_guide->ready();
        $regions = $this->place_model->region_map();

        // 웰니스 커뮤니티: 웰니스 게시판 최신 글 + 웰니스 모임 (게시판 SQL 적용·노출일 때만)
        $this->load->model(array('board_model', 'meetup_model'));
        $wb = $this->board_model->ready() ? $this->board_model->board('wellness') : NULL;
        if ($wb && empty($wb['enabled'])) $wb = NULL;
        $mb = ($this->board_model->ready() && $this->meetup_model->ready()) ? $this->board_model->board('meetup') : NULL;
        if ($mb && (empty($mb['enabled']) || $mb['kind'] !== 'meetup')) $mb = NULL;
        $community = array(
            'board' => $wb, 'posts' => $wb ? $this->board_model->latest('wellness', 5) : array(),
            'meetup' => $mb, 'meetups' => $mb ? $this->meetup_model->for_wellness(4) : array(),
            'meetup_tag' => $mb && in_array('웰니스', Board_model::tag_list($mb), TRUE) ? '웰니스' : '',
        );

        if ($key === '') {
            $this->meta = array(
                'title' => '웰니스 여행 - 온천·찜질·명상·자연 치유 명소와 모임 | ' . $site,
                'description' => '온천·사우나, 찜질방, 한방 체험, 힐링·명상, 뷰티 스파, 자연 치유까지 한국관광공사 웰니스 관광 정보를 분야별로 모으고, 함께 갈 사람을 찾는 모임과 이야기를 나눠요.',
                'canonical' => site_url('travel/wellness'), 'wide' => TRUE, 'body_class' => 'pg-tlist pg-guide',
            );
            return $this->render('travel/wellness', array(
                'key' => '', 'all' => $all, 'stats' => $ready ? $this->place_model->theme_stats() : array(), 'ready' => $ready,
                'regions' => $regions, 'community' => $community, 'tg' => $this->travel_guide,
            ));
        }

        $t = $all[$key];
        $by_region = $ready ? $this->place_model->theme_regions($key) : array();
        $code = (string) $this->input->get('region');
        if (! isset($by_region[$code])) $code = '';
        $rows = $ready ? $this->place_model->trips($key, $code !== '' ? $code : NULL, 60) : array();
        $names = array();
        foreach (array_slice($rows, 0, 3) as $r) $names[] = $r['title'];
        $this->meta = array(
            'title' => $t['name'] . ' - 웰니스 여행지 ' . ($rows ? count($rows) . '곳' : '') . ' | ' . $site,
            'description' => truncate_text($t['tagline'] . '. ' . ($names ? implode(', ', $names) . ' 등을 소개합니다.' : ''), 150),
            'canonical' => site_url('travel/wellness/' . $key), 'wide' => TRUE, 'body_class' => 'pg-tlist pg-guide',
            'og_image' => $rows ? place_image($rows[0]) : '',
        );
        $this->render('travel/wellness', array(
            'key' => $key, 't' => $t, 'all' => $all, 'rows' => $rows, 'regions' => $regions, 'by_region' => $by_region, 'code' => $code,
            'ready' => $ready, 'community' => $community, 'tg' => $this->travel_guide,
        ));
    }

    public function place($id = '')
    {
        $p = $this->place_model->find($id);
        if (! $p || ! in_array($p['kind'], array('spot', 'trip'), TRUE)) show_404();
        $regions = $this->place_model->region_map();
        $today = today_ymd();
        $region = region_label($p['region'], $regions);
        $live = array_values($this->place_model->live_festivals());
        $this->meta = array(
            'description' => truncate_text(region_title($region, $p['title']) . '. ' . $p['overview'], 150),
            'wide' => TRUE, 'body_class' => 'pg-place', 'og_image' => place_image($p),
        );
        $this->load->library('travel_guide');
        $theme_keys = $this->travel_guide->ready() ? $this->place_model->themes_of($p['contentid']) : array();
        $lcls = $this->travel_guide->ready() ? array_values($this->place_model->lcls_names($this->place_model->lcls_codes($p['contentid']))) : array();
        // 같이 갈 사람 찾기: 동행·모임 게시판이 켜져 있을 때만 (SQL 적용 전이거나 숨김이면 감춤)
        $this->load->model(array('board_model', 'meetup_model'));
        $mb = ($this->board_model->ready() && $this->meetup_model->ready()) ? $this->board_model->board('meetup') : NULL;
        // 날씨: 열 때 이 위치의 예보를 받아 오고(봇 제외), 지금 날씨·미세먼지도 (Weather_kma)
        $this->load->library('weather_kma');
        $wxp = array_merge($p, array('start_dt' => $today, 'end_dt' => $today));
        $isBot = $this->is_bot_request();
        $this->render('travel/place', array(
            'weather' => $this->weather_kma->for_place($p, $today, ! $isBot),
            'wx_now' => $isBot ? NULL : $this->weather_kma->current($wxp, $today),
            'wx_air' => $isBot ? NULL : $this->weather_kma->air($wxp, $today),
            'meetup_on' => $mb !== NULL && $mb['kind'] === 'meetup',
            'meetups' => $mb !== NULL && $mb['kind'] === 'meetup' ? $this->meetup_model->for_place($p['contentid'], 3) : array(),
            'themes' => $theme_keys, 'tg' => $this->travel_guide, 'lcls' => $lcls,
            'p' => $p, 'region' => $region, 'regions' => $regions, 'today' => $today,
            'fests' => place_nearby($p, $live, 3, 60),
            'near' => place_nearby($p, $this->place_model->spots_with_geo(), 4),
            'hub_links' => $this->detail_hub_links($p, $region, FALSE),
            'course' => $this->course_candidates('p:' . $p['contentid'], $p),
        ));
    }

    /** 🧭 주말 나들이 코스 만들기 후보 (검색봇에게는 계산하지 않음) */
    private function course_candidates($key, $p)
    {
        if ($this->is_bot_request()) return NULL;
        $this->load->library('course_builder');
        return $this->course_builder->candidates($key, $p);
    }
}
