<?php
// 필터를 유지한 채 일부만 바꾼 주소 만들기
$url = function ($over = array()) use ($f, $pin) {
    $p = array_merge(array('state' => $f['state'], 'genre' => $f['genre'], 'area' => $f['area'], 'q' => $f['q']), $over);
    if ($p['state'] === 'ongoing') unset($p['state']);
    $p = array_filter($p, function ($v) { return $v !== '' && $v !== NULL; });
    if (! $p && $pin['val'] !== '') $p = array('all' => 1);   // 📌 기본값이 있으면 "전체"는 기본값을 건너뛰는 주소로
    return site_url('show') . ($p ? '?' . http_build_query($p) : '');
};
$stateTabs = array('ongoing' => '지금 공연 중', 'upcoming' => '공연 예정', 'all' => '전체');
?>
<h1>공연 정보</h1>
<?php $this->load->view('partials/show_tabs', array('active' => 'list')); ?>
<p class="datelabel">기준일 <?= e(date('Y-m-d')) ?></p>
<p>지금 공연 중이거나 곧 시작하는 연극·뮤지컬·콘서트·클래식·무용 공연을 모았습니다. 장르와 지역을 골라 보세요.</p>

<form class="sform" method="get" action="<?= site_url('show') ?>" role="search">
  <?php if ($f['state'] !== 'ongoing'): ?><input type="hidden" name="state" value="<?= e($f['state']) ?>"><?php endif; ?>
  <?php if ($f['genre'] !== ''): ?><input type="hidden" name="genre" value="<?= e($f['genre']) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="공연명·공연장 검색" maxlength="40" aria-label="공연명 또는 공연장 검색">
  <select name="area" aria-label="지역" onchange="this.form.submit()">
    <option value="">전체 지역</option>
    <?php foreach ($areas as $a => $n): ?><option value="<?= e($a) ?>" <?= $f['area'] === $a ? 'selected' : '' ?>><?= e(show_area_short($a)) ?> (<?= (int) $n ?>)</option><?php endforeach; ?>
  </select>
  <button class="btn sm" type="submit">검색</button>
</form>

<div class="rwrap"><div class="fbar" role="group" aria-label="공연 상태">
  <?php foreach ($stateTabs as $k => $label): ?>
    <a class="fchip <?= $f['state'] === $k ? 'on' : '' ?>" href="<?= e($url(array('state' => $k, 'page' => ''))) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div></div>
<div class="rwrap2"><div class="fbar" role="group" aria-label="장르 선택">
  <a class="fchip all <?= $f['genre'] === '' ? 'on' : '' ?>" href="<?= e($url(array('genre' => ''))) ?>">전체 장르</a>
  <?php foreach ($genres as $g => $n): ?>
    <a class="fchip <?= $f['genre'] === $g ? 'on' : '' ?>" href="<?= e($url(array('genre' => $g))) ?>"><?= e($g) ?> <span class="n"><?= (int) $n ?></span></a>
  <?php endforeach; ?>
</div></div>
<?php if ($f['q'] === '' && $f['state'] === 'ongoing') $this->load->view('partials/pin_bar', array('pin' => $pin)); ?>

<?php if ($rows): ?>
<section>
  <h2>검색 결과 <small><?= number_format($total) ?>건</small></h2>
  <div class="grid"><?php foreach ($rows as $s): ?><div><?php $this->load->view('partials/show_card', array('s' => $s, 'today' => $today)); ?></div><?php endforeach; ?></div>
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
<p class="empty"><?= $f['q'] !== '' || $f['genre'] !== '' || $f['area'] !== '' ? '조건에 맞는 공연이 없어요. 필터를 줄여 보세요.' : '아직 불러온 공연 정보가 없어요.' ?></p>
<?php endif; ?>

<?php if (! empty($hub_links)): ?>
<h2>장르·지역별 공연 모아 보기</h2>
<nav class="mnav hubnav" aria-label="장르·지역별 공연"><?php foreach ($hub_links as $l): ?><a href="<?= e(site_url($l[1])) ?>"><?= e($l[0]) ?> (<?= (int) $l[2] ?>)</a><?php endforeach; ?></nav>
<?php endif; ?>
<p class="note">데이터 출처: 공연예술통합전산망(KOPIS, <a href="https://www.kopis.or.kr" target="_blank" rel="noopener">www.kopis.or.kr</a>) 오픈 API. 공연 일정·가격·출연진은 변경될 수 있으니 예매 전 예매처의 공식 안내를 확인하세요.</p>
