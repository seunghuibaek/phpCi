<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 전시 조회 (수집은 libraries/Exhibit_api.php). 소개글 100자 이상 = 사이트 안 상세 페이지, 그보다 짧거나 없으면 카드에서 바로 공식 링크로 보냄 */
class Exhibit_model extends CI_Model
{
    const LIST_COLS = 'seq, title, start_dt, end_dt, place, area, sigungu, price, is_free, url, place_url, img, ov_len';
    const OVERVIEW_MIN = 100;

    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('exhibits');
        return $this->ready;
    }

    private function apply($f)
    {
        $t = today_ymd();
        $this->db->where('hidden', 0)->where('end_dt >=', $t);
        if ($f['state'] === 'ongoing') $this->db->where('start_dt <=', $t);
        elseif ($f['state'] === 'upcoming') $this->db->where('start_dt >', $t);
        if ($f['free']) $this->db->where('is_free', 1);
        if ($f['area'] !== '') $this->db->where('area', $f['area']);
        if ($f['q'] !== '') $this->db->group_start()->like('title', $f['q'])->or_like('place', $f['q'])->group_end();
    }

    public function count($f)
    {
        $this->apply($f);
        return $this->db->count_all_results('exhibits');
    }

    public function search($f, $limit, $offset)
    {
        $this->apply($f);
        $this->db->select(self::LIST_COLS)->from('exhibits');
        if ($f['state'] === 'upcoming') $this->db->order_by('start_dt', 'ASC'); else $this->db->order_by('end_dt', 'ASC');   // 지금 하는 전시는 곧 끝나는 순
        return $this->db->order_by('seq', 'DESC')->limit((int) $limit, (int) $offset)->get()->result_array();
    }

    /** 지역별 개수 (무료만이면 무료 전시 기준) */
    public function areas($free)
    {
        $this->db->where('hidden', 0)->where('end_dt >=', today_ymd())->where('area <>', '');
        if ($free) $this->db->where('is_free', 1);
        $out = array();
        foreach ($this->db->select('area k, COUNT(*) n', FALSE)->from('exhibits')->group_by('area')->order_by('n', 'DESC')->get()->result_array() as $r) $out[$r['k']] = (int) $r['n'];
        return $out;
    }

    public function find($seq)
    {
        return $this->db->get_where('exhibits', array('seq' => (int) $seq, 'hidden' => 0))->row_array() ?: NULL;
    }

    public function nearby($r, $limit = 6)
    {
        $this->db->where('hidden', 0)->where('end_dt >=', today_ymd())->where('seq <>', (int) $r['seq']);
        $this->db->where('area', $r['area']);
        return $this->db->select(self::LIST_COLS)->from('exhibits')->order_by('is_free', 'DESC')->order_by('end_dt', 'ASC')->limit((int) $limit)->get()->result_array();
    }

    public function counts()
    {
        if (! $this->ready()) return array('live' => 0, 'free' => 0, 'with_text' => 0, 'no_detail' => 0);
        $t = $this->db->escape(today_ymd());
        $r = $this->db->query("SELECT COUNT(*) live, SUM(is_free = 1) free, SUM(ov_len >= " . self::OVERVIEW_MIN . ") with_text, SUM(detail_at IS NULL) no_detail FROM exhibits WHERE hidden = 0 AND end_dt >= {$t}")->row_array();
        return array('live' => (int) $r['live'], 'free' => (int) $r['free'], 'with_text' => (int) $r['with_text'], 'no_detail' => (int) $r['no_detail']);
    }

    public function sitemap_rows($limit = 500)
    {
        if (! $this->ready()) return array();
        return $this->db->select('seq, fetched_at')->where('hidden', 0)->where('end_dt >=', today_ymd())->where('ov_len >=', self::OVERVIEW_MIN)->order_by('seq', 'DESC')->limit($limit)->get('exhibits')->result_array();
    }

    /** 사이트 안 상세 페이지가 있는 전시인지 */
    public static function has_page(array $r) { return (int) $r['ov_len'] >= self::OVERVIEW_MIN; }

    /** 카드 링크: array(주소, 새 창 여부). 소개글이 있으면 사이트 안 상세, 없으면 공식 주소(전시 주소 > 장소 주소), 그것도 없으면 NULL */
    public static function link(array $r)
    {
        if (self::has_page($r)) return array(site_url('exhibit/' . (int) $r['seq']), FALSE);
        if ($r['url'] !== '') return array($r['url'], TRUE);
        if ($r['place_url'] !== '') return array($r['place_url'], TRUE);
        return NULL;
    }
}
