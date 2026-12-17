<?php
$r['addr'] = exhibit_clean_addr($r['addr']);   // 제공처 주소가 두 번 반복돼 오는 경우 정리
$st = place_status($r, $today);
$paras = array_filter(array_map('trim', preg_split('/\n{2,}|\n/', $r['overview'])));
$map = ($r['gps_x'] !== NULL && $r['gps_y'] !== NULL) ? 'https://map.kakao.com/link/map/' . rawurlencode($r['place']) . ',' . $r['gps_y'] . ',' . $r['gps_x'] : '';
$ld = array('@context' => 'https://schema.org', '@type' => 'ExhibitionEvent', 'name' => $r['title'], 'startDate' => substr($r['start_dt'], 0, 4) . '-' . substr($r['start_dt'], 4, 2) . '-' . substr($r['start_dt'], 6, 2),
    'endDate' => substr($r['end_dt'], 0, 4) . '-' . substr($r['end_dt'], 4, 2) . '-' . substr($r['end_dt'], 6, 2), 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'location' => array('@type' => 'Place', 'name' => $r['place'], 'address' => $r['addr'] !== '' ? $r['addr'] : $r['area'] . ' ' . $r['sigungu']), 'description' => mb_substr(preg_replace('/\s+/u', ' ', $r['overview']), 0, 300));
if ($img !== '') $ld['image'] = array($img);
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php $this->load->view('partials/show_tabs', array('active' => 'exhibit')); ?>
<?php $this->load->view('partials/back_btn', array('back_href' => site_url('exhibit'))); ?>
<article class="exd dcard">
  <h1><?= e($r['title']) ?></h1>
  <?php if ($img !== ''): ?><p class="exd-img"><img src="<?= e($img) ?>" alt="<?= e($r['title']) ?>" referrerpolicy="no-referrer"></p><?php endif; ?>
<?php if ($img !== ''): ?><script src="<?= asset('assets/js/img-zoom.js') ?>" defer></script><?php endif; ?>
  <dl class="exd-info card">
    <div><dt>기간</dt><dd><?= e(show_period($r)) ?><?= $st === 'ongoing' && days_between($today, $r['end_dt']) <= 7 ? ' <span class="pill">' . (days_between($today, $r['end_dt']) === 0 ? '오늘 마지막' : days_between($today, $r['end_dt']) . '일 남음') . '</span>' : '' ?></dd></div>
    <div><dt>장소</dt><dd><?= e($r['place']) ?><?= $r['addr'] !== '' ? '<br><small class="muted">' . e($r['addr']) . '</small>' : '' ?><?= $map !== '' ? ' <a href="' . e($map) . '" target="_blank" rel="noopener nofollow">지도 ↗</a>' : '' ?></dd></div>
    <div><dt>관람료</dt><dd><?= $r['price'] !== '' ? e($r['price']) : '정보 없음' ?></dd></div>
    <?php if ($r['phone'] !== ''): ?><div><dt>문의</dt><dd><?= e($r['phone']) ?></dd></div><?php endif; ?>
  </dl>
  <?php if ($r['url'] !== ''): ?><p><a class="btn" href="<?= e($r['url']) ?>" target="_blank" rel="noopener nofollow">공식 안내 보러 가기 ↗</a></p><?php endif; ?>
  <section>
    <h2>전시 소개</h2>
    <?php foreach ($paras as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
    <p class="muted">전시 소개는 전시를 연 기관이 문화포털에 등록한 글이에요.</p>
  </section>
</article>
<?php if ($near): ?>
<section>
  <h2><?= e(show_area_short($r['area'])) ?>의 다른 전시</h2>
  <div class="grid"><?php foreach ($near as $x): ?><div><?php $this->load->view('partials/exhibit_card', array('r' => $x, 'today' => $today)); ?></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php $this->load->view('partials/share_bar', array('share_title' => $r['title'] . ' (' . $r['place'] . ')', 'share_label' => '이 전시 공유하기')); ?>
<?php $this->load->view('partials/coupang_box'); ?>
<p class="note">데이터 출처: 한국문화정보원 문화포털. 전시 기간·관람료·휴관일은 바뀔 수 있으니 방문 전 공식 안내를 확인하세요. <a href="<?= site_url('exhibit') ?>">무료 전시 더 보기</a></p>
