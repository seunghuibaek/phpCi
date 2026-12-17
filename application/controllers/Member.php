<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 회원: 가입 / 로그인 / 로그아웃 / 마이페이지 / 정보 수정 / 탈퇴
 * 모든 POST 에 CSRF 토큰(세션)을 요구하고, 이 화면들은 검색엔진에 노출하지 않습니다.
 */
class Member extends Public_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('session', 'member_auth'));
        if ($this->member === NULL) $this->member = $this->member_auth->current();
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-member';
        if ($this->input->method() === 'post') {
            // 사진이 post_max_size 보다 크면 PHP 가 폼 전체를 버려서 토큰도 비어 옴 -> 보안 오류 대신 원인을 알려 줌
            if (empty($_POST) && empty($_FILES) && (int) $this->input->server('CONTENT_LENGTH') > 0 && $this->uri->uri_string() === 'mypage/icon') {
                $this->ensure_session();
                $this->session->set_flashdata('err', '사진이 서버 업로드 한도(' . ini_get('post_max_size') . ')보다 커요. 크기를 줄여서 다시 올려 주세요.');
                redirect('mypage');
            }
            $this->verify_csrf();
        }
    }

    // ------------------------------------------------------------ 공통
    private function show($view, $title, $data = array())
    {
        $data['csrf'] = $this->csrf_token();
        $data['member'] = $this->member;
        $data['flash_ok'] = $this->session->flashdata('ok');
        $data['flash_err'] = $this->session->flashdata('err');
        $this->render($view, $data);
    }

    // ------------------------------------------------------------ 가입
    public function join()
    {
        if ($this->member) redirect('mypage');
        $err = '';
        $v = array('email' => '', 'nickname' => '');
        if ($this->input->method() === 'post') {
            $v['email'] = trim((string) $this->input->post('email'));
            $v['nickname'] = trim((string) $this->input->post('nickname'));
            $pw = (string) $this->input->post('password');
            if ((string) $this->input->post('website') !== '') {
                show_404(); // 숨김 입력란(honeypot)을 채운 자동 가입 프로그램
            }
            if ($this->member_auth->join_locked()) {
                $err = '가입 시도가 너무 많습니다. 잠시 뒤에 다시 시도하세요.';
            } else {
                $this->member_auth->note_join_try();
                if (($m = $this->member_auth->email_problem($v['email'])) !== '') $err = $m;
                elseif (($m = $this->member_auth->nickname_problem($v['nickname'])) !== '') $err = $m;
                elseif (($m = $this->member_auth->password_problem($pw)) !== '') $err = $m;
                elseif ($pw !== (string) $this->input->post('password2')) $err = '비밀번호 확인이 일치하지 않습니다.';
                elseif ($this->input->post('agree') !== '1') $err = '개인정보 수집·이용에 동의해야 가입할 수 있어요.';
                else {
                    $id = $this->member_auth->create($v['email'], $v['nickname'], $pw);
                    $this->member_auth->start_session($id);
                    $this->session->set_flashdata('ok', '가입을 환영합니다! 이제 로그인된 상태예요.');
                    redirect('mypage');
                }
            }
        }
        $this->load->library('oauth_client');
        $this->show('member/join', '회원가입', array('error' => $err, 'v' => $v, 'sns' => $this->oauth_client->enabled_list()));
    }

    /** 로그인 뒤 갈 곳: 가던 주소(next)가 있으면 그곳, 없으면 회원이 마이페이지에서 정한 첫 화면(없으면 메인 화면) */
    private function after_login_path($next, $member = NULL)
    {
        if ($next !== '') return $this->safe_next($next);
        if ($member === NULL) {
            $mid = (int) $this->session->userdata('member_id');
            $member = $mid > 0 ? $this->db->get_where('members', array('id' => $mid))->row_array() : NULL;
        }
        $this->load->library('landing_pages');
        return $this->landing_pages->target(is_array($member) && isset($member['landing']) ? $member['landing'] : '');
    }

    // ------------------------------------------------------------ 로그인 / 로그아웃
    public function login()
    {
        $next = (string) ($this->input->post('next') !== NULL ? $this->input->post('next') : $this->input->get('next'));
        if ($this->member) redirect($this->after_login_path($next, $this->member));
        $err = '';
        $email = '';
        if ($this->input->method() === 'post') {
            $email = trim((string) $this->input->post('email'));
            if ($this->member_auth->login_locked()) {
                $err = '로그인 시도가 너무 많습니다. 15분 뒤에 다시 시도하세요.';
            } elseif ($this->member_auth->attempt($email, (string) $this->input->post('password'))) {
                if ($this->input->post('remember') === '1' && ($me = $this->member_auth->current())) $this->member_auth->remember((int) $me['id']);
                redirect($this->after_login_path($next));
            } else {
                $err = '이메일 또는 비밀번호가 올바르지 않습니다.';
            }
        }
        $this->load->library('oauth_client');
        $this->show('member/login', '로그인', array('error' => $err, 'email' => $email, 'next' => $next, 'sns' => $this->oauth_client->enabled_list()));
    }

    public function logout()
    {
        if ($this->input->method() !== 'post') redirect('/');
        $this->member_auth->logout();
        $this->session->set_flashdata('ok', '로그아웃되었습니다.');
        redirect('login');
    }

    // ------------------------------------------------------------ 마이페이지
    public function mypage()
    {
        $this->require_login();
        $this->load->library('game_records');
        $this->load->model('diary_model');
        $this->load->library('diary_context');
        $this->load->library('member_icon');
        $this->load->library('landing_pages');
        $this->meta['wide'] = TRUE;
        $this->meta['body_class'] = 'pg-member pg-mypage';
        $this->show('member/mypage', '마이페이지', array(
            'landing_ready' => $this->db->field_exists('landing', 'members'),
            'landing_groups' => $this->landing_pages->groups(),
            'landing_cur' => (isset($this->member['landing']) && $this->landing_pages->valid($this->member['landing'])) ? $this->member['landing'] : '',
            'icon_ready' => $this->member_icon->ready(),
            'icon_latest' => $this->member_icon->latest((int) $this->member['id']),
            'icon_pending' => $this->member_icon->pending_of((int) $this->member['id']),
            'records' => $this->game_records->for_member((int) $this->member['id']),
            'saves' => $this->saved_summary(),
            'courses' => $this->courses_summary(),
            'daily' => $this->daily_summary(),
            'diaries' => $this->diary_model->list_by_member($this->member['id'], 1, 4),
            'diary_total' => $this->diary_model->count_by_member($this->member['id']),
            'pending_draft' => $this->diary_model->pending_new_draft($this->member['id']),
            'summary' => Diary_context::summarize($this->diary_model->context_rows($this->member['id'], (int) date('Y'), (int) date('n')), '이번 달'),
        ));
    }

    /** 오늘의 체크리스트 (sql/migrate_daily.sql 실행 전이면 NULL → 구역 숨김) */
    private function daily_summary()
    {
        $this->load->model('daily_model');
        return $this->daily_model->summary($this->member['id']);
    }

    /** 마이페이지 "내 나들이 코스" 요약: 최근 3개와 전체 수. 테이블이 없으면 NULL(구역 숨김) */
    private function courses_summary()
    {
        $this->load->model('course_model');
        if (! $this->course_model->ready()) return NULL;
        return array('rows' => $this->course_model->list_of($this->member['id'], 3), 'total' => $this->course_model->count_of($this->member['id']));
    }

    /** 마이페이지 "찜한 일정" 요약: 진행 중(곧 끝나는 순) → 시작 전 순으로 4개와 전체 수. 테이블이 없으면 NULL(구역 숨김) */
    private function saved_summary()
    {
        $this->load->model('save_model');
        if (! $this->save_model->ready()) return NULL;
        $it = $this->save_model->items($this->member['id']);
        $live = array_merge($it['ongoing'], $it['upcoming']);
        return array('rows' => array_slice($live, 0, 4), 'live' => count($live), 'ended' => count($it['ended']));
    }

    /** POST /mypage/landing : 로그인 후 첫 화면 저장 (목록에 있는 경로만, 비우면 마이페이지) */
    public function landing()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage');
        $this->load->library('landing_pages');
        $v = trim((string) $this->input->post('landing'));
        if (! $this->db->field_exists('landing', 'members')) {
            $this->session->set_flashdata('err', '아직 이 기능을 쓸 수 없어요. (운영자: sql/migrate_member_landing.sql 을 실행해야 해요)');
        } elseif ($v !== '' && ! $this->landing_pages->valid($v)) {
            $this->session->set_flashdata('err', '고를 수 없는 화면이에요. 목록에서 다시 골라 주세요.');
        } else {
            $this->db->update('members', array('landing' => $v === '' ? NULL : $v), array('id' => (int) $this->member['id']));
            $this->session->set_flashdata('ok', $v === '' ? '로그인 후 첫 화면을 기본(메인 화면)으로 되돌렸어요.' : '로그인 후 첫 화면을 「' . $this->landing_pages->label($v) . '」(으)로 정했어요.');
        }
        redirect('mypage#landing');
    }

    /** POST: 프로필 아이콘 신청 (운영자가 확인해 허용하기 전에는 보이지 않고, 48시간 안에 처리되지 않으면 자동 허용) */
    public function icon()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage');
        $this->load->library('member_icon');
        $f = isset($_FILES['icon']) ? $_FILES['icon'] : NULL;
        if (! $f || (int) $f['error'] === UPLOAD_ERR_NO_FILE) {
            $this->session->set_flashdata('err', '아이콘으로 쓸 사진을 골라 주세요.');
        } elseif ((int) $f['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('err', in_array((int) $f['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), TRUE) ? '사진이 서버 업로드 한도(' . ini_get('upload_max_filesize') . ')보다 커요. 크기를 줄여서 다시 올려 주세요.' : '사진을 올리지 못했어요. 다시 시도해 주세요.');
        } elseif (! is_uploaded_file($f['tmp_name']) || ! $this->member_icon->submit((int) $this->member['id'], $f['tmp_name'])) {
            $this->session->set_flashdata('err', $this->member_icon->error() ?: '사진을 올리지 못했어요.');
        } else {
            $this->session->set_flashdata('ok', '아이콘을 신청했어요. 운영자가 확인하면 글과 댓글의 닉네임 앞에 나타나요. (' . Member_icon::AUTO_HOURS . '시간 안에 확인하지 못하면 자동으로 적용돼요)');
        }
        redirect('mypage');
    }

    /** POST: do = cancel(대기 중인 신청 취소) | remove(쓰고 있는 아이콘 내리기) */
    public function icon_delete()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage');
        $this->load->library('member_icon');
        if ((string) $this->input->post('do') === 'remove') {
            $this->member_icon->revoke((int) $this->member['id']);
            $this->session->set_flashdata('ok', '아이콘을 내렸어요.');
        } else {
            $this->member_icon->cancel_pending((int) $this->member['id']);
            $this->session->set_flashdata('ok', '아이콘 신청을 취소했어요.');
        }
        redirect('mypage');
    }

    /** 내 활동: 내가 쓴 글·댓글, 참여 모임, 오늘이야기 (?tab=posts|comments|meetups|stories&page=N) */
    public function activity()
    {
        $this->require_login();
        $this->load->model(array('activity_model', 'board_model', 'meetup_model'));
        $mid = (int) $this->member['id'];
        $tab = (string) $this->input->get('tab');
        if (! in_array($tab, array('posts', 'comments', 'meetups', 'stories'), TRUE)) $tab = 'posts';
        $page = max(1, (int) $this->input->get('page'));
        $counts = $this->activity_model->counts($mid);
        $data = array('tab' => $tab, 'page' => $page, 'counts' => $counts, 'boards' => $this->board_model->all(), 'rows' => array(), 'pages' => 1);
        if ($tab === 'posts') $data['rows'] = $this->activity_model->posts($mid, $page);
        elseif ($tab === 'comments') $data['rows'] = $this->activity_model->comments($mid, $page);
        elseif ($tab === 'stories') $data['rows'] = $this->activity_model->stories($mid, $page);
        else {
            $data['mine'] = $this->meetup_model->ready() ? $this->meetup_model->mine($mid) : array('hosted' => array(), 'applied' => array());
            $data += $this->activity_model->meetup_extra($mid);
        }
        if ($tab !== 'meetups') {
            $data['pages'] = max(1, (int) ceil($counts[$tab] / Activity_model::PER_PAGE));
            if ($page > 1 && ! $data['rows']) show_404();
        }
        $this->show('member/activity', '내 활동', $data);
    }

    public function profile()
    {
        $this->require_login();
        $err = '';
        if ($this->input->method() === 'post') {
            $act = (string) $this->input->post('act');
            $id = (int) $this->member['id'];
            if ($act === 'nickname') {
                $n = trim((string) $this->input->post('nickname'));
                if ($n === $this->member['nickname']) $err = '현재 닉네임과 같아요.';
                elseif (($m = $this->member_auth->nickname_problem($n, $id)) !== '') $err = $m;
                else {
                    $this->member_auth->set_nickname($id, $n);
                    $this->session->set_flashdata('ok', '닉네임을 바꿨어요.');
                    redirect('mypage/profile');
                }
            } elseif ($act === 'password') {
                $cur = (string) $this->input->post('current');
                $new = (string) $this->input->post('password');
                if (! $this->member['password_hash'] || ! password_verify($cur, $this->member['password_hash'])) $err = '현재 비밀번호가 올바르지 않습니다.';
                elseif (($m = $this->member_auth->password_problem($new)) !== '') $err = $m;
                elseif ($new !== (string) $this->input->post('password2')) $err = '새 비밀번호 확인이 일치하지 않습니다.';
                else {
                    $had_remember = $this->member_auth->has_remember_cookie();
                    $this->member_auth->set_password($id, $new);
                    $this->member_auth->forget_all($id);          // 다른 기기의 로그인 유지는 모두 해제
                    $this->member_auth->start_session($id);        // 비밀번호를 바꾸면 세션 ID 도 새로 발급
                    if ($had_remember) $this->member_auth->remember($id);   // 지금 쓰는 기기는 유지
                    $this->session->set_flashdata('ok', '비밀번호를 바꿨어요.');
                    redirect('mypage/profile');
                }
            }
        }
        $this->load->library('oauth_client');
        $linked = array();
        foreach ($this->member_auth->identities((int) $this->member['id']) as $i) $linked[$i['provider']] = $i;
        $this->show('member/profile', '내 정보 수정', array('error' => $err, 'sns' => $this->oauth_client->enabled_list(), 'linked' => $linked,
            'has_password' => ! empty($this->member['password_hash']), 'can_unlink' => $this->member_auth->can_unlink($this->member), 'labels' => $this->oauth_client->all_labels()));
    }

    public function withdraw()
    {
        $this->require_login();
        $err = '';
        if ($this->input->method() === 'post') {
            $pw = (string) $this->input->post('password');
            if ($this->input->post('confirm') !== '1') $err = '탈퇴 안내를 확인하고 체크해 주세요.';
            elseif ($this->member['password_hash'] && ! password_verify($pw, $this->member['password_hash'])) $err = '비밀번호가 올바르지 않습니다.';
            elseif (! $this->member['password_hash'] && trim((string) $this->input->post('confirm_text')) !== '탈퇴합니다') $err = '확인 문구를 정확히 입력해 주세요.';   // SNS 로 가입해 비밀번호가 없는 회원
            else {
                $this->member_auth->withdraw((int) $this->member['id']);
                $this->session->set_flashdata('ok', '탈퇴가 완료되었습니다. 이용해 주셔서 감사합니다.');
                redirect('login');
            }
        }
        $this->show('member/withdraw', '회원 탈퇴', array('error' => $err, 'has_password' => ! empty($this->member['password_hash'])));
    }
}
