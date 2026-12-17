<?php // 쪽지함. $box(in|out), $rows, $page, $pages, $blocked, $csrf ?>
<div class="dh">
  <div><h1>✉️ 쪽지</h1><p class="lead-p">회원끼리, 그리고 운영자가 보낸 쪽지를 확인해요.</p></div>
  <a class="btn sm" href="<?= e(site_url('messages/write')) ?>">✍️ 쪽지 쓰기</a>
</div>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>
<p class="row">
  <a class="btn sm<?= $box === 'in' ? '' : ' ghost' ?>" href="<?= e(site_url('messages')) ?>">받은 쪽지</a>
  <a class="btn sm<?= $box === 'out' ? '' : ' ghost' ?>" href="<?= e(site_url('messages/sent')) ?>">보낸 쪽지</a>
</p>
<?php if (! $rows): ?>
  <div class="card my-empty"><p><?= $box === 'out' ? '아직 보낸 쪽지가 없어요.' : '아직 받은 쪽지가 없어요.' ?></p></div>
<?php else: ?>
  <ul class="blist notif-list">
    <?php foreach ($rows as $r):
      $name = ($box === 'in' && (int) $r['sender_id'] === 0) ? '운영자' : (string) $r['nickname'];
      $unread = $box === 'in' && $r['read_at'] === NULL; ?>
    <li class="<?= $unread ? 'unread' : '' ?>">
      <a class="bl-title" href="<?= e(site_url('messages/view/' . $r['id'])) ?>"><?= $unread ? '<span class="dot" aria-label="안 읽음"></span> ' : '' ?><b><?= e($name) ?></b> · <?= e(mb_strimwidth(preg_replace('/\s+/u', ' ', $r['body']), 0, 60, '…')) ?></a>
      <span class="bl-meta"><?= $box === 'out' ? ($r['read_at'] === NULL ? '안 읽음 · ' : '읽음 · ') : '' ?><?= e(substr($r['created_at'], 0, 16)) ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($pages > 1): $base = site_url($box === 'out' ? 'messages/sent' : 'messages'); ?>
  <p class="row" style="margin-top:16px">
    <?php if ($page > 1): ?><a class="btn ghost sm" href="<?= e($base . '?page=' . ($page - 1)) ?>">← 이전</a><?php endif; ?>
    <span class="note"><?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a class="btn ghost sm" href="<?= e($base . '?page=' . ($page + 1)) ?>">다음 →</a><?php endif; ?>
  </p>
  <?php endif; ?>
<?php endif; ?>
<?php if ($blocked): ?>
<details style="margin-top:24px">
  <summary>차단한 회원 <?= count($blocked) ?>명</summary>
  <?php foreach ($blocked as $b): ?>
  <form class="row" method="post" action="<?= e(site_url('messages/unblock')) ?>" style="margin-top:8px">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="member_id" value="<?= (int) $b['blocked_id'] ?>">
    <span><?= e($b['nickname']) ?></span> <button class="btn ghost sm" type="submit">차단 해제</button>
  </form>
  <?php endforeach; ?>
</details>
<?php endif; ?>
