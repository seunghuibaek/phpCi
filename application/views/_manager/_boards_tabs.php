<?php // 게시판 관리 상단 탭. $tab: settings | posts ?>
<div class="btn-row" style="margin:0 0 14px">
  <a class="btn sm <?= $tab === 'settings' ? '' : 'ghost' ?>" href="<?= mgr_url('boards') ?>">⚙️ 게시판 설정·공지</a>
  <a class="btn sm <?= $tab === 'posts' ? '' : 'ghost' ?>" href="<?= mgr_url('boards/posts') ?>">📝 글·댓글 관리</a>
</div>
