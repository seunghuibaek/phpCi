<?php
// 테마 여행 정보 카드. $p: 장소 행, $theme_key: 테마 키, $regions: code=>짧은이름, $tg: Travel_guide
$img = place_image($p);
$tags = array();
if (! empty($p['ctype']) && isset($ctype_names[$p['ctype']])) $tags[] = $ctype_names[$p['ctype']];
?>
<a class="pcard tripcard" href="<?= e(site_url('travel/place/' . $p['contentid'])) ?>">
  <div class="pimg">
    <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><div class="noimg" aria-hidden="true"><?= e($tg->theme($theme_key)['icon']) ?></div><?php endif; ?>
  </div>
  <div class="pbody">
    <b><?= e($p['title']) ?></b>
    <div class="pmeta"><?= e(region_label($p['region'], $regions)) ?><?= $tags ? ' · ' . e(implode(' · ', $tags)) : '' ?></div>
    <p class="psum"><?= e($tg->blurb($p, $theme_key, $regions)) ?></p>
  </div>
</a>
