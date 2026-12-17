<?php
// 매거진 + 포털형 홈 (2026-11 리뉴얼). 스타일은 assets/css/modern.css 의 '7. 홈'
$quick = array(
    array('🧭', '나의 사주', 'saju', 'peach'), array('🃏', '타로', 'tarot', 'butter'), array('🎬', '박스오피스', 'movies', 'rose'),
    array('🎪', '진행 중 축제', 'travel/list', 'mint'), array('🗺️', '여행 정보', 'travel/guide', 'lav'), array('🎭', '공연 정보', 'show', 'sky'), array('🐾', '심리테스트', 'test', 'lav'), array('🎱', '로또 번호', 'lotto', 'peach'), array('🪜', '사다리 타기', 'game/ladder', 'mint'),
);
$bt_main = $feat ? $feat[0] : NULL;
$bt_side = array_slice($feat, 1, 3);
$infeed = ad_slot('infeed', 'in-feed');

/** 벤토 카드 하나 */
$bento = function ($ft, $size) {
    ob_start(); ?>
    <a class="bt <?= $size ?>" href="<?= e($ft['url']) ?>" aria-label="<?= e($ft['eyebrow'] . ': ' . $ft['title']) ?>">
      <?php if ($ft['img'] !== ''): ?><span class="bt-img<?= $ft['poster'] ? ' is-poster' : (in_array($ft['key'], array('festival', 'trip'), TRUE) ? ' is-tour' : '') ?>"><img src="<?= e($ft['img']) ?>" alt="<?= e($ft['title'] . ($ft['poster'] ? ' 포스터' : ' 사진')) ?>" <?= $size === 'main' ? 'fetchpriority="high"' : 'loading="lazy"' ?> referrerpolicy="no-referrer"></span>
      <?php else: ?><span class="bt-noimg" aria-hidden="true"><?= e(mb_substr($ft['eyebrow'], 0, 2)) ?></span><?php endif; ?>
      <span class="bt-copy">
        <span class="bt-eyebrow"><?= e($ft['eyebrow']) ?></span>
        <b class="bt-title"><?= e($ft['title']) ?></b>
        <span class="bt-meta"><?= e($ft['meta']) ?></span>
        <?php if ($ft['sum'] !== ''): ?><span class="bt-sum"><?= e($ft['sum']) ?></span><?php endif; ?>
      </span>
    </a>
    <?php return ob_get_clean();
};

// 오늘의 이야기: 공개 이야기가 4편보다 적으면 커뮤니티 최신 글로 채움
$stories = array();
foreach ($diaries as $d) {
    $stories[] = array('url' => site_url('diary/' . $d['id']), 'title' => $d['title'], 'sum' => (string) $d['excerpt'],
        'thumb' => ! empty($d['cover']) ? base_url($d['cover']) : '', 'badge' => '📔 오늘이야기', 'who' => $d['nickname'],
        'when' => str_replace('-', '.', $d['diary_date']), 'cmt' => (int) $d['comment_count'], 'icon' => $d['icon_path'] ?? '');
}
foreach ($live_posts as $lp) {
    if (count($stories) >= 4) break;
    $lb = isset($live_boards[$lp['board']]) ? $live_boards[$lp['board']] : NULL;
    $stories[] = array('url' => site_url('community/' . $lp['board'] . '/' . $lp['id']), 'title' => $lp['title'], 'sum' => (string) ($lp['excerpt'] ?? ''),
        'thumb' => (string) ($lp['thumb'] ?? ''), 'badge' => $lb ? trim($lb['icon'] . ' ' . $lb['name']) : $lp['board'], 'who' => $lp['nickname'],
        'when' => Board_model::ago($lp['created_at']), 'cmt' => (int) $lp['comment_count'], 'icon' => $lp['icon_path'] ?? '');
}
?>

<div class="h-intro">
  <div>
    <p class="h-eyebrow">Today's Story · <?= date('Y. n. j') ?></p>
    <h1 class="h-title">오늘 당신의 하루는 어떤 이야기였나요?</h1>
  </div>
  <a class="h-pillar" href="<?= site_url('today') ?>">오늘의 일진 <b><?= e($pillar['name']) ?>일</b> <span aria-hidden="true">→</span></a>
</div>

<nav class="h-actions" aria-label="오늘 바로 해 보기">
  <a class="ha lav" href="<?= site_url('today') ?>"><span class="ha-i" aria-hidden="true">🔮</span><b>오늘의 운세</b><small>오늘은 <?= e($pillar['name']) ?>일 · 내 띠 운세 보기</small></a>
  <a class="ha mint" href="<?= site_url('travel/weekend') ?>"><span class="ha-i" aria-hidden="true">🎪</span><b>이번 주말 어디 가지?</b><small><?= $weekend && $weekend['n'] ? e($weekend['label']) . ' 행사 ' . (int) $weekend['n'] . '개' : '주말 축제·공연 모아 보기' ?></small></a>
  <a class="ha butter" href="<?= site_url('daily') ?>"><span class="ha-i" aria-hidden="true">🧩</span><b>오늘의 퀴즈</b><small>하루 한 번 도전해 보기</small></a>
</nav>

<?php if (empty($member)): ?>
<a class="gstreak" id="gstreak" href="<?= site_url('join') ?>" hidden><b data-gs="title"></b><span data-gs="sub"></span><em>가입하기 →</em></a>
<?php endif; ?>

<?php if (! empty($my_sign)): ?>
<section class="mysign" id="mysign" hidden aria-label="내 띠 오늘의 운세" data-signs="<?= e(json_encode($my_sign, JSON_UNESCAPED_UNICODE)) ?>" data-base="<?= e(site_url('today')) ?>">
  <div class="ms-set" data-ms="set">
    <b class="ms-q">🔮 내 띠를 고르면 매일 여기서 바로 볼 수 있어요</b>
    <div class="ms-chips" role="group" aria-label="띠 선택"><?php foreach ($my_sign as $slug => $z): ?><button type="button" class="ms-chip" data-slug="<?= e($slug) ?>"><?= e($z['name']) ?></button><?php endforeach; ?></div>
    <label class="ms-year">출생연도로 찾기 <input type="number" inputmode="numeric" min="1900" max="2100" placeholder="예: 1990" data-ms="year"></label>
  </div>
  <a class="ms-card" data-ms="card" href="<?= site_url('today') ?>" hidden>
    <span class="ms-eyebrow" data-ms="eyebrow"></span>
    <span class="ms-score"><b data-ms="score"></b><small>점</small></span>
    <span class="ms-text" data-ms="text"></span>
    <span class="ms-go">자세히 보기 →</span>
  </a>
  <button type="button" class="ms-change" data-ms="change" hidden>다른 띠로 바꾸기</button>
  <button type="button" class="ms-push" data-push hidden>🔔 매일 아침 운세 알림 받기</button>
</section>
<script src="<?= asset('assets/js/push.js') ?>" defer></script>
<script src="<?= asset('assets/js/my-sign.js') ?>" defer></script>
<?php endif; ?>

<?php if (! empty($daily)) $this->load->view('partials/daily_check', array('daily' => $daily, 'compact' => TRUE)); ?>

<?php if ($bt_main): ?>
<section class="bento" aria-label="오늘의 추천"<?= $bt_side ? '' : ' style="grid-template-columns:1fr"' ?>>
  <?= $bento($bt_main, 'main') ?>
  <?php if ($bt_side): ?><div class="bento-side"><?php foreach ($bt_side as $ft) echo $bento($ft, 'small'); ?></div><?php endif; ?>
</section>
<?php endif; ?>

<nav class="quick" aria-label="빠른 메뉴">
  <?php foreach ($quick as $q): ?>
    <a href="<?= site_url($q[2]) ?>" class="q"><span><?= e($q[1]) ?></span></a>
  <?php endforeach; ?>
</nav>

<?php if (! empty($season)): ?>
<a class="season-strip t-<?= e($season['tone']) ?>" href="<?= site_url('season/' . $season['key']) ?>">
  <span class="ss-icon" aria-hidden="true"><?= $season['icon'] ?></span>
  <span class="ss-copy">
    <span class="ss-eyebrow">시즌 기획 · <?= e($season['period']) ?></span>
    <b><?= e($season['title']) ?></b>
    <span class="ss-sum"><?= $season['n_fest'] ? '축제 ' . (int) $season['n_fest'] . '곳' : '' ?><?= $season['n_fest'] && $season['n_show'] ? ' · ' : '' ?><?= $season['n_show'] ? '공연 ' . (int) $season['n_show'] . '편' : '' ?><?php if ($season['picks']): ?> — <?= e(implode(', ', array_slice($season['picks'], 0, 3))) ?><?php endif; ?></span>
  </span>
  <span class="ss-go" aria-hidden="true">→</span>
</a>
<?php endif; ?>

<?php if ($banners): $nslide = count($banners); ?>
<div class="hslider slim" id="hslider" data-n="<?= (int) $nslide ?>" data-interval="<?= (int) $interval_ms ?>" role="region" aria-roledescription="carousel" aria-label="알림 배너">
  <div class="hslides">
    <?php foreach ($banners as $i => $bn): $bl = Banner_model::link_url($bn['link']); $bi = Banner_model::image_url($bn['image']); ?>
    <div class="hslide<?= $i === 0 ? ' is-on' : '' ?>" aria-roledescription="slide">
      <<?= $bl !== '' ? 'a href="' . e($bl) . '"' . (strpos($bl, site_url()) === 0 ? '' : ' target="_blank" rel="noopener noreferrer"') : 'div' ?> class="cbanner t-<?= e($bn['tone']) ?><?= $bi !== '' ? ' has-img' : '' ?>">
        <?php if ($bi !== ''): ?><span class="sb-img"><img src="<?= e($bi) ?>" alt="<?= e($bn['title']) ?>" loading="lazy"></span><?php endif; ?>
        <span class="sb-copy">
          <?php if ($bn['eyebrow'] !== ''): ?><span class="eyebrow"><?= e($bn['eyebrow']) ?></span><?php endif; ?>
          <b class="sb-title"><?= e($bn['title']) ?></b>
          <?php if ($bn['body'] !== ''): ?><span class="sb-sum"><?= e($bn['body']) ?></span><?php endif; ?>
          <?php if ($bl !== ''): ?><span class="sb-go"><?= e($bn['btn_text'] !== '' ? $bn['btn_text'] : '자세히 보기') ?> →</span><?php endif; ?>
        </span>
      </<?= $bl !== '' ? 'a' : 'div' ?>>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if ($nslide > 1): ?>
  <div class="hs-ctl">
    <button type="button" class="hs-btn" data-hs="prev" aria-label="이전 배너">‹</button>
    <span class="hs-dots"><?php for ($i = 0; $i < $nslide; $i++): ?><button type="button" class="hs-dot<?= $i === 0 ? ' is-on' : '' ?>" data-i="<?= $i ?>" aria-label="<?= $i + 1 ?>번째 배너"></button><?php endfor; ?></span>
    <button type="button" class="hs-btn" data-hs="next" aria-label="다음 배너">›</button>
    <button type="button" class="hs-btn hs-play" data-hs="play" aria-label="자동 넘김 멈춤" aria-pressed="false">⏸</button>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($stories): ?>
<div class="sec-head"><h2>오늘의 이야기</h2><a href="<?= site_url($diaries ? 'diary' : 'community') ?>">더보기 →</a></div>
<div class="hlist">
  <?php foreach ($stories as $st): ?>
  <a class="hcard" href="<?= e($st['url']) ?>">
    <span class="hc-text">
      <span class="mc-tags"><span class="tagb acc"><?= e($st['badge']) ?></span></span>
      <b class="hc-title"><?= e($st['title']) ?></b>
      <?php if ($st['sum'] !== ''): ?><span class="hc-sum"><?= e($st['sum']) ?></span><?php endif; ?>
      <span class="hc-meta"><span><?= member_icon_img($st['icon']) ?><?= e($st['who']) ?></span><span><?= e($st['when']) ?></span><?php if ($st['cmt']): ?><span>💬 <?= $st['cmt'] ?></span><?php endif; ?></span>
    </span>
    <span class="hc-thumb"><?php if ($st['thumb'] !== ''): ?><img src="<?= e($st['thumb']) ?>" alt="<?= e($st['title']) ?> 사진" loading="lazy"><?php else: ?><span aria-hidden="true">📔</span><?php endif; ?></span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($ongoing): $cells = $infeed !== '' ? array_merge(array_slice($ongoing, 0, 5), array('ad'), array_slice($ongoing, 5, 2)) : $ongoing; ?>
<div class="sec-head"><h2>지금 열리고 있는 축제</h2><a href="<?= site_url('travel/list') ?>">더보기 →</a></div>
<div class="mgrid">
  <?php foreach ($cells as $p): if ($p === 'ad') { echo $infeed; continue; } $img = place_image($p); ?>
  <a class="mcard" href="<?= e(site_url('travel/festival/' . $p['contentid'])) ?>">
    <span class="mc-img"><?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="ph" aria-hidden="true">🎪</span><?php endif; ?>
      <span class="pbadge <?= e(place_status($p, $today)) ?>"><?= e(place_badge($p, $today)) ?></span></span>
    <span class="mc-body">
      <b class="mc-title"><?= e($p['title']) ?></b>
      <span class="mc-meta"><?= e(trim(region_label($p['region'], $regions) . ' · ' . place_period($p), ' ·')) ?></span>
    </span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($shows): ?>
<div class="sec-head"><h2>지금 볼 만한 공연</h2><a href="<?= site_url('show') ?>">더보기 →</a></div>
<div class="mgrid">
  <?php foreach (array_slice($shows, 0, 8) as $sh): $pimg = show_img($sh['poster']); ?>
  <a class="mcard" href="<?= e(site_url('show/' . $sh['show_id'])) ?>">
    <span class="mc-img poster cover"><?php if ($pimg !== ''): ?><img src="<?= e($pimg) ?>" alt="<?= e($sh['title']) ?> 포스터" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="ph" aria-hidden="true">🎭</span><?php endif; ?>
      <span class="pbadge <?= e(show_status($sh, $today)) ?>"><?= e(show_badge($sh, $today)) ?></span></span>
    <span class="mc-body">
      <b class="mc-title"><?= e($sh['title']) ?></b>
      <span class="mc-meta"><?= e(implode(' · ', array_filter(array($sh['genre'], show_area_short($sh['area']))))) ?></span>
    </span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (! empty($moods)): $mk0 = key($moods); ?>
<div class="sec-head"><h2>상황별로 골라 보기 <small><?= e($mood_window[2]) ?></small></h2></div>
<section class="moods" id="moods" aria-label="상황별 추천">
  <div class="mood-chips" role="tablist">
    <?php foreach ($moods as $k => $list): ?><button type="button" class="mood-chip<?= $k === $mk0 ? ' on' : '' ?>" role="tab" data-mood="<?= e($k) ?>" aria-selected="<?= $k === $mk0 ? 'true' : 'false' ?>"><?= e(Mood_picks::$MOODS[$k][0]) ?></button><?php endforeach; ?>
  </div>
  <?php foreach ($moods as $k => $list): ?>
  <div class="mood-panel" data-panel="<?= e($k) ?>" role="tabpanel">
    <p class="mood-lead"><?= e(Mood_picks::$MOODS[$k][1]) ?></p>
    <div class="mgrid">
      <?php foreach ($list as $it): ?>
      <a class="mcard" href="<?= e($it['url']) ?>">
        <span class="mc-img <?= $it['type'] === 'show' ? 'poster' : 'cover' ?>"><img src="<?= e($it['img']) ?>" alt="<?= e($it['title']) ?>" loading="lazy" referrerpolicy="no-referrer"></span>
        <span class="mc-body">
          <b class="mc-title"><?= e($it['title']) ?></b>
          <span class="mc-meta"><?= e($it['meta']) ?></span>
        </span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</section>
<script src="<?= asset('assets/js/mood-tabs.js') ?>" defer></script>
<?php endif; ?>

<?php
// 오늘 여행(제철 테마) + 오늘의 웰니스(웰니스 분야): 같은 카드 모양
$cn = array('12' => '관광지', '39' => '맛집', '38' => '쇼핑', '14' => '문화시설', '28' => '레포츠', '32' => '숙박');
foreach (array(array($trip, '오늘 여행', 'travel/guide/'), array(isset($well) ? $well : NULL, '오늘의 웰니스', 'travel/wellness/')) as $sec):
  if (! $sec[0]) continue; $th = $sec[0]['theme'];
?>
<div class="sec-head"><h2><?= e($sec[1]) ?> <small><?= e($th['name']) ?></small></h2><a href="<?= site_url($sec[2] . $th['key']) ?>">더보기 →</a></div>
<div class="mgrid">
  <?php foreach ($sec[0]['rows'] as $p): $img = place_image($p); ?>
  <a class="mcard" href="<?= e(site_url('travel/place/' . $p['contentid'])) ?>">
    <span class="mc-img"><?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="ph" aria-hidden="true"><?= e($th['icon']) ?></span><?php endif; ?></span>
    <span class="mc-body">
      <b class="mc-title"><?= e($p['title']) ?></b>
      <span class="mc-meta"><?= e(implode(' · ', array_filter(array(region_label($p['region'], $regions), ! empty($p['ctype']) && isset($cn[$p['ctype']]) ? $cn[$p['ctype']] : '')))) ?></span>
    </span>
  </a>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>

<section class="portal" aria-label="놀이터와 커뮤니티">
  <div class="pt-box">
    <div class="pt-head"><h2>미니게임 바로가기</h2><a href="<?= site_url('play') ?>">더보기 →</a></div>
    <div class="gq">
      <?php foreach (array_slice($game_cards, 0, 6) as $it): ?>
      <a href="<?= site_url($it['slug']) ?>"><span class="gi" aria-hidden="true"><?= $it['icon'] ?></span><b><?= e($it['title']) ?></b><small><?= e($it['group']) ?></small></a>
      <?php endforeach; ?>
    </div>
    <a class="gq-cta" href="<?= site_url('daily') ?>"><span>오늘의 데일리 퀴즈</span><small>도전하기 →</small></a>
  </div>
  <div class="pt-box">
    <div class="pt-head"><h2>실시간 인기글</h2><a href="<?= site_url('community') ?>">더보기 →</a></div>
    <?php if ($top_posts): ?>
    <ol class="top5">
      <?php foreach ($top_posts as $tp): ?>
      <li><a href="<?= e(site_url('community/' . $tp['board'] . '/' . $tp['id'])) ?>"><span class="t5-title"><?= e($tp['title']) ?></span><span class="t5-meta"><?= ! empty($tp['likes']) ? '❤️ ' . (int) $tp['likes'] : '💬 ' . (int) $tp['comment_count'] ?></span></a></li>
      <?php endforeach; ?>
    </ol>
    <?php else: ?>
    <p class="t5-empty">아직 올라온 글이 없어요. 첫 이야기를 남겨 보세요!</p>
    <?php endif; ?>
  </div>
</section>

<div class="sec-head"><h2>이야기로 읽는 콘텐츠</h2></div>
<div class="h-reads">
  <a class="h-read" href="<?= site_url('saju') ?>"><span class="si lav">🧭</span><span><b>나의 사주 이야기</b><small>재물운·사랑운·직업운을 일간 이야기로</small></span></a>
  <a class="h-read" href="<?= site_url('movies') ?>"><span class="si rose">🎬</span><span><b>오늘의 박스오피스</b><small>관객 수와 흥행 흐름을 한 편의 글로</small></span></a>
  <a class="h-read" href="<?= site_url('today') ?>"><span class="si mint">🐯</span><span><b>띠별·출생연도별 운세</b><small>내 띠에 맞는 오늘의 한마디</small></span></a>
</div>
<a class="h-month" href="<?= site_url('travel/calendar') ?>">
  <span><b><?= (int) $month ?>월에는 전국에서 <?= (int) $month_count ?>개의 행사가 열려요</b><p>날짜별 캘린더와 지역 필터로 가고 싶은 축제를 골라 보세요.</p></span>
  <span class="btn">캘린더 보기 →</span>
</a>

<?php if ($banners && count($banners) > 1): ?><script src="<?= asset('assets/js/home-slider.js') ?>" defer></script><?php endif; ?>
