<?php
// 날씨 (축제·관광지 공용). $weather(Weather_kma::for_festival|for_place), $wx_now(current), $wx_air(air), $today, $wx_title(제목), $wx_scope(요약 문장 앞말)
$weather = isset($weather) ? $weather : NULL; $wx_now = isset($wx_now) ? $wx_now : NULL; $wx_air = isset($wx_air) ? $wx_air : NULL;
?>
<?php if (! empty($weather) || ! empty($wx_now) || ! empty($wx_air)):
  $dow = array('일', '월', '화', '수', '목', '금', '토');
  $md = function ($d) use ($dow) { $ts = gmmktime(0, 0, 0, (int) substr($d, 4, 2), (int) substr($d, 6, 2), (int) substr($d, 0, 4)); return (int) substr($d, 4, 2) . '/' . (int) substr($d, 6, 2) . '(' . $dow[(int) gmdate('w', $ts)] . ')'; };
  $ptyTxt = array(0 => '', 1 => '비', 2 => '비 또는 눈', 3 => '눈', 5 => '빗방울', 6 => '빗방울·눈날림', 7 => '눈날림');
  $todayW = (! empty($weather) && isset($weather['days'][$today])) ? $weather['days'][$today] : NULL;
  $gradeCls = array('좋음' => 'g1', '보통' => 'g2', '나쁨' => 'g3', '매우나쁨' => 'g4');
?>
  <h2><?= e(isset($wx_title) ? $wx_title : '날씨') ?></h2>

  <?php if (! empty($wx_now) || ! empty($wx_air)): ?>
  <div class="wx-now card">
    <?php if (! empty($wx_now)):
      // 하늘 상태는 실황에 없어서 오늘 단기예보의 가까운 시각 값을 씀
      $nowSky = '';
      if ($wx_now['pty'] > 0) $nowSky = isset($ptyTxt[$wx_now['pty']]) ? $ptyTxt[$wx_now['pty']] : '비';
      elseif ($todayW && ! empty($todayW['hours'])) { $hNow = (int) date('G'); $best = NULL; foreach ($todayW['hours'] as $hh) if ($best === NULL || abs($hh['h'] - $hNow) < abs($best['h'] - $hNow)) $best = $hh; $nowSky = $best ? $best['sky'] : ''; }
      $wc = Weather_kma::wind_chill($wx_now['t'], $wx_now['wsd']);
    ?>
      <div class="wx-now-main">
        <?php if ($nowSky !== ''): ?><?= Weather_kma::icon_svg($nowSky, 0, 56) ?><?php endif; ?>
        <span class="wx-now-t"><?= e(rtrim(rtrim(number_format($wx_now['t'], 1), '0'), '.')) ?>°</span>
        <span><b><?= e($nowSky !== '' ? $nowSky : '지금') ?></b><br><small class="muted"><?= e(isset($wx_near) ? $wx_near : '축제장 부근') ?> · <?= e($wx_now['time']) ?> 관측</small></span>
      </div>
      <ul class="wx-now-facts">
        <?php if ($wc !== NULL && $wc < (int) round($wx_now['t'])): ?><li>체감 <b><?= (int) $wc ?>°</b></li><?php endif; ?>
        <?php if ($wx_now['reh'] !== NULL): ?><li>습도 <b><?= (int) $wx_now['reh'] ?>%</b></li><?php endif; ?>
        <?php if ($wx_now['wsd'] !== NULL): ?><li>바람 <b><?= e($wx_now['wsd']) ?>m/s</b></li><?php endif; ?>
        <li>1시간 강수 <b><?= $wx_now['rn1'] > 0 ? e($wx_now['rn1']) . 'mm' : '없음' ?></b></li>
        <?php if ($todayW && ! empty($todayW['sun'])): ?><li>일몰 <b><?= e($todayW['sun']['set']) ?></b></li><?php endif; ?>
      </ul>
    <?php endif; ?>
    <?php if (! empty($wx_air)): ?>
      <div class="wx-air">
        <?php foreach (array(array('미세먼지', 'pm10', '㎍/㎥'), array('초미세먼지', 'pm25', '㎍/㎥'), array('통합대기', 'khai', '')) as $a): if ($wx_air[$a[1]] === NULL) continue; $g = Weather_kma::air_grade($a[1], $wx_air[$a[1]]); ?>
          <span class="air-chip <?= e($gradeCls[$g]) ?>"><?= e($a[0]) ?> <b><?= e($g) ?></b> <small><?= (int) $wx_air[$a[1]] ?><?= e($a[2]) ?></small></span>
        <?php endforeach; ?>
        <small class="muted wx-air-src"><?= e($wx_air['where']) ?><?= $wx_air['time'] !== '' ? ' · ' . e(substr($wx_air['time'], 11, 5)) . ' 기준' : '' ?></small>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (! empty($weather)): ?>
  <p><?= e(Weather_kma::summary($weather, isset($wx_scope) ? $wx_scope : '앞으로')) ?></p>
  <ul class="wx-tips"><?php foreach (Weather_kma::tips($weather, ! empty($wx_now) ? $wx_now : NULL) as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>

  <?php // 시간대별: 단기예보가 있는 축제 날짜 중 앞의 이틀
    $hdays = array(); foreach ($weather['days'] as $d => $w) if (! empty($w['hours']) && count($hdays) < 2) $hdays[$d] = $w; ?>
  <?php if ($hdays): ?>
  <h3 class="wx-h3">시간대별 예보</h3>
  <div class="wx-hours">
    <?php foreach ($hdays as $d => $w): ?>
      <div class="wx-hrow">
        <b class="wx-hday"><?= e($md($d)) ?></b>
        <?php foreach ($w['hours'] as $hh): ?>
          <div class="wx-hcell<?= $hh['pop'] >= 60 ? ' wet' : '' ?>"><small><?= (int) $hh['h'] ?>시</small><?= Weather_kma::icon_svg($hh['sky'], $hh['pop'], 30) ?><b><?= (int) $hh['t'] ?>°</b><span><?= e($hh['sky'] !== '' ? $hh['sky'] : '-') ?></span><small>☂ <?= (int) $hh['pop'] ?>%</small></div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <h3 class="wx-h3">날짜별 예보</h3>
  <div class="wx">
    <?php foreach ($weather['days'] as $d => $w): ?>
      <div class="wx-day<?= $w['pop'] >= 60 ? ' wet' : '' ?>">
        <b><?= e($md($d)) ?></b>
        <?= Weather_kma::icon_svg($w['sky'], $w['pop'], 40) ?>
        <span class="wx-sky"><?= e($w['sky'] !== '' ? $w['sky'] : '-') ?></span>
        <span class="wx-t"><?= (int) $w['tmin'] ?>° / <?= (int) $w['tmax'] ?>°</span>
        <span class="wx-pop">강수 <?= (int) $w['pop'] ?>%</span>
        <?php if (! empty($w['reh']) || ! empty($w['wsd'])): ?><span class="wx-pop"><?= ! empty($w['reh']) ? '습도 ' . (int) $w['reh'] . '%' : '' ?><?= ! empty($w['wsd']) ? ' · 바람 ' . e($w['wsd']) . 'm/s' : '' ?></span><?php endif; ?>
        <?php if (! empty($w['sun'])): ?><span class="wx-pop">일출 <?= e($w['sun']['rise']) ?> · 일몰 <?= e($w['sun']['set']) ?></span><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="note">날씨: 기상청 초단기실황·단기예보(3일 이내)·중기예보(4~10일)<?= ! empty($weather) ? ', 예보는 ' . e((int) substr($weather['fetched_at'], 5, 2) . '월 ' . (int) substr($weather['fetched_at'], 8, 2) . '일 ' . substr($weather['fetched_at'], 11, 5)) . '에 받은 값' : '' ?>.<?= ! empty($weather['mid_city']) ? ' 중기예보 기온은 ' . e($weather['mid_city']) . ' 기준입니다.' : '' ?><?= ! empty($wx_air) ? ' 대기질: 한국환경공단 에어코리아(실시간 측정값, 확정 전 자료).' : '' ?> 일출·일몰은 <?= e(isset($wx_near) ? $wx_near : '축제장') ?> 좌표로 계산한 값이에요. 옷차림은 기온별 일반 기준이니 참고만 하세요.</p>
<?php endif; ?>
