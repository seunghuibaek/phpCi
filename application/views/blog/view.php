<?php
$ld = array(
    '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post['title'], 'description' => $post['description'],
    'datePublished' => date('c', strtotime($post['published_at'])), 'dateModified' => date('c', strtotime($post['updated_at'])),
);
if ($cover_url !== '') $ld['image'] = $cover_url;
?>
<?php $this->load->view('partials/back_btn', array('back_href' => site_url('stories'))); ?>
<article class="post dcard">
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  <p class="datelabel"><a href="<?= site_url('stories') ?>">매거진</a> › <a href="<?= site_url('stories/category/' . $post['category_slug']) ?>"><?= e($post['category_name']) ?></a></p>
  <?php if ($preview): ?><p class="warn">※ 미리보기입니다. 공개 상태가 아니라서 방문자에게는 보이지 않아요.</p><?php endif; ?>
  <h1><?= e($post['title']) ?></h1>
  <?php if ($post['description'] !== ''): ?><p class="lead"><?= e($post['description']) ?></p><?php endif; ?>
  <p class="meta">
    <span><?= e(fmt_date($post['published_at'])) ?></span>
    <?php if (substr($post['updated_at'], 0, 10) > substr($post['published_at'], 0, 10)): ?><span>수정 <?= e(fmt_date($post['updated_at'])) ?></span><?php endif; ?>
    <span>읽는 시간 약 <?= (int) $minutes ?>분</span>
  </p>

  <?php if ($cover_url !== ''): ?>
  <?php
  // 책 표지(도서관 정보나루): 가로 사진이 아니라 세로 표지라 본문 폭으로 늘리지 않고 원래 비율로 보여 줌.
  // 작은 썸네일(네이버·알라딘)은 큰 그림 주소로 바꿔 보고, 없으면 원래 주소로 되돌림
  $is_book = strpos((string) $post['image_credit'], '책 표지') === 0;
  $cover_big = $is_book ? book_cover_big($cover_url) : $cover_url;
  ?>
  <figure class="cover<?= $is_book ? ' cover-book' : '' ?>">
    <img src="<?= e($cover_big) ?>"<?= $cover_big !== $cover_url ? ' data-fb="' . e($cover_url) . '" onerror="this.onerror=null;this.src=this.dataset.fb"' : '' ?> alt="<?= e($post['cover_alt'] !== '' ? $post['cover_alt'] : $post['title']) ?>">
    <?php if ($post['image_credit'] !== ''): ?><figcaption><?= e($post['image_credit']) ?></figcaption><?php endif; ?>
  </figure>
  <script src="<?= asset('assets/js/img-zoom.js') ?>" defer></script>
  <?php endif; ?>

  <?php $this->load->view('partials/share_bar', array('share_title' => $post['title'], 'share_label' => '이 글 공유하기')); ?>
  <?php if (count($toc) > 2): ?>
  <details class="toc card" open>
    <summary>목차</summary>
    <ol><?php foreach ($toc as $h): ?><li class="<?= $h['depth'] === 3 ? 'sub' : '' ?>"><a href="#<?= e($h['id']) ?>"><?= e($h['text']) ?></a></li><?php endforeach; ?></ol>
  </details>
  <?php endif; ?>

  <div class="prose"><?= $html /* 관리자가 작성한 마크다운을 변환한 HTML */ ?></div>
  <script src="<?= asset('assets/js/post-cards.js') ?>" defer></script>
  <?php if (strpos((string) $post['image_credit'], '책 표지') === 0): ?><script src="<?= asset('assets/js/post-book.js') ?>" defer></script><?php endif; ?>

  <?php if ($tags): ?><p class="tags"><?php foreach ($tags as $t): ?><span>#<?= e($t) ?></span><?php endforeach; ?></p><?php endif; ?>

  <?php $this->load->view('partials/coupang_box'); ?>

  <?php if ($comments_box): // 댓글 모양은 커뮤니티와 같은 .pg-diary 규칙을 씀 ?>
  <div class="pg-diary">
    <?php $this->load->view('member/_flash', array('flash_ok' => $comments_box['flash_ok'], 'flash_err' => $comments_box['flash_err'], 'error' => '')); ?>
    <?php $this->load->view('community/_comments', array(
        'p' => array('id' => $post['id'], 'member_id' => 0), 'owner' => FALSE, 'votes' => array(), 'key' => '',
        'comments' => $comments_box['comments'], 'me_id' => $comments_box['me_id'], 'reasons' => $comments_box['reasons'], 'draft' => $comments_box['draft'], 'csrf' => $comments_box['csrf'],
        'cm' => array('add' => 'stories/comment/' . $post['id'], 'del' => 'stories/comment/delete/', 'report' => 'stories/report', 'type' => 'pcomment',
            'back' => 'stories/' . $post['slug'], 'draft' => 'pcmt.' . (int) $post['id']),
    )); ?>
  </div>
  <script>
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  </script>
  <?php endif; ?>

  <nav class="pn">
    <?php if ($newer): ?><a href="<?= site_url('stories/' . $newer['slug']) ?>"><small>다음 글 →</small><b><?= e($newer['title']) ?></b></a><?php else: ?><span></span><?php endif; ?>
    <?php if ($older): ?><a href="<?= site_url('stories/' . $older['slug']) ?>"><small>← 이전 글</small><b><?= e($older['title']) ?></b></a><?php else: ?><span></span><?php endif; ?>
  </nav>
</article>

<?php if ($related): ?>
<section class="rel">
  <h2>함께 읽으면 좋은 글</h2>
  <div class="grid"><?php foreach ($related as $r) $this->load->view('partials/blog_card', array('post' => $r, 'featured' => FALSE)); ?></div>
</section>
<?php endif; ?>
