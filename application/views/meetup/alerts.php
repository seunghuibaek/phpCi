<div class="dh"><div><h1>모임 알림 설정</h1><p class="lead-p">관심 있는 지역·종류·키워드를 등록해 두면, 조건에 맞는 새 모임이 올라올 때 <a href="<?= e(site_url('notifications')) ?>">알림함</a>(상단 🔔)으로 알려 드려요.</p></div></div>
<?php $this->load->view('community/_tabs', array('active' => 'meetup')); ?>
<?php $this->load->view('meetup/_nav', array('active' => 'alerts')); ?>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<form class="card wform" method="post" action="<?= e(site_url('community/meetup/alerts/add')) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <h2>알림 만들기 <small><?= count($alerts) ?>/<?= (int) $max ?></small></h2>
  <div class="drow">
    <label class="fld"><span class="fld-t">지역 <small>(선택)</small></span>
      <select name="sido"><option value="">전체 지역</option><?php foreach ($sidos as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span class="fld-t">종류 <small>(선택)</small></span>
      <select name="tag"><option value="">모든 종류</option><?php foreach ($tags as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span class="fld-t">키워드 <small>(선택, 제목·소개에 들어간 단어)</small></span>
      <input type="text" name="keyword" maxlength="20" placeholder="예) 러닝, 보드게임"></label>
  </div>
  <p class="note">조건은 모두 맞아야 알려 드려요. (예: 수원 + 러닝)</p>
  <button class="btn sm" type="submit">알림 만들기</button>
</form>

<h2>내 알림</h2>
<?php if (! $alerts): ?><p class="empty">등록한 알림이 없어요.</p><?php else: ?>
<ul class="blist">
  <?php foreach ($alerts as $a): ?>
  <li>
    <span class="bl-title"><?= $a['sido'] !== '' ? '📍 ' . e($a['sido']) . ' ' : '' ?><?= $a['tag'] !== '' ? '<span class="ctag">' . e($a['tag']) . '</span> ' : '' ?><?= $a['keyword'] !== '' ? '“' . e($a['keyword']) . '” ' : '' ?></span>
    <form method="post" action="<?= e(site_url('community/meetup/alerts/delete/' . $a['id'])) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="linkbtn danger" type="submit">삭제</button></form>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
