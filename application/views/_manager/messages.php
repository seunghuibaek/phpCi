<?php if (! $ready): ?>
  <div class="panel empty">쪽지 테이블이 없습니다. phpMyAdmin 에서 <code>sql/migrate_messages.sql</code> 을 실행하세요.</div>
<?php else: ?>
<div class="panel">
  <form method="post" action="<?= mgr_url('messages/send') ?>">
    <?= csrf_input($csrf) ?>
    <?php if ($to): ?>
    <p>받는 회원 <b><?= e($to['nickname']) ?></b> <small class="muted">#<?= (int) $to['id'] ?></small> · <a href="<?= mgr_url('messages') ?>">바꾸기</a><input type="hidden" name="to_id" value="<?= (int) $to['id'] ?>"></p>
    <?php else: ?>
    <p><label>받는 회원 닉네임<br><input type="text" name="nickname" maxlength="30" required value="<?= e($nick) ?>"></label></p>
    <?php endif; ?>
    <p><label>내용 (<?= (int) Message_model::BODY_MAX ?>자 이내)<br><textarea name="body" rows="6" maxlength="<?= (int) Message_model::BODY_MAX ?>" required style="width:100%"><?= e($body) ?></textarea></label></p>
    <button class="btn sm" type="submit">보내기</button>
  </form>
</div>
<?php if (! $rows): ?>
  <div class="panel empty">아직 보낸 쪽지가 없습니다.</div>
<?php else: ?>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>받은 회원</th><th>내용</th><th>보낸 시각</th><th>읽음</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['nickname']) ?></b></td>
      <td><?= nl2br(e($r['body'])) ?></td>
      <td><?= e(substr($r['created_at'], 0, 16)) ?></td>
      <td><?= $r['read_at'] === NULL ? '<span class="muted">안 읽음</span>' : e(substr($r['read_at'], 0, 16)) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<nav class="pager"><?php for ($i = 1; $i <= min($pages, 60); $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?page=<?= $i ?>"><?= $i ?></a><?php endfor; ?></nav>
<?php endif; endif; endif; ?>
<p class="muted">운영자 쪽지에는 회원이 답장할 수 없습니다. 회원끼리 주고받은 쪽지는 관리자 화면에서 볼 수 없습니다.</p>
