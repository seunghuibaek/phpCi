<?php
// 공연 롱테일 허브: $h1, $count, $rows, $story, $links(칩), $genre, $area, $parent, $sibling
echo ld_script(array('@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $h1, 'numberOfItems' => (int) $count,
    'itemListElement' => array_map(function ($s, $i) { return array('@type' => 'ListItem', 'position' => $i + 1, 'url' => site_url('show/' . $s['show_id']), 'name' => $s['title']); }, array_slice($rows, 0, 20), array_keys(array_slice($rows, 0, 20)))));
$crumb = array(array('공연', 'show'));
if ($genre !== '' && $area !== '') { $crumb[] = array(show_genre_short($genre), show_hub_path($genre)); }
$crumb[] = array($h1);
echo ld_breadcrumbs($crumb);
?>
<p class="datelabel"><a href="<?= site_url('show') ?>">공연</a><?= $parent ? ' › <a href="' . e(site_url($parent[1])) . '">' . e($parent[0]) . '</a>' : '' ?></p>
<h1><?= e($h1) ?> <small>(<?= (int) $count ?>)</small></h1>
<?php $this->load->view('partials/show_tabs', array('active' => 'list')); ?>
<p><?= e($story) ?></p>

<?php if ($links): ?>
<nav class="mnav hubnav" aria-label="<?= $genre !== '' ? '지역별' : '장르별' ?> 공연"><?php foreach ($links as $l): ?><a href="<?= e(site_url($l[1])) ?>"><?= e($l[0]) ?> (<?= (int) $l[2] ?>)</a><?php endforeach; ?></nav>
<?php endif; ?>

<div class="grid"><?php foreach ($rows as $s) $this->load->view('partials/show_card', array('s' => $s, 'today' => $today)); ?></div>
<?php if ($count > count($rows)): ?><p class="note">일정이 가까운 <?= count($rows) ?>개만 보여 드려요. 더 보려면 <a href="<?= e(site_url('show') . '?' . http_build_query(array_filter(array('genre' => $genre, 'area' => $area)))) ?>">공연 목록에서 조건을 골라 보세요</a>.</p><?php endif; ?>
<p class="note"><?php if ($sibling): ?><a href="<?= e(site_url($sibling[1])) ?>"><?= e($sibling[0]) ?></a> · <?php endif; ?><a href="<?= site_url('show/rank') ?>">예매 순위 TOP 50</a> · <a href="<?= site_url('travel/weekend') ?>">이번 주말 가볼 만한 곳</a></p>
<p class="note">데이터 출처: 공연예술통합전산망(KOPIS). 일정·가격은 바뀔 수 있으니 예매처에서 확인하세요.</p>
