<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 문의 메일의 처리 상태·메모(inbox_status)와 보낸 답장 기록(inbox_replies). 테이블은 sql/migrate_inbox.sql */
class Inbox_model extends CI_Model
{
    const STATUS = array('pending' => array('대기', 'draft'), 'done' => array('답변 완료', 'ok'), 'hold' => array('보류', 'info'), 'spam' => array('스팸', 'fail'));
    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('inbox_status') && $this->db->table_exists('inbox_replies');
        return $this->ready;
    }

    /** msg_key 목록 → array(key => 상태 행) */
    public function statuses($keys)
    {
        $keys = array_values(array_filter((array) $keys, function ($k) { return is_string($k) && preg_match('/^[0-9a-f]{40}$/', $k); }));
        if (! $keys || ! $this->ready()) return array();
        $out = array();
        foreach ($this->db->where_in('msg_key', $keys)->get('inbox_status')->result_array() as $r) $out[$r['msg_key']] = $r;
        return $out;
    }

    public function status($key)
    {
        $s = $this->statuses(array($key));
        return isset($s[$key]) ? $s[$key] : NULL;
    }

    /** 상태·메모 저장 ($memo 가 NULL 이면 메모는 그대로). $msg 는 Mail_inbox::message() 결과 */
    public function save_status($msg, $status, $memo, $admin_id)
    {
        if (! $this->ready() || ! isset(self::STATUS[$status])) return FALSE;
        $ts = $msg['date'] !== '' ? strtotime($msg['date']) : FALSE;
        $row = array(
            'msg_key' => $msg['key'],
            'message_id' => mb_substr($msg['message_id'], 0, 500),
            'mail_from' => mb_substr($msg['from'], 0, 255),
            'subject' => mb_substr($msg['subject'], 0, 255),
            'received_at' => $ts ? date('Y-m-d H:i:s', $ts) : NULL,
            'status' => $status,
            'admin_id' => $admin_id ? (int) $admin_id : NULL,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($memo !== NULL) $row['memo'] = mb_substr((string) $memo, 0, 5000);
        $cols = array_keys($row);
        $upd = array();
        foreach ($cols as $c) if ($c !== 'msg_key') $upd[] = '`' . $c . '` = VALUES(`' . $c . '`)';
        $sql = 'INSERT INTO inbox_status (`' . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $upd);
        return (bool) $this->db->query($sql, array_values($row));
    }

    public function add_reply($row)
    {
        if (! $this->ready()) return FALSE;
        $row['created_at'] = date('Y-m-d H:i:s');
        return $this->db->insert('inbox_replies', $row);
    }

    public function replies($key)
    {
        if (! $this->ready()) return array();
        return $this->db->select('r.*, a.username')->from('inbox_replies r')->join('admins a', 'a.id = r.admin_id', 'left')
            ->where('r.msg_key', $key)->order_by('r.id', 'ASC')->get()->result_array();
    }

    /** 목록 표시용: 메일별 보낸(성공) 답장 수. $keys 는 msg_key 목록 */
    public function reply_counts($keys)
    {
        $keys = array_values(array_filter((array) $keys, function ($k) { return is_string($k) && preg_match('/^[0-9a-f]{40}$/', $k); }));
        if (! $this->ready() || ! $keys) return array();
        $out = array();
        foreach ($this->db->select('msg_key, COUNT(*) AS n', FALSE)->where_in('msg_key', $keys)->where('result', 'sent')->group_by('msg_key')->get('inbox_replies')->result_array() as $r) $out[$r['msg_key']] = (int) $r['n'];
        return $out;
    }

    /** 보낸 답장 전체 (최근순). 원래 메일의 보낸 사람·제목은 inbox_status 에서 */
    public function sent_list($limit, $offset = 0)
    {
        if (! $this->ready()) return array();
        return $this->db->select('r.*, a.username, s.mail_from AS orig_from, s.subject AS orig_subject')->from('inbox_replies r')
            ->join('admins a', 'a.id = r.admin_id', 'left')->join('inbox_status s', 's.msg_key = r.msg_key', 'left')
            ->order_by('r.id', 'DESC')->limit((int) $limit, (int) $offset)->get()->result_array();
    }

    public function sent_count()
    {
        if (! $this->ready()) return array('all' => 0, 'failed' => 0);
        return array('all' => (int) $this->db->count_all('inbox_replies'), 'failed' => (int) $this->db->where('result', 'failed')->count_all_results('inbox_replies'));
    }

    /** msg_key 의 Message-ID (원래 메일 찾기용) */
    public function message_id($key)
    {
        if (! $this->ready() || ! preg_match('/^[0-9a-f]{40}$/', (string) $key)) return '';
        $r = $this->db->select('message_id')->get_where('inbox_status', array('msg_key' => $key))->row_array();
        return $r ? (string) $r['message_id'] : '';
    }

    /** 상태별 개수 (DB 에 기록된 메일만) */
    public function counts()
    {
        $out = array_fill_keys(array_keys(self::STATUS), 0);
        if (! $this->ready()) return $out;
        foreach ($this->db->query('SELECT status, COUNT(*) c FROM inbox_status GROUP BY status')->result_array() as $r) {
            if (isset($out[$r['status']])) $out[$r['status']] = (int) $r['c'];
        }
        return $out;
    }
}
