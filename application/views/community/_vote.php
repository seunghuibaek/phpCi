<?php
// 좋아요/글쎄요 버튼. $type: post|comment, $id, $info: array(like, dislike, mine), $csrf(로그인 시), $me_id, $next: 로그인 뒤 돌아올 경로, $compact(댓글용 작은 버튼)
$compact = ! empty($compact);
$mine = (int) $info['mine'];
$loginUrl = site_url('login?next=' . rawurlencode('/' . ltrim($next, '/')));
?>
<form method="post" action="<?= e(site_url('community/vote')) ?>" class="vote<?= $compact ? ' vote-sm' : '' ?>" data-login="<?= $me_id ? '' : e($loginUrl) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($me_id ? $csrf : '') ?>">
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <button type="submit" name="vote" value="up" class="vbtn vup<?= $mine === 1 ? ' on' : '' ?>" aria-pressed="<?= $mine === 1 ? 'true' : 'false' ?>">
    <span class="vi" aria-hidden="true">❤️</span> 공감해요 <b class="vn"><?= (int) $info['like'] ?></b></button>
  <button type="submit" name="vote" value="down" class="vbtn vdown<?= $mine === -1 ? ' on' : '' ?>" aria-pressed="<?= $mine === -1 ? 'true' : 'false' ?>">
    <span class="vi" aria-hidden="true">🥲</span> 아쉬워요 <b class="vn"><?= (int) $info['dislike'] ?></b></button>
  <span class="vmsg" role="status" aria-live="polite"></span>
</form>
<?php if (! defined('BOARD_VOTE_JS')): define('BOARD_VOTE_JS', 1); ?>
<script src="<?= asset('assets/js/board-vote.js') ?>"></script>
<?php endif; ?>
