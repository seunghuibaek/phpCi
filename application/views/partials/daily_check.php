<?php
// 오늘의 체크리스트 (데일리 콤보). $daily: Daily_model::summary(), $compact: 홈용 한 줄 요약
if (! empty($daily)):
    $d = $daily;
?>
<?php if (! empty($compact)): ?>
<section class="dcheck compact" aria-label="오늘의 체크리스트">
  <a class="dc-head" href="<?= site_url('mypage') ?>#daily">
    <b><?= $d['combo'] ? '🎉 오늘의 콤보 달성!' : '오늘의 체크리스트 ' . (int) $d['done'] . '/' . (int) $d['total'] ?></b>
    <span>🔥 <?= (int) $d['visit_streak'] ?>일 연속 출석</span>
  </a>
  <div class="dc-items">
    <?php foreach ($d['items'] as $it): ?>
      <a class="dc-it<?= $it['done'] ? ' done' : '' ?>" href="<?= e($it['url']) ?>"><span aria-hidden="true"><?= $it['done'] ? '✓' : $it['icon'] ?></span> <?= e($it['label']) ?><?= $it['detail'] !== '' ? ' <small>' . e($it['detail']) . '</small>' : '' ?><?= $it['done'] ? '<span class="sr-only"> (완료)</span>' : '' ?></a>
    <?php endforeach; ?>
  </div>
</section>
<?php else: ?>
<section class="card dcheck" id="daily" aria-label="오늘의 체크리스트">
  <div class="dc-top">
    <div>
      <h2><?= $d['combo'] ? '🎉 오늘의 콤보 달성!' : '오늘의 체크리스트' ?> <small><?= (int) $d['done'] ?>/<?= (int) $d['total'] ?></small></h2>
      <p class="muted"><?= $d['combo'] ? '오늘 할 일을 모두 마쳤어요. 내일 또 만나요!' : '매일 하나씩 채우고 연속 기록을 이어 가 보세요. 기록은 한국 시간 자정에 새로 시작해요.' ?></p>
    </div>
    <dl class="dc-stats">
      <div><dt>연속 출석</dt><dd>🔥 <?= (int) $d['visit_streak'] ?>일</dd></div>
      <div><dt>최장 출석</dt><dd><?= (int) $d['visit_best'] ?>일</dd></div>
      <div><dt>데일리 퀴즈 연속</dt><dd>🧩 <?= (int) $d['quiz_streak'] ?>일</dd></div>
    </dl>
  </div>
  <div class="dc-bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?= (int) $d['total'] ?>" aria-valuenow="<?= (int) $d['done'] ?>" aria-label="오늘 완료한 항목"><span style="width:<?= (int) round($d['done'] / max(1, $d['total']) * 100) ?>%"></span></div>
  <ul class="dc-list">
    <?php foreach ($d['items'] as $it): ?>
      <li class="<?= $it['done'] ? 'done' : '' ?>">
        <span class="dc-mark" aria-hidden="true"><?= $it['done'] ? '✓' : '' ?></span>
        <span class="dc-ic" aria-hidden="true"><?= $it['icon'] ?></span>
        <span class="dc-lb"><?= e($it['label']) ?><?= $it['detail'] !== '' ? ' <small>' . e($it['detail']) . '</small>' : '' ?><?= $it['done'] ? '<span class="sr-only"> (완료)</span>' : '' ?></span>
        <?php if (! $it['done']): ?><a class="btn sm" href="<?= e($it['url']) ?>">하러 가기</a><?php elseif ($it['key'] === 'visit'): ?><small class="muted">로그인하면 자동</small><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($d['quiz_games']): ?>
  <p class="dc-quiz"><b>오늘의 데일리 퀴즈</b>
    <?php foreach ($d['quiz_games'] as $g): ?><a class="<?= $g['done'] ? 'done' : '' ?>" href="<?= e($g['url']) ?>"><?= $g['done'] ? '✓' : $g['icon'] ?> <?= e($g['title']) ?></a><?php endforeach; ?>
  </p>
  <?php endif; ?>
  <div class="dc-days" aria-label="최근 14일 기록">
    <?php foreach ($d['recent'] as $r): ?>
      <span class="dc-day<?= $r['visit'] ? ' on' : '' ?><?= $r['quiz'] ? ' quiz' : '' ?>" title="<?= e($r['date']) ?><?= $r['visit'] ? ' 출석' : '' ?><?= $r['quiz'] ? ' · 퀴즈' : '' ?>"><i aria-hidden="true"><?= $r['quiz'] ? '🧩' : ($r['visit'] ? '●' : '·') ?></i><small><?= e($r['label']) ?></small></span>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php endif; ?>
