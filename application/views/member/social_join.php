<div class="auth-wrap">
  <h1><?= e($label) ?> 가입 마무리</h1>
  <p class="lead-p"><?= e($label) ?> 계정 확인이 끝났어요. 닉네임을 정하고 동의하면 가입이 완료돼요.</p>
  <?php $this->load->view('member/_flash', array('flash_ok' => '', 'flash_err' => '', 'error' => $error)); ?>
  <form class="card stack" method="post" action="<?= e(site_url('join/social')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <?php if ($email !== ''): ?>
      <p class="note">이메일: <b><?= e($email) ?></b> (<?= e($label) ?>에서 받은 정보)</p>
    <?php else: ?>
      <label class="fld"><span>이메일 <small>(선택)</small></span>
        <input type="email" name="email" value="<?= e($v['email']) ?>" maxlength="190" autocomplete="email" inputmode="email">
        <small><?= e($label) ?>이(가) 이메일을 알려 주지 않았어요. 비워 둬도 가입할 수 있어요. 적더라도 확인 메일은 보내지 않아요.</small>
      </label>
    <?php endif; ?>
    <label class="fld">닉네임
      <input type="text" name="nickname" value="<?= e($v['nickname']) ?>" required minlength="2" maxlength="12" autocomplete="nickname">
      <small>2~12자, 한글·영문·숫자·밑줄(_) · 공개한 이야기와 댓글에 보여요</small>
    </label>
    <label class="chk"><input type="checkbox" name="agree" value="1" required> <span>개인정보 수집·이용에 동의합니다. (<?= e($label) ?> 계정 식별 번호·이메일·닉네임·게임 기록 / 탈퇴 시 삭제) <a href="<?= e(site_url('privacy')) ?>" target="_blank" rel="noopener">자세히 보기</a></span></label>
    <button class="btn" type="submit">가입 완료</button>
  </form>
  <p class="auth-sub"><a href="<?= e(site_url('join')) ?>">취소하고 처음으로</a></p>
</div>
