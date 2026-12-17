<?= diary_fonts_head(Board_model::display_body($p)) ?>
<?php
$key = 'meetup';
$cap = (int) $m['capacity'];
$loc = trim($m['sido'] . ' ' . $m['gu']);
$rows = array(
    array('📍 지역', $loc . ($m['place'] !== '' ? ' · ' . $m['place'] : '')),
    array('🗓 일시', Meetup_model::when_text($m['meet_at'])),
    array('🎯 대상', Meetup_model::target_text($m)),
    array('💰 예상 회비', Meetup_model::fee_text($m['fee'])),
    array('✋ 참여 방식', $m['join_mode'] === 'approval' ? '방장 승인 후 참여' : '선착순 바로 참여'),
);
$can_apply = $state === 'open' && ! $owner && ! in_array($my_status, array('joined', 'pending', 'rejected'), TRUE);
?>
<p class="crumb"><a href="<?= e(site_url('community')) ?>">커뮤니티</a> › <a href="<?= e(site_url('community/meetup')) ?>"><?= e($b['name']) ?></a></p>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>
<?php if ($hidden): ?>
  <p class="msg" role="alert">이 글은 신고가 접수되었거나 운영 정책에 따라 <b>숨김 처리</b>되어 다른 회원에게는 보이지 않아요. 작성자인 나에게만 보입니다.</p>
<?php endif; ?>

<article class="diary">
  <header>
    <p class="mbadges"><?php foreach ($badges as $bd): ?><span class="mb <?= e($bd[0]) ?>" data-badge><?= e($bd[1]) ?></span><?php endforeach; ?></p>
    <h1><?= $p['tag'] !== NULL ? '<span class="ctag">' . e($p['tag']) . '</span> ' : '' ?><?= e($p['title']) ?></h1>
    <?php if (in_array($p['ref_type'], array('place', 'festival'), TRUE) && $p['ref_title']): ?><p><a class="pill" href="<?= e(site_url(Board_model::ref_url($p['ref_type'], $p['ref_id']))) ?>"><?= Board_model::ref_icon($p['ref_type']) ?> <?= e($p['ref_title']) ?> <?= $p['ref_type'] === 'festival' ? '축제' : '여행지' ?> 보기</a></p><?php endif; ?>
    <p class="dmeta"><span>방장 <?= e($p['nickname']) ?></span><span><?= e(substr($p['created_at'], 0, 16)) ?><?= $p['updated_at'] !== $p['created_at'] ? ' (수정됨)' : '' ?></span><span>조회 <?= (int) $p['views'] ?></span></p>
  </header>

  <div class="msummary card" id="msummary" data-status-url="<?= e(site_url('community/meetup/status/' . $p['id'])) ?>">
    <dl class="mfacts">
      <?php foreach ($rows as $r): ?><div><dt><?= e($r[0]) ?></dt><dd><?= e($r[1]) ?></dd></div><?php endforeach; ?>
      <div><dt>👥 참여 인원</dt><dd><b id="mcount"><?= (int) $joined ?>/<?= $cap ?>명</b></dd></div>
    </dl>
    <?php if ($m['question'] !== '' && ($can_apply || $owner)): ?><p class="mq">❓ 방장의 질문: <b><?= e($m['question']) ?></b></p><?php endif; ?>

    <div class="mactions" id="mactions">
      <?php if ($owner): ?>
        <span class="mstate">내가 연 모임이에요.</span>
        <a class="btn ghost sm" href="<?= e(site_url('community/meetup/edit/' . $p['id'])) ?>">수정</a>
        <form method="post" action="<?= e(site_url('community/meetup/close/' . $p['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="do" value="<?= (int) $m['closed'] ? 'open' : 'close' ?>"><button class="btn ghost sm" type="submit"><?= (int) $m['closed'] ? '모집 다시 열기' : '모집 마감하기' ?></button></form>
        <form method="post" action="<?= e(site_url('community/post/delete/' . $p['id'])) ?>" data-confirm="이 모임을 삭제할까요? 신청자에게 알림이 가고 되돌릴 수 없어요."><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn ghost sm danger-text" type="submit">삭제</button></form>
      <?php elseif (! $me_id): ?>
        <?php if ($state === 'open'): ?><a class="btn" id="mapply" href="<?= e(site_url('login?next=' . rawurlencode('/community/meetup/' . $p['id']))) ?>">로그인하고 참여 신청하기</a>
        <?php else: ?><button class="btn" type="button" id="mapply" disabled><?= $state === 'full' ? '정원 마감' : '모집 마감' ?></button><?php endif; ?>
      <?php elseif ($my_status === 'joined'): ?>
        <span class="mstate ok">✅ 참여가 확정됐어요</span>
        <form method="post" action="<?= e(site_url('community/meetup/cancel/' . $p['id'])) ?>" data-confirm="참여를 취소할까요?"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn ghost sm" type="submit">참여 취소</button></form>
      <?php elseif ($my_status === 'pending'): ?>
        <span class="mstate">⏳ 방장의 승인을 기다리는 중이에요</span>
        <form method="post" action="<?= e(site_url('community/meetup/cancel/' . $p['id'])) ?>" data-confirm="신청을 취소할까요?"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn ghost sm" type="submit">신청 취소</button></form>
      <?php elseif ($my_status === 'rejected'): ?>
        <span class="mstate">이번 모임은 참여가 어려워요.</span>
      <?php elseif ($can_apply): ?>
        <?php if ($m['question'] !== ''): ?>
          <button class="btn" type="button" id="mapply" onclick="document.getElementById('mdlg').showModal()">참여 신청하기</button>
        <?php else: ?>
          <form method="post" action="<?= e(site_url('community/meetup/join/' . $p['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn" type="submit" id="mapply">참여 신청하기</button></form>
        <?php endif; ?>
      <?php else: ?>
        <button class="btn" type="button" id="mapply" disabled><?= $state === 'full' ? '정원 마감' : '모집 마감' ?></button>
      <?php endif; ?>
      <a class="btn ghost sm" href="<?= e(site_url('community/meetup/ics/' . $p['id'])) ?>">📅 캘린더에 추가</a>
    </div>

    <?php if ($m['contact'] !== ''): ?>
    <div class="mcontact">
      <?php if ($can_contact):
          $c = $m['contact'];
          $is_link = preg_match('#^https://#i', $c);
      ?>
        <b>💬 오픈채팅·연락처</b>
        <?php if ($is_link): ?><a class="btn sm" href="<?= e($c) ?>" target="_blank" rel="noopener noreferrer nofollow">오픈채팅방 입장하기</a><?php else: ?><span><?= e($c) ?></span><?php endif; ?>
      <?php else: ?>
        <b>💬 오픈채팅·연락처</b> <span class="muted">********</span> <small>참여가 확정되면 이곳에 공개돼요.</small>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($names): ?><p class="mnames">참여자 <?= e(implode(', ', $names)) ?></p><?php endif; ?>
  </div>

  <div class="prose post-body diary-body"><?= Board_model::display_body($p) ?></div>
  <?php if (! $owner && ! $hidden && $me_id && (int) $p['member_id'] !== 0): ?>
  <div class="dactions-report"><?php $this->load->view('diary/_report', array('type' => 'bpost', 'tid' => $p['id'], 'csrf' => $csrf, 'reasons' => $reasons, 'action' => 'community/report')); ?></div>
  <?php endif; ?>
</article>

<?php if ($owner): ?>
<section class="card mapplicants">
  <h2>신청자 <small><?= count($applicants) ?>명</small></h2>
  <?php if (! $applicants): ?><p class="muted">아직 신청한 사람이 없어요.</p><?php else: ?>
  <ul class="applist">
    <?php foreach ($applicants as $a): ?>
    <li>
      <div><b><?= e($a['nickname']) ?></b>
        <span class="mb <?= $a['status'] === 'joined' ? 'ok' : ($a['status'] === 'pending' ? 'hot' : 'off') ?>"><?= $a['status'] === 'joined' ? '참여 확정' : ($a['status'] === 'pending' ? '승인 대기' : '거절') ?></span>
        <small class="muted"><?= e(substr($a['created_at'], 0, 16)) ?></small>
        <?php if ($a['note'] !== ''): ?><br><span class="anote">“<?= e($a['note']) ?>”</span><?php endif; ?></div>
      <?php if ($a['status'] === 'pending'): ?>
      <div class="row">
        <form method="post" action="<?= e(site_url('community/meetup/decide/' . $p['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="member_id" value="<?= (int) $a['member_id'] ?>"><input type="hidden" name="do" value="accept"><button class="btn sm" type="submit">수락</button></form>
        <form method="post" action="<?= e(site_url('community/meetup/decide/' . $p['id'])) ?>" data-confirm="이 신청을 거절할까요?"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="member_id" value="<?= (int) $a['member_id'] ?>"><input type="hidden" name="do" value="reject"><button class="btn sm ghost" type="submit">거절</button></form>
      </div>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($can_apply && $m['question'] !== ''): ?>
<dialog id="mdlg" class="mdlg">
  <form method="post" action="<?= e(site_url('community/meetup/join/' . $p['id'])) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <h2>참여 신청</h2>
    <p class="muted">모집 대상: <?= e(Meetup_model::target_text($m)) ?> · 해당하시는 분만 신청해 주세요.</p>
    <label class="fld">❓ <?= e($m['question']) ?>
      <textarea name="note" rows="3" maxlength="200" required placeholder="짧게 답해 주세요 (200자)"></textarea></label>
    <div class="row"><button class="btn" type="submit"><?= $m['join_mode'] === 'approval' ? '신청 보내기' : '신청하고 바로 참여' ?></button>
      <button class="btn ghost" type="button" onclick="document.getElementById('mdlg').close()">닫기</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if (! $hidden) $this->load->view('community/_comments', array('p' => $p, 'comments' => $comments, 'owner' => $owner, 'me_id' => $me_id, 'reasons' => $reasons, 'draft' => $draft, 'csrf' => isset($csrf) ? $csrf : '', 'key' => $key, 'votes' => $votes)); ?>
<?php if (! $hidden) $this->load->view('partials/coupang_box'); ?>
<p class="row" style="margin-top:24px"><a class="btn ghost sm" href="<?= e(site_url('community/meetup')) ?>">← 모임 목록</a></p>

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
// 인원·마감 상태를 20초마다 새로 확인 (신청 버튼이 정원 마감이면 바로 비활성화)
(function () {
  var box = document.getElementById('msummary'); if (!box || !window.fetch) return;
  var url = box.getAttribute('data-status-url'), cnt = document.getElementById('mcount'), btn = document.getElementById('mapply');
  function tick() {
    if (document.hidden) return;
    fetch(url, {headers: {'X-Requested-With': 'fetch'}}).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
      if (!d) return;
      cnt.textContent = d.joined + '/' + d.capacity + '명';
      if (btn && btn.tagName === 'BUTTON' && d.state !== 'open') { btn.disabled = true; btn.textContent = d.state === 'full' ? '정원 마감' : '모집 마감'; }
    }).catch(function () {});
  }
  setInterval(tick, 20000);
})();
</script>
