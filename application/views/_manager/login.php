<!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $mode === 'setup' ? '관리자 설치' : '관리자 로그인' ?></title>
<link rel="stylesheet" href="<?= asset('assets/css/manager.css') ?>">
</head>
<body class="login-body">
<form class="login-box" method="post" autocomplete="off">
  <h1><?= $mode === 'setup' ? '최초 관리자 만들기' : '관리자 로그인' ?></h1>
  <?php $flash = $this->session->flashdata('ok'); if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_input($csrf) ?>
  <?php if ($mode === 'setup'): ?>
    <label>설치 키 <small>(application/config/local.php 의 setup_key)</small><input type="password" name="setup_key" required></label>
  <?php endif; ?>
  <label>아이디<input type="text" name="username" required autofocus maxlength="30"></label>
  <label>비밀번호<input type="password" name="password" required <?= $mode === 'login' ? 'autocomplete="current-password"' : 'autocomplete="new-password"' ?>></label>
  <?php if ($mode === 'setup'): ?>
    <label>비밀번호 확인<input type="password" name="password2" required autocomplete="new-password"></label>
    <p class="hint">10자 이상, 영문과 숫자를 함께 사용하세요.</p>
  <?php endif; ?>
  <button class="btn" type="submit"><?= $mode === 'setup' ? '계정 만들기' : '로그인' ?></button>
</form>
</body>
</html>
