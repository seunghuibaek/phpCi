<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 웹 푸시 구독 (push_subs, sql/migrate_push.sql) */
class Push_model extends CI_Model
{
    const MAX_SUBS = 100000;   // 터무니없이 많은 구독이 들어오는 것을 막는 상한

    public function ready() { return $this->db->table_exists('push_subs'); }

    public function add($endpoint, $sign)
    {
        if ((int) $this->db->count_all('push_subs') >= self::MAX_SUBS) return FALSE;
        $this->db->query('INSERT INTO push_subs (endpoint_hash, endpoint, sign, created_at) VALUES (?, ?, ?, NOW())'
            . ' ON DUPLICATE KEY UPDATE sign = VALUES(sign), fails = 0', array(hash('sha256', $endpoint), $endpoint, $sign));
        return TRUE;
    }

    public function remove($endpoint)
    {
        $this->db->delete('push_subs', array('endpoint_hash' => hash('sha256', $endpoint)));
    }

    public function find($endpoint)
    {
        return $this->db->get_where('push_subs', array('endpoint_hash' => hash('sha256', $endpoint)))->row_array();
    }

    public function count() { return (int) $this->db->count_all('push_subs'); }

    /** 오늘 아직 보내지 않은 구독 (최대 $limit 개) */
    public function due($limit = 2000)
    {
        return $this->db->select('id, endpoint, sign')->from('push_subs')->group_start()->where('last_sent_at IS NULL', NULL, FALSE)
            ->or_where('last_sent_at <', date('Y-m-d 00:00:00'))->group_end()->limit((int) $limit)->get()->result_array();
    }

    /** 발송 결과 반영: 201 이면 보낸 시각 기록, 만료(404·410)는 삭제, 그 밖의 실패는 3번째에 삭제 */
    public function record($results)
    {
        $ok = 0; $gone = 0; $fail = 0;
        foreach ($results as $id => $code) {
            if ($code >= 200 && $code < 300) { $this->db->query('UPDATE push_subs SET last_sent_at = NOW(), fails = 0 WHERE id = ?', array($id)); $ok++; }
            elseif ($code === 404 || $code === 410) { $this->db->delete('push_subs', array('id' => $id)); $gone++; }
            else {
                $this->db->query('UPDATE push_subs SET fails = fails + 1 WHERE id = ?', array($id)); $fail++;
                $this->db->query('DELETE FROM push_subs WHERE id = ? AND fails >= 3', array($id));
            }
        }
        return array('ok' => $ok, 'gone' => $gone, 'fail' => $fail);
    }
}
