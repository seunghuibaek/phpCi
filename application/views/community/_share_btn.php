<?php
// 게임 화면 아래 '내 기록 공유' 버튼. $slug: 게임 주소(예: puzzle/sudoku). 놀이터 게시판이 꺼져 있거나 기록을 저장하지 않는 게임이면 그리지 않음
$CI =& get_instance();
$CI->load->model('board_model');
$CI->load->library('game_records');
if ($CI->board_model->ready() && $CI->board_model->board('play') && $CI->game_records->has_url($slug)):
    $su = 'community/play/share?game=' . rawurlencode($slug);
    $href = ! empty($member) ? site_url($su) : site_url('login?next=' . rawurlencode('/' . $su));
?>
<p class="sharebar" id="play-sharebar" data-share-href="<?= e($href) ?>" data-member="<?= ! empty($member) ? '1' : '0' ?>"><a class="btn ghost sm" href="<?= e($href) ?>">🏆 내 기록을 놀이터 게시판에 공유</a> <small>마이페이지에 저장된 기록으로 글을 미리 써 드려요</small></p>
<?php endif; ?>
