<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Show_model extends CI_Model
{
    const LIST_COLS = 'show_id, title, start_dt, end_dt, venue, area, genre, poster, openrun, price_min, tags';

    /** 종료되지 않은(진행 중 + 예정) 공연 조건 */
    private function live()
    {
        $this->db->where('hidden', 0)->where('end_dt >=', today_ymd());
    }

    /** 상태 필터: ongoing / upcoming / all */
    private function apply($f)
    {
        $t = today_ymd();
        $this->live();
        if ($f['state'] === 'ongoing') $this->db->where('start_dt <=', $t);
        elseif ($f['state'] === 'upcoming') $this->db->where('start_dt >', $t);
        if ($f['genre'] !== '') $this->db->where('genre', $f['genre']);
        if ($f['area'] !== '') $this->db->where('area', $f['area']);
        if ($f['q'] !== '') $this->db->group_start()->like('title', $f['q'])->or_like('venue', $f['q'])->group_end();
    }

    public function search($f, $limit, $offset)
    {
        $this->apply($f);
        $this->db->select(self::LIST_COLS)->from('shows');
        if ($f['state'] === 'upcoming') $this->db->order_by('start_dt', 'ASC');
        else $this->db->order_by('end_dt', 'ASC');   // 진행 중은 곧 끝나는 순
        return $this->db->order_by('title', 'ASC')->limit($limit, $offset)->get()->result_array();
    }

    /** 시즌 기획: 이름에 키워드 중 하나가 들어 있는 끝나지 않은 공연 (진행 중 → 예정, 포스터 있는 것 먼저). 반환 array(rows, count) */
    public function match_titles($words, $n = 12)
    {
        $words = array_values(array_filter((array) $words, 'strlen'));
        if (! $words) return array('rows' => array(), 'count' => 0);
        $where = function () use ($words) {
            $this->live();
            $this->db->group_start();
            foreach ($words as $i => $w) { if ($i === 0) $this->db->like('title', $w); else $this->db->or_like('title', $w); }
            $this->db->group_end();
        };
        $where();
        $cnt = (int) $this->db->from('shows')->count_all_results();
        $where();
        $t = $this->db->escape(today_ymd());
        $rows = $this->db->select(self::LIST_COLS)->from('shows')
            ->order_by("start_dt > {$t}", 'ASC', FALSE)->order_by("poster = ''", 'ASC', FALSE)
            ->order_by('end_dt', 'ASC')->order_by('start_dt', 'ASC')->limit((int) $n)->get()->result_array();
        return array('rows' => $rows, 'count' => $cnt);
    }

    public function count($f)
    {
        $this->apply($f);
        return (int) $this->db->from('shows')->count_all_results();
    }

    /** 진행 중·예정 공연의 장르별 / 지역별 건수 (필터 칩용). 반환: 이름 => 건수 (많은 순) */
    public function facet($col)
    {
        $col = $col === 'area' ? 'area' : 'genre';
        $this->live();
        $rows = $this->db->select("{$col} AS k, COUNT(*) AS n", FALSE)->from('shows')->where("{$col} <>", '')->group_by($col)->order_by('n', 'DESC')->get()->result_array();
        $out = array();
        foreach ($rows as $r) $out[$r['k']] = (int) $r['n'];
        return $out;
    }

    /** 허브 최소 공연 수 (장르×지역·지역): 이보다 적으면 얇은 페이지라 열지 않음 */
    const HUB_MIN = 3;

    /** 진행 중·예정 공연의 장르 × 시도 건수. 반환 array('cells' => [장르][짧은지역] => n, 'raw' => 짧은지역 => 원래 시도 이름들) */
    public function hub_matrix()
    {
        $this->live();
        $rows = $this->db->select('genre, area, COUNT(*) AS n', FALSE)->from('shows')->where('genre <>', '')->where('area <>', '')->group_by(array('genre', 'area'))->get()->result_array();
        $cells = array(); $raw = array();
        foreach ($rows as $r) {
            $a = show_area_short($r['area']);
            $cells[$r['genre']][$a] = ($cells[$r['genre']][$a] ?? 0) + (int) $r['n'];
            $raw[$a][$r['area']] = TRUE;
        }
        return array('cells' => $cells, 'raw' => array_map('array_keys', $raw));
    }

    /** 허브용 공연 목록: 장르('' = 전체) × 시도 원래 이름 목록(빈 배열 = 전국). 진행 중(끝나는 순) 다음 예정(시작하는 순) */
    public function hub_rows($genre, array $areas, $limit = 48)
    {
        $t = $this->db->escape(today_ymd());
        $this->live();
        if ($genre !== '') $this->db->where('genre', $genre);
        if ($areas) $this->db->where_in('area', $areas);
        return $this->db->select(self::LIST_COLS, FALSE)->from('shows')
            ->order_by("start_dt > {$t}", 'ASC', FALSE)->order_by("IF(start_dt > {$t}, start_dt, end_dt)", 'ASC', FALSE)->order_by('title', 'ASC')
            ->limit((int) $limit)->get()->result_array();
    }

    public function find($id)
    {
        $r = $this->db->get_where('shows', array('show_id' => (string) $id, 'hidden' => 0))->row_array();
        if (! $r) return NULL;
        $r['intro_images'] = json_decode((string) $r['intro_images'], TRUE) ?: array();
        $r['links'] = json_decode((string) $r['links'], TRUE) ?: array();
        $r['venue_info'] = $r['venue_id'] !== '' ? $this->db->get_where('show_venues', array('venue_id' => $r['venue_id']))->row_array() : NULL;
        return $r;
    }

    /** 같은 장르의 다른 공연 (진행 중·예정) */
    /**
     * 축제 페이지용: $from~$to 기간에 열리고 공연장이 ($lat, $lon) 에서 $km 안인 공연 (가까운 순, 'dist' km 포함).
     * 상세를 받은 공연만(색인되는 페이지로만 연결).
     */
    public function near_period($lat, $lon, $from, $to, $km = 30, $n = 4)
    {
        if (! $lat || ! $lon || ! $this->db->table_exists('show_venues')) return array();
        $dlat = $km / 111.0; $dlon = $km / (111.0 * cos(deg2rad($lat)));
        $rows = $this->db->select('s.' . str_replace(', ', ', s.', self::LIST_COLS) . ', v.lat, v.lon', FALSE)->from('shows s')
            ->join('show_venues v', 'v.venue_id = s.venue_id')
            ->where('s.hidden', 0)->where('s.detail_at IS NOT NULL', NULL, FALSE)
            ->where('s.start_dt <=', $to)->where('s.end_dt >=', $from)
            ->where('v.lat >=', $lat - $dlat)->where('v.lat <=', $lat + $dlat)->where('v.lon >=', $lon - $dlon)->where('v.lon <=', $lon + $dlon)
            ->order_by(sprintf('POW(v.lat - %F, 2) + POW((v.lon - %F) * %F, 2)', $lat, $lon, cos(deg2rad($lat))), '', FALSE)
            ->limit(200)->get()->result_array();
        foreach ($rows as &$r) $r['dist'] = place_distance_km(array('mapy' => $lat, 'mapx' => $lon), array('mapy' => $r['lat'], 'mapx' => $r['lon']));
        unset($r);
        $rows = array_filter($rows, function ($r) use ($km) { return $r['dist'] <= $km; });
        usort($rows, function ($a, $b) { return $a['dist'] <=> $b['dist']; });
        return array_slice($rows, 0, $n);
    }

    /** 상황별 추천용: $from~$to 기간에 열리는 포스터·상세가 있는 공연 (장르·태그·관람연령 포함) */
    public function window_rows($from, $to, $limit = 300)
    {
        return $this->db->select(self::LIST_COLS . ', age', FALSE)->from('shows')
            ->where('hidden', 0)->where('poster <>', '')->where('detail_at IS NOT NULL', NULL, FALSE)
            ->where('start_dt <=', $to)->where('end_dt >=', $from)->order_by('show_id', 'ASC')->limit((int) $limit)->get()->result_array();
    }

    public function related($show, $n = 4)
    {
        $this->live();
        $this->db->select(self::LIST_COLS)->from('shows')->where('show_id <>', $show['show_id']);
        if ($show['genre'] !== '') $this->db->where('genre', $show['genre']);
        return $this->db->order_by('start_dt', 'ASC')->limit($n)->get()->result_array();
    }

    /**
     * 홈 화면용: 포스터가 있는 진행 중 공연.
     *  - KOPIS 에는 예매 종료일 값이 없고, 예매는 보통 공연 마지막 날 전에 마감되므로 오늘·내일 끝나는 공연은 뺍니다.
     *  - 예매 순위(show_rank)에 든 공연을 순위 순으로 먼저, 그다음은 최근에 시작한 공연부터 (곧 끝나는 공연이 앞서지 않게)
     */
    public function home_picks($n = 4)
    {
        $this->db->where('hidden', 0)->where('end_dt >=', date('Ymd', strtotime('+2 days')));
        $this->db->select('s.' . str_replace(', ', ', s.', self::LIST_COLS), FALSE)->from('shows s')->where('s.start_dt <=', today_ymd())->where('s.poster <>', '');
        if ($this->db->table_exists('show_rank')) {
            $this->db->join('(SELECT show_id, MIN(rnum) AS rn FROM show_rank GROUP BY show_id) rk', 'rk.show_id = s.show_id', 'left')
                ->order_by('rk.rn IS NULL', 'ASC', FALSE)->order_by('rk.rn', 'ASC');
        }
        return $this->db->order_by('s.start_dt', 'DESC')->order_by('s.title', 'ASC')->limit($n)->get()->result_array();
    }

    /** 예매 순위 한 장르. shows 와 이어서 상세 링크·가격 요약을 붙임 */
    public function rank_rows($scope, $limit = 50)
    {
        return $this->db->query('SELECT r.*, s.show_id AS in_shows, s.hidden, s.price_min FROM show_rank r LEFT JOIN shows s ON s.show_id = r.show_id
            WHERE r.scope = ? ORDER BY r.rnum ASC LIMIT ' . (int) $limit, array($scope))->result_array();
    }

    /** 집계 기간·갱신 시각 */
    public function rank_meta($scope)
    {
        return $this->db->query('SELECT rank_from, rank_to, fetched_at FROM show_rank WHERE scope = ? LIMIT 1', array($scope))->row_array();
    }

    public function sitemap_rows()
    {
        // 화면의 색인 기준(show_indexable)과 같게: 상세를 받았고 줄거리가 SHOW_MIN_STORY 자 이상이며, 진행·예정이거나 끝난 지 SHOW_INDEX_GRACE_DAYS 일 안 된 공연
        $this->db->where('hidden', 0)->where('end_dt >=', date('Ymd', strtotime('-' . SHOW_INDEX_GRACE_DAYS . ' days')));
        return $this->db->select('show_id, fetched_at')->from('shows')->where('detail_at IS NOT NULL', NULL, FALSE)->where('CHAR_LENGTH(TRIM(story)) >=', SHOW_MIN_STORY)->order_by('end_dt', 'DESC')->limit(3000)->get()->result_array();
    }

    public function counts()
    {
        $t = today_ymd();
        $r = $this->db->query('SELECT SUM(hidden=0 AND start_dt <= ? AND end_dt >= ?) ongoing, SUM(hidden=0 AND start_dt > ?) upcoming,
            SUM(hidden=0 AND end_dt >= ? AND detail_at IS NULL) no_detail FROM shows', array($t, $t, $t, $t))->row_array();
        $rk = $this->db->table_exists('show_rank') ? (int) $this->db->query("SELECT COUNT(*) c FROM show_rank WHERE scope = 'ALL'")->row()->c : 0;
        return array('ongoing' => (int) $r['ongoing'], 'upcoming' => (int) $r['upcoming'], 'no_detail' => (int) $r['no_detail'], 'rank' => $rk);
    }
}
