<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 시즌 기획 허브 (config/seasons.php)
 *  - 날짜만으로 지금 시즌을 고름 (DB 없음 → 헤더처럼 모든 화면에서 불러도 가벼움)
 *  - collect(): 시즌 키워드가 이름에 들어 있는 축제·공연·매거진 글 + 여행 테마 + 즐길 거리
 */
class Season_hub
{
    private $CI;
    private $seasons;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('seasons', TRUE);
        $this->seasons = (array) $this->CI->config->item('seasons', 'seasons');
    }

    public function keys() { return array_keys($this->seasons); }

    /**
     * 시즌 하나 + 날짜 계산 값. $today: Y-m-d (생략하면 오늘)
     * 추가 값: key, active(지금 시즌인가), year(제목 연도), title({year} 바꾼 제목), start / end(이번 또는 다음 시즌의 Y-m-d), period(사람이 읽는 기간)
     */
    public function get($key, $today = NULL)
    {
        if (! isset($this->seasons[$key])) return NULL;
        $s = $this->seasons[$key];
        $today = $today ?: date('Y-m-d');
        $y = (int) substr($today, 0, 4);
        $md = substr($today, 5);
        $wrap = $s['to'] < $s['from'];   // 해를 넘기는 시즌 (예: 12-20 ~ 01-20)
        if (! $wrap) {
            $active = $md >= $s['from'] && $md <= $s['to'];
            $sy = ($md > $s['to']) ? $y + 1 : $y;   // 이미 지났으면 내년 시즌
            $start = $sy . '-' . $s['from']; $end = $sy . '-' . $s['to']; $year = $sy;
        } else {
            $active = $md >= $s['from'] || $md <= $s['to'];
            if ($md <= $s['to']) { $start = ($y - 1) . '-' . $s['from']; $end = $y . '-' . $s['to']; }
            else { $start = $y . '-' . $s['from']; $end = ($y + 1) . '-' . $s['to']; }
            $year = (int) substr($end, 0, 4);
        }
        $fmt = function ($d) { return (int) substr($d, 5, 2) . '월 ' . (int) substr($d, 8, 2) . '일'; };
        return array_merge($s, array(
            'key' => $key, 'active' => $active, 'year' => $year, 'start' => $start, 'end' => $end,
            'title' => str_replace(array('{year}', '{span}'), array((string) $year, substr($start, 0, 4) === substr($end, 0, 4) ? substr($start, 0, 4) : substr($start, 0, 4) . '~' . substr($end, 0, 4)), $s['title']),
            'period' => $fmt($start) . ' ~ ' . $fmt($end),
        ));
    }

    /** 지금 진행 중인 시즌들 (config 순서) */
    public function active($today = NULL)
    {
        $out = array();
        foreach ($this->keys() as $k) { $s = $this->get($k, $today); if ($s['active']) $out[$k] = $s; }
        return $out;
    }

    /** 시즌 화면을 채울 때인가: 진행 중이거나 30일 안에 시작 (미리 등록된 축제·공연을 먼저 보여 줌) */
    public function is_open($s, $today = NULL)
    {
        if ($s['active']) return TRUE;
        return strtotime($s['start']) - strtotime($today ?: date('Y-m-d')) <= 30 * 86400;
    }

    /** 색인 기준 (시즌 화면 noindex 와 sitemap.xml 공용): 채울 때인 시즌이고 모인 축제·공연이 3개 이상. $data 는 collect() 결과(없으면 새로 셈) */
    public function indexable($s, $data = NULL)
    {
        if (! $this->is_open($s)) return FALSE;
        if ($data === NULL) $data = $this->collect($s);
        return count($data['fests']) + $data['shows']['count'] >= 3;
    }

    /** 대표 시즌 (홈·헤더용). 없으면 NULL */
    public function primary($today = NULL)
    {
        $a = $this->active($today);
        return $a ? reset($a) : NULL;
    }

    /** 모든 시즌: 진행 중 먼저, 그다음 곧 시작하는 순 */
    public function all($today = NULL)
    {
        $out = array();
        foreach ($this->keys() as $k) $out[$k] = $this->get($k, $today);
        uasort($out, function ($a, $b) {
            if ($a['active'] !== $b['active']) return $a['active'] ? -1 : 1;
            return strcmp($a['start'], $b['start']);
        });
        return $out;
    }

    private static function hit($title, $words)
    {
        foreach ($words as $w) if ($w !== '' && mb_stripos((string) $title, $w) !== FALSE) return TRUE;
        return FALSE;
    }

    /** 이름에 시즌 키워드가 있는 끝나지 않은 축제 (진행 중 = 곧 끝나는 순 → 예정 = 곧 시작하는 순) */
    public function festivals($s)
    {
        if (empty($s['fest'])) return array();
        $this->CI->load->model('place_model');
        $today = today_ymd();
        $on = array(); $up = array();
        foreach ($this->CI->place_model->live_festivals() as $f) {
            if (! self::hit($f['title'], $s['fest'])) continue;
            if (place_status($f, $today) === 'ongoing') $on[] = $f; else $up[] = $f;
        }
        usort($on, function ($a, $b) { return strcmp($a['end_dt'], $b['end_dt']); });
        usort($up, function ($a, $b) { return strcmp($a['start_dt'], $b['start_dt']); });
        return array_merge($on, $up);
    }

    /** 시즌 화면에 필요한 것 모두. 반환: fests, shows(array(rows, count)), posts, themes, links */
    public function collect($s)
    {
        $CI = $this->CI;
        $out = array('fests' => $this->festivals($s), 'shows' => array('rows' => array(), 'count' => 0), 'posts' => array(), 'themes' => array(), 'links' => array());
        if (! empty($s['show']) && $CI->db->table_exists('shows')) {
            $CI->load->model('show_model');
            $out['shows'] = $CI->show_model->match_titles($s['show'], 12);
        }
        $CI->load->model('post_model');
        $out['posts'] = $CI->post_model->match_titles(array_merge($s['fest'], $s['show']), 3);
        $CI->load->library('travel_guide');
        if ($CI->travel_guide->ready()) {
            foreach ($s['themes'] as $tk) {
                $t = $CI->travel_guide->theme($tk);
                if ($t) $out['themes'][] = array('url' => $CI->travel_guide->url($tk), 'icon' => $t['icon'], 'tone' => $t['tone'], 'title' => $t['name'], 'desc' => $t['tagline']);
            }
        }
        foreach ($s['links'] as $l) $out['links'][] = array('url' => site_url($l[2]), 'icon' => $l[0], 'title' => $l[1], 'desc' => $l[3]);
        return $out;
    }
}
