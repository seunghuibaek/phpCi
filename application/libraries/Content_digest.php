<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 매거진 정기 글 자동 발행 (Updater 'digest' 작업, 매일 1회 확인 → 때가 된 글만 만듦)
 *
 *   주말 축제   : 목·금·토요일에 그 주 토·일요일 글   (slug weekend-festivals-YYYYMMDD(토))   카테고리 festival
 *   주간 박스오피스: 월·화·수요일에 지난주(월~일) 글     (slug boxoffice-week-YYYYMMDD(월))    카테고리 movie
 *   월간 띠별 운세 : 매월 1~3일에 그달 글                (slug fortune-month-YYYYMM)           카테고리 saju
 *   책 이야기     : 매월 3~7일 지난달 인기 대출, 화·금 한 권 소개 (libraries/Book_digest.php, LIBRARY_KEY 필요) 카테고리 book
 *   주간 영상 모음 : 금·토·일요일에 그 주 재밌는 영상 모음 (libraries/Video_digest.php, YOUTUBE_KEY 필요) 카테고리 watch
 *
 * 모두 이 사이트가 모은 데이터(축제·날씨·회차 기록, 박스오피스 일별 기록, 운세 계산)로 만든 정리 글이라
 * 원문을 옮긴 글이 아닙니다. 사실만 적고(추측 문장 없음), 같은 slug 가 있으면 다시 만들지 않습니다.
 * 본문 링크는 /travel/... 처럼 사이트 루트 기준 상대 주소(실행한 호스트 이름이 글에 박히지 않게).
 */
class Content_digest
{
    const DOW = array('일', '월', '화', '수', '목', '금', '토');
    const NTH = array(1 => '첫째', 2 => '둘째', 3 => '셋째', 4 => '넷째', 5 => '다섯째');

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model(array('post_model', 'place_model'));
    }

    /** @return array items, message */
    public function run($today = NULL)
    {
        $today = $today ?: date('Ymd');
        $dow = (int) date('w', strtotime($today));
        $made = array(); $skip = array();
        $jobs = array();
        if (in_array($dow, array(4, 5, 6), TRUE)) $jobs[] = 'weekend';
        if (in_array($dow, array(1, 2, 3), TRUE)) $jobs[] = 'boxoffice';
        if ((int) substr($today, 6, 2) <= 3) $jobs[] = 'fortune';
        // 책 이야기 (도서관 정보나루 키가 있을 때만): 매월 3~7일 인기 대출, 화·금 한 권 소개 — 날짜 판단은 Book_digest 안에서
        $this->CI->load->library('book_digest');
        if ($this->CI->book_digest->has_key()) { $jobs[] = 'book_month'; $jobs[] = 'book_pick'; }
        // 주간 영상 모음 (YouTube 키가 있을 때만): 금·토·일 — 날짜 판단은 Video_digest 안에서
        $this->CI->load->library('video_digest');
        if ($this->CI->video_digest->has_key()) $jobs[] = 'videos';
        foreach ($jobs as $j) {
            try {
                $r = $this->{'make_' . $j}($today);
                if ($r === TRUE) $made[] = $j; elseif (is_string($r)) $skip[] = $j . ': ' . $r;
            } catch (Exception $e) { $skip[] = $j . ' 실패: ' . $e->getMessage(); }
        }
        // 예전 읽을거리에 남은 HTML 글자(&lt;br/&gt; 등) 고치기: 읽을거리 자동 수집이 꺼져 있어도 매일 확인되도록 여기서도 실행
        $this->CI->load->library('content_feed');
        $fixed = $this->CI->content_feed->repair_escaped_html();
        if ($fixed) $skip[] = "예전 읽을거리 {$fixed}건 HTML 표시 고침";
        $msg = $made ? '정기 글 발행: ' . implode(', ', $made) : '오늘 발행할 정기 글 없음';
        if ($skip) $msg .= ' (' . implode(' / ', $skip) . ')';
        return array('items' => count($made), 'message' => $msg);
    }

    // ---------------------------------------------------------------- 공통

    private static function ts($ymd) { return mktime(12, 0, 0, (int) substr($ymd, 4, 2), (int) substr($ymd, 6, 2), (int) substr($ymd, 0, 4)); }
    private static function add($ymd, $n) { return date('Ymd', self::ts($ymd) + $n * 86400); }
    private static function md($ymd) { return (int) substr($ymd, 4, 2) . '월 ' . (int) substr($ymd, 6, 2) . '일'; }
    private static function mdw($ymd) { return self::md($ymd) . '(' . self::DOW[(int) date('w', self::ts($ymd))] . ')'; }
    private static function short($ymd) { return (int) substr($ymd, 4, 2) . '/' . (int) substr($ymd, 6, 2); }
    private static function esc($s) { return strtr(htmlspecialchars((string) $s, ENT_NOQUOTES, 'UTF-8'), array('*' => '\*', '_' => '\_', '[' => '\[', ']' => '\]', '`' => '\`', '|' => '\|')); }

    private function category_id($slug)
    {
        $row = $this->CI->db->get_where('categories', array('slug' => $slug))->row_array();
        return $row ? (int) $row['id'] : 0;
    }

    private function publish($cat, $slug, $title, $desc, $md, $tags, $cover = '', $cover_alt = '', $credit = '')
    {
        $cid = $this->category_id($cat);
        if (! $cid) throw new RuntimeException("카테고리 {$cat} 없음");
        $this->CI->post_model->save(0, array(
            'category_id' => $cid, 'title' => mb_substr($title, 0, 200), 'slug' => $slug,
            'description' => mb_substr(preg_replace('/\s+/u', ' ', $desc), 0, 300), 'content' => $md, 'tags' => mb_substr($tags, 0, 255),
            'cover' => preg_match('#^https://#', $cover) ? mb_substr($cover, 0, 255) : '', 'cover_alt' => mb_substr($cover_alt, 0, 200),
            'image_credit' => mb_substr($credit, 0, 200), 'status' => 'published', 'published_at' => date('Y-m-d H:i:s'),
        ));
        return TRUE;
    }

    private function make_book_month($today) { return $this->CI->book_digest->month($today); }
    private function make_book_pick($today) { return $this->CI->book_digest->pick($today); }
    private function make_videos($today) { return $this->CI->video_digest->week($today); }

    // ---------------------------------------------------------------- 1. 주말 축제

    private function make_weekend($today)
    {
        $dow = (int) date('w', self::ts($today));
        $sat = self::add($today, (6 - $dow + 7) % 7);
        $sun = self::add($sat, 1);
        $slug = 'weekend-festivals-' . $sat;
        if ($this->CI->post_model->slug_exists($slug)) return NULL;

        $regions = $this->CI->place_model->region_map();
        $list = array();
        foreach ($this->CI->place_model->live_festivals() as $p) {
            if ($p['start_dt'] > $sun || $p['end_dt'] < $sat) continue;
            if (! festival_indexable($p['end_dt'], mb_strlen(trim((string) $p['overview'])), $today)) continue;   // 내용이 빈약한 페이지로는 보내지 않음
            $p['tag'] = $p['start_dt'] >= $sat ? 'start' : ($p['end_dt'] <= $sun ? 'last' : 'on');
            $list[] = $p;
        }
        if (count($list) < 3) return '주말 축제가 3곳 미만';
        // 이번 주말 시작 → 이번 주말 마감 → 사진 있는 것 → 이름 순
        $rank = array('start' => 0, 'last' => 1, 'on' => 2);
        usort($list, function ($a, $b) use ($rank) {
            return array($rank[$a['tag']], place_image($a) === '' ? 1 : 0, $a['title']) <=> array($rank[$b['tag']], place_image($b) === '' ? 1 : 0, $b['title']);
        });
        $total = count($list);
        $nStart = count(array_filter($list, function ($p) { return $p['tag'] === 'start'; }));
        $nLast = count(array_filter($list, function ($p) { return $p['tag'] === 'last'; }));
        $list = array_slice($list, 0, 30);

        $this->CI->load->library(array('weather_kma', 'festival_history'));
        $byRegion = array(); $wetNames = array();
        foreach ($list as $p) {
            $w = $this->CI->weather_kma->for_festival($p, $today);
            $wx = array();
            foreach (array($sat, $sun) as $d) {
                if (! $w || ! isset($w['days'][$d]) || $d < $p['start_dt'] || $d > $p['end_dt']) continue;
                $v = $w['days'][$d];
                $wx[] = self::DOW[(int) date('w', self::ts($d))] . ' ' . Weather_kma::icon_emoji($v['sky'], $v['pop']) . ' ' . ($v['sky'] !== '' ? $v['sky'] . ' ' : '') . $v['tmin'] . '°/' . $v['tmax'] . '° ☂' . $v['pop'] . '%';
                if ($v['pop'] >= 60) $wetNames[$p['contentid']] = $p['title'];
            }
            $prev = $this->CI->festival_history->previous($p, 1);
            $hist = '';
            if ($prev) { $cmp = Festival_history::compare($p, $prev[0]); $hist = isset($cmp[1]) ? $cmp[1] : ''; }
            $badge = $p['tag'] === 'start' ? '🆕 이번 주말 시작' : ($p['tag'] === 'last' ? '⏰ 이번 주말 마감' : '진행 중');
            $line = '- **[' . self::esc($p['title']) . '](/travel/festival/' . $p['contentid'] . ')** · ' . place_period($p) . ' · ' . $badge;
            // 어떤 축제인지 알 수 있게: 사진 + 장소 + 소개 한두 문장 (사진은 한국관광공사 이용허락 유형만)
            $img = place_image($p);
            if ($img !== '') $line .= "\n  - [![" . self::esc($p['title']) . '](' . $img . ')](/travel/festival/' . $p['contentid'] . ')';
            if (! empty($p['addr'])) $line .= "\n  - 장소: " . self::esc(mb_substr(trim($p['addr']), 0, 60));
            $about = summary_text($p['overview'], 110);
            if ($about !== '') $line .= "\n  - " . self::esc($about);
            if ($wx) $line .= "\n  - 날씨: " . implode(' · ', $wx);
            if ($hist !== '') $line .= "\n  - " . $hist;
            $rname = region_label($p['region'], $regions) ?: '기타';
            $byRegion[$rname][] = $line;
        }
        uasort($byRegion, function ($a, $b) { return count($b) <=> count($a); });
        $topRegion = key($byRegion);

        $wk = self::NTH[(int) ceil((int) substr($sat, 6, 2) / 7)];
        $title = (int) substr($sat, 4, 2) . '월 ' . $wk . ' 주말(' . self::short($sat) . '~' . self::short($sun) . ') 가볼 만한 축제 ' . $total . '곳';
        $intro = self::mdw($sat) . '~' . self::mdw($sun) . ' 주말에 열리는 축제·행사는 전국 ' . $total . '곳입니다. '
            . ($nStart ? '이번 주말 새로 시작하는 곳이 ' . $nStart . '곳, ' : '') . ($nLast ? '이번 주말이 마지막인 곳이 ' . $nLast . '곳이고, ' : '')
            . '지역별로는 ' . implode(', ', array_map(function ($r, $l) { return $r . ' ' . count($l) . '곳'; }, array_slice(array_keys($byRegion), 0, 3), array_slice($byRegion, 0, 3))) . ' 순으로 많습니다.';
        $md = $intro . "\n\n";
        if ($wetNames) $md .= '> ☔ 주말 강수확률이 60% 이상인 곳: ' . implode(', ', array_map(array(__CLASS__, 'esc'), array_slice(array_values($wetNames), 0, 6))) . (count($wetNames) > 6 ? ' 외 ' . (count($wetNames) - 6) . '곳' : '') . ". 우산이나 우비를 챙기세요.\n\n";
        if ($total > count($list)) $md .= '이 글에는 이번 주말 시작·마감하는 곳을 먼저 골라 ' . count($list) . "곳을 담았습니다. 전체 일정은 [축제 캘린더](/travel/calendar)에서 볼 수 있어요.\n\n";
        foreach ($byRegion as $r => $lines) $md .= '## ' . $r . ' (' . count($lines) . "곳)\n\n" . implode("\n", $lines) . "\n\n";
        $md .= "---\n\n날씨는 기상청 단기·중기예보(" . date('n월 j일') . " 기준)라 바뀔 수 있어요. 축제 정보: 한국관광공사 TourAPI. 일정은 주최 측 사정으로 바뀔 수 있으니 방문 전 축제 페이지의 공식 안내를 확인하세요.\n";

        $cover = ''; $alt = '';
        foreach ($list as $p) { if (($img = place_image($p)) !== '') { $cover = $img; $alt = $p['title']; break; } }
        return $this->publish('festival', $slug, $title, $intro, $md, '주말 축제,' . $topRegion . ' 축제,' . (int) substr($sat, 4, 2) . '월 축제,가볼 만한 곳', $cover, $alt, $cover ? '한국관광공사 TourAPI' : '');
    }

    // ---------------------------------------------------------------- 2. 주간 박스오피스

    private function week_rows($mon)
    {
        $sun = self::add($mon, 6);
        $iso = function ($d) { return substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2); };
        return $this->CI->db->where('target_date >=', $iso($mon))->where('target_date <=', $iso($sun))->order_by('target_date', 'ASC')->get('movie_rank')->result_array();
    }

    private function make_boxoffice($today)
    {
        $dow = (int) date('w', self::ts($today));
        $mon = self::add($today, -(($dow + 6) % 7) - 7);   // 지난주 월요일
        $sun = self::add($mon, 6);
        $slug = 'boxoffice-week-' . $mon;
        if ($this->CI->post_model->slug_exists($slug)) return NULL;
        $rows = $this->week_rows($mon);
        $days = count(array_unique(array_column($rows, 'target_date')));
        if ($days < 6) return '지난주 기록 ' . $days . '일뿐';

        $mv = array(); $market = 0; $daily1 = array();
        foreach ($rows as $r) {
            $c = $r['movie_cd'];
            if (! isset($mv[$c])) $mv[$c] = array('cd' => $c, 'name' => $r['name'], 'sum' => 0, 'best' => 99, 'days' => 0, 'acc' => 0, 'open' => $r['open_dt'], 'first_acc' => NULL, 'first_date' => $r['target_date']);
            $m =& $mv[$c];
            $m['sum'] += (int) $r['audi_cnt']; $m['days']++; $m['best'] = min($m['best'], (int) $r['rank_no']);
            $m['acc'] = max($m['acc'], (int) $r['audi_acc']);
            if ($m['first_acc'] === NULL) $m['first_acc'] = (int) $r['audi_acc'] - (int) $r['audi_cnt'];   // 이번 주 첫 기록 전날까지의 누적
            unset($m);
            $market += (int) $r['audi_cnt'];
            if ((int) $r['rank_no'] === 1) $daily1[$r['movie_cd']] = (isset($daily1[$r['movie_cd']]) ? $daily1[$r['movie_cd']] : 0) + 1;
        }
        uasort($mv, function ($a, $b) { return $b['sum'] <=> $a['sum']; });
        $top = array_slice($mv, 0, 10, TRUE);
        $first = reset($top);

        // 지난주 대비 (그 전 주 기록도 6일 이상일 때만)
        $prevRows = $this->week_rows(self::add($mon, -7));
        $chg = NULL;
        if (count(array_unique(array_column($prevRows, 'target_date'))) >= 6) {
            $pm = array_sum(array_map('intval', array_column($prevRows, 'audi_cnt')));
            if ($pm > 0) $chg = (int) round(($market - $pm) / $pm * 100);
        }
        // 새로 개봉한 영화, 누적 관객 돌파
        $this->CI->load->library('movie_trend');
        $new = array(); $miles = array();
        $iso = function ($d) { return substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2); };
        foreach ($mv as $m) {
            if ($m['open'] >= $iso($mon) && $m['open'] <= $iso($sun)) $new[] = $m;
            foreach (Movie_trend::MILESTONES as $t) if ($m['first_acc'] < $t && $m['acc'] >= $t) $miles[] = '[' . self::esc($m['name']) . '](/movies/' . $m['cd'] . ') ' . people($t);
        }

        $label = (int) substr($mon, 4, 2) . '월 ' . self::NTH[(int) ceil((int) substr($mon, 6, 2) / 7)] . ' 주(' . self::short($mon) . '~' . self::short($sun) . ')';
        $title = $label . ' 박스오피스: 「' . $first['name'] . '」 주간 관객 ' . people($first['sum']) . '으로 1위';
        $intro = self::mdw($mon) . '부터 ' . self::mdw($sun) . '까지 일별 박스오피스 상위 10편을 모아 보면, 한 주 동안 가장 많은 관객을 모은 영화는 「' . $first['name'] . '」('
            . people($first['sum']) . ')입니다.'
            . (isset($daily1[$first['cd']]) ? ' 일별 1위도 ' . $daily1[$first['cd']] . '일 차지했습니다.' : '')
            . ' 상위 10편의 일별 관객을 모두 더하면 ' . people($market) . ($chg !== NULL ? '으로 그 전 주보다 ' . abs($chg) . '% ' . ($chg >= 0 ? '늘었습니다.' : '줄었습니다.') : '입니다.');

        $md = $intro . "\n\n## 주간 관객 순위\n\n| 순위 | 영화 | 주간 관객 | 누적 관객 | 최고 순위 | 순위권 일수 |\n|--:|---|--:|--:|--:|--:|\n";
        $i = 0;
        foreach ($top as $m) $md .= '| ' . (++$i) . ' | [' . self::esc($m['name']) . '](/movies/' . $m['cd'] . ') | ' . number_format($m['sum']) . ' | ' . number_format($m['acc']) . ' | ' . $m['best'] . '위 | ' . $m['days'] . "일 |\n";
        if ($new) {
            $md .= "\n## 이번 주 개봉작\n\n";
            foreach ($new as $m) $md .= '- [' . self::esc($m['name']) . '](/movies/' . $m['cd'] . ') · ' . (int) substr($m['open'], 5, 2) . '월 ' . (int) substr($m['open'], 8, 2) . '일 개봉 · 주간 ' . people($m['sum']) . ' · 최고 ' . $m['best'] . "위\n";
        }
        if ($miles) $md .= "\n## 누적 관객 돌파\n\n- " . implode("\n- ", $miles) . "\n";
        $md .= "\n---\n\n주간 관객은 영화관입장권통합전산망 일별 박스오피스(상위 10편)를 이 사이트가 매일 모아 더한 값이라, 10위 밖으로 밀린 날의 관객은 빠져 있습니다. 영화별 일별 흐름은 각 영화 페이지의 \"박스오피스 흐름\"에서 볼 수 있어요.\n";

        $info = $this->CI->db->select('poster')->get_where('movies', array('movie_cd' => $first['cd']))->row_array();
        $cover = $info ? safe_img($info['poster']) : '';
        return $this->publish('movie', $slug, $title, $intro, $md, '주간 박스오피스,영화 순위,' . $first['name'] . ',관객 수', $cover, $first['name'] . ' 포스터', $cover ? '영화 포스터: KMDb' : '');
    }

    // ---------------------------------------------------------------- 3. 월간 띠별 운세

    private function make_fortune($today)
    {
        $ym = substr($today, 0, 6);
        $slug = 'fortune-month-' . $ym;
        if ($this->CI->post_model->slug_exists($slug)) return NULL;
        $this->CI->load->library('fortune_daily');
        $y = (int) substr($ym, 0, 4); $m = (int) substr($ym, 4, 2);
        $n = (int) date('t', mktime(12, 0, 0, $m, 1, $y));
        $scores = array_fill(0, 12, array()); $rels = array_fill(0, 12, array('합' => 0, '삼합' => 0, '충' => 0));
        for ($d = 1; $d <= $n; $d++) {
            $date = array('y' => $y, 'm' => $m, 'd' => $d);
            foreach (Fortune_daily::zodiac_daily($date) as $b => $z) {
                $scores[$b][sprintf('%04d%02d%02d', $y, $m, $d)] = $z['score'];
                if ($z['relation'] && isset($rels[$b][$z['relation']])) $rels[$b][$z['relation']]++;
            }
        }
        $avg = array();
        foreach ($scores as $b => $s) $avg[$b] = array_sum($s) / count($s);
        arsort($avg);
        $bestZ = key($avg); end($avg); $worstZ = key($avg);

        $title = $y . '년 ' . $m . '월 띠별 운세 총정리: 12띠 좋은 날·조심할 날';
        $intro = $y . '년 ' . $m . '월 한 달(' . $n . '일)의 일진과 12띠의 관계로 계산한 띠별 운세입니다. 이달 평균 점수가 가장 높은 띠는 '
            . Fortune_daily::ZODIAC[$bestZ] . '띠(' . round($avg[$bestZ]) . '점), 가장 낮은 띠는 ' . Fortune_daily::ZODIAC[$worstZ] . '띠(' . round($avg[$worstZ]) . '점)입니다.';
        $md = $intro . "\n\n| 띠 | 이달 평균 | 좋은 날 | 조심할 날 |\n|---|--:|---|---|\n";
        $sections = '';
        foreach (Fortune_daily::SLUGS as $b => $sl) {
            $s = $scores[$b];
            $hi = $s; arsort($hi); $lo = $s; asort($lo);
            $good = array_slice(array_keys($hi), 0, 3); sort($good);
            $bad = array_slice(array_keys($lo), 0, 2); sort($bad);
            $zn = Fortune_daily::ZODIAC[$b] . '띠';
            $md .= '| [' . $zn . '](/today/' . $sl . ') | ' . round($avg[$b]) . '점 | ' . implode(', ', array_map(array(__CLASS__, 'short'), $good)) . ' | ' . implode(', ', array_map(array(__CLASS__, 'short'), $bad)) . " |\n";
            $r = $rels[$b];
            $sections .= '## ' . $zn . "\n\n" . $zn . '의 ' . $m . '월 평균 운세는 ' . round($avg[$b]) . '점입니다. '
                . '좋은 기운이 이어지는 날은 ' . implode(', ', array_map(array(__CLASS__, 'mdw'), $good)) . '이고, '
                . '일정 변동에 조심할 날은 ' . implode(', ', array_map(array(__CLASS__, 'mdw'), $bad)) . '입니다. '
                . '이달에는 ' . $zn . '와 서로 끌어당기는 육합의 날이 ' . $r['합'] . '일, 뜻이 맞는 삼합의 날이 ' . $r['삼합'] . '일, 정면으로 부딪히는 충의 날이 ' . $r['충'] . '일 있습니다. '
                . '날마다의 출생연도별 운세는 [오늘의 ' . $zn . ' 운세](/today/' . $sl . ')와 [이번 주 ' . $zn . ' 운세](/week/' . $sl . ")에서 볼 수 있어요.\n\n";
        }
        $md .= "\n" . $sections . "---\n\n오늘의 운세와 같은 방식(그날의 일진과 띠 지지의 관계)으로 날마다 계산한 점수를 모은 것입니다. 재미로 즐기는 콘텐츠예요.\n";
        $cover = base_url('assets/og/today.jpg');
        return $this->publish('saju', $slug, $title, $intro, $md, $m . '월 운세,띠별 운세,이달의 운세,' . $y . '년 운세', $cover, $m . '월 띠별 운세', '');
    }
}
