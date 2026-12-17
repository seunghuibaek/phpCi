<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 비밀번호 찾기: /password/forgot (이메일 입력) → 메일의 링크 → /password/reset (새 비밀번호)
 *  - 별도 테이블 없이 서명된 토큰 "회원번호.만료시각.서명". 서명에 지금 비밀번호 해시가 들어가므로 한 번 바꾸면 그 링크는 못 씀.
 *  - 가입 여부를 알려 주지 않도록 요청 결과 문구는 항상 같음. SNS 로만 가입한 계정에는 링크 대신 SNS 로그인 안내를 보냄.
 *  - 메일 발송은 local.php 의 'mail' (문의 답장과 같은 계정).
 */
class Password extends Public_Controller
{
    const TTL = 1800;   // 링크 유효 시간(초)

    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('session', 'member_auth', 'mail_inbox', 'mail_sender', 'mail_signature'));
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->output->set_header('Referrer-Policy: no-referrer');
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-member';
        if ($this->input->method() === 'post') $this->verify_csrf();
    }

    private function show($view, $title, $data)
    {
        $this->render($view, $data + array('csrf' => $this->csrf_token(), 'flash_ok' => $this->session->flashdata('ok'), 'flash_err' => $this->session->flashdata('err')));
    }

    private function local_config()
    {
        $f = APPPATH . 'config/local.php';
        $l = is_file($f) ? (require $f) : array();
        return is_array($l) ? $l : array();
    }

    private function secret()
    {
        $l = $this->local_config();
        return isset($l['encryption_key']) ? (string) $l['encryption_key'] : '';
    }

    /**
     * 메일에 넣을 사이트 주소. 접속한 Host 헤더는 요청자가 마음대로 바꿀 수 있어 링크에 쓰지 않음:
     * local.php 의 base_url, 없으면 메일 계정의 도메인
     */
    private function link_base($mail)
    {
        $l = $this->local_config();
        if (! empty($l['base_url'])) return rtrim($l['base_url'], '/') . '/';
        return 'https://' . substr(strrchr((string) $mail['user'], '@'), 1) . '/';
    }

    private function sign($member, $exp)
    {
        return hash_hmac('sha256', 'pwreset|' . $member['id'] . '|' . $exp . '|' . $member['email'] . '|' . $member['password_hash'], $this->secret());
    }

    /** 유효한 토큰이면 회원 행, 아니면 NULL */
    private function member_of_token($token)
    {
        if ($this->secret() === '' || ! preg_match('/^(\d{1,10})\.(\d{10})\.([a-f0-9]{64})$/', (string) $token, $m) || (int) $m[2] < time()) return NULL;
        $row = $this->db->get_where('members', array('id' => (int) $m[1], 'status' => 'active'))->row_array();
        return ($row && $row['password_hash'] && hash_equals($this->sign($row, $m[2]), $m[3])) ? $row : NULL;
    }

    public function forgot()
    {
        if ($this->member) redirect('mypage/profile');
        $mail = Mail_inbox::config();
        $ready = $mail !== NULL && $this->secret() !== '';
        $err = '';
        $sent = FALSE;
        $email = '';
        if ($this->input->method() === 'post' && $ready) {
            $email = $this->member_auth->normalize_email($this->input->post('email'));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
                $err = '이메일 주소를 올바르게 입력하세요.';
            } elseif ($this->member_auth->reset_ip_locked()) {
                $err = '요청이 너무 많습니다. 1시간 뒤에 다시 시도하세요.';
            } else {
                // 같은 주소로 계속 보내는 것은 조용히 건너뜀 (남의 메일함에 쏟아지지 않게)
                if ($this->member_auth->note_reset_try($email)) $this->send_mail($mail, $email);
                $sent = TRUE;
            }
        }
        $this->show('member/password_forgot', '비밀번호 찾기', array('ready' => $ready, 'error' => $err, 'sent' => $sent, 'email' => $email));
    }

    private function send_mail($mail, $email)
    {
        if (Member_auth::is_placeholder_email($email)) return;
        $m = $this->db->get_where('members', array('email' => $email, 'status' => 'active'))->row_array();
        if (! $m) return;
        $base = $this->link_base($mail);
        if ($m['password_hash']) {
            $exp = time() + self::TTL;
            $lead = "아래 버튼을 눌러 새 비밀번호를 정해 주세요.\n" . (self::TTL / 60) . "분 동안, 한 번만 쓸 수 있어요.";
            $label = '새 비밀번호 정하기';
            $url = $base . 'password/reset?t=' . $m['id'] . '.' . $exp . '.' . $this->sign($m, $exp);
            $tail = '본인이 요청하지 않았다면 이 메일은 무시하세요. 비밀번호는 바뀌지 않아요.';
        } else {
            $lead = "이 계정은 SNS(네이버·카카오·구글) 로그인으로 가입해 비밀번호가 없어요.\n로그인 화면에서 가입할 때 쓴 SNS 버튼을 눌러 주세요.";
            $label = '로그인 화면 열기';
            $url = $base . 'login';
            $tail = '본인이 요청하지 않았다면 이 메일은 무시하세요.';
        }
        $hello = $m['nickname'] . '님, 비밀번호 재설정 요청을 받았어요.';
        $sig = Mail_signature::parts($this->settings->get('inbox_signature', ''), $site, $mail['user']);
        $text = $hello . "\n\n" . $lead . "\n" . $url . "\n\n" . $tail . $sig['text'] . "\n";
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        $html = '<!doctype html><html><head><meta charset="utf-8"></head><body style="margin:0;padding:24px;background:#ffffff">'
            . '<div style="max-width:460px;font-family:\'Apple SD Gothic Neo\',\'Malgun Gothic\',sans-serif;font-size:14px;line-height:1.7;color:#222222">'
            . '<p style="font-size:17px;font-weight:700;color:#1F2B45;margin:0 0 12px">' . $h($hello) . '</p>'
            . '<p style="margin:0 0 20px">' . nl2br($h($lead), FALSE) . '</p>'
            . '<p style="margin:0 0 20px"><a href="' . $h($url) . '" style="display:inline-block;background:#F2684B;color:#ffffff;font-weight:700;text-decoration:none;padding:12px 24px;border-radius:10px">' . $h($label) . '</a></p>'
            . '<p style="margin:0 0 12px;font-size:12px;color:#6B7280">버튼이 눌리지 않으면 아래 주소를 복사해 주소창에 붙여 넣으세요.<br><a href="' . $h($url) . '" style="color:#6B7280;word-break:break-all">' . $h($url) . '</a></p>'
            . '<p style="margin:0;font-size:12px;color:#6B7280">' . $h($tail) . '</p>'
            . $sig['html'] . '</div></body></html>';
        $msg = Mail_sender::build(array('from' => $mail['user'], 'from_name' => $site, 'to' => $m['email'], 'subject' => '[' . $site . '] 비밀번호 재설정 안내', 'body' => $text, 'html' => $html));
        $sender = new Mail_sender();
        $ok = $sender->open(Mail_sender::config($mail)) && $sender->send($mail['user'], $m['email'], $msg['raw']);
        $sender->close();
        if (! $ok) log_message('error', 'password reset mail: ' . $sender->error);
    }

    public function reset()
    {
        // 메일 링크의 토큰은 세션에 옮기고 주소에서 지움 (방문 기록·외부 스크립트에 남지 않게)
        $t = (string) $this->input->get('t');
        if ($t !== '') {
            $this->session->set_userdata('pw_reset', $t);
            redirect('password/reset');
        }
        $m = $this->member_of_token($this->session->userdata('pw_reset'));
        $err = '';
        if ($m && $this->input->method() === 'post') {
            $pw = (string) $this->input->post('password');
            if (($p = $this->member_auth->password_problem($pw)) !== '') $err = $p;
            elseif ($pw !== (string) $this->input->post('password2')) $err = '비밀번호 확인이 일치하지 않습니다.';
            else {
                $this->member_auth->set_password($m['id'], $pw);
                $this->member_auth->forget_all($m['id']);   // 다른 기기의 '로그인 유지' 해제
                $this->member_auth->clear_login_fails();
                $this->session->unset_userdata(array('pw_reset', 'member_id'));
                $this->session->set_flashdata('ok', '비밀번호를 바꿨어요. 새 비밀번호로 로그인해 주세요.');
                redirect('login');
            }
        }
        $this->show('member/password_reset', '새 비밀번호 설정', array('valid' => $m !== NULL, 'error' => $err));
    }
}
