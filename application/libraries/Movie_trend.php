<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 영화 상세 "박스오피스 흐름": 이 사이트가 매일 모은 movie_rank 기록으로 계산한 내용.
 * (공공 API 한 번 호출로는 나오지 않는 정보 = 페이지의 고유 콘텐츠)
 *
 *   analyze($hist, $peers) → 사실(fact) 배열 + 요약 문장. 데이터가 모자란 항목은 만들지 않음(추측 금지)
 *   chart_svg($a)          → 일별 관객 막대그래프 (서버에서 그린 SVG, 순위권 밖인 날은 빈칸)
 *
 * $hist  : 이 영화의 movie_rank 행들 (target_date 오름차순)
 * $peers : 같은 달 개봉작 [movie_cd, name, acc] (누적 관객 내림차순, Movie_model::peers)
 * 숫자 표시는 app_helper 의 people() 을 씁니다.
 */
class Movie_trend
{
    const MILESTONES = array(100000, 300000, 500000, 1000000, 2000000, 3000000, 4000000, 5000000, 7000000, 10000000, 12000000, 15000000);
    const DOW = array('일', '월', '화', '수', '목', '금', '토');

    private static function day_no($ymd) { return intdiv(gmmktime(0, 0, 0, (int) substr($ymd, 5, 2), (int) substr($ymd, 8, 2), (int) substr($ymd, 0, 4)), 86400); }
    private static function dow($ymd) { return (self::day_no($ymd) + 4) % 7; }   // 1970-01-01 = 목
    public static function md($ymd) { return (int) substr($ymd, 5, 2) . '월 ' . (int) substr($ymd, 8, 2) . '일'; }
    public static function md_dow($ymd) { return self::md($ymd) . '(' . self::DOW[self::dow($ymd)] . ')'; }

    /** 개봉 며칠째 (개봉일 = 1일째). 개봉일 모르면 NULL */
    private static function since_open($open, $ymd)
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $open)) return NULL;
        return self::day_no($ymd) - self::day_no($open) + 1;
    }

    public static function analyze(array $hist, array $peers = array(), $code = '')
    {
        if (count($hist) < 2) return NULL;
        $first = $hist[0]; $last = $hist[count($hist) - 1];
        $open = $last['open_dt'] ?: $first['open_dt'];
        $a = array('rows' => $hist, 'first' => $first, 'last' => $last, 'open' => $open, 'days' => count($hist), 'facts' => array(), 'weeks' => array());

        // 최고 순위·1위 일수·최고 관객일
        $peak = $hist[0]; $best = $hist[0]; $top1 = 0; $max_scrn = $hist[0];
        foreach ($hist as $r) {
            if ((int) $r['rank_no'] < (int) $peak['rank_no']) $peak = $r;
            if ((int) $r['audi_cnt'] > (int) $best['audi_cnt']) $best = $r;
            if ((int) $r['scrn_cnt'] > (int) $max_scrn['scrn_cnt']) $max_scrn = $r;
            if ((int) $r['rank_no'] === 1) $top1++;
        }
        $a += array('peak' => $peak, 'best' => $best, 'top1' => $top1, 'max_scrn' => $max_scrn);
        $span = self::day_no($last['target_date']) - self::day_no($first['target_date']) + 1;
        $a['span'] = $span;

        $f = array();
        $f[] = self::md($first['target_date']) . '부터 ' . self::md($last['target_date']) . '까지 ' . $span . '일 중 ' . count($hist) . '일 동안 박스오피스 10위 안에 들었습니다.';
        $f[] = '최고 순위는 ' . $peak['rank_no'] . '위(' . self::md($peak['target_date']) . ')' . ($top1 > 0 ? '이며 1위를 ' . $top1 . '일 지켰습니다.' : '입니다.');
        $so = self::since_open($open, $best['target_date']);
        $f[] = '하루 관객이 가장 많았던 날은 ' . self::md_dow($best['target_date']) . ($so !== NULL && $so >= 1 ? ', 개봉 ' . $so . '일째' : '') . '로 ' . people($best['audi_cnt']) . '이 관람했습니다.';
        if ((int) $max_scrn['scrn_cnt'] > 0) $f[] = '스크린은 최대 ' . number_format($max_scrn['scrn_cnt']) . '개(' . self::md($max_scrn['target_date']) . ')까지 열렸습니다.';

        // 누적 관객 돌파 시점: 전날 기록이 있어 "넘어선 날"을 확인할 수 있을 때만
        $miles = array();
        for ($i = 1; $i < count($hist); $i++) {
            $p = $hist[$i - 1]; $c = $hist[$i];
            if (self::day_no($c['target_date']) - self::day_no($p['target_date']) !== 1) continue;
            foreach (self::MILESTONES as $m) {
                if ((int) $p['audi_acc'] < $m && (int) $c['audi_acc'] >= $m) {
                    $so = self::since_open($open, $c['target_date']);
                    $miles[] = array('n' => $m, 'date' => $c['target_date'], 'day' => $so);
                }
            }
        }
        $a['milestones'] = $miles;
        if ($miles) {
            $by_day = array();   // 같은 날 넘은 기준은 묶음: "30만·50만 명 개봉 3일째"
            foreach ($miles as $m) $by_day[$m['date']][] = $m;
            $parts = array();
            foreach ($by_day as $date => $ms) {
                $nums = array();
                foreach ($ms as $m) $nums[] = preg_replace('/ 명$/', '', people($m['n']));
                $parts[] = implode('·', $nums) . ' 명 ' . ($ms[0]['day'] ? '개봉 ' . $ms[0]['day'] . '일째' : self::md($date));
            }
            $f[] = '누적 관객은 ' . implode(', ', $parts) . '에 넘어섰습니다.';
        }

        // 주차별 관객 (개봉일 기준 7일 단위, 7일이 모두 기록된 주만)
        if ($open) {
            $wk = array();
            foreach ($hist as $r) {
                $so = self::since_open($open, $r['target_date']);
                if ($so === NULL || $so < 1) continue;
                $w = intdiv($so - 1, 7) + 1;
                if (! isset($wk[$w])) $wk[$w] = array('n' => 0, 'sum' => 0);
                $wk[$w]['n']++; $wk[$w]['sum'] += (int) $r['audi_cnt'];
            }
            ksort($wk);
            $weeks = array(); $prev = NULL;
            foreach ($wk as $w => $x) {
                if ($x['n'] < 7) { $prev = NULL; continue; }
                $chg = ($prev !== NULL && isset($weeks[$w - 1]) && $prev > 0) ? (int) round(($x['sum'] - $prev) / $prev * 100) : NULL;
                $weeks[$w] = array('week' => $w, 'sum' => $x['sum'], 'chg' => $chg);
                $prev = $x['sum'];
            }
            $a['weeks'] = $weeks;
            foreach ($weeks as $w) {
                if ($w['chg'] === NULL) continue;
                $f[] = $w['week'] . '주차 관객은 ' . people($w['sum']) . '으로 전주보다 ' . abs($w['chg']) . '% ' . ($w['chg'] < 0 ? '줄었습니다' : '늘었습니다') . '.';
                break;   // 가장 이른 비교 한 번만 (개봉 2주차 감소율이 가장 많이 쓰이는 지표)
            }
        }

        // 주말(토·일) vs 평일(월~목) 평균
        $we = array(); $wd = array();
        foreach ($hist as $r) {
            $d = self::dow($r['target_date']);
            if ($d === 0 || $d === 6) $we[] = (int) $r['audi_cnt']; elseif ($d >= 1 && $d <= 4) $wd[] = (int) $r['audi_cnt'];
        }
        if (count($we) >= 2 && count($wd) >= 2 && array_sum($wd) > 0) {
            $ratio = (array_sum($we) / count($we)) / (array_sum($wd) / count($wd));
            $a['weekend_ratio'] = $ratio;
            $f[] = '주말(토·일) 하루 평균 관객은 평일(월~목)의 ' . number_format($ratio, 1) . '배입니다.';
        }

        // 같은 달 개봉작 비교 (이 사이트가 기록한 작품끼리)
        if ($open && count($peers) >= 3) {
            foreach ($peers as $i => $p) {
                if ($p['movie_cd'] !== $code) continue;
                $a['peer_rank'] = $i + 1; $a['peer_total'] = count($peers);
                $f[] = (int) substr($open, 5, 2) . '월에 개봉해 박스오피스에 오른 ' . count($peers) . '편 가운데 누적 관객 ' . ($i + 1) . '위입니다.';
                break;
            }
        }

        $a['facts'] = $f;
        return $a;
    }

    /** 일별 관객 막대그래프 (한 가지 값이라 한 색, 순위권 밖인 날은 막대 없음) */
    public static function chart_svg(array $a, $title)
    {
        $rows = array();
        foreach ($a['rows'] as $r) $rows[self::day_no($r['target_date'])] = $r;
        $d0 = self::day_no($a['first']['target_date']);
        $n = $a['span'];
        $max = 0; foreach ($rows as $r) $max = max($max, (int) $r['audi_cnt']);
        if ($max <= 0) return '';

        // 눈금: 1·2·5 단위로 3~5개
        $step = 1;
        $raw = $max / 4; $mag = pow(10, floor(log10($raw)));
        foreach (array(1, 2, 5, 10) as $k) { if ($k * $mag >= $raw) { $step = $k * $mag; break; } }
        $top = ceil($max / $step) * $step;

        $W = 640; $H = 240; $L = 52; $R = 8; $T = 12; $B = 28;
        $pw = $W - $L - $R; $ph = $H - $T - $B;
        $slot = $pw / $n; $bw = max(1.0, $slot - 2);   // 막대 사이 2px 틈
        $y = function ($v) use ($T, $ph, $top) { return $T + $ph - $v / $top * $ph; };
        $base = $T + $ph;

        $o = '<svg class="mv-chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">';
        for ($v = 0; $v <= $top + 0.5; $v += $step) {
            $yy = round($y($v), 1);
            $o .= '<line class="g" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/>'
                . '<text class="t" x="' . ($L - 6) . '" y="' . ($yy + 4) . '" text-anchor="end">' . self::short_num($v) . '</text>';
        }
        $every = max(1, (int) ceil($n / 8));
        for ($i = 0; $i < $n; $i++) {
            $day = $d0 + $i;
            $ymd = gmdate('Y-m-d', $day * 86400);
            $x = $L + $i * $slot + ($slot - $bw) / 2;
            $wkend = in_array(self::dow($ymd), array(0, 6), TRUE);
            if ($i % $every === 0) $o .= '<text class="t' . ($wkend ? ' we' : '') . '" x="' . round($x + $bw / 2, 1) . '" y="' . ($H - 8) . '" text-anchor="middle">' . (int) substr($ymd, 5, 2) . '/' . (int) substr($ymd, 8, 2) . '</text>';
            if (! isset($rows[$day])) {
                $o .= '<g class="h"><rect class="hit" x="' . round($L + $i * $slot, 1) . '" y="' . $T . '" width="' . round($slot, 1) . '" height="' . $ph . '"/><title>' . self::md_dow($ymd) . ': 10위 밖</title></g>';
                continue;
            }
            $r = $rows[$day];
            $h = $base - $y((int) $r['audi_cnt']);
            $rad = min(4, $bw / 2, $h);
            $x1 = round($x, 1); $x2 = round($x + $bw, 1); $yt = round($base - $h, 1);
            $path = 'M' . $x1 . ',' . $base . 'V' . round($yt + $rad, 1) . 'Q' . $x1 . ',' . $yt . ' ' . round($x1 + $rad, 1) . ',' . $yt
                . 'H' . round($x2 - $rad, 1) . 'Q' . $x2 . ',' . $yt . ' ' . $x2 . ',' . round($yt + $rad, 1) . 'V' . $base . 'Z';
            $tip = self::md_dow($ymd) . ' · ' . $r['rank_no'] . '위 · ' . number_format($r['audi_cnt']) . '명 (누적 ' . number_format($r['audi_acc']) . '명)';
            $o .= '<g class="h"><rect class="hit" x="' . round($L + $i * $slot, 1) . '" y="' . $T . '" width="' . round($slot, 1) . '" height="' . $ph . '"/>'
                . '<path class="b" d="' . $path . '"/><title>' . $tip . '</title></g>';
        }
        $o .= '<line class="ax" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $base . '" y2="' . $base . '"/></svg>';
        return $o;
    }

    private static function short_num($v)
    {
        if ($v >= 10000) { $m = $v / 10000; return (floor($m) == $m ? (int) $m : number_format($m, 1)) . '만'; }
        return number_format($v);
    }
}
