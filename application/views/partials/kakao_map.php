<?php
// 페이지 안 카카오맵 (assets/js/kakao-map.js). $lat 위도, $lng 경도, $name 장소 이름. 좌표가 없으면 그리지 않음
if (! is_numeric($lat ?? NULL) || ! is_numeric($lng ?? NULL) || (float) $lat == 0.0 || (float) $lng == 0.0) return;
?>
<div class="kmap" data-kmap data-lat="<?= e((float) $lat) ?>" data-lng="<?= e((float) $lng) ?>" data-name="<?= e($name ?? '') ?>">
  <div class="kmap-canvas" role="img" aria-label="<?= e(($name ?? '') . ' 위치 지도') ?>"></div>
  <p class="kmap-hint">지도를 누르면 움직이고 확대할 수 있어요</p>
</div>
<script type="module" src="<?= asset('assets/js/kakao-map.js') ?>"></script>
