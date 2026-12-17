<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends Manager_Controller
{
    protected $public_methods = array('login', 'setup');

    public function login()
    {
        if ($this->admin) redirect('_manager');
        if ($this->admin_auth->admin_count() === 0) redirect('_manager/auth/setup');

        $error = '';
        if ($this->input->method() === 'post') {
            if ($this->admin_auth->locked_out()) {
                $error = '로그인 시도가 너무 많습니다. 15분 뒤에 다시 시도하세요.';
            } elseif ($this->admin_auth->attempt(trim((string) $this->input->post('username')), (string) $this->input->post('password'))) {
                redirect('_manager');
            } else {
                $error = '아이디 또는 비밀번호가 올바르지 않습니다.';
            }
        }
        $this->load->view('_manager/login', array('error' => $error, 'csrf' => $this->csrf_token(), 'mode' => 'login'));
    }

    /** 최초 관리자 계정 생성: 관리자가 한 명도 없을 때만, config/local.php 의 setup_key 가 필요 */
    public function setup()
    {
        if ($this->admin_auth->admin_count() > 0) redirect('_manager/auth/login');
        $local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
        $key = isset($local['setup_key']) ? (string) $local['setup_key'] : '';
        $error = '';
        if ($key === '' || strpos($key, 'CHANGE_ME') === 0) {
            $error = 'application/config/local.php 의 setup_key 를 먼저 설정하세요.';
        } elseif ($this->input->method() === 'post') {
            $u = trim((string) $this->input->post('username'));
            $p = (string) $this->input->post('password');
            if (! hash_equals($key, (string) $this->input->post('setup_key'))) $error = '설치 키가 올바르지 않습니다.';
            elseif (! preg_match('/^[A-Za-z0-9_]{4,30}$/', $u)) $error = '아이디는 영문/숫자/밑줄 4~30자로 입력하세요.';
            elseif ($p !== (string) $this->input->post('password2')) $error = '비밀번호 확인이 일치하지 않습니다.';
            elseif (($pp = $this->admin_auth->password_problem($p)) !== '') $error = $pp;
            else {
                $this->admin_auth->create($u, $p);
                if ($this->settings->get('cron_token', '') === '') $this->settings->set('cron_token', bin2hex(random_bytes(20)));
                $this->flash_ok('관리자 계정이 만들어졌습니다. 로그인하세요.');
                redirect('_manager/auth/login');
            }
        }
        $this->load->view('_manager/login', array('error' => $error, 'csrf' => $this->csrf_token(), 'mode' => 'setup', 'ok' => ''));
    }

    public function logout()
    {
        if ($this->input->method() !== 'post') redirect('_manager');
        $this->admin_auth->logout();
        redirect('_manager/auth/login');
    }
}
