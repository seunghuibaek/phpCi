<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SNS 로그인 제공자 설정 (OAuth 2.0 인증 코드 방식).
 * 클라이언트 ID/시크릿은 여기에 적지 않고 관리자 > 설정 > SNS 로그인 (또는 local.php 의 api_keys)에 넣습니다.
 *   키 이름: OAUTH_NAVER_ID / OAUTH_NAVER_SECRET, OAUTH_KAKAO_ID / OAUTH_KAKAO_SECRET, OAUTH_GOOGLE_ID / OAUTH_GOOGLE_SECRET
 * 각 개발자센터에 등록할 Redirect URI:  {사이트주소}/oauth/{naver|kakao|google}/callback
 *
 *  authorize / token / profile : 각 서비스의 인증·토큰·사용자 정보 주소
 *  scope  : 요청할 정보 범위 ('' 이면 보내지 않고 개발자센터의 동의 항목 설정을 따름)
 *  pkce   : S256 PKCE 사용 여부
 */
$config['oauth_providers'] = array(
    'naver' => array(
        'label' => '네이버', 'scope' => '', 'pkce' => FALSE,
        'authorize' => 'https://nid.naver.com/oauth2.0/authorize',
        'token'     => 'https://nid.naver.com/oauth2.0/token',
        'profile'   => 'https://openapi.naver.com/v1/nid/me',
    ),
    'kakao' => array(
        'label' => '카카오', 'scope' => '', 'pkce' => FALSE,
        'authorize' => 'https://kauth.kakao.com/oauth/authorize',
        'token'     => 'https://kauth.kakao.com/oauth/token',
        'profile'   => 'https://kapi.kakao.com/v2/user/me',
    ),
    'google' => array(
        'label' => 'Google', 'scope' => 'openid email profile', 'pkce' => TRUE,
        'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
        'token'     => 'https://oauth2.googleapis.com/token',
        'profile'   => 'https://openidconnect.googleapis.com/v1/userinfo',
    ),
);

// 개발 PC 전용 가짜 제공자(시험용): local.php 의 'oauth_mock' => 'http://localhost:포트' 또는 환경변수 CI_OAUTH_MOCK 이 있을 때만 생김.
// 운영 서버에는 둘 다 넣지 마세요. (가짜 제공자의 ID/시크릿은 key_oauth_mock_id / key_oauth_mock_secret 설정으로 따로 켜야 보임)
$_oauth_local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
$_oauth_mock = ! empty($_oauth_local['oauth_mock']) ? $_oauth_local['oauth_mock'] : (string) getenv('CI_OAUTH_MOCK');
if ($_oauth_mock !== '' && preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', rtrim($_oauth_mock, '/'))) {   // 내 PC 주소일 때만
    $_m = rtrim($_oauth_mock, '/');
    $config['oauth_providers']['mock'] = array(
        'label' => '시험용(mock)', 'scope' => 'openid email profile', 'pkce' => TRUE,
        'authorize' => $_m . '/authorize', 'token' => $_m . '/token', 'profile' => $_m . '/userinfo',
    );
}
unset($_oauth_local, $_oauth_mock, $_m);
