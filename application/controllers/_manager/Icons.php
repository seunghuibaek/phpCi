<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 프로필 아이콘 관리
 *  - 대기: 회원이 올린 아이콘을 보고 허용 / 반려. 대기 48시간이 지나면 자동 허용되므로 그 전에 확인하세요.
 *  - 사용 중: 허용된 아이콘. 부적절하면 '내리기'
 *  - 반려: 반려 기록 (파일은 반려할 때 바로 지워 서버에 남지 않음)
 */
class Icons extends Manager_Controller
{
    const PER_PAGE = 30;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('member_icon');
    }

    public function index()
    {
        $ready = $this->member_icon->ready();
        $tab = (string) $this->input->get('tab');
        if (! in_array($tab, array('pending', 'approved', 'rejected'), TRUE)) $tab = 'pending';
        $page = max(1, (int) $this->input->get('page'));
        $rows = array(); $total = 0;
        if ($ready) {
            $this->member_icon->auto_approve(TRUE);   // 48시간이 지난 건은 목록에 보이기 전에 정리
            $total = (int) $this->db->where('status', $tab)->count_all_results('member_icons');
            $order = $tab === 'pending' ? 'ASC' : 'DESC';   // 대기는 오래된(곧 자동 허용될) 것부터
            $rows = $this->db->select('i.*, m.nickname, m.status AS member_status, m.email', FALSE)->from('member_icons i')->join('members m', 'm.id = i.member_id', 'left')
                ->where('i.status', $tab)->order_by('i.id', $order)->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->result_array();
        }
        $this->render('_manager/icons', array(
            'ready' => $ready, 'tab' => $tab, 'rows' => $rows, 'total' => $total, 'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)), 'count' => $this->member_icon->counts(),
        ), '프로필 아이콘');
    }

    /** POST: do = approve | reject | revoke, id(아이콘 번호) 또는 member_id(revoke), reason */
    public function act()
    {
        if ($this->input->method() !== 'post') redirect('_manager/icons');
        $do = (string) $this->input->post('do');
        $id = (int) $this->input->post('id');
        $tab = (string) $this->input->post('tab');
        if ($do === 'approve') {
            $this->member_icon->approve($id, 'admin') ? $this->flash_ok('아이콘을 허용했습니다. 글·댓글의 닉네임 앞에 나타납니다.') : $this->flash_err('이미 처리됐거나 허용할 수 없는 신청입니다.');
        } elseif ($do === 'reject') {
            $this->member_icon->reject($id, (string) $this->input->post('reason'), 'admin') ? $this->flash_ok('아이콘을 반려했습니다. 회원 마이페이지에 사유가 표시됩니다.') : $this->flash_err('이미 처리된 신청입니다.');
        } elseif ($do === 'revoke') {
            $this->member_icon->revoke((int) $this->input->post('member_id'));
            $this->flash_ok('사용 중인 아이콘을 내렸습니다.');
        } else {
            $this->flash_err('알 수 없는 요청입니다.');
        }
        redirect('_manager/icons' . (in_array($tab, array('approved', 'rejected'), TRUE) ? '?tab=' . $tab : ''));
    }
}
