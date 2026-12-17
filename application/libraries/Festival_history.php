<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 축제 회차 기록 (festival_editions)
 *
 * places 는 같은 contentid 를 새 일정으로 덮어쓰고, 끝난 축제는 60일 뒤 지웁니다(Tour_api::purge_old).
 * 그래서 축제 갱신 때마다 회차를 여기에 따로 남겨 "작년엔 언제·어디서 열렸는지"를 비교할 수 있게 합니다.
 *
 *   sync_from_places()  : 지금 places 의 축제를 회차로 기록 (Tour_api::run 에서 매번)
 *   backfill($pages)    : TourAPI 에 남아 있는 지난 2년의 끝난 축제를 조금씩 가져와 기록 (진행 상황은 settings)
 *   previous($p)        : 이 축제의 지난 회차들 (같은 contentid, 또는 연도·회차를 뗀 이름 + 같은 시군구)
 *   compare($p, $prev)  : 지난 회차와 비교한 사실 문장
 *
 * 같은 회차 판정: 같은 contentid 이고 시작일 차이가 SAME_EDITION_DAYS 미만이면 일정 수정으로 보고 그 회차를 고침.
 */
class Festival_history
{
    const SAME_EDITION_DAYS = 180;
    const BACKFILL_YEARS = 2;

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('settings');
    }

    public function ready() { return $this->CI->db->table_exists('festival_editions'); }

    /** "2026 제12회 진해군항제(2nd)" → "진해군항제" 처럼 연도·회차·기호를 뗀 이름 */
    public static function norm_title($t)
    {
        $t = mb_strtolower((string) $t, 'UTF-8');
        $t = preg_replace('/(?<!\d)(19|20)\d{2}(?!\d)\s*년?/u', '', $t);
        $t = preg_replace('/제?\s*\d+\s*(회|번째|차)/u', '', $t);
        $t = preg_replace('/(?<!\d)\d+(st|nd|rd|th)(?![a-z])/u', '', $t);
        $t = preg_replace('/[^\p{L}\p{N}]+/u', '', $t);   // 공백·괄호·기호 제거
        return $t;
    }

    public static function series_key($region, $sigungu, $title) { return mb_substr($region . ':' . $sigungu . ':' . self::norm_title($title), 0, 191); }

    private static function days($a, $b) { return (int) round((ymd_to_ts($b) - ymd_to_ts($a)) / 86400); }

    // ---------------------------------------------------------------- 기록

    /** $r: contentid, title, addr, region, sigungu, mapx, mapy, start_dt, end_dt */
    public function record(array $r, $source = 'live')
    {
        if (empty($r['contentid']) || empty($r['start_dt']) || empty($r['end_dt'])) return FALSE;
        $db = $this->CI->db;
        $now = date('Y-m-d H:i:s');
        $row = array(
            'contentid' => (string) $r['contentid'], 'series_key' => self::series_key($r['region'], $r['sigungu'], $r['title']),
            'title' => mb_substr((string) $r['title'], 0, 255), 'addr' => mb_substr((string) $r['addr'], 0, 500),
            'region' => (string) $r['region'], 'sigungu' => (string) $r['sigungu'],
            'mapx' => is_numeric($r['mapx']) ? (float) $r['mapx'] : NULL, 'mapy' => is_numeric($r['mapy']) ? (float) $r['mapy'] : NULL,
            'start_dt' => (string) $r['start_dt'], 'end_dt' => (string) $r['end_dt'], 'last_seen' => $now,
        );
        // 같은 contentid 에서 시작일이 가까운 회차가 있으면 일정이 수정된 것으로 보고 그 회차를 갱신
        foreach ($db->select('id, start_dt')->get_where('festival_editions', array('contentid' => $row['contentid']))->result_array() as $e) {
            if (abs(self::days($e['start_dt'], $row['start_dt'])) < self::SAME_EDITION_DAYS) {
                if ($e['start_dt'] !== $row['start_dt'] && $db->where('contentid', $row['contentid'])->where('start_dt', $row['start_dt'])->count_all_results('festival_editions')) return FALSE;
                $db->where('id', $e['id'])->update('festival_editions', $row);
                return TRUE;
            }
        }
        $db->insert('festival_editions', $row + array('source' => $source, 'first_seen' => $now));
        return TRUE;
    }

    public function sync_from_places()
    {
        $n = 0;
        $rows = $this->CI->db->select('contentid, title, addr, region, sigungu, mapx, mapy, start_dt, end_dt')
            ->where('kind', 'festival')->where('start_dt IS NOT NULL', NULL, FALSE)->get('places')->result_array();
        foreach ($rows as $r) if ($this->record($r, 'live')) $n++;
        return $n;
    }

    /**
     * TourAPI 에 남아 있는 지난 축제(최근 BACKFILL_YEARS 년, 이미 끝난 것)를 $pages 쪽씩 가져와 회차로 기록.
     * 다 가져오면 settings 의 fest_hist_done 에 날짜를 남기고 30일 뒤 처음부터 다시 훑음(새로 끝난 축제 반영).
     * 반환: array(기록 수, 상태 문구)
     */
    public function backfill($pages = 5)
    {
        $s = $this->CI->settings;
        $done = $s->get('fest_hist_done', '');
        if ($done !== '' && strtotime($done) > strtotime('-30 days')) return array(0, '');
        $this->CI->load->library('tour_api');
        $page = max(1, (int) $s->get('fest_hist_page', '1'));
        $from = date('Ymd', strtotime('-' . self::BACKFILL_YEARS . ' years'));
        $today = date('Ymd');
        $n = 0; $total = 0;
        for ($i = 0; $i < $pages; $i++, $page++) {
            list($rows, $total) = $this->CI->tour_api->festivals_page($from, $page);
            foreach ($rows as $it) {
                $end = isset($it['eventenddate']) ? (string) $it['eventenddate'] : '';
                if ($end === '' || $end >= $today) continue;   // 진행·예정 축제는 sync_from_places 가 담당
                $ok = $this->record(array(
                    'contentid' => $it['contentid'], 'title' => isset($it['title']) ? $it['title'] : '',
                    'addr' => trim((isset($it['addr1']) ? $it['addr1'] : '') . ' ' . (isset($it['addr2']) ? $it['addr2'] : '')),
                    'region' => isset($it['lDongRegnCd']) ? $it['lDongRegnCd'] : '', 'sigungu' => isset($it['lDongSignguCd']) ? $it['lDongSignguCd'] : '',
                    'mapx' => isset($it['mapx']) ? $it['mapx'] : NULL, 'mapy' => isset($it['mapy']) ? $it['mapy'] : NULL,
                    'start_dt' => isset($it['eventstartdate']) ? $it['eventstartdate'] : '', 'end_dt' => $end,
                ), 'archive');
                if ($ok) $n++;
            }
            if (! $rows || $page * 100 >= $total) {
                $s->set('fest_hist_page', '1');
                $s->set('fest_hist_done', date('Y-m-d H:i:s'));
                return array($n, "지난 축제 기록 {$n}건 (전체 훑기 완료)");
            }
            usleep(150000);
        }
        $s->set('fest_hist_page', (string) $page);
        return array($n, "지난 축제 기록 {$n}건 (" . ($page - 1) . '/' . max(1, (int) ceil($total / 100)) . '쪽)');
    }

    // ---------------------------------------------------------------- 페이지용

    /** 이 축제보다 앞선 회차들 (해마다 하나씩, 최근 순, 최대 $n개) */
    public function previous(array $p, $n = 3)
    {
        if (! $this->ready() || empty($p['start_dt'])) return array();
        $key = self::series_key($p['region'], $p['sigungu'], $p['title']);
        $limit = date('Ymd', ymd_to_ts($p['start_dt']) - self::SAME_EDITION_DAYS * 86400);
        $rows = $this->CI->db->select('contentid, title, addr, mapx, mapy, start_dt, end_dt')->from('festival_editions')
            ->group_start()->where('contentid', $p['contentid'])->or_where('series_key', $key)->group_end()
            ->where('start_dt <=', $limit)->order_by('start_dt', 'DESC')->limit(20)->get()->result_array();
        $out = array(); $years = array();
        foreach ($rows as $r) {
            $y = substr($r['start_dt'], 0, 4);
            if (isset($years[$y])) continue;   // 같은 해에 두 건이면 가장 늦은 것 하나만
            $years[$y] = TRUE;
            $out[] = $r;
            if (count($out) >= $n) break;
        }
        return $out;
    }

    public static function period_days(array $r) { return self::days($r['start_dt'], $r['end_dt']) + 1; }

    /** 바로 앞 회차와 비교한 사실 문장들 */
    public static function compare(array $p, array $prev)
    {
        $out = array();
        $py = (int) substr($prev['start_dt'], 0, 4); $cy = (int) substr($p['start_dt'], 0, 4);
        $when = $py === $cy - 1 ? '작년' : $py . '년';
        $out[] = ($when === '작년' ? '작년(' . $py . '년)' : $when) . '에는 ' . place_period($prev) . '에 ' . self::period_days($prev) . '일간 열렸습니다.';

        // 시작일: 해를 맞춰 비교 (작년 10월 3일 → 올해 10월 3일이면 0일)
        $shift = self::days(($cy) . substr($prev['start_dt'], 4), $p['start_dt']);
        if (checkdate((int) substr($prev['start_dt'], 4, 2), (int) substr($prev['start_dt'], 6, 2), $cy) && abs($shift) <= 120) {
            $out[] = $shift === 0 ? '올해도 같은 날짜에 시작합니다.' : '올해는 ' . abs($shift) . '일 ' . ($shift > 0 ? '늦게' : '일찍') . ' 시작합니다.';
        }
        $dd = self::period_days($p) - self::period_days($prev);
        $out[] = $dd === 0 ? '기간은 ' . $when . '과 같습니다.' : '기간은 ' . abs($dd) . '일 ' . ($dd > 0 ? '늘었습니다.' : '줄었습니다.');

        // 장소: 좌표가 둘 다 있으면 1km 기준, 없으면 주소 비교
        $km = place_distance_km($p, $prev);
        if ($km !== INF) {
            $out[] = $km < 1 ? '장소는 ' . $when . '과 같은 곳입니다.' : '장소가 바뀌었습니다(' . $when . ' ' . ($prev['addr'] !== '' ? $prev['addr'] : '다른 곳') . ', 약 ' . number_format($km, 1) . 'km 떨어진 곳).';
        } elseif ($prev['addr'] !== '' && $p['addr'] !== '') {
            $norm = function ($s) { return preg_replace('/\s+/u', '', $s); };
            $out[] = $norm($prev['addr']) === $norm($p['addr']) ? '장소는 ' . $when . '과 같은 곳입니다.' : '장소가 바뀌었습니다(' . $when . ' ' . $prev['addr'] . ').';
        }
        return $out;
    }
}
