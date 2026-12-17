<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 여행 정보 테마: 설정(config/travel_guide.php) 읽기, 지금 달에 맞춘 순서, 오늘의 추천, 안내 글 만들기
 */
class Travel_guide
{
    private $CI;
    private $themes;
    private $wellness;   // 웰니스 분야 (config/wellness.php, 키 w-…). 장소 카드·장소 페이지에서 테마처럼 보이게만 쓰고, 계절 순서·여행 정보 수집에는 넣지 않음

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('travel_guide', TRUE);
        $this->themes = (array) $this->CI->config->item('travel_themes', 'travel_guide');
        $this->CI->config->load('wellness', TRUE);
        $this->wellness = (array) $this->CI->config->item('wellness_themes', 'wellness');
    }

    public function wellness() { return $this->wellness; }

    public static function is_wellness($key) { return strpos((string) $key, 'w-') === 0; }

    /** 테마(또는 웰니스 분야) 페이지 주소 */
    public function url($key) { return site_url((self::is_wellness($key) ? 'travel/wellness/' : 'travel/guide/') . $key); }

    /** DB 에 테마 연결 테이블이 있는가 (SQL 적용 전에도 사이트가 깨지지 않게) */
    public function ready()
    {
        static $ok = NULL;
        if ($ok === NULL) $ok = $this->CI->db->table_exists('place_themes') && $this->CI->db->field_exists('ctype', 'places');
        return $ok;
    }

    public function themes() { return $this->themes; }

    /** 여행 테마 또는 웰니스 분야 하나 (웰니스는 months/peak 없음 → 여행 정보 테마 페이지에는 쓰지 않음) */
    public function theme($key)
    {
        if (isset($this->themes[$key])) return $this->themes[$key];
        return isset($this->wellness[$key]) ? $this->wellness[$key] : NULL;
    }

    /** 이 달의 가중치: 가장 좋은 달 3, 갈 만한 달 2, 그 밖 0 (먹거리처럼 사철 테마는 1) */
    public function weight($t, $month)
    {
        if (in_array($month, $t['peak'], TRUE)) return 3;
        if (count($t['months']) === 12) return 1;
        return in_array($month, $t['months'], TRUE) ? 2 : 0;
    }

    /** 지금 달에 맞는 순서로 정렬한 테마들: key => 테마(+ weight, in_season) */
    public function ranked($month)
    {
        $out = array(); $i = 0;
        foreach ($this->themes as $k => $t) {
            $w = $this->weight($t, (int) $month);
            $out[$k] = $t + array('key' => $k, 'weight' => $w, 'in_season' => $w >= 2, '_i' => $i++);
        }
        uasort($out, function ($a, $b) { return $b['weight'] <=> $a['weight'] ?: $a['_i'] <=> $b['_i']; });
        return $out;
    }

    /** 오늘 보여 줄 테마 하나: 지금 제철인 테마들 중에서 날짜마다 돌아가며 (사철 테마는 제철이 없을 때만) */
    public function today_theme($month, $seed)
    {
        $r = $this->ranked($month);
        $season = array_values(array_filter($r, function ($t) { return $t['in_season']; }));
        if (! $season) $season = array_values($r);
        return $season[(int) $seed % count($season)];
    }

    /** 이 달에 가기 좋은 테마 하나를 무작위로: 가장 좋은 달(3)이 갈 만한 달(2)보다 더 자주 나옴. 사철 테마는 제철이 없을 때만 */
    public function month_random_theme($month)
    {
        $pool = array();
        foreach ($this->ranked($month) as $k => $t) {
            if (! $t['in_season'] || count($t['months']) === 12) continue;
            for ($i = 0; $i < $t['weight']; $i++) $pool[] = $k;
        }
        if (! $pool) foreach ($this->ranked($month) as $k => $t) $pool[] = $k;
        $k = $pool[mt_rand(0, count($pool) - 1)];
        return $this->themes[$k] + array('key' => $k);
    }

    /** 장소 한 곳을 소개하는 글 (API 설명이 없을 때 쓰는, 테마와 지역으로 만든 안내 글) */
    public function blurb($p, $theme_key, $regions)
    {
        $t = $this->theme($theme_key);
        if (! $t) return '';
        if (! empty($p['overview'])) return truncate_text($p['overview'], 90);
        $where = region_label($p['region'], $regions);
        $s = ($where !== '' ? $where . '의 ' : '') . '「' . $p['title'] . '」';
        $tail = array(
            'autumn' => '은(는) 가을 단풍 구경으로 이름난 곳이에요.', 'reeds' => '은(는) 가을 들판과 억새·갈대 풍경을 즐기기 좋은 곳이에요.',
            'spring' => '은(는) 봄꽃이 필 무렵 많은 사람이 찾는 꽃나들이 명소예요.', 'beach' => '은(는) 여름 바다 나들이로 사랑받는 곳이에요.',
            'valley' => '은(는) 더운 날 발을 담그고 쉬어 가기 좋은 물가예요.', 'winter' => '은(는) 눈 덮인 겨울 풍경을 만나기 좋은 곳이에요.',
            'sunrise' => '은(는) 해돋이·해넘이 풍경으로 알려진 곳이에요.', 'island' => '은(는) 배를 타고 느긋하게 둘러보기 좋은 섬 여행지예요.',
            'forest' => '은(는) 숲길을 천천히 걷기 좋은 곳이에요.', 'hotspring' => '은(는) 따뜻한 물에 몸을 녹이며 쉬어 가기 좋은 곳이에요.',
            'foodstreet' => '은(는) 여러 가게를 둘러보며 지역 먹거리를 맛보기 좋은 곳이에요.', 'market' => '은(는) 시장 구경과 간식 한 입을 함께 즐기기 좋은 곳이에요.',
            'seafood' => '은(는) 제철 해산물을 맛보기 좋은 곳이에요.',
            'w-spa' => '은(는) 따뜻한 물에 몸을 담그고 쉬어 가기 좋은 곳이에요.', 'w-jjim' => '은(는) 뜨끈하게 땀을 내고 쉬어 가기 좋은 찜질방이에요.',
            'w-hanbang' => '은(는) 한방 체험을 즐길 수 있는 곳이에요.', 'w-healing' => '은(는) 조용히 마음을 쉬게 하기 좋은 곳이에요.',
            'w-beauty' => '은(는) 관리와 휴식을 함께 즐길 수 있는 곳이에요.', 'w-nature' => '은(는) 자연 속에서 천천히 쉬어 가기 좋은 곳이에요.',
            'w-etc' => '은(는) 웰니스 여행으로 들러 보기 좋은 곳이에요.',
        );
        return $s . (isset($tail[$theme_key]) ? $tail[$theme_key] : '은(는) 가 볼 만한 곳이에요.');
    }

    /** 지금 달 안내 한 줄 (허브 맨 위) */
    public function month_line($month, $ranked)
    {
        $names = array();
        foreach ($ranked as $t) if ($t['in_season'] && $t['weight'] >= 2 && count($names) < 3 && count($t['months']) < 12) $names[] = $t['name'];
        if (! $names) return (int) $month . '월에는 사철 즐길 수 있는 먹거리 여행을 추천해요.';
        return (int) $month . '월에는 ' . implode(', ', $names) . '을(를) 추천해요.';
    }
}
