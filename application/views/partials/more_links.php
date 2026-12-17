<?php
// '더 둘러보기' 칩 줄. $links: array(array(이름, 경로), ...) — 비어 있으면 아무것도 그리지 않음. $heading: 제목(선택)
if (! empty($links)):
?>
<section class="more-links">
  <h2><?= e(isset($heading) ? $heading : '더 둘러보기') ?></h2>
  <nav class="mnav hubnav" aria-label="<?= e(isset($heading) ? $heading : '더 둘러보기') ?>"><?php foreach ($links as $l): ?><a href="<?= e(site_url($l[1])) ?>"><?= e($l[0]) ?></a><?php endforeach; ?></nav>
</section>
<?php endif; ?>
