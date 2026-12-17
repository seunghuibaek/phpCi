<div class="auth-wrap">
  <h1>새 비밀번호 설정</h1>
  <?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => $error)); ?>
  <?php if (! $valid): ?>
  <div class="card"><p>링크가 만료되었거나 이미 사용했어요.</p><p><a class="btn sm" href="<?= site_url('password/forgot') ?>">재설정 메일 다시 받기</a></p></div>
  <?php else: ?>
  <form class="card stack" method="post" action="<?= site_url('password/reset') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <label class="fld">새 비밀번호 <small>(8자 이상, 영문과 숫자 포함)</small>
      <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
    </label>
    <label class="fld">새 비밀번호 확인
      <input type="password" name="password2" required minlength="8" maxlength="72" autocomplete="new-password">
    </label>
    <button class="btn" type="submit">비밀번호 바꾸기</button>
  </form>
  <?php endif; ?>
</div>
