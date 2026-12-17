<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 전시 수집: 문화포털 "한눈에보는문화정보조회서비스"(한국문화정보원, 공공데이터포털 15138937) -> exhibits 테이블
 *  - period2  오늘부터 60일 안의 공연·전시 목록 중 serviceName=전시 만 저장
 *  - detail2  가격·전화·공식 주소·주소·소개글. 새로 들어왔거나 7일 지난 전시만 한 번에 DETAIL_PER_RUN 건씩 (나머지는 다음 실행에서 이어 받음)
 * 키: 관리자 > 설정의 DATA_GO_KR_KEY (공공데이터포털에서 위 서비스를 따로 활용신청해야 함). 응답은 XML, 글자는 한 번 더 HTML 이스케이프되어 옴.
 */
class Exhibit_api
{
    const BASE = 'https://apis.data.go.kr/B553457/cultureinfo/';
    const DAYS_AHEAD = 60;
    const DETAIL_PER_RUN = 40;     // 초당 요청 제한이 있어 건마다 쉬며 받으므로 한 번에 적게 (실행 시간 제한 대비)
    const GAP_US = 900000;         // 요청 사이 간격 (0.9초)

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('http_client', 'settings'));
    }

    public function has_key() { return $this->CI->settings->api_key('DATA_GO_KR_KEY') !== ''; }
    public function ready() { return $this->CI->db->table_exists('exhibits'); }

    /** 요청 제한(429)이면 잠깐 쉬었다가 최대 2번 더 시도 */
    private function call($op, $params)
    {
        for ($try = 0; ; $try++) {
            try { return $this->call_once($op, $params); }
            catch (RuntimeException $e) {
                if ($e->getCode() !== 429 || $try >= 2) throw $e;
                sleep($try + 1);
            }
        }
    }

    private function call_once($op, $params)
    {
        $q = array_merge($params, array('serviceKey' => rawurldecode($this->CI->settings->api_key('DATA_GO_KR_KEY'))));
        try {
            list($code, $body) = $this->CI->http_client->get(self::BASE . $op, $q, 40, array('accept' => 'application/xml, */*'));
        } catch (RuntimeException $e) {
            throw new RuntimeException("{$op}: " . $e->getMessage());
        }
        $x = @simplexml_load_string($body);
        if ($x === FALSE) throw new RuntimeException("{$op}: XML 이 아닌 응답 (HTTP {$code})");
        if (isset($x->cmmMsgHeader)) {   // 포털 단계 오류 (키 미등록·활용신청 전·요청 제한 등)
            $err = (string) $x->cmmMsgHeader->errMsg;
            if (strpos($err, 'LIMITED_NUMBER') !== FALSE) throw new RuntimeException("{$op}: 초당 요청 제한에 걸렸어요", 429);
            throw new RuntimeException("{$op}: " . (string) $x->cmmMsgHeader->returnAuthMsg . ' ' . $err . (strpos($err, 'NOT_REGISTERED') !== FALSE ? ' (공공데이터포털에서 "한국문화정보원_한눈에보는문화정보조회서비스" 활용신청이 필요합니다)' : ''));
        }
        $rc = (string) $x->header->resultCode;
        if ($rc !== '00' && $rc !== '0') throw new RuntimeException("{$op}: " . $rc . ' ' . (string) $x->header->resultMsg);
        return $x->body;
    }

    /** API 글자: 이스케이프 풀기 + 태그 제거 (소개글은 줄바꿈 유지) */
    public static function clean($s, $keep_lines = FALSE)
    {
        $s = (string) $s;
        for ($i = 0; $i < 2; $i++) $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($keep_lines) {
            $s = preg_replace('#<\s*br\s*/?>|</\s*p\s*>|</\s*div\s*>|</\s*li\s*>#i', "\n", $s);
            $s = trim(strip_tags($s));
            $s = preg_replace("/[ \t\x{00A0}]+/u", ' ', $s);
            $s = preg_replace("/ ?\n ?/", "\n", $s);
            return trim(preg_replace("/\n{3,}/", "\n\n", $s));
        }
        return trim(preg_replace('/\s+/u', ' ', strip_tags($s)));
    }

    /** 무료 판정: '무료' 가 들어 있고 금액(숫자+원)·유료 표시가 없을 때 */
    public static function is_free($price)
    {
        $p = (string) $price;
        return strpos($p, '무료') !== FALSE && ! preg_match('/\d[\d,]*\s*원/u', $p) && strpos($p, '유료') === FALSE;
    }

    private static function url($u)
    {
        $u = self::clean($u);
        return preg_match('#^https?://[^\s<>"\']+$#i', $u) ? mb_substr($u, 0, 500) : '';
    }

    /** @return array message, items */
    public function run()
    {
        if (! $this->has_key()) throw new RuntimeException('공공데이터포털 키(DATA_GO_KR_KEY)가 없습니다.');
        if (! $this->ready()) throw new RuntimeException('exhibits 테이블이 없습니다. sql/migrate_exhibits.sql 을 실행하세요.');
        $db = $this->CI->db;
        $now = date('Y-m-d H:i:s');
        $list = 0; $page = 1; $total = NULL;
        do {
            $b = $this->call('period2', array('from' => date('Ymd'), 'to' => date('Ymd', strtotime('+' . self::DAYS_AHEAD . ' days')), 'PageNo' => $page, 'numOfrows' => 100, 'serviceTp' => 'A', 'sortStdr' => 1));
            if ($total === NULL) $total = (int) $b->totalCount;
            if ($page > 1) usleep(self::GAP_US);
            foreach ($b->items->item as $it) {
                if ((string) $it->serviceName !== '전시') continue;
                $seq = (int) $it->seq;
                $title = self::clean($it->title);
                if ($seq <= 0 || $title === '') continue;
                $thumb = self::url($it->thumbnail);
                $db->query('INSERT INTO exhibits (seq, title, start_dt, end_dt, place, area, sigungu, img, gps_x, gps_y, overview, fetched_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE title = VALUES(title), start_dt = VALUES(start_dt), end_dt = VALUES(end_dt), place = VALUES(place), area = VALUES(area), sigungu = VALUES(sigungu),
                    img = IF(img = \'\', VALUES(img), img), gps_x = VALUES(gps_x), gps_y = VALUES(gps_y), fetched_at = VALUES(fetched_at)',
                    array($seq, mb_substr($title, 0, 200), substr((string) $it->startDate, 0, 8), substr((string) $it->endDate, 0, 8), mb_substr(self::clean($it->place), 0, 120),
                        mb_substr(self::clean($it->area), 0, 30), mb_substr(self::clean($it->sigungu), 0, 40), $thumb,
                        (string) $it->gpsX !== '' ? (float) $it->gpsX : NULL, (string) $it->gpsY !== '' ? (float) $it->gpsY : NULL, '', $now));
                $list++;
            }
            $page++;
        } while ($page <= 20 && ($page - 1) * 100 < $total);

        // 끝난 지 2주 지난 전시는 정리
        $db->query('DELETE FROM exhibits WHERE end_dt < ?', array(date('Ymd', strtotime('-14 days'))));

        // 상세: 아직 안 받았거나 7일 지난 것부터, 끝나는 날이 가까운 순
        $rows = $db->query('SELECT seq FROM exhibits WHERE end_dt >= ? AND (detail_at IS NULL OR detail_at < ?) ORDER BY detail_at IS NULL DESC, end_dt ASC LIMIT ' . (int) self::DETAIL_PER_RUN,
            array(date('Ymd'), date('Y-m-d H:i:s', strtotime('-7 days'))))->result_array();
        $det = 0; $fail = 0;
        $limited = FALSE;
        foreach ($rows as $i => $r) {
            if ($i > 0) usleep(self::GAP_US);
            try {
                $b = $this->call('detail2', array('seq' => (int) $r['seq']));
                $it = $b->items->item;
                if (! $it) { $db->update('exhibits', array('detail_at' => $now), array('seq' => $r['seq'])); continue; }
                $price = mb_substr(self::clean($it->price), 0, 255);
                $ov = self::clean($it->contents1, TRUE);
                $img = self::url($it->imgUrl);
                $upd = array('price' => $price, 'is_free' => self::is_free($price) ? 1 : 0, 'phone' => mb_substr(self::clean($it->phone), 0, 100),
                    'url' => self::url($it->url), 'place_url' => self::url($it->placeUrl), 'addr' => mb_substr(self::clean($it->placeAddr), 0, 255),
                    'overview' => $ov, 'ov_len' => mb_strlen($ov), 'detail_at' => $now);
                if ($img !== '') $upd['img'] = $img;
                $db->update('exhibits', $upd, array('seq' => $r['seq']));
                $det++;
            } catch (RuntimeException $e) {
                if ($e->getCode() === 429) { $limited = TRUE; break; }   // 계속 제한에 걸리면 여기서 멈춤 (남은 건 다음 실행에서)
                if (++$fail >= 5) throw $e;   // 연속해서 막히면 중단
            }
        }
        $left = (int) $db->query('SELECT COUNT(*) c FROM exhibits WHERE end_dt >= ? AND detail_at IS NULL', array(date('Ymd')))->row()->c;
        return array('message' => "전시 {$list}건 목록 저장, 상세 {$det}건 받음" . ($limited ? ' (요청 제한으로 잠시 멈춤)' : '') . ($left ? " (상세 미수집 {$left}건 - 잠시 뒤 다시 실행하면 이어서 받아요)" : ''), 'items' => $list);
    }
}
