<?php
function mod_form($do, $type, $id, $label, $csrf, $cls = 'btn sm ghost', $extra = '', $confirm = '')
{
    return '<form method="post" action="' . mgr_url('moderation/act') . '" class="inl"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_input($csrf)
        . '<input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . (int) $id . '">' . $extra
        . '<button class="' . e($cls) . '">' . e($label) . '</button></form>';
}
function mod_member_form($do, $mid, $label, $csrf, $confirm)
{
    return '<form method="post" action="' . mgr_url('moderation/act') . '" class="inl" data-confirm="' . e($confirm) . '">' . csrf_input($csrf)
        . '<input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="member_id" value="' . (int) $mid . '"><button class="btn sm ghost">' . e($label) . '</button></form>';
}
?>
<p class="muted">회원이 신고한 이야기·자유게시판 글·댓글입니다. 서로 다른 회원 <b><?= (int) $auto_at ?>명</b>이 신고하면 확인 전까지 <b>자동으로 숨겨져</b> 작성자 본인에게만 보입니다.</p>

<section class="panel flush">
  <h2 style="padding:14px 14px 0">🚩 처리 대기 신고 <small>(<?= count($groups) ?>건)</small></h2>
  <?php if (! $groups): ?><p class="muted" style="padding:0 14px 14px">처리할 신고가 없습니다.</p><?php else: ?>
  <table class="tbl wide">
    <thead><tr><th>대상</th><th>내용</th><th>신고</th><th>상태</th><th>처리</th></tr></thead>
    <tbody>
    <?php foreach ($groups as $g): ?>
      <tr>
        <td><?= array('diary' => '📔 이야기', 'comment' => '💬 이야기 댓글', 'bpost' => '📝 자유게시판 글', 'bcomment' => '💬 자유게시판 댓글', 'pcomment' => '💬 매거진 댓글')[$g['type']] ?><br><small class="muted">#<?= (int) $g['id'] ?><?= in_array($g['type'], array('comment', 'bcomment', 'pcomment'), TRUE) ? ' (' . ($g['type'] === 'comment' ? '이야기' : ($g['type'] === 'pcomment' ? '매거진 글' : '게시글')) . ' #' . (int) $g['diary_id'] . ')' : '' ?></small>
          <br><small>작성자 <b><?= e($g['author']) ?></b><?= $g['author_status'] === 'blocked' ? ' <span class="pill fail">차단됨</span>' : '' ?></small></td>
        <td style="max-width:420px">
          <?php if ($g['title'] !== ''): ?><b><?= e($g['title']) ?></b><?= $g['visibility'] === 'private' ? ' <span class="pill draft">비공개</span>' : '' ?><br><?php endif; ?>
          <span style="white-space:pre-wrap;word-break:break-all"><?= e($g['text']) ?></span>
        </td>
        <td><b><?= (int) $g['n'] ?>명</b><br>
          <?php foreach ($g['reasons'] as $rk => $cnt): ?><small><?= e(isset($reasons[$rk]) ? $reasons[$rk] : $rk) ?> <?= (int) $cnt ?></small><br><?php endforeach; ?>
          <?php foreach ($g['details'] as $dt): if ($dt['detail'] !== ''): ?><small class="muted">“<?= e($dt['detail']) ?>”</small><br><?php endif; endforeach; ?>
          <small class="muted"><?= e(substr($g['last'], 0, 16)) ?></small></td>
        <td><?= $g['hidden'] ? '<span class="pill fail">숨김' . ($g['hidden_reason'] === 'auto' ? '(자동)' : '(운영자)') . '</span>' : '<span class="pill ok">공개 중</span>' ?></td>
        <td class="row-actions">
          <?php if (! $g['hidden']): echo mod_form('hide', $g['type'], $g['id'], '숨기기', $csrf, 'btn sm'); else: echo mod_form('restore', $g['type'], $g['id'], '복원(기각)', $csrf); echo mod_form('keep', $g['type'], $g['id'], '숨김 유지·완료', $csrf); endif; ?>
          <?php if (! $g['hidden']) echo mod_form('keep', $g['type'], $g['id'], '문제 없음(기각)', $csrf); ?>
          <?php if (in_array($g['type'], array('comment', 'bcomment', 'pcomment'), TRUE)) echo mod_form('delete_comment', $g['type'], $g['id'], '댓글 삭제', $csrf, 'linkbtn danger', '', '이 댓글을 삭제할까요?'); ?>
          <?php if ($g['author_status'] === 'active') echo mod_member_form('block', $g['author_id'], '작성자 차단', $csrf, '이 작성자를 차단할까요? 로그인할 수 없고 글·댓글이 공개 화면에서 사라집니다.'); ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>

<?php if ($hidden_diaries || $hidden_comments || $hidden_posts || $hidden_bcomments || $hidden_pcomments || $blocked): ?>
<section class="panel flush">
  <h2 style="padding:14px 14px 0">🙈 숨김·차단 목록</h2>
  <table class="tbl wide">
    <tbody>
    <?php foreach ($hidden_diaries as $r): ?>
      <tr><td>📔 이야기 #<?= (int) $r['id'] ?></td><td><b><?= e($r['title']) ?></b> <small class="muted">· <?= e($r['nickname']) ?> · <?= $r['hidden_reason'] === 'auto' ? '자동 숨김' : '운영자 숨김' ?></small></td><td class="row-actions"><?= mod_form('restore', 'diary', $r['id'], '복원', $csrf) ?></td></tr>
    <?php endforeach; ?>
    <?php foreach ($hidden_comments as $r): ?>
      <tr><td>💬 댓글 #<?= (int) $r['id'] ?></td><td><?= e(mb_substr($r['body'], 0, 80)) ?> <small class="muted">· <?= e($r['nickname']) ?> · <?= $r['hidden_reason'] === 'auto' ? '자동 숨김' : '운영자 숨김' ?></small></td><td class="row-actions"><?= mod_form('restore', 'comment', $r['id'], '복원', $csrf) ?><?= mod_form('delete_comment', 'comment', $r['id'], '삭제', $csrf, 'linkbtn danger', '', '이 댓글을 삭제할까요?') ?></td></tr>
    <?php endforeach; ?>
    <?php foreach ($hidden_posts as $r): ?>
      <tr><td>📝 게시글 #<?= (int) $r['id'] ?></td><td><b><?= e($r['title']) ?></b> <small class="muted">· <?= e($r['nickname']) ?> · <?= $r['hidden_reason'] === 'auto' ? '자동 숨김' : '운영자 숨김' ?></small></td><td class="row-actions"><?= mod_form('restore', 'bpost', $r['id'], '복원', $csrf) ?></td></tr>
    <?php endforeach; ?>
    <?php foreach ($hidden_bcomments as $r): ?>
      <tr><td>💬 게시판 댓글 #<?= (int) $r['id'] ?></td><td><?= e(mb_substr($r['body'], 0, 80)) ?> <small class="muted">· <?= e($r['nickname']) ?> · <?= $r['hidden_reason'] === 'auto' ? '자동 숨김' : '운영자 숨김' ?></small></td><td class="row-actions"><?= mod_form('restore', 'bcomment', $r['id'], '복원', $csrf) ?><?= mod_form('delete_comment', 'bcomment', $r['id'], '삭제', $csrf, 'linkbtn danger', '', '이 댓글을 삭제할까요?') ?></td></tr>
    <?php endforeach; ?>
    <?php foreach ($hidden_pcomments as $r): ?>
      <tr><td>💬 매거진 댓글 #<?= (int) $r['id'] ?></td><td><?= e(mb_substr($r['body'], 0, 80)) ?> <small class="muted">· <?= e($r['nickname']) ?> · <?= $r['hidden_reason'] === 'auto' ? '자동 숨김' : '운영자 숨김' ?></small></td><td class="row-actions"><?= mod_form('restore', 'pcomment', $r['id'], '복원', $csrf) ?><?= mod_form('delete_comment', 'pcomment', $r['id'], '삭제', $csrf, 'linkbtn danger', '', '이 댓글을 삭제할까요?') ?></td></tr>
    <?php endforeach; ?>
    <?php foreach ($blocked as $r): ?>
      <tr><td>⛔ 차단 회원</td><td><b><?= e($r['nickname']) ?></b> <small class="muted">· <?= e($r['email']) ?> · 가입 <?= e(substr($r['created_at'], 0, 10)) ?></small></td><td class="row-actions"><?= mod_member_form('unblock', $r['id'], '차단 해제', $csrf, '차단을 해제할까요?') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<?php if ($recent_pcomments): ?>
<section class="panel flush">
  <h2 style="padding:14px 14px 0">📰 최근 매거진 댓글 <small>(<?= count($recent_pcomments) ?>건)</small></h2>
  <table class="tbl wide">
    <tbody>
    <?php foreach ($recent_pcomments as $r): ?>
      <tr><td><small class="muted"><?= e(substr($r['created_at'], 0, 16)) ?></small><br><b><?= e($r['nickname']) ?></b></td>
        <td style="max-width:520px"><span style="white-space:pre-wrap;word-break:break-all"><?= e($r['body']) ?></span><?= (int) $r['hidden'] ? ' <span class="pill fail">숨김</span>' : '' ?><br>
          <small><a href="<?= e(site_url('stories/' . $r['slug']) . '#c' . (int) $r['id']) ?>" target="_blank" rel="noopener"><?= e($r['post_title']) ?></a></small></td>
        <td class="row-actions"><?= (int) $r['hidden'] ? mod_form('restore', 'pcomment', $r['id'], '복원', $csrf) : mod_form('hide', 'pcomment', $r['id'], '숨기기', $csrf) ?><?= mod_form('delete_comment', 'pcomment', $r['id'], '삭제', $csrf, 'linkbtn danger', '', '이 댓글을 삭제할까요?') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<section class="panel">
  <h2>🧹 욕설·광고 필터 설정</h2>
  <p class="muted">글(제목·본문)·댓글·신고 내용에서 아래 단어와 광고성 정보를 <b>*로 바꿔 저장</b>합니다. 기본 비속어 사전은 코드(<code>config/content_filter.php</code>)에 있고, 여기서는 <b>추가</b>만 합니다. 일상어와 겹치는 짧은 단어는 정상 글까지 가릴 수 있으니 조심하세요.</p>
  <form method="post" action="<?= mgr_url('moderation/save_filter') ?>" class="stack">
    <?= csrf_input($csrf) ?>
    <label>추가로 가릴 단어 <small class="muted">(한 줄에 하나, 최대 30자)</small>
      <textarea name="filter_words" rows="5" style="width:100%"><?= e($filter_words) ?></textarea></label>
    <label>링크를 허용할 도메인 <small class="muted">(한 줄에 하나. 예: naver.com — 하위 도메인 포함. 이 사이트 주소는 항상 허용. 기본: naver.com, youtube.com, youtu.be, google.com, wikipedia.org, namu.wiki)</small>
      <textarea name="filter_allow_domains" rows="4" style="width:100%"><?= e($filter_domains) ?></textarea></label>
    <p class="muted">항상 가리는 정보: 허용되지 않은 링크·주소, 이메일, 휴대전화 번호(010…), “카톡 ID: …” 같은 메신저 ID.</p>
    <div><button class="btn">저장</button></div>
  </form>

  <h3 style="margin-top:24px">필터 시험 <small class="muted">(저장하지 않습니다)</small></h3>
  <form method="post" action="<?= mgr_url('moderation/test') ?>" class="stack">
    <?= csrf_input($csrf) ?>
    <textarea name="sample" rows="3" style="width:100%" placeholder="여기에 문장을 넣고 ‘시험’을 누르세요"><?= $test ? e($test['in']) : '' ?></textarea>
    <div><button class="btn ghost">시험</button></div>
  </form>
  <?php if ($test): ?>
    <div class="alert <?= $test['hits'] > 0 ? 'warn' : 'ok' ?>" style="margin-top:12px">
      <b><?= $test['hits'] > 0 ? ((int) $test['hits'] . '곳을 가렸어요') : '가릴 내용이 없어요' ?></b>
      <div style="white-space:pre-wrap;word-break:break-all;margin-top:6px"><?= e($test['out']) ?></div>
    </div>
  <?php endif; ?>
</section>
