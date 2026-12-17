<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/*
 * 서버별 설정 파일.
 * 이 파일을 local.php 로 복사한 뒤 값을 채우세요. (local.php 는 외부에 공개하지 마세요)
 * 웹호스팅에서는 FTP 로 올린 뒤 소유자만 읽도록(권한 600/640) 두는 것이 좋습니다.
 */
return array(
    // 사이트 주소 (끝에 / 없이). 비워 두면 접속한 주소로 자동 판단합니다.
    // 예) 'https://myid.ivyro.net'
    'base_url' => '',

    // MariaDB 접속 정보 (호스팅 관리 페이지에서 확인)
    'db' => array(
        'hostname' => 'localhost',
        'username' => 'username',
        'password' => 'password',
        'database' => 'database',
    ),

    // 임의의 긴 문자열 32자 이상 (예: https://www.random.org/strings/ 에서 생성)
    'encryption_key' => 'CHANGE_ME_TO_A_LONG_RANDOM_STRING_32+',

    // 문의 메일함 (관리자 > 문의 메일). 도메인 메일 계정의 IMAP 접속 정보. 비워 두면 메뉴에서 안내만 나옵니다.
    'mail' => array(
        'host' => 'mail.example.com',
        'port' => 993,
        'user' => 'contact@example.com',
        'pass' => '',
        // 'secure' => 'ssl',   // 'ssl'(993) / 'tls'(143 + STARTTLS) / 'none'(143, 암호화 없음·비권장). 생략하면 993=ssl, 그 외=tls
        // 'verify' => FALSE,   // 인증서 이름이 host 와 달라 연결이 안 될 때만
        // 답장 발송(SMTP): 계정·비밀번호는 위와 같은 값을 씁니다.
        // 'smtp_host' => '',       // 생략하면 host
        // 'smtp_port' => 587,      // 생략하면 587
        // 'smtp_secure' => 'auto', // 'auto'(서버가 지원하면 STARTTLS) / 'tls' / 'ssl'(465) / 'none'
        // 'sent_folder' => '',     // 보낸 편지함 폴더 이름. 생략하면 자동으로 찾고 없으면 Sent 를 만듭니다.
    ),

    // 관리자 최초 설치(/_manager/setup)에 필요한 설치 키. 관리자 계정을 만든 뒤에는 쓰이지 않습니다.
    'setup_key' => 'CHANGE_ME_SETUP_KEY',
);
