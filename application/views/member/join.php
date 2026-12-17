<div class="auth-wrap">
  <h1>회원가입</h1>
  <p class="lead-p">가입하면 게임 기록을 모아 보고, 오늘 이야기를 쓰고, 댓글을 남길 수 있어요.</p>
  <?php $this->load->view('member/_flash', array('flash_ok' => '', 'flash_err' => '', 'error' => $error)); ?>
  <form class="card stack" method="post" action="<?= site_url('join') ?>" autocomplete="on">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <div class="hp" aria-hidden="true"><label>웹사이트<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <label class="fld">이메일
      <input type="email" name="email" value="<?= e($v['email']) ?>" required maxlength="190" autocomplete="email" inputmode="email">
    </label>
    <label class="fld">닉네임
      <input type="text" name="nickname" value="<?= e($v['nickname']) ?>" required minlength="2" maxlength="12" autocomplete="nickname">
      <small>2~12자, 한글·영문·숫자·밑줄(_)</small>
    </label>
    <label class="fld">비밀번호
      <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
      <small>8자 이상, 영문과 숫자를 함께 사용하세요</small>
    </label>
    <label class="fld">비밀번호 확인
      <input type="password" name="password2" required minlength="8" maxlength="72" autocomplete="new-password">
    </label>
    <label class="chk"><input type="checkbox" name="agree" value="1" required> <span>개인정보 수집·이용에 동의합니다. (이메일·닉네임·게임 기록 / 탈퇴 시 삭제) <a href="<?= site_url('privacy') ?>" target="_blank" rel="noopener">자세히 보기</a></span></label>
    <button class="btn" type="submit">가입하기</button>
  </form>
  <?php $this->load->view('member/_sns', array('sns' => $sns, 'next' => '')); ?>
  <p class="auth-sub">이미 회원이신가요? <a href="<?= site_url('login') ?>">로그인</a></p>
</div>
