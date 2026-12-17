<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends Public_Controller
{
    /** 로그인한 회원에게만 홈 위쪽에 오늘의 체크리스트 한 줄 (테이블이 없으면 NULL) */
    private function home_daily()
    {
        if ($this->member === NULL) return NULL;
        $this->load->model('daily_model');
        return $this->daily_model->summary($this->member['id']);
    }

    /** 홈 첫 화면 '이번 주말' 카드: 기간 이름과 그 기간에 열리는 행사 수 */
    private function weekend_summary($today)
    {
        try {
            $this->load->library('mood_picks');
            list($from, $to) = Mood_picks::window($today);
            return array('label' => md_label($from) . ($to !== $from ? ' ~ ' . md_label($to) : ''), 'n' => $this->place_model->count_between($from, $to));
        } catch (Throwable $e) { log_message('error', 'weekend_summary: ' . $e->getMessage()); return array('label' => '이번 주말', 'n' => 0); }
    }

    /** 홈 '내 띠 운세' 카드용: 12띠의 오늘 점수와 한마디 (어느 띠를 쓸지는 브라우저가 기억한 값으로 고름) */
    private function my_sign_data()
    {
        try {
            $this->load->library('fortune_daily');
            $out = array();
            foreach (Fortune_daily::zodiac_daily(Fortune_daily::kst_today()) as $z) {
                $out[$z['slug']] = array('name' => $z['name'], 'score' => (int) $z['score'], 'text' => (string) $z['text']);
            }
            return $out;
        } catch (Throwable $e) { log_message('error', 'my_sign: ' . $e->getMessage()); return array(); }
    }

    /** 신년운세 자동 배너: 전해 11월 1일 ~ 그해 2월 말에만 (그 밖에는 NULL). 해는 문구 파일이 있는 가장 최근 해 */
    private function newyear_banner()
    {
        $this->load->library(array('fortune_daily', 'fortune_newyear'));
        $y = Fortune_newyear::latest();
        $t = date('Y-m-d');
        if (! $y || $t < ($y - 1) . '-11-01' || $t >= $y . '-03-01') return NULL;
        $n = Fortune_newyear::info($y);
        return array(
            'eyebrow' => $n['name'] . '년 · ' . $n['color'] . ' ' . $n['animal'] . '의 해', 'title' => $n['emoji'] . ' ' . $y . ' 신년운세',
            'body' => '띠별·일간별 총운과 재물·일·연애·건강, 월별 흐름까지 무료로 확인하세요.',
            'image' => '', 'link' => '/year/' . $y, 'btn_text' => '내 운세 보기', 'tone' => 'butter',
        );
    }

    public function index()
    {
        $this->load->model(array('place_model', 'post_model', 'show_model', 'movie_model'));
        $today = today_ymd();
        $regions = $this->place_model->region_map();
        $live = $this->place_model->live_festivals();

        $ongoing = array(); $search = array(); $regionCount = array();
        foreach ($live as $f) {
            if (place_status($f, $today) === 'ongoing' && place_image($f)) $ongoing[] = $f;
            $search[] = array('id' => $f['contentid'], 'title' => $f['title'], 'region' => region_label($f['region'], $regions));
            $regionCount[$f['region']] = 1;
        }
        usort($ongoing, function ($a, $b) { return strcmp($a['end_dt'], $b['end_dt']); });

        // 오늘 여행: 지금 제철인 테마를 날짜마다 돌려 가며 카드 4장 (여행 정보 SQL 적용 전이거나 수집 전이면 감춤)
        $this->load->library('travel_guide');
        $trip = NULL; $spot = NULL; $well = NULL;
        if ($this->travel_guide->ready()) {
            // 이달의 여행지 배너: 이 달에 가기 좋은 테마 하나 + 그 안의 사진 있는 곳 한 곳을 방문마다 무작위로
            $sth = $this->travel_guide->month_random_theme((int) date('n'));
            $cands = $this->place_model->trips($sth['key'], NULL, 24, TRUE);
            if ($cands) $spot = array('theme' => $sth, 'p' => $cands[mt_rand(0, count($cands) - 1)]);
            $seed = (int) floor(time() / 86400);
            $th = $this->travel_guide->today_theme((int) date('n'), $seed);
            $rows = $this->place_model->pick($th['key'], $seed, 4);
            if ($rows) $trip = array('theme' => $th, 'rows' => $rows);
            // 오늘의 웰니스: 웰니스 분야(config/wellness.php)를 날짜마다 돌려 가며, 사진 있는 곳이 2곳 이상인 분야의 카드 4장
            $wk = array_keys($this->travel_guide->wellness());
            for ($i = 0, $n = count($wk); $i < $n && ! $well; $i++) {
                $k = $wk[($seed + $i) % $n];
                $wr = $this->place_model->pick($k, $seed, 4);
                if (count($wr) >= 2) $well = array('theme' => $this->travel_guide->theme($k) + array('key' => $k), 'rows' => $wr);
            }
        }

        // 롤링 배너 고정 칸: 축제 → 여행 → 공연 → 영화 순으로 방문마다 무작위 한 건씩 (데이터가 없는 칸은 빠짐)
        $feat = array();
        $pick = function ($rows) { return $rows ? $rows[mt_rand(0, count($rows) - 1)] : NULL; };
        $fests = $ongoing;   // 지금 열리는 축제(사진 있는 것)
        if (! $fests) foreach ($live as $f) if (place_image($f)) $fests[] = $f;
        if ($f = $pick($fests)) {
            $st = place_status($f, $today);
            $feat[] = array('key' => 'festival', 'img' => place_image($f), 'url' => site_url('travel/festival/' . $f['contentid']),
                'eyebrow' => '🎪 ' . ($st === 'ongoing' ? '지금 열리는 축제' : '곧 열리는 축제'), 'title' => $f['title'],
                'meta' => '📍 ' . region_label($f['region'], $regions) . ' · 🗓 ' . place_period($f),
                'sum' => $f['overview'] !== '' ? truncate_text($f['overview'], 90) : place_festival_story($f, $regions, $today), 'go' => '축제 보러 가기', 'poster' => FALSE);
        }
        if ($spot) {
            $sp = $spot['p'];
            $feat[] = array('key' => 'trip', 'img' => place_image($sp), 'url' => site_url('travel/place/' . $sp['contentid']),
                'eyebrow' => (int) date('n') . '월에 가기 좋은 곳 · ' . $spot['theme']['icon'] . ' ' . $spot['theme']['name'], 'title' => $sp['title'],
                'meta' => '📍 ' . region_label($sp['region'], $regions), 'sum' => $this->travel_guide->blurb($sp, $spot['theme']['key'], $regions), 'go' => '여행지 보기', 'poster' => FALSE);
        }
        if ($this->db->table_exists('shows') && ($sh = $pick($this->show_model->home_picks(30)))) {
            $feat[] = array('key' => 'show', 'img' => show_img($sh['poster']), 'url' => site_url('show/' . $sh['show_id']),
                'eyebrow' => '🎭 지금 볼 만한 공연', 'title' => $sh['title'],
                'meta' => trim($sh['genre'] . ' · ' . show_area_short($sh['area']), ' ·') . ' · 🗓 ' . show_period($sh),
                'sum' => trim($sh['venue'] . (show_price_label($sh) !== '' ? ' · ' . show_price_label($sh) : ''), ' ·'), 'go' => '공연 보기', 'poster' => TRUE);
        }
        if ($this->db->table_exists('movie_rank')) {
            $rank = array_slice($this->movie_model->latest_rows(), 0, 10);
            $infos = $this->movie_model->infos(array_column($rank, 'movie_cd'));
            $cand = array();
            foreach ($rank as $r) if (isset($infos[$r['movie_cd']]) && safe_img($infos[$r['movie_cd']]['poster']) !== '') $cand[] = array($r, $infos[$r['movie_cd']]);
            if ($mv = $pick($cand)) {
                list($r, $info) = $mv;
                $feat[] = array('key' => 'movie', 'img' => safe_img($info['poster']), 'url' => site_url('movies/' . $r['movie_cd']),
                    'eyebrow' => '🎬 박스오피스 ' . (int) $r['rank_no'] . '위', 'title' => $r['name'],
                    'meta' => '일 관객 ' . people($r['audi_cnt']) . ' · 누적 ' . people($r['audi_acc']),
                    'sum' => ! empty($info['plot']) ? truncate_text($info['plot'], 90) : implode(' · ', array_slice((array) $info['genres'], 0, 3)), 'go' => '영화 보기', 'poster' => TRUE);
            }
        }

        $this->load->model(array('banner_model', 'board_model'));
        $live_posts = $this->board_model->ready() ? $this->board_model->latest_feed(6, TRUE) : array();
        // 매거진형 홈: 공개 이야기 4편(가로형 카드) + 최근 인기글 TOP 5(공감 순, 모자라면 최신 글로 채움)
        $diaries = array();
        if ($this->db->table_exists('diaries')) {
            $this->load->model('diary_model');
            $diaries = array_slice($this->diary_model->list_public(1), 0, 4);
        }
        $top_posts = $this->board_model->ready() ? $this->board_model->top_liked(5, TRUE) : array();
        $month = date('Y-m');
        $banners = $this->banner_model->active();
        if ($ny = $this->newyear_banner()) array_unshift($banners, $ny);   // 철에는 맨 앞 칸
        $this->meta = array(
            'description' => '오늘의 운세와 사주, 박스오피스, 전국 축제와 여행지를 읽기 좋은 이야기로 풀어 드립니다.',
            'canonical' => site_url(),
            'wide' => TRUE, 'body_class' => 'pg-home',
        );
        // 시즌 기획 띠 (지금 시즌이 있을 때만): 모은 축제·공연 수와 대표 이름 몇 개
        $this->load->library('season_hub');
        $season = $this->season_hub->primary();
        if ($season) {
            $sf = $this->season_hub->festivals($season);
            $ss = (! empty($season['show']) && $this->db->table_exists('shows')) ? $this->show_model->match_titles($season['show'], 2) : array('rows' => array(), 'count' => 0);
            $season['n_fest'] = count($sf);
            $season['n_show'] = $ss['count'];
            $season['picks'] = array_merge(array_slice(array_column($sf, 'title'), 0, 2), array_column($ss['rows'], 'title'));
            if (! $season['n_fest'] && ! $season['n_show']) $season = NULL;   // 모인 게 없으면 띠를 숨김
        }
        $this->load->library('mood_picks');
        try { $moods = $this->mood_picks->build($today, $live, $regions); } catch (Throwable $e) { log_message('error', 'Mood_picks: ' . $e->getMessage()); $moods = array(); }
        $this->render('home/index', array(
            'moods' => $moods, 'mood_window' => Mood_picks::window($today),
            'season' => $season,
            'daily' => $this->home_daily(),
            'my_sign' => $this->my_sign_data(),
            'weekend' => $this->weekend_summary($today),
            'ongoing' => array_slice($ongoing, 0, 8), 'trip' => $trip, 'well' => $well, 'feat' => $feat, 'interval_ms' => Banner_model::interval_sec($this->settings->get('banner_interval', '6')) * 1000, 'banners' => $banners, 'tg' =>$this->travel_guide,
            'shows' => $this->db->table_exists('shows') ? $this->show_model->home_picks(12) : array(),   // SQL 적용 전에도 홈이 깨지지 않게
            'posts' => $this->post_model->latest(3),
            'diaries' => $diaries, 'top_posts' => $top_posts,
            'live_posts' => $live_posts, 'live_boards' => $this->board_model->ready() ? $this->board_model->enabled() : array(),
            'month_count' => count($this->place_model->festivals_in_month($month)),
            'month' => (int) date('n'),
            'regions' => $regions,
            'region_links' => array_intersect_key($regions, $regionCount),
            'search_json' => json_encode($search, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
            'today' => $today,
            'game_cards' => games_featured((int) floor(time() / 86400)),
            'game_total' => count(games_all()) + count(play_items()),
            'pillar' => day_pillar((int) date('Y'), (int) date('n'), (int) date('j')),
        ));
    }
}
