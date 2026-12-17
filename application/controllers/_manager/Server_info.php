<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 서버 정보: DB 연결 상태, 디스크·업로드 용량, PHP 환경, 사이트 데이터 규모.
 * 읽기 전용입니다. (쓰기 가능 여부 확인용 임시 파일만 만들고 바로 지움)
 * 호스팅 업체가 DB 정보 조회(information_schema, SHOW STATUS)를 막아 두었으면 해당 항목은 '확인 불가'로 나옵니다.
 */
class Server_info extends Manager_Controller
{
    const SCAN_LIMIT = 30000;   // 폴더 크기 계산 때 훑는 최대 파일 수 (넘으면 '이상'으로 표시)

    public function index()
    {
        $this->render('_manager/server_info', array(
            'db' => $this->db_info(),
            'disk' => $this->disk_info(),
            'groups' => array(
                'PHP · 서버 환경' => $this->env_rows(),
                '폴더 쓰기 권한' => $this->dir_rows(),
                '사이트 데이터 규모' => $this->data_rows(),
            ),
        ), '서버 정보');
    }

    private function row($label, $status, $value, $note = '')
    {
        return array('label' => $label, 'status' => $status, 'value' => $value, 'note' => $note);
    }

    private function ini_bytes($v)
    {
        $v = trim((string) $v);
        if ($v === '' || $v === '-1') return -1;
        $n = (float) $v;
        switch (strtolower(substr($v, -1))) {
            case 'g': $n *= 1024;
            case 'm': $n *= 1024;
            case 'k': $n *= 1024;
        }
        return (int) $n;
    }

    // ------------------------------------------------------------ DB
    private function scalar($sql, $bind = array())
    {
        $q = $this->db->query($sql, $bind);
        if (! $q) return NULL;
        $r = $q->row_array();
        return $r ? reset($r) : NULL;
    }

    private function db_info()
    {
        $info = array('ok' => FALSE, 'rows' => array(), 'tables' => array(), 'size' => NULL, 'error' => '');
        $t0 = microtime(TRUE);
        $q = $this->db->query('SELECT 1');
        $ms = (microtime(TRUE) - $t0) * 1000;
        if (! $q) {
            $e = $this->db->error();
            $info['error'] = trim(($e['code'] ?? '') . ' ' . ($e['message'] ?? '')) ?: '연결하지 못했습니다.';
            return $info;
        }
        $info['ok'] = TRUE;
        $info['ms'] = $ms;
        $r = array();
        $r[] = $this->row('연결 상태', 'ok', '정상', sprintf('간단한 질의 응답 %.1f ms', $ms) . ($ms > 500 ? ' (느림)' : ''));
        if ($ms > 500) $r[0]['status'] = 'warn';
        $r[] = $this->row('DB 서버 버전', 'info', (string) $this->scalar('SELECT VERSION()'), $this->db->conn_id instanceof mysqli ? (string) $this->db->conn_id->host_info : '');
        $r[] = $this->row('접속 DB', 'info', (string) $this->scalar('SELECT DATABASE()'));
        $cs = $this->scalar('SELECT @@character_set_database');
        $r[] = $this->row('문자셋', $cs === 'utf8mb4' ? 'ok' : 'warn', (string) $cs . ' / ' . $this->scalar('SELECT @@collation_database'), '이모지·한글 저장에는 utf8mb4 권장');
        $r[] = $this->row('DB 시간대', 'info', (string) $this->scalar('SELECT @@session.time_zone') . ' · 지금 ' . $this->scalar('SELECT NOW()'), 'PHP 시간 ' . date('Y-m-d H:i:s') . ' (' . date_default_timezone_get() . ')');
        $up = $this->db->query("SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime','Threads_connected')");
        if ($up) {
            $st = array();
            foreach ($up->result_array() as $x) $st[$x['Variable_name']] = (int) $x['Value'];
            if (isset($st['Uptime'])) $r[] = $this->row('DB 서버 가동 시간', 'info', $this->duration($st['Uptime']));
            if (isset($st['Threads_connected'])) $r[] = $this->row('현재 연결 수', 'info', (string) $st['Threads_connected'], '호스팅 업체의 동시 접속 제한에 가까워지면 느려질 수 있음');
        }
        $info['rows'] = $r;

        $tb = $this->db->query('SELECT table_name AS name, table_rows AS n, data_length + index_length AS bytes FROM information_schema.TABLES WHERE table_schema = DATABASE() ORDER BY bytes DESC');
        if ($tb) {
            $info['tables'] = $tb->result_array();
            $info['size'] = array_sum(array_column($info['tables'], 'bytes'));
        }
        return $info;
    }

    private function duration($s)
    {
        $d = intdiv($s, 86400); $h = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60);
        return ($d ? $d . '일 ' : '') . ($d || $h ? $h . '시간 ' : '') . $m . '분';
    }

    // ------------------------------------------------------------ 디스크·업로드
    private function dir_size($dir, &$files, &$capped)
    {
        $size = 0;
        if (! is_dir($dir)) return 0;
        try {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (! $f->isFile()) continue;
                if (++$files > self::SCAN_LIMIT) { $capped = TRUE; break; }
                $size += $f->getSize();
            }
        } catch (Throwable $e) {
        }
        return $size;
    }

    private function disk_info()
    {
        $out = array('total' => NULL, 'free' => NULL, 'folders' => array());
        $t = @disk_total_space(FCPATH); $f = @disk_free_space(FCPATH);
        if ($t !== FALSE && $f !== FALSE && $t > 0) { $out['total'] = (float) $t; $out['free'] = (float) $f; }
        foreach (array('uploads' => FCPATH . 'uploads', '로그 (application/logs)' => APPPATH . 'logs', '캐시 (application/cache)' => APPPATH . 'cache') as $name => $dir) {
            $n = 0; $capped = FALSE;
            $bytes = $this->dir_size($dir, $n, $capped);
            $out['folders'][] = array('name' => $name, 'bytes' => $bytes, 'files' => $n, 'capped' => $capped, 'exists' => is_dir($dir));
        }
        // 이야기 사진은 DB에도 크기가 기록되어 있음
        $imgs = $this->db->query('SELECT COUNT(*) n, COALESCE(SUM(bytes), 0) b FROM diary_images');
        $out['diary_images'] = $imgs ? $imgs->row_array() : NULL;
        return $out;
    }

    // ------------------------------------------------------------ PHP·서버
    private function env_rows()
    {
        $r = array();
        $r[] = $this->row('PHP 버전', version_compare(PHP_VERSION, '8.0', '>=') ? 'ok' : 'warn', PHP_VERSION, '실행 방식(SAPI): ' . PHP_SAPI);
        $r[] = $this->row('웹 서버', 'info', (string) ($this->input->server('SERVER_SOFTWARE') ?: '알 수 없음'), PHP_OS_FAMILY);
        $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $r[] = $this->row('현재 접속 방식', $https ? 'ok' : 'warn', $https ? 'HTTPS' : 'HTTP', 'SNS 로그인 주소는 보통 HTTPS 필요');
        $r[] = $this->row('서버 시간', 'info', date('Y-m-d H:i:s'), date_default_timezone_get());
        $mem = $this->ini_bytes(ini_get('memory_limit'));
        $up = $this->ini_bytes(ini_get('upload_max_filesize'));
        $post = $this->ini_bytes(ini_get('post_max_size'));
        $r[] = $this->row('memory_limit', ($mem === -1 || $mem >= 128 * 1048576) ? 'ok' : 'warn', ini_get('memory_limit'), '큰 사진을 줄일 때 필요. 128M 이상 권장');
        $r[] = $this->row('upload_max_filesize', ($up === -1 || $up >= 8 * 1048576) ? 'ok' : 'warn', ini_get('upload_max_filesize'), '사진 한 장의 최대 크기. 8M 이상 권장');
        $r[] = $this->row('post_max_size', ($post === -1 || $post >= 8 * 1048576) ? 'ok' : 'warn', ini_get('post_max_size'), 'upload_max_filesize 이상이어야 함');
        $r[] = $this->row('max_execution_time', 'info', ini_get('max_execution_time') . '초', '이미지 변환·외부 호출 제한 시간');
        $r[] = $this->row('OPcache', function_exists('opcache_get_status') && ini_get('opcache.enable') ? 'ok' : 'info', (function_exists('opcache_get_status') && ini_get('opcache.enable')) ? '사용 중' : '꺼짐/없음', '켜져 있으면 PHP 파일 읽기가 빨라짐');
        foreach (array('mysqli' => 'DB', 'mbstring' => '한글 처리', 'curl' => '외부 API·SNS 로그인', 'openssl' => 'HTTPS', 'json' => 'JSON', 'fileinfo' => '업로드 파일 검사', 'gd' => '이미지 변환', 'exif' => '사진 회전 보정') as $ext => $why) {
            $r[] = $this->row('확장: ' . $ext, extension_loaded($ext) ? 'ok' : ($ext === 'exif' ? 'warn' : 'fail'), extension_loaded($ext) ? '사용 가능' : '없음', $why);
        }
        $webp = function_exists('imagewebp') && extension_loaded('gd') && ! empty(gd_info()['WebP Support']);
        $r[] = $this->row('WebP 저장', $webp ? 'ok' : 'fail', $webp ? '지원' : '미지원', '이야기 사진을 WebP 로 변환할 때 필요');
        return $r;
    }

    private function dir_rows()
    {
        $r = array();
        foreach (array('uploads/ (이야기 사진)' => FCPATH . 'uploads', 'application/logs/ (오류 기록)' => APPPATH . 'logs', 'application/cache/' => APPPATH . 'cache') as $name => $dir) {
            if (! is_dir($dir)) { $r[] = $this->row($name, 'info', '폴더 없음', ''); continue; }
            $ok = $this->try_write($dir);
            $r[] = $this->row($name, $ok ? 'ok' : 'fail', $ok ? '쓰기 가능' : '쓰기 불가', $ok ? '' : '폴더 권한을 755(안 되면 777)로');
        }
        return $r;
    }

    private function try_write($dir)
    {
        $f = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.write_test_' . bin2hex(random_bytes(4));
        $ok = @file_put_contents($f, 'x') !== FALSE;
        if ($ok) @unlink($f);
        return $ok;
    }

    // ------------------------------------------------------------ 사이트 데이터
    private function data_rows()
    {
        $r = array();
        foreach (array('members' => array('회원', '탈퇴한 회원도 한 줄씩 남음'), 'diaries' => array('이야기', ''), 'diary_comments' => array('이야기 댓글', ''),
                       'posts' => array('블로그 글', ''), 'visits' => array('방문 기록', '관리자 > 설정의 보관 기간이 지나면 자동 삭제')) as $t => $meta) {
            $n = $this->scalar('SELECT COUNT(*) FROM `' . $t . '`');
            $r[] = $this->row($meta[0], $n === NULL ? 'warn' : 'info', $n === NULL ? '확인 불가' : number_format((int) $n) . '건', $meta[1]);
        }
        $last = $this->scalar('SELECT MAX(visited_at) FROM visits');
        $r[] = $this->row('마지막 방문 기록', 'info', $last ? (string) $last : '없음', '기록이 멈췄다면 방문 로그나 DB 쓰기를 확인');
        $err = $this->latest_error_log();
        $r[] = $this->row('최근 오류 기록', $err === NULL ? 'ok' : 'warn', $err === NULL ? '없음' : $err['when'], $err === NULL ? 'application/logs 에 ERROR 가 없음' : $err['line']);
        return $r;
    }

    /** 가장 최근 로그 파일에서 마지막 ERROR 한 줄 */
    private function latest_error_log()
    {
        $files = glob(APPPATH . 'logs/log-*.php') ?: array();
        rsort($files);
        foreach (array_slice($files, 0, 3) as $f) {
            if (filesize($f) > 5 * 1048576) continue;   // 너무 큰 파일은 읽지 않음
            $lines = array_reverse(file($f, FILE_IGNORE_NEW_LINES) ?: array());
            foreach ($lines as $ln) {
                if (strpos($ln, 'ERROR - ') === 0) return array('when' => substr($ln, 8, 19), 'line' => mb_substr(trim(substr($ln, 30)), 0, 160));
            }
        }
        return NULL;
    }
}
