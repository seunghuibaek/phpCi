<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 메인 상단 롤링 배너 (운영자가 만든 것). 신년운세 배너는 철에만 Home 컨트롤러가 자동으로 붙입니다. */
class Banner_model extends CI_Model
{
    const MAX = 10;                          // 한꺼번에 돌릴 수 있는 운영자 배너 수
    const TONES = array('sky' => '하늘', 'mint' => '민트', 'lav' => '라벤더', 'peach' => '복숭아', 'rose' => '장미', 'butter' => '버터');
    private $ready = NULL;

    /** 자동 넘김 간격(초): 3~30, 값이 이상하면 6 */
    public static function interval_sec($v)
    {
        $n = (int) $v;
        return $n >= 3 && $n <= 30 ? $n : 6;
    }

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('home_banners');
        return $this->ready;
    }

    /** 지금 보여 줄 배너: 켜져 있고 노출 기간 안인 것 */
    public function active()
    {
        if (! $this->ready()) return array();
        $t = date('Y-m-d');
        return $this->db->where('enabled', 1)->group_start()->where('starts_on IS NULL', NULL, FALSE)->or_where('starts_on <=', $t)->group_end()
            ->group_start()->where('ends_on IS NULL', NULL, FALSE)->or_where('ends_on >=', $t)->group_end()
            ->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->limit(self::MAX)->get('home_banners')->result_array();
    }

    public function all()
    {
        return $this->ready() ? $this->db->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('home_banners')->result_array() : array();
    }

    public function find($id)
    {
        return $this->ready() ? $this->db->get_where('home_banners', array('id' => (int) $id))->row_array() : NULL;
    }

    public function count_all()
    {
        return $this->ready() ? (int) $this->db->count_all('home_banners') : 0;
    }

    public function save($id, $f)
    {
        $now = date('Y-m-d H:i:s');
        if ($id) { $this->db->update('home_banners', $f + array('updated_at' => $now), array('id' => (int) $id)); return (int) $id; }
        $this->db->insert('home_banners', $f + array('created_at' => $now, 'updated_at' => $now));
        return (int) $this->db->insert_id();
    }

    public function set_enabled($id, $on)
    {
        $this->db->update('home_banners', array('enabled' => $on ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s')), array('id' => (int) $id));
    }

    public function delete($id)
    {
        $this->db->delete('home_banners', array('id' => (int) $id));
    }

    /** 이 배너 이미지가 우리가 올린 파일이면 삭제 */
    public static function remove_file($path)
    {
        if (preg_match('#^uploads/banners/[a-f0-9]{16}\.(jpg|png|gif|webp)$#', (string) $path) && is_file(FCPATH . $path)) @unlink(FCPATH . $path);
    }

    /** 화면에 쓸 이미지 주소 (업로드 경로면 사이트 주소로) */
    public static function image_url($path)
    {
        $path = (string) $path;
        if ($path === '') return '';
        return preg_match('#^https://#', $path) ? $path : base_url($path);
    }

    /** 화면에 쓸 링크 주소 (사이트 안 '/경로' 또는 https). 맞지 않으면 빈 글자 */
    public static function link_url($link)
    {
        $link = (string) $link;
        if (preg_match('#^/(?!/)[^\s\\\\]*$#', $link)) return site_url(ltrim($link, '/'));
        return preg_match('#^https://[^\s]+$#', $link) ? $link : '';
    }
}
