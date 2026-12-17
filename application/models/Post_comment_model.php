<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 매거진(/stories) 글 댓글: post_comments (sql/migrate_post_comments.sql). 글자 수·간격·하루 한도는 Board_model 의 COMMENT_* 를 같이 씀 */
class Post_comment_model extends CI_Model
{
    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('post_comments');
        return $this->ready;
    }

    /** 보이는 댓글만(숨김·차단·탈퇴 회원 제외), 오래된 순 */
    public function list_for_post($post_id, $limit = 300)
    {
        return $this->db->select('c.*, m.nickname, ' . member_icon_col(), FALSE)->from('post_comments c')->join('members m', 'm.id = c.member_id')
            ->where('c.post_id', (int) $post_id)->where('c.hidden', 0)->where('m.status', 'active')
            ->order_by('c.id', 'ASC')->limit((int) $limit)->get()->result_array();
    }

    /** 댓글 + 작성자 + 소속 글 정보 */
    public function find($id)
    {
        if (! $this->ready()) return NULL;
        return $this->db->select('c.*, m.nickname, m.status AS member_status, p.slug, p.title AS post_title, p.status AS post_status, p.published_at', FALSE)
            ->from('post_comments c')->join('posts p', 'p.id = c.post_id')->join('members m', 'm.id = c.member_id')
            ->where('c.id', (int) $id)->get()->row_array();
    }

    /** 관리자 화면용: 최근 댓글 또는 숨긴 댓글 */
    public function admin_list($hidden_only = FALSE, $limit = 30)
    {
        if (! $this->ready()) return array();
        $this->db->select('c.id, c.body, c.hidden, c.hidden_reason, c.created_at, m.nickname, p.slug, p.title AS post_title', FALSE)
            ->from('post_comments c')->join('posts p', 'p.id = c.post_id')->join('members m', 'm.id = c.member_id');
        if ($hidden_only) $this->db->where('c.hidden', 1);
        return $this->db->order_by('c.id', 'DESC')->limit((int) $limit)->get()->result_array();
    }

    public function add($post_id, $member_id, $body, $filtered)
    {
        $this->db->insert('post_comments', array('post_id' => (int) $post_id, 'member_id' => (int) $member_id, 'body' => $body,
            'filtered' => $filtered ? 1 : 0, 'hidden' => 0, 'created_at' => date('Y-m-d H:i:s')));
        return (int) $this->db->insert_id();
    }

    public function delete($id)
    {
        if (! $this->ready()) return;
        $this->db->delete('post_comments', array('id' => (int) $id));
        $this->db->delete('reports', array('target_type' => 'pcomment', 'target_id' => (int) $id));
    }

    public function set_hidden($id, $hidden, $reason = NULL)
    {
        if (! $this->ready()) return;
        $this->db->update('post_comments', array('hidden' => $hidden ? 1 : 0, 'hidden_reason' => $hidden ? $reason : NULL), array('id' => (int) $id));
    }

    /** 이 회원이 마지막으로 댓글을 쓴 후 지난 초 (없으면 큰 수) */
    public function seconds_since_last($member_id)
    {
        $r = $this->db->select('created_at')->where('member_id', (int) $member_id)->order_by('id', 'DESC')->limit(1)->get('post_comments')->row_array();
        return $r ? max(0, time() - strtotime($r['created_at'])) : 999999;
    }

    public function count_today($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('post_comments');
    }

    /** 회원 탈퇴: 이 회원이 쓴 댓글 삭제 */
    public function delete_by_member($member_id)
    {
        $this->delete_where(array('member_id' => (int) $member_id));
    }

    /** 글 삭제 시 그 글의 댓글과 댓글 신고 정리 */
    public function delete_for_post($post_id)
    {
        $this->delete_where(array('post_id' => (int) $post_id));
    }

    private function delete_where($where)
    {
        if (! $this->ready()) return;
        $ids = array_column($this->db->select('id')->get_where('post_comments', $where)->result_array(), 'id');
        if (! $ids) return;
        $this->db->delete('post_comments', $where);
        $this->db->where('target_type', 'pcomment')->where_in('target_id', $ids)->delete('reports');
    }
}
