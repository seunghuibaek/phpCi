<?php $img = place_image($p); $map = place_map_link($p); echo ld_place($p, $region, $img); ?>
<?php $this->load->view('partials/back_btn', array('back_href' => site_url('travel/region/' . $p['region']))); ?>
<p class="datelabel"><a href="<?= site_url('travel') ?>">여행</a> › <a href="<?= site_url('travel/region/' . $p['region']) ?>"><?= e($region) ?></a></p>
<article class="dcard pl">
<?php
// 위쪽 배지: 여행 테마 + 한국관광공사 분류 (최대 4개)
$badges = array();
foreach ((array) (isset($themes) ? $themes : array()) as $tk) { $tt = $tg->theme($tk); if ($tt) $badges[] = $tt['icon'] . ' ' . $tt['name']; }
foreach ((array) (isset($lcls) ? $lcls : array()) as $ln) { if (count($badges) < 4) $badges[] = $ln; }
// 요약 스트립: 소개글 속 수치(해발·지름·면적)를 뽑아 보여 줌. 없으면 위치·문의로 채움
$ov = (string) $p['overview']; $cells = array();
if (preg_match('/해발\s*([\d,\.]+)\s*(m|미터|km)/u', $ov, $m)) $cells[] = array('높이', '해발 ' . $m[1] . ($m[2] === '미터' ? 'm' : $m[2]));
$sz = array();
if (preg_match('/지름(?:은|이)?\s*([\d,\.]+)\s*(m|미터|km)/u', $ov, $m)) $sz[] = '지름 ' . $m[1] . ($m[2] === '미터' ? 'm' : $m[2]);
if (preg_match('/면적(?:은|이)?\s*([\d,\.]+)\s*(㎡|m²|제곱미터)/u', $ov, $m)) $sz[] = '면적 ' . $m[1] . ($m[2] === '제곱미터' ? '㎡' : $m[2]);
if ($sz) $cells[] = array('규모', implode(' · ', $sz));
$at = preg_split('/\s+/u', trim((string) $p['addr']));
$cells[] = array('위치', count($at) >= 3 ? $region . ' ' . $at[1] . ' ' . $at[2] : ($p['addr'] !== '' ? $p['addr'] : $region));
if (count($cells) < 3 && $p['tel']) $cells[] = array('문의', $p['tel']);
$cells = array_slice($cells, 0, 3);
$t0 = ! empty($themes) ? $tg->theme($themes[0]) : NULL;
?>
<header class="pl-hero<?= $img === '' ? ' noimg' : '' ?>">
<?php if ($img !== ''): ?><img class="hero" src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" referrerpolicy="no-referrer"><?php endif; ?>
  <div class="pl-hero-in">
    <?php if ($badges): ?><div class="pl-badges"><?php foreach ($badges as $bd): ?><span><?= e($bd) ?></span><?php endforeach; ?></div><?php endif; ?>
    <h1><?= e($p['title']) ?></h1>
  </div>
</header>
<?php if ($img !== ''): ?><script src="<?= asset('assets/js/img-zoom.js') ?>" defer></script><?php endif; ?>
<div class="pl-strip c<?= count($cells) ?>"><?php foreach ($cells as $c): ?><div><span><?= e($c[0]) ?></span><b><?= e($c[1]) ?></b></div><?php endforeach; ?></div>

<div class="pl-grid">
  <div class="pl-main">
    <h2>여행지 이야기</h2>
    <?php if ($p['overview']): ?><p class="ov"><?= e($p['overview']) ?></p><?php else: ?><p><?= e($region) ?>에 있는 관광지입니다. <?= e($p['addr']) ?></p><?php endif; ?>
    <?php if ($t0): ?>
    <section class="pl-tips">
      <h2><?= $t0['icon'] ?> <?= e($t0['name']) ?> 여행 팁</h2>
      <ul class="tips"><?php foreach ($t0['tips'] as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
  </div>

  <aside class="pl-side">
    <?php $this->load->view('partials/place_meetup', array('meetup_on' => ! empty($meetup_on), 'meetups' => isset($meetups) ? $meetups : array(), 'p' => $p, 'what' => '이곳')); ?>
    <section class="pl-box">
      <h2>기본 정보</h2>
      <dl class="facts">
        <dt>주소</dt><dd><?= e($p['addr']) ?></dd>
        <?php if ($p['tel']): ?><dt>문의</dt><dd><?= e($p['tel']) ?></dd><?php endif; ?>
        <?php if ($p['homepage']): ?><dt>홈페이지</dt><dd class="hp"><?= place_homepage_html($p['homepage']) ?></dd><?php endif; ?>
        <?php if ($map): ?><dt>지도</dt><dd class="maplinks"><?= map_links_html($map) ?></dd><?php endif; ?>
      </dl>
    </section>
    <?php if (! empty($themes)): ?>
    <section class="pl-box">
      <h2><?= Travel_guide::is_wellness($themes[0]) ? '이런 웰니스 여행이에요' : '이런 여행 테마예요' ?></h2>
      <p class="chips"><?php foreach ($themes as $tk): $tt = $tg->theme($tk); if (! $tt) continue; ?><a href="<?= e($tg->url($tk)) ?>"><?= $tt['icon'] ?> <?= e($tt['name']) ?></a><?php endforeach; ?><?php foreach ($lcls as $ln): ?><span class="chip-static"><?= e($ln) ?></span><?php endforeach; ?></p>
    </section>
    <?php endif; ?>
  </aside>
</div>

<?php $this->load->view('partials/share_bar', array('share_title' => $p['title'], 'share_label' => '같이 갈 친구에게 공유하기')); ?>
<?php $this->load->view('partials/stay_box', array('region' => $region, 'addr' => $p['addr'])); ?>
<?php $this->load->view('partials/kakao_map', array('lat' => $p['mapy'], 'lng' => $p['mapx'], 'name' => $p['title'])); ?>
</article>
<?php $this->load->view('travel/_weather', array('wx_title' => $p['title'] . ' 날씨', 'wx_scope' => '앞으로', 'wx_near' => '이 주변')); ?>
<?php $this->load->view('community/_reviews', array('board' => 'travel', 'ref_type' => 'place', 'ref_id' => $p['contentid'], 'ref_title' => $p['title'])); ?>

<?php if ($fests): ?>
  <h2>함께 가면 좋은 행사</h2>
  <div class="grid"><?php foreach ($fests as $f) $this->load->view('partials/place_card', array('p' => $f, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?></div>
<?php endif; ?>
<?php $this->load->view('partials/course_builder', array('course' => isset($course) ? $course : NULL)); ?>
<?php if ($near): ?>
  <h2>근처 가볼 만한 곳</h2>
  <div class="grid"><?php foreach ($near as $s) $this->load->view('partials/place_card', array('p' => $s, 'kind' => 'place', 'today' => $today, 'regions' => $regions)); ?></div>
<?php endif; ?>
<?php $this->load->view('partials/more_links', array('links' => $hub_links, 'heading' => $region . ' 더 둘러보기')); ?>
<?php $this->load->view('partials/coupang_box'); ?>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI).</p>
