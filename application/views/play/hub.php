<?php
$groups = array();
foreach ($items as $it) $groups[$it['group']][] = $it;
$badges = play_badges();
$gnum = 0;
?>
<h1><?= e($heading) ?></h1>
<p class="lead-p">운세를 보다가 잠깐 쉬어 가고 싶을 때, 친구와 결과를 비교해 보고 싶을 때 즐겨 보세요. 모든 기능은 로그인 없이 무료이고, 입력한 내용은 내 브라우저 안에서만 처리됩니다. 회원으로 로그인하면 게임 최고 기록이 마이페이지에 모여요.</p>

<?php if (count($groups) > 1): ?>
<nav class="play-jump" aria-label="분류 바로가기">
  <?php $i = 0; foreach ($groups as $gname => $list): $i++; ?><a href="#pg-<?= $i ?>"><?= e($gname) ?> <small><?= count($list) ?></small></a><?php endforeach; ?>
</nav>
<?php endif; ?>

<?php foreach ($groups as $gname => $list): $gnum++; ?>
  <div class="sec-head play-sec" id="pg-<?= $gnum ?>"><h2><?= e($gname) ?></h2></div>
  <div class="grid three">
    <?php foreach ($list as $it): ?>
      <a class="card play-card <?= e($it['tone']) ?>" href="<?= site_url($it['slug']) ?>">
        <?php if (isset($badges[$it['slug']])): ?><span class="pbadge <?= $badges[$it['slug']] ?>"><?= $badges[$it['slug']] === 'new' ? 'NEW' : '인기' ?></span><?php endif; ?>
        <span class="si"><?= $it['icon'] ?></span>
        <b><?= e($it['title']) ?></b>
        <p><?= e($it['desc']) ?></p>
        <span class="go">플레이하기</span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>

<?php if ($heading === '놀이터'): ?>
<section class="prose">
  <h2>놀이터 이용 안내</h2>
</section>
<?php endif; ?>
