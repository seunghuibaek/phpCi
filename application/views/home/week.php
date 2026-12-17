<?php
// 본문($body)은 Fortune_weekly 가 서버에서 만든 HTML 입니다 (모든 값은 라이브러리 안에서 이스케이프).
$ld_items = array(array('@type' => 'ListItem', 'position' => 1, 'name' => '이번 주 운세', 'item' => site_url('week')));
foreach ($crumbs as $i => $c) $ld_items[] = array('@type' => 'ListItem', 'position' => $i + 2, 'name' => $c[0], 'item' => site_url($c[1]));
?>
<?php if (count($ld_items) > 1): ?>
<script type="application/ld+json"><?= json_encode(array('@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ld_items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<header class="sj-hero card">
<h1><?= e($h1) ?></h1>
<p class="sj-lead">월요일부터 일요일까지, 한 주의 흐름을 미리 살펴봐요.</p>
<p class="tabs"><a class="btn ghost" href="<?= site_url('today') ?>">오늘의 운세</a> <a class="btn" href="<?= site_url('week') ?>">이번 주 운세</a> <a class="btn ghost" href="<?= site_url('year/' . newyear_link()[0]) ?>"><?= newyear_link()[1] ?></a> <a class="btn ghost" href="<?= site_url('tarot') ?>">🃏 타로</a></p>
</header>
<nav class="tabs ft-signs" aria-label="띠별 주간 운세">
  <?php foreach ($nav['zodiac'] as $z): ?><a class="btn<?= $z[2] ? '' : ' ghost' ?>" href="<?= site_url($z[1]) ?>"<?= $z[2] ? ' aria-current="page"' : '' ?>><?= e($z[0]) ?></a> <?php endforeach; ?>
</nav>
<div id="week"><?= $body ?></div>
<nav class="tabs" aria-label="다른 주 운세">
  <?php foreach ($nav['days'] as $x): ?><a class="btn ghost" href="<?= site_url($x[1]) ?>" rel="<?= $x[2] < 0 ? 'prev' : 'next' ?>"><?= $x[2] < 0 ? '← ' : '' ?><?= e($x[0]) ?><?= $x[2] > 0 ? ' →' : '' ?></a> <?php endforeach; ?>
  <?php if ($nav['whole']): ?><a class="btn ghost" href="<?= site_url($nav['whole'][1]) ?>"><?= e($nav['whole'][0]) ?></a><?php endif; ?>
</nav>
<?php $this->load->view('partials/share_bar', array('share_title' => $h1, 'share_label' => '이 주간 운세 공유하기')); ?>
<p class="note">오늘의 운세는 <a href="<?= site_url('today') ?>">여기</a>에서, 생년월일로 보는 사주는 <a href="<?= site_url('saju') ?>">여기</a>에서 확인할 수 있어요. 재미로 즐기는 콘텐츠입니다.</p>
