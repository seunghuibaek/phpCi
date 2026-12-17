<?php
$url = function ($over = array()) use ($f) {
    $p = array_merge(array('state' => $f['state'], 'free' => $f['free'] ? '' : '0', 'area' => $f['area'], 'q' => $f['q']), $over);
    if ($p['state'] === 'ongoing') unset($p['state']);
    $p = array_filter($p, function ($v) { return $v !== '' && $v !== NULL; });
    return site_url('exhibit') . ($p ? '?' . http_build_query($p) : '');
};
$stateTabs = array('ongoing' => '지금 하는 전시', 'upcoming' => '전시 예정', 'all' => '전체');
?>
<h1><?= $f['free'] ? '무료 전시' : '전시 정보' ?></h1>
<?php $this->load->view('partials/show_tabs', array('active' => 'exhibit')); ?>
<p class="datelabel">기준일 <?= e(date('Y-m-d')) ?></p>
<p>미술관·박물관·갤러리에서 열리는 전시를 모았어요. 곧 끝나는 전시부터 보여 드려요.<?= $counts['live'] ? ' 지금 보이는 전시 ' . (int) $counts['live'] . '개 중 무료는 ' . (int) $counts['free'] . '개예요.' : '' ?></p>

<form class="sform" method="get" action="<?= site_url('exhibit') ?>" role="search">
  <?php if ($f['state'] !== 'ongoing'): ?><input type="hidden" name="state" value="<?= e($f['state']) ?>"><?php endif; ?>
  <?php if (! $f['free']): ?><input type="hidden" name="free" value="0"><?php endif; ?>
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="전시명·장소 검색" maxlength="40" aria-label="전시명 또는 장소 검색">
  <select name="area" aria-label="지역" onchange="this.form.submit()">
    <option value="">전체 지역</option>
    <?php foreach ($areas as $a => $n): ?><option value="<?= e($a) ?>" <?= $f['area'] === $a ? 'selected' : '' ?>><?= e(show_area_short($a)) ?> (<?= (int) $n ?>)</option><?php endforeach; ?>
  </select>
  <button class="btn sm" type="submit">검색</button>
</form>

<div class="rwrap"><div class="fbar" role="group" aria-label="관람료">
  <a class="fchip <?= $f['free'] ? 'on' : '' ?>" href="<?= e($url(array('free' => '', 'page' => ''))) ?>">무료 전시</a>
  <a class="fchip <?= ! $f['free'] ? 'on' : '' ?>" href="<?= e($url(array('free' => '0', 'page' => ''))) ?>">유료 포함 전체</a>
</div></div>
<div class="rwrap2"><div class="fbar" role="group" aria-label="전시 상태">
  <?php foreach ($stateTabs as $k => $label): ?><a class="fchip <?= $f['state'] === $k ? 'on' : '' ?>" href="<?= e($url(array('state' => $k, 'page' => ''))) ?>"><?= e($label) ?></a><?php endforeach; ?>
</div></div>

<?php if ($rows): ?>
<section>
  <h2>검색 결과 <small><?= number_format($total) ?>건</small></h2>
  <div class="grid"><?php foreach ($rows as $r): ?><div><?php $this->load->view('partials/exhibit_card', array('r' => $r, 'today' => $today)); ?></div><?php endforeach; ?></div>
</section>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="페이지">
  <?php
  $from = max(1, $page - 4); $to = min($pages, $from + 8); $from = max(1, $to - 8);
  if ($page > 1): ?><a href="<?= e($url(array('page' => $page - 1))) ?>" rel="prev">이전</a><?php endif;
  for ($i = $from; $i <= $to; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e($url(array('page' => $i > 1 ? $i : ''))) ?>"><?= $i ?></a><?php endfor;
  if ($page < $pages): ?><a href="<?= e($url(array('page' => $page + 1))) ?>" rel="next">다음</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php else: ?>
<p class="empty"><?= $f['q'] !== '' || $f['area'] !== '' || $f['state'] !== 'ongoing' ? '조건에 맞는 전시가 없어요. 필터를 줄여 보세요.' : '아직 불러온 전시 정보가 없어요.' ?></p>
<?php endif; ?>

<p class="note">데이터 출처: 한국문화정보원 문화포털(공공데이터포털 '한눈에보는문화정보조회서비스'). 전시 소개가 없는 전시는 누르면 전시를 연 곳의 공식 안내 페이지로 이동해요. 전시 기간·관람료·휴관일은 바뀔 수 있으니 방문 전 공식 안내를 확인하세요.</p>
