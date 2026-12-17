<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 내 나들이 코스: 회원이 코스 화면(/course)에서 저장한 것 (member_courses, sql/migrate_courses.sql)
 *  - 정류장 키만 저장하고, 열 때마다 최신 정보로 다시 계산(Course_builder). 목록용으로 저장 당시 장소 이름도 함께 보관.
 *  - 비회원은 저장 없이 주소(링크) 공유만 가능.
 */
class Course_model extends CI_Model
{
    const MAX_PER_MEMBER = 30;

    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('member_courses');
        return $this->ready;
    }

    public function count_of($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->count_all_results('member_courses');
    }

    /** 최근 저장 순. $limit 0 이면 전부 */
    public function list_of($member_id, $limit = 0)
    {
        $this->db->where('member_id', (int) $member_id)->order_by('id', 'DESC');
        if ($limit > 0) $this->db->limit((int) $limit);
        return $this->db->get('member_courses')->result_array();
    }

    /**
     * 저장. 같은 정류장 조합·날짜가 이미 있으면 이름만 갱신.
     * 반환: array(상태, id)  상태: 'new' | 'updated' | 'full'
     */
    public function save($member_id, $title, $stops, $sat_dt, $names)
    {
        $member_id = (int) $member_id;
        $row = $this->db->get_where('member_courses', array('member_id' => $member_id, 'stops' => $stops, 'sat_dt' => $sat_dt))->row_array();
        if ($row) {
            $this->db->update('member_courses', array('title' => $title, 'names' => $names), array('id' => (int) $row['id']));
            return array('updated', (int) $row['id']);
        }
        if ($this->count_of($member_id) >= self::MAX_PER_MEMBER) return array('full', 0);
        $this->db->insert('member_courses', array('member_id' => $member_id, 'title' => $title, 'stops' => $stops, 'sat_dt' => $sat_dt, 'names' => $names, 'created_at' => date('Y-m-d H:i:s')));
        return array('new', (int) $this->db->insert_id());
    }

    /** 내 코스만 삭제 (남의 코스 번호를 보내도 지워지지 않음). 반환: 지웠으면 TRUE */
    public function delete($member_id, $id)
    {
        $this->db->delete('member_courses', array('id' => (int) $id, 'member_id' => (int) $member_id));
        return $this->db->affected_rows() > 0;
    }

    /** 탈퇴 시 정리 (Member_purge) */
    public function delete_by_member($member_id)
    {
        if ($this->ready()) $this->db->delete('member_courses', array('member_id' => (int) $member_id));
    }

    /** 저장된 코스를 다시 여는 주소. 지난 날짜(d)는 빼서 이번 주말 기준으로 열림 */
    public static function url($row)
    {
        $q = array('s' => explode(',', $row['stops']), 't' => $row['title']);
        if ($row['sat_dt'] !== '' && $row['sat_dt'] >= today_ymd()) $q['d'] = $row['sat_dt'];
        return site_url('course') . '?' . http_build_query($q);
    }
}
