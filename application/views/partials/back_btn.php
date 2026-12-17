<?php
// 상세 페이지 맨 위 "← 이전으로" 버튼. $back_href: 돌아갈 곳이 없을 때(주소를 바로 열었거나 외부에서 들어옴) 이동할 목록 주소
// 같은 사이트에서 넘어왔으면 브라우저의 이전 화면으로(스크롤 위치도 그대로), 아니면 이 주소로 감 (assets/js/back-btn.js)
if (empty($back_href)) return;
?>
<a class="backbtn" href="<?= e($back_href) ?>" data-back><span aria-hidden="true">←</span> 이전으로</a>
<script src="<?= asset('assets/js/back-btn.js') ?>" defer></script>
