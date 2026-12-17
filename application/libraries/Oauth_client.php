<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SNS 로그인(OAuth 2.0 인증 코드 방식) 클라이언트: 네이버·카카오·구글
 *  1) authorize_url()  : 제공자 로그인 화면 주소 (state, 필요하면 PKCE 포함)
 *  2) fetch_profile()  : 돌아온 code 를 access token 으로 바꾸고 사용자 정보를 가져와 공통 형식으로 정리
 * 제공자 목록·주소는 config/oauth.php, 키는 설정(OAUTH_{NAVER|KAKAO|GOOGLE}_{ID|SECRET}).
 * 토큰은 사용자 정보를 읽는 데만 쓰고 저장하지 않습니다. 예외·로그에 시크릿이나 코드를 넣지 않습니다.
 */
class Oauth_client
{
    private $CI;
    private $providers;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('oauth', TRUE);
        $this->providers = (array) $this->CI->config->item('oauth_providers', 'oauth');
        if (! isset($this->CI->settings)) $this->CI->load->library('settings');
        $this->CI->load->library('http_client');
    }

    public function provider($key)
    {
        return isset($this->providers[$key]) ? $this->providers[$key] : NULL;
    }

    public function label($key)
    {
        return isset($this->providers[$key]) ? $this->providers[$key]['label'] : $key;
    }

    /** 모든 제공자의 이름: 키 => 이름 (사용 설정과 무관) */
    public function all_labels()
    {
        $out = array();
        foreach ($this->providers as $k => $p) $out[$k] = $p['label'];
        return $out;
    }

    public function client_id($key)     { return $this->CI->settings->api_key('OAUTH_' . strtoupper($key) . '_ID'); }
    private function client_secret($key) { return $this->CI->settings->api_key('OAUTH_' . strtoupper($key) . '_SECRET'); }

    /** ID 와 시크릿이 모두 있는 제공자만 사용 가능 */
    public function enabled($key)
    {
        return isset($this->providers[$key]) && $this->client_id($key) !== '' && $this->client_secret($key) !== '';
    }

    /** 사용 가능한 제공자: 키 => 이름 */
    public function enabled_list()
    {
        $out = array();
        foreach ($this->providers as $k => $p) if ($this->enabled($k)) $out[$k] = $p['label'];
        return $out;
    }

    /** 개발자센터에 등록할 Redirect URI */
    public function redirect_uri($key)
    {
        return site_url('oauth/' . $key . '/callback');
    }

    private static function b64url($bin)
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /** PKCE 검증값(code_verifier) 만들기 */
    public function new_verifier()
    {
        return self::b64url(random_bytes(48));
    }

    public function authorize_url($key, $state, $verifier = '')
    {
        $p = $this->providers[$key];
        $q = array('response_type' => 'code', 'client_id' => $this->client_id($key), 'redirect_uri' => $this->redirect_uri($key), 'state' => $state);
        if ($p['scope'] !== '') $q['scope'] = $p['scope'];
        if (! empty($p['pkce']) && $verifier !== '') {
            $q['code_challenge'] = self::b64url(hash('sha256', $verifier, TRUE));
            $q['code_challenge_method'] = 'S256';
        }
        if ($key === 'google') $q['prompt'] = 'select_account';
        return $p['authorize'] . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * 인증 코드를 사용자 정보로.
     * @return array array('uid' => string, 'email' => string, 'email_verified' => bool, 'nickname' => string)
     * @throws RuntimeException 토큰 교환·정보 조회에 실패하면
     */
    public function fetch_profile($key, $code, $verifier = '', $state = '')
    {
        $p = $this->providers[$key];
        $fields = array('grant_type' => 'authorization_code', 'code' => $code, 'client_id' => $this->client_id($key),
            'client_secret' => $this->client_secret($key), 'redirect_uri' => $this->redirect_uri($key));
        if ($key === 'naver') $fields['state'] = $state;
        if (! empty($p['pkce']) && $verifier !== '') $fields['code_verifier'] = $verifier;

        list($code1, $body) = $this->CI->http_client->post_form($p['token'], $fields);
        $tok = json_decode($body, TRUE);
        if (! is_array($tok) || empty($tok['access_token']) || ! is_string($tok['access_token']) || ! empty($tok['error'])) {
            $why = is_array($tok) && ! empty($tok['error']) ? (is_string($tok['error']) ? $tok['error'] : 'error') : 'no token';
            throw new RuntimeException('토큰 교환 실패 (HTTP ' . $code1 . ', ' . substr(preg_replace('/[^A-Za-z0-9_ .:-]/', '', $why), 0, 60) . ')');
        }
        list($code2, $pbody) = $this->CI->http_client->get_with_headers($p['profile'], array('Authorization: Bearer ' . $tok['access_token'], 'Accept: application/json'));
        $json = json_decode($pbody, TRUE);
        if ($code2 >= 400 || ! is_array($json)) throw new RuntimeException('사용자 정보 조회 실패 (HTTP ' . $code2 . ')');
        return $this->normalize($key, $json);
    }

    /** 제공자마다 다른 응답을 공통 형식으로. 고유 번호(uid)가 없으면 예외 */
    public function normalize($key, $j)
    {
        $uid = ''; $email = ''; $verified = FALSE; $nick = '';
        if ($key === 'naver') {
            $r = isset($j['response']) && is_array($j['response']) ? $j['response'] : array();
            if (isset($j['resultcode']) && (string) $j['resultcode'] !== '00') throw new RuntimeException('네이버 응답 오류 (' . substr(preg_replace('/[^0-9A-Za-z]/', '', (string) $j['resultcode']), 0, 10) . ')');
            $uid = isset($r['id']) ? (string) $r['id'] : '';
            $email = isset($r['email']) ? (string) $r['email'] : '';
            $verified = $email !== '';   // 네이버가 인증해 준 계정 이메일
            $nick = isset($r['nickname']) && $r['nickname'] !== '' ? (string) $r['nickname'] : (isset($r['name']) ? (string) $r['name'] : '');
        } elseif ($key === 'kakao') {
            $uid = isset($j['id']) ? (string) $j['id'] : '';
            $acc = isset($j['kakao_account']) && is_array($j['kakao_account']) ? $j['kakao_account'] : array();
            $email = isset($acc['email']) ? (string) $acc['email'] : '';
            $verified = $email !== '' && ! empty($acc['is_email_valid']) && ! empty($acc['is_email_verified']);
            if (isset($acc['profile']['nickname'])) $nick = (string) $acc['profile']['nickname'];
            elseif (isset($j['properties']['nickname'])) $nick = (string) $j['properties']['nickname'];
        } else {   // google, mock (OpenID Connect userinfo)
            $uid = isset($j['sub']) ? (string) $j['sub'] : '';
            $email = isset($j['email']) ? (string) $j['email'] : '';
            $verified = $email !== '' && (isset($j['email_verified']) && ($j['email_verified'] === TRUE || $j['email_verified'] === 'true'));
            $nick = isset($j['name']) ? (string) $j['name'] : '';
        }
        $uid = trim($uid);
        if ($uid === '' || strlen($uid) > 100 || ! preg_match('/^[A-Za-z0-9_\-.]+$/', $uid)) throw new RuntimeException('SNS 계정 식별 번호를 받지 못했어요.');
        $email = mb_strtolower(trim($email));
        if ($email !== '' && (mb_strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL))) { $email = ''; $verified = FALSE; }
        return array('uid' => $uid, 'email' => $email, 'email_verified' => $verified, 'nickname' => trim($nick));
    }
}
