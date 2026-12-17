<?php // 이야기·게시판 에디터 공용 도구 모음. $upload_ok: 사진 버튼 표시 여부 ?>
<div id="toolbar" role="toolbar" aria-label="글 서식">
  <span class="ql-formats">
    <select class="ql-font" title="글꼴"><option selected></option><?php foreach (diary_font_keys() as $fk): ?><option value="<?= e($fk) ?>"></option><?php endforeach; ?></select>
    <select class="ql-header" title="제목 크기"><option value="2"></option><option value="3"></option><option selected></option></select>
  </span>
  <span class="ql-formats">
    <button class="ql-bold" type="button" title="굵게"></button>
    <button class="ql-italic" type="button" title="기울임"></button>
    <button class="ql-underline" type="button" title="밑줄"></button>
    <button class="ql-strike" type="button" title="취소선"></button>
  </span>
  <span class="ql-formats">
    <select class="ql-color" title="글자 색"></select>
    <select class="ql-background" title="배경 색"></select>
  </span>
  <span class="ql-formats">
    <button class="ql-list" value="ordered" type="button" title="번호 목록"></button>
    <button class="ql-list" value="bullet" type="button" title="글머리 목록"></button>
    <button class="ql-indent" value="-1" type="button" title="내어쓰기"></button>
    <button class="ql-indent" value="+1" type="button" title="들여쓰기"></button>
  </span>
  <span class="ql-formats"><select class="ql-align" title="정렬"></select></span>
  <span class="ql-formats">
    <button class="ql-blockquote" type="button" title="인용"></button>
    <button class="ql-code-block" type="button" title="코드"></button>
    <button class="ql-link" type="button" title="링크"></button>
    <button class="ql-emoji" type="button" title="이모티콘" aria-label="이모티콘">😊</button>
    <button class="ql-ytvideo" type="button" title="유튜브 영상 넣기 (주소나 퍼가기 코드를 붙여 넣어도 돼요)" aria-label="유튜브 영상 넣기"><svg viewBox="0 0 20 14" width="20" height="14" aria-hidden="true" focusable="false"><rect width="20" height="14" rx="4" fill="#f00"/><path d="M8 4l5 3-5 3z" fill="#fff"/></svg><span>영상</span></button>
    <?php if ($upload_ok): ?><button class="ql-image" type="button" title="사진 넣기"></button><?php endif; ?>
    <button class="ql-clean" type="button" title="서식 지우기"></button>
  </span>
</div>
