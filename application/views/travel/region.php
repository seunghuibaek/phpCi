<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a></p>
<h1><?= e($name) ?> 축제와 가볼 만한 곳</h1>
<p><?= e($story) ?></p>

<?php if ($fests): ?>
  <h2><?= e($name) ?> 행사</h2>
  <div class="grid"><?php foreach ($fests as $p) $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div>
<?php endif; ?>
<?php if ($spots): ?>
  <h2><?= e($name) ?> 대표 관광지</h2>
  <div class="grid"><?php foreach ($spots as $p) $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'place', 'today' => $today, 'regions' => $regions)); ?></div>
<?php endif; ?>
<?php if (! empty($hub_months)): ?>
<h2><?= e($name) ?> 월별 축제</h2>
<nav class="mnav hubnav" aria-label="<?= e($name) ?> 월별 축제"><?php foreach ($hub_months as $mm => $n): ?><a href="<?= site_url('travel/region/' . $code . '/' . $mm) ?>"><?= (int) substr($mm, 0, 4) ?>년 <?= (int) substr($mm, 5) ?>월 (<?= (int) $n ?>)</a><?php endforeach; ?></nav>
<p class="note"><a href="<?= site_url('travel/weekend/' . $code) ?>">이번 주말 <?= e($name) ?> 가볼 만한 곳 →</a></p>
<?php endif; ?>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI).</p>
