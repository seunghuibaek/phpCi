<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 일반 회원 인증 (관리자 Admin_auth 와 별개).
 * - 비밀번호는 password_hash, 로그인/가입 시도는 IP 해시 기준으로 제한
 * - 세션 키는 member_id (관리자 admin_id 와 섞이지 않음)
 */
class Member_auth
{
    const MAX_LOGIN_FAILS = 5;    // 이 횟수 이상 실패하면
    const LOGIN_WINDOW_MIN = 15;  // 이 시간(분) 동안 잠금
    const MAX_JOIN_TRIES = 10;    // 가입 시도 상한
    const JOIN_WINDOW_MIN = 60;
    const REMEMBER_COOKIE = 'bs_rm';   // 로그인 유지 쿠키 이름
    const REMEMBER_DAYS = 30;
    const MAX_TOKENS = 5;              // 한 회원이 동시에 가질 수 있는 '로그인 유지' 기기 수

    /** 닉네임으로 쓸 수 없는 단어(소문자 비교) */
    private static $reserved = array('admin', 'administrator', 'manager', 'master', 'system', 'root', 'staff', 'moderator', '관리자', '운영자', '운영진', '관리', '운영', '시스템', '탈퇴회원');

    private $CI;
    private $user = FALSE;

    public function __construct()
    {
        $this->CI =& get_instance();
        if (! isset($this->CI->session)) $this->CI->load->library('session');
    }

    private function ip_hash()
    {
        $local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
        $salt = isset($local['encryption_key']) ? $local['encryption_key'] : 'salt';
        return md5($this->CI->input->ip_address() . '|member|' . $salt);
    }

    /** 로그인한 회원 행(활성 상태만) 또는 NULL */
    public function current()
    {
        if ($this->user !== FALSE) return $this->user;
        $this->user = NULL;
        $id = (int) $this->CI->session->userdata('member_id');
        if ($id > 0) {
            $row = $this->CI->db->get_where('members', array('id' => $id, 'status' => 'active'))->row_array();
            if ($row) $this->user = $row;
            else $this->CI->session->unset_userdata('member_id');
        }
        return $this->user;
    }

    // ------------------------------------------------------------ 시도 제한
    private function count_attempts($kind, $minutes)
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
        return (int) $this->CI->db->query('SELECT COUNT(*) c FROM member_attempts WHERE ip_hash = ? AND kind = ? AND attempted_at > ?', array($this->ip_hash(), $kind, $since))->row()->c;
    }

    private function add_attempt($kind)
    {
        $this->CI->db->insert('member_attempts', array('ip_hash' => $this->ip_hash(), 'kind' => $kind, 'attempted_at' => date('Y-m-d H:i:s')));
    }

    public function login_locked() { return $this->count_attempts('login', self::LOGIN_WINDOW_MIN) >= self::MAX_LOGIN_FAILS; }
    public function join_locked() { return $this->count_attempts('join', self::JOIN_WINDOW_MIN) >= self::MAX_JOIN_TRIES; }
    public function note_join_try() { $this->add_attempt('join'); }

    // 비밀번호 찾기: 같은 IP 는 1시간에 10번, 같은 이메일은 1시간에 3번까지 메일 발송
    public function reset_ip_locked() { return $this->count_attempts('reset', 60) >= 10; }

    /** 요청을 기록하고, 이 이메일로 메일을 더 보내도 되면 TRUE */
    public function note_reset_try($email)
    {
        $this->add_attempt('reset');
        $key = md5('reset|' . $email);
        $since = date('Y-m-d H:i:s', time() - 3600);
        $n = (int) $this->CI->db->query("SELECT COUNT(*) c FROM member_attempts WHERE ip_hash = ? AND kind = 'resetmail' AND attempted_at > ?", array($key, $since))->row()->c;
        if ($n >= 3) return FALSE;
        $this->CI->db->insert('member_attempts', array('ip_hash' => $key, 'kind' => 'resetmail', 'attempted_at' => date('Y-m-d H:i:s')));
        return TRUE;
    }

    /** 비밀번호를 다시 정한 사람이 이전 실패 때문에 잠겨 있지 않게 */
    public function clear_login_fails() { $this->CI->db->delete('member_attempts', array('ip_hash' => $this->ip_hash(), 'kind' => 'login')); }

    // ------------------------------------------------------------ 로그인 / 로그아웃
    /** @return bool */
    public function attempt($email, $password)
    {
        if ($this->login_locked()) return FALSE;
        $row = $this->CI->db->get_where('members', array('email' => $this->normalize_email($email), 'status' => 'active'))->row_array();
        // 계정이 없어도 같은 시간이 걸리도록 더미 해시와 비교
        $hash = ($row && $row['password_hash']) ? $row['password_hash'] : '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyzABCDE';
        $ok = password_verify($password, $hash) && $row && $row['password_hash'];
        if (! $ok) {
            $this->add_attempt('login');
            return FALSE;
        }
        $this->CI->db->delete('member_attempts', array('ip_hash' => $this->ip_hash(), 'kind' => 'login'));
        $this->start_session((int) $row['id']);
        $upd = array('last_login' => date('Y-m-d H:i:s'));
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) $upd['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $this->CI->db->update('members', $upd, array('id' => $row['id']));
        return TRUE;
    }

    /** 세션 고정 방지를 위해 세션 ID 를 새로 발급하고 회원 번호를 기록 */
    public function start_session($member_id)
    {
        $this->CI->session->sess_regenerate(TRUE);
        $this->CI->session->set_userdata('member_id', (int) $member_id);
        $this->user = FALSE;
    }

    /** 관리자 로그인은 그대로 두고 회원 로그인만 해제 */
    public function logout()
    {
        $this->forget_current();
        $this->CI->session->unset_userdata('member_id');
        $this->CI->session->sess_regenerate(TRUE);
        $this->user = NULL;
    }

    // ------------------------------------------------------------ 로그인 유지 (자동 로그인)
    // 쿠키에는 '선택자.검증값'(무작위 hex)만 두고, DB 에는 검증값의 sha256 만 저장합니다. (DB 가 유출돼도 쿠키를 만들 수 없음)
    // 쿠키는 HttpOnly + SameSite=Lax (+HTTPS 이면 Secure). 로그아웃·비밀번호 변경·탈퇴·차단 시 무효화됩니다.

    private function cookie_secure()
    {
        return (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    }

    private function put_cookie($value, $expires)
    {
        if (headers_sent()) return;
        setcookie(self::REMEMBER_COOKIE, $value, array('expires' => $expires, 'path' => '/', 'secure' => $this->cookie_secure(), 'httponly' => TRUE, 'samesite' => 'Lax'));
        if ($value === '') unset($_COOKIE[self::REMEMBER_COOKIE]); else $_COOKIE[self::REMEMBER_COOKIE] = $value;
    }

    private function clear_remember_cookie()
    {
        $this->put_cookie('', time() - 86400);
    }

    /** 이 기기에서 로그인 유지를 켬 (로그인 직후 호출) */
    public function remember($member_id)
    {
        $member_id = (int) $member_id;
        $db = $this->CI->db;
        $now = date('Y-m-d H:i:s');
        $db->query('DELETE FROM member_tokens WHERE expires_at < ?', array($now));
        // 기기 수 제한: 오래된 것부터 지움
        $old = $db->query('SELECT id FROM member_tokens WHERE member_id = ? ORDER BY created_at DESC LIMIT 100 OFFSET ' . (self::MAX_TOKENS - 1), array($member_id))->result_array();
        foreach ($old as $o) $db->delete('member_tokens', array('id' => (int) $o['id']));

        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $exp = time() + self::REMEMBER_DAYS * 86400;
        $db->insert('member_tokens', array(
            'member_id' => $member_id, 'selector' => $selector, 'token_hash' => hash('sha256', $validator),
            'expires_at' => date('Y-m-d H:i:s', $exp), 'created_at' => $now, 'last_used' => $now,
        ));
        $this->put_cookie($selector . '.' . $validator, $exp);
    }

    /** 현재 기기의 로그인 유지 쿠키가 가리키는 행 (유효 형식일 때만) */
    private function cookie_parts()
    {
        $raw = (string) $this->CI->input->cookie(self::REMEMBER_COOKIE);
        return preg_match('/^([a-f0-9]{24})\.([a-f0-9]{64})$/', $raw, $m) ? array($m[1], $m[2]) : NULL;
    }

    /** 쿠키가 있는 기기인지 */
    public function has_remember_cookie()
    {
        return (string) $this->CI->input->cookie(self::REMEMBER_COOKIE) !== '';
    }

    /**
     * 세션이 없을 때 로그인 유지 쿠키로 회원을 복원. 성공하면 새 세션을 만들고 회원 행을, 아니면 NULL
     * 쿠키가 틀리거나 만료되었거나 차단/탈퇴한 회원이면 그 쿠키를 지움
     */
    public function login_from_cookie()
    {
        if (! $this->has_remember_cookie()) return NULL;
        $p = $this->cookie_parts();
        if ($p === NULL) { $this->clear_remember_cookie(); return NULL; }
        $db = $this->CI->db;
        $row = $db->get_where('member_tokens', array('selector' => $p[0]))->row_array();
        if (! $row) { $this->clear_remember_cookie(); return NULL; }
        if (strtotime($row['expires_at']) < time() || ! hash_equals($row['token_hash'], hash('sha256', $p[1]))) {
            $db->delete('member_tokens', array('id' => (int) $row['id']));   // 검증값이 틀리면(탈취 의심) 그 토큰은 폐기
            $this->clear_remember_cookie();
            return NULL;
        }
        $m = $db->get_where('members', array('id' => (int) $row['member_id'], 'status' => 'active'))->row_array();
        if (! $m) { $db->delete('member_tokens', array('id' => (int) $row['id'])); $this->clear_remember_cookie(); return NULL; }

        $this->start_session((int) $m['id']);
        $upd = array('last_used' => date('Y-m-d H:i:s'));
        // 만료가 절반 이하로 남으면 기간을 다시 늘림 (계속 쓰는 기기는 계속 유지)
        if (strtotime($row['expires_at']) - time() < self::REMEMBER_DAYS * 43200) {
            $exp = time() + self::REMEMBER_DAYS * 86400;
            $upd['expires_at'] = date('Y-m-d H:i:s', $exp);
            $this->put_cookie($p[0] . '.' . $p[1], $exp);
        }
        $db->update('member_tokens', $upd, array('id' => (int) $row['id']));
        $db->update('members', array('last_login' => date('Y-m-d H:i:s')), array('id' => (int) $m['id']));
        return $this->current();
    }

    /** 이 기기의 로그인 유지 해제 (로그아웃) */
    public function forget_current()
    {
        $p = $this->cookie_parts();
        if ($p !== NULL) $this->CI->db->delete('member_tokens', array('selector' => $p[0]));
        if ($this->has_remember_cookie()) $this->clear_remember_cookie();
    }

    /** 모든 기기의 로그인 유지 해제 (비밀번호 변경·탈퇴) */
    public function forget_all($member_id)
    {
        $this->CI->db->delete('member_tokens', array('member_id' => (int) $member_id));
    }

    // ------------------------------------------------------------ SNS 계정 연결 (member_identities)
    const PLACEHOLDER_DOMAIN = '@no-email.invalid';

    /** 이메일을 안 주는 SNS 로 가입하면 채워 두는 가짜 주소 (로그인·메일 발송에 쓰이지 않음, 화면에는 보이지 않음) */
    public function placeholder_email($provider, $uid)
    {
        return 'sns-' . $provider . '-' . substr(sha1($provider . '|' . $uid), 0, 16) . self::PLACEHOLDER_DOMAIN;
    }

    public static function is_placeholder_email($email)
    {
        return substr((string) $email, -strlen(self::PLACEHOLDER_DOMAIN)) === self::PLACEHOLDER_DOMAIN;
    }

    public function find_identity($provider, $uid)
    {
        return $this->CI->db->get_where('member_identities', array('provider' => (string) $provider, 'provider_uid' => (string) $uid))->row_array();
    }

    public function identities($member_id)
    {
        return $this->CI->db->order_by('id', 'ASC')->get_where('member_identities', array('member_id' => (int) $member_id))->result_array();
    }

    public function identity_of($member_id, $provider)
    {
        return $this->CI->db->get_where('member_identities', array('member_id' => (int) $member_id, 'provider' => (string) $provider))->row_array();
    }

    /** @return bool 연결 성공(이미 다른 곳에 연결돼 있으면 FALSE) */
    public function add_identity($member_id, $provider, $uid, $email)
    {
        $now = date('Y-m-d H:i:s');
        $this->CI->db->query('INSERT IGNORE INTO member_identities (member_id, provider, provider_uid, email, created_at, last_login) VALUES (?, ?, ?, ?, ?, ?)',
            array((int) $member_id, (string) $provider, (string) $uid, $email !== '' ? mb_substr($email, 0, 190) : NULL, $now, $now));
        return $this->CI->db->affected_rows() > 0;
    }

    public function touch_identity($identity_id)
    {
        $this->CI->db->update('member_identities', array('last_login' => date('Y-m-d H:i:s')), array('id' => (int) $identity_id));
    }

    public function remove_identity($member_id, $provider)
    {
        $this->CI->db->delete('member_identities', array('member_id' => (int) $member_id, 'provider' => (string) $provider));
    }

    /** SNS 연결을 풀어도 로그인할 방법이 남는지: 비밀번호가 있거나 다른 SNS 가 하나 더 있을 때 */
    public function can_unlink($member)
    {
        return ! empty($member['password_hash']) || count($this->identities((int) $member['id'])) >= 2;
    }

    /** SNS 로 가입: 비밀번호 없는 회원 생성 (이메일이 확인된 값이면 email_verified_at 기록) */
    public function create_social($email, $nickname, $email_verified)
    {
        $now = date('Y-m-d H:i:s');
        $this->CI->db->insert('members', array(
            'email' => $this->normalize_email($email), 'nickname' => trim($nickname), 'password_hash' => NULL, 'status' => 'active',
            'email_verified_at' => $email_verified ? $now : NULL, 'last_login' => $now, 'created_at' => $now,
        ));
        return (int) $this->CI->db->insert_id();
    }

    /** SNS 가 알려 준 별명을 우리 규칙(2~12자, 한글·영문·숫자·_)에 맞는 중복 없는 닉네임으로 */
    public function suggest_nickname($raw)
    {
        $base = mb_substr(preg_replace('/[^가-힣A-Za-z0-9_]/u', '', (string) $raw), 0, 12);
        if (mb_strlen($base) >= 2 && $this->nickname_problem($base) === '') return $base;
        for ($i = 0; $i < 12; $i++) {
            $c = (mb_strlen($base) >= 2 ? mb_substr($base, 0, 9) : 'user') . mt_rand(100, 999);
            if ($this->nickname_problem($c) === '') return $c;
        }
        return 'user' . mt_rand(100000, 999999);
    }

    // ------------------------------------------------------------ 가입 / 수정 / 탈퇴
    public function normalize_email($email)
    {
        return mb_strtolower(trim((string) $email));
    }

    public function create($email, $nickname, $password)
    {
        $this->CI->db->insert('members', array(
            'email' => $this->normalize_email($email), 'nickname' => trim($nickname),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active', 'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->CI->db->insert_id();
    }

    public function set_password($id, $password)
    {
        $this->CI->db->update('members', array('password_hash' => password_hash($password, PASSWORD_DEFAULT)), array('id' => (int) $id));
    }

    public function set_nickname($id, $nickname)
    {
        $this->CI->db->update('members', array('nickname' => trim($nickname)), array('id' => (int) $id));
    }

    /** 탈퇴: 개인정보(이메일·비밀번호·닉네임)와 게임 기록을 지우고 회원 행만 남김 (이후 이야기·댓글 연결용) */
    public function withdraw($id)
    {
        $this->CI->load->library('member_purge');
        $this->CI->member_purge->withdraw_data((int) $id);   // 데이터 삭제는 세션과 무관하게 Member_purge 에서 (웹훅도 같이 사용)
        $this->logout();
    }

    // ------------------------------------------------------------ 입력 검사 (문제가 있으면 안내 문구, 없으면 '')
    public function email_problem($email, $except_id = 0)
    {
        $e = $this->normalize_email($email);
        if ($e === '' || mb_strlen($e) > 190 || ! filter_var($e, FILTER_VALIDATE_EMAIL)) return '이메일 주소를 올바르게 입력하세요.';
        $row = $this->CI->db->select('id')->get_where('members', array('email' => $e))->row_array();
        if ($row && (int) $row['id'] !== (int) $except_id) return '이미 가입된 이메일입니다.';
        return '';
    }

    public function nickname_problem($nick, $except_id = 0)
    {
        $n = trim((string) $nick);
        $len = mb_strlen($n);
        if ($len < 2 || $len > 12) return '닉네임은 2~12자로 입력하세요.';
        if (! preg_match('/^[가-힣A-Za-z0-9_]+$/u', $n)) return '닉네임은 한글, 영문, 숫자, 밑줄(_)만 쓸 수 있어요.';
        if (in_array(mb_strtolower($n), self::$reserved, TRUE)) return '사용할 수 없는 닉네임입니다.';
        if (preg_match('/^탈퇴회원\d*$/u', $n)) return '사용할 수 없는 닉네임입니다.';
        $this->CI->load->library('content_filter');
        if ($this->CI->content_filter->has_profanity($n) || $this->CI->content_filter->filter_text($n)['hits'] > 0) return '사용할 수 없는 단어가 들어 있어요.';
        $row = $this->CI->db->select('id')->get_where('members', array('nickname' => $n))->row_array();
        if ($row && (int) $row['id'] !== (int) $except_id) return '이미 사용 중인 닉네임입니다.';
        return '';
    }

    /** 비밀번호 규칙: 8자 이상, 영문과 숫자 포함 (bcrypt 한계로 72바이트 이하) */
    public function password_problem($pw)
    {
        if (mb_strlen($pw) < 8) return '비밀번호는 8자 이상이어야 합니다.';
        if (strlen($pw) > 72) return '비밀번호가 너무 깁니다. 72바이트(영문 기준 72자) 이하로 입력하세요.';
        if (! preg_match('/[A-Za-z]/', $pw) || ! preg_match('/\d/', $pw)) return '비밀번호에 영문과 숫자를 함께 사용하세요.';
        return '';
    }
}
