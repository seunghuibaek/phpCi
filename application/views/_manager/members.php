<?php
$labels = array('active' => array('활동', 'ok'), 'blocked' => array('차단', 'fail'), 'withdrawn' => array('탈퇴', 'draft'));
$prov = array('naver' => '네이버', 'kakao' => '카카오', 'google' => '구글');
$back = http_build_query(array_filter(array('q' => $filter['q'], 'status' => $filter['status'], 'page' => $page > 1 ? $page : '')));
function member_act_form($do, $mid, $label, $csrf, $back, $cls, $confirm)
{
    return '<form method="post" action="' . mgr_url('members/act') . '" class="inl" data-confirm="' . e($confirm) . '">' . csrf_input($csrf)
        . '<input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="member_id" value="' . (int) $mid . '"><input type="hidden" name="back" value="' . e($back) . '">'
        . '<button class="' . e($cls) . '">' . e($label) . '</button></form>';
}
?>
<p class="muted">전체 <b><?= number_format($count['active'] + $count['blocked'] + $count['withdrawn']) ?></b>명 · 활동 <b><?= number_format($count['active']) ?></b> · 차단 <b><?= number_format($count['blocked']) ?></b> · 탈퇴 <b><?= number_format($count['withdrawn']) ?></b> · 오늘 가입 <b><?= number_format($today) ?></b></p>

<div class="toolbar">
  <form method="get" class="filters">
    <select name="status">
      <option value="">전체 상태</option>
      <?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= $filter['status'] === $k ? 'selected' : '' ?>><?= e($l[0]) ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($filter['q']) ?>" placeholder="닉네임·이메일·번호 검색">
    <button class="btn sm ghost" type="submit">검색</button>
  </form>
</div>
<p class="muted">검색 결과 <?= number_format($total) ?>명</p>

<?php if (! $rows): ?>
  <div class="panel empty">조건에 맞는 회원이 없습니다.</div>
<?php else: ?>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>번호</th><th>닉네임 / 이메일</th><th>로그인 수단</th><th>상태</th><th class="num">이야기</th><th class="num">댓글</th><th>가입일</th><th>최근 로그인</th><th>관리</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $st = $labels[$r['status']] ?? array($r['status'], ''); $gone = $r['status'] === 'withdrawn';
    $ways = array(); if ((int) $r['has_pw']) $ways[] = '이메일'; foreach (array_filter(explode(',', (string) $r['providers'])) as $p) $ways[] = $prov[$p] ?? $p; ?>
    <tr class="<?= $gone ? 'dim' : '' ?>">
      <td>#<?= (int) $r['id'] ?></td>
      <td><b><?= e($r['nickname']) ?></b><br><small class="muted"><?= $gone ? '(삭제됨)' : (substr($r['email'], -11) === '.invalid' && strpos($r['email'], 'no-email') !== FALSE ? '(이메일 없음 · SNS 가입)' : e($r['email'])) ?></small></td>
      <td><?= $ways ? e(implode(' · ', $ways)) : '<span class="muted">-</span>' ?></td>
      <td><span class="pill <?= e($st[1]) ?>"><?= e($st[0]) ?></span></td>
      <td class="num"><?= number_format((int) $r['diaries']) ?></td>
      <td class="num"><?= number_format((int) $r['comments']) ?></td>
      <td><?= e(substr($r['created_at'], 0, 10)) ?></td>
      <td><?= $gone ? '탈퇴 ' . e(substr((string) $r['withdrawn_at'], 0, 10)) : ($r['last_login'] ? e(substr($r['last_login'], 0, 16)) : '<span class="muted">-</span>') ?></td>
      <td class="row-actions">
        <?php if ($r['status'] === 'active'): ?><a class="btn sm ghost" href="<?= mgr_url('messages') . '?to=' . (int) $r['id'] ?>">쪽지</a><?php endif; ?>
        <?php if ($r['status'] === 'active') echo member_act_form('block', $r['id'], '차단', $csrf, $back, 'btn sm ghost', '「' . $r['nickname'] . '」 회원을 차단할까요? 로그인할 수 없고 글·댓글이 공개 화면에서 사라집니다.'); ?>
        <?php if ($r['status'] === 'blocked') echo member_act_form('unblock', $r['id'], '차단 해제', $csrf, $back, 'btn sm ghost', '「' . $r['nickname'] . '」 회원의 차단을 해제할까요?'); ?>
        <?php if (! $gone) echo member_act_form('withdraw', $r['id'], '강제 탈퇴', $csrf, $back, 'linkbtn danger', '「' . $r['nickname'] . '」 회원을 강제 탈퇴시킬까요?' . "\n" . '이야기·사진·댓글·게임 기록·SNS 연결이 모두 삭제되며 되돌릴 수 없습니다.'); ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<nav class="pager"><?php for ($i = 1; $i <= min($pages, 60); $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query(array_merge($filter, array('page' => $i)))) ?>"><?= $i ?></a><?php endfor; ?></nav>
<?php endif; endif; ?>
<p class="muted">차단은 해제할 수 있지만 <b>강제 탈퇴는 되돌릴 수 없습니다.</b> 신고된 글에 대한 처리(숨김 등)는 <a href="<?= mgr_url('moderation') ?>">신고·필터</a>에서 합니다.</p>
