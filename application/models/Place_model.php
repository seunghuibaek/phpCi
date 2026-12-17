<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Place_model extends CI_Model
{
    const COLS = 'contentid, kind, title, addr, region, sigungu, image, copyright, mapx, mapy, tel, start_dt, end_dt, overview, homepage, hidden';

    /** code => 짧은 이름 (행사/관광지가 있는 지역만이 아니라 전체) */
    public function region_map()
    {
        $m = array();
        foreach ($this->db->get('regions')->result_array() as $r) $m[$r['code']] = $r['short_name'] !== '' ? $r['short_name'] : $r['name'];
        return $m;
    }

    /** 진행 중 + 예정 행사 (종료일 오름차순 아님: 호출 쪽에서 정렬) */
    public function live_festivals($region = NULL)
    {
        $this->db->select(self::COLS)->from('places')->where('kind', 'festival')->where('hidden', 0)->where('end_dt >=', today_ymd());
        if ($region) $this->db->where('region', $region);
        return $this->db->order_by('start_dt', 'ASC')->order_by('title', 'ASC')->get()->result_array();
    }

    /** 해당 달에 하루라도 걸쳐 있는 행사 */
    public function festivals_in_month($ym)
    {
        $r = month_range($ym);
        return $this->db->select(self::COLS)->from('places')->where('kind', 'festival')->where('hidden', 0)
            ->where('start_dt <=', $r['last'])->where('end_dt >=', $r['first'])->order_by('start_dt', 'ASC')->order_by('title', 'ASC')->get()->result_array();
    }

    /** 지역 + 달 허브(/travel/region/{코드}/{YYYY-MM}) 의 최소 행사 수: 이보다 적으면 얇은 페이지라 열지 않음 */
    const HUB_MIN = 3;

    /** 해당 달에 걸친 행사 중 한 지역의 것 */
    public function festivals_in_month_region($ym, $region)
    {
        return array_values(array_filter($this->festivals_in_month($ym), function ($f) use ($region) { return (string) $f['region'] === (string) $region; }));
    }

    /** 지역 코드 => array(달 => 행사 수) (행사가 HUB_MIN 개 이상인 것만). 쿼리 2번, 한 요청 안에서는 한 번만 계산 */
    public function hub_matrix()
    {
        if ($this->matrix_memo !== NULL) return $this->matrix_memo;
        $months = $this->available_months();
        $out = array();
        foreach ($this->month_counts($months) as $ym => $c) foreach ($c['region'] as $code => $n) if ($n >= self::HUB_MIN) $out[$code][$ym] = $n;
        return $this->matrix_memo = $out;
    }

    /** 기간 안에 열리는 행사 수 (홈 '이번 주말' 카드처럼 개수만 필요할 때) */
    public function count_between($from, $to)
    {
        return (int) $this->db->from('places')->where('kind', 'festival')->where('hidden', 0)->where('start_dt <=', $to)->where('end_dt >=', $from)->count_all_results();
    }

    /** 기간 안에 열리는 행사 (이번 주말 허브용) */
    public function festivals_between($from, $to, $region = NULL)
    {
        $this->db->select(self::COLS)->from('places')->where('kind', 'festival')->where('hidden', 0)->where('start_dt <=', $to)->where('end_dt >=', $from);
        if ($region) $this->db->where('region', $region);
        return $this->db->order_by('start_dt', 'ASC')->order_by('title', 'ASC')->get()->result_array();
    }

    /** 이번 달부터 행사가 남아 있는 마지막 달까지 (최대 12개월, 행사 3건 미만인 뒤쪽 달 제외). 한 요청 안에서는 한 번만 계산 */
    public function available_months()
    {
        if ($this->months_memo !== NULL) return $this->months_memo;
        $start = date('Y-m');
        $row = $this->db->query("SELECT MAX(end_dt) m FROM places WHERE kind='festival' AND hidden=0")->row_array();
        $maxEnd = ($row && $row['m'] && $row['m'] > today_ymd()) ? $row['m'] : today_ymd();
        $endYm = substr($maxEnd, 0, 4) . '-' . substr($maxEnd, 4, 2);
        $out = array(); $y = (int) substr($start, 0, 4); $m = (int) substr($start, 5, 2);
        while (count($out) < 12) {
            $ym = sprintf('%04d-%02d', $y, $m);
            $out[] = $ym;
            if ($ym >= $endYm) break;
            $m++; if ($m > 12) { $m = 1; $y++; }
        }
        // 달마다 DB 를 다시 묻지 않고, 기간 안의 행사 (지역, 시작, 끝) 를 한 번에 받아 달별 건수를 셈
        $counts = $this->month_counts($out);
        while (count($out) > 1 && ($counts[$out[count($out) - 1]]['all'] ?? 0) < 3) array_pop($out);
        return $this->months_memo = $out;
    }

    private $months_memo = NULL;
    private $matrix_memo = NULL;

    /** 달 목록의 달별 행사 수: array(ym => array('all' => 전체, 'region' => array(지역 => 건수))) — 쿼리 1번 */
    private function month_counts(array $months)
    {
        if (! $months) return array();
        $first = month_range($months[0])['first']; $last = month_range($months[count($months) - 1])['last'];
        $rows = $this->db->select('region, start_dt, end_dt')->from('places')->where('kind', 'festival')->where('hidden', 0)
            ->where('start_dt <=', $last)->where('end_dt >=', $first)->get()->result_array();
        $out = array();
        foreach ($months as $ym) {
            $r = month_range($ym);
            $c = array('all' => 0, 'region' => array());
            foreach ($rows as $f) {
                if ($f['start_dt'] <= $r['last'] && $f['end_dt'] >= $r['first']) { $c['all']++; $c['region'][$f['region']] = ($c['region'][$f['region']] ?? 0) + 1; }
            }
            $out[$ym] = $c;
        }
        return $out;
    }

    public function find($id)
    {
        return $this->db->select(self::COLS)->get_where('places', array('contentid' => $id, 'hidden' => 0))->row_array();
    }

    /** 통합 검색: 관광지·여행 코스 중 이름이나 주소에 검색어가 있는 곳 (이름에 있는 곳 먼저). 반환 array(rows, count) */
    public function search_spots($q, $n = 6)
    {
        $where = function () use ($q) {
            $this->db->from('places')->where('hidden', 0)->where_in('kind', array('spot', 'trip'))
                ->group_start()->like('title', $q)->or_like('addr', $q)->group_end();
        };
        $where();
        $cnt = (int) $this->db->count_all_results();
        $where();
        $rows = $this->db->select(self::COLS)
            ->order_by("CASE WHEN title LIKE '%" . $this->db->escape_like_str($q) . "%' ESCAPE '!' THEN 0 ELSE 1 END", '', FALSE)
            ->order_by('title', 'ASC')->limit((int) $n)->get()->result_array();
        return array('rows' => $rows, 'count' => $cnt);
    }

    public function spots($region = NULL)
    {
        $this->db->select(self::COLS)->from('places')->where('kind', 'spot')->where('hidden', 0);
        if ($region) $this->db->where('region', $region);
        return $this->db->order_by('region', 'ASC')->order_by('title', 'ASC')->get()->result_array();
    }

    /** 위치가 있는 근처 후보 */
    /**
     * 코스 빌더: 좌표 주변 $km 안의 관광지·여행지($food=FALSE) 또는 음식점($food=TRUE, 관광타입 39). 가까운 순, 같은 이름은 하나만. 각 행에 dist(km)
     * 음식점은 여행 정보 테마 수집(먹거리 골목·제철 바다 먹거리 등)으로 들어온 places(kind='trip', ctype='39')
     */
    public function near_geo($lat, $lng, $km = 15, $food = FALSE, $n = 4, $exclude = '')
    {
        if (! $lat || ! $lng) return array();
        $has_ctype = $this->db->field_exists('ctype', 'places');
        if ($food && ! $has_ctype) return array();
        $dlat = $km / 111.0; $dlng = $km / (111.0 * cos(deg2rad($lat)));
        $this->db->select(self::COLS)->from('places')->where('hidden', 0)->where_in('kind', array('spot', 'trip'))
            ->where('mapy >=', $lat - $dlat)->where('mapy <=', $lat + $dlat)->where('mapx >=', $lng - $dlng)->where('mapx <=', $lng + $dlng);
        if ($has_ctype) { if ($food) $this->db->where('ctype', '39'); else $this->db->where('ctype <>', '39'); }
        if ((string) $exclude !== '') $this->db->where('contentid <>', (string) $exclude);
        $this->db->order_by(sprintf('POW(mapy - %F, 2) + POW((mapx - %F) * %F, 2)', $lat, $lng, cos(deg2rad($lat))), '', FALSE);
        $rows = $this->db->limit(400)->get()->result_array();
        $c = array('mapy' => $lat, 'mapx' => $lng);
        foreach ($rows as &$r) $r['dist'] = place_distance_km($c, $r);
        unset($r);
        $rows = array_filter($rows, function ($r) use ($km) { return $r['dist'] <= $km; });
        usort($rows, function ($a, $b) { return $a['dist'] <=> $b['dist']; });
        $out = array(); $names = array();
        foreach ($rows as $r) {
            $k = preg_replace('/\s+/u', '', $r['title']);
            if (isset($names[$k])) continue;
            $names[$k] = TRUE; $out[] = $r;
            if (count($out) >= $n) break;
        }
        return $out;
    }

    public function spots_with_geo()
    {
        return $this->db->select(self::COLS)->from('places')->where('kind', 'spot')->where('hidden', 0)->where('mapx IS NOT NULL', NULL, FALSE)->get()->result_array();
    }

    // ---------------------------------------------------------------- 여행 정보(테마)
    const TRIP_COLS = 'p.contentid, p.kind, p.ctype, p.lcls1, p.lcls2, p.lcls3, p.title, p.addr, p.region, p.sigungu, p.image, p.copyright, p.mapx, p.mapy, p.tel, p.start_dt, p.end_dt, p.overview, p.homepage, p.hidden';

    /** 테마에 속한 장소: 사진(공공누리 1·3유형)이 있는 곳 먼저, 그 안에서 점수 순 */
    public function trips($theme, $region = NULL, $limit = 60, $only_img = FALSE)
    {
        $this->db->select(self::TRIP_COLS . ', t.score', FALSE)->from('place_themes t')->join('places p', 'p.contentid = t.contentid')
            ->where('t.theme', $theme)->where('p.hidden', 0);
        if ($region) $this->db->where('p.region', $region);
        if ($only_img) $this->db->where("p.copyright IN ('Type1','Type3')", NULL, FALSE)->where("p.image <> ''", NULL, FALSE);
        return $this->db->order_by("(p.copyright IN ('Type1','Type3') AND p.image <> '')", 'DESC', FALSE)->order_by('t.score', 'DESC')->limit((int) $limit)->get()->result_array();
    }

    /** 테마별 장소 수 + 대표 사진 한 장: theme => array(n, thumb(장소 행 또는 NULL)) */
    public function theme_stats()
    {
        $out = array();
        foreach ($this->db->query("SELECT t.theme, COUNT(*) n FROM place_themes t JOIN places p ON p.contentid = t.contentid WHERE p.hidden = 0 GROUP BY t.theme")->result_array() as $r) {
            $th = $this->trips($r['theme'], NULL, 1, TRUE);
            $out[$r['theme']] = array('n' => (int) $r['n'], 'thumb' => $th ? $th[0] : NULL);
        }
        return $out;
    }

    /** 이 테마에 장소가 있는 지역: code => 장소 수 (많은 순) */
    public function theme_regions($theme)
    {
        $out = array();
        foreach ($this->db->query('SELECT p.region, COUNT(*) n FROM place_themes t JOIN places p ON p.contentid = t.contentid WHERE t.theme = ? AND p.hidden = 0 AND p.region <> \'\' GROUP BY p.region ORDER BY n DESC', array($theme))->result_array() as $r) $out[$r['region']] = (int) $r['n'];
        return $out;
    }

    /** 이 장소가 속한 테마 키들 */
    public function themes_of($contentid)
    {
        return array_column($this->db->select('theme')->order_by('score', 'DESC')->get_where('place_themes', array('contentid' => (string) $contentid))->result_array(), 'theme');
    }

    /** 장소의 분류체계 코드(대·중·소). 칸이 없으면(SQL 적용 전) 빈 배열 */
    public function lcls_codes($contentid)
    {
        if (! $this->db->field_exists('lcls1', 'places')) return array();
        $r = $this->db->select('lcls1, lcls2, lcls3')->get_where('places', array('contentid' => (string) $contentid))->row_array();
        return $r ? array_values($r) : array();
    }

    /** 분류체계 코드 -> 이름 (모르는 코드는 빠짐) */
    public function lcls_names($codes)
    {
        $codes = array_values(array_filter(array_unique($codes), 'strlen'));
        if (! $codes || ! $this->db->table_exists('tour_lcls')) return array();
        $out = array();
        foreach ($this->db->select('code, name')->where_in('code', $codes)->get('tour_lcls')->result_array() as $r) $out[$r['code']] = $r['name'];
        return $out;
    }

    /** 오늘의 추천: 사진 있는 상위 24곳을 날짜(seed)마다 돌려 n곳 */
    public function pick($theme, $seed, $n = 4)
    {
        $rows = $this->trips($theme, NULL, 24, TRUE);
        if (! $rows) return array();
        $off = (int) $seed % count($rows);
        $rows = array_merge(array_slice($rows, $off), array_slice($rows, 0, $off));
        return array_slice($rows, 0, (int) $n);
    }

    public function sitemap_rows()
    {
        // 축제는 페이지와 같은 색인 규칙(festival_indexable)을 통과한 것만. 이미 끝난 축제는 유예 기간과 상관없이 사이트맵에서 바로 뺌
        $today = today_ymd();
        $rows = $this->db->select('contentid, kind, fetched_at, end_dt, CHAR_LENGTH(TRIM(COALESCE(overview, \'\'))) AS ov_len', FALSE)->from('places')->where('hidden', 0)
            ->where('(kind IN (\'spot\', \'trip\') OR end_dt >= ' . $this->db->escape($today) . ')', NULL, FALSE)->limit(3000)->get()->result_array();
        return array_values(array_filter($rows, function ($r) use ($today) {
            return $r['kind'] !== 'festival' || festival_indexable($r['end_dt'], $r['ov_len'], $today);
        }));
    }

    // ---------------------------------------------------------------- 관리자

    public function admin_festivals($limit, $offset, $q = '')
    {
        $this->db->select(self::COLS . ', fetched_at', FALSE)->from('places')->where('kind', 'festival');
        if ($q !== '') $this->db->like('title', $q);
        return $this->db->order_by('end_dt', 'DESC')->limit($limit, $offset)->get()->result_array();
    }

    public function admin_festival_count($q = '')
    {
        $this->db->from('places')->where('kind', 'festival');
        if ($q !== '') $this->db->like('title', $q);
        return (int) $this->db->count_all_results();
    }

    public function toggle_hidden($id)
    {
        $this->db->query('UPDATE places SET hidden = 1 - hidden WHERE contentid = ?', array($id));
    }

    public function counts()
    {
        $t = today_ymd();
        $r = $this->db->query("SELECT
            SUM(kind='festival' AND hidden=0 AND start_dt <= ? AND end_dt >= ?) ongoing,
            SUM(kind='festival' AND hidden=0 AND start_dt > ?) upcoming,
            SUM(kind='festival' AND hidden=1) hidden_cnt,
            SUM(kind='spot') spots,
            SUM(overview IS NULL OR overview = '') no_overview,
            MAX(fetched_at) last_fetch
            FROM places", array($t, $t, $t))->row_array();
        return array_map(function ($v) { return $v === NULL ? 0 : $v; }, $r);
    }

    /** 지역별 진행/예정 행사 수 */
    public function festival_by_region($limit = 8)
    {
        return $this->db->query("SELECT p.region, COALESCE(NULLIF(r.short_name,''), r.name, p.region) AS name, COUNT(*) n FROM places p LEFT JOIN regions r ON r.code = p.region
            WHERE p.kind = 'festival' AND p.hidden = 0 AND p.end_dt >= ? GROUP BY p.region, r.short_name, r.name ORDER BY n DESC LIMIT " . (int) $limit, array(today_ymd()))->result_array();
    }
}
