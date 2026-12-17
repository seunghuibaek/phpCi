<h1>진행 중인 축제·행사 목록</h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'list')); ?>
<p class="datelabel">기준일 <?= e(date('Y-m-d')) ?></p>
<p>오늘 열리고 있는 행사와 곧 시작할 행사를 모았습니다. 지역을 고르면 그 지역의 행사만 볼 수 있어요.</p>

<div class="rwrap"><div class="fbar" role="group" aria-label="지역 선택">
  <a class="fchip all <?= $code === '' && $dir_label === '' ? 'on' : '' ?>" href="<?= e($pin['val'] !== '' ? $pin['all'] : site_url('travel/list')) ?>">전체 <span class="n"><?= (int) $total ?></span></a>
  <?php foreach ($counts as $rc => $n): ?>
    <a class="fchip <?= $code === (string) $rc ? 'on' : '' ?>" href="<?= site_url('travel/list') ?>?region=<?= urlencode($rc) ?>"><?= e(region_label($rc, $regions)) ?> <span class="n"><?= (int) $n ?></span></a>
  <?php endforeach; ?>
</div></div>
<?php if ($dir_label !== ''): ?><p class="rlink">🧭 <b><?= e($dir_label) ?> 지방</b>(<?= e($dir_regions) ?>) 행사 <?= count($ongoing) + count($upcoming) ?>건 · <a href="<?= e(site_url('travel/list') . '?all=1') ?>">전체 보기</a></p><?php elseif ($q !== ''): ?><p class="rlink">「<?= e($q) ?>」 검색 결과 <?= count($ongoing) + count($upcoming) ?>건 · <a href="<?= e($pin['val'] !== '' ? $pin['all'] : site_url('travel/list')) ?>">검색 지우기</a></p><?php else: $this->load->view('partials/pin_bar', array('pin' => $pin)); endif; ?>
<?php if ($code !== ''): ?><p class="rlink"><a href="<?= site_url('travel/region/' . $code) ?>"><?= e(region_label($code, $regions)) ?> 대표 관광지와 전체 행사 보기 →</a></p><?php endif; ?>

<?php if ($ongoing): ?>
<section>
  <h2>지금 진행 중 <small><?= count($ongoing) ?></small></h2>
  <div class="grid"><?php foreach ($ongoing as $p): ?><div><?php $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php $this->load->view('partials/blog_widget'); ?>
<?php if ($upcoming): ?>
<section>
  <h2>곧 시작해요 <small><?= count($upcoming) ?></small></h2>
  <div class="grid"><?php foreach ($upcoming as $p): ?><div><?php $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php if (! $ongoing && ! $upcoming): ?><p class="empty"><?= $q !== '' ? '검색어와 맞는' : '선택한 지역에는' ?> 진행 중이거나 예정된 행사가 없어요.</p><?php endif; ?>

<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI). 이미지는 한국관광공사 제공(공공누리 1·3유형)이며 변경 없이 표시합니다. 행사 일정은 변경될 수 있으니 방문 전 공식 안내를 확인하세요.</p>
