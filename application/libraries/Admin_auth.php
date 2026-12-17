<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 관리자 인증: 비밀번호 해시(password_hash), 로그인 시도 제한, 세션 고정 방지
 */
class Admin_auth
{
    const MAX_FAILS = 5;       // 이 횟수 이상 실패하면
    const WINDOW_MIN = 15;     // 이 시간(분) 동안 잠금

    private $CI;
    private $user = FALSE;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    private function ip_hash()
    {
        $local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
        $salt = isset($local['encryption_key']) ? $local['encryption_key'] : 'salt';
        return md5($this->CI->input->ip_address() . '|' . $salt);
    }

    /** 로그인된 관리자 행 또는 NULL */
    public function current()
    {
        if ($this->user !== FALSE) return $this->user;
        $this->user = NULL;
        $id = (int) $this->CI->session->userdata('admin_id');
        if ($id > 0) {
            $row = $this->CI->db->get_where('admins', array('id' => $id))->row_array();
            if ($row) $this->user = $row;
        }
        return $this->user;
    }

    public function admin_count()
    {
        return (int) $this->CI->db->count_all('admins');
    }

    public function locked_out()
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . self::WINDOW_MIN . ' minutes'));
        $n = $this->CI->db->query('SELECT COUNT(*) c FROM login_attempts WHERE ip_hash = ? AND attempted_at > ?', array($this->ip_hash(), $since))->row()->c;
        return (int) $n >= self::MAX_FAILS;
    }

    /** @return bool */
    public function attempt($username, $password)
    {
        if ($this->locked_out()) return FALSE;
        $row = $this->CI->db->get_where('admins', array('username' => $username))->row_array();
        // 계정이 없어도 같은 시간이 걸리도록 더미 해시와 비교
        $hash = $row ? $row['password_hash'] : '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyzABCDE';
        $ok = password_verify($password, $hash) && $row;
        if (! $ok) {
            $this->CI->db->insert('login_attempts', array('ip_hash' => $this->ip_hash(), 'username' => mb_substr($username, 0, 50), 'attempted_at' => date('Y-m-d H:i:s')));
            return FALSE;
        }
        $this->CI->db->delete('login_attempts', array('ip_hash' => $this->ip_hash()));
        $this->CI->session->sess_regenerate(TRUE);
        $this->CI->session->set_userdata('admin_id', (int) $row['id']);
        $upd = array('last_login' => date('Y-m-d H:i:s'));
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) $upd['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $this->CI->db->update('admins', $upd, array('id' => $row['id']));
        $this->user = FALSE;
        return TRUE;
    }

    public function logout()
    {
        $this->CI->session->sess_destroy();
        $this->user = NULL;
    }

    public function create($username, $password)
    {
        $this->CI->db->insert('admins', array(
            'username' => $username, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'created_at' => date('Y-m-d H:i:s'),
        ));
        return $this->CI->db->insert_id();
    }

    public function set_password($id, $password)
    {
        $this->CI->db->update('admins', array('password_hash' => password_hash($password, PASSWORD_DEFAULT)), array('id' => (int) $id));
    }

    /** 비밀번호 규칙: 10자 이상, 영문과 숫자 포함 */
    public function password_problem($pw)
    {
        if (mb_strlen($pw) < 10) return '비밀번호는 10자 이상이어야 합니다.';
        if (! preg_match('/[A-Za-z]/', $pw) || ! preg_match('/\d/', $pw)) return '비밀번호에 영문과 숫자를 함께 사용하세요.';
        return '';
    }
}
