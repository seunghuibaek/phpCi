<?php
// 1일 1투표 (커뮤니티 맨 위). $poll: Daily_poll::state() — q, mine(a|b|''), member, csrf, counts, reasons, my_reason, yesterday
// 투표 전에는 두 버튼만, 투표 뒤에는 결과 막대·이유 한마디·관련 페이지 링크. assets/js/poll.js 가 새로고침 없이 바꿔 그림
$q = $poll['q'];
$mine = $poll['mine'];
$opt = function ($c) use ($q) { return $c === 'a' ? $q['a'] : $q['b']; };
$url = function ($c) use ($q) { $u = $c === 'a' ? (isset($q['a_url']) ? $q['a_url'] : '') : (isset($q['b_url']) ? $q['b_url'] : ''); return $u !== '' ? site_url($u) : ''; };
?>
<section class="poll card" id="poll" aria-label="오늘의 투표">
  <p class="poll-kicker">🗳️ 오늘의 투표 · <?= e((int) substr($q['day'], 5, 2) . '월 ' . (int) substr($q['day'], 8, 2) . '일') ?></p>
  <h2 class="poll-q"><?= $q['icon'] ?> <?= e($q['q']) ?></h2>
  <?php if ($mine === ''): ?>
    <form class="poll-form" method="post" action="<?= site_url('poll/vote') ?>">
      <?php if ($poll['csrf'] !== ''): ?><input type="hidden" name="csrf_token" value="<?= e($poll['csrf']) ?>"><?php endif; ?>
      <div class="poll-opts">
        <button class="poll-opt a" type="submit" name="choice" value="a"><b>A</b> <?= e($q['a']) ?></button>
        <span class="poll-vs" aria-hidden="true">VS</span>
        <button class="poll-opt b" type="submit" name="choice" value="b"><b>B</b> <?= e($q['b']) ?></button>
      </div>
      <p class="poll-note muted">누르면 바로 투표되고 결과가 보여요. 하루에 한 번<?= $poll['member'] ? '' : ', 로그인 없이도 투표할 수 있어요' ?>.</p>
    </form>
  <?php else: $c = $poll['counts']; ?>
    <div class="poll-res">
      <?php foreach (array('a', 'b') as $k): $pct = $k === 'a' ? $c['pa'] : $c['pb']; ?>
        <div class="poll-bar <?= $k ?><?= $mine === $k ? ' mine' : '' ?>">
          <span class="pb-fill" style="width:<?= (int) $pct ?>%"></span>
          <span class="pb-label"><b><?= strtoupper($k) ?></b> <?= e($opt($k)) ?><?= $mine === $k ? ' <small>내 선택</small>' : '' ?></span>
          <span class="pb-pct"><?= (int) $pct ?>%</span>
        </div>
      <?php endforeach; ?>
      <p class="poll-note muted">지금까지 <?= number_format($c['total']) ?>명이 투표했어요. 내일은 새 질문이 열려요.</p>
    </div>
    <?php if ($poll['member'] && $poll['my_reason'] === ''): ?>
      <form class="poll-reason" method="post" action="<?= site_url('poll/vote') ?>">
        <input type="hidden" name="csrf_token" value="<?= e($poll['csrf']) ?>">
        <input type="hidden" name="choice" value="<?= e($mine) ?>">
        <input type="text" name="reason" maxlength="<?= Daily_poll::REASON_MAX ?>" placeholder="「<?= e($opt($mine)) ?>」을(를) 고른 이유 한마디" aria-label="고른 이유">
        <button class="btn sm" type="submit">남기기</button>
      </form>
    <?php elseif (! $poll['member']): ?>
      <p class="poll-note"><a href="<?= e(site_url('login?next=' . rawurlencode('/community#poll'))) ?>">로그인</a>하면 고른 이유를 한마디 남길 수 있어요.</p>
    <?php endif; ?>
    <?php $rs = $poll['reasons']; if ($rs && ($rs['a'] || $rs['b'])): ?>
      <div class="poll-why">
        <?php foreach (array('a', 'b') as $k): if (! $rs[$k]) continue; ?>
          <div class="pw <?= $k ?>"><b><?= strtoupper($k) ?>를 고른 이유</b>
            <ul><?php foreach ($rs[$k] as $r): ?><li>“<?= e($r['reason']) ?>” <small><?= e($r['nickname']) ?></small></li><?php endforeach; ?></ul>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php $go = $url($mine); if ($go !== ''): ?><p class="poll-go"><a href="<?= e($go) ?>"><?= e($opt($mine)) ?> 관련 페이지 보러 가기 →</a></p><?php endif; ?>
  <?php endif; ?>
  <?php if (! empty($poll['yesterday'])): $yq = $poll['yesterday']['q']; $yc = $poll['yesterday']['c']; ?>
    <p class="poll-yest muted">어제의 투표 「<?= e($yq['q']) ?>」 <?= e($yq['a']) ?> <?= (int) $yc['pa'] ?>% vs <?= e($yq['b']) ?> <?= (int) $yc['pb'] ?>%</p>
  <?php endif; ?>
  <p class="poll-msg" role="status" aria-live="polite"></p>
</section>
