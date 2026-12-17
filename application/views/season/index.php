<?php // 시즌 기획 목록. $seasons: Season_hub::all() (진행 중 먼저, 그다음 곧 시작하는 순) ?>
<h1>시즌 기획</h1>
<p class="lead-p">계절마다 사람들이 많이 찾는 축제와 공연, 여행지를 한곳에 모았어요. 지금 시즌은 맨 앞에 있어요.</p>
<div class="grid three season-grid">
  <?php foreach ($seasons as $s): ?>
    <a class="card play-card <?= e($s['tone']) ?><?= $s['active'] ? '' : ' is-off' ?>" href="<?= site_url('season/' . $s['key']) ?>">
      <?php if ($s['active']): ?><span class="pbadge new">지금 시즌</span><?php endif; ?>
      <span class="si"><?= $s['icon'] ?></span>
      <b><?= e($s['name']) ?></b>
      <p><?= e($s['lead']) ?></p>
      <span class="go"><?= $s['active'] ? e($s['period']) . ' · 보러 가기 →' : e(substr($s['start'], 0, 4)) . '년 ' . e($s['period']) . ' 예정' ?></span>
    </a>
  <?php endforeach; ?>
</div>
