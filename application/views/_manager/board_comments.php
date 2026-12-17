<?php
// 한 글의 댓글 관리. $p(글), $boards, $comments, $votes
$this->load->view('_manager/_boards_tabs', array('tab' => 'posts'));
$bname = isset($boards[$p['board']]) ? $boards[$p['board']]['name'] : $p['board'];
?>
<p class="muted"><a href="<?= mgr_url('boards/posts') ?>">← 글 목록으로</a></p>

<div class="panel">
  <h3 style="margin-top:0"><?= (int) $p['pinned'] ? '📌 ' : '' ?><?= e($p['title']) ?>
    <?php if ((int) $p['hidden']): ?> <span class="pill fail"><?= $p['hidden_reason'] === 'admin' ? '숨김(운영자)' : '숨김(신고)' ?></span><?php endif; ?></h3>
  <p class="muted"><?= e($bname) ?> · <?= e($p['nickname']) ?> · <?= e(substr($p['created_at'], 0, 16)) ?> · 조회 <?= number_format((int) $p['views']) ?> ·
    <a href="<?= e(site_url('community/' . $p['board'] . '/' . $p['id'])) ?>" target="_blank" rel="noopener">사이트에서 보기 ↗</a></p>
</div>

<?php if (! $comments): ?>
  <div class="panel empty">댓글이 없습니다.</div>
<?php else: ?>
<div class="panel flush">
  <table class="tbl wide">
    <thead><tr><th>작성자</th><th>내용</th><?php if ($votes): ?><th class="num">공감</th><?php endif; ?><th>작성</th><th>처리</th></tr></thead>
    <tbody>
    <?php foreach ($comments as $c): ?>
      <tr class="<?= (int) $c['hidden'] ? 'dim' : '' ?>">
        <td><?= e($c['nickname']) ?><?= $c['member_status'] === 'blocked' ? ' <span class="pill fail">차단</span>' : ($c['member_status'] === 'withdrawn' ? ' <span class="pill draft">탈퇴</span>' : '') ?></td>
        <td style="max-width:460px;overflow-wrap:anywhere"><?= nl2br(e($c['body'])) ?><?php if ((int) $c['hidden']): ?> <span class="pill fail"><?= $c['hidden_reason'] === 'admin' ? '숨김(운영자)' : '숨김(신고)' ?></span><?php endif; ?></td>
        <?php if ($votes): ?><td class="num"><?= isset($c['likes']) ? (int) $c['likes'] : 0 ?></td><?php endif; ?>
        <td><small><?= e(substr($c['created_at'], 0, 16)) ?></small></td>
        <td class="row-actions">
          <form method="post" action="<?= mgr_url('boards/comment_act') ?>" class="inl"><?= csrf_input($csrf) ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="do" value="<?= (int) $c['hidden'] ? 'unhide' : 'hide' ?>"><button class="btn sm ghost"><?= (int) $c['hidden'] ? '숨김 해제' : '숨김' ?></button></form>
          <form method="post" action="<?= mgr_url('boards/comment_act') ?>" class="inl" data-confirm="이 댓글을 삭제할까요? 되돌릴 수 없어요."><?= csrf_input($csrf) ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="do" value="delete"><button class="btn sm ghost" style="color:var(--err)">삭제</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
