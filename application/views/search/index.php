<?php
// 통합 검색 결과. $groups: Search::collect() 결과 (결과 있는 분류만), $total: 전체 건수
$hl = function ($s) use ($q) {   // 제목 속 검색어 강조 (이스케이프한 뒤에 감쌈)
    $s = e($s);
    return $q === '' ? $s : preg_replace('/' . preg_quote(e($q), '/') . '/iu', '<mark>$0</mark>', $s);
};
?>
<h1><?= $q !== '' ? '「' . e($q) . '」 검색 결과' : '통합 검색' ?></h1>
<form class="srch-form" method="get" action="<?= site_url('search') ?>" role="search">
  <input type="search" name="q" value="<?= e($q) ?>" maxlength="30" placeholder="축제·공연·영화·게임·글 (예: 크리스마스)" aria-label="검색어" <?= $q === '' ? 'autofocus' : '' ?>>
  <button class="btn" type="submit">검색</button>
</form>

<?php if ($q === ''): ?>
  <p class="muted">찾고 싶은 축제, 공연, 여행지, 영화, 게임 이름이나 지역을 입력해 보세요.</p>
<?php elseif (! $groups): ?>
  <p class="empty">「<?= e($q) ?>」에 맞는 결과가 없어요. 더 짧게(예: 지역 이름만) 입력하거나 다른 말로 찾아보세요.</p>
  <p class="chips srch-sug"><a href="<?= site_url('travel/list') ?>">🎪 진행 중인 축제</a><a href="<?= site_url('show') ?>">🎭 공연</a><a href="<?= site_url('movies') ?>">🎬 박스오피스</a><a href="<?= site_url('play') ?>">🎮 놀이터</a></p>
<?php else: ?>
  <p class="muted">모두 <?= number_format($total) ?>건을 찾았어요.</p>
  <nav class="play-jump" aria-label="분류 바로가기">
    <?php foreach ($groups as $g): ?><a href="#s-<?= e($g['key']) ?>"><?= $g['icon'] ?> <?= e($g['title']) ?> <small><?= number_format($g['count']) ?></small></a><?php endforeach; ?>
  </nav>
  <?php foreach ($groups as $g): ?>
  <section class="srch-sec" id="s-<?= e($g['key']) ?>">
    <div class="sec-head"><h2><?= $g['icon'] ?> <?= e($g['title']) ?> <small><?= number_format($g['count']) ?>건</small></h2>
      <?php if ($g['more'] !== '' && $g['count'] > count($g['rows'])): ?><a href="<?= e($g['more']) ?>">모두 보기 →</a><?php endif; ?></div>
    <ul class="srch-list">
      <?php foreach ($g['rows'] as $r): ?>
        <li><a href="<?= e($r['url']) ?>"><b><?= $hl($r['title']) ?></b><?php if ($r['meta'] !== ''): ?><small><?= e($r['meta']) ?></small><?php endif; ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($g['more'] === '' && $g['count'] > count($g['rows'])): ?><p class="note">앞의 <?= count($g['rows']) ?>건만 보여 드려요. 검색어를 더 자세히 입력하면 원하는 결과를 찾기 쉬워요.</p><?php endif; ?>
  </section>
  <?php endforeach; ?>
<?php endif; ?>
