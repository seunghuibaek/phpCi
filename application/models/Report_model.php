<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Report_model extends CI_Model
{
    const AUTO_HIDE_AT = 3;     // 서로 다른 회원 이 수만큼 신고하면 자동 숨김
    const DAILY_LIMIT = 20;     // 한 회원이 하루에 할 수 있는 신고 수

    /** 화면에 보여 줄 신고 사유 (키 => 이름) */
    public static function reasons()
    {
        return array('spam' => '광고·스팸', 'abuse' => '욕설·비방', 'adult' => '음란·불쾌한 내용', 'privacy' => '개인정보 노출', 'etc' => '기타');
    }

    /** @return string 'ok' | 'dup'(이미 신고함) */
    public function add($type, $target_id, $reporter_id, $reason, $detail)
    {
        $exists = $this->db->where(array('target_type' => $type, 'target_id' => (int) $target_id, 'reporter_id' => (int) $reporter_id))->count_all_results('reports');
        if ($exists) return 'dup';
        $this->db->insert('reports', array(
            'target_type' => $type, 'target_id' => (int) $target_id, 'reporter_id' => (int) $reporter_id,
            'reason' => $reason, 'detail' => $detail, 'status' => 'open', 'created_at' => date('Y-m-d H:i:s'),
        ));
        return 'ok';
    }

    /** 이 대상을 신고한 서로 다른 회원 수 (처리 완료된 신고는 제외) */
    public function open_reporters($type, $target_id)
    {
        return (int) $this->db->where(array('target_type' => $type, 'target_id' => (int) $target_id, 'status' => 'open'))->count_all_results('reports');
    }

    public function count_today($reporter_id)
    {
        return (int) $this->db->where('reporter_id', (int) $reporter_id)->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('reports');
    }

    /** 처리 대기 중인 신고를 대상별로 묶어서 (신고 많은 순) */
    public function open_groups($limit = 100)
    {
        return $this->db->query(
            "SELECT target_type, target_id, COUNT(*) AS n, MAX(created_at) AS last_at, GROUP_CONCAT(reason ORDER BY id SEPARATOR ',') AS reasons
             FROM reports WHERE status = 'open' GROUP BY target_type, target_id ORDER BY n DESC, last_at DESC LIMIT " . (int) $limit
        )->result_array();
    }

    public function details_for($type, $target_id)
    {
        return $this->db->select('reason, detail, created_at')->where(array('target_type' => $type, 'target_id' => (int) $target_id, 'status' => 'open'))
            ->order_by('id', 'ASC')->limit(10)->get('reports')->result_array();
    }

    public function resolve($type, $target_id)
    {
        $this->db->update('reports', array('status' => 'done'), array('target_type' => $type, 'target_id' => (int) $target_id));
    }

    public function open_count()
    {
        return (int) $this->db->where('status', 'open')->group_by(array('target_type', 'target_id'))->count_all_results('reports');
    }

    /** 회원 탈퇴: 이 회원이 한 신고 삭제 */
    public function delete_by_reporter($member_id)
    {
        $this->db->delete('reports', array('reporter_id' => (int) $member_id));
    }
}
