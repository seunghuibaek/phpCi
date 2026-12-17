<?php
// 상단 메뉴 "공연·영화" 아래의 탭 (공연 목록 · 예매 순위 · 영화 박스오피스). $active: list | rank | movies
$tabs = array(
    'list' => array('show', '🎭 공연 목록'),
    'rank' => array('show/rank', '🏆 예매 순위'),
    'movies' => array('movies', '🎬 박스오피스'),
    'exhibit' => array('exhibit', '🖼️ 전시'),
);
?>
<nav class="ttabs" aria-label="공연·영화 보기">
  <?php foreach ($tabs as $k => $t): $on = $active === $k; ?><a href="<?= site_url($t[0]) ?>" class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($t[1]) ?></a><?php endforeach; ?>
</nav>
