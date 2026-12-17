<?php
// 본문($body)은 Fortune_daily 가 서버에서 만든 HTML 입니다 (모든 값은 라이브러리 안에서 이스케이프).
$ld_items = array(array('@type' => 'ListItem', 'position' => 1, 'name' => '오늘의 운세', 'item' => site_url('today')));
foreach ($crumbs as $i => $c) $ld_items[] = array('@type' => 'ListItem', 'position' => $i + 2, 'name' => $c[0], 'item' => site_url($c[1]));
?>
<?php if (count($ld_items) > 1): ?>
<script type="application/ld+json"><?= json_encode(array('@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ld_items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<header class="sj-hero card">
<h1><?= e($h1) ?></h1>
<p class="sj-lead">오늘의 일진으로 띠별·별자리 흐름을 가볍게 살펴봐요.</p>
<p class="tabs"><a class="btn" href="<?= site_url('today') ?>">오늘의 운세</a> <a class="btn ghost" href="<?= site_url('week') ?>">이번 주 운세</a> <a class="btn ghost" href="<?= site_url('year/' . newyear_link()[0]) ?>"><?= newyear_link()[1] ?></a> <a class="btn ghost" href="<?= site_url('tarot') ?>">🃏 타로</a></p>
</header>
<nav class="tabs ft-signs" aria-label="띠별 운세">
  <?php foreach ($nav['zodiac'] as $z): ?><a class="btn<?= $z[2] ? '' : ' ghost' ?>" href="<?= site_url($z[1]) ?>"<?= $z[2] ? ' aria-current="page"' : '' ?>><?= e($z[0]) ?></a> <?php endforeach; ?>
</nav>
<div id="today"><?= $body ?></div>
<?php if (! empty($my_slug)): ?>
<p class="row"><button type="button" class="btn ghost sm" id="save-my-sign" data-slug="<?= e($my_slug) ?>" data-name="<?= e($my_name) ?>">📌 <?= e($my_name) ?>를 내 띠로 저장 (홈에서 바로 보기)</button></p>
<script src="<?= asset('assets/js/my-sign.js') ?>" defer></script>
<p class="row"><button type="button" class="btn ghost sm" data-push hidden>🔔 매일 아침 운세 알림 받기</button></p>
<script src="<?= asset('assets/js/push.js') ?>" defer></script>
<?php endif; ?>
<nav class="tabs" aria-label="다른 날 운세">
  <?php foreach ($nav['days'] as $x): ?><a class="btn ghost" href="<?= site_url($x[1]) ?>" rel="<?= $x[2] < 0 ? 'prev' : 'next' ?>"><?= $x[2] < 0 ? '← ' : '' ?><?= e($x[0]) ?><?= $x[2] > 0 ? ' →' : '' ?></a> <?php endforeach; ?>
  <?php if ($nav['whole']): ?><a class="btn ghost" href="<?= site_url($nav['whole'][1]) ?>"><?= e($nav['whole'][0]) ?></a><?php endif; ?>
</nav>
<?php $this->load->view('partials/share_bar', array('share_title' => $h1, 'share_label' => '이 운세 공유하기')); ?>
<?php if (! empty($fortune_key)) $this->load->view('partials/fortune_talk', array('fkey' => $fortune_key, 'fname' => $h1)); ?>
<p class="note">생년월일로 보는 <a href="<?= site_url('saju') ?>">나만의 오늘의 운세</a>도 확인해 보세요. 재미로 즐기는 콘텐츠입니다.</p>
<?php $this->load->view('partials/next_picks', array('current' => 'today', 'mode' => 'fortune', 'heading' => '오늘 기분 전환은 이걸로')); ?>
