<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › <a href="<?= site_url($group) ?>"><?= e($group_name) ?></a> › <?= e($game['name']) ?></p>
<h1><?= $game['icon'] ?> <?= e($game['name']) ?></h1>
<p class="lead-p"><?= e($game['desc']) ?>. 난이도를 골라 시작하세요.</p>

<div class="grid three">
  <?php foreach ($game['levels'] as $lv => $info): ?>
    <a class="card play-card <?= e($game['tone']) ?>" href="<?= site_url($key . '/' . $lv) ?>">
      <span class="si"><?= $game['icon'] ?></span>
      <b><?= e($game['name']) ?> <?= e($info[0]) ?></b>
      <p><?= e($info[1]) ?></p>
      <span class="go"><?= e($info[0]) ?>으로 시작 →</span>
    </a>
  <?php endforeach; ?>
</div>

<section class="prose">
  <h2><?= e($game['name']) ?> 소개</h2>
  <p><?= e($game['about']) ?></p>
  <h2>게임 방법</h2>
  <ol><?php foreach ($game['howto'] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ol>
  <h2>공략 팁</h2>
  <ul><?php foreach ($game['tips'] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
</section>

<?php if ($related): ?>
<div class="sec-head"><h2>다른 <?= e($group_name) ?> 게임</h2><a href="<?= site_url($group) ?>">전체 보기 →</a></div>
<div class="grid three">
  <?php foreach ($related as $it): ?>
    <a class="card play-card <?= e($it['tone']) ?>" href="<?= site_url($it['slug']) ?>"><span class="si"><?= $it['icon'] ?></span><b><?= e($it['title']) ?></b><p><?= e($it['desc']) ?></p><span class="go">시작하기 →</span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
