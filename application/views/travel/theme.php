<?php
$ctype_names = array('12' => '관광지', '39' => '음식점', '38' => '쇼핑', '14' => '문화시설', '28' => '레포츠');
$months = $t['months'];
$mtxt = count($months) === 12 ? '사철' : implode('·', array_map(function ($m) { return $m . '월'; }, $months));
$peaktxt = $t['peak'] ? implode('·', array_map(function ($m) { return $m . '월'; }, $t['peak'])) : '';
$tg = $this->travel_guide;
?>
<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a> › <a href="<?= site_url('travel/guide') ?>">여행 정보</a></p>
<h1><?= $t['icon'] ?> <?= e($t['name']) ?></h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'guide')); ?>
<p class="lead-p"><?= e($t['tagline']) ?></p>
<p class="tmeta"><span class="tbadge <?= $weight >= 2 ? '' : 'off' ?>"><?= $weight >= 2 && count($months) < 12 ? '지금 제철' : ($weight >= 1 ? '언제든 좋아요' : '지금은 비수기') ?></span>
  추천 시기 <b><?= e($mtxt) ?></b><?= $peaktxt !== '' ? ' · 절정 <b>' . e($peaktxt) . '</b>' : '' ?></p>
<?php foreach ($t['intro'] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>

<?php if ($by_region): ?>
<div class="rwrap"><div class="fbar" role="group" aria-label="지역 선택">
  <a class="fchip all <?= $code === '' ? 'on' : '' ?>" href="<?= e(site_url('travel/guide/' . $key)) ?>">전체 <span class="n"><?= (int) array_sum($by_region) ?></span></a>
  <?php foreach ($by_region as $rc => $n): ?>
    <a class="fchip <?= $code === (string) $rc ? 'on' : '' ?>" href="<?= e(site_url('travel/guide/' . $key) . '?region=' . urlencode($rc)) ?>"><?= e(region_label($rc, $regions)) ?> <span class="n"><?= (int) $n ?></span></a>
  <?php endforeach; ?>
</div></div>
<?php endif; ?>

<?php if ($rows): ?>
<section>
  <h2><?= e($t['name']) ?> <?= $code !== '' ? e(region_label($code, $regions)) . ' ' : '' ?>추천 <small><?= count($rows) ?>곳</small></h2>
  <div class="grid"><?php foreach ($rows as $p) $this->load->view('partials/trip_card', array('p' => $p, 'theme_key' => $key, 'regions' => $regions, 'tg' => $tg, 'ctype_names' => $ctype_names)); ?></div>
</section>
<?php else: ?>
<p class="empty"><?= $ready ? '아직 수집된 장소가 없어요. 데이터가 모이면 이곳에 나타나요.' : '여행 정보 데이터를 준비하는 중이에요.' ?></p>
<?php endif; ?>

<section>
  <h2>이럴 땐 이렇게 다녀오세요</h2>
  <ul class="tips"><?php foreach ($t['tips'] as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
</section>

<section>
  <h2>다른 여행 테마</h2>
  <p class="chips"><?php foreach ($ranked as $k => $o): if ($k === $key) continue; ?><a href="<?= e(site_url('travel/guide/' . $k)) ?>"><?= $o['icon'] ?> <?= e($o['name']) ?></a><?php endforeach; ?></p>
</section>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI). 이미지는 한국관광공사 제공(공공누리 1·3유형)이며 변경 없이 표시합니다. 개화·단풍 시기와 운영 정보는 해마다 달라지니 방문 전 공식 안내를 확인하세요.</p>
