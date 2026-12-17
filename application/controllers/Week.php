<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 이번 주 운세 (서버에서 HTML 완성 → 검색엔진이 본문을 읽음)
 *
 *   /week                   이번 주 (월~일, 한국 날짜)
 *   /week/2026-11-30        그 주 (주소는 월요일 날짜, 다른 요일이면 그 주 월요일로 301 이동)
 *   /week/rat               이번 주 띠별 운세
 *   /week/2026-11-30/rat    그 주의 띠별 운세
 *
 * 주소는 _remap 에서 직접 해석합니다. 계산은 libraries/Fortune_weekly.php.
 */
class Week extends Public_Controller
{
    const PAST_WEEKS = 52;    // 지난 1년
    const AHEAD_WEEKS = 5;    // ~ 5주 뒤까지 (그 밖은 404)

    public function _remap($method, $params = array())
    {
        $this->load->library(array('fortune_daily', 'fortune_weekly'));
        $seg = array_values(array_slice($this->uri->segment_array(), 1));
        $this_monday = Fortune_weekly::monday(Fortune_daily::parse_ymd(date('Y-m-d')));

        if (! $seg) return $this->week_page($this_monday, TRUE);
        if (count($seg) > 2) show_404();

        $monday = NULL; $slug = NULL;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $seg[0])) {
            $d = Fortune_daily::parse_ymd($seg[0]);
            if (! $d) show_404();
            $monday = Fortune_weekly::monday($d);
            if (! $this->in_range($monday, $this_monday)) show_404();
            if (isset($seg[1])) $slug = $seg[1];
            if ($monday !== $d) {   // 월요일이 아닌 날짜 → 그 주 월요일 주소로
                if ($slug !== NULL && ! in_array($slug, Fortune_daily::SLUGS, TRUE)) show_404();
                redirect('week/' . Fortune_daily::iso($monday) . ($slug !== NULL ? '/' . $slug : ''), 'location', 301);
            }
        } else {
            if (count($seg) > 1) show_404();
            $slug = $seg[0];
        }

        if ($slug === NULL) return $this->week_page($monday, FALSE);
        $b = array_search($slug, Fortune_daily::SLUGS, TRUE);
        if ($b === FALSE) show_404();
        return $this->zodiac_page($monday ?: $this_monday, (int) $b, $monday === NULL);
    }

    private function week_page(array $mon, $is_this)
    {
        $range = $this->short_range($mon);
        $iso = Fortune_daily::iso($mon);
        $this->meta = array(
            'title' => ($is_this ? '이번 주 운세 (' . $range . ')' : $mon['y'] . '년 ' . $range . ' 주간 운세') . ' - 띠별·별자리별 주간 운세 | ' . $site,
            'description' => ($is_this ? '이번 주' : $mon['y'] . '년') . ' ' . $range . ' 주간 운세. 월요일부터 일요일까지 한 주의 흐름과 12띠, 12별자리별 주간 운세, 요일별 점수를 알려 드립니다.',
            'wide' => TRUE, 'body_class' => 'pg-week', 'og_image' => base_url('assets/og/week.jpg'),
            'noindex' => ! $is_this,   // 주별 주소는 색인하지 않음
        );
        $this->render('home/week', array(
            'h1' => $is_this ? '이번 주 운세' : $mon['y'] . '년 ' . $range . ' 주간 운세',
            'body' => Fortune_weekly::render_week_html($mon, function ($p) { return site_url($p); }, $is_this ? 'week/' : 'week/' . $iso . '/'),
            'nav' => $this->nav($mon, NULL, $is_this),
            'crumbs' => $is_this ? array() : array(array($mon['y'] . '년 ' . $range, 'week/' . $iso)),
        ));
    }

    private function zodiac_page(array $mon, $b, $is_this)
    {
        $s = Fortune_weekly::zodiac_detail($mon, $b);
        $zn = Fortune_daily::ZODIAC[$b] . '띠';
        $range = $this->short_range($mon);
        $iso = Fortune_daily::iso($mon);
        $years = array();
        foreach (array_slice($s['years'], 0, 4) as $y) $years[] = $y['year'] . '년생';
        $this->meta = array(
            'title' => ($is_this ? '이번 주 ' . $zn . ' 운세 (' . $range . ')' : $mon['y'] . '년 ' . $range . ' ' . $zn . ' 주간 운세') . ' - 요일별·출생연도별 | ' . $site,
            'description' => $range . ' ' . $zn . ' 주간 운세 ' . $s['week']['avg'] . '점. 가장 좋은 날은 ' . $s['week']['best']['label'] . '입니다. ' . implode('·', $years) . ' 등 출생연도별 주간 운세도 확인하세요.',
            'wide' => TRUE, 'body_class' => 'pg-week', 'og_image' => base_url('assets/og/week-' . Fortune_daily::SLUGS[$b] . '.jpg'),
            'noindex' => ! $is_this,
        );
        $crumb = array($zn, 'week/' . ($is_this ? '' : $iso . '/') . Fortune_daily::SLUGS[$b]);
        $this->render('home/week', array(
            'h1' => $is_this ? '이번 주 ' . $zn . ' 운세' : $mon['y'] . '년 ' . $range . ' ' . $zn . ' 주간 운세',
            'body' => Fortune_weekly::render_zodiac_html($mon, $b),
            'nav' => $this->nav($mon, $b, $is_this),
            'crumbs' => $is_this ? array($crumb) : array(array($mon['y'] . '년 ' . $range, 'week/' . $iso), $crumb),
        ));
    }

    /** 띠 바로가기 · 지난주/다음 주 · 전체 주간 운세 링크 */
    private function nav(array $mon, $b, $is_this)
    {
        $iso = Fortune_daily::iso($mon);
        $base = $is_this ? 'week/' : 'week/' . $iso . '/';
        $zodiac = array();
        foreach (Fortune_daily::SLUGS as $i => $sl) $zodiac[] = array(Fortune_daily::ZODIAC[$i] . '띠', $base . $sl, $i === $b);

        $this_monday = Fortune_weekly::monday(Fortune_daily::parse_ymd(date('Y-m-d')));
        $days = array();
        foreach (array(-7 => '지난주', 7 => '다음 주') as $off => $label) {
            $x = Fortune_daily::shift($mon, $off);
            if (! $this->in_range($x, $this_monday)) continue;
            $days[] = array($label . ' (' . $this->short_range($x) . ')', 'week/' . Fortune_daily::iso($x) . ($b !== NULL ? '/' . Fortune_daily::SLUGS[$b] : ''), $off);
        }
        $whole = $b === NULL ? NULL : array(($is_this ? '이번 주' : $this->short_range($mon)) . ' 전체 주간 운세 보기', $is_this ? 'week' : 'week/' . $iso);
        return array('zodiac' => $zodiac, 'days' => $days, 'whole' => $whole);
    }

    /** "11월 30일~12월 6일" */
    private function short_range(array $mon)
    {
        $sun = Fortune_daily::shift($mon, 6);
        return $mon['m'] . '월 ' . $mon['d'] . '일~' . $sun['m'] . '월 ' . $sun['d'] . '일';
    }

    private function in_range(array $mon, array $this_monday)
    {
        $w = intdiv(Fortune_daily::epoch_day($mon) - Fortune_daily::epoch_day($this_monday), 7);
        return $w >= -self::PAST_WEEKS && $w <= self::AHEAD_WEEKS;
    }
}
