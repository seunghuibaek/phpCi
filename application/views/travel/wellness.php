<?php
// 웰니스 여행: $key ''(허브) | 'w-…'(분야 하나), $all(분야 정의), $community(board, posts, meetup, meetups, meetup_tag), $tg(Travel_guide)
// 허브: $stats(theme_stats), 분야: $t, $rows, $regions, $by_region, $code
$ctype_names = array('12' => '관광지', '39' => '음식점', '38' => '쇼핑', '14' => '문화시설', '28' => '레포츠', '32' => '숙박');
$cm = $community;
$meet_list = $cm['meetup'] ? site_url('community/meetup') . ($cm['meetup_tag'] !== '' ? '?tag=' . rawurlencode($cm['meetup_tag']) : '') : '';
$meet_write = $cm['meetup'] ? site_url('community/meetup/write') . ($cm['meetup_tag'] !== '' ? '?tag=' . rawurlencode($cm['meetup_tag']) : '') : '';
?>
<?php if ($key === ''): ?>
<h1>🧘 웰니스 여행</h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'wellness')); ?>
<p class="lead-p">몸과 마음을 쉬게 하는 여행지를 분야별로 모았어요. 온천과 찜질방부터 한방 체험, 명상, 숲 치유까지 골라 보고, 함께 갈 사람도 찾아보세요.</p>
<?php if (! $ready): ?><p class="note">웰니스 여행 데이터를 준비하는 중이에요.</p><?php endif; ?>
<section>
  <h2>분야별로 둘러보기</h2>
  <div class="wgrid">
    <?php foreach ($all as $k => $w): $st = isset($stats[$k]) ? $stats[$k] : NULL; $wimg = wellness_img($k); ?>
    <a class="wcard" href="<?= e(site_url('travel/wellness/' . $k)) ?>">
      <span class="w-art"><?php if ($wimg !== ''): ?><img src="<?= e($wimg) ?>" alt="" loading="lazy"><?php else: ?><span class="w-emo" aria-hidden="true"><?= $w['icon'] ?></span><?php endif; ?></span>
      <b class="w-name"><?= e($w['name']) ?></b>
      <span class="w-line"><?= e($w['tagline']) ?></span>
      <span class="w-go"><?= $st ? (int) $st['n'] . '곳 보기 →' : '둘러보기 →' ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php else: ?>
<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a> › <a href="<?= site_url('travel/wellness') ?>">웰니스 여행</a></p>
<?php $wimg = wellness_img($key); ?>
<h1 class="w-h1"><?php if ($wimg !== ''): ?><img src="<?= e($wimg) ?>" alt="" width="96" height="64"><?php else: ?><?= $t['icon'] ?> <?php endif; ?><?= e($t['name']) ?></h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'wellness')); ?>
<p class="lead-p"><?= e($t['tagline']) ?></p>
<?php foreach ($t['intro'] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>

<?php if ($by_region): ?>
<div class="rwrap"><div class="fbar" role="group" aria-label="지역 선택">
  <a class="fchip all <?= $code === '' ? 'on' : '' ?>" href="<?= e(site_url('travel/wellness/' . $key)) ?>">전체 <span class="n"><?= (int) array_sum($by_region) ?></span></a>
  <?php foreach ($by_region as $rc => $n): ?>
    <a class="fchip <?= $code === (string) $rc ? 'on' : '' ?>" href="<?= e(site_url('travel/wellness/' . $key) . '?region=' . urlencode($rc)) ?>"><?= e(region_label($rc, $regions)) ?> <span class="n"><?= (int) $n ?></span></a>
  <?php endforeach; ?>
</div></div>
<?php endif; ?>

<?php if ($rows): ?>
<section>
  <h2><?= e($t['name']) ?> <?= $code !== '' ? e(region_label($code, $regions)) . ' ' : '' ?>추천 <small><?= count($rows) ?>곳</small></h2>
  <div class="grid"><?php foreach ($rows as $p) $this->load->view('partials/trip_card', array('p' => $p, 'theme_key' => $key, 'regions' => $regions, 'tg' => $tg, 'ctype_names' => $ctype_names)); ?></div>
</section>
<?php else: ?>
<p class="empty"><?= $ready ? '아직 수집된 장소가 없어요. 데이터가 모이면 이곳에 나타나요.' : '웰니스 여행 데이터를 준비하는 중이에요.' ?></p>
<?php endif; ?>

<section>
  <h2>이렇게 즐겨 보세요</h2>
  <ul class="tips"><?php foreach ($t['tips'] as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
</section>

<section>
  <h2>다른 웰니스 분야</h2>
  <p class="chips"><?php foreach ($all as $k => $o): if ($k === $key) continue; ?><a href="<?= e(site_url('travel/wellness/' . $k)) ?>"><?= $o['icon'] ?> <?= e($o['name']) ?></a><?php endforeach; ?></p>
</section>
<?php endif; ?>

<?php if ($cm['meetup'] || $cm['board']): ?>
<section>
  <h2>🤝 함께하는 웰니스</h2>
  <?php if ($cm['meetup']): ?>
  <div class="card placemeet">
    <div>
      <b>같이 쉬러 갈 사람 찾기</b>
      <p>온천·숲길·명상 모임을 열거나 참여해 보세요. 장소 페이지에서 모임을 만들면 제목·지역·장소를 미리 채워 드려요.</p>
    </div>
    <a class="btn" href="<?= e($meet_write) ?>">모임 만들기</a>
  </div>
  <?php if ($cm['meetups']): ?>
    <h3>모집 중인 웰니스 모임</h3>
    <ul class="mlist"><?php foreach ($cm['meetups'] as $r) $this->load->view('meetup/_row', array('r' => $r)); ?></ul>
  <?php endif; ?>
  <p><a href="<?= e($meet_list) ?>">웰니스 모임 모두 보기 →</a></p>
  <?php endif; ?>
  <?php if ($cm['board']): $b = $cm['board']; ?>
    <h3><?= e($b['icon']) ?> <?= e($b['name']) ?> <small><a href="<?= e(site_url('community/wellness')) ?>">더 보기 →</a></small></h3>
    <?php if ($cm['posts']): ?>
    <ul class="toplist">
      <?php foreach ($cm['posts'] as $bp): ?><li><a href="<?= e(site_url('community/wellness/' . (int) $bp['id'])) ?>"><?= $bp['tag'] !== '' && $bp['tag'] !== NULL ? '[' . e($bp['tag']) . '] ' : '' ?><?= e($bp['title']) ?></a><span><?= e($bp['nickname']) ?><?= (int) $bp['comment_count'] ? ' · 💬' . (int) $bp['comment_count'] : '' ?></span></li><?php endforeach; ?>
    </ul>
    <?php else: ?><p class="muted">아직 글이 없어요. 다녀온 웰니스 여행이나 요즘 하는 명상·운동 이야기를 처음으로 남겨 보세요.</p><?php endif; ?>
    <p><a class="btn ghost sm" href="<?= e(site_url('community/wellness/write')) ?>">✏️ 글쓰기</a></p>
  <?php endif; ?>
</section>
<?php endif; ?>

<p class="note">데이터 출처: 한국관광공사 웰니스관광정보(공공데이터포털). 이미지는 한국관광공사 제공(공공누리 1·3유형)이며 변경 없이 표시합니다. 운영 시간·요금·예약 방법은 바뀔 수 있으니 방문 전 공식 안내를 확인하세요. 건강 상태에 따라 온천·고온 시설 이용이 맞지 않을 수 있어요.</p>
