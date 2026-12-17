<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 통합 검색 /search?q=검색어 (헤더 검색의 "전체")
 * 축제·행사 / 공연 / 여행지 / 영화 / 게임·테스트 / 매거진 / 커뮤니티 를 분류별로 최대 PER 건씩 보여 주고,
 * 목록 화면이 검색을 지원하는 분류(축제·공연)는 "모두 보기"로 그 화면에 이어 줍니다.
 * 검색 결과 화면은 검색엔진 색인 제외(noindex).
 */
class Search extends Public_Controller
{
    const PER = 6;

    public function index()
    {
        $q = trim(preg_replace('/\s+/u', ' ', (string) $this->input->get('q')));
        $q = mb_check_encoding($q, 'UTF-8') ? mb_substr($q, 0, 30) : '';
        $groups = $q !== '' ? $this->collect($q) : array();
        $total = 0;
        foreach ($groups as $g) $total += $g['count'];
        $this->meta = array(
            'description' => '축제·공연·여행지·영화·게임·글을 한 번에 찾아보세요.',
            'noindex' => TRUE, 'wide' => TRUE, 'body_class' => 'pg-search',
        );
        $this->render('search/index', array('q' => $q, 'groups' => $groups, 'total' => $total));
    }

    /** 분류별 결과. 반환: 결과가 있는 분류만 array(key, icon, title, count, more, rows => array(url, title, meta)) */
    private function collect($q)
    {
        $out = array();
        $today = today_ymd();
        $this->load->model(array('place_model', 'board_model', 'post_model', 'movie_model'));
        $regions = $this->place_model->region_map();

        // 축제·행사: 끝나지 않은 축제 (헤더 축제 검색과 같은 기준: 이름·지역·주소)
        $fs = array();
        foreach ($this->place_model->live_festivals() as $f) {
            if (mb_stripos($f['title'] . ' ' . region_label($f['region'], $regions) . ' ' . (string) $f['addr'], $q) !== FALSE) $fs[] = $f;
        }
        usort($fs, function ($a, $b) { return strcmp($a['start_dt'], $b['start_dt']); });
        $out[] = array('key' => 'festival', 'icon' => '🎪', 'title' => '축제·행사', 'count' => count($fs),
            'more' => site_url('travel/list') . '?q=' . rawurlencode($q),
            'rows' => array_map(function ($f) use ($regions, $today) {
                return array('url' => site_url('travel/festival/' . $f['contentid']), 'title' => $f['title'],
                    'meta' => trim(region_label($f['region'], $regions) . ' · ' . place_period($f) . ' · ' . place_badge($f, $today), ' ·'));
            }, array_slice($fs, 0, self::PER)));

        // 공연: 진행 중·예정 공연 (공연명·공연장)
        if ($this->db->table_exists('shows')) {
            $this->load->model('show_model');
            $f = array('state' => 'all', 'genre' => '', 'area' => '', 'q' => $q);
            $out[] = array('key' => 'show', 'icon' => '🎭', 'title' => '공연', 'count' => $this->show_model->count($f),
                'more' => site_url('show') . '?state=all&q=' . rawurlencode($q),
                'rows' => array_map(function ($s) {
                    return array('url' => site_url('show/' . $s['show_id']), 'title' => $s['title'],
                        'meta' => trim($s['genre'] . ' · ' . show_area_short($s['area']) . ' ' . $s['venue'] . ' · ' . show_period($s), ' ·'));
                }, $this->show_model->search($f, self::PER, 0)));
        }

        // 여행지: 관광지·여행 코스 (이름·주소)
        $sp = $this->place_model->search_spots($q, self::PER);
        $out[] = array('key' => 'place', 'icon' => '📍', 'title' => '여행지', 'count' => $sp['count'], 'more' => '',
            'rows' => array_map(function ($p) use ($regions) {
                return array('url' => site_url('travel/place/' . $p['contentid']), 'title' => $p['title'],
                    'meta' => trim(region_label($p['region'], $regions) . ' · ' . (string) $p['addr'], ' ·'));
            }, $sp['rows']));

        // 영화: 박스오피스에 올랐던 영화
        $mv = $this->movie_model->search($q, self::PER);
        $out[] = array('key' => 'movie', 'icon' => '🎬', 'title' => '영화', 'count' => $mv['count'], 'more' => '',
            'rows' => array_map(function ($m) {
                return array('url' => site_url('movies/' . $m['movie_cd']), 'title' => $m['name'],
                    'meta' => ($m['open_dt'] !== '' ? '개봉 ' . $m['open_dt'] . ' · ' : '') . '최근 순위 ' . $m['last_date']);
            }, $mv['rows']));

        // 게임·테스트·운세: 놀이터 목록 (이름·설명·분류)
        $pl = array();
        foreach (array_merge(play_items(), games_all()) as $it) {
            if (mb_stripos($it['title'] . ' ' . $it['desc'] . ' ' . $it['group'], $q) !== FALSE) $pl[] = $it;
        }
        $out[] = array('key' => 'play', 'icon' => '🎮', 'title' => '게임·테스트', 'count' => count($pl), 'more' => '',
            'rows' => array_map(function ($it) {
                return array('url' => site_url($it['slug']), 'title' => $it['title'], 'meta' => $it['group'] . ' · ' . $it['desc']);
            }, array_slice($pl, 0, self::PER)));

        // 매거진 글
        $ps = $this->post_model->search_public($q, self::PER);
        $out[] = array('key' => 'stories', 'icon' => '📰', 'title' => '매거진', 'count' => $ps['count'], 'more' => '',
            'rows' => array_map(function ($p) {
                return array('url' => site_url('stories/' . $p['slug']), 'title' => $p['title'],
                    'meta' => trim((string) $p['category_name'] . ' · ' . substr((string) $p['published_at'], 0, 10), ' ·'));
            }, $ps['rows']));

        // 커뮤니티 글
        $bs = $this->board_model->search_public($q, self::PER);
        $boards = $this->board_model->ready() ? $this->board_model->enabled() : array();
        $out[] = array('key' => 'community', 'icon' => '💬', 'title' => '커뮤니티', 'count' => $bs['count'], 'more' => '',
            'rows' => array_map(function ($p) use ($boards) {
                return array('url' => site_url('community/' . $p['board'] . '/' . $p['id']), 'title' => $p['title'],
                    'meta' => trim((isset($boards[$p['board']]) ? $boards[$p['board']]['name'] : '') . ' · ' . $p['nickname'] . ' · ' . substr($p['created_at'], 0, 10), ' ·'));
            }, $bs['rows']));

        return array_values(array_filter($out, function ($g) { return $g['count'] > 0; }));
    }
}
