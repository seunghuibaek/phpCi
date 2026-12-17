<?php
// 로컬 개발용 라우터: php -S localhost:8080 tools/router.php
// 실제 파일(css, js, 이미지 등)은 그대로 내보내고, 나머지는 CodeIgniter(index.php)로 넘깁니다.
// (Apache/ivyro 에서는 .htaccess 가 같은 일을 하므로 이 파일은 쓰이지 않습니다.)
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath($root . $path);
if ($file !== false && is_file($file) && strpos($file, $root) === 0 && substr($file, -4) !== '.php') {
    return false;   // 내장 서버가 정적 파일로 처리
}
chdir($root);
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
require $root . '/index.php';
