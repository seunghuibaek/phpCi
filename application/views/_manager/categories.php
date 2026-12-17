<p class="muted">블로그 글은 카테고리별로 등록합니다. 기본 3개(축제·여행 / 사주·운세 / 영화)가 만들어져 있고, 이름과 설명은 바꿀 수 있습니다.</p>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>이름</th><th>주소</th><th>설명</th><th class="num">순서</th><th class="num">글</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($cats as $c): ?>
    <tr>
      <form method="post" action="<?= mgr_url('categories/save') ?>" id="cf<?= $c['id'] ?>"><?= csrf_input($csrf) ?><input type="hidden" name="id" value="<?= $c['id'] ?>"></form>
      <td><input form="cf<?= $c['id'] ?>" type="text" name="name" value="<?= e($c['name']) ?>" maxlength="50" required></td>
      <td><input form="cf<?= $c['id'] ?>" type="text" name="slug" value="<?= e($c['slug']) ?>" maxlength="40" required pattern="[a-z0-9][a-z0-9\-]*"></td>
      <td><input form="cf<?= $c['id'] ?>" type="text" name="description" value="<?= e($c['description']) ?>" maxlength="255"></td>
      <td class="num"><input form="cf<?= $c['id'] ?>" type="number" name="sort_order" value="<?= (int) $c['sort_order'] ?>" class="w60"></td>
      <td class="num"><a href="<?= mgr_url('posts?category=' . $c['id']) ?>"><?= (int) $c['total_count'] ?></a></td>
      <td class="row-actions">
        <button form="cf<?= $c['id'] ?>" class="btn sm">저장</button>
        <form method="post" action="<?= mgr_url('categories/delete/' . $c['id']) ?>" data-confirm="'<?= e($c['name']) ?>' 카테고리를 삭제할까요?"><?= csrf_input($csrf) ?><button class="linkbtn danger">삭제</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

<div class="panel">
  <h3>카테고리 추가</h3>
  <form method="post" action="<?= mgr_url('categories/save') ?>" class="inline-form">
    <?= csrf_input($csrf) ?>
    <input type="hidden" name="id" value="0">
    <label class="fld">이름<input type="text" name="name" maxlength="50" required></label>
    <label class="fld">주소 <small>영문 소문자</small><input type="text" name="slug" maxlength="40" required pattern="[a-z0-9][a-z0-9\-]*"></label>
    <label class="fld grow">설명<input type="text" name="description" maxlength="255"></label>
    <input type="hidden" name="sort_order" value="99">
    <button class="btn" type="submit">추가</button>
  </form>
</div>
