<?php
// 게시판 글 에디터 (오늘 이야기 에디터와 같은 파일을 씀). 부모 폼에 board_editor_attrs() 를 붙여야 합니다.
// $html: 에디터에 이어 넣을 본문 HTML, $upload_ok: 사진 업로드 가능 여부
?>
<link rel="stylesheet" href="<?= asset('assets/js/lib/quill/quill.snow.css') ?>">
<?= diary_fonts_head(NULL, TRUE) ?>
<div id="draftBar" class="draft-bar" role="status" hidden></div>
<div class="fld">내용
  <?php $this->load->view('diary/_toolbar', array('upload_ok' => $upload_ok)); ?>
  <div id="editor" class="diary-editor"></div>
  <textarea name="body" id="bodyField" hidden><?= e($html) ?></textarea>
  <small>사진은 가로 1200px 이하로 줄여 WebP 로 저장돼요. 붙여넣기·끌어다 놓기도 됩니다. 욕설과 광고 링크·연락처는 저장할 때 *로 바뀌어요. <span id="editCount" class="ecount"></span></small>
  <small id="draftStatus" class="draft-status" aria-live="polite"></small>
  <p id="editMsg" class="msg" role="status" hidden></p>
</div>
<script src="<?= asset('assets/js/lib/quill/quill.js') ?>"></script>
<script src="<?= asset('assets/js/diary/emoji-picker.js') ?>"></script>
<script src="<?= asset('assets/js/diary/editor.js') ?>"></script>
