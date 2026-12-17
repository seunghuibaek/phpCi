<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SNS 로그인 (네이버·카카오·구글): 시작 -> 제공자 로그인 -> callback -> (처음이면) 가입 마무리
 *
 * 보안 원칙
 *  - state: 요청마다 새로 만든 무작위 값을 세션에 두고 callback 에서 확인한 뒤 즉시 폐기(재사용·남이 만든 링크 거부, 10분 제한)
 *  - 같은 이메일이라고 해서 기존 계정에 자동으로 합치지 않음(SNS 쪽 이메일이 믿을 수 없을 때의 계정 탈취 방지).
 *    이미 그 이메일로 가입한 계정이 있으면 먼저 그 계정으로 로그인해 마이페이지에서 연결하게 함
 *  - 연결/해제는 POST + CSRF 토큰. 로그인 후 이동 주소는 이 사이트 안의 경로만
 *  - 액세스 토큰은 저장하지 않고, 오류 로그에 코드·시크릿을 남기지 않음
 */
class Oauth extends Public_Controller
{
    const STATE_TTL = 600;     // 로그인 시작 후 callback 까지 허용 시간(초)
    const PENDING_TTL = 900;   // 가입 마무리 화면 유효 시간(초)

    public function __construct()
    {
        parent::__construct();
        $this->ensure_session();
        if ($this->member === NULL) $this->member = $this->member_auth->current();
        $this->load->library('oauth_client');
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-member';
    }

    private function flash($type, $msg) { $this->session->set_flashdata($type, $msg); }

    /** 설정이 끝난 제공자만. 아니면 안내 후 로그인 화면으로 */
    private function usable($p)
    {
        if (! $this->oauth_client->provider($p)) show_404();
        if (! $this->oauth_client->enabled($p)) {
            $this->flash('err', $this->oauth_client->label($p) . ' 로그인은 아직 사용할 수 없어요.');
            redirect($this->member ? 'mypage/profile' : 'login');
        }
        return $p;
    }

    /** 세션에 저장해 둔 이동 경로를 다시 확인 (이미 safe_next 를 거친 앞의 / 없는 경로. 이상하면 마이페이지) */
    private function stored_next($n)
    {
        $n = (string) $n;
        if ((string) $n === '') return '';   // 가던 곳이 없으면 비워 둠 (로그인 뒤에 회원이 정한 첫 화면으로)
        return ($n !== '' && strlen($n) <= 300 && preg_match('#^[A-Za-z0-9_\-./?=&%]+$#', $n) && strpos($n, '//') === FALSE && $n[0] !== '/') ? $n : 'mypage';
    }

    /** 제공자 로그인 화면으로 보냄 */
    private function begin($p, $mode, $next, $remember)
    {
        $prov = $this->oauth_client->provider($p);
        $state = bin2hex(random_bytes(16));
        $verifier = ! empty($prov['pkce']) ? $this->oauth_client->new_verifier() : '';
        $this->session->set_userdata('oauth', array('state' => $state, 'provider' => $p, 'mode' => $mode, 'next' => $next, 'remember' => $remember ? 1 : 0, 'verifier' => $verifier, 'ts' => time()));
        redirect($this->oauth_client->authorize_url($p, $state, $verifier));
    }

    // ------------------------------------------------------------ 시작
    /** GET /oauth/{제공자}?next=&remember=1 : SNS 로 로그인·가입 */
    public function start($p = '')
    {
        $this->usable($p);
        if ($this->member) redirect('mypage');
        $this->begin($p, 'login', $this->safe_next((string) $this->input->get('next'), ''), $this->input->get('remember') === '1');
    }

    /** POST /oauth/link/{제공자} : 로그인한 회원이 SNS 계정을 연결 (남이 몰래 연결시키지 못하게 POST + CSRF) */
    public function link($p = '')
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage/profile');
        $this->verify_csrf();
        $this->usable($p);
        $this->begin($p, 'link', 'mypage/profile', FALSE);
    }

    /** POST /oauth/unlink/{제공자} */
    public function unlink($p = '')
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('mypage/profile');
        $this->verify_csrf();
        if (! $this->oauth_client->provider($p)) show_404();
        $id = (int) $this->member['id'];
        if (! $this->member_auth->identity_of($id, $p)) { $this->flash('err', '연결되어 있지 않은 계정이에요.'); redirect('mypage/profile'); }
        if (! $this->member_auth->can_unlink($this->member)) {
            $this->flash('err', '이 계정은 SNS 로그인으로만 들어올 수 있어서 마지막 연결은 해제할 수 없어요. 다른 SNS 를 먼저 연결하거나, 더 이상 쓰지 않으려면 회원 탈퇴를 이용해 주세요.');
            redirect('mypage/profile');
        }
        $this->member_auth->remove_identity($id, $p);
        $this->flash('ok', $this->oauth_client->label($p) . ' 연결을 해제했어요.');
        redirect('mypage/profile');
    }

    // ------------------------------------------------------------ 돌아오는 곳
    /** GET /oauth/{제공자}/callback?code=&state= */
    public function callback($p = '')
    {
        if (! $this->oauth_client->provider($p)) show_404();
        $o = $this->session->userdata('oauth');
        $this->session->unset_userdata('oauth');   // 성공·실패와 상관없이 한 번 쓰면 폐기
        $mode = (is_array($o) && isset($o['mode']) && $o['mode'] === 'link') ? 'link' : 'login';
        $fail = function ($msg) use ($mode) {
            $this->flash('err', $msg);
            redirect($mode === 'link' ? 'mypage/profile' : 'login');
        };

        $state = (string) $this->input->get('state');
        if (! is_array($o) || ! isset($o['provider'], $o['state'], $o['ts']) || $o['provider'] !== $p || time() - (int) $o['ts'] > self::STATE_TTL
            || $state === '' || ! hash_equals((string) $o['state'], $state)) {
            $fail('로그인 요청이 만료되었거나 올바르지 않아요. 처음부터 다시 시도해 주세요.');
        }
        if ((string) $this->input->get('error') !== '') $fail('로그인이 취소되었어요. 필요하면 다시 시도해 주세요.');
        $code = (string) $this->input->get('code');
        if ($code === '' || strlen($code) > 512) $fail('로그인 정보를 받지 못했어요. 다시 시도해 주세요.');
        if ($mode === 'link' && $this->member === NULL) $fail('로그인이 풀려서 연결하지 못했어요. 다시 로그인한 뒤 시도해 주세요.');

        try {
            $profile = $this->oauth_client->fetch_profile($p, $code, isset($o['verifier']) ? (string) $o['verifier'] : '', $state);
        } catch (Throwable $e) {
            log_message('error', 'OAuth ' . $p . ': ' . $e->getMessage());   // 코드·시크릿은 메시지에 없음
            $fail($this->oauth_client->label($p) . ' 로그인에 실패했어요. 잠시 뒤 다시 시도해 주세요.');
        }
        $ident = $this->member_auth->find_identity($p, $profile['uid']);
        // 탈퇴했거나 회원 정보가 없어진 회원에게 남은 연결 기록은 정리하고, 처음 오는 계정처럼 다룸 (차단 회원은 그대로 막음)
        if ($ident) {
            $owner = $this->db->select('status')->get_where('members', array('id' => (int) $ident['member_id']))->row_array();
            if (! $owner || $owner['status'] === 'withdrawn') {
                $this->db->delete('member_identities', array('id' => (int) $ident['id']));
                $ident = NULL;
            }
        }

        // ---- 계정 연결 (이미 로그인한 회원)
        if ($mode === 'link') {
            $me = (int) $this->member['id'];
            if ($ident) {
                $this->flash($ident['member_id'] == $me ? 'ok' : 'err', $ident['member_id'] == $me ? '이미 연결되어 있는 계정이에요.' : '이 ' . $this->oauth_client->label($p) . ' 계정은 이미 다른 회원에게 연결되어 있어요.');
            } elseif ($this->member_auth->identity_of($me, $p)) {
                $this->flash('err', '이미 다른 ' . $this->oauth_client->label($p) . ' 계정이 연결되어 있어요. 먼저 해제한 뒤 연결해 주세요.');
            } elseif ($this->member_auth->add_identity($me, $p, $profile['uid'], $profile['email'])) {
                $this->flash('ok', $this->oauth_client->label($p) . ' 계정을 연결했어요. 이제 ' . $this->oauth_client->label($p) . '(으)로도 로그인할 수 있어요.');
            } else {
                $this->flash('err', '연결하지 못했어요. 다시 시도해 주세요.');
            }
            redirect('mypage/profile');
        }

        $next = $this->stored_next(isset($o['next']) ? $o['next'] : '');
        $remember = ! empty($o['remember']);

        // ---- 이미 가입한 SNS 계정이면 로그인
        if ($ident) {
            $m = $this->db->get_where('members', array('id' => (int) $ident['member_id']))->row_array();
            if (! $m || $m['status'] !== 'active') $fail('이용할 수 없는 계정이에요. 문의가 필요하면 운영자에게 알려 주세요.');
            $this->finish_login((int) $m['id'], (int) $ident['id'], $remember, $next);
        }

        // ---- 처음 오는 SNS 계정: 같은 이메일로 가입한 계정이 있으면 자동으로 합치지 않음
        if ($profile['email'] !== '' && $this->member_auth->email_problem($profile['email']) !== '') {
            $fail('이 ' . $this->oauth_client->label($p) . ' 계정의 이메일(' . $profile['email'] . ')로 이미 가입한 계정이 있어요. 먼저 이메일로 로그인한 뒤 [마이페이지 > 내 정보 수정 > 연결된 계정]에서 ' . $this->oauth_client->label($p) . '을(를) 연결해 주세요. (안전을 위해 자동으로 합치지 않아요)');
        }
        $this->session->set_userdata('oauth_pending', array(
            'provider' => $p, 'uid' => $profile['uid'], 'email' => $profile['email'], 'verified' => $profile['email_verified'] ? 1 : 0,
            'nick' => $this->member_auth->suggest_nickname($profile['nickname']), 'remember' => $remember ? 1 : 0, 'next' => $next, 'ts' => time(),
        ));
        redirect('join/social');
    }

    private function finish_login($member_id, $identity_id, $remember, $next)
    {
        $this->member_auth->start_session($member_id);
        $this->db->update('members', array('last_login' => date('Y-m-d H:i:s')), array('id' => $member_id));
        $this->member_auth->touch_identity($identity_id);
        if ($remember) $this->member_auth->remember($member_id);
        $this->flash('ok', '로그인되었어요.');
        if ($next === '') {   // 가던 곳이 없으면 회원이 마이페이지에서 정한 첫 화면 (없으면 메인 화면)
            $m = $this->db->get_where('members', array('id' => (int) $member_id))->row_array();
            $this->load->library('landing_pages');
            $next = $this->landing_pages->target(is_array($m) && isset($m['landing']) ? $m['landing'] : '');
        }
        redirect($next);
    }

    // ------------------------------------------------------------ 가입 마무리 (닉네임 확인 + 동의)
    /** GET/POST /join/social */
    public function finish()
    {
        if ($this->member) redirect('mypage');
        $pend = $this->session->userdata('oauth_pending');
        if (! is_array($pend) || ! isset($pend['provider'], $pend['uid'], $pend['ts']) || time() - (int) $pend['ts'] > self::PENDING_TTL || ! $this->oauth_client->provider($pend['provider'])) {
            $this->session->unset_userdata('oauth_pending');
            $this->flash('err', '가입 시간이 지났어요. SNS 로그인을 처음부터 다시 해 주세요.');
            redirect('join');
        }
        $label = $this->oauth_client->label($pend['provider']);
        $err = '';
        $v = array('nickname' => $pend['nick'], 'email' => '');

        if ($this->input->method() === 'post') {
            $this->verify_csrf();
            $v['nickname'] = trim((string) $this->input->post('nickname'));
            $v['email'] = trim((string) $this->input->post('email'));
            $email = $pend['email'];
            $verified = ! empty($pend['verified']);
            if ($this->member_auth->join_locked()) {
                $err = '가입 시도가 너무 많습니다. 잠시 뒤에 다시 시도하세요.';
            } else {
                $this->member_auth->note_join_try();
                if (($m = $this->member_auth->nickname_problem($v['nickname'])) !== '') $err = $m;
                elseif ($email === '' && $v['email'] !== '' && ($m = $this->member_auth->email_problem($v['email'])) !== '') $err = $m;
                elseif ($this->input->post('agree') !== '1') $err = '개인정보 수집·이용에 동의해야 가입할 수 있어요.';
                elseif ($this->member_auth->find_identity($pend['provider'], $pend['uid'])) $err = '이미 가입된 SNS 계정이에요. 로그인 화면에서 ' . $label . '(으)로 로그인해 주세요.';
                else {
                    if ($email === '' && $v['email'] !== '') { $email = $this->member_auth->normalize_email($v['email']); $verified = FALSE; }   // 직접 적은 이메일은 확인되지 않은 값
                    if ($email === '') $email = $this->member_auth->placeholder_email($pend['provider'], $pend['uid']);
                    $id = $this->member_auth->create_social($email, $v['nickname'], $verified);
                    if (! $this->member_auth->add_identity($id, $pend['provider'], $pend['uid'], $pend['email'])) {   // 동시에 가입된 드문 경우
                        $this->db->delete('members', array('id' => $id));
                        $err = '가입 처리 중 문제가 생겼어요. 다시 시도해 주세요.';
                    } else {
                        $this->session->unset_userdata('oauth_pending');
                        $this->member_auth->start_session($id);
                        if (! empty($pend['remember'])) $this->member_auth->remember($id);
                        $this->flash('ok', '가입을 환영합니다! ' . $label . ' 계정으로 로그인된 상태예요.');
                        redirect($this->stored_next(isset($pend['next']) ? $pend['next'] : '') ?: 'mypage');
                    }
                }
            }
        }
        $this->render('member/social_join', array(
            'csrf' => $this->csrf_token(), 'error' => $err, 'v' => $v, 'label' => $label, 'email' => $pend['email'], 'member' => NULL,
        ));
    }
}
