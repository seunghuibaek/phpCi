<?php
// $s: 공연 행, $today: Ymd
$img = show_img($s['poster']);
$st = show_status($s, $today);
?>
<a class="pcard scard" href="<?= e(site_url('show/' . $s['show_id'])) ?>">
  <div class="pimg">
    <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($s['title']) ?> 포스터" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><div class="noimg" aria-hidden="true">🎭</div><?php endif; ?>
    <span class="pbadge <?= e($st) ?>"><?= e(show_badge($s, $today)) ?></span>
  </div>
  <div class="pbody">
    <b><?= e($s['title']) ?></b>
    <div class="pmeta"><?= e($s['genre']) ?> · <?= e(show_area_short($s['area'])) ?></div>
    <div class="pmeta"><?= e($s['venue']) ?></div>
    <div class="pmeta"><?= e(show_period($s)) ?></div>
    <?php $pl = show_price_label($s); if ($pl !== ''): ?><div class="pprice"><?= e($pl) ?></div><?php endif; ?>
  </div>
</a>
