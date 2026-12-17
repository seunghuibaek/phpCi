<?php // $active: hub 또는 게시판 키 (오늘이야기는 diary) ?>
<nav class="ttabs ctabs" aria-label="커뮤니티">
  <a href="<?= site_url('community') ?>" class="<?= $active === 'hub' ? 'on' : '' ?>">🏠 커뮤니티</a>
  <?php foreach (community_menu() as $k => $b): ?>
    <a href="<?= e(community_url($b)) ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= e(trim($b['icon'] . ' ' . $b['name'])) ?></a>
  <?php endforeach; ?>
</nav>
