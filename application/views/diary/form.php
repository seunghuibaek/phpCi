<link rel="stylesheet" href="<?= asset('assets/js/lib/quill/quill.snow.css') ?>">
<?= diary_fonts_head(NULL, TRUE) ?>
<p class="crumb"><a href="<?= site_url('diary') ?>">오늘 이야기</a> › <?= $d ? '수정' : '쓰기' ?></p>
<h1><?= $d ? '이야기 수정' : '오늘 이야기 쓰기' ?></h1>
<?php $this->load->view('member/_flash', array('flash_ok' => '', 'flash_err' => '', 'error' => $error)); ?>

<div id="draftBar" class="draft-bar" role="status" hidden></div>
<form id="diaryForm" class="stack wcard" method="post" action="<?= $d ? site_url('diary/edit/' . $d['id']) : site_url('diary/write') ?>"
      data-slot="<?= $slot > 0 ? (int) $slot : 'new' ?>" data-mid="<?= (int) $mid ?>" data-draft="<?= e(json_encode($draft, JSON_UNESCAPED_UNICODE)) ?>"
      data-diary-updated="<?= $d ? strtotime($d['updated_at']) * 1000 : 0 ?>" data-error="<?= $error !== '' ? '1' : '' ?>"
      data-draft-url="<?= e(site_url('diary/draft')) ?>" data-draft-delete-url="<?= e(site_url('diary/draft/delete')) ?>" data-ping-url="<?= e(site_url('diary/ping')) ?>" data-login-url="<?= e(site_url('login')) ?>"
      data-emoji-url="<?= e(asset('assets/js/diary/emoji-data.json')) ?>" data-fonts="<?= e(json_encode(diary_font_keys())) ?>" data-upload="<?= $upload_ok ? '1' : '0' ?>" data-upload-url="<?= e(site_url('diary/upload')) ?>" data-csrf="<?= e($csrf) ?>">
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <div class="drow">
    <label class="fld dfield-date">날짜
      <input type="date" name="diary_date" value="<?= e($v['date']) ?>" max="<?= e($today) ?>" min="2000-01-01" required>
    </label>
    <label class="fld dfield-title">제목
      <input type="text" name="title" value="<?= e($v['title']) ?>" maxlength="80" required placeholder="오늘의 한 줄 제목">
    </label>
  </div>

  <div class="fld">내용
    <?php $this->load->view('diary/_toolbar', array('upload_ok' => $upload_ok)); ?>
    <div id="editor" class="diary-editor"></div>
    <textarea name="body" id="bodyField" hidden><?= e($v['body']) ?></textarea>
    <small>사진은 가로 1200px 이하로 줄여 WebP 로 저장돼요. 붙여넣기·끌어다 놓기도 됩니다. 욕설과 광고 링크·연락처는 저장할 때 *로 바뀌어요.</small>
    <small id="draftStatus" class="draft-status" aria-live="polite"></small>
    <p id="editMsg" class="msg" role="status" hidden></p>
  </div>

  <div class="dcat" data-url="<?= e(site_url('diary/category')) ?>" data-max="<?= (int) Diary_model::CATEGORY_MAX ?>">
    <label class="fld dfield-cat"><span>카테고리 <small>(선택)</small></span>
      <select name="category_id" id="catSelect">
        <option value="">선택 안 함</option>
        <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>" <?= (int) $v['category'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <div class="fld dfield-newcat">
      <label for="catNew">새 카테고리 추가</label>
      <div class="dcat-add">
        <input type="text" id="catNew" name="new_category" value="<?= e($v['new_category']) ?>" maxlength="20" placeholder="예: 여행, 운동, 가족" autocomplete="off">
        <button type="button" class="btn ghost" id="catAddBtn">등록</button>
      </div>
    </div>
    <small id="catMsg" class="cat-msg" role="status" aria-live="polite">이름을 적고 <b>등록</b>을 누르면 왼쪽 목록에 추가되고 바로 선택돼요. 카테고리는 <?= (int) Diary_model::CATEGORY_MAX ?>개까지 만들 수 있어요.</small>
  </div>

  <fieldset class="dmood">
    <legend>오늘 기분 <small>(선택)</small></legend>
    <div class="dmood-row">
      <label class="dmood-opt"><input type="radio" name="mood" value="" <?= empty($v['mood']) ? 'checked' : '' ?>><span>선택 안 함</span></label>
      <?php foreach ($moods as $mk => $mo): ?>
        <label class="dmood-opt"><input type="radio" name="mood" value="<?= e($mk) ?>" <?= $v['mood'] === $mk ? 'checked' : '' ?>><span><b><?= $mo[0] ?></b> <?= e($mo[1]) ?></span></label>
      <?php endforeach; ?>
    </div>
    <small>저장하면 글 내용에서 여행·운동·가족 같은 주제를 자동으로 찾아 함께 보여 드려요. (서버 안에서만 처리하며 외부로 보내지 않아요)</small>
  </fieldset>

  <fieldset class="dvis">
    <legend>공개 범위</legend>
    <label class="chk"><input type="radio" name="visibility" value="private" <?= $v['visibility'] === 'private' ? 'checked' : '' ?>> <span><b>🔒 나만 보기</b> — 나만 볼 수 있어요.</span></label>
    <label class="chk"><input type="radio" name="visibility" value="public" <?= $v['visibility'] === 'public' ? 'checked' : '' ?>> <span><b>🌐 공개</b> — 공개 이야기 목록에 닉네임과 함께 보여요.</span></label>
  </fieldset>

  <div class="row dactions">
    <button class="btn" type="submit">저장</button>
    <a class="btn ghost" href="<?= $d ? site_url('diary/' . $d['id']) : site_url('diary/mine') ?>">취소</a>
  </div>
</form>

<script src="<?= asset('assets/js/lib/quill/quill.js') ?>"></script>
<script src="<?= asset('assets/js/diary/emoji-picker.js') ?>"></script>
<script src="<?= asset('assets/js/diary/editor.js') ?>"></script>
