<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 외부 API 호출용 간단한 HTTP 클라이언트 (curl 우선, 없으면 file_get_contents)
 * 예외 메시지에는 URL(=API 키가 들어 있음)을 넣지 않습니다.
 */
class Http_client
{
    /**
     * $opts: user_agent, accept (기본값은 예전 그대로)
     * 외부 응답을 기다리는 동안 MySQL 이 유휴 연결을 끊는(wait_timeout) 호스팅이 있어,
     * 호출이 끝날 때마다(실패해도) 연결을 확인하고 끊겼으면 다음 쿼리에서 다시 연결되게 한다.
     */
    public function get($url, $params = array(), $timeout = 25, $opts = array())
    {
        try { return $this->do_get($url, $params, $timeout, $opts); }
        finally { $this->db_alive(); }
    }

    private function db_alive()
    {
        if (! function_exists('get_instance')) return;
        $CI = get_instance();
        if ($CI && isset($CI->db) && is_object($CI->db) && $CI->db->conn_id) {
            try { $CI->db->reconnect(); } catch (Throwable $e) { /* 다음 쿼리가 알아서 다시 연결 시도 */ }
        }
    }

    private function do_get($url, $params, $timeout, $opts)
    {
        $ua = isset($opts['user_agent']) ? $opts['user_agent'] : 'ContentsHub/1.0 (+site)';
        $accept = isset($opts['accept']) ? $opts['accept'] : 'application/json, */*';
        if ($params) $url .= (strpos($url, '?') === FALSE ? '?' : '&') . http_build_query($params);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => TRUE,
                CURLOPT_FOLLOWLOCATION => TRUE,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_ENCODING       => '',
                CURLOPT_USERAGENT      => $ua,
                CURLOPT_HTTPHEADER     => array('Accept: ' . $accept),
            ));
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === FALSE) throw new RuntimeException('네트워크 오류: ' . $err);
            return array($code, $body);
        }

        $ctx = stream_context_create(array('http' => array('timeout' => $timeout, 'ignore_errors' => TRUE, 'header' => "User-Agent: {$ua}\r\nAccept: {$accept}\r\n")));
        $body = @file_get_contents($url, FALSE, $ctx);
        if ($body === FALSE) throw new RuntimeException('네트워크 오류: 외부 접속이 허용되지 않았거나 응답이 없습니다.');
        $code = 200;
        if (! empty($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) $code = (int) $m[1];
        return array($code, $body);
    }

    /** JSON 응답을 배열로. HTTP 오류나 JSON 아님이면 예외 */
    public function get_json($url, $params = array(), $timeout = 25)
    {
        list($code, $body) = $this->get($url, $params, $timeout);
        $data = json_decode($body, TRUE);
        if ($data === NULL && json_last_error() !== JSON_ERROR_NONE) {
            $snippet = mb_substr(trim(strip_tags($body)), 0, 100);
            throw new RuntimeException("JSON 이 아닌 응답 (HTTP {$code}): {$snippet}", $code);
        }
        if ($code >= 400 && ! is_array($data)) throw new RuntimeException("HTTP {$code}", $code);
        return array($code, $data);
    }

    /**
     * 폼 형식 POST (OAuth 토큰 교환 등). 반환: array(HTTP 코드, 본문). 오류 메시지에 전송 값(시크릿)을 넣지 않음.
     * 인증서 검증은 항상 켭니다.
     */
    public function post_form($url, $fields, $headers = array(), $timeout = 20)
    {
        if (! function_exists('curl_init')) throw new RuntimeException('서버에 cURL 이 없어 외부 로그인을 쓸 수 없어요.');
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => TRUE, CURLOPT_POSTFIELDS => http_build_query($fields, '', '&'), CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_FOLLOWLOCATION => FALSE, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => TRUE, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_USERAGENT => 'ContentsHub/1.0 (+site)',
            CURLOPT_HTTPHEADER => array_merge(array('Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'), $headers),
        ));
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === FALSE) throw new RuntimeException('네트워크 오류: ' . preg_replace('/https?:\/\/\S+/', '(주소 생략)', $err));
        return array($code, $body);
    }

    /** 헤더(Authorization 등)를 붙인 GET. 반환: array(HTTP 코드, 본문) */
    public function get_with_headers($url, $headers = array(), $timeout = 20)
    {
        if (! function_exists('curl_init')) throw new RuntimeException('서버에 cURL 이 없어 외부 로그인을 쓸 수 없어요.');
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_FOLLOWLOCATION => FALSE, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => TRUE, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_USERAGENT => 'ContentsHub/1.0 (+site)', CURLOPT_HTTPHEADER => $headers,
        ));
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === FALSE) throw new RuntimeException('네트워크 오류: ' . preg_replace('/https?:\/\/\S+/', '(주소 생략)', $err));
        return array($code, $body);
    }
}
