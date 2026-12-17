<?php
$isMine = $mode === 'mine';
$write = $member ? site_url('diary/write') : site_url('login?next=' . rawurlencode('/diary/write'));
$all = 0;
foreach ($periods as $yy => $ms) $all += array_sum($ms);
?>
<?php if (! $isMine) $this->load->view('community/_tabs', array('active' => 'diary')); ?>
<div class="dlayout"><div class="dmain">
<div class="dh">
  <div>
    <h1><?= $isMine ? '내 이야기' : '오늘 이야기' ?><?= $label !== '' ? ' <span class="dh-period">' . e($label) . '</span>' : '' ?></h1>
    <p class="lead-p"><?= $isMine ? '공개와 나만 보기 이야기를 모두 볼 수 있어요. 나만 보기 이야기는 나만 열어 볼 수 있습니다.' : '회원들이 공개한 오늘 이야기예요.' ?></p>
  </div>
  <a class="btn" href="<?= $write ?>">✍️ 이야기 쓰기</a>
</div>

<?php if ($member): ?>
<nav class="ttabs" aria-label="이야기 보기">
  <a href="<?= e(site_url('diary')) ?>" class="<?= $isMine ? '' : 'on' ?>">공개 이야기</a>
  <a href="<?= e(site_url('diary/mine')) ?>" class="<?= $isMine ? 'on' : '' ?>">내 이야기</a>
</nav>
<?php endif; ?>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<?php if ($isMine && ! empty($pending_draft)): ?>
<p class="draft-note">✏️ 임시저장된 이야기가 있어요<?= $pending_draft['title'] !== '' ? ' · ' . e(mb_substr($pending_draft['title'], 0, 30)) : '' ?> <a class="btn sm" href="<?= e(site_url('diary/write')) ?>">이어서 쓰기</a></p>
<?php endif; ?>
<?php if ($isMine) $this->load->view('diary/_summary', array('summary' => $summary)); ?>
<?php if ($topic !== ''): ?>
<p class="dtopicbar">주제 <b><?= e(Diary_context::topic_icon($topic) . ' ' . $topic) ?></b> 이야기만 보는 중 · <a href="<?= e(site_url($base . $qs_clear)) ?>">모두 보기</a></p>
<?php endif; ?>
<?php if ($cid > 0): ?>
<p class="dtopicbar"><?php if ($cat): ?>카테고리 <b>📁 <?= e($cat['name']) ?></b><?= $isMine ? '' : ' · ' . e($cat['nickname']) ?> 이야기만 보는 중<?php else: ?>이 카테고리에는 볼 수 있는 이야기가 없어요<?php endif; ?> · <a href="<?= e(site_url($base . $qs_clear)) ?>">모두 보기</a></p>
<?php endif; ?>
<?php if ($periods): ?>
<div class="dperiod" aria-label="기간별 보기">
  <div class="fbar" role="group" aria-label="연도">
    <a class="fchip all <?= $y ? '' : 'on' ?>" href="<?= e(site_url($base)) ?>">전체 <span class="n"><?= (int) $all ?></span></a>
    <?php foreach ($periods as $yy => $ms): ?>
      <a class="fchip <?= $y === $yy ? 'on' : '' ?>" href="<?= e(site_url($base . '?y=' . $yy)) ?>"><?= (int) $yy ?>년 <span class="n"><?= (int) array_sum($ms) ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php if ($y && isset($periods[$y])): ?>
  <div class="fbar" role="group" aria-label="<?= (int) $y ?>년의 월">
    <a class="fchip all <?= $m ? '' : 'on' ?>" href="<?= e(site_url($base . '?y=' . $y)) ?>"><?= (int) $y ?>년 전체</a>
    <?php for ($mm = 1; $mm <= 12; $mm++): $c = isset($periods[$y][$mm]) ? $periods[$y][$mm] : 0; ?>
      <?php if ($c > 0): ?>
        <a class="fchip <?= $m === $mm ? 'on' : '' ?>" href="<?= e(site_url($base . '?y=' . $y . '&m=' . $mm)) ?>"><?= $mm ?>월 <span class="n"><?= (int) $c ?></span></a>
      <?php else: ?>
        <span class="fchip off" aria-disabled="true"><?= $mm ?>월</span>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if (empty($isMine) && $page === 1) $this->load->view('community/_global_notices'); ?>

<?php if (! $rows): ?>
  <div class="card my-empty"><p><?= $cid > 0 ? '이 카테고리에서 볼 수 있는 이야기가 없어요.' : ($y ? e($label) . '에 쓴 이야기가 없어요.' : ($isMine ? '아직 쓴 이야기가 없어요. 오늘 하루를 기록해 보세요.' : '아직 공개된 이야기가 없어요.')) ?></p><p><a class="btn sm" href="<?= $write ?>">이야기 쓰기</a></p></div>
<?php else: ?>
  <?php $cur = ''; $open = FALSE; ?>
  <?php foreach ($rows as $r):
    $ym = substr($r['diary_date'], 0, 7);
    if ($m === 0 && $ym !== $cur):
      if ($open) echo '</div>';
      $cur = $ym; $open = TRUE; ?>
      <h2 class="dmonth"><?= (int) substr($ym, 0, 4) ?>년 <?= (int) substr($ym, 5, 2) ?>월</h2>
      <div class="grid dgrid">
    <?php elseif (! $open): $open = TRUE; ?>
      <div class="grid dgrid">
    <?php endif; ?>
      <a class="bcard" href="<?= e(site_url('diary/' . $r['id'])) ?>">
        <div class="bimg">
          <?php if (! empty($r['cover'])): ?><img src="<?= e(base_url($r['cover'])) ?>" alt="<?= e($r['title']) ?> 대표 사진" loading="lazy"><?php else: ?><div class="bph" aria-hidden="true">📔</div><?php endif; ?>
          <?php if ($isMine): ?><span class="bcat"><?= $r['visibility'] === 'public' ? '🌐 공개' : '🔒 나만 보기' ?></span><?php endif; ?>
        </div>
        <div class="bbody">
          <h3><?= e($r['title']) ?></h3>
          <p><?= e($r['excerpt']) ?></p>
          <?php $tl = Diary_context::topic_list($r['topics']); if ($tl): ?><div class="dtags"><?php foreach ($tl as $tn): ?><span>#<?= e($tn) ?></span><?php endforeach; ?></div><?php endif; ?>
          <div class="bmeta"><?= e(str_replace('-', '.', $r['diary_date'])) ?><?= $isMine ? '' : ' · ' . e($r['nickname']) ?><?= ! empty($r['mood']) ? ' · ' . e(Diary_context::mood_label($r['mood'])) : '' ?><?= ! empty($r['comment_count']) ? ' · 💬 ' . (int) $r['comment_count'] : '' ?></div>
        </div>
      </a>
  <?php endforeach; ?>
  <?php if ($open) echo '</div>'; ?>
  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="페이지">
    <?php if ($page > 1): ?><a href="<?= e(site_url($base . ($page - 1 > 1 ? '/page/' . ($page - 1) : '') . $qs)) ?>">← 이전</a><?php endif; ?>
    <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e(site_url($base . ($i > 1 ? '/page/' . $i : '') . $qs)) ?>"><?= $i ?></a><?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= e(site_url($base . '/page/' . ($page + 1) . $qs)) ?>">다음 →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
</div><!-- /dmain -->
<?php $this->load->view('diary/_sidebar', array('s' => $side)); ?>
</div><!-- /dlayout -->
