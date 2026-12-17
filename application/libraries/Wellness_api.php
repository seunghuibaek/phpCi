<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 한국관광공사 웰니스관광정보(WellnessTursmService) 수집 -> places(kind='trip') + place_themes (분야 키 w-…)
 *
 *  - areaBasedList  웰니스 테마 코드(wellnessThemaCd)별 장소 목록 (분야마다 최대 PER_THEME 곳)
 *  - detailCommon   설명(overview)·홈페이지가 비어 있는 웰니스 장소만 조금씩 채움
 * 키: 관리자 > 설정의 DATA_GO_KR_KEY (공공데이터포털에서 "한국관광공사_웰니스관광정보" 활용신청 필요).
 * 분야 정의: config/wellness.php. 장소 카드·장소 페이지는 여행 정보(Travel_guide)와 같이 씁니다.
 * 응답 칸 이름은 국문 관광정보(KorService2)와 같은 것(contentid, title, addr1, mapx, mapy, firstimage, lDongRegnCd …)으로 보고,
 * 없는 칸은 빈 값으로 둡니다.
 */
class Wellness_api
{
    const BASE = 'https://apis.data.go.kr/B551011/WellnessTursmService/';
    const PER_THEME = 80;

    private $CI;
    private $themes;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('http_client', 'settings'));
        $this->CI->config->load('wellness', TRUE);
        $this->themes = (array) $this->CI->config->item('wellness_themes', 'wellness');
    }

    public function themes() { return $this->themes; }

    public function has_key() { return $this->CI->settings->api_key('DATA_GO_KR_KEY') !== ''; }

    /** place_themes·places.ctype 이 있어야 저장할 수 있음 (sql/migrate_travel_guide.sql) */
    public function ready() { return $this->CI->db->table_exists('place_themes') && $this->CI->db->field_exists('ctype', 'places'); }

    private function call($op, $params)
    {
        $q = array_merge(array('MobileOS' => 'ETC', 'MobileApp' => 'contents-hub', 'langDivCd' => 'KOR', '_type' => 'json'), $params,
            array('serviceKey' => urldecode($this->CI->settings->api_key('DATA_GO_KR_KEY'))));
        try {
            list($code, $d) = $this->CI->http_client->get_json(self::BASE . $op, $q);
        } catch (RuntimeException $e) {
            throw new RuntimeException("{$op}: " . $e->getMessage() . ' (웰니스관광정보 활용신청 상태를 확인하세요)');
        }
        if (isset($d['OpenAPI_ServiceResponse']['cmmMsgHeader'])) {   // 포털 단계 오류 (키 미등록·활용신청 전 등)
            $h = $d['OpenAPI_ServiceResponse']['cmmMsgHeader'];
            throw new RuntimeException("{$op}: " . (isset($h['returnAuthMsg']) ? $h['returnAuthMsg'] : '') . ' ' . (isset($h['errMsg']) ? $h['errMsg'] : '') . ' (공공데이터포털에서 "한국관광공사_웰니스관광정보" 활용신청이 필요합니다)');
        }
        $resp = isset($d['response']) ? $d['response'] : $d;
        $rc = isset($resp['header']['resultCode']) ? (string) $resp['header']['resultCode'] : '';
        if ($rc !== '0000' && $rc !== '00') {
            $msg = isset($resp['header']['resultMsg']) ? $resp['header']['resultMsg'] : '알 수 없는 오류';
            throw new RuntimeException("{$op}: {$rc} {$msg}" . ($code >= 400 ? " (HTTP {$code})" : ''));
        }
        return isset($resp['body']) ? $resp['body'] : array();
    }

    private static function items($body)
    {
        $it = isset($body['items']) ? $body['items'] : '';
        if (! is_array($it)) return array();
        $v = isset($it['item']) ? $it['item'] : array();
        if (! $v) return array();
        if (array_keys($v) !== range(0, count($v) - 1)) $v = array($v);
        return $v;
    }

    /** 장소 저장. 이미 축제·대표 관광지로 있는 장소의 종류(kind)는 그대로 둠 */
    /** 응답 항목의 칸 이름을 소문자로 맞춤 (contentId / contentid, mapX / mapx 처럼 달라도 같게 읽음) */
    private static function norm($it)
    {
        $o = array();
        foreach ((array) $it as $k => $v) $o[strtolower((string) $k)] = $v;
        // 다른 이름으로 오는 칸
        foreach (array('addr1' => array('addr', 'address', 'baseaddr'), 'addr2' => array('detailaddr'), 'firstimage' => array('orgimage', 'firstimage1', 'imageurl', 'thumbnail'), 'contenttypeid' => array('ctypeid'),
            'ldongregncd' => array('areacode'), 'ldongsigngucd' => array('sigungucode'), 'modifiedtime' => array('mdfcndt', 'modifydt')) as $want => $alts) {
            if (isset($o[$want]) && $o[$want] !== '') continue;
            foreach ($alts as $a) if (isset($o[$a]) && $o[$a] !== '' && ! is_array($o[$a])) { $o[$want] = $o[$a]; break; }
        }
        return $o;
    }

    private function upsert($it)
    {
        $g = function ($k) use ($it) { $k = strtolower($k); return isset($it[$k]) && ! is_array($it[$k]) ? trim((string) $it[$k]) : ''; };
        $f = function ($v) { return is_numeric($v) ? (float) $v : NULL; };
        $this->CI->db->query('INSERT INTO places (contentid, kind, ctype, title, addr, region, sigungu, image, copyright, mapx, mapy, tel, modified, fetched_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE ctype=IF(VALUES(ctype) <> \'\', VALUES(ctype), ctype), title=VALUES(title), addr=VALUES(addr), region=VALUES(region), sigungu=VALUES(sigungu),
                  image=IF(VALUES(image) <> \'\', VALUES(image), image), copyright=IF(VALUES(image) <> \'\', VALUES(copyright), copyright),
                  mapx=COALESCE(VALUES(mapx), mapx), mapy=COALESCE(VALUES(mapy), mapy), tel=IF(VALUES(tel) <> \'\', VALUES(tel), tel), modified=VALUES(modified), fetched_at=VALUES(fetched_at)', array(
            $g('contentid'), 'trip', mb_substr($g('contenttypeid'), 0, 4), $g('title'), trim($g('addr1') . ' ' . $g('addr2')),
            $g('lDongRegnCd'), $g('lDongSignguCd'), $g('firstimage'), $g('cpyrhtDivCd'), $f($g('mapx')), $f($g('mapy')),
            mb_substr($g('tel'), 0, 100), $g('modifiedtime'), date('Y-m-d H:i:s'),
        ));
    }

    /** 분야별 목록 받기. @return array(받은 장소 수, 경고들) */
    public function fetch_lists(&$warnings = array())
    {
        $total = 0; $fails = 0; $this->diag = array();
        foreach ($this->themes as $key => $t) {
            $found = array(); $pos = 0; $ok = FALSE;
            foreach (array(1, 2) as $page) {
                try {
                    $body = $this->call('areaBasedList', array('wellnessThemaCd' => $t['code'], 'numOfRows' => 50, 'pageNo' => $page, 'arrange' => 'C'));
                    $rows = array_map(array(__CLASS__, 'norm'), self::items($body));
                    if ($page === 1 && count($this->diag) < 2) $this->diag[] = $t['name'] . ' ' . self::shape($body);
                } catch (RuntimeException $e) {
                    $warnings[] = $t['name'] . ': ' . $e->getMessage();
                    if (++$fails >= 3) return $total;   // 키·활용신청 문제면 일찍 멈춤
                    break;
                }
                $ok = TRUE;
                foreach ($rows as $it) {
                    $id = isset($it['contentid']) ? (string) $it['contentid'] : '';
                    if (! preg_match('/^[0-9A-Za-z_-]{1,20}$/', $id) || empty($it['title'])) continue;
                    $pos++;
                    $img = ! empty($it['firstimage']) && in_array(isset($it['cpyrhtdivcd']) ? $it['cpyrhtdivcd'] : '', array('Type1', 'Type3'), TRUE);
                    $found[$id] = array('it' => $it, 'score' => max(1, 300 - $pos) + ($img ? 300 : 0));
                }
                if (count($rows) < 50) break;
                usleep(150000);
            }
            if (! $ok || ! $found) continue;
            uasort($found, function ($a, $b) { return $b['score'] <=> $a['score']; });
            $found = array_slice($found, 0, self::PER_THEME, TRUE);
            $db = $this->CI->db;
            $db->trans_start();
            $db->delete('place_themes', array('theme' => $key));
            foreach ($found as $id => $f) {
                $this->upsert($f['it']);
                $db->query('INSERT INTO place_themes (theme, contentid, score) VALUES (?,?,?) ON DUPLICATE KEY UPDATE score=VALUES(score)', array($key, (string) $id, (int) $f['score']));
            }
            $db->trans_complete();
            $total += count($found);
            usleep(150000);
        }
        return $total;
    }

    /** 설명이 비어 있는 웰니스 장소의 overview·homepage 채우기 */
    public function fetch_details($limit = 30, &$warnings = array())
    {
        $rows = $this->CI->db->query("SELECT p.contentid FROM place_themes t JOIN places p ON p.contentid = t.contentid
            WHERE t.theme LIKE 'w-%' AND (p.overview IS NULL OR p.overview = '') AND p.hidden = 0
            GROUP BY p.contentid ORDER BY MAX(t.score) DESC LIMIT " . (int) $limit)->result_array();
        $done = 0; $fails = 0;
        foreach ($rows as $r) {
            try {
                $d = array_map(array(__CLASS__, 'norm'), self::items($this->call('detailCommon', array('contentId' => $r['contentid']))));
            } catch (RuntimeException $e) {
                $warnings[] = '상세 ' . $r['contentid'] . ': ' . $e->getMessage();
                if (++$fails >= 3) break;
                continue;
            }
            $ov = $d && isset($d[0]['overview']) && ! is_array($d[0]['overview']) ? trim((string) $d[0]['overview']) : '';
            $hp = $d && isset($d[0]['homepage']) && ! is_array($d[0]['homepage']) ? (string) $d[0]['homepage'] : '';
            if ($ov !== '') {
                $this->CI->db->query('UPDATE places SET overview = ?, homepage = IF(? <> \'\', ?, homepage) WHERE contentid = ?', array($ov, $hp, $hp, $r['contentid']));
                $done++;
            }
            usleep(150000);
        }
        return $done;
    }

    private $diag = array();

    /** 응답 모양 요약 (0곳일 때 원인을 찾으려고 로그에 남김): 전체 건수, body 칸, 첫 항목의 칸 이름 */
    private static function shape($body)
    {
        $tc = isset($body['totalCount']) ? (string) $body['totalCount'] : '?';
        $items = self::items($body);
        $keys = $items ? implode(',', array_slice(array_keys((array) $items[0]), 0, 14)) : '';
        $raw = isset($body['items']) ? (is_array($body['items']) ? 'items{' . implode(',', array_keys($body['items'])) . '}' : 'items=' . mb_substr(json_encode($body['items'], JSON_UNESCAPED_UNICODE), 0, 40)) : 'body{' . implode(',', array_keys((array) $body)) . '}';
        return "totalCount={$tc}, {$raw}" . ($keys !== '' ? ", 첫 항목 칸: {$keys}" : '');
    }

    /** Updater 'wellness' 작업 */
    public function run($detailLimit = 30)
    {
        if (! $this->has_key()) throw new RuntimeException('DATA_GO_KR_KEY(공공데이터포털 인증키)가 설정되지 않았습니다.');
        if (! $this->ready()) throw new RuntimeException('sql/migrate_travel_guide.sql 을 먼저 실행하세요 (place_themes 테이블 필요).');
        $warn = array();
        $n = $this->fetch_lists($warn);
        $nd = ($n > 0 || $warn === array()) ? $this->fetch_details($detailLimit, $warn) : 0;
        if ($n === 0) throw new RuntimeException('웰니스 장소를 하나도 읽지 못했어요. 응답: ' . implode(' / ', $this->diag) . ($warn ? ' / ' . implode('; ', array_slice($warn, 0, 2)) : ''));
        $msg = "웰니스 장소 {$n}곳 갱신 (" . count($this->themes) . "개 분야), 설명 {$nd}건 채움";
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => $n, 'message' => $msg);
    }
}
