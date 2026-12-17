<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * settings 테이블(키-값) 접근. 한 요청 안에서는 한 번만 읽어 캐시합니다.
 */
class Settings
{
    private $CI;
    private $cache = NULL;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    private function load()
    {
        if ($this->cache !== NULL) return;
        $this->cache = array();
        $q = $this->CI->db->get('settings');
        if ($q) {
            foreach ($q->result_array() as $r) $this->cache[$r['skey']] = $r['svalue'];
        }
    }

    public function get($key, $default = '')
    {
        $this->load();
        return (isset($this->cache[$key]) && $this->cache[$key] !== NULL && $this->cache[$key] !== '') ? $this->cache[$key] : $default;
    }

    public function set($key, $value)
    {
        $this->load();
        $now = date('Y-m-d H:i:s');
        $sql = 'INSERT INTO settings (skey, svalue, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), updated_at = VALUES(updated_at)';
        $this->CI->db->query($sql, array($key, (string) $value, $now));
        $this->cache[$key] = (string) $value;
    }

    public function all()
    {
        $this->load();
        return $this->cache;
    }

    /** API 키: DB 설정 우선, 없으면 local.php 의 api_keys */
    public function api_key($name)
    {
        $v = trim($this->get('key_' . strtolower($name), ''));
        if ($v !== '') return $v;
        $local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
        return isset($local['api_keys'][$name]) ? trim($local['api_keys'][$name]) : '';
    }
}
