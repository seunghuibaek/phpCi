<?php
defined('BASEPATH') OR exit('No direct script access allowed');
// show_404() 용 오류 화면: 사이트 디자인(site.css)을 그대로 사용합니다.
$css = function_exists('base_url') ? base_url('assets/css/site.css') : '/assets/css/site.css';
$home = function_exists('site_url') ? site_url() : '/';
?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>페이지를 찾을 수 없습니다</title>
<link rel="stylesheet" href="<?= htmlspecialchars($css) ?>"></head>
<body><main>
<h1>페이지를 찾을 수 없습니다</h1>
<p>주소가 바뀌었거나 지난 행사·영화 페이지일 수 있어요.</p>
<p><a class="btn" href="<?= htmlspecialchars($home) ?>">홈으로 가기</a></p>
</main></body></html>
