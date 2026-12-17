<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 매거진 '책 이야기' 자동 발행 (도서관 정보나루 = 전국 공공도서관 대출 데이터, 국립중앙도서관 운영)
 *
 *   month($today) : 매월 3~7일, 지난달 "도서관 인기 대출 책" (전체 TOP10 + 연령별 TOP5 + 지난달 대비 + 여러 연령대 공통)
 *                   slug books-loan-YYYYMM
 *   pick($today)  : 화·금요일, 인기 대출 책 중 아직 소개하지 않은 한 권의 "누가 빌리나" 분석
 *                   (연령·성별 대출 순위, 월별 대출 추이, 키워드, 함께 빌린 책)   slug book-{isbn13}
 *
 * 키: 관리자 > 설정의 LIBRARY_KEY (https://www.data4library.kr 회원가입 → 인증키 신청·승인).
 * 책 소개문은 출판사 제공 문구라 앞부분 2문장(최대 200자)만 출처와 함께 인용합니다.
 * 응답은 {"response": {...}} JSON. 목록 항목이 {"doc": {...}} / {"book": {...}} 처럼 한 겹 감싸져 와서 unwrap 으로 벗깁니다.
 */
class Book_digest
{
    const BASE = 'https://data4library.kr/api/';
    const AGES = array('8' => '초등학생', '14' => '청소년', '20' => '20대', '30' => '30대', '40' => '40대');

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('settings', 'http_client'));
        $this->CI->load->model('post_model');
    }

    public function has_key() { return $this->CI->settings->api_key('LIBRARY_KEY') !== ''; }

    // ---------------------------------------------------------------- API

    private function call($op, $params)
    {
        $q = array('authKey' => $this->CI->settings->api_key('LIBRARY_KEY'), 'format' => 'json') + $params;
        try { list($code, $d) = $this->CI->http_client->get_json(self::BASE . $op, $q, 20); }
        catch (RuntimeException $e) {   // https 가 막힌 환경 대비
            try { list($code, $d) = $this->CI->http_client->get_json('http://data4library.kr/api/' . $op, $q, 20); }
            catch (RuntimeException $e2) { throw new RuntimeException("{$op}: " . $e2->getMessage(), $e2->getCode()); }   // 로그에서 어느 API 인지 보이게
        }
        if (! is_array($d) || ! isset($d['response'])) throw new RuntimeException("{$op}: 응답 형식 오류");
        if (! empty($d['response']['error'])) throw new RuntimeException("{$op}: " . $d['response']['error']);
        return $d['response'];
    }

    /** [{"doc": {...}}, ...] → [{...}, ...] */
    private static function unwrap($list)
    {
        $out = array();
        foreach ((array) $list as $x) {
            if (is_array($x) && count($x) === 1 && is_array(reset($x))) $x = reset($x);
            if (is_array($x)) $out[] = $x;
        }
        return $out;
    }

    private function loan_items($from, $to, $age = NULL, $size = 10)
    {
        $p = array('startDt' => $from, 'endDt' => $to, 'pageNo' => 1, 'pageSize' => $size);
        if ($age !== NULL) $p['age'] = $age;
        $r = $this->call('loanItemSrch', $p);   // 인기대출도서 조회 (loanItems 는 없는 주소라 404)
        return self::unwrap(isset($r['docs']) ? $r['docs'] : array());
    }

    // ---------------------------------------------------------------- 공통

    private static function esc($s) { return strtr(htmlspecialchars(trim((string) $s), ENT_NOQUOTES, 'UTF-8'), array('*' => '\*', '_' => '\_', '[' => '\[', ']' => '\]', '`' => '\`', '|' => '\|')); }
    private static function img($u) { $u = trim((string) $u); if (strpos($u, 'http://') === 0) $u = 'https://' . substr($u, 7); return preg_match('#^https://#', $u) ? $u : ''; }
    /** "지은이: 김영하 ; 옮긴이: 홍길동", "한강 지은이", "김영하 (지은이)" → 역할 표시를 뺀 이름 목록 */
    private static function names($a)
    {
        $out = array();
        foreach (preg_split('/[;,]/u', (string) $a) as $x) {
            $x = preg_replace('/\s*\([^)]*\)|(?<!\S)(지은이|지음|저자|글|그림|옮긴이|옮김|엮은이|엮음|원작|감수|기획)(?=\s|:|$)\s*:?/u', ' ', $x);
            $x = trim(preg_replace('/\s+/u', ' ', $x), " :·");
            if ($x !== '' && ! in_array($x, $out, TRUE)) $out[] = $x;
        }
        return $out;
    }

    /** 첫 사람 이름 + "외" */
    private static function author($a)
    {
        $n = self::names($a);
        return $n ? $n[0] . (count($n) > 1 ? ' 외' : '') : '';
    }

    /** "2026-08" → "2026년 8월" */
    private static function ym_label($s)
    {
        return preg_match('/^(\d{4})-?(\d{2})/', (string) $s, $m) ? $m[1] . '년 ' . (int) $m[2] . '월' : (string) $s;
    }
    /** 소개문 앞 2문장(최대 200자) */
    private static function excerpt($t)
    {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $t), ENT_QUOTES, 'UTF-8')));
        if ($t === '') return '';
        preg_match_all('/[^.!?。]+[.!?。]+/u', $t, $m);
        $s = $m[0] ? implode(' ', array_map('trim', array_slice($m[0], 0, 2))) : $t;
        return mb_strlen($s) > 200 ? mb_substr($s, 0, 197) . '…' : $s;
    }

    private function category_id()
    {
        $db = $this->CI->db;
        $row = $db->get_where('categories', array('slug' => 'book'))->row_array();
        if ($row) return (int) $row['id'];
        $max = (int) $db->select_max('sort_order', 'm')->get('categories')->row()->m;
        $db->insert('categories', array('slug' => 'book', 'name' => '책 이야기', 'description' => '도서관 대출 기록으로 보는 요즘 읽히는 책', 'sort_order' => $max + 1, 'created_at' => date('Y-m-d H:i:s')));
        return (int) $db->insert_id();
    }

    private function publish($slug, $title, $desc, $md, $tags, $cover, $alt)
    {
        $this->CI->post_model->save(0, array(
            'category_id' => $this->category_id(), 'title' => mb_substr($title, 0, 200), 'slug' => $slug,
            'description' => mb_substr(preg_replace('/\s+/u', ' ', $desc), 0, 300), 'content' => $md, 'tags' => mb_substr($tags, 0, 255),
            'cover' => $cover !== '' ? mb_substr($cover, 0, 255) : '', 'cover_alt' => mb_substr($alt, 0, 200),
            'image_credit' => $cover !== '' ? '책 표지: 도서관 정보나루 제공' : '', 'status' => 'published', 'published_at' => date('Y-m-d H:i:s'),
        ));
        return TRUE;
    }

    private static function month_range($ym)
    {
        $t = mktime(12, 0, 0, (int) substr($ym, 4, 2), 1, (int) substr($ym, 0, 4));
        return array(date('Y-m-01', $t), date('Y-m-t', $t));
    }

    // ---------------------------------------------------------------- 1. 월간 인기 대출

    public function month($today)
    {
        $d = (int) substr($today, 6, 2);
        if ($d < 3 || $d > 7) return NULL;   // 지난달 통계가 모일 시간을 두고 3~7일에만
        $t = mktime(12, 0, 0, (int) substr($today, 4, 2), 1, (int) substr($today, 0, 4));
        $ym = date('Ym', strtotime('-1 month', $t)); $pym = date('Ym', strtotime('-2 month', $t));
        $slug = 'books-loan-' . $ym;
        if ($this->CI->post_model->slug_exists($slug)) return NULL;
        list($from, $to) = self::month_range($ym);
        $all = $this->loan_items($from, $to, NULL, 10);
        if (count($all) < 5) return '지난달 대출 데이터 부족';
        list($pf, $pt) = self::month_range($pym);
        $prevRank = array();
        try { foreach ($this->loan_items($pf, $pt, NULL, 50) as $b) $prevRank[$b['isbn13']] = (int) $b['ranking']; } catch (Exception $e) {}
        $byAge = array();
        foreach (self::AGES as $age => $label) { try { $byAge[$age] = $this->loan_items($from, $to, $age, 5); } catch (Exception $e) {} }

        $m = (int) substr($ym, 4, 2); $y = (int) substr($ym, 0, 4);
        $first = $all[0];
        // 지난달 대비
        $moves = array(); $news = array();
        foreach ($all as $b) {
            $r = (int) $b['ranking'];
            if (! isset($prevRank[$b['isbn13']])) { if ($prevRank) $news[] = $b; continue; }
            $diff = $prevRank[$b['isbn13']] - $r;
            if ($diff >= 3) $moves[] = '『' . self::esc($b['bookname']) . '』 ' . $prevRank[$b['isbn13']] . '위 → ' . $r . '위';
        }
        // 여러 연령대 순위에 함께 오른 책
        $cnt = array(); $names = array();
        foreach ($byAge as $age => $list) foreach ($list as $b) { $cnt[$b['isbn13']][] = self::AGES[$age]; $names[$b['isbn13']] = $b['bookname']; }
        $shared = array_filter($cnt, function ($a) { return count($a) >= 2; });

        $title = $y . '년 ' . $m . '월 도서관 인기 대출 책 TOP 10: 「' . $first['bookname'] . '」 1위';
        $intro = $y . '년 ' . $m . '월 한 달 동안 전국 공공도서관에서 가장 많이 빌린 책은 『' . $first['bookname'] . '』(' . self::author($first['authors']) . ')입니다. '
            . '한 달 동안 ' . number_format((int) $first['loan_count']) . '번 대출됐어요.'
            . ($news ? ' 10위 안의 ' . count($news) . '권은 지난달 50위 밖에 있다가 새로 올라왔습니다.' : '');
        $md = $intro . "\n\n## 전체 TOP 10\n\n| 순위 | 책 | 지은이 | 출판사 | 대출 |\n|--:|---|---|---|--:|\n";
        foreach ($all as $b) $md .= '| ' . (int) $b['ranking'] . ' | ' . self::esc($b['bookname']) . ' | ' . self::esc(self::author($b['authors'])) . ' | ' . self::esc($b['publisher']) . ' | ' . number_format((int) $b['loan_count']) . "번 |\n";
        if ($moves || $news) {
            $md .= "\n## 지난달과 달라진 점\n\n";
            foreach ($moves as $x) $md .= '- ⬆️ ' . $x . "\n";
            foreach ($news as $b) $md .= '- 🆕 『' . self::esc($b['bookname']) . '』 지난달 50위 밖 → ' . (int) $b['ranking'] . "위\n";
        }
        foreach ($byAge as $age => $list) {
            if (! $list) continue;
            $md .= "\n## " . self::AGES[$age] . "이 많이 빌린 책\n\n";
            foreach ($list as $b) $md .= (int) $b['ranking'] . '. 『' . self::esc($b['bookname']) . '』 · ' . self::esc(self::author($b['authors'])) . ' · ' . number_format((int) $b['loan_count']) . "번\n";
        }
        if ($shared) {
            $md .= "\n## 여러 연령대가 함께 빌린 책\n\n";
            foreach ($shared as $isbn => $ages) $md .= '- 『' . self::esc($names[$isbn]) . '』 · ' . implode(', ', $ages) . " 순위에 모두 올랐어요\n";
        }
        $md .= "\n---\n\n자료: 도서관 정보나루(국립중앙도서관, 전국 공공도서관 대출 데이터) " . $y . '년 ' . $m . "월 대출 순위. 대출 횟수는 참여 도서관의 기록을 더한 값이에요.\n";
        return $this->publish($slug, $title, $intro, $md, $m . '월 인기 도서,도서관 대출 순위,베스트셀러,책 추천,' . $first['bookname'], self::img($first['bookImageURL']), $first['bookname'] . ' 표지');
    }

    // ---------------------------------------------------------------- 2. 한 권 분석

    public function pick($today)
    {
        $dow = (int) date('w', mktime(12, 0, 0, (int) substr($today, 4, 2), (int) substr($today, 6, 2), (int) substr($today, 0, 4)));
        if (! in_array($dow, array(2, 5), TRUE)) return NULL;   // 화·금
        // 이번 주에 이미 한 권 소개했으면 건너뜀 (같은 날 두 번 실행 방지)
        if ($this->CI->db->like('slug', 'book-', 'after')->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('posts')) return NULL;   // 실제 오늘 기준

        // 연령대를 주마다 돌려 가며 고름 (전체 → 초등 → 청소년 → 20대 → 30대 → 40대)
        $ages = array_merge(array(NULL), array_keys(self::AGES));
        $age = $ages[((int) date('W', strtotime($today)) * 2 + ($dow === 5 ? 1 : 0)) % count($ages)];
        list($from, $to) = array(date('Y-m-d', strtotime($today . ' -60 days')), date('Y-m-d', strtotime($today . ' -1 day')));
        $cands = $this->loan_items($from, $to, $age, 30);
        $book = NULL; $detail = NULL;
        foreach ($cands as $c) {
            $isbn = preg_replace('/\D/', '', (string) $c['isbn13']);
            if (strlen($isbn) !== 13 || $this->CI->post_model->slug_exists('book-' . $isbn)) continue;
            $u = $this->call('usageAnalysisList', array('isbn13' => $isbn));
            if (empty($u['book']) || empty($u['loanGrps'])) continue;
            $book = $c; $detail = $u; break;
        }
        if (! $book) return '소개할 새 책 없음';

        $b = $detail['book'] + $book;
        $isbn = preg_replace('/\D/', '', (string) $book['isbn13']);
        $name = trim($b['bookname']);
        $grps = array_slice(self::unwrap($detail['loanGrps']), 0, 5);
        $hist = self::unwrap(isset($detail['loanHistory']) ? $detail['loanHistory'] : array());
        $kws = array_slice(self::unwrap(isset($detail['keywords']) ? $detail['keywords'] : array()), 0, 10);
        $co = array_slice(self::unwrap(isset($detail['coLoanBooks']) ? $detail['coLoanBooks'] : array()), 0, 5);
        $ex = self::excerpt(isset($b['description']) ? $b['description'] : '');

        $who = $grps ? trim($grps[0]['age'] . ' ' . $grps[0]['gender']) : '';
        $title = '『' . $name . '』, 도서관에서 누가 가장 많이 빌릴까?';
        $intro = '이번에 소개할 책은 『' . $name . '』(' . self::author($b['authors']) . ', ' . trim($b['publisher']) . ($b['publication_year'] ? ', ' . (int) $b['publication_year'] . '년' : '') . ')입니다. 최근 두 달 동안 '
            . ($age === NULL ? '전국 공공도서관' : self::AGES[$age] . ' 이용자') . ' 대출 순위 ' . (int) $book['ranking'] . '위에 올랐어요.'
            . ($who !== '' ? ' 이 책을 가장 많이 빌린 사람들은 ' . $who . '이에요.' : '');
        $md = $intro . "\n\n";
        if ($ex !== '') $md .= '> ' . self::esc($ex) . "\n>\n> — 책 소개 중에서 (도서관 정보나루)\n\n";
        $md .= "## 한눈에 보기\n\n- **지은이**: " . self::esc(implode(', ', self::names($b['authors']))) . "\n- **출판사**: " . self::esc($b['publisher']) . ($b['publication_year'] ? ' (' . (int) $b['publication_year'] . ')' : '') . "\n"
            . (! empty($b['class_nm']) ? '- **분야**: ' . self::esc($b['class_nm']) . "\n" : '') . '- **ISBN**: ' . $isbn . "\n";
        if ($kws) $md .= '- **키워드**: ' . implode(' · ', array_map(function ($k) { return '#' . self::esc($k['word']); }, $kws)) . "\n";
        if ($grps) {
            $md .= "\n## 누가 많이 빌렸을까\n\n| 순위 | 연령·성별 | 대출 |\n|--:|---|--:|\n";
            foreach ($grps as $g) $md .= '| ' . (int) $g['ranking'] . ' | ' . self::esc(trim($g['age'] . ' ' . $g['gender'])) . ' | ' . number_format((int) $g['loanCnt']) . "번 |\n";
        }
        if (count($hist) >= 3) {
            $hist = array_slice($hist, -6);
            $peak = $hist[0]; foreach ($hist as $h) if ((int) $h['loanCnt'] > (int) $peak['loanCnt']) $peak = $h;
            $md .= "\n## 월별 대출 흐름\n\n최근 " . count($hist) . '달 중 대출이 가장 많았던 달은 ' . self::ym_label($peak['month']) . '(' . number_format((int) $peak['loanCnt']) . "번)이에요.\n\n| 달 | 대출 |\n|---|--:|\n";
            foreach ($hist as $h) $md .= '| ' . self::ym_label($h['month']) . ' | ' . number_format((int) $h['loanCnt']) . "번 |\n";
        }
        if ($co) {
            $md .= "\n## 이 책을 빌린 사람들이 함께 빌린 책\n\n";
            foreach ($co as $c) $md .= '- 『' . self::esc($c['bookname']) . '』 · ' . self::esc(self::author(isset($c['authors']) ? $c['authors'] : '')) . "\n";
        }
        $md .= "\n---\n\n자료: 도서관 정보나루(국립중앙도서관, 전국 공공도서관 대출 데이터) " . date('Y년 n월 j일') . " 기준. 가까운 도서관의 소장·대출 여부는 [도서관 정보나루](https://www.data4library.kr)에서 찾아볼 수 있어요.\n";
        $tags = '책 추천,도서관 인기 도서,' . $name . ($kws ? ',' . implode(',', array_map(function ($k) { return $k['word']; }, array_slice($kws, 0, 2))) : '');
        return $this->publish('book-' . $isbn, $title, $intro, $md, $tags, self::img(isset($b['bookImageURL']) ? $b['bookImageURL'] : ''), $name . ' 표지');
    }
}
