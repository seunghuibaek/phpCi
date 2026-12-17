<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 한국관광공사 TourAPI(KorService2) 수집 -> places / regions 테이블 (collect_travel.py 이식)
 *
 *  - searchFestival2  행사/축제 (진행 중 + 앞으로 열릴 행사)
 *  - areaBasedList2   지역별 대표 관광지 (contentTypeId=12)
 *  - detailCommon2    상세 설명(overview, 홈페이지). 호출 수를 아끼려고 비어 있는 항목만 채움
 *  - ldongCode2       법정동 시도 코드
 *  - searchKeyword2   여행 정보 테마(단풍·해수욕장·먹거리 골목 …) 장소 수집: 키워드 × 관광타입(contentTypeId) 조합 -> places(kind='trip') + place_themes
 *  - lclsSystmCode2   분류체계 코드 이름 (화면 태그용, 받지 못해도 나머지는 동작)
 * 개발·시험용: 설정 tour_api_base 가 있으면 그 주소를 API 기본 주소로 씁니다.
 */
class Tour_api
{
    const BASE = 'https://apis.data.go.kr/B551011/KorService2/';

    private static $SHORT = array(
        '11' => '서울', '12' => '전남광주', '26' => '부산', '27' => '대구', '28' => '인천', '30' => '대전', '31' => '울산',
        '41' => '경기', '43' => '충북', '44' => '충남', '47' => '경북', '48' => '경남', '50' => '제주', '51' => '강원',
        '52' => '전북', '36110' => '세종',
    );

    private $CI;
    private $key;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('http_client', 'settings'));
    }

    private function key()
    {
        if ($this->key === NULL) $this->key = $this->CI->settings->api_key('DATA_GO_KR_KEY');
        return $this->key;
    }

    public function has_key() { return $this->key() !== ''; }

    private function base()
    {
        $b = trim((string) $this->CI->settings->get('tour_api_base', ''));
        return $b !== '' ? rtrim($b, '/') . '/' : self::BASE;
    }

    private function call($op, $params = array())
    {
        $q = array_merge(array('MobileOS' => 'WEB', 'MobileApp' => 'contents-hub', '_type' => 'json'), $params,
            array('serviceKey' => urldecode($this->key())));  // 포털 키가 URL 인코딩된 형태여도 안전하게
        try {
            list($code, $d) = $this->CI->http_client->get_json($this->base() . $op, $q);
        } catch (RuntimeException $e) {
            throw new RuntimeException("{$op}: " . $e->getMessage() . ' (인증키/활용신청 상태를 확인하세요)');
        }
        $resp = isset($d['response']) ? $d['response'] : $d;
        $rc = isset($resp['header']['resultCode']) ? $resp['header']['resultCode'] : NULL;
        if ($rc !== '0000') {
            $msg = isset($resp['header']['resultMsg']) ? $resp['header']['resultMsg'] : '알 수 없는 오류';
            throw new RuntimeException("{$op}: {$rc} {$msg}");
        }
        return isset($resp['body']) ? $resp['body'] : array();
    }

    private function items($body)
    {
        $it = isset($body['items']) ? $body['items'] : '';
        if (! is_array($it)) return array();   // 결과 없음이면 "" 로 옴
        $v = isset($it['item']) ? $it['item'] : array();
        if (! $v) return array();
        if (array_keys($v) !== range(0, count($v) - 1)) $v = array($v);   // 단건이면 객체 하나로 옴
        return $v;
    }

    private function upsert($kind, $it)
    {
        $db = $this->CI->db;
        $f = function ($v) { return is_numeric($v) ? (float) $v : NULL; };
        $sql = 'INSERT INTO places (contentid, kind, title, addr, region, sigungu, image, copyright, mapx, mapy, tel, start_dt, end_dt, modified, fetched_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE kind=VALUES(kind), title=VALUES(title), addr=VALUES(addr), region=VALUES(region), sigungu=VALUES(sigungu),
                  image=VALUES(image), copyright=VALUES(copyright), mapx=VALUES(mapx), mapy=VALUES(mapy), tel=VALUES(tel),
                  start_dt=VALUES(start_dt), end_dt=VALUES(end_dt), modified=VALUES(modified), fetched_at=VALUES(fetched_at)';
        $db->query($sql, array(
            (string) $it['contentid'], $kind, isset($it['title']) ? $it['title'] : '',
            trim((isset($it['addr1']) ? $it['addr1'] : '') . ' ' . (isset($it['addr2']) ? $it['addr2'] : '')),
            isset($it['lDongRegnCd']) ? $it['lDongRegnCd'] : '', isset($it['lDongSignguCd']) ? $it['lDongSignguCd'] : '',
            isset($it['firstimage']) ? $it['firstimage'] : '', isset($it['cpyrhtDivCd']) ? $it['cpyrhtDivCd'] : '',
            $f(isset($it['mapx']) ? $it['mapx'] : NULL), $f(isset($it['mapy']) ? $it['mapy'] : NULL),
            isset($it['tel']) ? $it['tel'] : '',
            ! empty($it['eventstartdate']) ? $it['eventstartdate'] : NULL, ! empty($it['eventenddate']) ? $it['eventenddate'] : NULL,
            isset($it['modifiedtime']) ? $it['modifiedtime'] : '', date('Y-m-d H:i:s'),
        ));
    }

    /** 테마 여행 정보 장소 저장. 이미 행사·대표 관광지로 있는 장소의 종류는 그대로 두고 타입·분류만 채움 */
    private function upsert_trip($it)
    {
        $f = function ($v) { return is_numeric($v) ? (float) $v : NULL; };
        $g = function ($k) use ($it) { return isset($it[$k]) ? (string) $it[$k] : ''; };
        $this->CI->db->query('INSERT INTO places (contentid, kind, ctype, lcls1, lcls2, lcls3, title, addr, region, sigungu, image, copyright, mapx, mapy, tel, modified, fetched_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE ctype=VALUES(ctype), lcls1=VALUES(lcls1), lcls2=VALUES(lcls2), lcls3=VALUES(lcls3), title=VALUES(title), addr=VALUES(addr),
                  region=VALUES(region), sigungu=VALUES(sigungu), image=VALUES(image), copyright=VALUES(copyright), mapx=VALUES(mapx), mapy=VALUES(mapy),
                  tel=VALUES(tel), modified=VALUES(modified), fetched_at=VALUES(fetched_at)', array(
            (string) $it['contentid'], 'trip', mb_substr($g('contenttypeid'), 0, 4), mb_substr($g('lclsSystm1'), 0, 12), mb_substr($g('lclsSystm2'), 0, 12), mb_substr($g('lclsSystm3'), 0, 12),
            $g('title'), trim($g('addr1') . ' ' . $g('addr2')), $g('lDongRegnCd'), $g('lDongSignguCd'), $g('firstimage'), $g('cpyrhtDivCd'),
            $f(isset($it['mapx']) ? $it['mapx'] : NULL), $f(isset($it['mapy']) ? $it['mapy'] : NULL), $g('tel'), $g('modifiedtime'), date('Y-m-d H:i:s'),
        ));
    }

    /** 분류체계 코드 이름 (대·중·소분류). 응답 형태가 달라도 아는 칸만 골라 담고, 실패해도 수집은 계속 */
    public function fetch_lcls(&$warnings = array())
    {
        $n = 0;
        try {
            $rows = $this->items($this->call('lclsSystmCode2', array('numOfRows' => 1000, 'lclsSystmListYn' => 'Y')));
        } catch (RuntimeException $e) {
            $warnings[] = '분류체계 코드: ' . $e->getMessage();
            return 0;
        }
        foreach ($rows as $r) {
            foreach (array(1, 2, 3) as $lv) {
                $c = isset($r["lclsSystm{$lv}Cd"]) ? (string) $r["lclsSystm{$lv}Cd"] : '';
                $nm = isset($r["lclsSystm{$lv}Nm"]) ? (string) $r["lclsSystm{$lv}Nm"] : '';
                if ($c === '' || $nm === '') continue;
                $this->CI->db->query('INSERT INTO tour_lcls (code, name, level) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name), level=VALUES(level)', array(mb_substr($c, 0, 12), mb_substr($nm, 0, 80), $lv));
                $n++;
            }
        }
        return $n;
    }

    /**
     * 테마별 여행 정보: config/travel_guide.php 의 키워드 × 관광타입마다 searchKeyword2 를 한 번씩 부르고,
     * 사진(공공누리 1·3유형)이 있고 조회가 많은 순으로 점수를 매겨 테마당 최대 60곳을 place_themes 에 다시 채움.
     * 호출이 모두 실패하면 그 테마의 예전 결과는 지우지 않음.
     */
    public function fetch_trips(&$warnings = array())
    {
        $this->CI->load->library('travel_guide');
        $total = 0;
        foreach ($this->CI->travel_guide->themes() as $key => $t) {
            $found = array(); $pos = 0; $okCall = FALSE;
            foreach ($t['keywords'] as $kw) {
                foreach ($t['ctypes'] ? $t['ctypes'] : array('') as $ct) {
                    $params = array('keyword' => $kw, 'numOfRows' => 40, 'pageNo' => 1, 'arrange' => 'O');
                    if ($ct !== '') $params['contentTypeId'] = $ct;
                    try {
                        $rows = $this->items($this->call('searchKeyword2', $params));
                    } catch (RuntimeException $e) {
                        $warnings[] = "여행정보 {$key}/{$kw}: " . $e->getMessage();
                        if (count($warnings) >= 8) break 3;   // 인증·한도 문제면 일찍 멈춤
                        continue;
                    }
                    $okCall = TRUE;
                    foreach ($rows as $it) {
                        $id = isset($it['contentid']) ? (string) $it['contentid'] : '';
                        if ($id === '' || empty($it['title'])) continue;
                        $type = isset($it['contenttypeid']) ? (string) $it['contenttypeid'] : '';
                        if ($ct === '' && in_array($type, array('15', '32'), TRUE)) continue;   // 타입 제한이 없을 땐 행사·숙박은 제외
                        $pos++;
                        $img = isset($it['firstimage']) && $it['firstimage'] !== '' && in_array(isset($it['cpyrhtDivCd']) ? $it['cpyrhtDivCd'] : '', array('Type1', 'Type3'), TRUE);
                        $score = max(1, 200 - $pos) + ($img ? 100 : 0);
                        if (! isset($found[$id]) || $found[$id]['score'] < $score) $found[$id] = array('it' => $it, 'score' => $score);
                    }
                    usleep(150000);
                }
            }
            if (! $okCall || ! $found) continue;
            uasort($found, function ($a, $b) { return $b['score'] <=> $a['score']; });
            $found = array_slice($found, 0, 60, TRUE);
            $db = $this->CI->db;
            $db->trans_start();
            $db->delete('place_themes', array('theme' => $key));
            foreach ($found as $id => $f) {
                $this->upsert_trip($f['it']);
                $db->query('INSERT INTO place_themes (theme, contentid, score) VALUES (?,?,?) ON DUPLICATE KEY UPDATE score=VALUES(score)', array($key, (string) $id, (int) $f['score']));
            }
            $db->trans_complete();
            $total += count($found);
        }
        return $total;
    }

    /** 지역 코드 */
    public function fetch_regions()
    {
        $n = 0;
        foreach ($this->items($this->call('ldongCode2', array('numOfRows' => 50))) as $r) {
            $short = isset(self::$SHORT[$r['code']]) ? self::$SHORT[$r['code']] : $r['name'];
            $this->CI->db->query('INSERT INTO regions (code, name, short_name) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name), short_name=VALUES(short_name)',
                array($r['code'], $r['name'], $short));
            $n++;
        }
        return $n;
    }

    /** 진행 중이거나 앞으로 열릴 행사 */
    public function fetch_festivals()
    {
        $today = date('Ymd');
        $start = date('Ymd', strtotime('-45 days'));   // 이미 시작했지만 진행 중인 행사 포함
        $n = 0; $page = 1;
        while (TRUE) {
            $body = $this->call('searchFestival2', array('eventStartDate' => $start, 'numOfRows' => 100, 'pageNo' => $page, 'arrange' => 'A'));
            $rows = $this->items($body);
            foreach ($rows as $it) {
                if ((isset($it['eventenddate']) ? $it['eventenddate'] : '') >= $today) { $this->upsert('festival', $it); $n++; }
            }
            if ($page * 100 >= (int) (isset($body['totalCount']) ? $body['totalCount'] : 0) || ! $rows) break;
            $page++;
            usleep(150000);
        }
        return $n;
    }

    /** 회차 기록용: $from 이후 시작한 행사 한 쪽(100건). 반환 array(행 목록, 전체 건수) */
    public function festivals_page($from, $page)
    {
        $body = $this->call('searchFestival2', array('eventStartDate' => $from, 'numOfRows' => 100, 'pageNo' => (int) $page, 'arrange' => 'A'));
        return array($this->items($body), (int) (isset($body['totalCount']) ? $body['totalCount'] : 0));
    }

    /** 시도별 대표 관광지 */
    public function fetch_spots($perRegion = 12, &$warnings = array())
    {
        $n = 0;
        $codes = array();
        foreach ($this->CI->db->get('regions')->result_array() as $r) if (strlen($r['code']) === 2) $codes[] = $r['code'];
        foreach ($codes as $code) {
            try {
                $rows = $this->items($this->call('areaBasedList2', array('contentTypeId' => 12, 'lDongRegnCd' => $code, 'arrange' => 'O', 'numOfRows' => $perRegion)));
            } catch (RuntimeException $e) {
                $warnings[] = "관광지 {$code}: " . $e->getMessage();
                continue;
            }
            foreach ($rows as $it) { $this->upsert('spot', $it); $n++; }
            usleep(150000);
        }
        return $n;
    }

    /** 설명이 비어 있는 항목을 (곧 열리는 행사 -> 관광지) 순으로 채움 */
    public function fetch_details($limit = 40, &$warnings = array())
    {
        $q = $this->CI->db->query("SELECT contentid FROM places WHERE (overview IS NULL OR overview = '') AND hidden = 0
            ORDER BY CASE kind WHEN 'festival' THEN 0 WHEN 'trip' THEN 1 ELSE 2 END, COALESCE(start_dt, '99999999') LIMIT " . (int) $limit);
        $done = 0;
        foreach ($q->result_array() as $r) {
            try {
                $rows = $this->items($this->call('detailCommon2', array('contentId' => $r['contentid'])));
            } catch (RuntimeException $e) {
                $warnings[] = "상세 {$r['contentid']}: " . $e->getMessage();
                // 인증/한도 문제로 계속 실패하면 즉시 중단
                if (count($warnings) >= 5) break;
                continue;
            }
            if ($rows) {
                $this->CI->db->query('UPDATE places SET overview = ?, homepage = ? WHERE contentid = ?',
                    array(trim(isset($rows[0]['overview']) ? $rows[0]['overview'] : ''), isset($rows[0]['homepage']) ? $rows[0]['homepage'] : '', $r['contentid']));
                $done++;
            }
            usleep(150000);
        }
        return $done;
    }

    /** 오래 전에 끝난 행사 정리 */
    public function purge_old($days = 60)
    {
        $this->CI->db->query("DELETE FROM places WHERE kind = 'festival' AND end_dt < ?", array(date('Ymd', strtotime("-{$days} days"))));
        return $this->CI->db->affected_rows();
    }

    /** 전체 수집: 지역 -> 행사 -> 관광지 -> 상세 */
    public function run($detailLimit = 40, $spotsPerRegion = 12)
    {
        if (! $this->has_key()) throw new RuntimeException('DATA_GO_KR_KEY(공공데이터포털 인증키)가 설정되지 않았습니다. 관리자 > 설정에서 입력하세요.');
        $warn = array();
        $nr = $this->fetch_regions();
        $nf = $this->fetch_festivals();
        $ns = $this->fetch_spots($spotsPerRegion, $warn);
        $nt = 0; $nl = 0;
        if ($this->CI->db->table_exists('place_themes') && $this->CI->db->field_exists('ctype', 'places')) {   // migrate_travel_guide.sql 적용 후에만
            $nl = $this->fetch_lcls($warn);
            $nt = $this->fetch_trips($warn);
        }
        $nd = $detailLimit > 0 ? $this->fetch_details($detailLimit, $warn) : 0;
        // 회차 기록: 지우기(purge_old) 전에 지금 축제를 남기고, 지난 축제를 조금씩 가져옴 (migrate_festival_history.sql 적용 후에만)
        $hist = '';
        $this->CI->load->library('festival_history');
        if ($this->CI->festival_history->ready()) {
            $nh = $this->CI->festival_history->sync_from_places();
            try { list(, $bmsg) = $this->CI->festival_history->backfill(5); }
            catch (Exception $e) { $bmsg = ''; $warn[] = '지난 축제 기록: ' . $e->getMessage(); }
            $hist = ", 회차 기록 {$nh}건" . ($bmsg !== '' ? " · {$bmsg}" : '');
        }
        // 공유 미리보기용 축제 사진을 우리 서버에 복사 (카카오톡 미리보기에 사진이 빠지는 문제 방지)
        $this->CI->load->library('og_image_cache');
        list($ni, $nif) = $this->CI->og_image_cache->prefetch(60);
        $this->CI->og_image_cache->purge(120);
        $hist .= ", 공유 사진 {$ni}장 저장" . ($nif ? "({$nif}장 실패)" : '');
        $pg = $this->purge_old();
        $msg = "지역 {$nr}, 행사 {$nf}건, 관광지 {$ns}건, 여행 정보 {$nt}건 갱신" . ($nl ? " (분류 {$nl}개)" : '') . ", 상세 설명 {$nd}건 채움" . $hist . ($pg ? ", 지난 행사 {$pg}건 정리" : '');
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => $nf + $ns + $nt, 'message' => $msg);
    }

    /** 상세 설명만 채우기 */
    public function run_details($limit = 40)
    {
        if (! $this->has_key()) throw new RuntimeException('DATA_GO_KR_KEY(공공데이터포털 인증키)가 설정되지 않았습니다.');
        $warn = array();
        $nd = $this->fetch_details($limit, $warn);
        $left = (int) $this->CI->db->query("SELECT COUNT(*) c FROM places WHERE (overview IS NULL OR overview='') AND hidden = 0")->row()->c;
        $msg = "상세 설명 {$nd}건 채움 (설명이 비어 있는 항목 {$left}건 남음)";
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => $nd, 'message' => $msg);
    }
}
