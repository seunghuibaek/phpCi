<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Post_model extends CI_Model
{
    const SELECT_LIST = 'p.id, p.title, p.slug, p.description, p.tags, p.cover, p.cover_alt, p.image_credit, p.status, p.published_at, p.updated_at, p.views, p.category_id, c.name AS category_name, c.slug AS category_slug, CHAR_LENGTH(p.content) AS body_len';

    // ---------------------------------------------------------------- 공개 사이트

    private function published_where()
    {
        $this->db->where('p.status', 'published')->where('p.published_at <=', date('Y-m-d H:i:s'));
    }

    public function latest($limit = 3, $category_id = NULL, $offset = 0)
    {
        $this->db->select(self::SELECT_LIST, FALSE)->from('posts p')->join('categories c', 'c.id = p.category_id', 'left');
        $this->published_where();
        if ($category_id) $this->db->where('p.category_id', (int) $category_id);
        return $this->db->order_by('p.published_at', 'DESC')->order_by('p.id', 'DESC')->limit($limit, $offset)->get()->result_array();
    }

    /** 통합 검색: 발행된 매거진 글 중 제목·본문에 검색어가 있는 글 최근순. 반환 array(rows, count) */
    public function search_public($q, $n = 6)
    {
        $this->db->from('posts p');
        $this->published_where();
        $this->db->group_start()->like('p.title', $q)->or_like('p.content', $q)->group_end();
        $cnt = (int) $this->db->count_all_results();
        $this->db->select(self::SELECT_LIST, FALSE)->from('posts p')->join('categories c', 'c.id = p.category_id', 'left');
        $this->published_where();
        $this->db->group_start()->like('p.title', $q)->or_like('p.content', $q)->group_end();
        $rows = $this->db->order_by('p.published_at', 'DESC')->order_by('p.id', 'DESC')->limit((int) $n)->get()->result_array();
        return array('rows' => $rows, 'count' => $cnt);
    }

    /** 시즌 기획: 제목에 키워드 중 하나가 들어 있는 발행 글 최근순 */
    public function match_titles($words, $n = 3)
    {
        $words = array_values(array_filter((array) $words, 'strlen'));
        if (! $words) return array();
        $this->db->select(self::SELECT_LIST, FALSE)->from('posts p')->join('categories c', 'c.id = p.category_id', 'left');
        $this->published_where();
        $this->db->group_start();
        foreach ($words as $i => $w) { if ($i === 0) $this->db->like('p.title', $w); else $this->db->or_like('p.title', $w); }
        $this->db->group_end();
        return $this->db->order_by('p.published_at', 'DESC')->limit((int) $n)->get()->result_array();
    }

    public function count_published($category_id = NULL)
    {
        $this->db->from('posts p');
        $this->published_where();
        if ($category_id) $this->db->where('p.category_id', (int) $category_id);
        return (int) $this->db->count_all_results();
    }

    /** 공개 글 한 건 (본문 포함). 미리보기에서는 $any_status = TRUE */
    public function get_public($slug, $any_status = FALSE)
    {
        $this->db->select('p.*, c.name AS category_name, c.slug AS category_slug', FALSE)->from('posts p')->join('categories c', 'c.id = p.category_id', 'left')->where('p.slug', $slug);
        if (! $any_status) $this->published_where();
        return $this->db->get()->row_array();
    }

    public function neighbors($post)
    {
        $d = $post['published_at'];
        $newer = $this->db->query("SELECT slug, title FROM posts WHERE status='published' AND published_at <= ? AND (published_at > ? OR (published_at = ? AND id > ?)) ORDER BY published_at ASC, id ASC LIMIT 1",
            array(date('Y-m-d H:i:s'), $d, $d, $post['id']))->row_array();
        $older = $this->db->query("SELECT slug, title FROM posts WHERE status='published' AND (published_at < ? OR (published_at = ? AND id < ?)) ORDER BY published_at DESC, id DESC LIMIT 1",
            array($d, $d, $post['id']))->row_array();
        return array($newer, $older);
    }

    /** 같은 카테고리 +2점, 겹치는 태그 1개당 +1점 */
    public function related($post, $n = 3)
    {
        $mine = $this->tag_list($post['tags']);
        $rows = $this->latest(60);
        $scored = array();
        foreach ($rows as $r) {
            if ($r['id'] == $post['id']) continue;
            $score = ($r['category_id'] == $post['category_id'] ? 2 : 0) + count(array_intersect($this->tag_list($r['tags']), $mine));
            if ($score > 0) $scored[] = array($score, $r);
        }
        usort($scored, function ($a, $b) { return $b[0] <=> $a[0]; });
        return array_map(function ($o) { return $o[1]; }, array_slice($scored, 0, $n));
    }

    public function tag_list($tags)
    {
        $out = array();
        foreach (explode(',', (string) $tags) as $t) { $t = trim($t); if ($t !== '') $out[] = $t; }
        return $out;
    }

    public function sitemap_rows()
    {
        return $this->db->select('slug, updated_at, published_at')->from('posts')->where('status', 'published')->where('published_at <=', date('Y-m-d H:i:s'))->order_by('published_at', 'DESC')->limit(2000)->get()->result_array();
    }

    // ---------------------------------------------------------------- 관리자

    public function admin_list($filter, $limit, $offset)
    {
        $this->db->select(self::SELECT_LIST, FALSE)->from('posts p')->join('categories c', 'c.id = p.category_id', 'left');
        $this->apply_filter($filter);
        return $this->db->order_by('p.created_at', 'DESC')->limit($limit, $offset)->get()->result_array();
    }

    public function admin_count($filter)
    {
        $this->db->from('posts p');
        $this->apply_filter($filter);
        return (int) $this->db->count_all_results();
    }

    private function apply_filter($f)
    {
        if (! empty($f['category'])) $this->db->where('p.category_id', (int) $f['category']);
        if (! empty($f['status'])) $this->db->where('p.status', $f['status']);
        if (! empty($f['q'])) $this->db->group_start()->like('p.title', $f['q'])->or_like('p.content', $f['q'])->group_end();
    }

    public function find($id)
    {
        return $this->db->get_where('posts', array('id' => (int) $id))->row_array();
    }

    public function slug_exists($slug, $except_id = 0)
    {
        $this->db->where('slug', $slug);
        if ($except_id) $this->db->where('id !=', (int) $except_id);
        return $this->db->count_all_results('posts') > 0;
    }

    public function save($id, $data)
    {
        $now = date('Y-m-d H:i:s');
        $data['updated_at'] = $now;
        if ($id) {
            $this->db->update('posts', $data, array('id' => (int) $id));
            return (int) $id;
        }
        $data['created_at'] = $now;
        $this->db->insert('posts', $data);
        return $this->db->insert_id();
    }

    public function delete($id)
    {
        $this->db->delete('posts', array('id' => (int) $id));
    }

    public function counts()
    {
        $r = $this->db->query("SELECT COUNT(*) total, SUM(status='published') published, SUM(status='draft') draft, COALESCE(SUM(views),0) views FROM posts")->row_array();
        return array('total' => (int) $r['total'], 'published' => (int) $r['published'], 'draft' => (int) $r['draft'], 'views' => (int) $r['views']);
    }

    public function top_viewed($limit = 5)
    {
        return $this->db->query("SELECT p.id, p.title, p.slug, p.views, c.name AS category_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE p.status = 'published' ORDER BY p.views DESC, p.id DESC LIMIT " . (int) $limit)->result_array();
    }
}
