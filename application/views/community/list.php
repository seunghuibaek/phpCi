<?php
$key = $b['board_key'];
$base = 'community/' . $key;
$short = $b['kind'] === 'short';
$staffOnly = Board_model::staff_only($b);   // 공지: 운영자만 글을 씀
$write = $member ? site_url($base . '/write') : site_url('login?next=' . rawurlencode('/' . $base . '/write'));
$tags = Board_model::tag_list($b);
$tagUrl = function ($t) use ($base, $q) { return site_url($base) . ($t !== '' || $q !== '' ? '?' . http_build_query(array_filter(array('tag' => $t, 'q' => $q), 'strlen')) : ''); };
?>
<div class="dh">
  <div><h1><?= e(trim($b['icon'] . ' ' . $b['name'])) ?></h1><p class="lead-p"><?= e($b['description']) ?> <?= $staffOnly ? '이 게시판은 운영자만 글을 쓸 수 있어요.' : '글쓰기와 댓글은 로그인한 회원만 할 수 있어요.' ?></p></div>
  <?php if (! $short && ! $staffOnly): ?><a class="btn" href="<?= e($write) ?>">✍️ 글쓰기</a><?php endif; ?>
</div>
<?php $this->load->view('community/_tabs', array('active' => $key)); ?>
<?php if (! $staffOnly): ?><?php $this->load->view('community/_rules', array('rules_short' => TRUE)); ?><?php endif; ?>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<?php if ($short): ?>
<?php if ($member): ?>
<form class="card onel-form" method="post" action="<?= e(site_url($base . '/write')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <input type="text" name="body" maxlength="<?= (int) $max_short ?>" required placeholder="오늘 하루를 한 줄로 (<?= (int) $max_short ?>자)" aria-label="오늘의 한마디">
  <button class="btn sm" type="submit">남기기</button>
</form>
<?php else: ?>
<p class="dc-login card">한마디는 회원만 남길 수 있어요. <a href="<?= e($write) ?>">로그인</a> 또는 <a href="<?= e(site_url('join')) ?>">회원가입</a></p>
<?php endif; ?>
<?php endif; ?>

<?php if ($tags): ?>
<div class="rwrap2"><div class="fbar" role="group" aria-label="말머리">
  <a class="fchip all <?= $tag === '' ? 'on' : '' ?>" href="<?= e($tagUrl('')) ?>">전체</a>
  <?php foreach ($tags as $t): ?><a class="fchip <?= $tag === $t ? 'on' : '' ?>" href="<?= e($tagUrl($t)) ?>"><?= e($t) ?></a><?php endforeach; ?>
</div></div>
<?php endif; ?>

<form class="sform" method="get" action="<?= site_url($base) ?>" role="search">
  <?php if ($tag !== ''): ?><input type="hidden" name="tag" value="<?= e($tag) ?>"><?php endif; ?>
  <span class="sbox"><span class="sico" aria-hidden="true">🔍</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="제목·내용 검색" maxlength="40" aria-label="게시글 검색"></span>
  <button class="btn sm" type="submit">검색</button>
  <?php if ($q !== ''): ?><a class="btn sm ghost" href="<?= e($tagUrl($tag)) ?>">검색 해제</a><?php endif; ?>
</form>

<?php if ($key !== 'notice' && $page === 1 && $q === '' && $tag === '') $this->load->view('community/_global_notices'); ?>

<?php if (! $rows): ?>
  <div class="card my-empty"><p><?= ($q !== '' || $tag !== '') ? '조건에 맞는 글이 없어요.' : '아직 올라온 글이 없어요. 첫 글을 써 보세요.' ?></p><?php if (! $short && ! $staffOnly): ?><p><a class="btn sm" href="<?= e($write) ?>">글쓰기</a></p><?php endif; ?></div>
<?php else: ?>
  <p class="datelabel">전체 <?= number_format($total) ?>건</p>
  <ul class="plist">
    <?php foreach ($rows as $r): $when = substr($r['created_at'], 0, 10) === date('Y-m-d') ? substr($r['created_at'], 11, 5) : substr($r['created_at'], 0, 10); $cc = (int) $r['comment_count']; ?>
    <li>
      <a class="pitem<?= (int) $r['pinned'] ? ' pinned' : '' ?>" href="<?= e(site_url($base . '/' . $r['id'])) ?>">
        <span class="pi-main">
          <?php if ($short): ?>
            <b class="pi-title onel"><?= e($r['body']) ?><?= $cc > 0 ? ' <span class="cc">' . $cc . '</span>' : '' ?></b>
            <span class="pi-meta"><?= member_icon_img($r['icon_path'] ?? '') ?><?= e($r['nickname']) ?> · <?= e($when) ?></span>
          <?php else: ?>
            <span class="pi-badges">
              <?= (int) $r['pinned'] ? '<span class="pbdg notice">공지</span>' : '' ?>
              <?= $r['tag'] !== NULL && $r['tag'] !== Board_model::RESERVED_TAG ? '<span class="pbdg">' . e($r['tag']) . '</span>' : '' ?>
              <?= $r['rating'] ? '<span class="stars" title="별점 ' . (int) $r['rating'] . '점">' . str_repeat('★', (int) $r['rating']) . '</span>' : '' ?>
            </span>
            <b class="pi-title"><?= e($r['title']) ?><?= $cc > 0 ? ' <span class="cc">' . $cc . '</span>' : '' ?></b>
            <span class="pi-meta"><?= member_icon_img($r['icon_path'] ?? '') ?><?= e($r['nickname']) ?> · <?= e($when) ?> · 조회 <?= number_format((int) $r['views']) ?><?= $r['ref_title'] ? ' · ' . e($r['ref_title']) : '' ?></span>
          <?php endif; ?>
        </span>
        <?php if (isset($r['likes'])): ?><span class="pi-like<?= (int) $r['likes'] > 0 ? ' has' : '' ?>" title="공감 <?= (int) $r['likes'] ?>"><span aria-hidden="true">♥</span><b><?= (int) $r['likes'] ?></b><span class="sr-only">공감</span></span><?php endif; ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="페이지">
    <?php if ($page > 1): ?><a href="<?= e(site_url($base . ($page - 1 > 1 ? '/page/' . ($page - 1) : '') . $qs)) ?>">← 이전</a><?php endif; ?>
    <?php $from = max(1, $page - 4); $to = min($pages, $from + 8); $from = max(1, $to - 8);
    for ($i = $from; $i <= $to; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e(site_url($base . ($i > 1 ? '/page/' . $i : '') . $qs)) ?>"><?= $i ?></a><?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= e(site_url($base . '/page/' . ($page + 1) . $qs)) ?>">다음 →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
