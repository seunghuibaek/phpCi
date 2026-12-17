<?php
// "다음엔 이것도" 카드 묶음 (게임·테스트 화면 아래, 운세·사주 화면 아래). 카드 고르기는 app_helper 의 next_picks()
// $current: 지금 화면의 주소(빼고 고름), $mode: play | fortune, $heading: 제목
$picks = next_picks(isset($current) ? $current : '', isset($mode) ? $mode : 'play');
if ($picks):
?>
<section class="next-picks">
  <div class="sec-head"><h2><?= e(isset($heading) ? $heading : '다음엔 이것도 해 보세요') ?></h2></div>
  <div class="grid picks">
    <?php foreach ($picks as $c): ?>
      <a class="card play-card <?= e($c['tone']) ?>" href="<?= e($c['url']) ?>">
        <small class="kicker"><?= e($c['kicker']) ?></small>
        <span class="si"><?= $c['icon'] ?></span>
        <b><?= e($c['title']) ?></b>
        <p><?= e($c['desc']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
