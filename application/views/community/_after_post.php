<?php
// 글 하단: 같이 읽으면 좋은 이야기(사진 카드 3개) + 작성자 소개 카드
// $p(글), $b(게시판), $related(같은 게시판의 다른 글), $author_posts(작성자가 쓴 공개 글 수)
$isStaff = (int) $p['member_id'] === 0;
?>
<?php if (! empty($related)): ?>
<section class="after-rel" aria-label="같이 읽으면 좋은 이야기">
  <h2 class="ar-h">같이 읽으면 좋은 이야기</h2>
  <div class="ar-grid">
    <?php foreach ($related as $r): ?>
    <a class="ar-card" href="<?= e(site_url('community/' . $r['board'] . '/' . $r['id'])) ?>">
      <span class="ar-img"><?php if ($r['thumb'] !== ''): ?><img src="<?= e($r['thumb']) ?>" alt="<?= e($r['title']) ?> 사진" loading="lazy"><?php else: ?><span class="ar-ph" aria-hidden="true"><?= e($b['icon'] !== '' ? $b['icon'] : '📝') ?></span><?php endif; ?></span>
      <span class="ar-body">
        <span class="pf-badge"><?= e($r['tag'] !== NULL && $r['tag'] !== Board_model::RESERVED_TAG ? $r['tag'] : $b['name']) ?></span>
        <b class="ar-title"><?= e($r['title']) ?></b>
        <span class="pf-meta"><span><?= member_icon_img($r['icon_path'] ?? '') ?><?= e($r['nickname']) ?></span><span><?= e(Board_model::ago($r['created_at'])) ?></span><?php if ((int) $r['comment_count'] > 0): ?><span>💬 <?= (int) $r['comment_count'] ?></span><?php endif; ?></span>
      </span>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<aside class="author-card" aria-label="작성자 소개">
  <?php if (! empty($p['icon_path']) && member_icon_img($p['icon_path']) !== ''): ?><img class="ac-av ac-img" src="<?= e(base_url($p['icon_path'])) ?>" alt="<?= e($p['nickname']) ?> 프로필 아이콘" width="44" height="44"><?php else: ?><span class="ac-av" aria-hidden="true"><?= e(mb_substr($p['nickname'], 0, 1)) ?></span><?php endif; ?>
  <div>
    <b class="ac-name"><?= e($p['nickname']) ?><?= $isStaff ? ' <span class="pill">에디터</span>' : '' ?></b>
    <p class="ac-bio"><?= $isStaff
        ? '일상 속 작은 여행과 맛있는 순간, 그리고 오늘의 문화를 기록합니다.'
        : '이 이야기를 남긴 회원이에요. 지금까지 ' . (int) $author_posts . '개의 글을 나눴어요.' ?></p>
  </div>
</aside>
