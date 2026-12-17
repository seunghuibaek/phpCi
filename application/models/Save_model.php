<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 찜한 일정: 회원이 공연·축제 상세에서 찜한 것 (member_saves, sql/migrate_saves.sql)
 *  - 마이페이지 > 찜한 일정(/mypage/saved)에서 진행 중 / 시작 전 / 끝남으로 나눠 보여 줌
 *  - 하루 한 번(Updater::daily_alerts) 마지막 날·3일 전·시작 전날에 알림함으로 알림
 */
class Save_model extends CI_Model
{
    const MAX_PER_MEMBER = 300;
    const TYPES = array('show', 'festival');

    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('member_saves');
        return $this->ready;
    }

    public function is_saved($member_id, $type, $id)
    {
        return $this->db->where(array('member_id' => (int) $member_id, 'ref_type' => (string) $type, 'ref_id' => (string) $id))
            ->count_all_results('member_saves') > 0;
    }

    /** 찜 ↔ 해제. 반환: TRUE(찜함) / FALSE(해제) / NULL(한도 초과) */
    public function toggle($member_id, $type, $id)
    {
        $w = array('member_id' => (int) $member_id, 'ref_type' => (string) $type, 'ref_id' => (string) $id);
        if ($this->db->where($w)->count_all_results('member_saves') > 0) {
            $this->db->delete('member_saves', $w);
            return FALSE;
        }
        if ($this->db->where('member_id', (int) $member_id)->count_all_results('member_saves') >= self::MAX_PER_MEMBER) return NULL;
        $this->db->query('INSERT IGNORE INTO member_saves (member_id, ref_type, ref_id, created_at) VALUES (?, ?, ?, ?)',
            array((int) $member_id, (string) $type, (string) $id, date('Y-m-d H:i:s')));
        return TRUE;
    }

    /**
     * 내 찜 목록 (공연·축제 정보를 붙여서, 숨김·정리된 것은 빠짐).
     * 반환: array('ongoing' => 곧 끝나는 순, 'upcoming' => 곧 시작하는 순, 'ended' => 최근 끝난 순), 각 항목 array(type, row)
     */
    public function items($member_id)
    {
        $out = array('ongoing' => array(), 'upcoming' => array(), 'ended' => array());
        if (! $this->ready()) return $out;
        $ids = array('show' => array(), 'festival' => array());
        foreach ($this->db->select('ref_type, ref_id')->where('member_id', (int) $member_id)->get('member_saves')->result_array() as $s) {
            if (isset($ids[$s['ref_type']])) $ids[$s['ref_type']][] = $s['ref_id'];
        }
        $rows = array();
        if ($ids['show'] && $this->db->table_exists('shows')) {
            $this->load->model('show_model');
            foreach (array_chunk($ids['show'], 200) as $chunk) {
                foreach ($this->db->select(Show_model::LIST_COLS)->where('hidden', 0)->where_in('show_id', $chunk)->get('shows')->result_array() as $r) $rows[] = array('type' => 'show', 'row' => $r);
            }
        }
        if ($ids['festival']) {
            $this->load->model('place_model');
            foreach (array_chunk($ids['festival'], 200) as $chunk) {
                foreach ($this->db->select(Place_model::COLS)->where('kind', 'festival')->where('hidden', 0)->where_in('contentid', $chunk)->get('places')->result_array() as $r) $rows[] = array('type' => 'festival', 'row' => $r);
            }
        }
        $today = today_ymd();
        foreach ($rows as $it) {
            $r = $it['row'];
            $out[$r['end_dt'] < $today ? 'ended' : ($r['start_dt'] > $today ? 'upcoming' : 'ongoing')][] = $it;
        }
        usort($out['ongoing'], function ($a, $b) { return strcmp($a['row']['end_dt'], $b['row']['end_dt']); });
        usort($out['upcoming'], function ($a, $b) { return strcmp($a['row']['start_dt'], $b['row']['start_dt']); });
        usort($out['ended'], function ($a, $b) { return strcmp($b['row']['end_dt'], $a['row']['end_dt']); });
        return $out;
    }

    /** 끝났거나 숨김·정리되어 정보가 없어진 찜을 지움. 반환: 지운 수 */
    public function clear_ended($member_id)
    {
        if (! $this->ready()) return 0;
        $today = today_ymd();
        $n = 0;
        if ($this->db->table_exists('shows')) {
            $this->db->query("DELETE sv FROM member_saves sv LEFT JOIN shows s ON s.show_id = sv.ref_id
                WHERE sv.member_id = ? AND sv.ref_type = 'show' AND (s.show_id IS NULL OR s.end_dt < ? OR s.hidden = 1)", array((int) $member_id, $today));
            $n += $this->db->affected_rows();
        }
        $this->db->query("DELETE sv FROM member_saves sv LEFT JOIN places p ON p.contentid = sv.ref_id AND p.kind = 'festival'
            WHERE sv.member_id = ? AND sv.ref_type = 'festival' AND (p.contentid IS NULL OR p.end_dt < ? OR p.hidden = 1)", array((int) $member_id, $today));
        return $n + $this->db->affected_rows();
    }

    public function delete_by_member($member_id)
    {
        if ($this->ready()) $this->db->delete('member_saves', array('member_id' => (int) $member_id));
    }

    /**
     * 하루 한 번: 찜한 공연·축제가 오늘 마지막 날 / 3일 뒤 끝남 / 내일 시작이면 알림함에 알림. 반환: 보낸 수
     * (같은 날 두 번 부르지 않는 것은 Updater::daily_alerts 가 맡음)
     */
    public function send_alerts()
    {
        $this->load->model('notification_model');
        if (! $this->ready() || ! $this->notification_model->ready()) return 0;
        $t0 = today_ymd();
        $t1 = date('Ymd', strtotime('+1 day'));
        $t3 = date('Ymd', strtotime('+3 days'));
        $sets = array();
        if ($this->db->table_exists('shows')) {
            $sets['show'] = $this->db->query("SELECT sv.member_id, s.show_id AS id, s.title, s.start_dt, s.end_dt FROM member_saves sv
                JOIN shows s ON s.show_id = sv.ref_id JOIN members m ON m.id = sv.member_id AND m.status = 'active'
                WHERE sv.ref_type = 'show' AND s.hidden = 0 AND (s.end_dt IN (?, ?) OR s.start_dt = ?)", array($t0, $t3, $t1))->result_array();
        }
        $sets['festival'] = $this->db->query("SELECT sv.member_id, p.contentid AS id, p.title, p.start_dt, p.end_dt FROM member_saves sv
            JOIN places p ON p.contentid = sv.ref_id AND p.kind = 'festival' JOIN members m ON m.id = sv.member_id AND m.status = 'active'
            WHERE sv.ref_type = 'festival' AND p.hidden = 0 AND (p.end_dt IN (?, ?) OR p.start_dt = ?)", array($t0, $t3, $t1))->result_array();
        $n = 0;
        foreach ($sets as $type => $rows) {
            $what = $type === 'show' ? '공연' : '축제';
            foreach ($rows as $r) {
                $title = '「' . mb_strimwidth($r['title'], 0, 60, '…', 'UTF-8') . '」';
                if ($r['end_dt'] === $t0) $msg = "⭐ 찜한 {$what} {$title} 오늘이 마지막 날이에요.";
                elseif ($r['end_dt'] === $t3) $msg = "⭐ 찜한 {$what} {$title} 3일 뒤(" . (int) substr($t3, 4, 2) . '월 ' . (int) substr($t3, 6, 2) . '일)에 끝나요.';
                elseif ($r['start_dt'] === $t1) $msg = "⭐ 찜한 {$what} {$title} 내일 시작해요.";
                else continue;
                $this->notification_model->add($r['member_id'], 'saved', $msg, $type === 'show' ? 'show/' . $r['id'] : 'travel/festival/' . $r['id']);
                $n++;
            }
        }
        return $n;
    }
}
