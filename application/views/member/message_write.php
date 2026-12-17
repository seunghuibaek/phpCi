<?php // 쪽지 쓰기. $to(받는 회원 행 또는 NULL), $nick, $body, $csrf ?>
<p class="crumb"><a href="<?= e(site_url('messages')) ?>">✉️ 쪽지</a></p>
<h1>쪽지 쓰기</h1>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>
<form class="dc-form card" method="post" action="<?= e(site_url('messages/send')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <?php if ($to): ?>
  <p>받는 사람 <b><?= e($to['nickname']) ?></b><input type="hidden" name="to_id" value="<?= (int) $to['id'] ?>"></p>
  <?php else: ?>
  <label class="fld">받는 사람 닉네임
    <input type="text" name="nickname" maxlength="30" required value="<?= e($nick) ?>">
  </label>
  <?php endif; ?>
  <label class="fld">내용
    <textarea name="body" rows="7" maxlength="<?= (int) Message_model::BODY_MAX ?>" required><?= e($body) ?></textarea>
    <small><?= (int) Message_model::BODY_MAX ?>자 이내 · 하루 <?= (int) Message_model::DAILY ?>통까지 · 욕설과 광고 링크·연락처는 *로 바뀌어 보내져요.</small>
  </label>
  <button class="btn sm" type="submit">보내기</button>
</form>
