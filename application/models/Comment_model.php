<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Comment_model extends CI_Model
{
    const MAX_LEN = 500;          // 댓글 글자 수
    const MIN_GAP_SECONDS = 10;   // 같은 회원의 연속 댓글 최소 간격
    const DAILY_LIMIT = 50;       // 하루 댓글 수

    /** 보이는 댓글만(숨김·차단·탈퇴 회원 제외), 오래된 순 */
    public function list_for_diary($diary_id, $limit = 300)
    {
        return $this->db->select('c.*, m.nickname, ' . member_icon_col(), FALSE)->from('diary_comments c')->join('members m', 'm.id = c.member_id')
            ->where('c.diary_id', (int) $diary_id)->where('c.hidden', 0)->where('m.status', 'active')
            ->order_by('c.created_at', 'ASC')->order_by('c.id', 'ASC')->limit((int) $limit)->get()->result_array();
    }

    /** 댓글 + 소속 이야기 정보 */
    public function find($id)
    {
        return $this->db->select('c.*, m.nickname, d.member_id AS diary_owner, d.visibility AS diary_visibility, d.hidden AS diary_hidden', FALSE)
            ->from('diary_comments c')->join('diaries d', 'd.id = c.diary_id')->join('members m', 'm.id = c.member_id')
            ->where('c.id', (int) $id)->get()->row_array();
    }

    public function add($diary_id, $member_id, $body, $filtered)
    {
        $this->db->insert('diary_comments', array(
            'diary_id' => (int) $diary_id, 'member_id' => (int) $member_id, 'body' => $body,
            'filtered' => $filtered ? 1 : 0, 'hidden' => 0, 'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->db->insert_id();
    }

    public function delete($id)
    {
        $this->db->delete('diary_comments', array('id' => (int) $id));
        $this->db->delete('reports', array('target_type' => 'comment', 'target_id' => (int) $id));
    }

    public function set_hidden($id, $hidden, $reason = NULL)
    {
        $this->db->update('diary_comments', array('hidden' => $hidden ? 1 : 0, 'hidden_reason' => $hidden ? $reason : NULL), array('id' => (int) $id));
    }

    /** 이 회원이 마지막으로 댓글을 쓴 후 지난 초 (없으면 큰 수) */
    public function seconds_since_last($member_id)
    {
        $r = $this->db->select('created_at')->where('member_id', (int) $member_id)->order_by('id', 'DESC')->limit(1)->get('diary_comments')->row_array();
        return $r ? max(0, time() - strtotime($r['created_at'])) : 999999;
    }

    public function count_today($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('diary_comments');
    }

    /** 회원 탈퇴: 이 회원이 쓴 댓글 삭제 */
    public function delete_by_member($member_id)
    {
        $ids = array_column($this->db->select('id')->get_where('diary_comments', array('member_id' => (int) $member_id))->result_array(), 'id');
        $this->db->delete('diary_comments', array('member_id' => (int) $member_id));
        if ($ids) $this->db->where('target_type', 'comment')->where_in('target_id', $ids)->delete('reports');
    }

    /** 이야기 삭제 시 그 글의 댓글과 댓글 신고 정리 */
    public function delete_for_diary($diary_id)
    {
        $ids = array_column($this->db->select('id')->get_where('diary_comments', array('diary_id' => (int) $diary_id))->result_array(), 'id');
        $this->db->delete('diary_comments', array('diary_id' => (int) $diary_id));
        if ($ids) $this->db->where('target_type', 'comment')->where_in('target_id', $ids)->delete('reports');
        $this->db->delete('reports', array('target_type' => 'diary', 'target_id' => (int) $diary_id));
    }
}
