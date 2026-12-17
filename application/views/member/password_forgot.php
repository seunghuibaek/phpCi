<div class="auth-wrap">
  <h1>비밀번호 찾기</h1>
  <?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => $error)); ?>
  <?php if (! $ready): ?>
  <div class="card"><p>지금은 메일로 비밀번호를 재설정할 수 없어요. <a href="<?= site_url('contact') ?>">문의 안내</a>로 알려 주세요.</p></div>
  <?php elseif ($sent): ?>
  <div class="card"><p><b>입력한 주소로 가입한 계정이 있으면 안내 메일을 보냈어요.</b></p><p class="note">몇 분이 지나도 오지 않으면 스팸함을 확인해 주세요. SNS 로 가입했다면 로그인 화면의 SNS 버튼을 이용해 주세요.</p></div>
  <?php else: ?>
  <form class="card stack" method="post" action="<?= site_url('password/forgot') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <label class="fld">가입한 이메일
      <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" inputmode="email">
    </label>
    <button class="btn" type="submit">재설정 메일 받기</button>
  </form>
  <?php endif; ?>
  <p class="auth-sub"><a href="<?= site_url('login') ?>">로그인으로 돌아가기</a></p>
</div>
