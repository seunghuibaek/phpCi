<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Seo extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        db_guard();   // robots.txt·sitemap.xml 도 DB 를 씀
    }

    /**
     * robots.txt (파일이 아니라 이 함수가 만들어 줌 — routes.php 의 robots\.txt).
     * 관리자 > 설정의 "robots.txt 추가 줄"(다음 웹마스터도구 인증 #DaumWebMasterTool:… 등)을 맨 위에 붙임.
     */
    public function robots()
    {
        $this->load->library('settings');   // Seo 는 CI_Controller 라 자동으로 불려 오지 않음
        $extra = trim((string) $this->settings->get('robots_extra', ''));
        $txt = ($extra !== '' ? $extra . "\n\n" : '')
            . "User-agent: *\nAllow: /\nDisallow: /join\nDisallow: /login\nDisallow: /logout\nDisallow: /mypage\nDisallow: /_manager\nSitemap: " . site_url('sitemap.xml') . "\n";
        $this->output->set_content_type('text/plain', 'utf-8')->set_output($txt);
    }

    /** RSS 2.0: 커뮤니티 공개 글 최신 30개 */
    public function rss()
    {
        $items = array();
        $this->load->model('board_model');
        if ($this->db->table_exists('boards') && $this->db->table_exists('board_posts') && $this->board_model->ready()) {
            $items = $this->board_model->latest_feed(30);
        }
        $x = function ($s) { return htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>' . "\n"
            . '<title>오늘이야기</title>'
            . '<link>' . $x(site_url('')) . '</link>'
            . '<description>오늘이야기 커뮤니티의 최신 글</description>'
            . '<language>ko</language>'
            . '<atom:link href="' . $x(site_url('rss.xml')) . '" rel="self" type="application/rss+xml"/>' . "\n";
        if ($items) $out .= '<lastBuildDate>' . date('r', strtotime($items[0]['created_at'])) . '</lastBuildDate>' . "\n";
        foreach ($items as $p) {
            $url = site_url('community/' . $p['board'] . '/' . $p['id']);
            $out .= '<item><title>' . $x($p['title']) . '</title>'
                . '<link>' . $x($url) . '</link>'
                . '<guid isPermaLink="true">' . $x($url) . '</guid>'
                . '<pubDate>' . date('r', strtotime($p['created_at'])) . '</pubDate>'
                . '<description>' . $x($p['excerpt']) . '</description></item>' . "\n";
        }
        $out .= '</channel></rss>';
        $this->output->set_content_type('application/rss+xml', 'utf-8')->set_output($out);
    }

    const SITEMAP_TTL = 3600;   // 사이트맵은 쿼리가 많아서 1시간 동안 파일로 보관 (검색봇이 자주 와도 DB 를 덜 씀)

    public function sitemap()
    {
        // 같은 주소·같은 날짜의 사이트맵이 1시간 안에 만들어져 있으면 그대로 내보냄. 파일을 지우면 바로 새로 만듦
        $cache = APPPATH . 'cache/sitemap_' . md5(site_url() . date('Ymd')) . '.xml';
        if (is_file($cache) && time() - filemtime($cache) < self::SITEMAP_TTL) {
            $this->output->set_content_type('application/xml', 'utf-8')->set_output(file_get_contents($cache));
            return;
        }
        $this->load->model(array('post_model', 'place_model', 'category_model', 'show_model'));
        $u = array();
        $add = function ($path, $lastmod = NULL, $freq = 'weekly') use (&$u) { $u[] = array(site_url($path), $lastmod, $freq); };
        // 오늘의 운세: 오늘·띠별(매일 바뀜) + 어제~일주일 뒤 날짜별 + 오늘·내일의 날짜×띠 (나머지 날짜는 페이지 안 전날/다음날 링크로 연결)
        $this->load->library('fortune_daily');
        $today = date('Y-m-d');
        $add('today', $today, 'daily');
        foreach (Fortune_daily::SLUGS as $sl) $add('today/' . $sl, $today, 'daily');
        // 날짜별·주별 주소는 noindex 라 사이트맵에 넣지 않음 (오늘/이번 주 대표 주소만)
        // 이번 주 운세: 이번 주·띠별(매주 바뀜) + (주별 주소는 noindex 라 제외)
        $this->load->library('fortune_weekly');
        $mon = Fortune_weekly::monday(Fortune_daily::parse_ymd($today));
        $add('week', Fortune_daily::iso($mon), 'weekly');
        foreach (Fortune_daily::SLUGS as $sl) $add('week/' . $sl, Fortune_daily::iso($mon), 'weekly');
        $this->load->library('fortune_newyear');
        $this->config->load('tarot');
        foreach ($this->config->item('tarot_cards') as $tc) $add('tarot/' . $tc['slug'], NULL, 'monthly');
        foreach (Fortune_newyear::years() as $ny) {
            $add('year/' . $ny, NULL, 'monthly');
            foreach (Fortune_daily::SLUGS as $sl) $add('year/' . $ny . '/' . $sl, NULL, 'monthly');
            foreach (Fortune_newyear::STEM_SLUGS as $sl) $add('year/' . $ny . '/day/' . $sl, NULL, 'monthly');
        }
        foreach (array('', 'saju', 'saju/match', 'tarot', 'movies', 'travel', 'travel/list', 'travel/calendar', 'travel/guide', 'show', 'show/rank', 'about', 'contact', 'privacy', 'community', 'diary', 'play', 'test', 'test/mbti', 'test/animal', 'test/rpg', 'test/meme', 'lotto', 'game/reaction', 'game/aim', 'game/typing', 'game/ladder') as $p) $add($p, NULL, ($p === 'movies') ? 'daily' : 'weekly');
        $this->config->load('games', TRUE);
        foreach (array('puzzle', 'arcade', 'board', 'daily') as $gk) $add($gk, NULL, 'weekly');
        foreach ($this->config->item('games', 'games') as $gkey => $gm) {
            $add($gkey, NULL, strpos($gkey, 'daily/') === 0 ? 'daily' : 'weekly');
            if (! empty($gm['levels'])) foreach ($gm['levels'] as $lv => $_) $add($gkey . '/' . $lv, NULL, 'weekly');
        }
        // 시즌 기획: 허브와 진행 중·30일 안에 시작하는 시즌 (그 밖의 시즌 화면은 noindex 라 넣지 않음)
        $this->load->library('season_hub');
        $add('season', $today, 'weekly');
        foreach ($this->season_hub->all() as $sk => $ss) if ($this->season_hub->indexable($ss)) $add('season/' . $sk, $today, 'daily');
        // 매거진 (예전 블로그): 목록·카테고리·발행된 글
        $add('stories', NULL, 'weekly');
        foreach ($this->category_model->all_with_counts() as $c) if ((int) $c['post_count'] > 0) $add('stories/category/' . $c['slug']);   // 빈 카테고리는 빼고
        foreach ($this->post_model->sitemap_rows() as $p) $add('stories/' . $p['slug'], substr($p['updated_at'] ?: $p['published_at'], 0, 10), 'monthly');
        // 커뮤니티: 게시판과 공개 글 (숨김 글·탈퇴 회원 글 제외)
        if ($this->db->table_exists('boards') && $this->db->table_exists('board_posts')) {
            $this->load->model('board_model');
            foreach ($this->board_model->listed() as $bk => $bd) if (! in_array($bd['kind'], array('meetup', 'diary'), TRUE)) $add('community/' . $bk, NULL, 'daily');
            // 개별 글: 색인을 허용한 게시판(Board_model::INDEX_BOARDS, 자유게시판·후기)의 공개 글만
            foreach ($this->board_model->sitemap_rows(2000) as $bp) $add('community/' . $bp['board'] . '/' . $bp['id'], substr($bp['updated_at'] ?: $bp['created_at'], 0, 10), 'weekly');
        }
        // 오늘이야기: 공개된 이야기만 (나만 보기·숨김 글은 noindex 이므로 제외)
        if ($this->db->table_exists('diaries')) {
            $this->load->model('diary_model');
            foreach ($this->diary_model->sitemap_rows(2000) as $dr) $add('diary/' . $dr['id'], substr($dr['updated_at'] ?: $dr['created_at'], 0, 10), 'weekly');
        }
        foreach ($this->place_model->available_months() as $ym) $add('travel/month/' . $ym);
        foreach ($this->place_model->region_map() as $code => $n) $add('travel/region/' . $code);
        // 롱테일 허브: 지역 × 월(행사 3개 이상인 조합만, 페이지도 같은 기준), 이번 주말(전국 + 행사 3개 이상인 지역)
        $hub = $this->place_model->hub_matrix();
        foreach ($hub as $hc => $hmonths) foreach ($hmonths as $hym => $hn) $add('travel/region/' . $hc . '/' . $hym, $today, 'weekly');
        $add('travel/weekend', $today, 'daily');
        // 공연 허브: 장르·지역·장르×지역 중 공연이 3개 이상인 것만 (페이지도 같은 기준)
        if ($this->db->table_exists('shows')) {
            $sx = $this->show_model->hub_matrix();
            $areaSum = array(); $genreSum = array();
            foreach ($sx['cells'] as $sg => $byArea) foreach ($byArea as $sa => $sn) {
                $genreSum[$sg] = ($genreSum[$sg] ?? 0) + $sn; $areaSum[$sa] = ($areaSum[$sa] ?? 0) + $sn;
                if ($sn >= Show_model::HUB_MIN && ($hp = show_hub_path($sg, $sa)) !== '') $add($hp, $today, 'daily');
            }
            foreach ($genreSum as $sg => $sn) if ($sn >= Show_model::HUB_MIN && ($hp = show_hub_path($sg)) !== '') $add($hp, $today, 'daily');
            foreach ($areaSum as $sa => $sn) if ($sn >= Show_model::HUB_MIN && ($hp = show_hub_path('', $sa)) !== '') $add($hp, $today, 'daily');
        }
        $this->load->library('mood_picks');
        list($wf, $wt) = Mood_picks::window(today_ymd());
        $wk = array();
        foreach ($this->place_model->festivals_between($wf, $wt) as $wfs) $wk[$wfs['region']] = (isset($wk[$wfs['region']]) ? $wk[$wfs['region']] : 0) + 1;
        foreach ($wk as $wc => $wn) if ($wn >= Place_model::HUB_MIN) $add('travel/weekend/' . $wc, $today, 'daily');
        $this->load->library('travel_guide');
        if ($this->travel_guide->ready()) foreach (array_keys($this->travel_guide->themes()) as $k) $add('travel/guide/' . $k, NULL, 'weekly');
        if ($this->travel_guide->ready()) { $add('travel/wellness', NULL, 'weekly'); foreach (array_keys($this->travel_guide->wellness()) as $k) $add('travel/wellness/' . $k, NULL, 'weekly'); }
        foreach ($this->place_model->sitemap_rows() as $p) $add('travel/' . ($p['kind'] === 'festival' ? 'festival' : 'place') . '/' . $p['contentid'], substr($p['fetched_at'], 0, 10), 'weekly');

        // 영화 상세: 최근 60일 안에 순위에 있었고 내용이 충분한 영화만 (기준은 app_helper 의 movie_indexable)
        $this->load->model('movie_model');
        $this->load->model('exhibit_model');
        if ($this->exhibit_model->ready()) {
            $add('exhibit', NULL, 'daily');
            foreach ($this->exhibit_model->sitemap_rows(500) as $ex) $add('exhibit/' . $ex['seq'], substr($ex['fetched_at'], 0, 10), 'weekly');
        }
        foreach ($this->movie_model->sitemap_rows(60) as $mv) $add('movies/' . $mv['movie_cd'], $mv['last_date'], 'weekly');

        if ($this->db->table_exists('shows')) foreach ($this->show_model->sitemap_rows() as $sh) $add('show/' . $sh['show_id'], substr($sh['fetched_at'], 0, 10), 'weekly');

        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($u as $r) {
            $x .= '<url><loc>' . htmlspecialchars($r[0], ENT_XML1) . '</loc>' . ($r[1] ? '<lastmod>' . $r[1] . '</lastmod>' : '') . '<changefreq>' . $r[2] . '</changefreq></url>' . "\n";
        }
        $x .= '</urlset>';
        $this->output->set_content_type('application/xml', 'utf-8')->set_output($x);
        foreach (glob(APPPATH . 'cache/sitemap_*.xml') ?: array() as $old) if ($old !== $cache) @unlink($old);   // 어제 것 정리
        @file_put_contents($cache, $x, LOCK_EX);
    }
}
