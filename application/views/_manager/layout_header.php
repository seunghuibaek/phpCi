<?php
$cur = strtolower($active);
$iconWait = 0;
if ($this->db->table_exists('member_icons')) $iconWait = (int) $this->db->where('status', 'pending')->count_all_results('member_icons');
$menu = array(
    array('dashboard', '', '📊', '대시보드'),
    array('posts', 'posts', '✍️', '글 관리'),
    array('categories', 'categories', '🗂️', '카테고리'),
    array('api', 'api', '🔄', 'API 갱신'),
    array('data', 'data', '🗃️', '수집 데이터'),
    array('site_pages', 'site_pages', '📄', '안내 페이지'),
    array('members', 'members', '👥', '회원 관리'),
    array('messages', 'messages', '💌', '쪽지'),
    array('icons', 'icons', '🙂', '프로필 아이콘'),
    array('banners', 'banners', '🖼️', '메인 배너'),
    array('boards', 'boards', '💬', '게시판'),
    array('moderation', 'moderation', '🛡️', '신고·필터'),
    array('inbox', 'inbox', '✉️', '문의 메일'),
    array('site_settings', 'site_settings', '⚙️', '설정'),
    array('server_info', 'server_info', '🖥️', '서버 정보'),
);
?><!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($page_title) ?> - 관리자</title>
<link rel="stylesheet" href="<?= asset('assets/css/manager.css') ?>">
</head>
<body>
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= mgr_url() ?>">관리자<small><?= e($this->settings->get('site_name', '')) ?></small></a>
    <nav>
      <?php foreach ($menu as $m): ?>
        <a href="<?= mgr_url($m[1]) ?>" class="<?= $cur === $m[0] ? 'on' : '' ?>"><span><?= $m[2] ?></span><?= e($m[3]) ?><?= ($m[0] === 'icons' && $iconWait > 0) ? ' <b class="navbadge">' . $iconWait . '</b>' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="<?= site_url() ?>" target="_blank" rel="noopener">사이트 보기 ↗</a>
      <form method="post" action="<?= mgr_url('auth/logout') ?>"><?= csrf_input($csrf) ?><button type="submit" class="linkbtn"><?= e($admin['username']) ?> 로그아웃</button></form>
    </div>
  </aside>
  <main class="content">
    <header class="top"><h1><?= e($page_title) ?></h1></header>
    <?php if ($flash_ok): ?><div class="alert ok"><?= e($flash_ok) ?></div><?php endif; ?>
    <?php if ($flash_err): ?><div class="alert err"><?= e($flash_err) ?></div><?php endif; ?>
