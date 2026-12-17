<div class="auth-wrap">
  <p class="crumb"><a href="<?= site_url('mypage') ?>">마이페이지</a> › 회원 탈퇴</p>
  <h1>회원 탈퇴</h1>
  <?php $this->load->view('member/_flash', array('flash_ok' => '', 'flash_err' => '', 'error' => $error)); ?>
  <form class="card stack" method="post" action="<?= site_url('mypage/withdraw') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <p>탈퇴하면 이메일·닉네임·비밀번호·연결된 SNS 계정 등 개인정보가 즉시 삭제되고, <b>같은 계정으로 다시 로그인할 수 없어요.</b> 게임 기록, 이야기와 올린 사진 등 작성한 내용이 모두 삭제되어 복구되지 않습니다.</p>
    <?php if ($has_password): ?>
    <label class="fld">비밀번호 확인<input type="password" name="password" required maxlength="72" autocomplete="current-password"></label>
    <?php else: ?>
    <label class="fld">확인 문구 <small>SNS 계정으로 가입해 비밀번호가 없어요. 아래 칸에 <b>탈퇴합니다</b> 를 입력해 주세요.</small><input type="text" name="confirm_text" required maxlength="20" autocomplete="off" placeholder="탈퇴합니다"></label>
    <?php endif; ?>
    <label class="chk"><input type="checkbox" name="confirm" value="1" required> <span>위 내용을 확인했고, 탈퇴에 동의합니다.</span></label>
    <button class="btn danger" type="submit">회원 탈퇴</button>
  </form>
</div>
