<?php if ($errors): ?><div class="alert err"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="post-form" id="post-form">
  <?= csrf_input($csrf) ?>
  <div class="editor-col">
    <label class="fld">제목<input type="text" name="title" id="f-title" value="<?= e($post['title']) ?>" maxlength="200" required placeholder="검색에 보이는 핵심 키워드를 앞쪽에"></label>
    <label class="fld">요약 (검색 결과·카드에 표시, 80~150자 권장)<textarea name="description" rows="2" maxlength="300"><?= e($post['description']) ?></textarea></label>

    <div class="fld">
      <div class="ed-head">
        <span>본문 (마크다운)</span>
        <div class="tabs"><button type="button" class="on" data-tab="write">작성</button><button type="button" data-tab="preview">미리보기</button></div>
      </div>
      <div class="md-bar" id="md-bar">
        <button type="button" data-md="h2" title="큰 제목">H2</button><button type="button" data-md="h3" title="작은 제목">H3</button>
        <button type="button" data-md="bold" title="굵게"><b>B</b></button><button type="button" data-md="link" title="링크">링크</button>
        <button type="button" data-md="quote" title="인용">❝</button><button type="button" data-md="ul" title="목록">• 목록</button>
        <button type="button" data-md="table" title="표">표</button><button type="button" data-md="hr" title="구분선">―</button>
        <button type="button" id="btn-img">🖼 이미지 넣기</button><input type="file" id="img-file" accept="image/*" hidden>
      </div>
      <textarea name="content" id="f-content" rows="26" class="mono" placeholder="## 첫 번째 소제목&#10;&#10;본문을 씁니다. 소제목(##, ###)은 자동으로 목차가 됩니다."><?= e($post['content']) ?></textarea>
      <div id="md-preview" class="prose preview" hidden></div>
      <p class="muted" id="upload-msg"></p>
    </div>
  </div>

  <aside class="side-col">
    <div class="panel">
      <h3>발행</h3>
      <label class="fld">상태
        <select name="status"><option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>임시저장 (비공개)</option><option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>공개</option></select>
      </label>
      <label class="fld">공개 일시 <small>(미래로 두면 그 시각부터 공개)</small><input type="datetime-local" name="published_at" value="<?= e(date('Y-m-d\TH:i', strtotime($post['published_at']))) ?>"></label>
      <div class="btn-row">
        <button class="btn" type="submit">저장</button>
        <?php if ($id): ?><a class="btn ghost" href="<?= site_url('stories/' . $post['slug']) ?>" target="_blank" rel="noopener">보기</a><?php endif; ?>
      </div>
    </div>
    <div class="panel">
      <h3>분류</h3>
      <label class="fld">카테고리
        <select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $post['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
      </label>
      <label class="fld">주소(슬러그) <small>영문 소문자·숫자·하이픈. 비우면 자동 생성</small><input type="text" name="slug" id="f-slug" value="<?= e($post['slug']) ?>" maxlength="100" pattern="[a-z0-9][a-z0-9\-]*" placeholder="gangneung-1night-2days"></label>
      <label class="fld">태그 <small>쉼표로 구분</small><input type="text" name="tags" value="<?= e($post['tags']) ?>" placeholder="강릉, 1박2일, 카페"></label>
    </div>
    <div class="panel">
      <h3>대표 이미지</h3>
      <div id="cover-prev" class="cover-prev"><?php if ($post['cover'] !== ''): ?><img src="<?= e(preg_match('#^https?://#', $post['cover']) ? $post['cover'] : base_url(ltrim($post['cover'], '/'))) ?>" alt="대표 이미지 미리보기"><?php endif; ?></div>
      <input type="hidden" name="cover" id="f-cover" value="<?= e($post['cover']) ?>">
      <div class="btn-row"><button type="button" class="btn sm ghost" id="btn-cover">이미지 올리기</button><button type="button" class="btn sm ghost" id="btn-cover-clear">제거</button><input type="file" id="cover-file" accept="image/*" hidden></div>
      <label class="fld">대체 텍스트<input type="text" name="cover_alt" value="<?= e($post['cover_alt']) ?>" maxlength="200"></label>
      <label class="fld">이미지 출처 <small>타인 사진이면 출처·이용 조건 표기</small><input type="text" name="image_credit" value="<?= e($post['image_credit']) ?>" maxlength="200" placeholder="사진 © 직접 촬영"></label>
    </div>
    <?php if ($id): ?><p class="muted">조회수 <?= number_format($post['views']) ?> · 작성 <?= e(substr($post['created_at'], 0, 16)) ?></p><?php endif; ?>
  </aside>
</form>
