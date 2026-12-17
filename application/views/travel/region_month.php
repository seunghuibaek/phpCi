<?php
// 지역 × 월 허브: $name 지역, $ym, $y, $m, $fs 행사, $months 이 지역의 허브 있는 달(ym => 행사 수)
$dow = array('일', '월', '화', '수', '목', '금', '토');
echo ld_script(array('@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => "{$y}년 {$m}월 {$name} 축제", 'numberOfItems' => count($fs),
    'itemListElement' => array_map(function ($f, $i) { return array('@type' => 'ListItem', 'position' => $i + 1, 'url' => site_url('travel/festival/' . $f['contentid']), 'name' => $f['title']); }, array_slice($fs, 0, 20), array_keys(array_slice($fs, 0, 20)))));
echo ld_breadcrumbs(array(array('여행', 'travel'), array($name, 'travel/region/' . $code), array("{$m}월 축제")));
?>
<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a> › <a href="<?= site_url('travel/region/' . $code) ?>"><?= e($name) ?></a></p>
<h1><?= (int) $y ?>년 <?= (int) $m ?>월 <?= e($name) ?> 축제 (<?= count($fs) ?>곳)</h1>
<p><?= e($name) ?>에서 <?= (int) $m ?>월에 열리는 축제와 행사를 날짜순으로 모았어요. 기준일 <?= e(date('Y-m-d')) ?>.</p>
<p><?= e($story) ?></p>

<div class="grid"><?php foreach ($fs as $p) $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div>

<?php if (count($months) > 1): ?>
<h2><?= e($name) ?> 다른 달 축제</h2>
<nav class="mnav hubnav" aria-label="<?= e($name) ?> 월별 축제">
  <?php foreach ($months as $mm => $n): if ($mm === $ym) continue; ?><a href="<?= site_url('travel/region/' . $code . '/' . $mm) ?>"><?= (int) substr($mm, 5) ?>월 (<?= (int) $n ?>)</a><?php endforeach; ?>
</nav>
<?php endif; ?>
<p class="note"><a href="<?= site_url('travel/month/' . $ym) ?>">전국 <?= (int) $m ?>월 축제 캘린더</a> · <a href="<?= site_url('travel/weekend/' . $code) ?>">이번 주말 <?= e($name) ?></a> · <a href="<?= site_url('travel/region/' . $code) ?>"><?= e($name) ?> 가볼 만한 곳</a></p>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI). 행사 일정은 변경될 수 있으니 방문 전 공식 안내를 확인하세요.</p>
