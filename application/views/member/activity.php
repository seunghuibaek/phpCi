<?php
$tabs = array('posts' => '내가 쓴 글', 'comments' => '내가 쓴 댓글', 'meetups' => '참여 모임', 'stories' => '오늘이야기');
$base = 'mypage/activity';
$pager = function ($i) use ($base, $tab) { return site_url($base . '?tab=' . $tab . ($i > 1 ? '&page=' . $i : '')); };
$boardName = function ($k) use ($boards) { return isset($boards[$k]) ? trim($boards[$k]['icon'] . ' ' . $boards[$k]['name']) : $k; };
$boardOn = function ($k) use ($boards) { return isset($boards[$k]) && (int) $boards[$k]['enabled'] === 1; };
?>
<p class="crumb"><a href="<?= e(site_url('mypage')) ?>">마이페이지</a> › 내 활동</p>
<h1>내 활동</h1>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<div class="act-stats">
  <?php foreach ($tabs as $k => $label): ?>
    <a class="card act-stat <?= $tab === $k ? 'on' : '' ?>" href="<?= e(site_url($base . '?tab=' . $k)) ?>"><b><?= number_format((int) $counts[$k]) ?></b><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
</div>
<nav class="ttabs" aria-label="내 활동 보기">
  <?php foreach ($tabs as $k => $label): ?><a href="<?= e(site_url($base . '?tab=' . $k)) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= e($label) ?> <span class="n"><?= number_format((int) $counts[$k]) ?></span></a><?php endforeach; ?>
</nav>

<?php if ($tab === 'posts'): ?>
  <?php if (! $rows): ?><div class="card my-empty"><p>아직 쓴 글이 없어요.</p><p><a class="btn sm" href="<?= e(site_url('community')) ?>">커뮤니티 가기</a></p></div>
  <?php else: ?>
  <ul class="blist act-list">
    <?php foreach ($rows as $r): $on = $boardOn($r['board']); ?>
    <li>
      <?php if ($on): ?><a class="bl-title" href="<?= e(site_url('community/' . $r['board'] . '/' . $r['id'])) ?>"><?php else: ?><span class="bl-title"><?php endif; ?>
        <span class="ctag"><?= e($boardName($r['board'])) ?></span> <?= (int) $r['pinned'] ? '📌 ' : '' ?><?= e($r['title']) ?><?= (int) $r['comment_count'] > 0 ? ' <span class="cc">[' . (int) $r['comment_count'] . ']</span>' : '' ?>
        <?= (int) $r['hidden'] ? ' <span class="mb off">숨김</span>' : '' ?><?= $on ? '' : ' <span class="mb off">게시판 숨김</span>' ?>
      <?php if ($on): ?></a><?php else: ?></span><?php endif; ?>
      <span class="bl-meta"><?= e(substr($r['created_at'], 0, 10)) ?> · 조회 <?= (int) $r['views'] ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

<?php elseif ($tab === 'comments'): ?>
  <?php if (! $rows): ?><div class="card my-empty"><p>아직 쓴 댓글이 없어요.</p></div>
  <?php else: ?>
  <ul class="blist act-list">
    <?php foreach ($rows as $r):
        $isDiary = $r['src'] === 'diary';
        $isMag = $r['src'] === 'magazine';
        $url = ($isDiary ? 'diary/' . $r['target_id'] : ($isMag ? 'stories/' . $r['board'] : 'community/' . $r['board'] . '/' . $r['target_id'])) . '#c' . $r['id'];
        $link = $isDiary || ($isMag ? $r['board'] !== '' : $boardOn($r['board'])); ?>
    <li>
      <span class="bl-title act-comment">
        <span class="act-body"><?= e(mb_strimwidth(preg_replace('/\s+/u', ' ', $r['body']), 0, 120, '…')) ?><?= (int) $r['hidden'] ? ' <span class="mb off">숨김</span>' : '' ?></span>
        <small class="muted"><?= $isDiary ? '📔 오늘이야기' : ($isMag ? '📰 매거진' : e($boardName($r['board']))) ?> ·
          <?php if ($link): ?><a href="<?= e(site_url($url)) ?>"><?= e($r['target_title']) ?></a><?php else: ?><?= e($r['target_title']) ?><?php endif; ?></small>
      </span>
      <span class="bl-meta"><?= e(substr($r['created_at'], 0, 16)) ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

<?php elseif ($tab === 'stories'): ?>
  <?php if (! $rows): ?><div class="card my-empty"><p>아직 쓴 이야기가 없어요.</p><p><a class="btn sm" href="<?= e(site_url('diary/write')) ?>">✍️ 첫 이야기 쓰기</a></p></div>
  <?php else: ?>
  <ul class="blist act-list">
    <?php foreach ($rows as $r): ?>
    <li>
      <a class="bl-title" href="<?= e(site_url('diary/' . $r['id'])) ?>"><?= e($r['title']) ?>
        <span class="mb <?= $r['visibility'] === 'public' ? 'ok' : 'off' ?>"><?= $r['visibility'] === 'public' ? '🌐 공개' : '🔒 나만 보기' ?></span><?= (int) $r['hidden'] ? ' <span class="mb off">숨김</span>' : '' ?></a>
      <span class="bl-meta"><?= e(str_replace('-', '.', $r['diary_date'])) ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <p class="row" style="margin-top:12px"><a class="btn ghost sm" href="<?= e(site_url('diary/mine')) ?>">내 이야기 상세 보기(카테고리·기간별)</a></p>
  <?php endif; ?>

<?php else: /* meetups */ ?>
  <h2>내가 연 모임 <small><?= count($mine['hosted']) ?></small></h2>
  <?php if (! $mine['hosted']): ?><p class="empty">아직 연 모임이 없어요. <a href="<?= e(site_url('community/meetup/write')) ?>">모임 만들기</a></p>
  <?php else: ?><ul class="mlist"><?php foreach ($mine['hosted'] as $r) $this->load->view('meetup/_row', array('r' => $r, 'extra' => (int) $r['pending_cnt'] > 0 ? '승인 대기 ' . (int) $r['pending_cnt'] . '명' : '내가 연 모임')); ?></ul><?php endif; ?>

  <h2>신청·참여한 모임 <small><?= count($mine['applied']) ?></small></h2>
  <?php if (! $mine['applied']): ?><p class="empty">신청한 모임이 없어요. <a href="<?= e(site_url('community/meetup')) ?>">모임 찾기</a></p>
  <?php else: ?><ul class="mlist"><?php foreach ($mine['applied'] as $r) $this->load->view('meetup/_row', array('r' => $r, 'extra' => array('joined' => '참여 확정', 'pending' => '승인 대기중', 'rejected' => '신청이 받아들여지지 않았어요')[$r['my_status']])); ?></ul><?php endif; ?>

  <?php if (! empty($wishes)): ?>
  <h2>내 모임 요청 <small><?= count($wishes) ?></small></h2>
  <ul class="blist act-list">
    <?php foreach ($wishes as $w): ?>
    <li><span class="bl-title">🙌 <?= e($w['wish_text']) ?> <small class="muted">· <?= e($w['sido']) ?></small>
      <?php if ($w['status'] === 'done' && $w['post_id']): ?><a class="mb ok" href="<?= e(site_url('community/meetup/' . $w['post_id'])) ?>">모임이 열렸어요</a><?php else: ?><span class="mb"><?= $w['status'] === 'done' ? '완료' : '진행 중' ?></span><?php endif; ?></span>
      <span class="bl-meta"><?= e(substr($w['created_at'], 0, 10)) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <p class="row" style="margin-top:16px"><a class="btn ghost sm" href="<?= e(site_url('community/meetup/alerts')) ?>">🔔 키워드 알림 설정<?= ! empty($alerts) ? ' (' . count($alerts) . '개)' : '' ?></a> <a class="btn ghost sm" href="<?= e(site_url('community/meetup/wish')) ?>">🙌 모임 요청 보기</a></p>
<?php endif; ?>

<?php if ($tab !== 'meetups' && $pages > 1): ?>
<nav class="pager" aria-label="페이지">
  <?php if ($page > 1): ?><a href="<?= e($pager($page - 1)) ?>">← 이전</a><?php endif; ?>
  <?php $from = max(1, $page - 4); $to = min($pages, $from + 8); $from = max(1, $to - 8);
  for ($i = $from; $i <= $to; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e($pager($i)) ?>"><?= $i ?></a><?php endfor; ?>
  <?php if ($page < $pages): ?><a href="<?= e($pager($page + 1)) ?>">다음 →</a><?php endif; ?>
</nav>
<?php endif; ?>
<p class="note">숨김 표시는 신고가 쌓였거나 운영 정책으로 다른 회원에게 보이지 않는 글·댓글이에요. 글과 댓글의 수정·삭제는 각 글 화면에서 할 수 있습니다.</p>
