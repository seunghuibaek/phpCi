<?php $img = place_image($p); $map = place_map_link($p); echo ld_festival($p, $region, $img); ?>
<?php $this->load->view('partials/back_btn', array('back_href' => site_url('travel/region/' . $p['region']))); ?>
<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a> › <a href="<?= site_url('travel/region/' . $p['region']) ?>"><?= e($region) ?></a></p>
<?php
$live = strcmp((string) $p['end_dt'], $today) >= 0;   // 진행 중·예정
$wx_html = trim($this->load->view('travel/_weather', array('wx_title' => '축제 기간 날씨', 'wx_scope' => '축제 기간 중'), TRUE));
?>
<div class="fest">
<header class="fest-head">
  <div class="fest-top">
    <div class="fest-pills"><span class="pill-live"><?= e(place_badge($p, $today)) ?></span><span class="pill-region"><?= e($region) ?></span></div>
    <?php if ($live): ?><?php $this->load->view('partials/save_btn', array('save' => $save)); ?><script src="<?= asset('assets/js/save-toggle.js') ?>" defer></script><?php endif; ?>
  </div>
  <h1><?= e($p['title']) ?></h1>
  <div class="fest-facts">
    <div><span>기간</span><b><?= e(place_period($p)) ?></b></div>
    <?php if ($p['addr'] !== ''): ?><div><span>장소</span><b><?= e($p['addr']) ?></b></div><?php endif; ?>
    <?php if ($p['tel']): ?><div><span>문의</span><b><?= e($p['tel']) ?></b></div><?php else: ?><div><span>지역</span><b><?= e($region) ?></b></div><?php endif; ?>
  </div>
</header>

<div class="fest-grid">
  <div class="fest-main">
    <section class="card fest-intro">
      <h2>행사 소개</h2>
      <?php if ($img !== ''): ?><div class="fest-hero"><img class="hero" src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" referrerpolicy="no-referrer"></div><script src="<?= asset('assets/js/hero-fit.js') ?>" defer></script><script src="<?= asset('assets/js/img-zoom.js') ?>" defer></script><?php endif; ?>
      <p class="fest-lead"><?= e($story) ?></p>
      <?php if ($p['overview']): ?><p class="ov"><?= e($p['overview']) ?></p><?php endif; ?>
      <?php $this->load->view('partials/share_bar', array('share_title' => $p['title'] . ' (' . place_period($p) . ')', 'share_label' => '같이 갈 친구에게 공유하기')); ?>
    </section>
    <?php if ($wx_html !== ''): ?><section class="card fest-wx"><?= $wx_html ?></section><?php endif; ?>
  </div>

  <aside class="fest-side">
    <?php $this->load->view('partials/stay_box', array('region' => $region, 'addr' => $p['addr'])); ?>
    <section class="card fest-info">
      <h2>기본 정보</h2>
      <dl class="facts">
        <dt>기간</dt><dd><?= e(place_period($p)) ?></dd>
        <dt>장소</dt><dd><?= e($p['addr']) ?></dd>
        <?php if ($p['tel']): ?><dt>문의</dt><dd><?= e($p['tel']) ?></dd><?php endif; ?>
        <?php if ($map): ?><dt>지도</dt><dd class="maplinks"><?= map_links_html($map) ?></dd><?php endif; ?>
      </dl>
      <?php $this->load->view('partials/kakao_map', array('lat' => $p['mapy'], 'lng' => $p['mapx'], 'name' => $p['title'])); ?>
    </section>
    <?php if ($live) $this->load->view('partials/place_meetup', array('meetup_on' => ! empty($meetup_on), 'meetups' => isset($meetups) ? $meetups : array(), 'p' => $p, 'what' => '이 축제')); ?>
  </aside>
</div>
</div>

<?php if (! empty($editions)): ?>
  <h2>지난 회차</h2>
  <p><?= e(implode(' ', $edition_cmp)) ?></p>
  <ul class="same-list">
    <?php foreach ($editions as $ed): ?>
      <li><b><?= e(substr($ed['start_dt'], 0, 4)) ?>년</b> <?= e(place_period($ed)) ?> (<?= (int) Festival_history::period_days($ed) ?>일간)<?php if ($ed['addr'] !== ''): ?> <span class="muted">· <?= e($ed['addr']) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
  <p class="note">이 사이트가 한국관광공사 TourAPI에서 모아 둔 회차 기록입니다.</p>
<?php endif; ?>

<?php $this->load->view('community/_reviews', array('board' => 'travel', 'ref_type' => 'festival', 'ref_id' => $p['contentid'], 'ref_title' => $p['title'])); ?>

<?php if (! empty($same_fest) || ! empty($same_show)): ?>
<section class="card fest-sec">
  <h2>같은 기간 함께 가 볼 만한 곳</h2>
  <p>축제 기간<?= $p['start_dt'] < $today ? '의 남은 날' : '' ?>(<?= e(place_period(array('start_dt' => max($p['start_dt'], $today), 'end_dt' => $p['end_dt']))) ?>)에 축제장에서 30km 안에서 함께 열리는
    <?= $same_fest ? '축제 ' . count($same_fest) . '곳' : '' ?><?= $same_fest && $same_show ? '과 ' : '' ?><?= $same_show ? '공연 ' . count($same_show) . '편' : '' ?>입니다.</p>
  <?php if ($same_fest): ?>
    <ul class="same-list">
      <?php foreach ($same_fest as $x): ?><li><a href="<?= site_url('travel/festival/' . $x['contentid']) ?>"><?= e($x['title']) ?></a> <span class="muted">· <?= e(place_period($x)) ?> · 약 <?= number_format($x['dist'], 1) ?>km · 겹치는 날 <?= (int) $x['overlap'] ?>일</span></li><?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if ($same_show): ?>
    <div class="grid"><?php foreach ($same_show as $s): ?><div class="same-cell"><?php $this->load->view('partials/show_card', array('s' => $s, 'today' => $today)); ?><p class="muted same-dist">축제장에서 약 <?= number_format($s['dist'], 1) ?>km</p></div><?php endforeach; ?></div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php $this->load->view('partials/course_builder', array('course' => isset($course) ? $course : NULL)); ?>

<?php if ($near): ?>
<section class="card fest-sec">
  <h2>근처 가볼 만한 곳</h2>
  <div class="grid"><?php foreach ($near as $s) $this->load->view('partials/place_card', array('p' => $s, 'kind' => 'place', 'today' => $today, 'regions' => $regions)); ?></div>
</section>
<?php endif; ?>
<?php $this->load->view('partials/more_links', array('links' => $hub_links, 'heading' => $region . ' 더 둘러보기')); ?>
<?php $this->load->view('partials/coupang_box'); ?>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI). 행사 일정은 변경될 수 있으니 방문 전 공식 안내를 확인하세요.</p>
