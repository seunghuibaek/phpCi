<?php
// $r: Exhibit_model::LIST_COLS 행, $today: Ymd. 소개글이 있으면 사이트 안 상세로, 없으면 공식 주소로 바로 (새 창)
$img = safe_img($r['img']);
$st = place_status($r, $today);
$left = days_between($today, $r['end_dt']);
if ($st === 'ongoing') $badge = $left === 0 ? '오늘 마지막' : ($left <= 7 ? $left . '일 남음' : '전시 중'); else $badge = $st === 'upcoming' ? md_label($r['start_dt']) . ' 시작' : '전시 종료';
$link = Exhibit_model::link($r);
$open = $link ? '<a class="pcard scard" href="' . e($link[0]) . '"' . ($link[1] ? ' target="_blank" rel="noopener nofollow"' : '') . '>' : '<div class="pcard scard">';
$close = $link ? '</a>' : '</div>';
?>
<?= $open ?>
  <div class="pimg">
    <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($r['title']) ?>" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><div class="noimg" aria-hidden="true">🖼️</div><?php endif; ?>
    <span class="pbadge <?= e($st) ?>"><?= e($badge) ?></span>
  </div>
  <div class="pbody">
    <b><?= e($r['title']) ?></b>
    <div class="pmeta"><?= e($r['place']) ?> · <?= e(show_area_short($r['area'])) ?></div>
    <div class="pmeta"><?= e(show_period($r)) ?></div>
    <div class="pprice"><?= $r['is_free'] ? '무료' : e(mb_strimwidth($r['price'], 0, 30, '…')) ?><?php if ($link && $link[1]): ?> <span class="ex-ext">공식 사이트 ↗</span><?php endif; ?></div>
  </div>
<?= $close ?>
