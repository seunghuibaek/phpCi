<?php // 내 주변 결과 조각. $fests, $spots, $shows (각 행에 dist km), $km, $today, $regions ?>
<?php if (! $fests && ! $spots && ! $shows): ?>
  <p class="empty"><?= (int) $km ?>km 안에서 찾은 곳이 없어요. 거리를 넓혀 보세요.</p>
<?php endif; ?>
<?php if ($fests): ?>
<section>
  <h2>가까운 축제·행사 <small><?= count($fests) ?></small></h2>
  <div class="grid"><?php foreach ($fests as $p): ?><div><p class="note">약 <?= number_format($p['dist'], 1) ?>km</p><?php $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php if ($spots): ?>
<section>
  <h2>가까운 가볼 만한 곳 <small><?= count($spots) ?></small></h2>
  <div class="grid"><?php foreach ($spots as $p): ?><div><p class="note">약 <?= number_format($p['dist'], 1) ?>km</p><?php $this->load->view('partials/place_card', array('p' => $p, 'kind' => 'place', 'today' => $today, 'regions' => $regions)); ?></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php if ($shows): ?>
<section>
  <h2>2주 안에 볼 수 있는 공연 <small><?= count($shows) ?></small></h2>
  <div class="grid"><?php foreach ($shows as $s): ?><div><p class="note">약 <?= number_format($s['dist'], 1) ?>km</p><?php $this->load->view('partials/show_card', array('s' => $s, 'today' => $today)); ?></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<p class="note">거리는 직선거리예요. 데이터 출처: 한국관광공사 TourAPI, 공연예술통합전산망(KOPIS).</p>
