<div class="toolbar">
  <form method="get" class="filters">
    <select name="category"><option value="">전체 카테고리</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $filter['category'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
    <select name="status"><option value="">전체 상태</option><option value="published" <?= $filter['status'] === 'published' ? 'selected' : '' ?>>공개</option><option value="draft" <?= $filter['status'] === 'draft' ? 'selected' : '' ?>>임시저장</option></select>
    <input type="search" name="q" value="<?= e($filter['q']) ?>" placeholder="제목·본문 검색">
    <button class="btn sm ghost" type="submit">검색</button>
  </form>
  <a class="btn" href="<?= mgr_url('posts/create') ?>">+ 새 글 쓰기</a>
</div>
<p class="muted">총 <?= number_format($total) ?>건</p>
<?php if (! $posts): ?>
  <div class="panel empty">글이 없습니다. <a href="<?= mgr_url('posts/create') ?>">첫 글을 써 보세요.</a></div>
<?php else: ?>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>제목</th><th>카테고리</th><th>상태</th><th>공개일</th><th class="num">조회</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($posts as $p): ?>
    <tr>
      <td><a href="<?= mgr_url('posts/edit/' . $p['id']) ?>"><b><?= e($p['title']) ?></b></a><div class="muted slug">/stories/<?= e($p['slug']) ?></div></td>
      <td><?= e($p['category_name']) ?></td>
      <td><span class="pill <?= $p['status'] === 'published' ? 'ok' : 'draft' ?>"><?= $p['status'] === 'published' ? ($p['published_at'] > date('Y-m-d H:i:s') ? '예약' : '공개') : '임시저장' ?></span></td>
      <td><?= e(substr($p['published_at'], 0, 16)) ?></td>
      <td class="num"><?= number_format($p['views']) ?></td>
      <td class="row-actions">
        <a href="<?= site_url('stories/' . $p['slug']) ?>" target="_blank" rel="noopener">보기</a>
        <form method="post" action="<?= mgr_url('posts/toggle/' . $p['id']) ?>"><?= csrf_input($csrf) ?><button class="linkbtn"><?= $p['status'] === 'published' ? '비공개' : '공개' ?></button></form>
        <form method="post" action="<?= mgr_url('posts/delete/' . $p['id']) ?>" data-confirm="'<?= e($p['title']) ?>' 글을 삭제할까요? 되돌릴 수 없습니다."><?= csrf_input($csrf) ?><button class="linkbtn danger">삭제</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<nav class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query(array_merge($filter, array('page' => $i)))) ?>"><?= $i ?></a><?php endfor; ?></nav>
<?php endif; endif; ?>
