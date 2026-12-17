<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 오늘의 운세 (서버에서 HTML 완성 → 검색엔진이 본문을 읽음)
 *
 *   /today                  오늘의 운세 (한국 날짜)
 *   /today/2026-11-30       날짜별 운세
 *   /today/rat              오늘의 띠별 운세 (rat ox tiger rabbit dragon snake horse sheep monkey rooster dog pig)
 *   /today/2026-11-30/rat   날짜별 띠 운세
 *
 * 주소는 _remap 에서 직접 해석합니다 (routes.php 는 'today' 한 줄만). 계산은 libraries/Fortune_daily.php.
 */
class Today extends Public_Controller
{
    const PAST_DAYS = 365;   // 날짜별 페이지: 오늘 기준 1년 전까지
    const AHEAD_DAYS = 31;   // ~ 한 달 뒤까지 (그 밖은 404: 끝없는 날짜 주소가 색인되지 않게)

    public function _remap($method, $params = array())
    {
        $this->load->library('fortune_daily');
        $seg = array_values(array_slice($this->uri->segment_array(), 1));   // 'today' 뒤의 주소 조각
        $today = $this->ymd_array(date('Y-m-d'));

        if (! $seg) return $this->day_page($today, TRUE);
        if (count($seg) > 2) show_404();

        $date = NULL; $slug = NULL;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $seg[0])) {
            $date = $this->ymd_array($seg[0]);
            if (! $date || ! $this->in_range($date, $today)) show_404();
            if (isset($seg[1])) $slug = $seg[1];
        } else {
            if (count($seg) > 1) show_404();
            $slug = $seg[0];
        }

        if ($slug === NULL) return $this->day_page($date, FALSE);
        $b = array_search($slug, Fortune_daily::SLUGS, TRUE);
        if ($b === FALSE) show_404();
        return $this->zodiac_page($date ?: $today, (int) $b, $date === NULL);
    }

    private function day_page(array $d, $is_today)
    {
        $this->mark_daily('fortune');   // 데일리 체크리스트 "오늘의 운세 보기"
        $t = Fortune_daily::day_pillar($d);
        $md = $d['m'] . '월 ' . $d['d'] . '일';
        $iso = $this->iso($d);
        $this->meta = array(
            'title' => $is_today
                ? '오늘의 운세 (' . $md . ') - 띠별 운세와 오늘의 일진 | ' . $site
                : Fortune_daily::date_label($d) . ' 운세 - 띠별 운세와 일진(' . $t['name'] . '일) | ' . $site,
            'description' => ($is_today ? '오늘 ' : Fortune_daily::date_label($d) . ' ') . $md . '의 일진은 ' . $t['name'] . '일(' . $t['hanja'] . ')입니다. 12띠·출생연도별 운세, 일간별 운세, 별자리 운세, 시간대별 흐름을 한 번에 확인하세요.',
            'wide' => TRUE, 'body_class' => 'pg-today', 'og_image' => base_url('assets/og/today.jpg'),
            'noindex' => ! $is_today,   // 날짜별 주소는 색인하지 않음 (매일 바뀌는 비슷한 풀이가 쌓이는 것 방지)
        );
        $url = function ($p) { return site_url($p); };
        $this->render('home/today', array(
            'h1' => $is_today ? '오늘의 운세' : Fortune_daily::date_label($d) . ' 운세',
            'fortune_key' => $is_today ? 'today' : '',   // 운세·사주 게시판 "오늘 운세 한마디" (오늘 화면만)
            'body' => Fortune_daily::render_today_html($d, $url, $is_today ? '' : $iso),
            'nav' => $this->nav($d, NULL, $is_today),
            'crumbs' => $is_today ? array() : array(array(Fortune_daily::date_label($d), 'today/' . $iso)),
        ));
    }

    private function zodiac_page(array $d, $b, $is_today)
    {
        $this->mark_daily('fortune');
        $s = Fortune_daily::zodiac_summary($d, $b);
        $zn = Fortune_daily::ZODIAC[$b] . '띠';
        $md = $d['m'] . '월 ' . $d['d'] . '일';
        $iso = $this->iso($d);
        $years = array();
        foreach (array_slice($s['z']['yearFortunes'], 0, 4) as $y) $years[] = $y['year'] . '년생';
        $this->meta = array(
            'title' => ($is_today ? '오늘의 ' . $zn . ' 운세 (' . $md . ')' : Fortune_daily::date_label($d) . ' ' . $zn . ' 운세') . ' - 출생연도별 운세 | ' . $site,
            'description' => $md . ' ' . $zn . ' 운세 ' . $s['z']['score'] . '점. ' . $s['z']['text'] . ' ' . implode('·', $years) . ' 등 출생연도별 운세도 확인하세요.',
            'wide' => TRUE, 'body_class' => 'pg-today', 'og_image' => base_url('assets/og/today-' . Fortune_daily::SLUGS[$b] . '.jpg'),
            'noindex' => ! $is_today,
        );
        $this->render('home/today', array(
            'h1' => $is_today ? '오늘의 ' . $zn . ' 운세' : Fortune_daily::date_label($d) . ' ' . $zn . ' 운세',
            'fortune_key' => $is_today ? Fortune_daily::SLUGS[$b] : '',
            'my_slug' => Fortune_daily::SLUGS[$b], 'my_name' => $zn,
            'body' => Fortune_daily::render_zodiac_html($d, $b, function ($p) { return site_url($p); }),
            'nav' => $this->nav($d, $b, $is_today),
            'crumbs' => $is_today
                ? array(array($zn, 'today/' . Fortune_daily::SLUGS[$b]))
                : array(array(Fortune_daily::date_label($d), 'today/' . $iso), array($zn, 'today/' . $iso . '/' . Fortune_daily::SLUGS[$b])),
        ));
    }

    /** 띠 바로가기 · 전날/다음날 · 전체 운세 링크 */
    private function nav(array $d, $b, $is_today)
    {
        $iso = $this->iso($d);
        $base = $is_today ? 'today/' : 'today/' . $iso . '/';
        $zodiac = array();
        foreach (Fortune_daily::SLUGS as $i => $sl) $zodiac[] = array(Fortune_daily::ZODIAC[$i] . '띠', $base . $sl, $i === $b);

        $today = $this->ymd_array(date('Y-m-d'));
        $days = array();
        foreach (array(-1 => '전날', 1 => '다음날') as $off => $label) {
            $x = $this->ymd_array(gmdate('Y-m-d', gmmktime(0, 0, 0, $d['m'], $d['d'] + $off, $d['y'])));
            if (! $this->in_range($x, $today)) continue;
            $p = 'today/' . $this->iso($x) . ($b !== NULL ? '/' . Fortune_daily::SLUGS[$b] : '');
            $days[] = array($label . ' (' . $x['m'] . '월 ' . $x['d'] . '일)', $p, $off);
        }
        $whole = $b === NULL ? NULL : array(($is_today ? '오늘' : $d['m'] . '월 ' . $d['d'] . '일') . ' 전체 운세 보기', $is_today ? 'today' : 'today/' . $iso);
        return array('zodiac' => $zodiac, 'days' => $days, 'whole' => $whole);
    }

    private function ymd_array($s)
    {
        $p = array_map('intval', explode('-', $s));
        return (count($p) === 3 && checkdate($p[1], $p[2], $p[0])) ? array('y' => $p[0], 'm' => $p[1], 'd' => $p[2]) : NULL;
    }

    private function iso(array $d) { return sprintf('%04d-%02d-%02d', $d['y'], $d['m'], $d['d']); }

    private function in_range(array $d, array $today)
    {
        $diff = Fortune_daily::epoch_day($d) - Fortune_daily::epoch_day($today);
        return $diff >= -self::PAST_DAYS && $diff <= self::AHEAD_DAYS;
    }
}
