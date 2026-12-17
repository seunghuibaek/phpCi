<?php
// $post: 글 행(목록용), $featured: bool
$featured = ! empty($featured);
$cover = $post['cover'];
if ($cover !== '' && ! preg_match('#^https?://#i', $cover)) $cover = base_url(ltrim($cover, '/'));
// 책 표지는 세로 그림이라 잘라 늘리지 않고 전체를 보여 줌. 큰 그림이 없으면 원래 주소로 되돌림
$is_book = $cover !== '' && strpos((string) $post['image_credit'], '책 표지') === 0;
$src = $is_book ? book_cover_big($cover) : $cover;
?>
<a class="bcard <?= $featured ? 'featured' : '' ?>" href="<?= site_url('stories/' . $post['slug']) ?>">
  <div class="bimg<?= $is_book ? ' bimg-book' : '' ?>">
    <?php if ($cover !== ''): ?><img src="<?= e($src) ?>"<?= $src !== $cover ? ' data-fb="' . e($cover) . '" onerror="this.onerror=null;this.src=this.dataset.fb"' : '' ?> alt="<?= e($post['cover_alt'] !== '' ? $post['cover_alt'] : $post['title']) ?>" loading="<?= $featured ? 'eager' : 'lazy' ?>"><?php else: ?><div class="bph" aria-hidden="true">✍️</div><?php endif; ?>
    <span class="bcat"><?= e($post['category_name']) ?></span>
  </div>
  <div class="bbody">
    <h3><?= e($post['title']) ?></h3>
    <p><?= e($post['description']) ?></p>
    <div class="bmeta"><?= e(fmt_date($post['published_at'])) ?> · 읽는 시간 약 <?= max(1, (int) round($post['body_len'] / 500)) ?>분</div>
  </div>
</a>
