<?php $dow = array('일', '월', '화', '수', '목', '금', '토'); ?>
<h1><?= e(substr($ym, 0, 4)) ?>년 <?= (int) $month ?>월 축제 캘린더</h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'calendar')); ?>
<p class="datelabel">기준일 <?= e(date('Y-m-d')) ?> · 행사 <?= count($fs) ?>개</p>
<p><?= e($story) ?></p>

<nav class="mnav">
  <?php if ($prev): ?><a href="<?= site_url('travel/month/' . $prev) ?>">← <?= (int) substr($prev, 5) ?>월</a><?php else: ?><span></span><?php endif; ?>
  <span class="mcur"><?= e(substr($ym, 0, 4)) ?>.<?= e(substr($ym, 5)) ?></span>
  <?php if ($next): ?><a href="<?= site_url('travel/month/' . $next) ?>"><?= (int) substr($next, 5) ?>월 →</a><?php else: ?><span></span><?php endif; ?>
</nav>

<h2><?= (int) $month ?>월 캘린더</h2>
<div class="cal" role="table" aria-label="<?= (int) $month ?>월 축제 캘린더">
  <?php foreach ($dow as $k => $w): ?><div class="ch <?= $k === 0 ? 'sun' : ($k === 6 ? 'sat' : '') ?>"><?= $w ?></div><?php endforeach; ?>
  <?php foreach ($weeks as $week): foreach ($week as $c): ?>
    <?php if ($c['date']): ?>
      <div class="cd <?= $c['weekday'] === 0 ? 'sun' : ($c['weekday'] === 6 ? 'sat' : '') ?> <?= $c['date'] === $today ? 'today' : '' ?>" data-date="<?= e($c['date']) ?>">
        <div class="dn"><?= (int) $c['day'] ?></div>
        <?php if ($c['events']): ?><div class="cnt"><?= count($c['events']) ?>개</div><?php endif; ?>
        <ul>
          <?php foreach (array_slice($c['events'], 0, 2) as $ev): ?><li><a href="<?= site_url('travel/festival/' . $ev['contentid']) ?>" title="<?= e($ev['title']) ?>"><?= e($ev['title']) ?></a></li><?php endforeach; ?>
          <?php if (count($c['events']) > 2): ?><li class="more">+<?= count($c['events']) - 2 ?></li><?php endif; ?>
        </ul>
      </div>
    <?php else: ?><div class="cd empty"></div><?php endif; ?>
  <?php endforeach; endforeach; ?>
</div>
<?php if (! empty($hub_regions)): ?>
<h2><?= (int) $month ?>월 지역별 축제</h2>
<nav class="mnav hubnav" aria-label="<?= (int) $month ?>월 지역별 축제"><?php foreach ($hub_regions as $c => $n): ?><a href="<?= site_url('travel/region/' . $c . '/' . $ym) ?>"><?= e($regions[$c]) ?> (<?= (int) $n ?>)</a><?php endforeach; ?></nav>
<?php endif; ?>
<p class="note">칸 안의 숫자는 그날 열리는 행사 수입니다. 전체 행사는 <a href="<?= site_url('travel/list') ?>">행사 목록</a>에서 지역별로 골라 볼 수 있어요.</p>
<p class="note">데이터 출처: 한국관광공사 국문 관광정보 서비스(TourAPI). 행사 일정은 변경될 수 있으니 방문 전 공식 안내를 확인하세요.</p>
