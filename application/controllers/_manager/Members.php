<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 회원 관리: 목록·검색, 차단/해제, 강제 탈퇴
 *  - 차단: 로그인할 수 없고 글·댓글이 공개 화면에서 사라짐 (해제하면 되돌아옴)
 *  - 강제 탈퇴: 이야기·사진·댓글·게임 기록·SNS 연결 등을 모두 지우고 회원을 익명화 (되돌릴 수 없음, 회원 본인 탈퇴와 같은 처리)
 */
class Members extends Manager_Controller
{
    const PER_PAGE = 30;

    public function index()
    {
        $q = trim((string) $this->input->get('q'));
        $status = (string) $this->input->get('status');
        if (! in_array($status, array('active', 'blocked', 'withdrawn'), TRUE)) $status = '';
        $page = max(1, (int) $this->input->get('page'));

        $where = array(); $bind = array();
        if ($status !== '') { $where[] = 'm.status = ?'; $bind[] = $status; }
        if ($q !== '') {
            $like = '%' . $this->db->escape_like_str(mb_substr($q, 0, 60)) . '%';
            $where[] = "(m.nickname LIKE ? ESCAPE '!' OR m.email LIKE ? ESCAPE '!'" . (ctype_digit($q) ? ' OR m.id = ?' : '') . ')';
            $bind[] = $like; $bind[] = $like;
            if (ctype_digit($q)) $bind[] = (int) $q;
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = (int) $this->db->query('SELECT COUNT(*) c FROM members m' . $w, $bind)->row()->c;
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $rows = $this->db->query(
            'SELECT m.id, m.email, m.nickname, m.status, m.password_hash IS NOT NULL AS has_pw, m.created_at, m.last_login, m.withdrawn_at,'
            . ' (SELECT GROUP_CONCAT(i.provider ORDER BY i.provider) FROM member_identities i WHERE i.member_id = m.id) AS providers,'
            . ' (SELECT COUNT(*) FROM diaries d WHERE d.member_id = m.id) AS diaries,'
            . ' (SELECT COUNT(*) FROM diary_comments c WHERE c.member_id = m.id) AS comments'
            . ' FROM members m' . $w . ' ORDER BY m.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $bind)->result_array();

        $count = array('active' => 0, 'blocked' => 0, 'withdrawn' => 0);
        foreach ($this->db->query('SELECT status, COUNT(*) c FROM members GROUP BY status')->result_array() as $r) $count[$r['status']] = (int) $r['c'];
        $today = (int) $this->db->query('SELECT COUNT(*) c FROM members WHERE created_at >= ?', array(date('Y-m-d 00:00:00')))->row()->c;

        $this->render('_manager/members', array(
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filter' => array('q' => $q, 'status' => $status), 'count' => $count, 'today' => $today,
        ), '회원 관리');
    }

    /** POST: do = block | unblock | withdraw, member_id */
    public function act()
    {
        if ($this->input->method() !== 'post') redirect('_manager/members');
        $do = (string) $this->input->post('do');
        $id = (int) $this->input->post('member_id');
        $m = $id > 0 ? $this->db->get_where('members', array('id' => $id))->row_array() : NULL;
        if (! $m) {
            $this->flash_err('회원을 찾을 수 없습니다.');
        } elseif ($m['status'] === 'withdrawn') {
            $this->flash_err('이미 탈퇴 처리된 회원입니다.');
        } elseif ($do === 'block') {
            $this->db->update('members', array('status' => 'blocked'), array('id' => $id, 'status' => 'active'));
            $this->db->delete('member_tokens', array('member_id' => $id));   // 로그인 유지 기기도 끊음
            $this->flash_ok('「' . $m['nickname'] . '」 회원을 차단했습니다. 로그인할 수 없고 글·댓글이 공개 화면에서 사라집니다.');
        } elseif ($do === 'unblock') {
            $this->db->update('members', array('status' => 'active'), array('id' => $id, 'status' => 'blocked'));
            $this->flash_ok('「' . $m['nickname'] . '」 회원의 차단을 해제했습니다.');
        } elseif ($do === 'withdraw') {
            $this->load->library('member_purge');
            $this->member_purge->withdraw_data($id);
            $this->flash_ok('「' . $m['nickname'] . '」 회원을 탈퇴 처리했습니다. 이야기·댓글·사진 등이 모두 삭제되었습니다.');
        } else {
            $this->flash_err('알 수 없는 요청입니다.');
        }
        // 보던 검색·페이지로 돌아감 (허용한 항목만)
        parse_str((string) $this->input->post('back'), $b);
        $keep = array();
        foreach (array('q', 'status', 'page') as $k) if (isset($b[$k]) && is_string($b[$k]) && $b[$k] !== '') $keep[$k] = $b[$k];
        redirect('_manager/members' . ($keep ? '?' . http_build_query($keep) : ''));
    }
}
