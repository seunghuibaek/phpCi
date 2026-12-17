<div class="auth-wrap">
  <h1>로그인</h1>
  <?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => $error)); ?>
  <form class="card stack" method="post" action="<?= site_url('login') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label class="fld">이메일
      <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" inputmode="email">
    </label>
    <label class="fld">비밀번호
      <input type="password" name="password" required maxlength="72" autocomplete="current-password">
    </label>
    <label class="chk"><input type="checkbox" name="remember" value="1"> <span>로그인 유지 <small class="note">(이 기기에서 30일 · 공용 PC에서는 끄세요)</small></span></label>
    <button class="btn" type="submit">로그인</button>
    <p class="note"><a href="<?= site_url('password/forgot') ?>">비밀번호를 잊으셨나요?</a></p>
  </form>
  <?php $this->load->view('member/_sns', array('sns' => $sns, 'next' => $next)); ?>
  <script>
  // '로그인 유지'를 켜고 SNS 버튼을 누르면 그 선택도 함께 전달
  document.querySelectorAll('a[data-sns]').forEach(function (a) {
    a.addEventListener('click', function () {
      var c = document.querySelector('input[name=remember]'), u = new URL(a.href);
      if (c && c.checked) u.searchParams.set('remember', '1'); else u.searchParams.delete('remember');
      a.href = u.toString();
    });
  });
  </script>
  <p class="auth-sub">아직 회원이 아니신가요? <a href="<?= site_url('join') ?>">회원가입</a></p>
</div>
