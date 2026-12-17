<?php
// $p: 장소/행사 행, $kind: festival|place, $today: Ymd, $regions: code=>짧은이름
$href = $kind === 'festival' ? site_url('travel/festival/' . $p['contentid']) : site_url('travel/place/' . $p['contentid']);
$st = $kind === 'festival' ? place_status($p, $today) : NULL;
$img = place_image($p);
?>
<a class="pcard" href="<?= e($href) ?>">
  <div class="pimg">
    <?php /* 공공누리 3유형은 변경 금지: 자르지 않고 원본 비율로 표시 */ ?>
    <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><div class="noimg" aria-hidden="true">🎪</div><?php endif; ?>
    <?php if ($kind === 'festival'): ?><span class="pbadge <?= e($st) ?>"><?= e(place_badge($p, $today)) ?></span><?php endif; ?>
  </div>
  <div class="pbody">
    <b><?= e($p['title']) ?></b>
    <div class="pmeta"><?= e(region_label($p['region'], $regions)) ?><?= ($kind === 'festival' && $p['start_dt']) ? ' · ' . e(place_period($p)) : '' ?></div>
    <?php if (! empty($p['overview'])): ?><p class="psum"><?= e(place_summary($p, 70)) ?></p><?php endif; ?>
  </div>
</a>
