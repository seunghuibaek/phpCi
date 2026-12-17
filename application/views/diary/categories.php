<div class="dmain dcatmgr">
<p class="crumb"><a href="<?= e(site_url('diary')) ?>">오늘 이야기</a> › <a href="<?= e(site_url('diary/mine')) ?>">내 이야기</a> › 카테고리 관리</p>
<div class="dh">
  <div>
    <h1>카테고리 관리</h1>
    <p class="lead-p">이름을 바꾸거나 없앨 수 있어요. 카테고리를 없애도 이야기는 지워지지 않고 <b>카테고리 없음</b>으로 남습니다. (<?= count($cats) ?>/<?= (int) $max ?>개)</p>
  </div>
  <a class="btn ghost" href="<?= e(site_url('diary/mine')) ?>">내 이야기로</a>
</div>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<?php if (! $cats): ?>
  <p class="smut">아직 카테고리가 없어요. 이야기를 쓸 때 만들 수 있어요.</p>
<?php else: ?>
<ul class="catmgr-list">
  <?php foreach ($cats as $c): ?>
  <li class="catmgr-item card">
    <form class="catmgr-rename" method="post" action="<?= e(site_url('diary/categories/rename/' . $c['id'])) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <label class="catmgr-name">
        <span class="sr-only">카테고리 이름</span>
        <input type="text" name="name" value="<?= e($c['name']) ?>" maxlength="<?= (int) $name_max ?>" required>
      </label>
      <button class="btn sm" type="submit">이름 바꾸기</button>
    </form>
    <span class="catmgr-n"><a href="<?= e(site_url('diary/mine?c=' . (int) $c['id'])) ?>">이야기 <?= (int) $c['cnt'] ?>편</a></span>
    <form method="post" action="<?= e(site_url('diary/categories/delete/' . $c['id'])) ?>" data-confirm="카테고리 「<?= e($c['name']) ?>」을(를) 삭제할까요? 이야기 <?= (int) $c['cnt'] ?>편은 지워지지 않고 카테고리 없음으로 바뀌어요.">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <button class="btn ghost sm danger-text" type="submit">삭제</button>
    </form>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
</div>

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
