<?php
// 커뮤니티 글 관리. $boards, $f(board,q,st), $rows, $total, $page, $pages, $hid(숨김 수), $votes(공감 수 사용 여부)
$this->load->view('_manager/_boards_tabs', array('tab' => 'posts'));
$stLabels = array('' => '전체 상태', 'hidden' => '숨김 글만', 'pinned' => '고정(공지) 글만', 'staff' => '운영자 글만');
$qsArr = array_filter(array('board' => $f['board'], 'q' => $f['q'], 'st' => $f['st']), 'strlen');
$pageUrl = function ($p) use ($qsArr) { $q = $qsArr; if ($p > 1) $q['page'] = $p; return mgr_url('boards/posts') . ($q ? '?' . http_build_query($q) : ''); };
$back = http_build_query($qsArr + ($page > 1 ? array('page' => $page) : array()));
?>
<p class="muted">모든 게시판의 글을 최신순으로 봅니다(숨김 글 포함). 전체 <b><?= number_format($total) ?></b>건 · 숨김 글 <b><?= number_format($hid['posts']) ?></b> · 숨김 댓글 <b><?= number_format($hid['comments']) ?></b>.
  오늘이야기(/diary)는 <a href="<?= mgr_url('moderation') ?>">신고·필터</a>에서 처리합니다.</p>

<div class="toolbar">
  <form method="get" class="filters" action="<?= mgr_url('boards/posts') ?>">
    <select name="board">
      <option value="">모든 게시판</option>
      <?php foreach ($boards as $k => $b): if ($b['kind'] === 'diary') continue; ?><option value="<?= e($k) ?>" <?= $f['board'] === $k ? 'selected' : '' ?>><?= e(trim($b['icon'] . ' ' . $b['name'])) ?></option><?php endforeach; ?>
    </select>
    <select name="st">
      <?php foreach ($stLabels as $k => $l): ?><option value="<?= $k ?>" <?= $f['st'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="제목·작성자 검색" maxlength="40">
    <button class="btn sm ghost" type="submit">검색</button>
    <?php if ($qsArr): ?><a class="btn sm ghost" href="<?= mgr_url('boards/posts') ?>">조건 해제</a><?php endif; ?>
  </form>
</div>

<?php if (! $rows): ?>
  <div class="panel empty">조건에 맞는 글이 없습니다.</div>
<?php else: ?>
<form method="post" action="<?= mgr_url('boards/posts_bulk') ?>" id="bulk">
  <?= csrf_input($csrf) ?>
  <input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="panel flush">
    <table class="tbl wide">
      <thead><tr>
        <th style="width:34px"><input type="checkbox" id="chkall" aria-label="이 페이지 전체 선택"></th>
        <th>게시판</th><th>제목</th><th>작성자</th><th class="num">댓글</th>
        <?php if ($votes): ?><th class="num">공감</th><?php endif; ?>
        <th class="num">조회</th><th>작성</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $isStaff = (int) $r['member_id'] === 0; ?>
        <tr class="<?= (int) $r['hidden'] ? 'dim' : '' ?>">
          <td><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" class="chk" aria-label="글 <?= (int) $r['id'] ?> 선택"></td>
          <td><?= e(isset($boards[$r['board']]) ? $boards[$r['board']]['name'] : $r['board']) ?></td>
          <td>
            <a href="<?= e(site_url('community/' . $r['board'] . '/' . $r['id'])) ?>" target="_blank" rel="noopener"><?= (int) $r['pinned'] ? '📌 ' : '' ?><?= e(mb_substr($r['title'], 0, 60)) ?></a>
            <?php if ((int) $r['hidden']): ?> <span class="pill fail"><?= $r['hidden_reason'] === 'admin' ? '숨김(운영자)' : '숨김(신고)' ?></span><?php endif; ?>
          </td>
          <td><?= e($r['nickname']) ?><?= $isStaff ? ' <span class="pill ok">운영자</span>' : '' ?><?= $r['member_status'] === 'blocked' ? ' <span class="pill fail">차단</span>' : ($r['member_status'] === 'withdrawn' ? ' <span class="pill draft">탈퇴</span>' : '') ?></td>
          <td class="num"><a href="<?= mgr_url('boards/comments/' . (int) $r['id']) ?>"><?= (int) $r['comments'] ?></a><?= (int) $r['hidden_comments'] > 0 ? ' <small class="muted">(숨김 ' . (int) $r['hidden_comments'] . ')</small>' : '' ?></td>
          <?php if ($votes): ?><td class="num"><?= isset($r['likes']) ? (int) $r['likes'] : 0 ?></td><?php endif; ?>
          <td class="num"><?= number_format((int) $r['views']) ?></td>
          <td><small><?= e(substr($r['created_at'], 0, 16)) ?></small></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="toolbar">
    <div class="filters">
      <span class="muted">선택한 글을</span>
      <select name="do" id="bulkdo" required>
        <option value="">처리 선택</option>
        <option value="hide">숨김</option>
        <option value="unhide">숨김 해제</option>
        <option value="pin">맨 위 고정</option>
        <option value="unpin">고정 해제</option>
        <option value="delete">삭제 (댓글 포함, 되돌릴 수 없음)</option>
      </select>
      <button class="btn sm" type="submit">적용</button>
      <span class="muted" id="selcount"></span>
    </div>
  </div>
</form>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="페이지">
  <?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>">← 이전</a><?php endif; ?>
  <?php $from = max(1, $page - 4); $to = min($pages, $from + 8); $from = max(1, $to - 8);
  for ($i = $from; $i <= $to; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e($pageUrl($i)) ?>"><?= $i ?></a><?php endfor; ?>
  <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>">다음 →</a><?php endif; ?>
</nav>
<?php endif; ?>

<script>
(function () {
  var form = document.getElementById('bulk');
  if (!form) return;
  var all = document.getElementById('chkall'), boxes = Array.prototype.slice.call(form.querySelectorAll('.chk')), cnt = document.getElementById('selcount');
  function upd() { var n = boxes.filter(function (b) { return b.checked; }).length; cnt.textContent = n ? n + '개 선택됨' : ''; all.checked = n > 0 && n === boxes.length; }
  all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); upd(); });
  boxes.forEach(function (b) { b.addEventListener('change', upd); });
  form.addEventListener('submit', function (e) {
    var n = boxes.filter(function (b) { return b.checked; }).length, d = document.getElementById('bulkdo').value;
    if (!n) { e.preventDefault(); window.alert('글을 하나 이상 선택하세요.'); return; }
    if (d === 'delete' && !window.confirm('선택한 ' + n + '개 글을 삭제할까요? 댓글도 함께 삭제되며 되돌릴 수 없어요.')) e.preventDefault();
  });
})();
</script>
<?php endif; ?>
