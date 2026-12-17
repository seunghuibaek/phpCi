<?php
// 오늘의 운세 화면 아래 "운세 한마디 남기기" → 운세·사주 이야기 게시판 글쓰기(오늘 일진·한마디를 미리 채움)
// $fkey: today | 띠 슬러그, $fname: 화면 제목. 운세·사주 게시판이 꺼져 있으면 그리지 않음
$CI =& get_instance();
$CI->load->model('board_model');
if ($CI->board_model->ready() && $CI->board_model->board('fortune')):
?>
<form class="ftalk card" method="get" action="<?= site_url('community/fortune/write') ?>">
  <input type="hidden" name="share" value="fortune:<?= e($fkey) ?>">
  <label for="ftalk-c"><b>💬 오늘 운세, 어떠셨어요?</b> <small class="muted">한 줄 남기면 오늘 일진과 함께 운세·사주 이야기 게시판에 글이 준비돼요.</small></label>
  <div class="ftalk-row">
    <input id="ftalk-c" type="text" name="n" maxlength="100" placeholder="예: 금전운 대박이라는데 로또 사러 갈까요?">
    <button class="btn sm" type="submit">한마디 남기기</button>
  </div>
  <?php if (empty($member)): ?><small class="muted">글쓰기는 회원만 할 수 있어요. 누르면 로그인 뒤 이어서 쓸 수 있어요.</small><?php endif; ?>
</form>
<?php endif; ?>
