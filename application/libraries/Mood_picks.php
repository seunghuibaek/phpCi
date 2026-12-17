<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 홈 "상황별로 골라 보기": 가족과 · 데이트 · 비 오는 날 · 혼자서.
 * 새 데이터 없이 기존 축제(places)·공연(shows) 필드를 규칙으로 나눕니다 (하루 단위로 순서만 바뀜).
 *   기간: 평일엔 이번 주말(토~일), 토·일요일엔 오늘~일요일
 *   공연: 장르·태그(아동·가족, 페스티벌 등)·관람연령  / 축제: 제목 키워드
 *   비 오는 날: 야외 행사(페스티벌 태그)가 아닌 공연 + 실내 키워드 축제 (기상청 예보는 쓰지 않음)
 */
class Mood_picks
{
    const PER_MOOD = 4;

    /** 키 => [칩 글자, 한 줄 소개(누구에게 맞는지)] */
    public static $MOODS = array(
        'family' => array('가족과', '아이와 함께 가기 좋은 공연·행사'),
        'date'   => array('데이트', '분위기 있게 둘이 가기 좋은 곳'),
        'rain'   => array('비 오는 날', '비가 와도 괜찮은 실내 위주'),
        'solo'   => array('혼자서', '조용히 혼자 즐기기 좋은 공연·전시'),
    );

    private static $FEST = array(
        'family' => '/어린이|가족|키즈|체험|동화|아이들|놀이/u',
        'date'   => '/야경|빛|불빛|조명|일루미|별빛|루미|트리|크리스마스|마켓|불꽃|야시장|야간|달빛|낭만/u',
        'rain'   => '/실내|박람회|전시|페어|엑스포|박물관|도서|북페|아트/u',
        'solo'   => '/전시|책|북|영화|사진|아트|예술|독서|사색|미술/u',
    );

    public function __construct()
    {
        $this->CI =& get_instance();
    }
    private $CI;

    /** 지금 보여 줄 기간 [시작, 끝, 이름] */
    public static function window($today)
    {
        $ts = mktime(12, 0, 0, (int) substr($today, 4, 2), (int) substr($today, 6, 2), (int) substr($today, 0, 4));
        $dow = (int) date('w', $ts);
        $from = $dow === 6 || $dow === 0 ? $today : date('Ymd', $ts + (6 - $dow) * 86400);
        $to = $dow === 0 ? $today : date('Ymd', $ts + ((7 - $dow) % 7) * 86400);
        return array($from, $to, '이번 주말');
    }

    /** @param array $festivals Place_model::live_festivals() 결과. 반환: 상황 키 => 카드 배열(최대 4), 비어 있는 상황은 뺌 */
    public function build($today, $festivals, $regions)
    {
        list($from, $to) = self::window($today);
        $items = array();   // 카드로 쓸 공통 모양

        foreach ($festivals as $p) {
            if ($p['start_dt'] > $to || $p['end_dt'] < $from) continue;
            $img = place_image($p);
            if ($img === '' || ! festival_indexable($p['end_dt'], mb_strlen(trim((string) $p['overview'])), $today)) continue;
            $moods = array();
            foreach (self::$FEST as $k => $re) if (preg_match($re, $p['title'])) $moods[] = $k;
            if (! $moods) continue;
            $items[] = array('type' => 'festival', 'id' => $p['contentid'], 'url' => site_url('travel/festival/' . $p['contentid']), 'title' => $p['title'], 'img' => $img,
                'meta' => trim(region_label($p['region'], $regions) . ' · ' . place_period($p), ' ·'), 'moods' => $moods);
        }

        if ($this->CI->db->table_exists('shows')) {
            $this->CI->load->model('show_model');
            foreach ($this->CI->show_model->window_rows($from, $to, 300) as $s) {
                $moods = self::show_moods($s);
                if (! $moods) continue;
                $items[] = array('type' => 'show', 'id' => $s['show_id'], 'url' => site_url('show/' . $s['show_id']), 'title' => $s['title'], 'img' => show_img($s['poster']),
                    'meta' => implode(' · ', array_filter(array($s['genre'], show_area_short($s['area'])))), 'moods' => $moods);
            }
        }

        $day = (int) floor(time() / 86400);
        $out = array();
        foreach (array_keys(self::$MOODS) as $k) {
            $f = $sh = array();
            foreach ($items as $it) {
                if (! in_array($k, $it['moods'], TRUE)) continue;
                if ($it['type'] === 'show') $sh[] = $it; else $f[] = $it;
            }
            $rot = function ($a, $b) use ($day) { return crc32($a['id'] . $day) <=> crc32($b['id'] . $day); };
            usort($f, $rot); usort($sh, $rot);
            // 공연·축제를 섞어서 (각 2개씩, 모자라면 다른 쪽으로 채움)
            $pick = array_merge(array_slice($sh, 0, 2), array_slice($f, 0, 2));
            $pick = array_merge($pick, array_slice($sh, 2, self::PER_MOOD), array_slice($f, 2, self::PER_MOOD));
            $pick = array_slice($pick, 0, self::PER_MOOD);
            if (count($pick) >= 2) $out[$k] = $pick;
        }
        return $out;
    }

    private static function show_moods($s)
    {
        $g = (string) $s['genre']; $tags = (string) $s['tags']; $age = (string) $s['age']; $t = (string) $s['title'];
        $outdoor = mb_strpos($tags, '페스티벌') !== FALSE;
        $kids = mb_strpos($tags, '아동') !== FALSE || preg_match('/어린이|키즈|가족|동화/u', $t) || mb_strpos($g, '서커스') !== FALSE;
        $adult = preg_match('/19세|청소년\s*관람불가/u', $age);
        $m = array();
        if ($kids && ! $adult) $m[] = 'family';
        if (! $kids && ! $adult && preg_match('/뮤지컬|대중음악|연극/u', $g)) $m[] = 'date';
        if (! $outdoor) $m[] = 'rain';
        if (! $kids && preg_match('/서양음악|클래식|한국음악|국악|무용|연극|복합/u', $g)) $m[] = 'solo';
        return $m;
    }
}
