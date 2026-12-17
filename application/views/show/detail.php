<?php
$img = show_img($s['poster']);
echo ld_show($s, $img);
$fact = function ($label, $val) { return trim((string) $val) === '' ? '' : '<dt>' . e($label) . '</dt><dd>' . nl2br(e($val)) . '</dd>'; };
?>
<?php $this->load->view('partials/back_btn', array('back_href' => site_url('show'))); ?>
<p class="datelabel"><a href="<?= site_url('show') ?>">공연</a> › <a href="<?= e(show_hub_path($s['genre']) !== '' ? site_url(show_hub_path($s['genre'])) : site_url('show') . '?genre=' . rawurlencode($s['genre'])) ?>"><?= e($s['genre']) ?></a><?php if (show_hub_path($s['genre'], $s['area']) !== ''): ?> › <a href="<?= e(site_url(show_hub_path($s['genre'], $s['area']))) ?>"><?= e(show_area_short($s['area'])) ?> <?= e(show_genre_short($s['genre'])) ?></a><?php endif; ?></p>
<article class="dcard">
<h1><?= e($s['title']) ?></h1>
<p class="dc-meta"><b><?= e(show_period($s)) ?></b> · <?= e(show_badge($s, $today)) ?><?php $pl = show_price_label($s); if ($pl !== '') echo ' · <b>' . e($pl) . '</b>'; ?></p>
<?php if ($s['end_dt'] >= $today) $this->load->view('partials/save_btn', array('save' => $save)); ?>
<?php if (trim((string) $s['tags']) !== ''): ?><p class="chips"><?php foreach (explode(',', $s['tags']) as $t): ?><span class="pill"><?= e($t) ?></span> <?php endforeach; ?></p><?php endif; ?>

<div class="sdetail">
  <?php if ($img !== ''): ?><img class="poster" src="<?= e($img) ?>" alt="<?= e($s['title']) ?> 포스터" referrerpolicy="no-referrer"><?php endif; ?>
  <div class="sinfo">
    <dl class="facts">
      <?= $fact('기간', show_period($s)) ?>
      <?= $fact('공연장', $s['venue']) ?>
      <?= $fact('지역', $area) ?>
      <?= $fact('장르', $s['genre']) ?>
      <?= $fact('공연 시간', $s['schedule']) ?>
      <?= $fact('러닝타임', $s['runtime']) ?>
      <?= $fact('관람 연령', $s['age']) ?>
      <?= $fact('출연', $s['cast_txt']) ?>
      <?= $fact('제작진', $s['crew_txt']) ?>
      <?= $fact('제작사', $s['producer']) ?>
      <?php if (trim((string) $s['price']) !== ''): ?><dt>티켓 가격</dt><dd><?php foreach (show_price_lines($s['price']) as $line): ?><div><?= e($line) ?></div><?php endforeach; ?></dd><?php endif; ?>
    </dl>
    <?php
    $links = array();
    foreach ($s['links'] as $l) { $u = show_safe_link(isset($l['url']) ? $l['url'] : ''); if ($u !== '') $links[] = array(isset($l['name']) ? $l['name'] : '', $u); }
    $bn = show_booking_note($s, $today);
    if ($bn !== ''): ?><p class="note"><?= e($bn) ?></p><?php endif;
    if ($links): ?>
      <p class="tickets"><?php foreach ($links as $l): ?><a class="btn" href="<?= e($l[1]) ?>" target="_blank" rel="noopener nofollow"><?= e($l[0] !== '' ? $l[0] . '에서 예매' : '예매하기') ?></a><?php endforeach; ?></p>
    <?php endif; ?>
  </div>
</div>

<?php $this->load->view('partials/place_meetup', array('meetup_on' => ! empty($meetup_on), 'meetups' => isset($meetups) ? $meetups : array(), 'p' => array('contentid' => $s['show_id']),
    'what' => '이 공연', 'label' => '을 같이 볼 사람 찾기', 'write_url' => site_url('community/meetup/write?show=' . rawurlencode($s['show_id'])))); ?>

<?php if (trim((string) $s['story']) !== ''): ?><h2>공연 소개</h2><p class="ov"><?= e($s['story']) ?></p><?php endif; ?>

<?php $this->load->view('partials/share_bar', array('share_title' => $s['title'], 'share_label' => '이 공연 공유하기')); ?>
<?php $v = $s['venue_info']; if ($v): ?>
  <h2>공연장 정보</h2>
  <dl class="facts">
    <?= $fact('공연장', $v['name']) ?>
    <?= $fact('주소', $v['addr']) ?>
    <?= $fact('전화', $v['tel']) ?>
    <?= $fact('규모', ($v['seats'] ? number_format((int) $v['seats']) . '석' : '') . ($v['halls'] && (int) $v['halls'] > 1 ? ' · ' . (int) $v['halls'] . '개 공연장' : '')) ?>
    <?= $fact('구분', $v['kind']) ?>
    <?php if (trim((string) $v['facilities']) !== ''): ?><dt>편의·접근성</dt><dd><?php foreach (explode(',', $v['facilities']) as $fc): ?><span class="pill"><?= e($fc) ?></span> <?php endforeach; ?></dd><?php endif; ?>
    <?php $vu = show_safe_link($v['url']); if ($vu !== ''): ?><dt>홈페이지</dt><dd><a href="<?= e($vu) ?>" target="_blank" rel="noopener nofollow"><?= e($vu) ?></a></dd><?php endif; ?>
    <?php $vm = map_links($v['name'], $v['lat'], $v['lon'], $v['addr']); if ($vm): ?><dt>지도</dt><dd class="maplinks"><?= map_links_html($vm) ?></dd><?php endif; ?>
  </dl>
  <?php $this->load->view('partials/kakao_map', array('lat' => $v['lat'], 'lng' => $v['lon'], 'name' => $v['name'])); ?>
<?php endif; ?>
<?php $this->load->view('partials/stay_box', array('region' => $area, 'addr' => isset($s['venue_info']['addr']) ? $s['venue_info']['addr'] : '')); ?>

<?php if ($s['intro_images']): ?>
  <h2>소개 이미지</h2>
  <div class="intro-imgs"><?php foreach (array_slice($s['intro_images'], 0, 8) as $u): $u = show_img($u); if ($u === '') continue; ?>
    <img src="<?= e($u) ?>" alt="<?= e($s['title']) ?> 소개 이미지" loading="lazy" referrerpolicy="no-referrer">
  <?php endforeach; ?></div>
<?php endif; ?>

</article>

<script src="<?= asset('assets/js/save-toggle.js') ?>" defer></script>
<script src="<?= asset('assets/js/img-zoom.js') ?>" defer></script>
<?php $this->load->view('community/_reviews', array('ref_type' => 'show', 'ref_id' => $s['show_id'], 'ref_title' => $s['title'])); ?>

<?php if ($related): ?>
  <h2>비슷한 공연</h2>
  <div class="grid"><?php foreach ($related as $r): ?><div><?php $this->load->view('partials/show_card', array('s' => $r, 'today' => $today)); ?></div><?php endforeach; ?></div>
<?php endif; ?>

<?php if (! empty($near_fest) || ! empty($near_spot)): ?>
  <h2>공연 전후로 들르기 좋은 곳</h2>
  <p><?= e($s['venue']) ?> 근처에서 <?= $near_fest ? '공연 기간에 열리는 축제 ' . count($near_fest) . '곳' : '' ?><?= $near_fest && $near_spot ? '과 ' : '' ?><?= $near_spot ? '걸어서 갈 만한 가볼 만한 곳 ' . count($near_spot) . '곳' : '' ?>을 모았어요.</p>
  <?php if ($near_fest): ?>
    <ul class="same-list"><?php foreach ($near_fest as $x): ?><li><a href="<?= site_url('travel/festival/' . $x['contentid']) ?>"><?= e($x['title']) ?></a> <span class="muted">· <?= e(place_period($x)) ?> · 공연장에서 약 <?= number_format($x['dist'], 1) ?>km</span></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if ($near_spot): ?>
    <div class="grid"><?php foreach ($near_spot as $x) $this->load->view('partials/place_card', array('p' => $x, 'kind' => 'place', 'today' => $today, 'regions' => $regions)); ?></div>
  <?php endif; ?>
<?php endif; ?>
<?php $this->load->view('partials/more_links', array('links' => $hub_links, 'heading' => '공연 더 둘러보기')); ?>

<?php $this->load->view('partials/coupang_box'); ?>

<p class="note">데이터 출처: 공연예술통합전산망(KOPIS, <a href="https://www.kopis.or.kr" target="_blank" rel="noopener">www.kopis.or.kr</a>) 오픈 API. 공연 일정·가격·출연진은 변경될 수 있으니 예매 전 예매처의 공식 안내를 확인하세요.</p>
