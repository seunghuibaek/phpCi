<?php
$chips = array_filter(array(
    'genre' => implode('·', $info['genres']), 'time' => $info['show_tm'] ? $info['show_tm'] . '분' : '',
    'grade' => $info['watch_grade'], 'nation' => implode('·', $info['nations']),
));
$chip_ico = array(
    'genre' => '<rect x="3" y="5" width="18" height="14" rx="2.5" fill="#fff"/><path d="M3 9h18M7 5l2 4M12 5l2 4M17 5l2 4" stroke="#7c3aed" stroke-width="1.6" fill="none"/>',
    'time' => '<circle cx="12" cy="12" r="8.5" fill="#fff"/><path d="M12 7.5V12l3 2" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
    'grade' => '<path d="M12 3l7 2.8v5.4c0 4.4-2.9 8-7 9.8-4.1-1.8-7-5.4-7-9.8V5.8z" fill="#fff"/><path d="M8.8 12.2l2.2 2.2 4.2-4.6" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
    'nation' => '<circle cx="12" cy="12" r="9" fill="#fff"/><path d="M3 12h18M12 3c2.5 2.5 3.7 5.5 3.7 9s-1.2 6.5-3.7 9M12 3C9.5 5.5 8.3 8.5 8.3 12s1.2 6.5 3.7 9" stroke="#0284c7" stroke-width="1.5" fill="none"/>',
);
$paras = $info['plot'] ? movie_plot_paragraphs($info['plot']) : array();
$points = movie_viewing_points($info);
$price = movie_ticket_price($row);
$facts = array_filter(array(
    '영문 제목' => $info['name_en'], '개봉일' => $row['open_dt'],
    '감독' => implode(', ', $info['directors']), '출연' => implode(', ', $info['actors']),
));
$poster = safe_img($info['poster']);
echo ld_movie($row, $info);
?>
<?php $this->load->view('partials/back_btn', array('back_href' => site_url('movies'))); ?>
<div id="root" class="dcard">
<header class="mv-head">
  <?php if ($poster !== ''): ?><img class="mv-poster" src="<?= e($poster) ?>" alt="<?= e($row['name']) ?> 포스터" width="150" referrerpolicy="no-referrer"><?php endif; ?>
  <div>
    <h1><?= e($row['name']) ?></h1>
    <?php if ($chips): ?><p class="mv-chips"><?php foreach ($chips as $k => $c): ?><span class="mc-<?= $k ?>"><i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><?= $chip_ico[$k] ?></svg></i><?= e($c) ?></span><?php endforeach; ?></p><?php endif; ?>
  </div>
</header>
<p class="mv-lead"><?= e(movie_story($row)) ?></p>
<?php if (! $is_current): ?><p class="note">이 영화는 현재 박스오피스 순위권에서 빠져 있어 마지막으로 집계된 날(<?= e($row['target_date']) ?>)의 성적을 보여 드립니다.</p><?php endif; ?>

<?php if ($paras): ?><section><h2>줄거리</h2><?php foreach ($paras as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></section><?php endif; ?>

<?php $this->load->view('partials/share_bar', array('share_title' => $row['name'], 'share_label' => '이 영화 공유하기')); ?>
<?php
$finfo = array(
    '영문 제목' => array('', 'en', '<circle cx="12" cy="12" r="9.5" fill="#fff"/><path d="M3 12h18M12 2.5c2.6 2.6 3.8 5.8 3.8 9.5S14.6 18.9 12 21.5M12 2.5C9.4 5.1 8.2 8.3 8.2 12s1.2 6.9 3.8 9.5" stroke="#0284c7" stroke-width="1.5" fill="none"/>'),
    '개봉일' => array('c-rose', '', '<rect x="3" y="4.5" width="18" height="16.5" rx="3.5" fill="#fff1f2"/><path d="M3 8c0-1.9 1.6-3.5 3.5-3.5h11C19.4 4.5 21 6.1 21 8v1.5H3z" fill="#9f1239"/><path d="M12 11.4l1.15 2.33 2.57.37-1.86 1.81.44 2.56L12 17.26l-2.3 1.21.44-2.56-1.86-1.81 2.57-.37z" fill="#f59e0b"/>'),
    '감독' => array('c-violet', '', '<path d="M18.5 4.2L9.5 8.5v7l9 4.3c.8.4 1.7-.2 1.7-1.1V5.3c0-.9-.9-1.5-1.7-1.1z" fill="#fff"/><rect x="4" y="8.5" width="5.5" height="7" rx="2" fill="#ddd6fe"/><path d="M21.5 9.5c.7.8 1 1.6 1 2.5s-.3 1.7-1 2.5" stroke="#fde047" stroke-width="2" stroke-linecap="round" fill="none"/>'),
    '출연' => array('c-amber', '', '<circle cx="9.2" cy="7.5" r="3.5" fill="#fff"/><path d="M2.8 18.8c0-3.2 2.6-5.6 5.8-5.6h1.2c3.2 0 5.8 2.4 5.8 5.6v.8H2.8z" fill="#fef3c7"/><path d="M18 5l.9 1.9 2.1.3-1.5 1.5.4 2.1-1.9-1-1.9 1 .4-2.1L15 7.2l2.1-.3z" fill="#fff"/>'),
);
?>
<?php if ($facts): ?><dl class="mv-info"><?php foreach ($facts as $k => $v): $fi = $finfo[$k]; ?>
  <div class="mv-info-row <?= e(trim($fi[0] . ' ' . $fi[1])) ?>"><span class="mv-info-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><?= $fi[2] ?></svg></span><span class="mv-info-txt"><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></span></div>
<?php endforeach; ?></dl><?php endif; ?>

<section class="mv-bo">
  <h2>박스오피스 성적 <small>(<?= e($row['target_date']) ?>)</small></h2>
  <p class="mv-bo-src"><span class="dot" aria-hidden="true"></span>KOBIS 일별 박스오피스 기준 · 카드를 누르면 설명이 나와요</p>
  <?php
  $icons = array(
      'audi'  => '<circle cx="10" cy="7.5" r="3.6" fill="#fff"/><path d="M3.8 18.8c0-3.2 2.6-5.6 5.8-5.6h.8c3.2 0 5.8 2.4 5.8 5.6v.8H3.8z" fill="#e0f2fe"/><rect x="14.5" y="10.5" width="6.5" height="4.6" rx="1.2" transform="rotate(-12 14.5 10.5)" fill="#fde047"/>',
      'acc'   => '<circle cx="15.8" cy="8.2" r="2.8" fill="#c7d2fe"/><path d="M14.2 18.6c0-2.5 1.8-4.4 4.1-4.4 1.9 0 3.3 1.4 3.3 3.4v1z" fill="#c7d2fe"/><circle cx="9.2" cy="7.5" r="3.5" fill="#fff"/><path d="M2.8 18.8c0-3.2 2.6-5.6 5.8-5.6h1.2c3.2 0 5.8 2.4 5.8 5.6v.8H2.8z" fill="#eef2ff"/>',
      'sales' => '<circle cx="12" cy="12" r="8.8" fill="#fef3c7"/><circle cx="12" cy="12" r="6.8" fill="#f59e0b"/><path d="M8.5 9.4l1.6 5.8 1.9-4.4 1.9 4.4 1.6-5.8M7.6 12.1h8.8" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
      'scrn'  => '<rect x="3" y="4" width="18" height="11" rx="2.4" fill="#fff"/><polygon points="10.5,7.2 14.8,9.5 10.5,11.8" fill="#10b981"/><circle cx="7.5" cy="18.2" r="1.4" fill="#d1fae5"/><circle cx="12" cy="18.2" r="1.4" fill="#fff"/><circle cx="16.5" cy="18.2" r="1.4" fill="#d1fae5"/>',
      'price' => '<path d="M3 8.5C3 7.1 4.1 6 5.5 6h13C19.9 6 21 7.1 21 8.5v1.7c-1 0-1.8.8-1.8 1.8s.8 1.8 1.8 1.8v1.7c0 1.4-1.1 2.5-2.5 2.5h-13C4.1 18 3 16.9 3 15.5v-1.7c1 0 1.8-.8 1.8-1.8S4 10.2 3 10.2z" fill="#fff"/><path d="M9.6 9.5l.75 1.5 1.7.25-1.2 1.2.3 1.7-1.55-.8-1.5.8.3-1.7-1.2-1.2 1.7-.25z" fill="#f43f5e"/>',
      'show'  => '<circle cx="12" cy="12" r="8.8" fill="#fff"/><polygon points="10.2,8.4 16.4,12 10.2,15.6" fill="#7c3aed"/><circle cx="18.2" cy="18.2" r="3.4" fill="#fde047" stroke="#7c3aed" stroke-width="1.3"/>',
  );
  $stats = array(
      array('audi', 'sky', '일 관객', people($row['audi_cnt']), '집계일 하루 동안 전국 극장에서 영화를 관람한 관객 수예요.'),
      array('acc', 'indigo', '누적 관객', people($row['audi_acc']), '개봉일부터 집계일까지 극장을 찾은 총 관객 수예요.'),
      array('sales', 'amber', '누적 매출', money($row['sales_acc']), '개봉일부터 집계일까지 발생한 총 티켓 매출액이에요.'),
      array('scrn', 'emerald', '스크린당 관객', $row['scrn_cnt'] ? number_format((int) round($row['audi_cnt'] / $row['scrn_cnt'])) . '명' : '-', '상영에 참여한 스크린 1개관당 평균 관객 수예요.'),
  );
  if ($price > 0) $stats[] = array('price', 'rose', '평균 관람 단가', number_format($price) . '원', '누적 매출을 누적 관객 수로 나눈 1인당 평균 티켓 금액이에요.');
  $stats[] = array('show', 'violet', '상영 횟수', number_format($row['show_cnt']) . '회', '집계일 하루 동안 전국 상영관에서 상영된 총 회차 수예요.');
  ?>
  <div class="mv-bo-grid">
    <?php foreach ($stats as $s): ?>
      <button type="button" class="mv-bo-card c-<?= $s[1] ?>" aria-expanded="false">
        <span class="mv-bo-top">
          <span><span class="mv-bo-lbl"><?= e($s[2]) ?></span><b class="mv-bo-val"><?= e($s[3]) ?></b></span>
          <span class="mv-bo-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none"><?= $icons[$s[0]] ?></svg></span>
        </span>
        <span class="mv-bo-note" hidden><?= e($s[4]) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
</section>
<script>
document.querySelectorAll('.mv-bo-card').forEach(function (c) {
  c.addEventListener('click', function () {
    var open = c.getAttribute('aria-expanded') === 'true';
    c.setAttribute('aria-expanded', open ? 'false' : 'true');
    c.querySelector('.mv-bo-note').hidden = open;
  });
});
</script>

<?php if (! empty($trend)): $t = $trend; ?>
<section class="mv-trend">
  <h2>박스오피스 흐름</h2>
  <ul><?php foreach ($t['facts'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
  <figure>
    <figcaption>일별 관객 수 (<?= e(Movie_trend::md($t['first']['target_date'])) ?> ~ <?= e(Movie_trend::md($t['last']['target_date'])) ?>, 막대가 없는 날은 10위 밖)</figcaption>
    <?= Movie_trend::chart_svg($t, $row['name'] . ' 일별 관객 수 막대그래프') ?>
  </figure>
  <details class="yitem">
    <summary><span class="yy">일별 기록 표로 보기 (<?= (int) $t['days'] ?>일)</span></summary>
    <div class="mv-table"><table>
      <thead><tr><th>날짜</th><th>순위</th><th>관객</th><th>누적 관객</th><th>스크린</th><th>상영 횟수</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($t['rows']) as $r): ?>
        <tr><td><?= e(Movie_trend::md_dow($r['target_date'])) ?></td><td><?= (int) $r['rank_no'] ?>위</td><td><?= number_format($r['audi_cnt']) ?></td><td><?= number_format($r['audi_acc']) ?></td><td><?= number_format($r['scrn_cnt']) ?></td><td><?= number_format($r['show_cnt']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </details>
  <p class="note">영화관입장권통합전산망 일별 박스오피스(상위 10편)를 이 사이트가 매일 모아 계산한 기록입니다.</p>
</section>
<?php endif; ?>

<?php if ($points): ?><section><h2>관람 포인트</h2><ul><?php foreach ($points as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul></section><?php endif; ?>

<?php if ($info['stills']): ?>
<section><h2>장면 이미지</h2>
  <div class="mv-stills"><?php foreach ($info['stills'] as $s): $s = safe_img($s); if ($s === '') continue; ?><img src="<?= e($s) ?>" alt="<?= e($row['name']) ?> 스틸컷" loading="lazy" referrerpolicy="no-referrer"><?php endforeach; ?></div>
</section>
<?php endif; ?>

<?php $this->load->view('community/_reviews', array('ref_type' => 'movie', 'ref_id' => $row['movie_cd'], 'ref_title' => $row['name'])); ?>

<section><h2>이런 분께 추천해요</h2><ul><?php foreach (movie_recommend_for($info, $row) as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul></section>
</div>
<?php if (! empty($related)): $dn = ! empty($info['directors']) ? $info['directors'][0] : ''; ?>
<section class="mv-related">
  <h2>이 영화와 함께 보면 좋은 영화</h2>
  <p class="muted"><?= $dn !== '' ? e($dn) . ' 감독의 다른 영화와 ' : '' ?><?= ! empty($info['genres']) ? e($info['genres'][0]) . ' 장르 영화예요.' : '비슷한 영화예요.' ?></p>
  <div class="grid">
  <?php foreach ($related as $r): $rp = safe_img($r['poster']); ?>
    <a class="pcard" href="<?= e(site_url('movies/' . $r['movie_cd'])) ?>">
      <div class="pimg"><?php if ($rp !== ''): ?><img src="<?= e($rp) ?>" alt="<?= e($r['name']) ?> 포스터" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><div class="noimg" aria-hidden="true">🎬</div><?php endif; ?></div>
      <div class="pbody"><b><?= e($r['name']) ?></b><div class="pmeta"><?= $r['by_director'] ? e($dn) . ' 감독' : e(implode('·', array_slice($r['genres'], 0, 2))) ?></div></div>
    </a>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php $this->load->view('partials/coupang_box'); ?>
<p class="note">영화 정보는 매일 오전 6시에 영화진흥위원회 영화관입장권통합전산망 오픈 API와 한국영상자료원(KMDb)에서 가져와 갱신합니다.</p>
