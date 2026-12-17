<?php // 놀이터 게시판 공유 링크 (게시판이 꺼져 있으면 그리지 않음). JS(result-card.js bindShare)가 결과가 나오면 주소를 채우고 보여 줌
$CI =& get_instance(); $CI->load->model('board_model');
if ($CI->board_model->ready() && $CI->board_model->board('play')): ?>
<a class="btn ghost sm" id="share" href="#" hidden data-base="<?= e(site_url('community/play/write')) ?>" data-member="<?= ! empty($member) ? '1' : '0' ?>" data-login="<?= e(site_url('login')) ?>">💬 놀이터 게시판에 공유</a>
<?php endif; ?>
