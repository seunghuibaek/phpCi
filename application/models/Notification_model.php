<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 사이트 안 알림함. 테이블이 없으면(아직 마이그레이션 전) 모든 메서드가 조용히 아무것도 하지 않음 */
class Notification_model extends CI_Model
{
    const KEEP_DAYS = 90;
    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('notifications');
        return $this->ready;
    }

    public function add($member_id, $type, $message, $url = '')
    {
        if (! $this->ready() || (int) $member_id < 1) return;
        $this->db->insert('notifications', array('member_id' => (int) $member_id, 'type' => $type, 'message' => mb_substr($message, 0, 200),
            'url' => mb_substr($url, 0, 200), 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s')));
    }

    public function unread_count($member_id)
    {
        if (! $this->ready()) return 0;
        return (int) $this->db->where('member_id', (int) $member_id)->where('is_read', 0)->count_all_results('notifications');
    }

    public function lists($member_id, $limit = 50)
    {
        if (! $this->ready()) return array();
        return $this->db->where('member_id', (int) $member_id)->order_by('id', 'DESC')->limit((int) $limit)->get('notifications')->result_array();
    }

    public function find($id, $member_id)
    {
        return $this->ready() ? $this->db->get_where('notifications', array('id' => (int) $id, 'member_id' => (int) $member_id))->row_array() : NULL;
    }

    public function mark_read($id, $member_id)
    {
        if ($this->ready()) $this->db->update('notifications', array('is_read' => 1), array('id' => (int) $id, 'member_id' => (int) $member_id));
    }

    public function mark_all_read($member_id)
    {
        if ($this->ready()) $this->db->update('notifications', array('is_read' => 1), array('member_id' => (int) $member_id, 'is_read' => 0));
    }

    /** 오래된 알림 정리 (알림함을 열 때마다 가볍게) */
    public function purge_old()
    {
        if ($this->ready()) $this->db->where('created_at <', date('Y-m-d H:i:s', time() - self::KEEP_DAYS * 86400))->delete('notifications');
    }

    public function delete_by_member($member_id)
    {
        if ($this->ready()) $this->db->delete('notifications', array('member_id' => (int) $member_id));
    }
}
