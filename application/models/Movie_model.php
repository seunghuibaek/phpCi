<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Movie_model extends CI_Model
{
    /** 통합 검색: 박스오피스 기록에 있는 영화 중 제목에 검색어가 있는 것 (최근 순위에 있었던 순). 반환 array(rows, count) */
    public function search($q, $n = 6)
    {
        $cnt = (int) $this->db->select('COUNT(DISTINCT movie_cd) AS n', FALSE)->from('movie_rank')->like('name', $q)->get()->row()->n;
        $rows = $this->db->select('movie_cd, MAX(name) AS name, MAX(open_dt) AS open_dt, MAX(target_date) AS last_date', FALSE)->from('movie_rank')
            ->like('name', $q)->group_by('movie_cd')->order_by('last_date', 'DESC')->limit((int) $n)->get()->result_array();
        return array('rows' => $rows, 'count' => $cnt);
    }

    public function latest_date()
    {
        $r = $this->db->query('SELECT MAX(target_date) d FROM movie_rank')->row_array();
        return $r && $r['d'] ? $r['d'] : NULL;
    }

    /** 가장 최근 날짜의 순위 */
    public function latest_rows($date = NULL)
    {
        $date = $date ?: $this->latest_date();
        if (! $date) return array();
        return $this->db->order_by('rank_no', 'ASC')->get_where('movie_rank', array('target_date' => $date))->result_array();
    }

    public function info($code)
    {
        $r = $this->db->get_where('movies', array('movie_cd' => $code))->row_array();
        return $r ? $this->decode($r) : NULL;
    }

    /** 순위 행에 영화 정보를 붙인 맵(code => info) */
    public function infos($codes)
    {
        if (! $codes) return array();
        $out = array();
        foreach ($this->db->where_in('movie_cd', $codes)->get('movies')->result_array() as $r) $out[$r['movie_cd']] = $this->decode($r);
        return $out;
    }

    public function decode($r)
    {
        foreach (array('genres', 'nations', 'directors', 'actors', 'stills') as $k) $r[$k] = json_decode($r[$k], TRUE) ?: array();
        return $r;
    }

    public function row_for($code, $date)
    {
        return $this->db->get_where('movie_rank', array('movie_cd' => $code, 'target_date' => $date))->row_array();
    }

    /** 이 영화의 날짜별 순위 기록 (오래된 날부터) */
    public function history($code)
    {
        return $this->db->order_by('target_date', 'ASC')->get_where('movie_rank', array('movie_cd' => $code))->result_array();
    }

    /** 사이트맵용: 최근 $days 일 안에 순위에 있었고 색인 규칙(movie_indexable)을 통과한 영화 */
    public function sitemap_rows($days = 60)
    {
        $rows = $this->db->query(
            'SELECT r.movie_cd, COUNT(*) AS rank_days, MAX(r.target_date) AS last_date, MAX(CHAR_LENGTH(TRIM(COALESCE(m.plot, \'\')))) AS plot_len'
            . ' FROM movie_rank r LEFT JOIN movies m ON m.movie_cd = r.movie_cd GROUP BY r.movie_cd HAVING last_date >= ?',
            array(date('Y-m-d', strtotime("-{$days} days")))
        )->result_array();
        return array_values(array_filter($rows, function ($r) { return movie_indexable((int) $r['plot_len'] > 0, $r['rank_days']); }));
    }

    /** 같은 감독(우선) 또는 같은 첫 장르의 영화 (박스오피스에 오른 적 있는 것만, 최근 순위순). 각 행에 by_director(0|1) */
    public function related($info, $code, $n = 6)
    {
        $dir = ! empty($info['directors']) ? '%"' . $info['directors'][0] . '"%' : NULL;
        $gen = ! empty($info['genres']) ? '%"' . $info['genres'][0] . '"%' : NULL;
        if ($dir === NULL && $gen === NULL) return array();
        $where = array(); $bind = array();
        if ($dir !== NULL) { $where[] = 'm.directors LIKE ?'; $bind[] = $dir; }
        if ($gen !== NULL) { $where[] = 'm.genres LIKE ?'; $bind[] = $gen; }
        $order = $dir !== NULL ? '(m.directors LIKE ?) DESC, ' : '';
        $sql = 'SELECT r.movie_cd, MAX(r.name) AS name, MAX(r.target_date) AS last_date, MAX(m.poster) AS poster, MAX(m.genres) AS genres, MAX(m.directors) AS directors'
            . ' FROM movie_rank r JOIN movies m ON m.movie_cd = r.movie_cd WHERE r.movie_cd <> ? AND (' . implode(' OR ', $where) . ')'
            . ' GROUP BY r.movie_cd ORDER BY ' . $order . 'last_date DESC LIMIT ' . (int) $n;
        $params = array_merge(array($code), $bind, $dir !== NULL ? array($dir) : array());
        $rows = $this->db->query($sql, $params)->result_array();
        foreach ($rows as &$r) {
            $r['by_director'] = ($dir !== NULL && ! empty($info['directors']) && strpos((string) $r['directors'], '"' . $info['directors'][0] . '"') !== FALSE) ? 1 : 0;
            $r['genres'] = json_decode($r['genres'], TRUE) ?: array();
        }
        unset($r);
        return $rows;
    }

    /** 같은 달에 개봉해 순위에 오른 영화들의 최종 누적 관객 (많은 순) */
    public function peers($open_dt)
    {
        if (! preg_match('/^\d{4}-\d{2}/', (string) $open_dt)) return array();
        return $this->db->query(
            'SELECT movie_cd, MAX(name) AS name, MAX(audi_acc) AS acc FROM movie_rank WHERE open_dt LIKE ? GROUP BY movie_cd ORDER BY acc DESC',
            array(substr($open_dt, 0, 7) . '-%')
        )->result_array();
    }

    /** 최근 $days 일 중 순위 기록이 없는 날 (최근 날부터). 지난 기록 채우기용 */
    public function missing_dates($days, $before)
    {
        $have = array();
        foreach ($this->db->query('SELECT DISTINCT target_date d FROM movie_rank WHERE target_date >= ?', array(date('Y-m-d', strtotime("-{$days} days"))))->result_array() as $r) $have[$r['d']] = TRUE;
        $out = array();
        for ($i = 1; $i <= $days; $i++) {
            $d = date('Y-m-d', strtotime("{$before} -{$i} days"));
            if ($d < date('Y-m-d', strtotime("-{$days} days"))) break;
            if (! isset($have[$d])) $out[] = $d;
        }
        return $out;
    }

    public function updated_at()
    {
        $r = $this->db->query('SELECT MAX(updated_at) d FROM movies')->row_array();
        return $r ? $r['d'] : NULL;
    }

    public function counts()
    {
        return array(
            'movies' => (int) $this->db->count_all('movies'),
            'rank_days' => (int) $this->db->query('SELECT COUNT(DISTINCT target_date) c FROM movie_rank')->row()->c,
            'latest' => $this->latest_date(),
        );
    }
}
