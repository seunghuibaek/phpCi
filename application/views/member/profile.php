<p class="crumb"><a href="<?= site_url('mypage') ?>">마이페이지</a> › 내 정보 수정</p>
<h1>내 정보 수정</h1>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => $error)); ?>

<div class="auth-wrap wide-form">
  <form class="card stack" method="post" action="<?= site_url('mypage/profile') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="act" value="nickname">
    <h2>닉네임</h2>
    <p class="note"><?= Member_auth::is_placeholder_email($member['email']) ? 'SNS 계정으로 가입해 등록된 이메일이 없어요.' : '이메일(' . e($member['email']) . ')은 바꿀 수 없어요.' ?></p>
    <label class="fld">닉네임<input type="text" name="nickname" value="<?= e($member['nickname']) ?>" required minlength="2" maxlength="12"></label>
    <button class="btn" type="submit">닉네임 변경</button>
  </form>

  <section class="card stack" id="accounts">
    <h2>연결된 계정</h2>
    <p class="note">연결해 두면 이메일 대신 SNS 로 로그인할 수 있어요. <?= $has_password ? '' : '이 계정은 SNS 로만 로그인해요.' ?></p>
    <?php $shown = 0; ?>
    <ul class="acct-list">
      <?php foreach ($labels as $k => $lab): $on = isset($linked[$k]); if (! $on && ! isset($sns[$k])) continue; $shown++; ?>
        <li>
          <span class="acct-name"><?= e($lab) ?></span>
          <?php if ($on): ?>
            <span class="pill ok">연결됨</span><small class="note"><?= e(substr($linked[$k]['created_at'], 0, 10)) ?></small>
            <?php if ($can_unlink): ?>
            <form method="post" action="<?= e(site_url('oauth/unlink/' . $k)) ?>" data-confirm="<?= e($lab) ?> 연결을 해제할까요?"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="linkbtn" type="submit">해제</button></form>
            <?php else: ?><small class="note">(마지막 연결은 해제할 수 없어요)</small><?php endif; ?>
          <?php else: ?>
            <form method="post" action="<?= e(site_url('oauth/link/' . $k)) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn sm ghost" type="submit">연결하기</button></form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (! $shown): ?><p class="note">지금은 사용할 수 있는 SNS 로그인이 없어요.</p><?php endif; ?>
  </section>

  <?php if ($has_password): ?>
  <form class="card stack" method="post" action="<?= site_url('mypage/profile') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="act" value="password">
    <h2>비밀번호 변경</h2>
    <label class="fld">현재 비밀번호<input type="password" name="current" required maxlength="72" autocomplete="current-password"></label>
    <label class="fld">새 비밀번호<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"><small>8자 이상, 영문과 숫자를 함께 사용하세요</small></label>
    <label class="fld">새 비밀번호 확인<input type="password" name="password2" required minlength="8" maxlength="72" autocomplete="new-password"></label>
    <button class="btn" type="submit">비밀번호 변경</button>
  </form>
  <?php endif; ?>

  <p class="auth-sub"><a href="<?= site_url('mypage/withdraw') ?>">회원 탈퇴</a></p>
</div>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
