<div class="dh"><div><h1>모임 요청</h1><p class="lead-p">원하는 모임이 없다면 먼저 손을 들어 보세요. 비슷한 요청이 <?= (int) $min ?>명 모이면 모두에게 알림이 가고, 누구든 그 요청으로 모임을 열 수 있어요.</p></div></div>
<?php $this->load->view('community/_tabs', array('active' => 'meetup')); ?>
<?php $this->load->view('meetup/_nav', array('active' => 'wish')); ?>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<?php if ($me_id): ?>
<form class="card wform" method="post" action="<?= e(site_url('community/meetup/wish/add')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <h2>모임 요청하기</h2>
  <label class="fld">어떤 모임을 원하세요?
    <input type="text" name="wish_text" maxlength="100" required placeholder="예) 이번 주 토요일 홍대 근처에서 보드게임 하실 분"></label>
  <div class="drow">
    <label class="fld">지역
      <select name="sido" required><option value="">선택</option><?php foreach ($sidos as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span class="fld-t">종류 <small>(선택)</small></span>
      <select name="tag"><option value="">선택 안 함</option><?php foreach ($tags as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span class="fld-t">희망 시기 <small>(선택)</small></span>
      <input type="text" name="when_text" maxlength="30" placeholder="예) 이번 주 토요일"></label>
  </div>
  <button class="btn sm" type="submit">요청 올리기</button>
</form>
<?php else: ?>
<p class="dc-login card">모임 요청은 회원만 할 수 있어요. <a href="<?= e(site_url('login?next=' . rawurlencode('/community/meetup/wish'))) ?>">로그인</a> 또는 <a href="<?= e(site_url('join')) ?>">회원가입</a></p>
<?php endif; ?>

<h2>요청 목록 <small><?= count($wishes) ?></small></h2>
<?php if (! $wishes): ?><p class="empty">아직 요청이 없어요. 첫 요청을 올려 보세요.</p><?php else: ?>
<ul class="mlist wishlist">
  <?php foreach ($wishes as $w): $hot = (int) $w['supporters'] >= $min; $mineW = $me_id && (int) $w['member_id'] === $me_id; ?>
  <li class="mrow <?= $hot ? 'hotwish' : '' ?>">
    <div class="mrow-link">
      <span class="mbadges"><span class="mb <?= $hot ? 'hot' : 'ok' ?>">🙌 <?= (int) $w['supporters'] ?>명 원해요<?= $hot ? ' · 모임 열어 보세요' : '' ?></span></span>
      <b class="mtitle"><?= $w['tag'] !== '' ? '<span class="ctag">' . e($w['tag']) . '</span> ' : '' ?><?= e($w['wish_text']) ?></b>
      <span class="mmeta"><span>📍 <?= e($w['sido']) ?></span><?php if ($w['when_text'] !== ''): ?><span>🗓 <?= e($w['when_text']) ?></span><?php endif; ?><span><?= e($w['nickname']) ?> · <?= e(substr($w['created_at'], 0, 10)) ?></span></span>
      <?php if ($me_id): ?>
      <span class="row wactions">
        <?php if (! $supported[$w['id']]): ?>
          <form method="post" action="<?= e(site_url('community/meetup/wish/join/' . $w['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn sm" type="submit">🙌 나도 원해요</button></form>
        <?php else: ?><span class="muted">참여 중</span><?php endif; ?>
        <a class="btn sm ghost" href="<?= e(site_url('community/meetup/write?wish=' . $w['id'])) ?>">이 요청으로 모임 열기</a>
        <?php if ($mineW): ?><form method="post" action="<?= e(site_url('community/meetup/wish/delete/' . $w['id'])) ?>" data-confirm="요청을 삭제할까요?"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="linkbtn danger" type="submit">삭제</button></form><?php endif; ?>
      </span>
      <?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
