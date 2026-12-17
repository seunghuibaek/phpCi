<div class="dh">
  <div><h1>🔔 알림</h1><p class="lead-p">모임 신청·승인, 관심 조건의 새 모임 소식을 알려 드려요. 90일이 지난 알림은 자동으로 지워져요.</p></div>
  <?php if ($rows): ?>
  <form method="post" action="<?= e(site_url('notifications/read_all')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn sm ghost" type="submit">모두 읽음</button></form>
  <?php endif; ?>
</div>
<?php if (! $rows): ?>
  <div class="card my-empty"><p>아직 알림이 없어요.</p><p><a class="btn sm" href="<?= e(site_url('community/meetup/alerts')) ?>">모임 알림 설정하기</a></p></div>
<?php else: ?>
  <ul class="blist notif-list">
    <?php foreach ($rows as $r): ?>
    <li class="<?= (int) $r['is_read'] ? '' : 'unread' ?>">
      <a class="bl-title" href="<?= e(site_url('notifications/go/' . $r['id'])) ?>"><?= (int) $r['is_read'] ? '' : '<span class="dot" aria-label="안 읽음"></span> ' ?><?= e($r['message']) ?></a>
      <span class="bl-meta"><?= e(substr($r['created_at'], 0, 16)) ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<p class="row" style="margin-top:20px"><a class="btn ghost sm" href="<?= e(site_url('community/meetup/alerts')) ?>">⚙️ 모임 알림 설정</a></p>
