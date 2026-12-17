<?php
// 공유 버튼 자리 (assets/js/share.js 가 버튼을 그림). 변수는 모두 선택:
//   $share_url   공유할 주소 (기본: 지금 주소)   $share_title  제목 (기본: 페이지 제목)
//   $share_text  X 등에 붙일 한 줄 설명            $share_label  위에 보일 문구 (기본: "친구에게 공유하기")
$u = isset($share_url) && $share_url !== '' ? $share_url : current_url();
?>
<div class="share-bar" data-share-bar data-url="<?= e($u) ?>"<?= ! empty($share_title) ? ' data-title="' . e($share_title) . '"' : '' ?><?= ! empty($share_text) ? ' data-text="' . e($share_text) . '"' : '' ?><?= isset($share_label) ? ' data-label="' . e($share_label) . '"' : '' ?>></div>
