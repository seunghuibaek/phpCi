<?php
$tabs = array('pending' => '확인 대기', 'approved' => '사용 중', 'rejected' => '반려');
$by = array('admin' => '운영자', 'auto' => '자동 허용');
?>
<?php if (! $ready): ?>
  <div class="panel empty">아이콘 기능을 쓰려면 DB에서 <code>sql/migrate_member_icons.sql</code>을 먼저 실행하세요.</div>
<?php else: ?>
<p class="muted">회원이 올린 프로필 아이콘을 확인하는 곳이에요. <b>대기 <?= (int) Member_icon::AUTO_HOURS ?>시간이 지나도록 허용·반려하지 않으면 자동으로 허용</b>되니, 부적절한 이미지는 그 전에 반려하세요. 반려하면 이미지 파일은 서버에서 바로 지워집니다.</p>

<div class="toolbar">
  <nav class="filters">
    <?php foreach ($tabs as $k => $l): ?>
      <a class="btn sm <?= $tab === $k ? '' : 'ghost' ?>" href="<?= mgr_url('icons' . ($k === 'pending' ? '' : '?tab=' . $k)) ?>"><?= e($l) ?> <?= number_format($count[$k]) ?></a>
    <?php endforeach; ?>
  </nav>
</div>

<?php if (! $rows): ?>
  <div class="panel empty"><?= $tab === 'pending' ? '확인할 아이콘이 없습니다.' : '내역이 없습니다.' ?></div>
<?php else: ?>
<div class="icon-grid">
  <?php foreach ($rows as $r): $left = Member_icon::seconds_left($r['created_at']); ?>
  <div class="panel icon-card">
    <?php if ($tab !== 'rejected' && is_file(FCPATH . $r['path'])): ?>
      <a href="<?= e(base_url($r['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(base_url($r['path'])) ?>" alt="회원 프로필 아이콘" width="160" height="160"></a>
    <?php else: ?>
      <div class="icon-gone">이미지 삭제됨</div>
    <?php endif; ?>
    <div class="icon-meta">
      <b><?= e($r['nickname'] ?? '(탈퇴)') ?></b> <small class="muted">#<?= (int) $r['member_id'] ?></small>
      <?php if (($r['member_status'] ?? '') === 'blocked'): ?><span class="pill fail">차단됨</span><?php endif; ?>
      <small class="muted">신청 <?= e(substr($r['created_at'], 0, 16)) ?></small>
      <?php if ($tab === 'pending'): ?>
        <small class="<?= $left < 6 * 3600 ? 'icon-soon' : 'muted' ?>"><?= $left > 0 ? '자동 허용까지 약 ' . ($left >= 3600 ? (int) floor($left / 3600) . '시간 ' : '') . (int) floor(($left % 3600) / 60) . '분' : '곧 자동 허용' ?></small>
      <?php else: ?>
        <small class="muted"><?= e($by[$r['decided_by']] ?? '') ?> · <?= e(substr((string) $r['decided_at'], 0, 16)) ?><?= ! empty($r['reason']) ? ' · 사유: ' . e($r['reason']) : '' ?></small>
      <?php endif; ?>
    </div>
    <div class="icon-acts">
      <?php if ($tab === 'pending'): ?>
        <form method="post" action="<?= mgr_url('icons/act') ?>" class="inl"><?= csrf_input($csrf) ?><input type="hidden" name="do" value="approve"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn sm">허용</button></form>
        <form method="post" action="<?= mgr_url('icons/act') ?>" class="inl icon-rej-form" data-confirm="이 아이콘을 반려할까요? 이미지가 서버에서 삭제됩니다."><?= csrf_input($csrf) ?><input type="hidden" name="do" value="reject"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <input type="text" name="reason" maxlength="100" placeholder="반려 사유 (회원에게 보임)"><button class="btn sm danger">반려</button></form>
      <?php elseif ($tab === 'approved'): ?>
        <form method="post" action="<?= mgr_url('icons/act') ?>" class="inl" data-confirm="사용 중인 아이콘을 내릴까요?"><?= csrf_input($csrf) ?><input type="hidden" name="do" value="revoke"><input type="hidden" name="member_id" value="<?= (int) $r['member_id'] ?>"><input type="hidden" name="tab" value="approved"><button class="btn sm danger">내리기</button></form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php if ($pages > 1): ?>
<nav class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= mgr_url('icons?tab=' . $tab . '&page=' . $i) ?>"><?= $i ?></a><?php endfor; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
