<?php
// 전체 공지: 공지 게시판(notice)에서 상단 고정한 글을 모든 게시판 목록 위에 보여 줌 (Board_model::global_notices)
$CI =& get_instance();
$CI->load->model('board_model');
$gn = $CI->board_model->ready() ? $CI->board_model->global_notices(3) : array();
if (! $gn) return;
?>
<ul class="gnotice" aria-label="전체 공지">
  <?php foreach ($gn as $n): ?>
    <li><a href="<?= e(site_url('community/notice/' . $n['id'])) ?>"><span class="pbdg notice">공지</span><b><?= e($n['title']) ?></b><small><?= e(substr($n['created_at'], 0, 10)) ?></small></a></li>
  <?php endforeach; ?>
</ul>
