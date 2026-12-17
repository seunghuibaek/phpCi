<h1>여행 정보</h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'guide')); ?>
<p class="datelabel">기준일 <?= e(date('Y-m-d')) ?></p>
<p class="lead-p"><?= e($month_line) ?> 한국관광공사 관광 정보를 바탕으로 계절에 맞는 자연 명소와 지역 먹거리 골목을 테마별로 모았어요.</p>
<?php if (! $ready): ?><p class="note">여행 정보 데이터를 준비하는 중이에요. (관리자: sql/migrate_travel_guide.sql 적용 후 API 갱신에서 여행 정보를 수집하세요)</p><?php endif; ?>
<?php
$groups = array('now' => array('🍂 지금 가기 좋아요', array()), 'all' => array('🍢 사철 즐기는 먹거리 여행', array()), 'other' => array('🗓️ 다른 계절 테마', array()));
foreach ($ranked as $k => $t) {
    if (count($t['months']) === 12) $groups['all'][1][$k] = $t;
    elseif ($t['in_season']) $groups['now'][1][$k] = $t;
    else $groups['other'][1][$k] = $t;
}
?>
<?php foreach ($groups as $g): if (! $g[1]) continue; ?>
<section>
  <h2><?= e($g[0]) ?></h2>
  <div class="grid three">
    <?php foreach ($g[1] as $k => $t): $st = isset($stats[$k]) ? $stats[$k] : NULL; ?>
    <a class="card play-card <?= e($t['tone']) ?> themecard" href="<?= e(site_url('travel/guide/' . $k)) ?>">
      <span class="si"><?= $t['icon'] ?></span>
      <b><?= e($t['name']) ?><?= ($t['in_season'] && count($t['months']) < 12) ? ' <span class="tbadge">지금 제철</span>' : '' ?></b>
      <p><?= e($t['tagline']) ?></p>
      <span class="go"><?= $st ? (int) $st['n'] . '곳 보기 →' : '둘러보기 →' ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php $this->load->view('partials/blog_widget'); ?>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI). 이미지는 한국관광공사 제공(공공누리 1·3유형)이며 변경 없이 표시합니다. 개화·단풍 시기와 운영 정보는 해마다 달라지니 방문 전 공식 안내를 확인하세요.</p>
