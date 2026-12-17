<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Category_model extends CI_Model
{
    public function all()
    {
        return $this->db->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('categories')->result_array();
    }

    /** 공개 글 수 포함 */
    public function all_with_counts()
    {
        $now = date('Y-m-d H:i:s');
        return $this->db->query("SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.status = 'published' AND p.published_at <= ?) AS post_count,
            (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS total_count,
            (SELECT COALESCE(SUM(views),0) FROM posts p WHERE p.category_id = c.id) AS views
            FROM categories c ORDER BY c.sort_order ASC, c.id ASC", array($now))->result_array();
    }

    public function by_slug($slug) { return $this->db->get_where('categories', array('slug' => $slug))->row_array(); }

    public function find($id) { return $this->db->get_where('categories', array('id' => (int) $id))->row_array(); }

    public function slug_exists($slug, $except = 0)
    {
        $this->db->where('slug', $slug);
        if ($except) $this->db->where('id !=', (int) $except);
        return $this->db->count_all_results('categories') > 0;
    }

    public function save($id, $data)
    {
        if ($id) { $this->db->update('categories', $data, array('id' => (int) $id)); return (int) $id; }
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('categories', $data);
        return $this->db->insert_id();
    }

    public function post_count($id) { return $this->db->where('category_id', (int) $id)->count_all_results('posts'); }

    public function delete($id) { $this->db->delete('categories', array('id' => (int) $id)); }
}
