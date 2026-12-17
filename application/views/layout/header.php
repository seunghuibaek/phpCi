<?php
$path = '/' . trim($this->uri->uri_string(), '/');
$canon = $canonical !== '' ? $canonical : site_url(trim($this->uri->uri_string(), '/'));
if (strpos($canon, 'http') !== 0) $canon = site_url(ltrim($canon, '/'));
// 주 메뉴 (매거진형 리뉴얼: 4~5개로 압축). 세 번째 값 = 이 경로로 시작하면 '현재 메뉴' 표시, 네 번째 = 함께 표시할 경로(정규식)
$nav = array(
    array('/travel/', '여행·축제', '/travel'),
    array('/show/', '공연·영화', '/show', '#^/(movies|exhibit)#'),
    array('/play/', '놀이터', '/play', '#^/(test|lotto|game|puzzle|arcade|board|daily|today|week|year|saju|tarot)#'),
    array('/stories/', '매거진', '/stories'),   // 운영자가 쓰는 기획 글
    array('/diary/', '오늘이야기', '/diary'),
);
$cmenu = community_menu();   // 관리자 > 게시판 에서 노출한 게시판이 하나라도 있을 때만 '커뮤니티' 메뉴를 보여 줌
if ($cmenu) $nav[] = array('/community/', '커뮤니티', '/community', '#^/community#');
?><!doctype html>
<html lang="ko" data-season="<?= e(current_season()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e($site_name) ?> RSS" href="<?= e(site_url('rss.xml')) ?>">
<?php /* 사이트 아이콘 (시안 C 말풍선 속 해돋이, tools/build_icons.php 로 생성) */ ?>
<link rel="icon" href="<?= asset('assets/favicon.ico') ?>" sizes="any">
<link rel="icon" href="<?= asset('assets/icon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= asset('assets/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= asset('assets/site.webmanifest') ?>">
<meta name="theme-color" content="#F2684B">
<?php if ($noindex): ?><meta name="robots" content="noindex"><?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($site_name) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<?php
// 공유 미리보기 이미지: 페이지가 지정하지 않으면 사이트 기본 이미지 (assets/og/, tools/build_og_images.php 로 생성)
$ogi = $og_image !== '' ? $og_image : base_url('assets/og/default.jpg');
if (strpos($ogi, 'http') !== 0 && strpos($ogi, '//') !== 0) $ogi = base_url(ltrim($ogi, '/'));
$ogi_own = strpos($ogi, base_url('assets/og/')) === 0;   // 우리가 만든 1200x630 이미지면 크기 정보도 알려 줌
?>
<meta property="og:image" content="<?= e($ogi) ?>">
<?php if ($ogi_own): ?><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><?php endif; ?>
<meta property="og:locale" content="ko_KR">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="preconnect" href="https://hangeul.pstatic.net" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="https://cdn.jsdelivr.net/gh/projectnoonnu/2408-3@1.0/Paperlogy-8ExtraBold.woff2" crossorigin><!-- 홈·제목 글꼴(LCP 글자)을 CSS 보다 먼저 받아 글꼴이 바뀌는 깜빡임을 줄임 -->
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>"><!-- 리뉴얼 디자인 레이어: 이 줄을 지우면 예전 디자인 -->
<link rel="stylesheet" href="<?= asset('assets/css/modern.css') ?>"><!-- 매거진·포털형 리뉴얼(2026-11): 이 줄을 지우면 바로 위 theme.css 디자인 -->
<link rel="stylesheet" href="<?= asset('assets/css/detail.css') ?>"><!-- 상세 화면 카드 + 마우스 올림 효과(2026-12): 이 줄을 지우면 바로 위 modern.css 디자인 -->
<?= $adsense /* 관리자 > 설정에서 입력한 애드센스/애널리틱스 스니펫 */ ?>
</head>
<body class="<?= e($body_class) ?>"<?= ! empty($member) ? ' data-score-url="' . e(site_url('record/save')) . '" data-daily-url="' . e(site_url('record/daily')) . '"' : '' ?><?= ! empty($kakao_js) ? ' data-kakao-key="' . e($kakao_js) . '"' : '' ?><?= ! empty($kakao_map) ? ' data-kakao-map-key="' . e($kakao_map) . '"' : '' ?>>
<?php
$wk = array('일', '월', '화', '수', '목', '금', '토');
$hello = array('느긋한 일요일, 내일을 위한 쉼표 하나', '새로운 한 주, 천천히 시작해요', '오늘도 작은 이야기 하나 남겨 볼까요', '한 주의 중간, 잠깐 쉬어 가요', '오늘 하루는 어떤 이야기였나요', '주말이 한 걸음 앞으로 다가왔어요', '느긋한 토요일, 가볼 만한 곳을 찾아봐요');
$dow = (int) date('w');
?>
<div class="utilbar"><div class="ub-in">
  <span class="ub-date"><?= date('Y년 n월 j일') ?> <?= $wk[$dow] ?>요일</span>
  <span class="ub-greet"><?= e($hello[$dow]) ?></span>
  <span class="ub-links"><a href="<?= site_url('about') ?>">사이트 소개</a><a href="<?= site_url('contact') ?>">문의</a><a href="<?= site_url('privacy') ?>">개인정보처리방침</a></span>
</div></div>
<header class="site-header">
  <div class="hd-in">
    <a href="<?= site_url() ?>" class="logo"><img class="logo-mark" src="<?= asset('assets/logo.png') ?>" alt="<?= e($site_name) ?> 로고" width="28" height="28"><span class="logo-text"><?= e($site_name) ?></span></a>
    <nav class="gnb" aria-label="주 메뉴">
      <?php foreach ($nav as $n): ?>
        <a href="<?= site_url(ltrim($n[0], '/')) ?>" class="<?= (strpos($path, $n[2]) === 0 || (! empty($n[3]) && preg_match($n[3], $path))) ? 'on' : '' ?>"><?= e($n[1]) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="hd-right">
      <button class="hd-search" id="hd-search" type="button" aria-label="검색" aria-expanded="false" aria-controls="search-panel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
      <a class="hd-btn hd-about" href="<?= site_url('about') ?>">소개</a>
      <?php if (! empty($member)): $nu = notif_unread($member); $mu = msg_unread($member); ?><?php if ($mu !== NULL): ?><a class="hd-btn hd-bell" href="<?= site_url('messages') ?>" aria-label="쪽지<?= $mu ? ' ' . (int) $mu . '개' : '' ?>">✉️<?= $mu ? '<span class="bell-n">' . ($mu > 99 ? '99+' : (int) $mu) . '</span>' : '' ?></a><?php endif; ?><a class="hd-btn hd-bell" href="<?= site_url('notifications') ?>" aria-label="알림<?= $nu ? ' ' . (int) $nu . '개' : '' ?>">🔔<?= $nu ? '<span class="bell-n">' . ($nu > 99 ? '99+' : (int) $nu) . '</span>' : '' ?></a><a class="hd-btn hd-member" href="<?= site_url('mypage') ?>"><?= e($member['nickname']) ?></a><form class="hd-logout" method="post" action="<?= site_url('logout') ?>"><input type="hidden" name="csrf_token" value="<?= e($logout_csrf) ?>"><button class="hd-btn" type="submit">로그아웃</button></form><?php else: ?><a class="hd-btn hd-join" href="<?= site_url('join') ?>" title="기록 저장 · 찜하기 · 글쓰기">회원가입</a><a class="hd-btn hd-member hd-cta" href="<?= site_url('login') ?>">로그인</a><?php endif; ?>
      <button class="burger" id="burger" aria-label="메뉴 열기" aria-expanded="false" aria-controls="drawer"><span></span><span></span><span></span></button>
    </div>
  </div>
  <div class="search-panel" id="search-panel" hidden>
    <div class="sp-in">
      <form class="sp-form" method="get" action="<?= site_url('search') ?>" role="search" id="sp-form">
        <select id="sp-where" aria-label="검색할 곳">
          <option value="<?= site_url('search') ?>">전체</option>
          <option value="<?= site_url('travel/list') ?>">축제·행사</option>
          <option value="<?= site_url('show') ?>">공연</option>
        </select>
        <input type="search" name="q" id="sp-q" maxlength="30" placeholder="축제·공연·영화·게임·글 (예: 크리스마스)" aria-label="검색어" autocomplete="off">
        <button class="btn" type="submit">검색</button>
      </form>
      <div class="sp-links">
        <?php $sh_ci =& get_instance(); $sh_ci->load->library('season_hub'); $sh_ss = $sh_ci->season_hub->primary(); if ($sh_ss): ?><a href="<?= site_url('season/' . $sh_ss['key']) ?>"><?= $sh_ss['icon'] ?> <?= e($sh_ss['name']) ?> 기획</a><?php endif; ?>
        <a href="<?= site_url('travel/calendar') ?>">🗓️ 축제 캘린더</a><a href="<?= site_url('travel/guide') ?>">🧭 여행 정보</a><a href="<?= site_url('movies') ?>">🎬 박스오피스</a><a href="<?= site_url('show/rank') ?>">🎭 예매 순위</a><a href="<?= site_url('today') ?>">🔮 오늘의 운세</a><a href="<?= site_url('year/' . newyear_link()[0]) ?>"><?= newyear_link()[1] ?></a><a href="<?= site_url('saju/match') ?>">💞 사주 궁합</a><a href="<?= site_url('tarot') ?>">🃏 원카드 타로</a><a href="<?= site_url('lotto') ?>">🎱 로또 번호</a>
      </div>
    </div>
  </div>
  <div class="drawer" id="drawer" hidden>
    <button type="button" class="dr-install" id="pwa-install" hidden>📲 앱으로 설치하기</button>
    <p class="dr-help" id="pwa-help" hidden>Safari 에서 <b>⋯ → 공유</b>를 누른 뒤, 아래로 내려 <b>홈 화면에 추가</b>를 눌러 주세요. ⋯ 버튼이 없으면 <b>공유 버튼(□↑)</b>을 누르면 돼요.</p>
    <div class="dr-account">
      <?php if (! empty($member)): ?><a class="dr-wide" href="<?= site_url('mypage') ?>">👤 마이페이지 (<?= e($member['nickname']) ?>)</a><a href="<?= site_url('notifications') ?>">🔔 알림<?= ! empty($nu) ? ' (' . (int) $nu . ')' : '' ?></a><?php if (isset($mu)): ?><a href="<?= site_url('messages') ?>">✉️ 쪽지<?= $mu ? ' (' . (int) $mu . ')' : '' ?></a><?php endif; ?><?php else: ?><a class="dr-wide" href="<?= site_url('login') ?>">👤 로그인 / 회원가입</a><?php endif; ?>
    </div>
    <?php foreach ($nav as $n): ?><a href="<?= site_url(ltrim($n[0], '/')) ?>"><?= e($n[1]) ?></a><?php endforeach; ?>
    <a href="<?= site_url('movies') ?>">영화 박스오피스</a>
    <a href="<?= site_url('week') ?>">이번 주 운세</a>
    <a href="<?= site_url('year/' . newyear_link()[0]) ?>"><?= newyear_link()[1] ?></a>
    <a href="<?= site_url('saju/match') ?>">💞 사주 궁합</a>
    <a href="<?= site_url('tarot') ?>">🃏 원카드 타로</a>
    <a href="<?= site_url('travel/list') ?>">축제·행사 목록</a><a href="<?= site_url('travel/calendar') ?>">축제 캘린더</a>
    <?php foreach ($cmenu as $cb): ?><a href="<?= e(community_url($cb)) ?>"><?= e(trim($cb['icon'] . ' ' . $cb['name'])) ?></a><?php endforeach; ?>
    <a href="<?= site_url('lotto') ?>">로또 번호 조합기</a>
    <a href="<?= site_url('about') ?>">사이트 소개</a>
    <a href="<?= site_url('contact') ?>">문의 안내</a>
    <a href="<?= site_url('privacy') ?>">개인정보처리방침</a>
    <?php if (! empty($member)): ?><form class="drawer-logout" method="post" action="<?= site_url('logout') ?>"><input type="hidden" name="csrf_token" value="<?= e($logout_csrf) ?>"><button type="submit">로그아웃</button></form><?php endif; ?>
  </div>
</header>

<main class="<?= $wide ? 'wide' : '' ?>" id="top">
