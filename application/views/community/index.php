<?php
// 커뮤니티 허브: 인기 4개 + 2컬럼(통합 피드 | 사이드바)
// $boards(노출 게시판), $sel(고른 게시판 키 또는 ''), $rows(피드), $total, $page, $pages, $hot(인기·최신 4개), $latest(게시판별 최근 글 시각), $write_board
$grp = isset($grp) ? $grp : '';
$groups = isset($groups) ? $groups : array();
$selName = ($sel !== '' && isset($boards[$sel])) ? $boards[$sel]['name'] : (($grp !== '' && isset($groups[$grp])) ? $groups[$grp]['name'] : '');
$writePath = $write_board !== '' ? 'community/' . $write_board . '/write' : '';
$writeUrl = $writePath === '' ? '' : ($member ? site_url($writePath) : site_url('login?next=' . rawurlencode('/' . $writePath)));
$tabUrl = function ($key, $pg = 1, $tg = '', $gp = '') {
    $q = array();
    if ($key === '' && $gp !== '') $q['group'] = $gp;   // 대분류만 고른 경우 (게시판을 고르면 그 게시판이 속한 분류는 서버가 알아냄)
    if ($key !== '') $q['board'] = $key;
    if ($key !== '' && $tg !== '') $q['tag'] = $tg;
    if ($pg > 1) $q['page'] = $pg;
    return site_url('community') . ($q ? '?' . http_build_query($q) : '');
};
$isNew = function ($key) use ($latest) { return isset($latest[$key]) && time() - strtotime($latest[$key]) < 86400; };
?>
<div class="pf">

  <header class="pf-head">
    <div>
      <h1>커뮤니티</h1>
      <p class="pf-sub">회원들의 이야기를 읽고 나눠 보세요. 글쓰기와 댓글은 로그인한 회원만 할 수 있어요.</p>
    </div>
    <?php if ($writeUrl !== ''): ?><a class="pf-write pf-write-sm" href="<?= e($writeUrl) ?>">✏️ 글쓰기</a><?php endif; ?>
  </header>
  <?php $this->load->view('member/_flash', array('flash_ok' => isset($flash_ok) ? $flash_ok : '', 'flash_err' => isset($flash_err) ? $flash_err : '', 'error' => '')); ?>
  <?php if ($sel === '' && $grp === '' && $page === 1): ?>
  <div class="pf-daily">
    <?php if (! empty($poll)): ?><?php $this->load->view('community/_poll', array('poll' => $poll)); ?><script src="<?= asset('assets/js/poll.js') ?>" defer></script><?php endif; ?>
    <?php if (! empty($oneline)) $this->load->view('community/_oneline_box', array('ob' => $oneline)); ?>
  </div>
  <?php endif; ?>


  <!-- 1단: 대분류 탭 (전체 | 일상·수다 | 여행·공연 …) -->
  <nav class="pf-tabs" aria-label="게시판 대분류">
    <a class="pf-tab<?= ($sel === '' && $grp === '') ? ' on' : '' ?>" href="<?= e($tabUrl('')) ?>"<?= ($sel === '' && $grp === '') ? ' aria-current="page"' : '' ?>>전체 최신글</a>
    <?php foreach ($groups as $gk => $g): $gNew = FALSE; foreach ($g['boards'] as $bk => $gb) if ($gb['kind'] !== 'diary' && $isNew($bk)) { $gNew = TRUE; break; } ?>
    <a class="pf-tab<?= $grp === $gk ? ' on' : '' ?>" href="<?= e($tabUrl('', 1, '', $gk)) ?>"<?= $grp === $gk ? ' aria-current="page"' : '' ?>><?= e($g['name']) ?><?= $gNew ? '<i class="pf-new" aria-label="새 글"></i>' : '' ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if ($grp !== '' && isset($groups[$grp])): ?>
  <!-- 2단: 고른 대분류의 세부 게시판 (가로 스크롤 알약) -->
  <nav class="pf-chips" aria-label="<?= e($groups[$grp]['name']) ?> 게시판">
    <a class="pf-chip<?= $sel === '' ? ' on' : '' ?>" href="<?= e($tabUrl('', 1, '', $grp)) ?>"<?= $sel === '' ? ' aria-current="page"' : '' ?>>전체</a>
    <?php foreach ($groups[$grp]['boards'] as $k => $b): $isDiary = $b['kind'] === 'diary'; ?>
    <a class="pf-chip<?= $sel === $k ? ' on' : '' ?>" href="<?= e($isDiary ? community_url($b) : $tabUrl($k)) ?>"<?= $sel === $k ? ' aria-current="page"' : '' ?>><?= e(trim($b['icon'] . ' ' . $b['name'])) ?><?= (! $isDiary && $isNew($k)) ? '<i class="pf-new" aria-label="새 글"></i>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <?php if ($sel !== '' && $tag_list): ?>
  <!-- 고른 게시판의 말머리 탭 -->
  <nav class="pf-tags" aria-label="말머리 선택">
    <a class="pf-tag<?= $tag === '' ? ' on' : '' ?>" href="<?= e($tabUrl($sel)) ?>"<?= $tag === '' ? ' aria-current="page"' : '' ?>>전체</a>
    <?php foreach ($tag_list as $t): ?><a class="pf-tag<?= $tag === $t ? ' on' : '' ?>" href="<?= e($tabUrl($sel, 1, $t)) ?>"<?= $tag === $t ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <?php if (! empty($hot) && $sel === '' && $grp === '' && $page === 1): ?>
  <section class="pf-hotsec" aria-label="인기 글">
    <h2 class="pf-h2">🔥 지금 인기 있는 글</h2>
    <div class="pf-hot">
      <?php foreach ($hot as $i => $r): ?>
      <a class="pf-hcard" href="<?= e(site_url('community/' . $r['board'] . '/' . $r['id'])) ?>">
        <span class="pf-hno"><?= $i + 1 ?></span>
        <span class="pf-hmain">
          <span class="pf-badges"><span class="pf-badge b-<?= e($r['board']) ?>"><?= e(trim($r['board_icon'] . ' ' . $r['board_name'])) ?></span><?php if ($r['tag'] !== NULL && $r['tag'] !== Board_model::RESERVED_TAG): ?><span class="pf-badge alt"><?= e($r['tag']) ?></span><?php endif; ?></span>
          <b class="pf-htitle"><?= e($r['title']) ?></b>
          <span class="pf-meta"><span><?= member_icon_img($r['icon_path'] ?? '') ?><?= e($r['nickname']) ?></span><span>❤️ <?= (int) $r['likes'] ?></span><span>💬 <?= (int) $r['comment_count'] ?></span><span>조회 <?= number_format((int) $r['views']) ?></span></span>
        </span>
      </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <div class="pf-grid">

    <!-- 좌측: 통합 게시글 피드 -->
    <section class="pf-feed" aria-label="<?= e($selName !== '' ? $selName . ' 글' : '전체 글') ?>">
      <?php if ($sel !== 'notice' && $page === 1 && $tag === '') $this->load->view('community/_global_notices'); ?>
      <p class="pf-count"><?= e($selName !== '' ? $selName : '전체') ?><?= $tag !== '' ? ' · ' . e($tag) : '' ?> <b><?= number_format($total) ?></b>건</p>
      <?php if (! $rows): ?>
        <div class="pf-empty"><p><?= $tag !== '' ? '이 말머리에는 아직 글이 없어요.' : '아직 올라온 글이 없어요. 첫 글을 써 보세요.' ?></p><?php if ($writeUrl !== ''): ?><a class="pf-write" href="<?= e($writeUrl) ?>">✏️ 글쓰기</a><?php endif; ?></div>
      <?php else: ?>
      <ul class="pf-list">
        <?php foreach ($rows as $r): $bd = isset($boards[$r['board']]) ? $boards[$r['board']] : NULL; $short = $bd && $bd['kind'] === 'short'; ?>
        <li>
          <a class="pf-card" href="<?= e(site_url('community/' . $r['board'] . '/' . $r['id'])) ?>">
            <span class="pf-cmain">
              <span class="pf-ctop">
                <span class="pf-badge b-<?= e($r['board']) ?>"><?= e($bd ? trim($bd['icon'] . ' ' . $bd['name']) : $r['board']) ?></span>
                <?php if ((int) $r['pinned']): ?><span class="pf-badge solid">공지</span><?php endif; ?>
                <?php $cb = Board_model::cert_badge(isset($r['ref_type']) ? $r['ref_type'] : ''); if ($cb): ?><span class="pf-badge cert <?= e($cb[1]) ?>"><?= e($cb[0]) ?></span><?php endif; ?>
                <?php if ($r['tag'] !== NULL && $r['tag'] !== Board_model::RESERVED_TAG): ?><span class="pf-badge alt"><?= e($r['tag']) ?></span><?php endif; ?>
                <time datetime="<?= e(str_replace(' ', 'T', $r['created_at'])) ?>"><?= e(Board_model::ago($r['created_at'])) ?></time>
              </span>
              <b class="pf-ctitle"><?= e($short ? $r['excerpt'] : $r['title']) ?></b>
              <?php if (! $short && $r['excerpt'] !== ''): ?><span class="pf-csum"><?= e($r['excerpt']) ?></span><?php endif; ?>
              <span class="pf-meta">
                <span><?= member_icon_img($r['icon_path'] ?? '') ?><?= e($r['nickname']) ?></span>
                <span title="조회수">👁 <?= number_format((int) $r['views']) ?></span>
                <?php if (isset($r['likes'])): ?><span title="공감">❤️ <?= (int) $r['likes'] ?></span><?php endif; ?>
                <span title="댓글">💬 <?= (int) $r['comment_count'] ?></span>
              </span>
            </span>
            <?php if ($r['thumb'] !== ''): ?><span class="pf-thumb"><img src="<?= e($r['thumb']) ?>" alt="<?= e($r['title']) ?> 사진" loading="lazy" width="76" height="76"></span><?php endif; ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="페이지">
        <?php if ($page > 1): ?><a href="<?= e($tabUrl($sel, $page - 1, $tag, $grp)) ?>">← 이전</a><?php endif; ?>
        <?php $from = max(1, $page - 4); $to = min($pages, $from + 8); $from = max(1, $to - 8);
        for ($i = $from; $i <= $to; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e($tabUrl($sel, $i, $tag, $grp)) ?>"><?= $i ?></a><?php endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= e($tabUrl($sel, $page + 1, $tag, $grp)) ?>">다음 →</a><?php endif; ?>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
      <p class="note pf-note">서로 존중하는 대화를 부탁드려요. 욕설·광고·개인정보는 자동으로 가려지거나 신고로 숨겨질 수 있습니다.</p>
    </section>

    <!-- 우측: 고정 사이드바 (모바일에서는 게시판 목록을 숨기고 위의 탭을 씀) -->
    <aside class="pf-side" aria-label="사이드바">
      <?php if ($writeUrl !== ''): ?><a class="pf-write pf-write-lg" href="<?= e($writeUrl) ?>">✏️ 글쓰기<?= ($sel !== '' && $selName !== '') ? ' <small>· ' . e($selName) . '</small>' : '' ?></a><?php endif; ?>

      <div class="pf-box pf-boards">
        <h2 class="pf-h3">게시판 바로가기</h2>
        <?php foreach ($groups as $gk => $g): ?>
        <h3 class="pf-gname"><?= e($g['name']) ?></h3>
        <ul>
          <?php foreach ($g['boards'] as $k => $b): $isDiary = $b['kind'] === 'diary'; ?>
          <li><a href="<?= e(community_url($b)) ?>" class="<?= $sel === $k ? 'on' : '' ?>">
            <span class="pf-bname"><?= e(trim($b['icon'] . ' ' . $b['name'])) ?></span>
            <?php if (! $isDiary && $isNew($k)): ?><span class="pf-newbadge">NEW</span><?php endif; ?>
          </a></li>
          <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
      </div>

      <div class="pf-ad" role="complementary" aria-label="광고"></div>
    </aside>

  </div>
</div>
