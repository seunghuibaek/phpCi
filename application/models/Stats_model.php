<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 방문자 통계 (봇은 제외하고 집계, 봇 수는 따로 표시) */
class Stats_model extends CI_Model
{
    /** 화면 열림 확인을 시작한 날 (sql/migrate_visit_confirm.sql 실행 전이면 '') */
    public function confirm_since()
    {
        return (string) $this->settings->get('visit_confirm_since', '');
    }

    /** 사람 방문 조건. 확인 기능을 쓰면 화면이 열린 방문만 (적용 전 기록은 SQL 이 모두 확인된 것으로 둠) */
    private function human($a = '')
    {
        return $a . 'is_bot = 0' . ($this->confirm_since() !== '' ? ' AND ' . $a . 'confirmed = 1' : '');
    }

    /** 확인된 방문과 전체 요청(봇 이름을 거른 값, 예전 집계 방식) 비교. 적용일 이후만 */
    public function compare()
    {
        $since = $this->confirm_since();
        if ($since === '') return array();
        $d = function ($n) { return date('Y-m-d', strtotime("-{$n} days")); };
        $out = array();
        foreach (array('오늘' => array($d(0), $d(0)), '어제' => array($d(1), $d(1)), '최근 7일' => array($d(6), $d(0)), '최근 30일' => array($d(29), $d(0))) as $label => $r) {
            $row = $this->db->query('SELECT COALESCE(SUM(confirmed), 0) pv, COUNT(DISTINCT CASE WHEN confirmed = 1 THEN visitor_hash END) uv, COUNT(*) all_pv, COUNT(DISTINCT visitor_hash) all_uv
                FROM visits WHERE is_bot = 0 AND visit_date BETWEEN ? AND ?', array(max($r[0], $since), $r[1]))->row_array();
            $out[$label] = array_map('intval', $row);
        }
        return $out;
    }

    /** 기간별 방문자(순 방문)·페이지뷰 */
    public function range_totals($from, $to)
    {
        $r = $this->db->query('SELECT COUNT(*) pv, COUNT(DISTINCT visitor_hash) uv FROM visits WHERE ' . $this->human() . ' AND visit_date BETWEEN ? AND ?', array($from, $to))->row_array();
        return array('pv' => (int) $r['pv'], 'uv' => (int) $r['uv']);
    }

    /**
     * 사이드바용 방문자 수 (봇 제외, 순 방문: 하루 안에서 같은 방문자는 1명).
     * 방문자 식별값이 날마다 바뀌므로 '누적'은 날짜별 순 방문자의 합이고, 방문 기록 보관 기간 안의 값입니다.
     * 누적은 계산이 무거울 수 있어 10분 동안 저장해 둔 값을 씁니다.
     */
    public function visitor_summary()
    {
        $today = date('Y-m-d');
        $yest = date('Y-m-d', strtotime('-1 day'));
        $a = $this->range_totals($today, $today);
        $b = $this->range_totals($yest, $yest);
        $raw = (string) $this->settings->get('sidebar_visit_total', '');
        if (preg_match('/^(\d+):(\d+)$/', $raw, $mm) && time() - (int) $mm[1] < 600) {
            $total = (int) $mm[2];
        } else {
            $row = $this->db->query('SELECT COUNT(*) c FROM (SELECT 1 FROM visits WHERE ' . $this->human() . ' GROUP BY visit_date, visitor_hash) t')->row_array();
            $total = (int) $row['c'];
            $this->settings->set('sidebar_visit_total', time() . ':' . $total);
        }
        return array('today' => $a['uv'], 'yesterday' => $b['uv'], 'total' => max($total, $a['uv']), 'days' => max(30, (int) $this->settings->get('visit_retention_days', '180')));
    }

    public function bot_count($from, $to)
    {
        return (int) $this->db->query('SELECT COUNT(*) c FROM visits WHERE is_bot = 1 AND visit_date BETWEEN ? AND ?', array($from, $to))->row()->c;
    }

    /** 일별 시계열 (데이터가 없는 날은 0으로 채움) */
    public function daily_series($days)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = $this->db->query('SELECT visit_date d, COUNT(*) pv, COUNT(DISTINCT visitor_hash) uv FROM visits WHERE ' . $this->human() . ' AND visit_date >= ? GROUP BY visit_date', array($from))->result_array();
        $map = array();
        foreach ($rows as $r) $map[$r['d']] = $r;
        $out = array();
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = array('date' => $d, 'uv' => isset($map[$d]) ? (int) $map[$d]['uv'] : 0, 'pv' => isset($map[$d]) ? (int) $map[$d]['pv'] : 0);
        }
        return $out;
    }

    public function top_paths($days, $limit = 10)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        return $this->db->query('SELECT path, COUNT(*) pv, COUNT(DISTINCT visitor_hash) uv FROM visits WHERE ' . $this->human() . ' AND visit_date >= ? GROUP BY path ORDER BY pv DESC LIMIT ' . (int) $limit, array($from))->result_array();
    }

    public function referrers($days, $limit = 8)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        return $this->db->query("SELECT referrer_host host, COUNT(*) n FROM visits WHERE " . $this->human() . " AND referrer_host <> '' AND visit_date >= ? GROUP BY referrer_host ORDER BY n DESC LIMIT " . (int) $limit, array($from))->result_array();
    }

    /** 유입 구분: 직접 / 외부 사이트 */
    public function direct_ratio($days)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $r = $this->db->query("SELECT SUM(referrer_host = '') direct_cnt, SUM(referrer_host <> '') ext_cnt FROM visits WHERE " . $this->human() . " AND visit_date >= ?", array($from))->row_array();
        return array('direct' => (int) $r['direct_cnt'], 'external' => (int) $r['ext_cnt']);
    }

    public function devices($days)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        return $this->db->query('SELECT device, COUNT(*) n FROM visits WHERE ' . $this->human() . ' AND visit_date >= ? GROUP BY device ORDER BY n DESC', array($from))->result_array();
    }

    /** 섹션(메뉴)별 페이지뷰 */
    public function sections($days)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        return $this->db->query('SELECT section, COUNT(*) pv FROM visits WHERE ' . $this->human() . ' AND visit_date >= ? GROUP BY section ORDER BY pv DESC', array($from))->result_array();
    }

    /** 글별 기간 조회수 */
    public function post_views($days, $limit = 5)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        return $this->db->query("SELECT p.id, p.title, p.slug, COUNT(*) pv FROM visits v JOIN posts p ON p.id = v.post_id WHERE " . $this->human('v.') . " AND v.visit_date >= ? GROUP BY p.id, p.title, p.slug ORDER BY pv DESC LIMIT " . (int) $limit, array($from))->result_array();
    }

    // ------------------------------------------------------------ 월별·연별 (visit_daily)

    private $has_daily = NULL;
    public function has_daily()
    {
        if ($this->has_daily === NULL) $this->has_daily = $this->db->table_exists('visit_daily');
        return $this->has_daily;
    }

    /**
     * 어제까지의 날짜별 합계를 visits 에서 계산해 visit_daily 에 채움 (마지막으로 채운 날부터 다시 계산).
     * visits 를 지우기 전(Updater::purge_old_data)과 대시보드를 열 때 부름. 테이블이 없으면 아무것도 안 함.
     */
    public function rollup_daily()
    {
        if (! $this->has_daily()) return 0;
        $last = $this->db->query('SELECT MAX(visit_date) d FROM visit_daily')->row()->d;
        $this->db->query('INSERT INTO visit_daily (visit_date, pv, uv, bot)
            SELECT visit_date, SUM(' . $this->human() . '), COUNT(DISTINCT CASE WHEN ' . $this->human() . ' THEN visitor_hash END), SUM(is_bot = 1)
            FROM visits WHERE visit_date >= ? AND visit_date < ? GROUP BY visit_date
            ON DUPLICATE KEY UPDATE pv = VALUES(pv), uv = VALUES(uv), bot = VALUES(bot)', array($last ?: '2000-01-01', date('Y-m-d')));
        return $this->db->affected_rows();
    }

    /** 날짜 => array(pv, uv). 지나간 날은 visit_daily, 오늘(테이블이 없으면 전부)은 visits 에서 */
    private function daily_map($from)
    {
        $map = array();
        $live_from = $from;
        if ($this->has_daily()) {
            foreach ($this->db->query('SELECT visit_date d, pv, uv FROM visit_daily WHERE visit_date >= ?', array($from))->result_array() as $r) $map[$r['d']] = array((int) $r['pv'], (int) $r['uv']);
            $live_from = max($from, date('Y-m-d'));
        }
        foreach ($this->db->query('SELECT visit_date d, COUNT(*) pv, COUNT(DISTINCT visitor_hash) uv FROM visits WHERE ' . $this->human() . ' AND visit_date >= ? GROUP BY visit_date', array($live_from))->result_array() as $r) {
            $map[$r['d']] = array((int) $r['pv'], (int) $r['uv']);
        }
        return $map;
    }

    /** 가장 오래된 통계 날짜 (없으면 오늘) */
    public function first_date()
    {
        $d = $this->has_daily() ? $this->db->query('SELECT MIN(visit_date) d FROM visit_daily')->row()->d : NULL;
        $v = $this->db->query('SELECT MIN(visit_date) d FROM visits')->row()->d;
        $all = array_filter(array($d, $v));
        return $all ? min($all) : date('Y-m-d');
    }

    /**
     * 월별(최근 $n 개월) 또는 연별(통계가 있는 해 전부) 시계열.
     * @param string $unit month | year
     * @return array 행: key(YYYY-MM | YYYY), pv, uv(날짜별 순 방문자 합), days(기록 있는 날), elapsed(평균 낼 날 수), avg_pv, avg_uv, current(진행 중인 기간)
     */
    public function period_series($unit, $n = 12)
    {
        $first = $this->first_date();
        if ($unit === 'year') {
            $keys = range((int) substr($first, 0, 4), (int) date('Y'));
            $from = $keys[0] . '-01-01';
        } else {
            $keys = array();
            for ($i = $n - 1; $i >= 0; $i--) $keys[] = date('Y-m', strtotime(date('Y-m-01') . " -{$i} months"));
            $from = $keys[0] . '-01';
        }
        $acc = array();
        foreach ($keys as $k) $acc[(string) $k] = array('pv' => 0, 'uv' => 0, 'days' => 0);
        foreach ($this->daily_map($from) as $d => $v) {
            $k = $unit === 'year' ? substr($d, 0, 4) : substr($d, 0, 7);
            if (! isset($acc[$k])) continue;
            $acc[$k]['pv'] += $v[0]; $acc[$k]['uv'] += $v[1];
            if ($v[0] > 0) $acc[$k]['days']++;
        }
        $today = date('Y-m-d');
        $out = array();
        foreach ($acc as $k => $a) {
            // 평균을 낼 날 수: 기간 안에서 통계가 시작된 날 ~ 오늘(또는 기간 끝)
            $start = $unit === 'year' ? $k . '-01-01' : $k . '-01';
            $end = $unit === 'year' ? $k . '-12-31' : date('Y-m-t', strtotime($start));
            $s = max($start, $first); $e = min($end, $today);
            $elapsed = $s > $e ? 0 : (int) round((strtotime($e) - strtotime($s)) / 86400) + 1;
            $out[] = $a + array('key' => (string) $k, 'elapsed' => $elapsed,
                'avg_pv' => $elapsed ? (int) round($a['pv'] / $elapsed) : 0, 'avg_uv' => $elapsed ? (int) round($a['uv'] / $elapsed) : 0,
                'current' => $end >= $today);
        }
        return $out;
    }

    /** 시간대별 방문 (최근 N일) */
    public function hourly($days = 14)
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = $this->db->query('SELECT HOUR(visited_at) h, COUNT(*) n FROM visits WHERE ' . $this->human() . ' AND visit_date >= ? GROUP BY HOUR(visited_at)', array($from))->result_array();
        $out = array_fill(0, 24, 0);
        foreach ($rows as $r) $out[(int) $r['h']] = (int) $r['n'];
        return $out;
    }
}
