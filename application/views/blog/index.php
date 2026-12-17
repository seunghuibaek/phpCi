<h1><?= $current ? e($current['name']) : '매거진' ?></h1>
<p><?= $current && $current['description'] ? e($current['description']) : '사진과 함께 천천히 읽는 여행, 축제, 사주, 영화 이야기.' ?></p>

<?php if ($all_total > 0): ?>
<div class="fbar" id="cats" role="group" aria-label="카테고리 선택">
  <a class="fchip all <?= $current ? '' : 'on' ?>" href="<?= site_url('stories') ?>">전체 <span class="n"><?= (int) $all_total ?></span></a>
  <?php foreach ($cats as $c): if ((int) $c['post_count'] === 0 && ! ($current && $current['id'] == $c['id'])) continue;   // 발행된 글이 없는 카테고리는 숨김 (글이 생기면 자동으로 보임) ?>
    <a class="fchip <?= ($current && $current['id'] == $c['id']) ? 'on' : '' ?>" href="<?= site_url('stories/category/' . $c['slug']) ?>"><?= e($c['name']) ?> <span class="n"><?= (int) $c['post_count'] ?></span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (! $posts): ?>
  <div class="card empty"><b>첫 글을 준비하고 있어요</b><p>곧 새로운 이야기로 찾아올게요.</p></div>
<?php else: ?>
  <div class="blist">
    <?php foreach ($posts as $i => $post): ?>
      <div class="<?= ($i === 0 && $page === 1 && ! $current) ? 'bfeat' : '' ?>"><?php $this->load->view('partials/blog_card', array('post' => $post, 'featured' => ($i === 0 && $page === 1 && ! $current))); ?></div>
    <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="페이지">
    <?php if ($page > 1): ?><a href="<?= site_url($base . ($page - 1 > 1 ? '/page/' . ($page - 1) : '')) ?>">← 이전</a><?php endif; ?>
    <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= site_url($base . ($i > 1 ? '/page/' . $i : '')) ?>"><?= $i ?></a><?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= site_url($base . '/page/' . ($page + 1)) ?>">다음 →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
