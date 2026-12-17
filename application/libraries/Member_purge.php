<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 회원 개인정보 정리 (DB·파일만 다루고 세션은 건드리지 않음 -> 웹훅처럼 로그인 세션이 없는 곳에서도 쓸 수 있음)
 *  - withdraw_data()  : 회원 탈퇴 (이메일·닉네임·비밀번호·게임 기록·이야기·사진·댓글·신고·임시저장·SNS 연결·로그인 유지 토큰 삭제)
 *  - kakao_unlinked() : 카카오 '연결 해제 웹훅' 처리
 * 회원 한 줄(members)은 삭제하지 않고 '탈퇴 회원N' 으로 익명화해 둡니다. (다른 곳에서 가리키는 번호가 깨지지 않게)
 */
class Member_purge
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /** 탈퇴 처리: 이 회원의 개인정보와 작성한 모든 것을 삭제 */
    public function withdraw_data($member_id)
    {
        $id = (int) $member_id;
        $CI = $this->CI;
        $CI->load->model(array('diary_model', 'comment_model', 'report_model'));
        $CI->load->library('image_uploader');
        foreach ($CI->diary_model->delete_all_of_member($id) as $p) $CI->image_uploader->delete($p);   // 이야기·사진 파일·임시저장·이야기에 달린 댓글
        $CI->comment_model->delete_by_member($id);
        $CI->load->model('post_comment_model');
        $CI->post_comment_model->delete_by_member($id);   // 매거진 댓글
        $CI->load->model('board_model');
        $CI->board_model->delete_by_member($id);   // 게시판 글·댓글
        $CI->load->model(array('meetup_model', 'notification_model'));
        $CI->meetup_model->delete_by_member($id);   // 모임 신청·요청·키워드 알림
        $CI->notification_model->delete_by_member($id);
        $CI->load->model('message_model');
        $CI->message_model->delete_by_member($id);   // 주고받은 쪽지·차단 목록
        $CI->load->model('save_model');
        $CI->save_model->delete_by_member($id);   // 찜한 일정
        $CI->load->model('course_model');
        $CI->course_model->delete_by_member($id);   // 저장한 나들이 코스
        $CI->load->model('daily_model');
        $CI->daily_model->delete_by_member($id);   // 데일리 체크리스트 기록
        $CI->load->library('daily_poll');
        $CI->daily_poll->delete_by_member($id);   // 1일 1투표 표·이유
        $CI->report_model->delete_by_reporter($id);
        $CI->load->library('member_icon');
        $CI->member_icon->purge_member($id);   // 프로필 아이콘 파일·기록
        $CI->db->delete('game_scores', array('member_id' => $id));
        $CI->db->delete('member_identities', array('member_id' => $id));
        $CI->db->delete('member_tokens', array('member_id' => $id));
        $CI->db->update('members', array(
            'status' => 'withdrawn', 'email' => 'withdrawn+' . $id . '@deleted.invalid', 'nickname' => '탈퇴회원' . $id,
            'password_hash' => NULL, 'email_verified_at' => NULL, 'withdrawn_at' => date('Y-m-d H:i:s'),
        ), array('id' => $id));
    }

    /** Member_auth::placeholder_email() 과 같은 규칙 (이메일을 안 주는 SNS 가입자의 가짜 주소) */
    private function placeholder_email($provider, $uid)
    {
        return 'sns-' . $provider . '-' . substr(sha1($provider . '|' . $uid), 0, 16) . '@no-email.invalid';
    }

    /**
     * 카카오에서 이 사용자가 연결을 끊었거나 카카오계정을 탈퇴함 (서비스 밖에서 일어난 일을 카카오가 알려 줌)
     *  - 카카오 연결 정보는 항상 삭제
     *  - 다른 로그인 수단(비밀번호 또는 다른 SNS)이 없으면 -> 회원 탈퇴 처리 (카카오 로그인으로만 쓰던 회원)
     *  - 다른 수단이 있으면 계정은 유지하고, 카카오가 준 이메일이 회원 이메일로 남아 있으면 지움
     * @return string 'none'(우리 회원 아님) | 'withdrawn' | 'unlinked'
     */
    public function kakao_unlinked($kakao_user_id)
    {
        $db = $this->CI->db;
        $ident = $db->get_where('member_identities', array('provider' => 'kakao', 'provider_uid' => (string) $kakao_user_id))->row_array();
        if (! $ident) return 'none';   // 이미 처리했거나 가입 미완료 사용자
        $id = (int) $ident['member_id'];
        $m = $db->get_where('members', array('id' => $id))->row_array();
        $db->delete('member_identities', array('id' => (int) $ident['id']));
        $db->delete('member_tokens', array('member_id' => $id));   // 연결이 끊긴 사용자는 다른 기기에서도 다시 확인받게
        if (! $m || $m['status'] === 'withdrawn') return 'unlinked';

        $others = (int) $db->where('member_id', $id)->count_all_results('member_identities');
        if (empty($m['password_hash']) && $others === 0) {
            $this->withdraw_data($id);
            return 'withdrawn';
        }
        if (empty($m['password_hash']) && $ident['email'] !== NULL && $ident['email'] !== '' && mb_strtolower($m['email']) === mb_strtolower($ident['email'])) {
            $db->update('members', array('email' => $this->placeholder_email('kakao', $kakao_user_id), 'email_verified_at' => NULL), array('id' => $id));
        }
        return 'unlinked';
    }
}
