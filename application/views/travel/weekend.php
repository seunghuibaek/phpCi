<?php
// 이번 주말 허브: $name(전국|지역), $label 기간, $fs 행사, $shows 공연(전국만), $region_counts 지역별 행사 수
echo ld_breadcrumbs(array(array('여행', 'travel'), array('이번 주말' . ($code !== '' ? ' ' . $name : ''))));
?>
<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a></p>
<h1>이번 주말 <?= e($name) ?> 가볼 만한 곳</h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'weekend')); ?>
<p class="datelabel"><?= e($label) ?> · 행사 <?= count($fs) ?>개<?= $shows ? ' · 공연 ' . count($shows) . '개' : '' ?></p>
<?php
$near_end = 0; foreach ($fs as $f) if ($f['end_dt'] >= $from && $f['end_dt'] <= $to) $near_end++;
?>
<p><?= e($label) ?>, <?= e($name) ?>에서 열리는 축제와 행사를 모았어요.<?= $fs ? ' 이번 주말에 시작하거나 끝나는 행사를 먼저 보여 드려요.' : '' ?><?= $near_end ? " 이 중 {$near_end}개는 이번 주말이 마지막이에요." : '' ?> 이 페이지는 매주 자동으로 바뀝니다.</p>

<?php if ($region_counts): ?>
<nav class="mnav hubnav" aria-label="지역별 이번 주말 행사">
  <a href="<?= site_url('travel/weekend') ?>"<?= $code === '' ? ' class="on"' : '' ?>>전국</a>
  <?php foreach ($region_counts as $c => $n): if (! isset($regions[$c])) continue; ?><a href="<?= site_url('travel/weekend/' . $c) ?>"<?= $c === $code ? ' class="on"' : '' ?>><?= e($regions[$c]) ?> (<?= (int) $n ?>)</a><?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if ($fs): ?>
  <h2>축제·행사</h2>
  <div class="grid"><?php foreach ($fs as $p) $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div>
<?php else: ?>
  <p class="card">이번 주말에 열리는 행사 정보가 아직 없어요. <a href="<?= site_url('travel/list') ?>">진행·예정 행사 목록</a>을 확인해 보세요.</p>
<?php endif; ?>
<?php if ($shows): ?>
  <h2>이번 주말 공연</h2>
  <div class="grid"><?php foreach ($shows as $s) $this->load->view('partials/show_card', array('s' => $s, 'today' => $today)); ?></div>
  <p class="note"><a href="<?= site_url('show') ?>">공연 전체 보기 →</a></p>
<?php endif; ?>
<p class="note"><a href="<?= site_url('travel/calendar') ?>">이번 달 축제 캘린더</a> · <a href="<?= site_url('travel/near') ?>">내 주변 행사 찾기</a></p>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI), 공연예술통합전산망(KOPIS). 일정은 변경될 수 있으니 방문 전 공식 안내를 확인하세요.</p>
