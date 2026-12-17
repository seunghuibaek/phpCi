<?= diary_fonts_head(Board_model::display_body($p)) ?>
<?php
$key = $b['board_key'];
$isStaff = (int) $p['member_id'] === 0;
?>
<div class="bview">
<p class="crumb"><a href="<?= e(site_url('community')) ?>">커뮤니티</a> › <a href="<?= e(site_url('community/' . $key)) ?>"><?= e($b['name']) ?></a></p>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>
<?php if ($hidden): ?>
  <p class="msg" role="alert">이 글은 신고가 접수되었거나 운영 정책에 따라 <b>숨김 처리</b>되어 다른 회원에게는 보이지 않아요. 작성자인 나에게만 보입니다.</p>
<?php endif; ?>
<article class="diary">
  <header>
    <h1><?= $p['tag'] !== NULL ? '<span class="ctag">' . e($p['tag']) . '</span> ' : '' ?><?= e($p['title']) ?></h1>
    <p class="dmeta">
      <span><?= member_icon_img($p['icon_path'] ?? '') ?><?= e($p['nickname']) ?><?= $isStaff ? ' <span class="pill">운영자</span>' : '' ?><?= msg_link($p['member_id'], $me_id) ?></span>
      <span><?= e(substr($p['created_at'], 0, 16)) ?><?= $p['updated_at'] !== $p['created_at'] ? ' (수정됨)' : '' ?></span>
      <span>조회 <?= (int) $p['views'] ?></span>
      <?php if ($p['rating']): ?><span class="stars" title="별점 <?= (int) $p['rating'] ?>점"><?= str_repeat('★', (int) $p['rating']) . str_repeat('☆', 5 - (int) $p['rating']) ?></span><?php endif; ?>
      <?php if ($p['ref_title']): $ru = Board_model::ref_url($p['ref_type'], $p['ref_id']); ?>
        <a class="pill" href="<?= e(site_url($ru)) ?>"><?= Board_model::ref_icon($p['ref_type']) ?> <?= e($p['ref_title']) ?></a>
      <?php endif; ?>
    </p>
  </header>
  <div class="prose post-body diary-body"><?= ad_before_first_h2(img_alt_fill(Board_model::display_body($p), $p['title'])) /* 정리된 HTML 이거나 이스케이프한 일반 글자 (+ 첫 소제목 위 본문 광고) */ ?></div>
  <?php if (! $hidden && ! empty($votes['ready'])) $this->load->view('community/_vote', array('type' => 'post', 'id' => $p['id'], 'info' => $votes['post'], 'csrf' => isset($csrf) ? $csrf : '', 'me_id' => $me_id, 'next' => 'community/' . $key . '/' . $p['id'])); ?>
  <?php if ($owner): ?>
  <div class="row dactions">
    <a class="btn ghost sm" href="<?= e(site_url('community/edit/' . $p['id'])) ?>">수정</a>
    <form method="post" action="<?= e(site_url('community/post/delete/' . $p['id'])) ?>" data-confirm="이 글을 삭제할까요? 댓글도 함께 삭제되며 되돌릴 수 없어요.">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <button class="btn ghost sm danger-text" type="submit">삭제</button>
    </form>
  </div>
  <?php elseif (! $hidden && $me_id && ! $isStaff): ?>
  <div class="dactions-report"><?php $this->load->view('diary/_report', array('type' => 'bpost', 'tid' => $p['id'], 'csrf' => $csrf, 'reasons' => $reasons, 'action' => 'community/report')); ?></div>
  <?php endif; ?>
</article>

<?php if (! $hidden && $key === 'play' && in_array($p['ref_type'], array('game', 'daily', 'test'), TRUE)):
  $ru = Board_model::ref_url($p['ref_type'], $p['ref_id']);
  $ask = $p['ref_type'] === 'test' ? '여러분은 어떤 결과가 나왔나요? 댓글로 알려 주세요!' : ($p['ref_type'] === 'daily' ? '몇 번 만에 푸셨나요? 댓글로 기록을 남겨 주세요!' : '몇 초·몇 번 만에 깨셨나요? 기록 남겨 주세요!'); ?>
<aside class="share-cta card" aria-label="기록 남기기">
  <b><?= e($ask) ?></b>
  <span class="row"><a class="btn sm" href="<?= e(site_url($ru)) ?>">나도 도전해 보기</a><a class="btn ghost sm" href="#comments">💬 댓글로 기록 남기기</a></span>
</aside>
<?php endif; ?>

<?php if (! $hidden) $this->load->view('community/_after_post', array('p' => $p, 'b' => $b, 'related' => $related, 'author_posts' => $author_posts)); ?>

<?php if (! $hidden) $this->load->view('community/_comments', array('p' => $p, 'comments' => $comments, 'owner' => $owner, 'me_id' => $me_id, 'reasons' => $reasons, 'draft' => $draft, 'csrf' => isset($csrf) ? $csrf : '', 'key' => $key, 'votes' => $votes)); ?>
<?php if (! $hidden) $this->load->view('partials/coupang_box'); ?>
<p class="row" style="margin-top:24px"><a class="btn ghost sm" href="<?= e(site_url('community/' . $key)) ?>">← 목록으로</a></p>
</div>

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
