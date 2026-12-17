<?php
// 📌 관심 지역·장르 기본값 줄 (공연 목록, 축제 목록). 저장·해제는 assets/js/pin.js 가 브라우저 쿠키(pin_{scope})로 함.
// $pin: scope, pinned(기본값을 적용해 보여 주는 중), base, all(기본값 건너뛰기 주소), cur/cur_label(지금 조건), val/val_label(저장된 기본값), hint
?>
<div class="pinbar" data-pin-scope="<?= e($pin['scope']) ?>" data-pin-val="<?= e($pin['cur']) ?>">
  <?php if ($pin['pinned']): ?>
    <span>📌 내 기본값 <b><?= e($pin['val_label']) ?></b>(으)로 보여 드려요.</span>
    <a href="<?= e($pin['all']) ?>">전체 보기</a>
    <button type="button" class="linkbtn" data-pin-clear data-go="<?= e($pin['base']) ?>">기본값 지우기</button>
  <?php elseif ($pin['cur'] !== '' && $pin['cur'] === $pin['val']): ?>
    <span>📌 기본값으로 저장한 조건이에요.</span>
    <button type="button" class="linkbtn" data-pin-clear data-go="<?= e($pin['all']) ?>">기본값 지우기</button>
  <?php elseif ($pin['cur'] !== ''): ?>
    <button type="button" class="btn ghost sm" data-pin-save data-go="<?= e($pin['base']) ?>">📌 <?= e($pin['cur_label']) ?>을(를) 기본값으로</button>
    <?php if ($pin['val'] !== ''): ?><small class="muted">지금 기본값: <?= e($pin['val_label']) ?></small><?php endif; ?>
  <?php elseif ($pin['val'] !== ''): ?>
    <span>📌 기본값: <b><?= e($pin['val_label']) ?></b></span>
    <a href="<?= e($pin['base']) ?>">기본값으로 보기</a>
    <button type="button" class="linkbtn" data-pin-clear data-go="<?= e($pin['all']) ?>">지우기</button>
  <?php else: ?>
    <small class="muted"><?= e($pin['hint']) ?></small>
  <?php endif; ?>
</div>
<script src="<?= asset('assets/js/pin.js') ?>" defer></script>
