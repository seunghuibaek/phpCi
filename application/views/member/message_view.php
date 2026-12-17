<?php // 쪽지 읽기. $m, $mine(내가 보냄), $other(상대 번호, 0=운영자), $other_active, $is_blocked, $csrf
$name = $mine ? (string) $m['receiver_nick'] : ((int) $m['sender_id'] === 0 ? '운영자' : (string) $m['sender_nick']); ?>
<p class="crumb"><a href="<?= e(site_url($mine ? 'messages/sent' : 'messages')) ?>">✉️ <?= $mine ? '보낸 쪽지' : '받은 쪽지' ?></a></p>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>
<article class="card">
  <p class="dmeta"><span><?= $mine ? '받는 사람' : '보낸 사람' ?> <b><?= e($name) ?></b></span> <span><?= e(substr($m['created_at'], 0, 16)) ?></span><?php if ($mine): ?> <span><?= $m['read_at'] === NULL ? '안 읽음' : '읽음 ' . e(substr($m['read_at'], 0, 16)) ?></span><?php endif; ?></p>
  <p style="overflow-wrap:anywhere"><?= nl2br(e($m['body'])) ?></p>
</article>
<div class="row" style="margin-top:16px">
  <?php if ($other_active && ! $is_blocked): ?><a class="btn sm" href="<?= e(site_url('messages/write?to=' . $other)) ?>"><?= $mine ? '또 보내기' : '답장' ?></a><?php endif; ?>
  <form method="post" action="<?= e(site_url('messages/delete/' . $m['id'])) ?>" data-confirm="이 쪽지를 내 쪽지함에서 삭제할까요?">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn ghost sm" type="submit">삭제</button>
  </form>
  <?php if ($other_active && ! $is_blocked): ?>
  <form method="post" action="<?= e(site_url('messages/block')) ?>" data-confirm="이 회원을 차단할까요? 이 회원이 보내는 쪽지를 더 이상 받지 않아요.">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="member_id" value="<?= (int) $other ?>"><button class="btn ghost sm danger-text" type="submit">차단</button>
  </form>
  <?php elseif ($is_blocked): ?><span class="note">차단한 회원이에요.</span><?php endif; ?>
</div>
<?php if (! $mine && $other === 0): ?><p class="note">운영자 쪽지에는 답장할 수 없어요. 궁금한 점은 <a href="<?= e(site_url('contact')) ?>">문의 안내</a>를 이용해 주세요.</p><?php endif; ?>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
