<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 쪽지 (messages, message_blocks — sql/migrate_messages.sql). sender_id 0 = 운영자.
 *  - 삭제는 보낸 쪽·받은 쪽 따로 (둘 다 지우면 행 삭제)
 *  - 운영이 차단한 회원이 보낸 쪽지는 글·댓글처럼 받은 쪽지함에서 숨김
 */
class Message_model extends CI_Model
{
    const BODY_MAX = 1000;
    const GAP = 10;        // 연속 발송 최소 간격(초)
    const DAILY = 30;      // 회원 하루 발송 상한
    const PER_PAGE = 20;
    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('messages') && $this->db->table_exists('message_blocks');
        return $this->ready;
    }

    private function inbox_where()
    {
        return " FROM messages x LEFT JOIN members m ON m.id = x.sender_id WHERE x.receiver_id = ? AND x.receiver_del = 0 AND (x.sender_id = 0 OR m.status = 'active')";
    }

    public function unread_count($mid)
    {
        if (! $this->ready()) return 0;
        return (int) $this->db->query('SELECT COUNT(*) c' . $this->inbox_where() . ' AND x.read_at IS NULL', array((int) $mid))->row()->c;
    }

    /** $box: in(받은) | out(보낸) */
    public function total($mid, $box)
    {
        $sql = $box === 'out' ? ' FROM messages x WHERE x.sender_id = ? AND x.sender_del = 0' : $this->inbox_where();
        return (int) $this->db->query('SELECT COUNT(*) c' . $sql, array((int) $mid))->row()->c;
    }

    /** 목록. nickname 은 상대방 닉네임 (운영자가 보낸 것은 NULL) */
    public function lists($mid, $box, $page = 1)
    {
        $sql = $box === 'out' ? ' FROM messages x LEFT JOIN members m ON m.id = x.receiver_id WHERE x.sender_id = ? AND x.sender_del = 0' : $this->inbox_where();
        return $this->db->query('SELECT x.*, m.nickname' . $sql . ' ORDER BY x.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . ((max(1, (int) $page) - 1) * self::PER_PAGE),
            array((int) $mid))->result_array();
    }

    /** 내가 보냈거나 받은(지우지 않은) 쪽지 1건. 아니면 NULL */
    public function find($id, $mid)
    {
        return $this->db->query(
            'SELECT x.*, s.nickname AS sender_nick, s.status AS sender_status, r.nickname AS receiver_nick, r.status AS receiver_status'
            . ' FROM messages x LEFT JOIN members s ON s.id = x.sender_id LEFT JOIN members r ON r.id = x.receiver_id'
            . " WHERE x.id = ? AND ((x.receiver_id = ? AND x.receiver_del = 0 AND (x.sender_id = 0 OR s.status = 'active')) OR (x.sender_id = ? AND x.sender_del = 0))",
            array((int) $id, (int) $mid, (int) $mid))->row_array();
    }

    public function mark_read($id, $mid)
    {
        $this->db->where('read_at IS NULL', NULL, FALSE)->update('messages', array('read_at' => date('Y-m-d H:i:s')), array('id' => (int) $id, 'receiver_id' => (int) $mid));
    }

    public function send($sender_id, $receiver_id, $body)
    {
        $this->db->insert('messages', array('sender_id' => (int) $sender_id, 'receiver_id' => (int) $receiver_id,
            'body' => mb_substr($body, 0, self::BODY_MAX), 'created_at' => date('Y-m-d H:i:s')));
    }

    public function seconds_since_last($mid)
    {
        $r = $this->db->query('SELECT MAX(created_at) t FROM messages WHERE sender_id = ?', array((int) $mid))->row();
        return $r && $r->t ? time() - strtotime($r->t) : PHP_INT_MAX;
    }

    public function sent_today($mid)
    {
        return (int) $this->db->query('SELECT COUNT(*) c FROM messages WHERE sender_id = ? AND created_at >= ?', array((int) $mid, date('Y-m-d 00:00:00')))->row()->c;
    }

    /** 내 쪽지함에서만 지움 */
    public function remove($id, $mid)
    {
        $id = (int) $id; $mid = (int) $mid;
        $this->db->update('messages', array('receiver_del' => 1), array('id' => $id, 'receiver_id' => $mid));
        $this->db->update('messages', array('sender_del' => 1), array('id' => $id, 'sender_id' => $mid));
        $this->db->delete('messages', array('id' => $id, 'sender_del' => 1, 'receiver_del' => 1));
    }

    // ------------------------------------------------------------ 차단
    public function is_blocked($mid, $other)
    {
        return $this->db->where('member_id', (int) $mid)->where('blocked_id', (int) $other)->count_all_results('message_blocks') > 0;
    }

    public function block($mid, $other)
    {
        $this->db->query('INSERT IGNORE INTO message_blocks (member_id, blocked_id, created_at) VALUES (?, ?, ?)', array((int) $mid, (int) $other, date('Y-m-d H:i:s')));
    }

    public function unblock($mid, $other)
    {
        $this->db->delete('message_blocks', array('member_id' => (int) $mid, 'blocked_id' => (int) $other));
    }

    public function blocked_list($mid)
    {
        return $this->db->query('SELECT b.blocked_id, m.nickname FROM message_blocks b JOIN members m ON m.id = b.blocked_id WHERE b.member_id = ? ORDER BY b.created_at DESC',
            array((int) $mid))->result_array();
    }

    // ------------------------------------------------------------ 관리자 / 탈퇴
    public function admin_total()
    {
        return (int) $this->db->where('sender_id', 0)->count_all_results('messages');
    }

    /** 운영자가 보낸 쪽지 (회원이 자기 쪽지함에서 지워도 기록은 남음) */
    public function admin_sent($page = 1)
    {
        return $this->db->query('SELECT x.*, m.nickname FROM messages x LEFT JOIN members m ON m.id = x.receiver_id WHERE x.sender_id = 0 ORDER BY x.id DESC LIMIT '
            . self::PER_PAGE . ' OFFSET ' . ((max(1, (int) $page) - 1) * self::PER_PAGE))->result_array();
    }

    public function delete_by_member($mid)
    {
        $mid = (int) $mid;
        if (! $this->ready() || $mid < 1) return;
        $this->db->where('sender_id', $mid)->or_where('receiver_id', $mid)->delete('messages');
        $this->db->where('member_id', $mid)->or_where('blocked_id', $mid)->delete('message_blocks');
    }
}
