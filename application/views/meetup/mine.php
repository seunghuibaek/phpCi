<div class="dh"><div><h1>내 모임</h1><p class="lead-p">내가 연 모임과 신청·참여한 모임을 한눈에 봐요.</p></div>
  <a class="btn" href="<?= e(site_url('community/meetup/write')) ?>">✍️ 모임 만들기</a></div>
<?php $this->load->view('community/_tabs', array('active' => 'meetup')); ?>
<?php $this->load->view('meetup/_nav', array('active' => 'mine')); ?>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<h2>내가 연 모임 <small><?= count($mine['hosted']) ?></small></h2>
<?php if (! $mine['hosted']): ?><p class="empty">아직 연 모임이 없어요.</p><?php else: ?>
<ul class="mlist"><?php foreach ($mine['hosted'] as $r) $this->load->view('meetup/_row', array('r' => $r, 'extra' => (int) $r['pending_cnt'] > 0 ? '승인 대기 ' . (int) $r['pending_cnt'] . '명' : '내가 연 모임')); ?></ul>
<?php endif; ?>

<h2>신청·참여한 모임 <small><?= count($mine['applied']) ?></small></h2>
<?php if (! $mine['applied']): ?><p class="empty">신청한 모임이 없어요. <a href="<?= e(site_url('community/meetup')) ?>">모임 찾기</a></p><?php else: ?>
<ul class="mlist"><?php foreach ($mine['applied'] as $r) $this->load->view('meetup/_row', array('r' => $r, 'extra' => array('joined' => '참여 확정', 'pending' => '승인 대기중', 'rejected' => '신청이 받아들여지지 않았어요')[$r['my_status']])); ?></ul>
<?php endif; ?>
