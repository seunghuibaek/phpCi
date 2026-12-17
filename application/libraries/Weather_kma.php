<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 축제 기간 날씨 (기상청 단기예보 + 중기예보, 공공데이터포털)
 *
 *   - 키: TourAPI 와 같은 DATA_GO_KR_KEY. 단, 공공데이터포털에서 아래 두 서비스에 "활용신청"을 따로 해야 합니다.
 *       기상청_단기예보 ((구)_동네예보) 조회서비스  (VilageFcstInfoService_2.0)
 *       기상청_중기예보 조회서비스                  (MidFcstInfoService)
 *   - run(): 앞으로 10일 안에 열리는 축제의 위치만 모아 예보를 받아 weather_cache 에 저장 (Updater 'weather' 작업, 매일 1회)
 *   - for_festival(): 페이지에서는 저장된 값만 읽음 (방문·검색봇이 API 를 호출하지 않음)
 *
 * 단기예보: 오늘~3일 뒤, 5km 격자(nx, ny) 단위. 중기예보: 4~10일 뒤, 광역 단위(기온은 대표 도시 기준).
 */
class Weather_kma
{
    const SHORT = 'https://apis.data.go.kr/1360000/VilageFcstInfoService_2.0/getVilageFcst';
    const NOW = 'https://apis.data.go.kr/1360000/VilageFcstInfoService_2.0/getUltraSrtNcst';   // 초단기실황 (단기예보 서비스에 포함)
    const AIR = 'https://apis.data.go.kr/B552584/ArpltnInforInqireSvc/getCtprvnRltmMesureDnsty'; // 에어코리아 시도별 실시간 (별도 활용신청)
    const MID_LAND = 'https://apis.data.go.kr/1360000/MidFcstInfoService/getMidLandFcst';
    const MID_TA = 'https://apis.data.go.kr/1360000/MidFcstInfoService/getMidTa';
    const AHEAD_DAYS = 10;
    const RUN_BUDGET = 20;   // 한 번 실행에 쓰는 시간(초). 호스팅 PHP 실행 시간 제한(보통 30초) 안에서 끝내고, 남은 곳은 다음 실행(3시간마다)에서 이어 받음

    /**
     * 시도(법정동 코드) → 중기 육상예보 구역, 중기 기온 대표 도시. 강원은 경도로 영서/영동을 나눔.
     * 충남·경북처럼 기온 관측 대표 도시가 다른 시도에 있는 곳은 화면에 "○○ 기준"으로 표시됩니다.
     */
    const MID = array(
        '11' => array('11B00000', '11B10101', '서울'), '28' => array('11B00000', '11B20201', '인천'), '41' => array('11B00000', '11B20601', '수원'),
        '43' => array('11C10000', '11C10301', '청주'), '30' => array('11C20000', '11C20401', '대전'), '36110' => array('11C20000', '11C20404', '세종'),
        '44' => array('11C20000', '11C20401', '대전'), '52' => array('11F10000', '11F10201', '전주'), '12' => array('11F20000', '11F20501', '광주'),
        '27' => array('11H10000', '11H10701', '대구'), '47' => array('11H10000', '11H10701', '대구'), '26' => array('11H20000', '11H20201', '부산'),
        '31' => array('11H20000', '11H20101', '울산'), '48' => array('11H20000', '11H20301', '창원'), '50' => array('11G00000', '11G00201', '제주'),
    );
    const GANGWON_WEST = array('11D10000', '11D10301', '춘천');
    const GANGWON_EAST = array('11D20000', '11D20501', '강릉');

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('http_client', 'settings'));
    }

    public function ready() { return $this->CI->db->table_exists('weather_cache'); }

    // ---------------------------------------------------------------- 위치 → 예보 구역

    /** 위경도 → 기상청 단기예보 격자 (기상청 제공 람베르트 정각원추도법 변환식) */
    public static function grid($lat, $lon)
    {
        $RE = 6371.00877; $GRID = 5.0; $SLAT1 = 30.0; $SLAT2 = 60.0; $OLON = 126.0; $OLAT = 38.0; $XO = 43; $YO = 136;
        $D = M_PI / 180.0;
        $re = $RE / $GRID; $s1 = $SLAT1 * $D; $s2 = $SLAT2 * $D; $olon = $OLON * $D; $olat = $OLAT * $D;
        $sn = log(cos($s1) / cos($s2)) / log(tan(M_PI * 0.25 + $s2 * 0.5) / tan(M_PI * 0.25 + $s1 * 0.5));
        $sf = pow(tan(M_PI * 0.25 + $s1 * 0.5), $sn) * cos($s1) / $sn;
        $ro = $re * $sf / pow(tan(M_PI * 0.25 + $olat * 0.5), $sn);
        $ra = $re * $sf / pow(tan(M_PI * 0.25 + $lat * $D * 0.5), $sn);
        $th = $lon * $D - $olon;
        if ($th > M_PI) $th -= 2 * M_PI;
        if ($th < -M_PI) $th += 2 * M_PI;
        $th *= $sn;
        return array((int) floor($ra * sin($th) + $XO + 0.5), (int) floor($ro - $ra * cos($th) + $YO + 0.5));
    }

    public static function mid_region($p)
    {
        if ((string) $p['region'] === '51') return (! empty($p['mapx']) && (float) $p['mapx'] >= 128.5) ? self::GANGWON_EAST : self::GANGWON_WEST;
        return isset(self::MID[(string) $p['region']]) ? self::MID[(string) $p['region']] : NULL;
    }

    private static function short_key($p)
    {
        if (empty($p['mapx']) || empty($p['mapy'])) return NULL;
        list($nx, $ny) = self::grid((float) $p['mapy'], (float) $p['mapx']);
        return array('short:' . $nx . '_' . $ny, $nx, $ny);
    }

    // ---------------------------------------------------------------- 수집

    private function key() { return urldecode($this->CI->settings->api_key('DATA_GO_KR_KEY')); }

    /** 주소 → 공공데이터포털 서비스 이름 (오류 안내용) */
    private static function svc($url)
    {
        if (strpos($url, 'MidFcst') !== FALSE) return '기상청_중기예보 조회서비스';
        if (strpos($url, 'Arpltn') !== FALSE) return '한국환경공단_에어코리아_대기오염정보';
        return '기상청_단기예보 조회서비스';
    }

    private function call($url, $params, $timeout = 25)
    {
        $params += array('serviceKey' => $this->key(), 'dataType' => 'JSON', 'pageNo' => 1);
        try {
            list($c, $d) = $this->CI->http_client->get_json($url, $params, $timeout);
        } catch (RuntimeException $e) {
            // 키 미등록·활용신청 전이면 포털이 JSON 대신 XML 오류를 돌려줌
            if (preg_match('/SERVICE_KEY|SERVICE ACCESS DENIED|NOT_REGISTERED/i', $e->getMessage())) throw new DomainException(self::svc($url) . ' 활용신청이 필요하거나 아직 승인 전입니다(공공데이터포털).');
            throw $e;
        }
        // 포털 공통 오류(키 미등록 등)는 {"OpenAPI_ServiceResponse": {"cmmMsgHeader": {...}}} 로 옴
        $cmm = isset($d['OpenAPI_ServiceResponse']['cmmMsgHeader']) ? $d['OpenAPI_ServiceResponse']['cmmMsgHeader'] : (isset($d['cmmMsgHeader']) ? $d['cmmMsgHeader'] : NULL);
        if ($cmm !== NULL) {
            $err = isset($cmm['errMsg']) ? (string) $cmm['errMsg'] : '';
            if (preg_match('/SERVICE_KEY|ACCESS DENIED|NOT_REGISTERED/i', $err)) throw new DomainException(self::svc($url) . ' 활용신청이 필요하거나 아직 승인 전입니다(공공데이터포털). 응답: ' . (isset($cmm['returnAuthMsg']) ? $cmm['returnAuthMsg'] : $err));
            throw new RuntimeException('공공데이터포털 오류: ' . $err);
        }
        $code = isset($d['response']['header']['resultCode']) ? $d['response']['header']['resultCode'] : '';
        if ($code === '03') return array();   // NO_DATA
        if ($code !== '00') throw new RuntimeException('기상청 오류 ' . $code . ' ' . (isset($d['response']['header']['resultMsg']) ? $d['response']['header']['resultMsg'] : ''));
        $items = isset($d['response']['body']['items']['item']) ? $d['response']['body']['items']['item'] : array();
        return isset($items['category']) || isset($items['regId']) ? array($items) : $items;   // 한 건이면 배열로 감싸지 않고 오는 경우 대비
    }

    const HOURS = array(6, 9, 12, 15, 18, 21);   // 시간대별 표에 보여 줄 시각 (낮 시간 3시간 간격)

    /**
     * 단기예보 → 날짜별 요약 (낮 06~21시 기준)
     * {Ymd: {tmin, tmax, pop, sky, reh(평균 습도), wsd(최대 풍속 m/s), hours: [{h, t, sky, pop, reh, wsd}], src}}
     */
    private function fetch_short($nx, $ny, $timeout = 25)
    {
        $now = time();
        // 05시 발표분(05:10 이후 제공). 그 전이면 전날 23시 발표분
        if ((int) date('Hi', $now) >= 510) { $bd = date('Ymd', $now); $bt = '0500'; } else { $bd = date('Ymd', $now - 86400); $bt = '2300'; }
        $items = $this->call(self::SHORT, array('numOfRows' => 1500, 'base_date' => $bd, 'base_time' => $bt, 'nx' => $nx, 'ny' => $ny), $timeout);
        $by = array(); $hr = array();
        foreach ($items as $it) {
            $d = $it['fcstDate']; $h = (int) substr($it['fcstTime'], 0, 2); $v = $it['fcstValue']; $cat = $it['category'];
            if (! isset($by[$d])) $by[$d] = array('tmp' => array(), 'tmn' => NULL, 'tmx' => NULL, 'pop' => 0, 'sky' => array(), 'pty' => array(), 'reh' => array(), 'wsd' => 0.0);
            $x =& $by[$d];
            $day = $h >= 6 && $h <= 21;
            switch ($cat) {
                case 'TMP': $x['tmp'][] = (float) $v; break;
                case 'TMN': $x['tmn'] = (float) $v; break;
                case 'TMX': $x['tmx'] = (float) $v; break;
                case 'POP': if ($day) $x['pop'] = max($x['pop'], (int) $v); break;
                case 'SKY': if ($day) $x['sky'][] = (int) $v; break;
                case 'PTY': if ($day && (int) $v > 0) $x['pty'][] = (int) $v; break;
                case 'REH': if ($day) $x['reh'][] = (int) $v; break;
                case 'WSD': if ($day) $x['wsd'] = max($x['wsd'], (float) $v); break;
            }
            unset($x);
            if (in_array($h, self::HOURS, TRUE) && in_array($cat, array('TMP', 'SKY', 'PTY', 'POP', 'REH', 'WSD'), TRUE)) $hr[$d][$h][$cat] = $v;
        }
        $out = array();
        foreach ($by as $d => $x) {
            if (! $x['tmp'] && $x['tmn'] === NULL) continue;
            $hours = array();
            foreach (self::HOURS as $h) {
                if (! isset($hr[$d][$h]['TMP'])) continue;
                $c = $hr[$d][$h];
                $hours[] = array('h' => $h, 't' => (int) round((float) $c['TMP']),
                    'sky' => self::short_sky(isset($c['SKY']) ? array((int) $c['SKY']) : array(), (isset($c['PTY']) && (int) $c['PTY'] > 0) ? array((int) $c['PTY']) : array()),
                    'pop' => isset($c['POP']) ? (int) $c['POP'] : 0, 'reh' => isset($c['REH']) ? (int) $c['REH'] : NULL, 'wsd' => isset($c['WSD']) ? (float) $c['WSD'] : NULL);
            }
            $out[$d] = array(
                'tmin' => (int) round($x['tmn'] !== NULL ? $x['tmn'] : min($x['tmp'])),
                'tmax' => (int) round($x['tmx'] !== NULL ? $x['tmx'] : max($x['tmp'])),
                'pop' => $x['pop'], 'sky' => self::short_sky($x['sky'], $x['pty']),
                'reh' => $x['reh'] ? (int) round(array_sum($x['reh']) / count($x['reh'])) : NULL, 'wsd' => $x['wsd'] ? round($x['wsd'], 1) : NULL,
                'hours' => $hours, 'src' => 'short',
            );
        }
        return array('base' => $bd . $bt, 'days' => $out);
    }

    private static function short_sky(array $sky, array $pty)
    {
        if ($pty) {
            $c = array_count_values($pty); arsort($c); $k = (int) key($c);
            $txt = array(1 => '비', 2 => '비 또는 눈', 3 => '눈', 4 => '소나기', 5 => '빗방울', 6 => '빗방울·눈날림', 7 => '눈날림');
            return isset($txt[$k]) ? $txt[$k] : '비';
        }
        if (! $sky) return '';
        $c = array_count_values($sky); arsort($c);
        $map = array(1 => '맑음', 3 => '구름많음', 4 => '흐림');
        $k = (int) key($c);
        return isset($map[$k]) ? $map[$k] : '';
    }

    /** 중기예보 → 날짜별 {Ymd: {tmin, tmax, pop, sky, am, pm}} */
    private function fetch_mid($land, $ta, $timeout = 25)
    {
        // 발표 시각(06시·18시) 후보를 최신부터: 발표 직후엔 아직 자료가 없거나(NO_DATA) 조회 범위가 지나 있을 수 있어
        // 자료가 나오는 첫 시각을 씀. 육상예보는 여러 기온 도시가 같은 광역 구역을 쓰므로 한 번 실행에서 한 번만 받음
        static $landMemo = array();
        $now = time(); $cands = array();
        for ($d = 0; $d <= 1; $d++) foreach (array('1800', '0600') as $hm) {
            $ymd = date('Ymd', $now - $d * 86400);
            if (strtotime($ymd . ' ' . substr($hm, 0, 2) . ':00') <= $now) $cands[] = $ymd . $hm;
        }
        $L = array(); $T = array(); $tm = '';
        foreach (array_slice($cands, 0, 3) as $c) {
            $l = isset($landMemo[$land . $c]) ? $landMemo[$land . $c] : ($landMemo[$land . $c] = $this->call(self::MID_LAND, array('numOfRows' => 10, 'regId' => $land, 'tmFc' => $c), $timeout));
            if (! $l) continue;   // NO_DATA → 한 발표 전 시각으로
            $t = $this->call(self::MID_TA, array('numOfRows' => 10, 'regId' => $ta, 'tmFc' => $c), $timeout);
            if (! $t) continue;
            $L = $l[0]; $T = $t[0]; $tm = $c; break;
        }
        if ($tm === '') throw new RuntimeException('중기예보 자료 없음(NO_DATA: ' . implode(', ', array_slice($cands, 0, 3)) . ' 발표분)');
        $base = gmmktime(0, 0, 0, (int) substr($tm, 4, 2), (int) substr($tm, 6, 2), (int) substr($tm, 0, 4));
        $out = array();
        for ($n = 3; $n <= 10; $n++) {
            $d = gmdate('Ymd', $base + $n * 86400);
            $am = isset($L["wf{$n}Am"]) ? $L["wf{$n}Am"] : (isset($L["wf{$n}"]) ? $L["wf{$n}"] : NULL);
            $pm = isset($L["wf{$n}Pm"]) ? $L["wf{$n}Pm"] : $am;
            $pop = max(isset($L["rnSt{$n}Am"]) ? (int) $L["rnSt{$n}Am"] : 0, isset($L["rnSt{$n}Pm"]) ? (int) $L["rnSt{$n}Pm"] : 0, isset($L["rnSt{$n}"]) ? (int) $L["rnSt{$n}"] : 0);
            if ($am === NULL || ! isset($T["taMin{$n}"])) continue;
            $out[$d] = array('tmin' => (int) $T["taMin{$n}"], 'tmax' => (int) $T["taMax{$n}"], 'pop' => $pop,
                'sky' => $am === $pm ? $am : '오전 ' . $am . ' · 오후 ' . $pm, 'src' => 'mid');
        }
        return array('base' => $tm, 'days' => $out);
    }

    /** Updater 'weather' 작업: 앞으로 AHEAD_DAYS 일 안에 열리는 축제 위치의 예보를 받아 저장 */
    public function run()
    {
        if (! $this->ready()) throw new RuntimeException('weather_cache 테이블이 없습니다. sql/migrate_weather.sql 을 실행하세요.');
        if ($this->CI->settings->api_key('DATA_GO_KR_KEY') === '') throw new RuntimeException('DATA_GO_KR_KEY 가 설정되지 않았습니다.');
        $this->CI->load->model('place_model');
        $until = date('Ymd', strtotime('+' . self::AHEAD_DAYS . ' days'));
        $shorts = array(); $mids = array();
        foreach ($this->CI->place_model->live_festivals() as $p) {
            if ($p['start_dt'] > $until) continue;
            if ($k = self::short_key($p)) $shorts[$k[0]] = $k;
            if ($m = self::mid_region($p)) $mids['mid:' . $m[0] . '_' . $m[1]] = $m;
        }
        $ok = 0; $fail = array(); $denied = array(); $db = $this->CI->db; $t0 = microtime(TRUE); $left = 0;
        $save = function ($key, $data) use ($db) {
            $db->replace('weather_cache', array('cache_key' => $key, 'payload' => json_encode($data, JSON_UNESCAPED_UNICODE), 'fetched_at' => date('Y-m-d H:i:s')));
        };
        // 오래된(또는 아직 없는) 예보부터: 시간 안에 다 못 받아도 다음 실행에서 나머지를 이어 받게
        $age = array();
        $keys = array_merge(array_keys($mids), array_keys($shorts));
        if ($keys) foreach ($db->select('cache_key, fetched_at')->where_in('cache_key', $keys)->get('weather_cache')->result_array() as $r) $age[$r['cache_key']] = $r['fetched_at'];
        $byAge = function ($list) use ($age) { uksort($list, function ($a, $b) use ($age) { return strcmp(isset($age[$a]) ? $age[$a] : '', isset($age[$b]) ? $age[$b] : ''); }); return $list; };
        $over = function () use ($t0) { return microtime(TRUE) - $t0 > self::RUN_BUDGET; };
        // 중기예보 먼저 (응답이 작고, 4~10일 뒤 날씨를 채워 줌)
        foreach ($byAge($mids) as $key => $m) {
            if ($over()) { $left++; continue; }
            try { $save($key, $this->fetch_mid($m[0], $m[1])); $ok++; }
            catch (DomainException $e) { $denied['mid'] = $e->getMessage(); break; }   // 중기예보 신청 문제: 단기예보(오늘~4일)만 보임
            catch (Exception $e) { $fail[] = $key . ': ' . $e->getMessage(); }
            usleep(100000);
        }
        foreach ($byAge($shorts) as $key => $k) {
            if ($over()) { $left++; continue; }
            try { $save($key, $this->fetch_short($k[1], $k[2])); $ok++; }
            catch (DomainException $e) { $denied['short'] = $e->getMessage(); break; }   // 단기예보 신청 문제면 나머지 격자도 같으므로 중단
            catch (Exception $e) { $fail[] = $key . ': ' . $e->getMessage(); }
            usleep(100000);
        }
        $db->query('DELETE FROM weather_cache WHERE fetched_at < ?', array(date('Y-m-d H:i:s', strtotime('-3 days'))));
        if (! $ok) throw new RuntimeException('날씨를 하나도 받지 못했습니다: ' . implode(' / ', array_merge(array_values($denied), array_slice($fail, 0, 2))));
        $msg = '축제 날씨 ' . count($shorts) . '개 격자·' . count($mids) . '개 광역 예보 중 ' . $ok . '건 갱신';
        if ($left) $msg .= ' / 시간 제한(' . self::RUN_BUDGET . '초)으로 ' . $left . '곳은 다음 실행에서 이어 받음';
        if (isset($denied['mid'])) $msg .= ' / ⚠ 중기예보(4~10일 뒤)를 받지 못해 오늘~4일 뒤만 보입니다: ' . $denied['mid'];
        if (isset($denied['short'])) $msg .= ' / ⚠ 단기예보를 받지 못했습니다: ' . $denied['short'];
        if ($fail) $msg .= ' / 실패 ' . count($fail) . '건: ' . implode('; ', array_slice($fail, 0, 2));
        return array('items' => $ok, 'message' => $msg);
    }

    // ---------------------------------------------------------------- 페이지용

    /**
     * 축제 기간 중 오늘~10일 뒤의 날씨 (저장된 값만). 없으면 NULL.
     * 반환: days [Ymd => {tmin,tmax,pop,sky,src}], mid_city (중기 기온 기준 도시), fetched_at
     */
    /**
     * 관광지(여행 정보) 날씨: 오늘~AHEAD_DAYS 일 뒤. 관광지는 수백 곳이라 수집 작업이 미리 받지 않고,
     * 페이지를 열 때 그 위치의 예보가 없거나 오래됐으면(단기 3시간, 중기 6시간) 그때 받아 저장($fetch, 봇이면 FALSE).
     * 실패하면 10분 동안 다시 시도하지 않음(fail: 키). 반환 형식은 for_festival 과 같음.
     */
    public function for_place($p, $today, $fetch = TRUE)
    {
        if (! $this->ready()) return NULL;
        $to = date('Ymd', strtotime('+' . self::AHEAD_DAYS . ' days'));
        $pp = array_merge($p, array('start_dt' => $today, 'end_dt' => $to));
        if ($fetch && $this->CI->settings->api_key('DATA_GO_KR_KEY') !== '') {
            $jobs = array();
            if ($sk = self::short_key($p)) $jobs[$sk[0]] = array('short', 3 * 3600, $sk);
            if ($m = self::mid_region($p)) $jobs['mid:' . $m[0] . '_' . $m[1]] = array('mid', 6 * 3600, $m);
            foreach ($jobs as $key => $j) {
                list(, $at) = $this->cache_get($key);
                if ($at > time() - $j[1]) continue;                       // 아직 새 예보
                list(, $failAt) = $this->cache_get('fail:' . $key);
                if ($failAt > time() - 600) continue;                     // 방금 실패함
                try {
                    $data = $j[0] === 'short' ? $this->fetch_short($j[2][1], $j[2][2], 5) : $this->fetch_mid($j[2][0], $j[2][1], 5);
                    $this->cache_put($key, $data);
                } catch (Exception $e) {
                    $this->cache_put('fail:' . $key, array('error' => mb_substr($e->getMessage(), 0, 200)));
                }
            }
        }
        return $this->for_festival($pp, $today);
    }

    public function for_festival($p, $today)
    {
        if (! $this->ready()) return NULL;
        $from = max($p['start_dt'], $today);
        $to = min($p['end_dt'], date('Ymd', strtotime('+' . self::AHEAD_DAYS . ' days')));
        if ($from > $to) return NULL;
        $keys = array(); $sk = self::short_key($p); $m = self::mid_region($p);
        if ($sk) $keys[] = $sk[0];
        if ($m) $keys[] = 'mid:' . $m[0] . '_' . $m[1];
        if (! $keys) return NULL;
        $rows = array();
        foreach ($this->CI->db->where_in('cache_key', $keys)->get('weather_cache')->result_array() as $r) $rows[$r['cache_key']] = $r;
        $days = array(); $fetched = NULL; $used_mid = FALSE;
        foreach ($keys as $k) {   // 단기예보가 먼저: 같은 날이면 단기예보 값을 씀
            if (! isset($rows[$k])) continue;
            $data = json_decode($rows[$k]['payload'], TRUE);
            foreach ((array) $data['days'] as $d => $v) {
                if ($d < $from || $d > $to || isset($days[$d])) continue;
                $days[$d] = $v;
                if ($v['src'] === 'mid') $used_mid = TRUE;
            }
            $fetched = max((string) $fetched, $rows[$k]['fetched_at']);
        }
        if (! $days) return NULL;
        ksort($days);
        foreach ($days as $d => &$v) $v['sun'] = self::sun($p, $d);
        unset($v);
        return array('days' => $days, 'mid_city' => $used_mid && $m ? $m[2] : NULL, 'fetched_at' => $fetched);
    }

    /**
     * 일출·일몰 (축제장 좌표 기준, 한국 시간). 미 해군천문대 Almanac 계산식(천정각 90.833°: 대기 굴절·해 반지름 반영), 1~2분 오차.
     * PHP 내장 date_sun_info 는 버전마다 결과가 몇 분씩 달라 직접 계산. 좌표가 없으면 NULL
     */
    public static function sun($p, $ymd)
    {
        if (empty($p['mapx']) || empty($p['mapy'])) return NULL;
        $lat = (float) $p['mapy']; $lon = (float) $p['mapx'];
        $N = (int) gmdate('z', gmmktime(0, 0, 0, (int) substr($ymd, 4, 2), (int) substr($ymd, 6, 2), (int) substr($ymd, 0, 4))) + 1;
        $r = M_PI / 180; $lngH = $lon / 15;
        $calc = function ($rise) use ($N, $lat, $r, $lngH) {
            $t = $N + ((($rise ? 6 : 18) - $lngH) / 24);
            $M = 0.9856 * $t - 3.289;
            $L = fmod($M + 1.916 * sin($M * $r) + 0.020 * sin(2 * $M * $r) + 282.634 + 720, 360);
            $RA = fmod(atan(0.91764 * tan($L * $r)) / $r + 720, 360);
            $RA = ($RA + (floor($L / 90) * 90 - floor($RA / 90) * 90)) / 15;   // L 과 같은 사분면으로
            $sinDec = 0.39782 * sin($L * $r); $cosDec = cos(asin($sinDec));
            $cosH = (cos(90.833 * $r) - $sinDec * sin($lat * $r)) / ($cosDec * cos($lat * $r));
            if ($cosH > 1 || $cosH < -1) return NULL;   // 극지방(해가 안 뜨거나 안 짐)
            $H = ($rise ? 360 - acos($cosH) / $r : acos($cosH) / $r) / 15;
            $T = $H + $RA - 0.06571 * $t - 6.622;
            $local = fmod($T - $lngH + 9 + 48, 24);   // UTC → 한국 시간(+9)
            $m = (int) round($local * 60) % 1440;
            return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        };
        $rise = $calc(TRUE); $set = $calc(FALSE);
        return ($rise && $set) ? array('rise' => $rise, 'set' => $set) : NULL;
    }

    // ---------------------------------------------------------------- 지금 날씨 · 미세먼지 (페이지를 열 때 1시간 단위로 받아 저장)

    private function cache_get($key)
    {
        $r = $this->CI->db->get_where('weather_cache', array('cache_key' => $key))->row_array();
        return $r ? array(json_decode($r['payload'], TRUE), strtotime($r['fetched_at'])) : array(NULL, 0);
    }

    private function cache_put($key, $data)
    {
        $this->CI->db->replace('weather_cache', array('cache_key' => $key, 'payload' => json_encode($data, JSON_UNESCAPED_UNICODE), 'fetched_at' => date('Y-m-d H:i:s')));
    }

    /**
     * 저장값 재사용 규칙: 정상 값은 50분, 실패 표시는 10분 동안 그대로 씀(실패 때는 3시간 안의 이전 값을 대신 씀).
     * 반환: array(쓸 값 또는 NULL, 새로 받아야 하면 TRUE, 실패 시 대신 쓸 이전 값)
     */
    private function cache_rule($key)
    {
        list($old, $at) = $this->cache_get($key);
        $age = time() - $at;
        $ok = $old && empty($old['fail']);
        $last = $ok ? $old : (! empty($old['last']) ? $old['last'] : NULL);
        if ($last && $age >= 10800) $last = NULL;
        if ($ok && $age < 3000) return array($old, FALSE, $last);
        if ($old && ! $ok && $age < 600) return array($last, FALSE, $last);
        return array(NULL, TRUE, $last);
    }

    /**
     * 진행 중인 축제의 지금 날씨 (기상청 초단기실황, 축제장 격자).
     * 반환: {t, reh, wsd, rn1, pty, time(관측 HH:00)} 또는 NULL
     */
    public function current($p, $today)
    {
        if (! $this->ready() || $p['start_dt'] > $today || $p['end_dt'] < $today) return NULL;
        $sk = self::short_key($p);
        if (! $sk) return NULL;
        $key = 'now:' . $sk[1] . '_' . $sk[2];
        list($use, $refresh, $last) = $this->cache_rule($key);
        if (! $refresh) return $use;
        $t = time() - (((int) date('i') < 45) ? 3600 : 0);   // 매시 정각 관측값은 40분쯤 뒤에 나옴
        try {
            $items = $this->call(self::NOW, array('numOfRows' => 20, 'base_date' => date('Ymd', $t), 'base_time' => date('H', $t) . '00', 'nx' => $sk[1], 'ny' => $sk[2]), 4);
            $v = array();
            foreach ($items as $it) $v[$it['category']] = $it['obsrValue'];
            if (! isset($v['T1H'])) throw new RuntimeException('no data');
            $now = array('t' => round((float) $v['T1H'], 1), 'reh' => isset($v['REH']) ? (int) $v['REH'] : NULL,
                'wsd' => isset($v['WSD']) ? round((float) $v['WSD'], 1) : NULL, 'rn1' => isset($v['RN1']) && is_numeric($v['RN1']) ? (float) $v['RN1'] : 0.0,
                'pty' => isset($v['PTY']) ? (int) $v['PTY'] : 0, 'time' => date('H', $t) . ':00');
            $this->cache_put($key, $now);
            return $now;
        } catch (Exception $e) {
            $this->cache_put($key, array('fail' => 1, 'last' => $last));
            return $last;
        }
    }

    /** 법정동 시도 코드 → 에어코리아 시도 이름 */
    private static function air_sido($p)
    {
        $map = array('11' => '서울', '26' => '부산', '27' => '대구', '28' => '인천', '30' => '대전', '31' => '울산', '36110' => '세종',
            '41' => '경기', '43' => '충북', '44' => '충남', '47' => '경북', '48' => '경남', '50' => '제주', '51' => '강원', '52' => '전북');
        $r = (string) $p['region'];
        if ($r === '12') return mb_strpos((string) $p['addr'], '광주') === 0 ? '광주' : '전남';   // 전남광주통합특별시: 주소로 구분
        return isset($map[$r]) ? $map[$r] : NULL;
    }

    /** 등급: 미세먼지(PM10)·초미세먼지(PM2.5) 환경부 기준, 통합대기환경지수(CAI) 기준 */
    public static function air_grade($kind, $v)
    {
        if ($v === NULL) return NULL;
        $cut = array('pm10' => array(30, 80, 150), 'pm25' => array(15, 35, 75), 'khai' => array(50, 100, 250));
        $c = $cut[$kind]; $names = array('좋음', '보통', '나쁨', '매우나쁨');
        for ($i = 0; $i < 3; $i++) if ($v <= $c[$i]) return $names[$i];
        return $names[3];
    }

    /**
     * 축제 지역의 미세먼지 (에어코리아 시도별 실시간). 주소에 측정소 이름(동·읍·면)이 있으면 그 측정소, 없으면 시도 측정소들의 중앙값.
     * 활용신청 전이거나 실패하면 NULL (화면에서 숨김).
     * 반환: {pm10, pm25, khai, where(측정소 또는 "대전 측정소 n곳 중앙값"), time}
     */
    public function air($p, $today)
    {
        if (! $this->ready() || $p['end_dt'] < $today) return NULL;
        $sido = self::air_sido($p);
        if ($sido === NULL) return NULL;
        $key = 'air:' . $sido;
        list($rows, $refresh, $last) = $this->cache_rule($key);
        if ($refresh) {
            try {
                list($c, $d) = $this->CI->http_client->get_json(self::AIR, array('serviceKey' => $this->key(), 'returnType' => 'json',
                    'numOfRows' => 200, 'pageNo' => 1, 'sidoName' => $sido, 'ver' => '1.0'), 4);
                if (isset($d['OpenAPI_ServiceResponse']) || ! isset($d['response']['header']['resultCode']) || $d['response']['header']['resultCode'] !== '00') throw new RuntimeException('air api');
                $num = function ($x) { return is_numeric($x) ? (float) $x : NULL; };
                $st = array(); $time = '';
                foreach ((array) (isset($d['response']['body']['items']) ? $d['response']['body']['items'] : array()) as $it) {
                    $st[] = array('name' => (string) $it['stationName'], 'pm10' => $num($it['pm10Value']), 'pm25' => $num($it['pm25Value']), 'khai' => $num($it['khaiValue']));
                    if ($time === '' && ! empty($it['dataTime'])) $time = (string) $it['dataTime'];
                }
                if (! $st) throw new RuntimeException('no stations');
                $rows = array('stations' => $st, 'time' => $time);
                $this->cache_put($key, $rows);
            } catch (Exception $e) {
                $rows = $last;
                $this->cache_put($key, array('fail' => 1, 'last' => $last));
            }
        }
        if (! $rows || empty($rows['stations'])) return NULL;
        // 주소의 동·읍·면 이름과 같은 측정소가 있으면 그 값
        foreach ($rows['stations'] as $s) {
            if ($s['name'] !== '' && $s['pm10'] !== NULL && preg_match('/(^|\s)' . preg_quote($s['name'], '/') . '(\s|$|\d)/u', (string) $p['addr'])) {
                return array('pm10' => (int) $s['pm10'], 'pm25' => $s['pm25'] !== NULL ? (int) $s['pm25'] : NULL, 'khai' => $s['khai'] !== NULL ? (int) $s['khai'] : NULL,
                    'where' => $s['name'] . ' 측정소', 'time' => $rows['time']);
            }
        }
        $med = function ($k) use ($rows) {
            $v = array(); foreach ($rows['stations'] as $s) if ($s[$k] !== NULL) $v[] = $s[$k];
            if (! $v) return NULL;
            sort($v); $n = count($v);
            return (int) round($n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2);
        };
        $pm10 = $med('pm10');
        if ($pm10 === NULL) return NULL;
        return array('pm10' => $pm10, 'pm25' => $med('pm25'), 'khai' => $med('khai'), 'where' => $sido . ' 측정소 ' . count($rows['stations']) . '곳 중앙값', 'time' => $rows['time']);
    }

    // ---------------------------------------------------------------- 날씨 아이콘

    /**
     * 날씨 문구 → 아이콘 종류. 하루에 비·눈이 섞이면 그쪽을 우선 ("오전 맑음 · 오후 구름많고 비" → rain)
     * sun | partly | cloud | rain | shower | snow | sleet
     */
    public static function icon_key($sky, $pop = 0)
    {
        $s = (string) $sky;
        $rain = preg_match('/비|빗방울/u', $s); $snow = preg_match('/눈/u', $s);
        if ($rain && $snow) return 'sleet';
        if (preg_match('/소나기/u', $s)) return 'shower';
        if ($rain) return 'rain';
        if ($snow) return 'snow';
        if (preg_match('/흐림|흐리고/u', $s)) return 'cloud';
        if (preg_match('/구름/u', $s)) return 'partly';
        if (preg_match('/맑/u', $s)) return 'sun';
        return $pop >= 60 ? 'rain' : 'partly';
    }

    /** 매거진 글(마크다운)용 이모지 */
    public static function icon_emoji($sky, $pop = 0)
    {
        $m = array('sun' => '☀️', 'partly' => '⛅', 'cloud' => '☁️', 'rain' => '🌧️', 'shower' => '🌦️', 'snow' => '🌨️', 'sleet' => '🌨️');
        return $m[self::icon_key($sky, $pop)];
    }

    /** 화면용 인라인 SVG (색은 site.css 의 .wi-* 클래스, 다크 모드 대응). 옆에 날씨 글자가 있으므로 aria-hidden */
    public static function icon_svg($sky, $pop = 0, $size = 40)
    {
        $k = self::icon_key($sky, $pop);
        $cloud = function ($dx = 0, $dy = 0, $sc = 1) {
            return '<g class="wi-cloud" transform="translate(' . $dx . ' ' . $dy . ') scale(' . $sc . ')"><circle cx="18" cy="26" r="8"/><circle cx="27" cy="21" r="10"/><circle cx="35" cy="27" r="7"/><rect x="12" y="26" width="29" height="9" rx="4.5"/></g>';
        };
        $sun = function ($cx, $cy, $r) {
            $o = '<g class="wi-sun"><circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '"/>';
            for ($i = 0; $i < 8; $i++) {
                $a = M_PI / 4 * $i; $r1 = $r + 3; $r2 = $r + 6.5;
                $o .= '<line x1="' . round($cx + cos($a) * $r1, 1) . '" y1="' . round($cy + sin($a) * $r1, 1) . '" x2="' . round($cx + cos($a) * $r2, 1) . '" y2="' . round($cy + sin($a) * $r2, 1) . '"/>';
            }
            return $o . '</g>';
        };
        $drops = function ($xs) { $o = '<g class="wi-rain">'; foreach ($xs as $x) $o .= '<line x1="' . $x . '" y1="35" x2="' . ($x - 3) . '" y2="43"/>'; return $o . '</g>'; };
        $flakes = function ($xs) { $o = '<g class="wi-snow">'; foreach ($xs as $x) $o .= '<circle cx="' . $x . '" cy="40" r="2.6"/>'; return $o . '</g>'; };
        switch ($k) {
            case 'sun': $b = $sun(24, 24, 9); break;
            case 'partly': $b = $sun(17, 17, 7) . $cloud(4, 5, 0.9); break;
            case 'cloud': $b = '<g class="wi-cloud2">' . $cloud(-3, 2, 1.05) . '</g>'; break;
            case 'rain': $b = $cloud(-2, -5, 1) . $drops(array(17, 25, 33)); break;
            case 'shower': $b = $sun(15, 13, 6) . $cloud(2, -4, 0.92) . $drops(array(20, 29)); break;
            case 'snow': $b = $cloud(-2, -5, 1) . $flakes(array(16, 25, 34)); break;
            default: $b = $cloud(-2, -5, 1) . $drops(array(18, 32)) . $flakes(array(25)); break;   // sleet
        }
        return '<svg class="wi wi-' . $k . '" viewBox="0 0 48 48" width="' . (int) $size . '" height="' . (int) $size . '" aria-hidden="true" focusable="false">' . $b . '</svg>';
    }

    // ---------------------------------------------------------------- 옷차림 · 체감 안내

    /** 기온별 옷차림 (흔히 쓰는 기온별 옷차림 표 기준) */
    public static function outfit($t)
    {
        if ($t >= 28) return '민소매·반팔·반바지';
        if ($t >= 23) return '반팔·얇은 셔츠';
        if ($t >= 20) return '얇은 가디건·긴팔';
        if ($t >= 17) return '얇은 니트·맨투맨';
        if ($t >= 12) return '자켓·가디건·니트';
        if ($t >= 9) return '트렌치코트·야상';
        if ($t >= 5) return '코트·가죽자켓·내복';
        return '패딩·두꺼운 코트·목도리·장갑';
    }

    /** 기상청 겨울철 체감온도 (기온 10℃ 이하, 풍속 1.3m/s 이상에서만) */
    public static function wind_chill($t, $wsd)
    {
        if ($t === NULL || $wsd === NULL || $t > 10 || $wsd < 1.3) return NULL;
        $v = pow($wsd * 3.6, 0.16);
        return (int) round(13.12 + 0.6215 * $t - 11.37 * $v + 0.3965 * $v * $t);
    }

    /** 첫 예보일(오늘이면 오늘) 기준 옷차림·일교차·체감·바람 안내 문장들 */
    public static function tips(array $w, $now = NULL)
    {
        $d = array_key_first($w['days']); $v = $w['days'][$d];
        $label = (int) substr($d, 4, 2) . '월 ' . (int) substr($d, 6, 2) . '일';
        $out = array();
        $out[] = $label . ' 낮(최고 ' . $v['tmax'] . '°)엔 ' . self::outfit($v['tmax']) . ', 아침·저녁(최저 ' . $v['tmin'] . '°)엔 ' . self::outfit($v['tmin']) . '이 알맞아요.';
        if ($v['tmax'] - $v['tmin'] >= 10) $out[] = '일교차가 ' . ($v['tmax'] - $v['tmin']) . '도로 커요. 벗고 입기 쉬운 겹옷을 챙기세요.';
        $base = $now ? (int) round($now['t']) : $v['tmin'];
        $wc = $now ? self::wind_chill($now['t'], $now['wsd']) : self::wind_chill($v['tmin'], isset($v['wsd']) ? $v['wsd'] : NULL);
        if ($wc !== NULL && $wc <= $base - 2) $out[] = ($now ? '지금은' : '아침엔') . ' 바람 때문에 체감온도가 ' . $wc . '°예요. 저녁 행사라면 목도리·핫팩이 도움이 돼요.';
        if (! empty($v['wsd']) && $v['wsd'] >= 9) $out[] = '바람이 최대 ' . $v['wsd'] . 'm/s로 강해요. 모자·우산이 날리지 않게 주의하세요.';
        return $out;
    }


    /** 사실만 담은 한두 문장: 비·눈 소식, 기온 범위 */
    public static function summary(array $w, $scope = '축제 기간 중')
    {
        $wet = array(); $lo = PHP_INT_MAX; $hi = PHP_INT_MIN;
        foreach ($w['days'] as $d => $v) {
            $lo = min($lo, $v['tmin']); $hi = max($hi, $v['tmax']);
            if ($v['pop'] >= 60 || preg_match('/비|눈|소나기|빗방울/u', $v['sky'])) $wet[] = (int) substr($d, 4, 2) . '월 ' . (int) substr($d, 6, 2) . '일(강수확률 ' . $v['pop'] . '%)';
        }
        $s = $scope . ' 예보가 나온 ' . count($w['days']) . '일의 기온은 최저 ' . $lo . '도에서 최고 ' . $hi . '도입니다.';
        $s .= $wet ? ' ' . implode(', ', $wet) . '에 비나 눈 소식이 있으니 우산이나 우비를 챙기세요.' : ' 예보 기간에는 비나 눈 소식이 없습니다.';
        if ($lo <= 3) $s .= ' 아침·저녁 기온이 낮으니 두꺼운 겉옷을 준비하세요.';
        return $s;
    }
}
