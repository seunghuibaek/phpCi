<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Fortune_daily.php';

/**
 * 이번 주 운세 서버 렌더링 — assets/js/lib/weekly.js 를 PHP 로 옮긴 것.
 * 같은 날짜면 JS(renderWeekHTML)와 글자 하나까지 같아야 합니다. `node tools/fortune_parity.mjs` 로 확인하세요.
 */
class Fortune_weekly
{
    const DOW = array('일', '월', '화', '수', '목', '금', '토');

    const ADVICE = array(
        '한 주 동안 무리하게 일정을 채우기보다 사이사이 쉬는 틈을 두면 끝까지 힘이 남습니다.',
        '이번 주는 작은 약속을 잘 지키는 것이 큰 신뢰로 돌아옵니다.',
        '미뤄 둔 정리를 한 가지만 끝내도 주말이 한결 가벼워집니다.',
        '주변 사람에게 먼저 안부를 건네면 뜻밖의 좋은 소식이 따라옵니다.',
        '말을 아끼고 들어 주는 쪽이 이득인 한 주입니다.',
        '새로운 시도는 주 초반에, 마무리와 점검은 주 후반에 하면 순조롭습니다.',
        '수면과 식사 리듬을 지키는 것만으로도 운의 절반은 챙기는 한 주입니다.',
        '지출은 계획한 만큼만, 기대는 조금 낮게 잡으면 만족도가 올라갑니다.',
    );
    const LOVE = array(
        '가까운 사람과 대화할 시간을 따로 잡아 보세요. 소소한 식사 약속이 관계를 깊게 합니다.',
        '새 인연의 기회가 주 중반에 열립니다. 모임이나 소개 자리를 가볍게 받아들여 보세요.',
        '서운함이 쌓이기 쉬운 한 주입니다. 속마음은 미루지 말고 부드럽게 전하세요.',
        '혼자만의 시간이 연애운과 인간관계를 오히려 정리해 주는 한 주입니다.',
    );
    const MONEY = array(
        '고정 지출을 점검하면 새는 돈을 막을 수 있습니다.',
        '주 후반에 작은 수입이나 환급 소식이 있을 수 있습니다.',
        '충동구매 유혹이 있으니 장바구니에 담아 두고 이틀 뒤에 결정하세요.',
        '큰 결정은 서두르지 말고 비교와 확인에 시간을 쓰세요.',
    );
    const WORK = array(
        '집중이 잘 되는 주입니다. 어려운 일은 오전에, 회의는 오후에 배치해 보세요.',
        '협업에서 성과가 납니다. 역할과 마감을 처음에 분명히 해 두세요.',
        '사소한 실수에 주의가 필요한 한 주입니다. 제출 전에 한 번 더 확인하세요.',
        '새 제안을 꺼내기에 좋은 때입니다. 근거 자료를 함께 준비하세요.',
    );

    private static function mod($n, $m) { return (($n % $m) + $m) % $m; }
    private static function esc($s) { return htmlspecialchars((string) $s, ENT_COMPAT | ENT_HTML401, 'UTF-8'); }
    private static function generates($a, $b) { return self::mod(Fortune_daily::EI[$b] - Fortune_daily::EI[$a], 5) === 1; }
    private static function controls($a, $b) { return self::mod(Fortune_daily::EI[$b] - Fortune_daily::EI[$a], 5) === 2; }

    /** 요일 (0=일) */
    private static function dow(array $d) { return self::mod(Fortune_daily::epoch_day($d) + 4, 7); }   // 1970-01-01 = 목요일

    /** 월요일 시작 주의 7일 */
    public static function week_days(array $date)
    {
        $monday = Fortune_daily::shift($date, -self::mod(self::dow($date) - 1, 7));
        $out = array();
        for ($i = 0; $i < 7; $i++) $out[] = Fortune_daily::shift($monday, $i);
        return $out;
    }

    public static function monday(array $date) { return self::week_days($date)[0]; }

    public static function day_label(array $d) { return $d['m'] . '월 ' . $d['d'] . '일(' . self::DOW[self::dow($d)] . ')'; }

    /** "11월 30일(월) ~ 12월 6일(일)" */
    public static function range_label(array $date)
    {
        $days = self::week_days($date);
        return self::day_label($days[0]) . ' ~ ' . self::day_label($days[6]);
    }

    private static function week_index(array $days) { return intdiv(Fortune_daily::epoch_day($days[0]), 7); }

    public static function week_flow(array $date)
    {
        $out = array();
        foreach (self::week_days($date) as $d) {
            $p = Fortune_daily::day_pillar($d);
            $s = Fortune_daily::STEM_ELEMENT[$p['stem']];
            $b = Fortune_daily::BRANCH_ELEMENT[$p['branch']];
            $score = $s === $b ? 72 : (self::generates($s, $b) ? 78 : (self::generates($b, $s) ? 84 : (self::controls($s, $b) ? 64 : 58)));
            $out[] = array('date' => $d, 'label' => self::day_label($d), 'ganji' => $p['name'] . '일', 'score' => $score, 'text' => Fortune_daily::energy_reading($p['stem'], $p['branch']));
        }
        return $out;
    }

    private static function tier_sentence($avg)
    {
        if ($avg >= 78) return '전반적으로 기운이 좋아 하고 싶던 일을 시작하기 알맞은 활기찬 한 주입니다.';
        if ($avg >= 68) return '큰 굴곡 없이 무난하게 흘러가는 한 주입니다. 꾸준함이 힘이 됩니다.';
        return '속도를 늦추고 차분히 보내면 좋은 한 주입니다. 무리한 도전보다 정비에 힘쓰세요.';
    }

    /** 첫 번째 최댓값 / 최솟값 (JS reduce 와 같은 규칙) */
    private static function best_worst(array $xs)
    {
        $best = $xs[0]; $worst = $xs[0];
        foreach ($xs as $x) { if ($x['score'] > $best['score']) $best = $x; if ($x['score'] < $worst['score']) $worst = $x; }
        return array($best, $worst);
    }

    private static function summarize($name, $sub, array $daily, $wk, $key, $with_extra)
    {
        $sum = 0; foreach ($daily as $x) $sum += $x['score'];
        $avg = (int) round($sum / count($daily));
        list($best, $worst) = self::best_worst($daily);
        $text = self::tier_sentence($avg) . ' 가장 좋은 날은 ' . $best['label'] . '(' . $best['score'] . '점)이니 중요한 약속이나 결정은 이날에 잡아 보세요. '
            . $worst['label'] . '(' . $worst['score'] . '점)은 변동이 생기기 쉬우니 일정에 여유를 두세요. ' . self::ADVICE[Fortune_daily::hash($wk, $key, 1) % count(self::ADVICE)];
        $item = array('name' => $name, 'sub' => $sub, 'avg' => $avg, 'best' => $best, 'worst' => $worst, 'daily' => $daily, 'text' => $text, 'extra' => NULL);
        if ($with_extra) {
            $item['extra'] = array(
                'love' => self::LOVE[Fortune_daily::hash($wk, $key, 2) % count(self::LOVE)],
                'money' => self::MONEY[Fortune_daily::hash($wk, $key, 3) % count(self::MONEY)],
                'work' => self::WORK[Fortune_daily::hash($wk, $key, 4) % count(self::WORK)],
            );
        }
        return $item;
    }

    /** 12띠 주간 운세. $per_day 를 넘기면 띠별 페이지에서 요일별 상세를 함께 씀 */
    public static function zodiac_week(array $date, &$per_day = NULL)
    {
        $days = self::week_days($date);
        $wk = self::week_index($days);
        $per_day = array();
        foreach ($days as $d) $per_day[] = Fortune_daily::zodiac_daily($d);
        $out = array();
        foreach (Fortune_daily::ZODIAC as $b => $z) {
            $daily = array();
            foreach ($days as $i => $d) $daily[] = array('label' => self::day_label($d), 'score' => $per_day[$i][$b]['score']);
            $out[] = self::summarize($z . '띠', Fortune_daily::BRANCHES[$b] . '(' . $z . ')', $daily, $wk, $b, FALSE);
        }
        return $out;
    }

    public static function sign_week(array $date)
    {
        $days = self::week_days($date);
        $wk = self::week_index($days);
        $per_day = array();
        foreach ($days as $d) $per_day[] = Fortune_daily::sign_daily($d);
        $out = array();
        foreach ($per_day[0] as $i => $first) {
            $daily = array();
            foreach ($days as $k => $d) $daily[] = array('label' => self::day_label($d), 'score' => $per_day[$k][$i]['score']);
            $out[] = self::summarize($first['sign']['symbol'] . ' ' . $first['sign']['name'], $first['sign']['period'] . ' · ' . $first['sign']['element'], $daily, $wk, 100 + $i, TRUE);
        }
        return $out;
    }

    // ---------- HTML ----------

    private static function score_row($label, $n)
    {
        return '<div class="srow"><span class="sname">' . self::esc($label) . '</span><span class="sbar"><span class="sfill" style="width:' . $n . '%"></span></span><span class="snum">' . $n . '</span></div>';
    }

    /** $link: 카드 제목에 붙일 주소 (NULL 이면 JS 와 같은 HTML) */
    private static function item_card(array $x, $link = NULL)
    {
        $name = self::esc($x['name']);
        if ($link !== NULL) $name = '<a href="' . self::esc($link) . '">' . $name . ' 주간 운세</a>';
        $o = '<div class="card zcard"><h3>' . $name . ' <small>' . self::esc($x['sub']) . '</small></h3>'
            . self::score_row('주간 운', $x['avg'])
            . '<p>' . self::esc($x['text']) . '</p>'
            . '<details class="yitem"><summary><span class="yy">요일별 점수' . ($x['extra'] ? ', 분야별 운세' : '') . ' 보기</span></summary>';
        foreach ($x['daily'] as $d) $o .= self::score_row(preg_replace('/^\d+월 /', '', $d['label']), $d['score']);
        if ($x['extra']) $o .= '<p><b>연애</b> ' . self::esc($x['extra']['love']) . '</p><p><b>금전</b> ' . self::esc($x['extra']['money']) . '</p><p><b>일</b> ' . self::esc($x['extra']['work']) . '</p>';
        return $o . '</details></div>';
    }

    private static function flow_html(array $date)
    {
        $flow = self::week_flow($date);
        list($best, $worst) = self::best_worst($flow);
        $o = '<div class="card"><h2>이번 주 흐름</h2><p>하루하루의 일진(그날의 간지)이 가진 기운을 이어 보면 한 주의 결이 보입니다. '
            . '가장 기운이 좋은 날은 <b>' . self::esc($best['label']) . '</b>(' . self::esc($best['ganji']) . '), 차분히 보내야 할 날은 <b>' . self::esc($worst['label']) . '</b>(' . self::esc($worst['ganji']) . ')입니다.</p></div>'
            . '<div class="hours">';
        foreach ($flow as $f) {
            $cls = $f['score'] >= 80 ? 'good' : ($f['score'] < 62 ? 'warn' : '');
            $o .= '<div class="hour ' . $cls . '"><b>' . self::esc($f['label']) . '</b><small>' . self::esc($f['ganji']) . '</small><span>' . $f['score'] . '점</span></div>';
        }
        $o .= '</div><details class="yitem"><summary><span class="yy">요일별 기운 풀이 보기</span></summary>';
        foreach ($flow as $f) $o .= '<p><b>' . self::esc($f['label']) . ' ' . self::esc($f['ganji']) . '</b> ' . self::esc($f['text']) . '</p>';
        return $o . '</details>';
    }

    /**
     * /week, /week/2026-11-30 본문 (JS renderWeekHTML 과 같은 구성)
     * $url: NULL 이면 JS 와 똑같은 HTML(검증용), 함수면 띠 카드 제목에 띠별 주간 페이지 링크를 붙임. $prefix 는 'week/' 또는 'week/2026-11-30/'
     */
    public static function render_week_html(array $date, $url = NULL, $prefix = 'week/')
    {
        $cards = '';
        foreach (self::zodiac_week($date) as $b => $x) $cards .= self::item_card($x, $url ? $url($prefix . Fortune_daily::SLUGS[$b]) : NULL);
        $signs = '';
        foreach (self::sign_week($date) as $x) $signs .= self::item_card($x);
        return '<p class="datelabel">' . self::esc(self::range_label($date)) . '</p>'
            . self::flow_html($date)
            . '<h2>띠별 주간 운세</h2><div class="grid">' . $cards . '</div>'
            . '<h2>별자리 주간 운세</h2><div class="grid">' . $signs . '</div>';
    }

    // ---------- 띠별 주간 페이지 (/week/rat, /week/2026-11-30/rat) ----------

    /** 띠 하나의 주간 요약 + 출생연도별 주간 평균 */
    public static function zodiac_detail(array $date, $b)
    {
        $per_day = NULL;
        $z = self::zodiac_week($date, $per_day)[$b];
        $years = array();
        foreach ($per_day[0][$b]['yearFortunes'] as $y0) {
            $sum = 0; $daily = array();
            foreach (self::week_days($date) as $i => $d) {
                // 해를 넘기는 주는 요일마다 출생연도 목록 길이가 다를 수 있어 연도로 찾음 (뒤쪽 날이 항상 더 많음)
                $yf = NULL;
                foreach ($per_day[$i][$b]['yearFortunes'] as $c) if ($c['year'] === $y0['year']) { $yf = $c; break; }
                $sum += $yf['score'];
                $daily[] = array('label' => self::day_label($d), 'score' => $yf['score'], 'title' => $yf['title']);
            }
            list($best, $worst) = self::best_worst($daily);
            $years[] = array('year' => $y0['year'], 'ganji' => $y0['ganji'], 'age' => $y0['age'], 'avg' => (int) round($sum / 7), 'best' => $best, 'worst' => $worst);
        }
        return array('week' => $z, 'per_day' => $per_day, 'years' => $years);
    }

    public static function render_zodiac_html(array $date, $b)
    {
        $s = self::zodiac_detail($date, $b);
        $z = $s['week'];
        $zn = Fortune_daily::ZODIAC[$b] . '띠';
        $days = self::week_days($date);

        $o = '<p class="datelabel">' . self::esc(self::range_label($date)) . '</p>'
            . '<div class="card"><h2>' . self::esc($zn) . ' 주간 운세</h2>' . self::score_row('주간 운', $z['avg'])
            . '<p>' . self::esc($z['text']) . '</p></div>';

        $o .= '<h2>' . self::esc($zn) . ' 요일별 운세</h2><div class="hours">';
        foreach ($z['daily'] as $d) {
            $cls = $d['score'] >= 80 ? 'good' : ($d['score'] < 62 ? 'warn' : '');
            $o .= '<div class="hour ' . $cls . '"><b>' . self::esc($d['label']) . '</b><span>' . $d['score'] . '점</span></div>';
        }
        $o .= '</div><div class="card">';
        foreach ($days as $i => $d) {
            $p = Fortune_daily::day_pillar($d);
            $o .= '<p><b>' . self::esc(self::day_label($d)) . ' ' . self::esc($p['name']) . '일</b> ' . self::esc($s['per_day'][$i][$b]['text']) . '</p>';
        }
        $o .= '</div>';

        $o .= '<h2>' . self::esc($zn) . ' 출생연도별 주간 운세</h2>'
            . '<p>같은 ' . self::esc($zn) . '라도 태어난 해의 천간에 따라 한 주의 흐름이 다릅니다. 점수는 월~일 7일의 평균이고, 나이는 ' . $days[0]['y'] . '년 기준 한국 나이입니다.</p>'
            . '<div class="grid">';
        foreach ($s['years'] as $y) {
            $o .= '<div class="card zcard"><h3>' . $y['year'] . '년생 ' . self::esc($zn) . ' <small>' . self::esc($y['ganji']) . '년 · ' . $y['age'] . '세</small></h3>'
                . self::score_row('주간 운', $y['avg'])
                . '<p>가장 좋은 날은 <b>' . self::esc($y['best']['label']) . '</b>(' . $y['best']['score'] . '점, ' . self::esc($y['best']['title']) . '), '
                . '조심할 날은 <b>' . self::esc($y['worst']['label']) . '</b>(' . $y['worst']['score'] . '점, ' . self::esc($y['worst']['title']) . ')입니다.</p></div>';
        }
        return $o . '</div>';
    }
}
