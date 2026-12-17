<?php
// 시즌 기획 한 시즌. $s: Season_hub::get(), $fests / $shows(rows,count) / $posts / $themes / $links: Season_hub::collect(), $others: 함께 진행 중인 다른 시즌
$fest_more = ! empty($s['fest']) ? site_url('search') . '?q=' . rawurlencode($s['fest'][0]) : '';
$show_more = ! empty($s['show']) ? site_url('show') . '?state=all&q=' . rawurlencode($s['show'][0]) : '';
?>
<p class="crumb"><a href="<?= site_url('season') ?>">시즌 기획</a> › <?= e($s['name']) ?></p>
<div class="season-hero t-<?= e($s['tone']) ?>">
  <span class="sh-icon" aria-hidden="true"><?= $s['icon'] ?></span>
  <div>
    <p class="sh-eyebrow"><?= $s['active'] ? '지금 시즌' : ($open ? '곧 시작' : '다음 시즌') ?> · <?= e($s['period']) ?></p>
    <h1><?= e($s['title']) ?></h1>
    <p><?= e($s['lead']) ?></p>
  </div>
</div>
<?php if ($others): ?>
<nav class="play-jump" aria-label="함께 진행 중인 시즌">
  <?php foreach ($others as $o): ?><a href="<?= site_url('season/' . $o['key']) ?>"><?= $o['icon'] ?> <?= e($o['name']) ?></a><?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if (! $open): ?>
  <div class="card my-empty"><p>이 기획은 <b><?= e(substr($s['start'], 0, 4)) ?>년 <?= e($s['period']) ?></b>에 열려요. 그때 열리는 축제와 공연을 모아 둘게요.</p>
    <p><a class="btn sm" href="<?= site_url('season') ?>">지금 시즌 기획 보기</a></p></div>
<?php else: ?>

  <?php if ($fests): ?>
  <section>
    <div class="sec-head"><h2>🎪 축제·행사 <small><?= count($fests) ?>곳</small></h2><?php if (count($fests) > 12 && $fest_more !== ''): ?><a href="<?= e($fest_more) ?>">더 찾아보기 →</a><?php endif; ?></div>
    <div class="grid"><?php foreach (array_slice($fests, 0, 12) as $p): ?><div><?php $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <?php if ($shows['rows']): ?>
  <section>
    <div class="sec-head"><h2>🎭 공연 <small><?= (int) $shows['count'] ?>편</small></h2><?php if ($shows['count'] > count($shows['rows']) && $show_more !== ''): ?><a href="<?= e($show_more) ?>">더 보기 →</a><?php endif; ?></div>
    <div class="grid"><?php foreach ($shows['rows'] as $sw): ?><div><?php $this->load->view('partials/show_card', array('s' => $sw, 'today' => $today)); ?></div><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <?php if (! $fests && ! $shows['rows']): ?>
    <div class="card my-empty"><p>아직 이 시즌 이름이 붙은 축제·공연이 모이지 않았어요. 새 행사가 등록되면 매일 자동으로 채워져요.</p></div>
  <?php endif; ?>

  <?php if ($themes): ?>
  <div class="sec-head"><h2>🧭 이 계절 여행 테마</h2><a href="<?= site_url('travel/guide') ?>">여행 정보 →</a></div>
  <div class="grid three picks">
    <?php foreach ($themes as $c): ?><a class="card play-card <?= e($c['tone']) ?>" href="<?= e($c['url']) ?>"><span class="si"><?= $c['icon'] ?></span><b><?= e($c['title']) ?></b><p><?= e($c['desc']) ?></p></a><?php endforeach; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($links): ?>
<div class="sec-head"><h2>✨ 함께 즐길 거리</h2></div>
<div class="grid three picks">
  <?php foreach ($links as $c): ?><a class="card play-card" href="<?= e($c['url']) ?>"><span class="si"><?= $c['icon'] ?></span><b><?= e($c['title']) ?></b><p><?= e($c['desc']) ?></p></a><?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($posts): ?>
<div class="sec-head"><h2>📰 매거진에서 더 읽기</h2></div>
<ul class="srch-list">
  <?php foreach ($posts as $p): ?><li><a href="<?= site_url('stories/' . $p['slug']) ?>"><b><?= e($p['title']) ?></b><small><?= e(substr((string) $p['published_at'], 0, 10)) ?></small></a></li><?php endforeach; ?>
</ul>
<?php endif; ?>

<section class="prose">
  <h2><?= e($s['name']) ?> 시즌 안내</h2>
  <?php foreach ($s['intro'] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
  <h2>가기 전에 알아 두면 좋은 것</h2>
  <ul><?php foreach ($s['tips'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
  <p class="note">축제·공연 목록은 한국관광공사 TourAPI와 공연예술통합전산망(KOPIS) 자료에서 이름에 시즌 관련 말이 들어간 것을 자동으로 모은 것입니다. 일정은 바뀔 수 있으니 방문 전 공식 안내를 확인하세요.</p>
</section>
<?php if ($open) $this->load->view('partials/share_bar', array('share_title' => $s['title'], 'share_label' => '이 기획 공유하기')); ?>
