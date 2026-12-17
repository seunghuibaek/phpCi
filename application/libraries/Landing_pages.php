<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 로그인 후 첫 화면 설정: 고를 수 있는 목록과 이동 경로 확인.
 * 후보는 config/landing_pages.php + 노출 중인 게시판(관리자 > 게시판). 목록에 없는 값은 모두 무시하고 메인 화면으로 보냅니다.
 */
class Landing_pages
{
    const DEFAULT_PATH = '/';   // 설정하지 않았거나 고른 화면을 쓸 수 없으면 메인 화면
    private $CI;
    private $groups = NULL;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /** 묶음 이름 => array(경로 => 표시 이름) (게시판 포함) */
    public function groups()
    {
        if ($this->groups !== NULL) return $this->groups;
        $this->CI->config->load('landing_pages', TRUE, TRUE);
        $g = (array) $this->CI->config->item('landing_pages', 'landing_pages');
        $this->CI->load->model('board_model');
        $boards = array();
        if ($this->CI->board_model->ready()) {
            foreach ($this->CI->board_model->listed() as $k => $b) {
                if ($b['kind'] === 'diary') continue;   // 오늘이야기는 '서비스' 묶음에 이미 있음
                $boards['community/' . $k] = trim($b['icon'] . ' ' . $b['name']);
            }
        }
        if ($boards) $g['게시판'] = $boards;
        return $this->groups = $g;
    }

    public function valid($path)
    {
        $path = (string) $path;
        if ($path === '') return FALSE;
        foreach ($this->groups() as $items) if (isset($items[$path])) return TRUE;
        return FALSE;
    }

    public function label($path)
    {
        foreach ($this->groups() as $items) if (isset($items[(string) $path])) return $items[$path];
        return '메인 화면';
    }

    /** 저장된 값 -> redirect() 에 넘길 경로. 비었거나 목록에 없으면(꺼진 게시판 등) 메인 화면 */
    public function target($saved)
    {
        $saved = (string) $saved;
        if (! $this->valid($saved)) return self::DEFAULT_PATH;
        return $saved === 'home' ? '/' : $saved;
    }
}
