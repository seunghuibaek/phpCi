<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 공연예술통합전산망(KOPIS) 오픈 API 수집 -> shows 테이블
 *
 *  - pblprfr          공연 목록 (조회 기간은 한 번에 최대 31일이라 기간을 나눠 받음)
 *  - pblprfr/{id}     공연 상세 (출연진·줄거리·가격·소개 이미지·예매처). 호출 수를 아끼려고 비어 있는 공연만 채움
 *
 *  - prfplc/{id}      공연시설 상세 (주소·전화·좌석 수·위치·편의시설, show_venues 에 캐시)
 *
 * 인증키는 관리자 > 설정의 KOPIS_KEY (또는 local.php 의 api_keys). 응답은 XML.
 * 예외 메시지에는 URL(=키)을 넣지 않습니다.
 */
class Kopis_api
{
    const BASE = 'https://kopis.or.kr/openApi/restful';   // /pblprfr(공연), /prfplc(공연시설)
    const ROWS = 100;
    const WINDOW_DAYS = 31;      // KOPIS 조회 기간 제한
    const AHEAD_DAYS = 30;       // 오늘부터 이 기간(조회 한도 31일 안) 안에 걸쳐 있는 공연을 수집
    const MAX_PAGES = 40;        // 한 기간당 안전 상한 (4,000건)

    private $CI;
    private $key;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('http_client', 'settings'));
    }

    private function key()
    {
        if ($this->key === NULL) $this->key = $this->CI->settings->api_key('KOPIS_KEY');
        return $this->key;
    }

    public function has_key() { return $this->key() !== ''; }

    // KOPIS 방화벽은 가끔 정상 요청에도 'Request Blocked'(HTTP 400)를 돌려줍니다(인증키 문제가 아님).
    // 연속 호출이 몰릴 때 특히 잦아서, 브라우저와 같은 형태로 요청하고 막히면 잠시 기다렸다가 다시 시도합니다.
    const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
    const RETRIES = 3;            // 막혔을 때 다시 시도하는 횟수 (처음 1번 + 3번)
    const CALL_GAP_US = 300000;   // 호출 사이 기본 간격(0.3초)
    const NODATA_DAYS = 30;       // KOPIS 가 상세 '데이터 없음(04)'이라고 한 공연은 이 기간 동안 다시 묻지 않음
    const LIVE_GAP = 5;           // 방문자가 상세 화면을 열 때의 즉시 호출: 사이트 전체에서 5초에 한 번까지
    const BLOCK_COOLDOWN = 600;   // 방화벽에 막히면 즉시 호출을 10분 쉼

    /** 방화벽 차단·일시 오류처럼 기다렸다 다시 하면 되는 응답인가 */
    private static function transient($code, $body)
    {
        if ($code === 429 || $code >= 500) return TRUE;
        return $code >= 400 && stripos((string) $body, 'Request Blocked') !== FALSE;
    }

    /** 호출 후 SimpleXMLElement 반환 */
    private function call($path, $params = array(), $timeout = 30)
    {
        $params['service'] = $this->key();
        $opts = array('user_agent' => self::UA, 'accept' => 'application/xml, text/xml, */*;q=0.8');
        $code = 0; $body = '';
        for ($try = 0; $try <= self::RETRIES; $try++) {
            if ($try > 0) sleep($try + 1);   // 2초, 3초, 4초 간격으로 재시도
            try {
                list($code, $body) = $this->CI->http_client->get(self::BASE . $path, $params, $timeout, $opts);
            } catch (RuntimeException $e) {
                if ($try < self::RETRIES) continue;   // 네트워크 오류도 잠깐 뒤에 다시
                throw new RuntimeException('KOPIS 호출 실패: ' . $e->getMessage());
            }
            if ($code < 400 || ! self::transient($code, $body)) break;
        }
        if ($code >= 400) {
            if (stripos((string) $body, 'Request Blocked') !== FALSE) throw new RuntimeException("KOPIS 방화벽이 요청을 일시 차단했습니다 (HTTP {$code}, " . (self::RETRIES + 1) . '번 시도). 잠시 뒤 다시 실행하세요.');
            throw new RuntimeException("KOPIS 호출 실패: HTTP {$code} (인증키·활용 상태를 확인하세요)");
        }
        $prev = libxml_use_internal_errors(TRUE);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if ($xml === FALSE) throw new RuntimeException('KOPIS 응답을 읽지 못했습니다: ' . mb_substr(trim(strip_tags($body)), 0, 100));
        // 오류 응답: <dbs><db><returncode>01</returncode><errmsg>...</errmsg>
        if (isset($xml->db->returncode) && (string) $xml->db->returncode !== '00') {
            throw new RuntimeException('KOPIS 오류 ' . $xml->db->returncode . ': ' . $xml->db->errmsg);
        }
        return $xml;
    }

    private static function s($node, $name)
    {
        return isset($node->$name) ? trim((string) $node->$name) : '';
    }

    /** '2026.11.19' -> '20261119' */
    private static function ymd($v) { return preg_replace('/\D/', '', (string) $v); }

    private function upsert($d)
    {
        $id = self::s($d, 'mt20id');
        $from = self::ymd(self::s($d, 'prfpdfrom'));
        $to = self::ymd(self::s($d, 'prfpdto'));
        if ($id === '' || strlen($from) !== 8 || strlen($to) !== 8) return FALSE;
        $this->CI->db->query(
            'INSERT INTO shows (show_id, title, start_dt, end_dt, venue, area, genre, state, poster, openrun, fetched_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE title=VALUES(title), start_dt=VALUES(start_dt), end_dt=VALUES(end_dt), venue=VALUES(venue), area=VALUES(area),
               genre=VALUES(genre), state=VALUES(state), poster=VALUES(poster), openrun=VALUES(openrun), fetched_at=VALUES(fetched_at)',
            array($id, self::s($d, 'prfnm'), $from, $to, self::s($d, 'fcltynm'), self::s($d, 'area'), self::s($d, 'genrenm'),
                self::s($d, 'prfstate'), self::s($d, 'poster'), self::s($d, 'openrun') === 'Y' ? 'Y' : 'N', date('Y-m-d H:i:s')));
        return TRUE;
    }

    /** 오늘부터 AHEAD_DAYS 동안 진행·예정인 공연 목록 */
    public function fetch_list(&$warnings = array())
    {
        $n = 0;
        $from = strtotime('today');
        $limit = strtotime('+' . self::AHEAD_DAYS . ' days', $from);
        for ($s = $from; $s <= $limit; $s = strtotime('+' . self::WINDOW_DAYS . ' days', $s)) {
            $e = min(strtotime('+' . (self::WINDOW_DAYS - 1) . ' days', $s), $limit);
            for ($page = 1; $page <= self::MAX_PAGES; $page++) {
                try {
                    $xml = $this->call('/pblprfr', array('stdate' => date('Ymd', $s), 'eddate' => date('Ymd', $e), 'cpage' => $page, 'rows' => self::ROWS));
                } catch (RuntimeException $ex) {
                    if ($n === 0 && $page === 1 && $s === $from) throw $ex;   // 처음부터 실패하면 중단
                    $warnings[] = date('m/d', $s) . ' p' . $page . ': ' . $ex->getMessage();
                    break;
                }
                $cnt = 0;
                foreach ($xml->db as $d) { $cnt++; if ($this->upsert($d)) $n++; }
                if ($cnt < self::ROWS) break;
                usleep(self::CALL_GAP_US);
            }
            usleep(self::CALL_GAP_US);
        }
        return $n;
    }

    private static $TAGS = array('visit' => '내한', 'child' => '아동·가족', 'daehakro' => '대학로', 'festival' => '페스티벌', 'musicallicense' => '라이선스', 'musicalcreate' => '창작');
    private static $FACILITIES = array('parkinglot' => '주차시설', 'restaurant' => '레스토랑', 'cafe' => '카페', 'store' => '편의점', 'nolibang' => '놀이방',
        'suyu' => '수유실', 'parkbarrier' => '장애인 주차구역', 'restbarrier' => '장애인 화장실', 'runwbarrier' => '경사로', 'elevbarrier' => '엘리베이터');

    /** 가격 안내문에서 최저 가격(원). 무료면 0, 알 수 없으면 NULL */
    public static function min_price($text)
    {
        if (preg_match_all('/(\d{1,3}(?:,\d{3})+|\d{3,})\s*원/u', (string) $text, $m)) {
            $nums = array_map(function ($v) { return (int) str_replace(',', '', $v); }, $m[1]);
            $nums = array_filter($nums, function ($n) { return $n > 0; });
            if ($nums) return min($nums);
        }
        return preg_match('/무료/u', (string) $text) ? 0 : NULL;
    }

    /** 공연시설 정보를 받아 show_venues 에 저장 (30일 안에 받은 것은 재사용) */
    private function ensure_venue($venueId, $timeout = 30)
    {
        if ($venueId === '') return;
        $row = $this->CI->db->query('SELECT fetched_at FROM show_venues WHERE venue_id = ?', array($venueId))->row_array();
        if ($row && strtotime($row['fetched_at']) > strtotime('-30 days')) return;
        try {
            $xml = $this->call('/prfplc/' . rawurlencode($venueId), array(), $timeout);
        } catch (RuntimeException $e) {
            return;   // 공연장 정보는 없어도 공연 상세는 보여 줄 수 있음
        }
        if (! isset($xml->db)) return;
        $d = $xml->db;
        $fac = array();
        foreach (self::$FACILITIES as $k => $label) if (self::s($d, $k) === 'Y') $fac[] = $label;
        $num = function ($v) { return is_numeric($v) ? (float) $v : NULL; };
        $seats = self::s($d, 'seatscale');
        $this->CI->db->query(
            'INSERT INTO show_venues (venue_id, name, addr, tel, url, seats, halls, kind, lat, lon, facilities, fetched_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE name=VALUES(name), addr=VALUES(addr), tel=VALUES(tel), url=VALUES(url), seats=VALUES(seats), halls=VALUES(halls),
               kind=VALUES(kind), lat=VALUES(lat), lon=VALUES(lon), facilities=VALUES(facilities), fetched_at=VALUES(fetched_at)',
            array($venueId, self::s($d, 'fcltynm'), self::s($d, 'adres'), self::s($d, 'telno'), self::s($d, 'relateurl'),
                is_numeric($seats) ? (int) $seats : NULL, is_numeric(self::s($d, 'mt13cnt')) ? (int) self::s($d, 'mt13cnt') : NULL,
                self::s($d, 'fcltychartr'), $num(self::s($d, 'la')), $num(self::s($d, 'lo')), implode(',', $fac), date('Y-m-d H:i:s')));
    }

    // ------------------------------------------------------------ 상세 '데이터 없음' 기억 · 즉시 호출 조절
    // 목록에는 있지만 상세는 지워진 공연이 있어(KOPIS 오류 04 NODATA), 그대로 두면 방문할 때마다·매일 같은 요청이 반복되고
    // 방화벽에 막힘. settings 의 kopis_nodata(JSON: 공연ID => 기록 시각)에 적어 두고 NODATA_DAYS 동안 건너뜀.

    /** @return array 공연ID => unix time (기간 지난 것은 뺌) */
    public function nodata_ids()
    {
        $m = json_decode((string) $this->CI->settings->get('kopis_nodata', ''), TRUE);
        if (! is_array($m)) return array();
        $limit = time() - self::NODATA_DAYS * 86400;
        return array_filter($m, function ($t) use ($limit) { return (int) $t > $limit; });
    }

    public function is_nodata($showId) { $m = $this->nodata_ids(); return isset($m[(string) $showId]); }

    private function mark_nodata($showId)
    {
        $m = $this->nodata_ids();
        $m[(string) $showId] = time();
        if (count($m) > 3000) { asort($m); $m = array_slice($m, -3000, NULL, TRUE); }
        $this->CI->settings->set('kopis_nodata', json_encode($m));
        log_message('info', 'KOPIS 상세 없음(NODATA) - ' . self::NODATA_DAYS . '일 동안 다시 요청하지 않음: ' . $showId);
    }

    /**
     * 방문자가 상세 화면을 열었을 때 즉시 상세를 받아도 되는지 (사이트 전체 LIVE_GAP 초에 한 번, 방화벽 차단 뒤엔 쉼).
     * TRUE 면 다음 차례를 예약하므로 호출 직전에 부를 것.
     */
    public function live_slot()
    {
        $next = (int) $this->CI->settings->get('kopis_live_next', '0');
        if (time() < $next) return FALSE;
        $this->CI->settings->set('kopis_live_next', (string) (time() + self::LIVE_GAP));
        return TRUE;
    }

    public function live_cooldown() { $this->CI->settings->set('kopis_live_next', (string) (time() + self::BLOCK_COOLDOWN)); }

    /**
     * 공연 하나의 상세(+공연시설)를 받아 저장. 성공하면 TRUE.
     * 방문자가 상세 화면을 열었을 때도 쓰므로 $timeout 을 짧게 줄 수 있음.
     * KOPIS 가 '데이터 없음(04)'이면 기억해 두고 FALSE (예외 아님). 그 밖의 실패는 RuntimeException.
     */
    public function fetch_detail($showId, $timeout = 30)
    {
        if ($this->is_nodata($showId)) return FALSE;
        try {
            $xml = $this->call('/pblprfr/' . rawurlencode($showId), array(), $timeout);
        } catch (RuntimeException $e) {
            if (strpos($e->getMessage(), 'KOPIS 오류 04') === 0) { $this->mark_nodata($showId); return FALSE; }
            throw $e;
        }
        if (! isset($xml->db)) return FALSE;
        $d = $xml->db;
        $this->upsert($d);   // 순위에만 있고 목록에는 없던 공연도 기본 정보부터 저장
        $imgs = array();
        if (isset($d->styurls->styurl)) foreach ($d->styurls->styurl as $u) { $u = trim((string) $u); if ($u !== '') $imgs[] = $u; }
        $links = array();
        if (isset($d->relates->relate)) foreach ($d->relates->relate as $rl) {
            $url = trim((string) $rl->relateurl);
            if ($url !== '') $links[] = array('name' => trim((string) $rl->relatenm), 'url' => $url);
        }
        $tags = array();
        foreach (self::$TAGS as $k => $label) if (self::s($d, $k) === 'Y') $tags[] = $label;
        $venueId = self::s($d, 'mt10id');
        $price = mb_substr(self::s($d, 'pcseguidance'), 0, 500);
        $this->CI->db->query(
            'UPDATE shows SET cast_txt=?, crew_txt=?, runtime=?, age=?, producer=?, price=?, price_min=?, venue_id=?, tags=?, schedule=?, story=?, intro_images=?, links=?, detail_at=? WHERE show_id=?',
            array(self::s($d, 'prfcast'), self::s($d, 'prfcrew'), self::s($d, 'prfruntime'), self::s($d, 'prfage'), self::s($d, 'entrpsnm'),
                $price, self::min_price($price), $venueId, implode(',', $tags), mb_substr(self::s($d, 'dtguidance'), 0, 500), self::s($d, 'sty'),
                json_encode($imgs, JSON_UNESCAPED_SLASHES), json_encode($links, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                date('Y-m-d H:i:s'), $showId));
        $this->ensure_venue($venueId, $timeout);
        return TRUE;
    }

    /** 상세를 아직 받지 않은 공연(곧 시작·진행 중인 것부터)을 채움 */
    public function fetch_details($limit = 40, &$warnings = array())
    {
        // '데이터 없음'으로 기억한 공연은 빼고 (맨 앞에 쌓여 뒤쪽 공연의 수집을 막지 않도록)
        $this->CI->db->select('show_id')->from('shows')->where('detail_at IS NULL', NULL, FALSE)->where('hidden', 0)->where('end_dt >=', date('Ymd'));
        $skip = array_keys($this->nodata_ids());
        if ($skip) $this->CI->db->where_not_in('show_id', array_map('strval', $skip));
        $q = $this->CI->db->order_by('start_dt', 'ASC')->order_by('show_id', 'ASC')->limit((int) $limit)->get();
        $done = 0;
        foreach ($q->result_array() as $r) {
            try {
                if ($this->fetch_detail($r['show_id'])) $done++;
            } catch (RuntimeException $e) {
                $warnings[] = "상세 {$r['show_id']}: " . $e->getMessage();
                if (count($warnings) >= 5) break;   // 인증·한도 문제면 더 시도하지 않음
                continue;
            }
            usleep(self::CALL_GAP_US);
        }
        return $done;
    }

    /** 예매 순위 장르: 코드 => 이름 ('ALL' 은 전체) */
    public static $RANK_SCOPES = array('ALL' => '전체', 'GGGA' => '뮤지컬', 'AAAA' => '연극', 'CCCD' => '대중음악', 'CCCA' => '클래식', 'CCCC' => '국악', 'BBBC' => '무용', 'EEEA' => '복합', 'EEEB' => '서커스·마술');

    /** 최근 7일(어제까지) 예매 순위를 장르별로 받아 show_rank 를 교체 저장. 반환: array(저장 건수, 공연 ID 목록) */
    public function fetch_rank(&$warnings = array())
    {
        $from = date('Ymd', strtotime('-7 days'));
        $to = date('Ymd', strtotime('-1 day'));
        $db = $this->CI->db;
        $saved = 0; $ids = array();
        foreach (self::$RANK_SCOPES as $scope => $label) {
            try {
                $params = array('stdate' => $from, 'eddate' => $to);
                if ($scope !== 'ALL') $params['catecode'] = $scope;
                $xml = $this->call('/boxoffice', $params);
            } catch (RuntimeException $e) {
                if ($saved === 0 && $scope === 'ALL') throw $e;
                $warnings[] = "순위 {$label}: " . $e->getMessage();
                continue;
            }
            $rows = array();
            foreach ($xml->boxof as $b) {
                $id = self::s($b, 'mt20id');
                $rn = (int) self::s($b, 'rnum');
                if ($id === '' || $rn < 1 || isset($rows[$rn])) continue;
                $seat = self::s($b, 'seatcnt'); $cnt = self::s($b, 'prfdtcnt');
                $rows[$rn] = array($scope, $rn, $id, self::s($b, 'prfnm'), self::s($b, 'cate'), self::s($b, 'prfpd'), self::s($b, 'area'),
                    preg_replace('/\s+/u', ' ', self::s($b, 'prfplcnm')), is_numeric($seat) ? (int) $seat : NULL, is_numeric($cnt) ? (int) $cnt : NULL,
                    self::s($b, 'poster'), $from, $to, date('Y-m-d H:i:s'));
                $ids[$id] = TRUE;
            }
            if (! $rows) { $warnings[] = "순위 {$label}: 결과 없음"; continue; }   // 빈 응답이면 기존 순위를 지우지 않음
            $db->trans_start();
            $db->query('DELETE FROM show_rank WHERE scope = ?', array($scope));
            foreach ($rows as $r) $db->query('INSERT INTO show_rank (scope, rnum, show_id, title, genre, period, area, venue, seats, perf_cnt, poster, rank_from, rank_to, fetched_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $r);
            $db->trans_complete();
            $saved += count($rows);
            usleep(self::CALL_GAP_US);
        }
        return array($saved, array_keys($ids));
    }

    /** 순위에 올랐지만 shows 에 없는 공연을 상세 API 로 채움 (한 번에 최대 $limit 건) */
    private function fill_rank_missing($ids, $limit, &$warnings)
    {
        if (! $ids) return 0;
        $have = array();
        foreach (array_chunk($ids, 200) as $chunk) {
            foreach ($this->CI->db->select('show_id')->where_in('show_id', $chunk)->get('shows')->result_array() as $r) $have[$r['show_id']] = TRUE;
        }
        $n = 0;
        foreach ($ids as $id) {
            if (isset($have[$id])) continue;
            if ($n >= $limit) break;
            try {
                if ($this->fetch_detail($id)) $n++;
            } catch (RuntimeException $e) {
                $warnings[] = "순위 공연 {$id}: " . $e->getMessage();
                if (count($warnings) >= 5) break;
            }
            usleep(self::CALL_GAP_US);
        }
        return $n;
    }

    public function run_rank()
    {
        if (! $this->has_key()) throw new RuntimeException('KOPIS_KEY(공연예술통합전산망 인증키)가 설정되지 않았습니다. 관리자 > 설정에서 입력하세요.');
        $warn = array();
        list($saved, $ids) = $this->fetch_rank($warn);
        $nf = $this->fill_rank_missing($ids, 30, $warn);
        $msg = "예매 순위 {$saved}건 저장" . ($nf ? ", 목록에 없던 공연 {$nf}건 추가" : '');
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => $saved, 'message' => $msg);
    }

    /** 끝난 지 오래된 공연 정리 */
    public function purge_old($days = 30)
    {
        $this->CI->db->query('DELETE FROM shows WHERE end_dt < ?', array(date('Ymd', strtotime("-{$days} days"))));
        return $this->CI->db->affected_rows();
    }

    /** 전체 수집: 목록 -> 상세 */
    public function run($detailLimit = 40)
    {
        if (! $this->has_key()) throw new RuntimeException('KOPIS_KEY(공연예술통합전산망 인증키)가 설정되지 않았습니다. 관리자 > 설정에서 입력하세요.');
        $warn = array();
        $nl = $this->fetch_list($warn);
        $nd = $detailLimit > 0 ? $this->fetch_details($detailLimit, $warn) : 0;
        $pg = $this->purge_old();
        $msg = "공연 {$nl}건 갱신, 상세 {$nd}건 채움" . ($pg ? ", 지난 공연 {$pg}건 정리" : '');
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => $nl, 'message' => $msg);
    }

    /** 상세만 채우기 */
    public function run_details($limit = 40)
    {
        if (! $this->has_key()) throw new RuntimeException('KOPIS_KEY(공연예술통합전산망 인증키)가 설정되지 않았습니다.');
        $warn = array();
        $nd = $this->fetch_details($limit, $warn);
        $left = (int) $this->CI->db->query('SELECT COUNT(*) c FROM shows WHERE detail_at IS NULL AND hidden = 0 AND end_dt >= ?', array(date('Ymd')))->row()->c;
        $msg = "공연 상세 {$nd}건 채움 (상세 미수집 {$left}건 남음)";
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => $nd, 'message' => $msg);
    }
}
