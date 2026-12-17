<?php
$key = $b['board_key'];
$action = $p ? 'community/edit/' . $p['id'] : 'community/' . $key . '/write';
$cancel = $p ? 'community/' . $key . '/' . $p['id'] : 'community/' . $key;
?>
<p class="crumb"><a href="<?= e(site_url('community')) ?>">커뮤니티</a> › <a href="<?= e(site_url('community/' . $key)) ?>"><?= e($b['name']) ?></a> › <?= $p ? '글 수정' : '글쓰기' ?></p>
<h1><?= $p ? '글 수정' : '글쓰기' ?> <small><?= e($b['name']) ?></small></h1>
<?php $this->load->view('member/_flash', array('flash_ok' => '', 'flash_err' => '', 'error' => $error)); ?>
<?php $this->load->view('community/_rules'); ?>
<?php if ($key === 'humor' && ! $p): ?><p class="note">사진·움짤(GIF, 3MB 이하)은 사진 버튼으로 올리고, 영상은 유튜브 주소를 한 줄에 붙여 넣으면 플레이어로 보여요. 남의 저작물은 출처를 함께 적어 주세요.</p><?php endif; ?>
<?php if ($key === 'meetup' && ! $p): ?><p class="note">연락처(전화번호·메신저 ID)는 자동으로 가려져요. 약속은 댓글로 조율해 주세요.</p><?php endif; ?>
<form method="post" action="<?= e(site_url($action)) ?>" class="stack wcard"<?= $editor ? board_editor_attrs($ectx, $csrf, $max_body, '내용을 입력하세요', $error !== '') : '' ?>>
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <?php if (! empty($share_card)): ?><script type="application/json" id="shareCard"><?= json_encode($share_card, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
  <?php if ($ref && ! $p): ?><input type="hidden" name="ref" value="<?= e($ref['type'] . ':' . $ref['id']) ?>"><?php endif; ?>
  <?php if ($ref): ?><p class="refbox"><?= in_array($ref['type'], array('show', 'movie', 'place', 'festival'), TRUE) ? '후기 대상' : '공유하는 결과' ?> <b><?= e($ref['title']) ?></b> <small><?= e(Board_model::ref_label($ref['type'])) ?></small><?php if (! empty($share_note)): ?><br><small><?= e($share_note) ?></small><?php endif; ?></p><?php endif; ?>
  <?php if ($tags): ?>
  <label class="fld">말머리
    <select name="tag" required>
      <option value="">선택하세요</option>
      <?php foreach ($tags as $t): ?><option value="<?= e($t) ?>" <?= $v['tag'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
  </label>
  <?php endif; ?>
  <?php if ($b['use_rating']): ?>
  <label class="fld"><span class="fld-t">별점 <small>(선택)</small></span>
    <select name="rating">
      <option value="0">선택 안 함</option>
      <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int) $v['rating'] === $i ? 'selected' : '' ?>><?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?> (<?= $i ?>점)</option><?php endfor; ?>
    </select>
  </label>
  <?php endif; ?>
  <?php if (! $short): ?>
  <label class="fld">제목
    <input type="text" name="title" value="<?= e($v['title']) ?>" maxlength="<?= (int) $max_title ?>" required<?= $ref && ! $p ? '' : ' autofocus' ?>>
  </label>
  <?php endif; ?>
  <?php if ($editor): $this->load->view('community/_editor', array('html' => $v['body'], 'upload_ok' => $ectx['upload_ok'])); else: ?>
  <label class="fld">내용
    <textarea name="body" rows="<?= $short ? 3 : 14 ?>" maxlength="<?= (int) $max_body ?>" required placeholder="자유롭게 써 주세요"><?= e($v['body']) ?></textarea>
    <small>욕설과 광고 링크·연락처는 *로 바뀌어 저장돼요. 최대 <?= number_format($max_body) ?>자.</small>
  </label>
  <?php endif; ?>
  <div class="row">
    <button class="btn" type="submit"><?= $p ? '수정하기' : '등록하기' ?></button>
    <a class="btn ghost" href="<?= e(site_url($cancel)) ?>">취소</a>
  </div>
</form>
