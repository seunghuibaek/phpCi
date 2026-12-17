<p class="muted">공개 사이트의 ‘소개’와 ‘개인정보처리방침’ 내용입니다. HTML로 작성합니다. 애드센스 승인을 위해 운영자, 데이터 출처, 쿠키·광고 안내, 문의처를 꼭 채워 주세요.</p>
<?php foreach ($pages as $p): ?>
<form method="post" action="<?= mgr_url('site_pages/save') ?>" class="panel stack">
  <?= csrf_input($csrf) ?><input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
  <h2><?= e($p['title']) ?> <small><a href="<?= site_url($p['slug']) ?>" target="_blank" rel="noopener">/<?= e($p['slug']) ?> ↗</a></small></h2>
  <textarea name="content" rows="12" class="mono"><?= e($p['content']) ?></textarea>
  <div class="btn-row"><button class="btn" type="submit">저장</button><span class="muted">마지막 수정 <?= e(substr($p['updated_at'], 0, 16)) ?></span></div>
</form>
<?php endforeach; ?>
