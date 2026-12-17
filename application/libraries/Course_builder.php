<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 주말 나들이 코스 빌더
 *  - candidates(): 축제·관광지 상세의 "코스 만들기" 후보 (근처 가볼 곳, 먹거리·맛집, 같은 주말 축제, 근처 공연)
 *  - stops() / route(): /course?s[]=f:축제&s[]=p:장소&s[]=s:공연 → 정류장 목록, 이동 거리·시간, 길찾기 링크, 이번 주말 운영 여부
 * 정류장 키: f:{축제 contentid} / p:{관광지·여행지·음식점 contentid} / s:{공연 show_id}
 * 맛집은 여행 정보 테마 수집(관광타입 39 음식점, places.kind='trip')에 쌓인 곳을 씀. 새로 수집하지 않음.
 * 거리는 직선거리 기준의 어림값 (길 사정에 따라 다름).
 */
class Course_builder
{
    const MAX_STOPS = 5;

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('place_model');
    }

    /** $today(Y-m-d 또는 Ymd, 생략하면 오늘)가 속한 주의 주말 토·일 (Ymd). 그날이 토·일이면 그 주말 */
    public static function weekend($today = NULL)
    {
        if ($today && preg_match('/^(\d{4})-?(\d{2})-?(\d{2})$/', $today, $m)) $today = $m[1] . '-' . $m[2] . '-' . $m[3];
        $t = $today ? strtotime($today) : time();
        $w = (int) date('N', $t);   // 1=월 … 7=일
        $sat = $w === 7 ? strtotime('-1 day', $t) : strtotime('+' . (6 - $w) . ' days', $t);
        return array(date('Ymd', $sat), date('Ymd', strtotime('+1 day', $sat)));
    }

    /** 주소의 d(토요일 Ymd)가 올바르면 그 주말, 아니면 이번 주말 (지난주~1년 뒤 토요일만 받음) */
    public static function pick_weekend($d)
    {
        $d = (string) $d;
        if (preg_match('/^\d{8}$/', $d) && date('N', strtotime($d)) === '6' && $d >= date('Ymd', strtotime('-7 days')) && $d <= date('Ymd', strtotime('+366 days'))) {
            return array($d, date('Ymd', strtotime($d . ' +1 day')));
        }
        return self::weekend();
    }

    /** "12월 5일(토)~6일(일)" */
    public static function weekend_label($sat, $sun)
    {
        $m1 = (int) substr($sat, 4, 2); $m2 = (int) substr($sun, 4, 2);
        return $m1 . '월 ' . (int) substr($sat, 6, 2) . '일(토)~' . ($m1 !== $m2 ? $m2 . '월 ' : '') . (int) substr($sun, 6, 2) . '일(일)';
    }

    private static function km($d) { return $d < 10 ? number_format($d, 1) . 'km' : round($d) . 'km'; }

    /**
     * 기준 장소 주변 후보. $base_key: 'f:…' 또는 'p:…', $p: places 행.
     * 반환: array(base, groups => array(array(title, icon, items => array(array(key, title, sub, checked)))))
     */
    public function candidates($base_key, $p)
    {
        $lat = (float) $p['mapy']; $lng = (float) $p['mapx'];
        if (! $lat || ! $lng) return NULL;
        // 아직 시작 전인 축제는 시작하는 주의 주말, 그 밖에는 이번 주말 기준
        $start = ($p['kind'] === 'festival' && (string) $p['start_dt'] > today_ymd()) ? (string) $p['start_dt'] : NULL;
        list($sat, $sun) = self::weekend($start);
        $from = max($sat, today_ymd());
        $pm = $this->CI->place_model;
        $groups = array();
        $mk = function ($title, $icon, $rows, $prefix, $idcol, $check) {
            $items = array();
            foreach ($rows as $i => $r) $items[] = array('key' => $prefix . ':' . $r[$idcol], 'title' => $r['title'], 'sub' => self::km($r['dist']) . (isset($r['when']) ? ' · ' . $r['when'] : ''), 'checked' => $check && $i === 0);
            return $items ? array('title' => $title, 'icon' => $icon, 'items' => $items) : NULL;
        };
        $groups[] = $mk('근처 가볼 만한 곳', '📍', $pm->near_geo($lat, $lng, 20, FALSE, 4, $p['contentid']), 'p', 'contentid', TRUE);
        $groups[] = $mk('먹거리·맛집', '🍽️', $pm->near_geo($lat, $lng, 10, TRUE, 4, $p['contentid']), 'p', 'contentid', TRUE);
        // 같은 주말에 열리는 다른 축제 (25km 안)
        $fs = array();
        foreach ($pm->live_festivals() as $f) {
            if ($f['contentid'] === $p['contentid'] || $f['start_dt'] > $sun || $f['end_dt'] < $from) continue;
            $d = place_distance_km($p, $f);
            if ($d <= 25) { $f['dist'] = $d; $f['when'] = place_period($f); $fs[] = $f; }
        }
        usort($fs, function ($a, $b) { return $a['dist'] <=> $b['dist']; });
        $groups[] = $mk('같은 주말 축제', '🎪', array_slice($fs, 0, 3), 'f', 'contentid', FALSE);
        if ($this->CI->db->table_exists('shows')) {
            $this->CI->load->model('show_model');
            $ss = $this->CI->show_model->near_period($lat, $lng, $from, $sun, 25, 3);
            foreach ($ss as &$s) $s['when'] = $s['venue'];
            unset($s);
            $groups[] = $mk('근처 공연 (이번 주말)', '🎭', $ss, 's', 'show_id', FALSE);
        }
        $groups = array_values(array_filter($groups));
        return $groups ? array('base' => $base_key, 'base_title' => $p['title'], 'groups' => $groups, 'weekend' => self::weekend_label($sat, $sun), 'sat' => $sat) : NULL;
    }

    /** 주소의 s 값들 → 정류장 (없는·숨긴 곳은 빼고, 중복 제거, 최대 MAX_STOPS) */
    public function stops($keys)
    {
        if (! is_array($keys)) $keys = explode(',', (string) $keys);
        $out = array(); $seen = array();
        $regions = $this->CI->place_model->region_map();
        $has_ctype = $this->CI->db->field_exists('ctype', 'places');
        foreach ($keys as $k) {
            if (count($out) >= self::MAX_STOPS) break;
            if (! preg_match('/^([fps]):([0-9A-Za-z]{1,40})$/', trim((string) $k), $m) || isset($seen[$m[0]])) continue;
            $seen[$m[0]] = TRUE;
            if ($m[1] === 's') {
                if (! $this->CI->db->table_exists('shows')) continue;
                $this->CI->load->model('show_model');
                $s = $this->CI->show_model->find($m[2]);
                if (! $s) continue;
                $v = $s['venue_info'];
                $out[] = array('key' => $m[0], 'kind' => 'show', 'icon' => '🎭', 'label' => '공연', 'title' => $s['title'], 'url' => site_url('show/' . $s['show_id']),
                    'img' => show_img($s['poster']), 'lat' => $v ? (float) $v['lat'] : 0, 'lng' => $v ? (float) $v['lon'] : 0, 'addr' => $v ? (string) $v['addr'] : '',
                    'meta' => trim($s['venue'] . ' · ' . show_period($s), ' ·'), 'start' => $s['start_dt'], 'end' => $s['end_dt'], 'region' => show_area_short($s['area']));
                continue;
            }
            $p = $this->CI->place_model->find($m[2]);
            if (! $p) continue;
            if ($m[1] === 'f' && $p['kind'] !== 'festival') continue;
            if ($m[1] === 'p' && ! in_array($p['kind'], array('spot', 'trip'), TRUE)) continue;
            $food = FALSE;
            if ($m[1] === 'p' && $has_ctype) {
                $row = $this->CI->db->select('ctype')->get_where('places', array('contentid' => $p['contentid']))->row_array();
                $food = $row && $row['ctype'] === '39';
            }
            $fest = $m[1] === 'f';
            $out[] = array('key' => $m[0], 'kind' => $fest ? 'festival' : ($food ? 'food' : 'place'), 'icon' => $fest ? '🎪' : ($food ? '🍽️' : '📍'),
                'label' => $fest ? '축제' : ($food ? '먹거리' : '가볼 곳'), 'title' => $p['title'],
                'url' => site_url(($fest ? 'travel/festival/' : 'travel/place/') . $p['contentid']), 'img' => place_image($p),
                'lat' => (float) $p['mapy'], 'lng' => (float) $p['mapx'], 'addr' => (string) $p['addr'],
                'meta' => $fest ? place_period($p) . ($p['addr'] !== '' ? ' · ' . $p['addr'] : '') : (string) $p['addr'],
                'start' => $fest ? $p['start_dt'] : NULL, 'end' => $fest ? $p['end_dt'] : NULL, 'region' => region_label($p['region'], $regions));
        }
        return $out;
    }

    /** 카카오맵 길찾기 (출발 → 도착) */
    private static function kakao_route($a, $b)
    {
        $nm = function ($s) { return rawurlencode(mb_substr(trim(preg_replace('/\s+/u', ' ', preg_replace('/[,\/]+/u', ' ', $s['title']))), 0, 40)); };
        return 'https://map.kakao.com/link/from/' . $nm($a) . ',' . $a['lat'] . ',' . $a['lng'] . '/to/' . $nm($b) . ',' . $b['lat'] . ',' . $b['lng'];
    }

    /**
     * 이동 거리·시간·길찾기와 이번 주말 운영 여부를 붙임.
     * 반환: stops(+ leg: km, min, mode, route / weekend: ok|off|NULL), total_km, weekend(라벨), title
     */
    public function route($stops, $custom_title = '', $d = '')
    {
        list($sat, $sun) = self::pick_weekend($d);
        list($this_sat) = self::weekend();
        $from = max($sat, today_ymd());
        $total = 0.0;
        foreach ($stops as $i => &$s) {
            $s['weekend'] = $s['start'] !== NULL ? (($s['start'] <= $sun && $s['end'] >= $from) ? 'ok' : 'off') : NULL;
            $s['leg'] = NULL;
            if ($i === 0) continue;
            $a = $stops[$i - 1];
            if (! $a['lat'] || ! $s['lat']) continue;
            $d = place_distance_km(array('mapy' => $a['lat'], 'mapx' => $a['lng']), array('mapy' => $s['lat'], 'mapx' => $s['lng']));
            if (! is_finite($d)) continue;
            $walk = $d < 1.2;
            $min = $walk ? max(3, (int) round($d / 4.5 * 60)) : max(5, (int) (ceil(($d / 35 * 60 + 5) / 5) * 5));   // 걷기 4.5km/h, 차 평균 35km/h + 주차 5분 (어림값)
            $time = $min >= 60 ? intdiv($min, 60) . '시간' . ($min % 60 ? ' ' . ($min % 60) . '분' : '') : $min . '분';
            $s['leg'] = array('km' => self::km($d), 'min' => $min, 'time' => $time, 'far' => $d > 60, 'mode' => $walk ? '🚶 걸어서' : '🚗 차로', 'route' => self::kakao_route($a, $s));
            $total += $d;
        }
        unset($s);
        $region = $stops ? $stops[0]['region'] : '';
        $title = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $custom_title)));
        $when = $sat === $this_sat ? '이번 주말' : (int) substr($sat, 4, 2) . '월 ' . (int) substr($sat, 6, 2) . '일 주말';
        $title = $title !== '' ? mb_substr($title, 0, 30) : $when . ' ' . ($region !== '' ? $region . ' ' : '') . '나들이 코스';
        return array('stops' => $stops, 'total_km' => $total > 0 ? self::km($total) : '', 'weekend' => self::weekend_label($sat, $sun), 'title' => $title, 'when' => $when);
    }
}
