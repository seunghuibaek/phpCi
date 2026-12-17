<?php
/**
 * 막대 차트(SVG). 단일 계열이라 색은 하나만 쓰고, 값은 마우스를 올리면 툴팁으로 보여 줍니다.
 * 행에 'tip'(툴팁 앞 글자)·'tick'(아래 눈금 글자)이 있으면 그것을, 없으면 'date' 로 일별 표시를 만듭니다.
 */
function bar_chart($series, $key, $label, $cls, $unit = '일별')
{
    $n = count($series);
    $max = 1; foreach ($series as $r) $max = max($max, $r[$key]);
    $W = 760; $H = 160; $padL = 36; $padB = 22; $padT = 8;
    $plotW = $W - $padL - 6; $plotH = $H - $padB - $padT;
    $slot = $plotW / $n; $bw = max(2, min(22, $slot * 0.62));
    $nice = max(1, (int) ceil($max / 4) * 4);
    $o = '<svg class="chart ' . $cls . '" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . e($label) . ' ' . e($unit) . ' 추이">';
    for ($g = 0; $g <= 4; $g++) {
        $y = $padT + $plotH - $plotH * $g / 4;
        $o .= '<line class="grid" x1="' . $padL . '" x2="' . ($W - 6) . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/>';
        $o .= '<text class="ytick" x="' . ($padL - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end">' . number_format($nice * $g / 4) . '</text>';
    }
    foreach ($series as $i => $r) {
        $h = $plotH * $r[$key] / $nice;
        $x = $padL + $slot * $i + ($slot - $bw) / 2;
        $y = $padT + $plotH - $h;
        $o .= '<g class="bar"><rect class="hit" x="' . round($padL + $slot * $i, 1) . '" y="' . $padT . '" width="' . round($slot, 1) . '" height="' . $plotH . '"/>';
        if ($r[$key] > 0) $o .= '<rect class="b" x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($bw, 1) . '" height="' . round($h, 1) . '" rx="3"/>';
        $tip = isset($r['tip']) ? $r['tip'] : date('n월 j일', strtotime($r['date']));
        $o .= '<title>' . e($tip . ' · ' . $label . ' ' . number_format($r[$key])) . '</title></g>';
        if ($n <= 14 || $i % ceil($n / 10) === 0 || $i === $n - 1) {
            $o .= '<text class="xtick" x="' . round($x + $bw / 2, 1) . '" y="' . ($H - 6) . '" text-anchor="middle">' . e(isset($r['tick']) ? $r['tick'] : date('n/j', strtotime($r['date']))) . '</text>';
        }
    }
    return $o . '</svg>';
}
function share_bars($rows, $labelKey, $valKey, $labelMap = array())
{
    $total = 0; foreach ($rows as $r) $total += $r[$valKey];
    if (! $total) return '<p class="muted">데이터가 아직 없습니다.</p>';
    $o = '<ul class="share">';
    foreach ($rows as $r) {
        $p = round($r[$valKey] / $total * 100);
        $name = isset($labelMap[$r[$labelKey]]) ? $labelMap[$r[$labelKey]] : $r[$labelKey];
        $o .= '<li><span class="nm">' . e($name) . '</span><span class="tr"><i style="width:' . $p . '%"></i></span><span class="vl">' . number_format($r[$valKey]) . ' <small>' . $p . '%</small></span></li>';
    }
    return $o . '</ul>';
}
$secMap = array('home' => '홈', 'today' => '오늘의 운세', 'week' => '이번 주 운세', 'saju' => '사주', 'tarot' => '타로', 'movies' => '영화', 'travel' => '여행·축제', 'show' => '공연', 'community' => '커뮤니티', 'diary' => '오늘이야기', 'blog' => '블로그(예전 주소)', 'stories' => '매거진', 'about' => '소개', 'privacy' => '개인정보', 'etc' => '기타');
$devMap = array('mobile' => '모바일', 'desktop' => '데스크톱', 'tablet' => '태블릿');
$hMax = max(1, max($data_hourly = $hourly));
?>
<?php if ($missing_keys): ?>
<div class="alert warn">API 키가 비어 있습니다: <b><?= e(implode(', ', $missing_keys)) ?></b> — <a href="<?= mgr_url('site_settings') ?>">설정</a>에서 입력해야 영화·축제 갱신이 동작합니다.</div>
<?php endif; ?>

<section class="kpis">
  <div class="kpi"><span class="lb">오늘 방문자</span><b><?= number_format($today['uv']) ?></b><small class="<?= delta_class($today['uv'], $yest['uv']) ?>">어제 <?= number_format($yest['uv']) ?> · <?= e(delta_label($today['uv'], $yest['uv'])) ?></small></div>
  <div class="kpi"><span class="lb">오늘 페이지뷰</span><b><?= number_format($today['pv']) ?></b><small class="<?= delta_class($today['pv'], $yest['pv']) ?>">어제 <?= number_format($yest['pv']) ?> · <?= e(delta_label($today['pv'], $yest['pv'])) ?></small></div>
  <div class="kpi"><span class="lb">최근 7일 페이지뷰</span><b><?= number_format($week['pv']) ?></b><small class="<?= delta_class($week['pv'], $week_prev['pv']) ?>">직전 7일 대비 <?= e(delta_label($week['pv'], $week_prev['pv'])) ?></small></div>
  <div class="kpi"><span class="lb">최근 30일 방문자</span><b><?= number_format($month['uv']) ?></b><small>페이지뷰 <?= number_format($month['pv']) ?> · 누적 <?= number_format($all['pv']) ?></small></div>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>방문 추이</h2>
    <div class="seg"><?php foreach (array('day' => '일별', 'month' => '월별', 'year' => '연별') as $vk => $vl): ?><a href="?view=<?= $vk ?>" class="<?= $view === $vk ? 'on' : '' ?>"><?= $vl ?></a><?php endforeach; ?></div>
  </div>
  <?php if ($view === 'day'): ?>
  <div class="seg sub-seg"><?php foreach (array(7, 14, 30, 90) as $d): ?><a href="?days=<?= $d ?>" class="<?= $range === $d ? 'on' : '' ?>"><?= $d ?>일</a><?php endforeach; ?></div>
  <h3 class="ch-title">일별 방문자 <small>(하루 동안 같은 사람은 1명으로 계산)</small></h3>
  <?= bar_chart($series, 'uv', '방문자', 'c-uv') ?>
  <h3 class="ch-title">일별 페이지뷰</h3>
  <?= bar_chart($series, 'pv', '페이지뷰', 'c-pv') ?>
  <details class="tbl-view"><summary>표로 보기</summary>
    <table class="tbl"><thead><tr><th>날짜</th><th class="num">방문자</th><th class="num">페이지뷰</th></tr></thead><tbody>
    <?php foreach (array_reverse($series) as $r): ?><tr><td><?= e($r['date']) ?></td><td class="num"><?= number_format($r['uv']) ?></td><td class="num"><?= number_format($r['pv']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </details>
  <?php else:
    $isY = $view === 'year';
    $nm = function ($k) use ($isY) { return $isY ? $k . '년' : (int) substr($k, 0, 4) . '년 ' . (int) substr($k, 5, 2) . '월'; };
    $chart = array();
    foreach ($periods as $r) $chart[] = $r + array('tip' => $nm($r['key']) . ($r['current'] ? '(진행 중)' : ''), 'tick' => $isY ? $r['key'] : ((int) substr($r['key'], 5, 2) === 1 || count($chart) === 0 ? substr($r['key'], 2, 2) . '.' . (int) substr($r['key'], 5, 2) : (int) substr($r['key'], 5, 2) . '월'));
    $cur = end($periods); $prev = count($periods) > 1 ? $periods[count($periods) - 2] : NULL;
  ?>
  <?php if (! $isY): ?><div class="seg sub-seg"><?php foreach (array(12, 24, 36) as $mm): ?><a href="?view=month&amp;months=<?= $mm ?>" class="<?= $months === $mm ? 'on' : '' ?>"><?= $mm ?>개월</a><?php endforeach; ?></div><?php endif; ?>
  <?php if ($cur && $prev): ?>
  <p class="muted"><?= $isY ? '올해' : '이번 달' ?> 하루 평균 페이지뷰 <b><?= number_format($cur['avg_pv']) ?></b> · 방문자 <b><?= number_format($cur['avg_uv']) ?></b>
    <span class="<?= delta_class($cur['avg_pv'], $prev['avg_pv']) ?>">(<?= $isY ? '작년' : '지난달' ?> 하루 평균 <?= number_format($prev['avg_pv']) ?> 대비 <?= e(delta_label($cur['avg_pv'], $prev['avg_pv'])) ?>)</span></p>
  <?php endif; ?>
  <h3 class="ch-title"><?= $isY ? '연별' : '월별' ?> 방문자 <small>(날짜별 순 방문자의 합)</small></h3>
  <?= bar_chart($chart, 'uv', '방문자', 'c-uv', $isY ? '연별' : '월별') ?>
  <h3 class="ch-title"><?= $isY ? '연별' : '월별' ?> 페이지뷰</h3>
  <?= bar_chart($chart, 'pv', '페이지뷰', 'c-pv', $isY ? '연별' : '월별') ?>
  <table class="tbl"><thead><tr><th><?= $isY ? '연도' : '월' ?></th><th class="num">방문자</th><th class="num">페이지뷰</th><th class="num">하루 평균 PV</th><th class="num">이전 대비</th></tr></thead><tbody>
  <?php $rows = array_reverse($periods); foreach ($rows as $i => $r): $p = isset($rows[$i + 1]) ? $rows[$i + 1] : NULL; ?>
    <tr><td><?= e($nm($r['key'])) ?><?= $r['current'] ? ' <small class="muted">진행 중</small>' : '' ?></td>
      <td class="num"><?= number_format($r['uv']) ?></td><td class="num"><?= number_format($r['pv']) ?></td><td class="num"><?= number_format($r['avg_pv']) ?></td>
      <td class="num"><?php if ($p && $p['avg_pv'] > 0): ?><span class="<?= delta_class($r['avg_pv'], $p['avg_pv']) ?>"><?= e(delta_label($r['avg_pv'], $p['avg_pv'])) ?></span><?php else: ?>-<?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="muted">이전 대비는 하루 평균 페이지뷰로 비교해요(진행 중인 기간도 공정하게). 통계는 <?= e($first_date) ?>부터 있어요.
    <?php if (! $has_daily): ?><br><b>⚠ <code>sql/migrate_visit_daily.sql</code> 을 실행해야 <?= $retention ?>일보다 오래된 통계가 남아요.</b> 지금은 방문 원본(보관 <?= $retention ?>일) 안에서만 계산해요.<?php endif; ?></p>
  <?php endif; ?>
  <p class="muted">검색봇·크롤러는 제외한 수치입니다(최근 7일 봇 요청 <?= number_format($bots) ?>건). IP 원문은 저장하지 않고 하루 단위 해시로만 구분합니다. 관리자로 로그인한 브라우저의 방문은 세지 않아요.
    <?php if ($confirm_since !== ''): ?><br><?= e($confirm_since) ?>부터는 브라우저에서 화면이 실제로 열린 방문만 셉니다. 그 전 기록은 예전 방식 그대로예요.<?php else: ?><br><b>⚠ <code>sql/migrate_visit_confirm.sql</code> 을 실행하면 화면이 실제로 열린 방문만 세어 더 정확해져요.</b><?php endif; ?></p>
</section>

<?php if ($compare): ?>
<section class="panel">
  <h2>확인된 방문 · 전체 요청 비교 <small><?= e($confirm_since) ?>부터</small></h2>
  <table class="tbl"><thead><tr><th>기간</th><th class="num">확인된 방문자</th><th class="num">확인된 PV</th><th class="num">전체 방문자</th><th class="num">전체 PV</th></tr></thead><tbody>
  <?php foreach ($compare as $label => $r): ?><tr><td><?= e($label) ?></td><td class="num"><b><?= number_format($r['uv']) ?></b></td><td class="num"><b><?= number_format($r['pv']) ?></b></td><td class="num"><?= number_format($r['all_uv']) ?></td><td class="num"><?= number_format($r['all_pv']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <p class="muted">'전체'는 이름으로 봇만 거른 예전 방식의 값이에요. 차이는 대부분 사람인 척하는 수집기입니다. 적용 첫날은 적용 전 기록이 섞여 있어요.</p>
</section>
<?php endif; ?>

<div class="cols">
  <section class="panel">
    <h2>메뉴별 페이지뷰 <small>최근 <?= $range ?>일</small></h2>
    <?= share_bars($sections, 'section', 'pv', $secMap) ?>
  </section>
  <section class="panel">
    <h2>기기 · 유입</h2>
    <?= share_bars($devices, 'device', 'n', $devMap) ?>
    <h3 class="sub">유입 경로</h3>
    <?php $tot = $direct['direct'] + $direct['external']; ?>
    <p class="muted">직접 방문 <b><?= $tot ? round($direct['direct'] / $tot * 100) : 0 ?>%</b> · 외부 사이트 <b><?= $tot ? round($direct['external'] / $tot * 100) : 0 ?>%</b></p>
    <?= share_bars($referrers, 'host', 'n') ?>
  </section>
</div>

<div class="cols">
  <section class="panel">
    <h2>인기 페이지 <small>최근 <?= $range ?>일</small></h2>
    <?php if (! $top_paths): ?><p class="muted">데이터가 아직 없습니다.</p><?php else: ?>
    <table class="tbl"><thead><tr><th>주소</th><th class="num">PV</th><th class="num">방문자</th></tr></thead><tbody>
    <?php foreach ($top_paths as $r): ?><tr><td class="path"><a href="<?= e(site_url(ltrim($r['path'], '/'))) ?>" target="_blank" rel="noopener"><?= e($r['path']) ?></a></td><td class="num"><?= number_format($r['pv']) ?></td><td class="num"><?= number_format($r['uv']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
  <section class="panel">
    <h2>시간대별 방문 <small>최근 14일 합계</small></h2>
    <div class="hours">
      <?php foreach ($hourly as $h => $n): ?><div class="hr" title="<?= $h ?>시 · <?= number_format($n) ?>회"><i style="height:<?= round($n / $hMax * 100) ?>%"></i><span><?= $h % 6 === 0 ? $h : '' ?></span></div><?php endforeach; ?>
    </div>
  </section>
</div>

<h2 class="band">콘텐츠 통계</h2>
<section class="kpis">
  <div class="kpi"><span class="lb">블로그 글</span><b><?= number_format($post_counts['published']) ?></b><small>공개 · 임시저장 <?= number_format($post_counts['draft']) ?> · 누적 조회 <?= number_format($post_counts['views']) ?></small></div>
  <div class="kpi"><span class="lb">영화 순위 기준일</span><b class="sm"><?= $movie['latest'] ? e($movie['latest']) : '없음' ?></b><small>상세 정보 <?= number_format($movie['movies']) ?>편 · 순위 이력 <?= $movie['rank_days'] ?>일</small></div>
  <div class="kpi"><span class="lb">진행 중 축제</span><b><?= number_format($place['ongoing']) ?></b><small>예정 <?= number_format($place['upcoming']) ?> · 숨김 <?= number_format($place['hidden_cnt']) ?></small></div>
  <div class="kpi"><span class="lb">관광지</span><b><?= number_format($place['spots']) ?></b><small>설명 미수집 <?= number_format($place['no_overview']) ?>건</small></div>
</section>

<div class="cols">
  <section class="panel">
    <h2>카테고리별 글</h2>
    <table class="tbl"><thead><tr><th>카테고리</th><th class="num">공개</th><th class="num">전체</th><th class="num">조회수</th></tr></thead><tbody>
    <?php foreach ($cats as $c): ?><tr><td><a href="<?= mgr_url('posts?category=' . $c['id']) ?>"><?= e($c['name']) ?></a></td><td class="num"><?= $c['post_count'] ?></td><td class="num"><?= $c['total_count'] ?></td><td class="num"><?= number_format($c['views']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <h3 class="sub">조회수 상위 글</h3>
    <?php if (! $top_posts): ?><p class="muted">공개된 글이 없습니다.</p><?php else: ?>
    <ol class="toplist"><?php foreach ($top_posts as $p): ?><li><a href="<?= mgr_url('posts/edit/' . $p['id']) ?>"><?= e($p['title']) ?></a><span><?= number_format($p['views']) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
  </section>
  <section class="panel">
    <h2>지역별 진행·예정 행사</h2>
    <?= share_bars($by_region, 'name', 'n') ?>
    <h3 class="sub">오늘의 박스오피스 Top 5</h3>
    <?php if (! $movie_rows): ?><p class="muted">아직 수집된 순위가 없습니다.</p><?php else: ?>
    <ol class="toplist"><?php foreach (array_slice($movie_rows, 0, 5) as $r): ?><li><a href="<?= site_url('movies/' . $r['movie_cd']) ?>" target="_blank" rel="noopener"><?= (int) $r['rank_no'] ?>. <?= e($r['name']) ?></a><span><?= e(people($r['audi_cnt'])) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
  </section>
</div>

<section class="panel">
  <div class="panel-head">
    <h2>API 갱신 현황</h2>
    <div class="actions">
      <button class="btn sm js-run" data-task="movies">🎬 영화 순위 갱신</button>
      <button class="btn sm js-run" data-task="travel">🎪 축제 정보 갱신</button>
      <a class="btn sm ghost" href="<?= mgr_url('api') ?>">자세히</a>
    </div>
  </div>
  <p class="muted">자동 갱신 <b><?= $auto ? '켜짐' : '꺼짐' ?></b> · 영화 마지막 성공 <?= $last_ok_movies ? e(substr($last_ok_movies, 0, 16)) : '-' ?> · 축제 마지막 성공 <?= $last_ok_travel ? e(substr($last_ok_travel, 0, 16)) : '-' ?></p>
  <div id="run-result" class="run-result" hidden></div>
  <?php if ($logs): ?>
  <table class="tbl"><thead><tr><th>시각</th><th>작업</th><th>방식</th><th>결과</th><th>내용</th></tr></thead><tbody>
  <?php foreach ($logs as $l): ?><tr><td><?= e(substr($l['started_at'], 5, 11)) ?></td><td><?= e(Updater::TASKS[$l['task']] ?? $l['task']) ?></td><td><?= e(array('manual' => '수동', 'auto' => '자동', 'cron' => 'cron')[$l['trigger_type']] ?? $l['trigger_type']) ?></td>
    <td><span class="pill <?= $l['status'] === 'ok' ? 'ok' : 'fail' ?>"><?= $l['status'] === 'ok' ? '성공' : '실패' ?></span></td><td class="msg"><?= e(truncate_text($l['message'], 110)) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</section>
