<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 마이페이지 '내 활동': 내가 쓴 글·댓글, 참여 모임, 오늘이야기를 한곳에서 모아 봄 (읽기 전용) */
class Activity_model extends CI_Model
{
    const PER_PAGE = 20;

    private function board_ready()
    {
        static $r = NULL;
        if ($r === NULL) $r = $this->db->table_exists('board_posts') && $this->db->table_exists('board_comments');
        return $r;
    }

    private function meetup_ready()
    {
        static $r = NULL;
        if ($r === NULL) $r = $this->db->table_exists('meetups') && $this->db->table_exists('meetup_members');
        return $r;
    }

    private function magazine_ready()
    {
        static $r = NULL;
        if ($r === NULL) $r = $this->db->table_exists('post_comments');
        return $r;
    }

    /** 탭 위에 보여 줄 개수 */
    public function counts($mid)
    {
        $mid = (int) $mid;
        $c = array('posts' => 0, 'comments' => 0, 'meetups' => 0, 'stories' => 0);
        if ($this->board_ready()) {
            $c['posts'] = (int) $this->db->where('member_id', $mid)->count_all_results('board_posts');
            $c['comments'] = (int) $this->db->where('member_id', $mid)->count_all_results('board_comments');
        }
        $c['stories'] = (int) $this->db->where('member_id', $mid)->count_all_results('diaries');
        $c['comments'] += (int) $this->db->where('member_id', $mid)->count_all_results('diary_comments');
        if ($this->magazine_ready()) $c['comments'] += (int) $this->db->where('member_id', $mid)->count_all_results('post_comments');
        if ($this->meetup_ready()) {
            $c['meetups'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM (SELECT post_id FROM meetup_members WHERE member_id = ? AND status IN ('joined','pending') UNION SELECT p.id FROM board_posts p JOIN meetups mt ON mt.post_id = p.id WHERE p.member_id = ?) x", array($mid, $mid))->row_array()['n'];
        }
        return $c;
    }

    /** 내가 쓴 게시판 글 (숨김 글 포함) */
    public function posts($mid, $page)
    {
        if (! $this->board_ready()) return array();
        return $this->db->query("SELECT p.id, p.board, p.title, p.hidden, p.pinned, p.created_at, p.views,
            (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id AND c.hidden = 0) AS comment_count
            FROM board_posts p WHERE p.member_id = ? ORDER BY p.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (max(1, (int) $page) - 1) * self::PER_PAGE, array((int) $mid))->result_array();
    }

    /** 내가 쓴 댓글: 게시판 + 오늘이야기 + 매거진, 최신순. 매거진의 board 칸은 글 주소(slug), 공개가 아니면 빈 값 */
    public function comments($mid, $page)
    {
        $mid = (int) $mid;
        $parts = array(); $args = array();
        if ($this->board_ready()) {
            $parts[] = "SELECT 'board' AS src, c.id, c.body, c.created_at, c.hidden, p.id AS target_id, p.title AS target_title, p.board AS board FROM board_comments c JOIN board_posts p ON p.id = c.post_id WHERE c.member_id = ?";
            $args[] = $mid;
        }
        $parts[] = "SELECT 'diary' AS src, c.id, c.body, c.created_at, c.hidden, d.id AS target_id, d.title AS target_title, '' AS board FROM diary_comments c JOIN diaries d ON d.id = c.diary_id WHERE c.member_id = ?";
        $args[] = $mid;
        if ($this->magazine_ready()) {
            $parts[] = "SELECT 'magazine' AS src, c.id, c.body, c.created_at, c.hidden, p.id AS target_id, p.title AS target_title, IF(p.status = 'published' AND p.published_at <= ?, p.slug, '') AS board FROM post_comments c JOIN posts p ON p.id = c.post_id WHERE c.member_id = ?";
            array_push($args, date('Y-m-d H:i:s'), $mid);
        }
        return $this->db->query(implode(' UNION ALL ', $parts) . ' ORDER BY created_at DESC, id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (max(1, (int) $page) - 1) * self::PER_PAGE, $args)->result_array();
    }

    /** 내가 쓴 오늘이야기 (공개/나만 보기 모두) */
    public function stories($mid, $page)
    {
        return $this->db->query('SELECT id, title, diary_date, visibility, hidden, created_at FROM diaries WHERE member_id = ? ORDER BY diary_date DESC, id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (max(1, (int) $page) - 1) * self::PER_PAGE, array((int) $mid))->result_array();
    }

    /** 내 모임·요청·알림: 모임 목록은 Meetup_model::mine 을 그대로 씀 */
    public function meetup_extra($mid)
    {
        $mid = (int) $mid;
        $out = array('wishes' => array(), 'alerts' => array());
        if (! $this->meetup_ready()) return $out;
        $out['wishes'] = $this->db->query("SELECT w.id, w.wish_text, w.sido, w.status, w.created_at, w.post_id FROM meetup_wishes w WHERE w.member_id = ? AND w.parent_id = 0 ORDER BY w.id DESC LIMIT 20", array($mid))->result_array();
        $out['alerts'] = $this->db->table_exists('meetup_alerts') ? $this->db->order_by('id', 'ASC')->get_where('meetup_alerts', array('member_id' => $mid))->result_array() : array();
        return $out;
    }
}
