<?php
// 커뮤니티 맨 위 "오늘의 한마디" 입력창 (한 줄 게시판 oneline). $ob: Community::oneline_box() (b, rows, csrf, max)
// 회원은 바로 등록(POST /community/oneline/write, back=hub → 허브로 돌아옴), 비회원은 로그인으로
$b = $ob['b'];
$path = 'community/' . $b['board_key'];
?>
<section class="ob card" aria-label="<?= e($b['name']) ?>">
  <div class="ob-head"><b><?= e(trim($b['icon'] . ' ' . $b['name'])) ?></b><a href="<?= site_url($path) ?>">모두 보기 →</a></div>
  <?php if ($ob['csrf'] !== ''): ?>
  <form class="ob-form" method="post" action="<?= site_url($path . '/write') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($ob['csrf']) ?>">
    <input type="hidden" name="back" value="hub">
    <input type="text" name="body" maxlength="<?= (int) $ob['max'] ?>" required placeholder="오늘 하루를 한 줄로 남겨 보세요 (예: 12월 첫 주, 다들 파이팅!)" aria-label="오늘의 한마디">
    <button class="btn sm" type="submit">남기기</button>
  </form>
  <?php else: ?>
  <a class="ob-form ob-guest" href="<?= e(site_url('login?next=' . rawurlencode('/community'))) ?>"><span>오늘 하루를 한 줄로 남겨 보세요…</span><b>로그인하고 남기기</b></a>
  <?php endif; ?>
  <?php if ($ob['rows']): ?>
  <ul class="ob-list">
    <?php foreach ($ob['rows'] as $r): ?>
      <li><a href="<?= e(site_url($path . '/' . $r['id'])) ?>"><span><?= e(mb_strimwidth(preg_replace('/\s+/u', ' ', (string) $r['body']), 0, 80, '…', 'UTF-8')) ?></span><small><?= e($r['nickname']) ?> · <?= e(Board_model::ago($r['created_at'])) ?></small></a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
