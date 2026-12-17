<?php
// $summary: Diary_context::summarize() 결과 (이야기가 없으면 NULL -> 아무것도 그리지 않음)
if (empty($summary)) return;
$moods = Diary_context::moods();
?>
<section class="card dsum" aria-label="<?= e($summary['label']) ?> 돌아보기">
  <h3>🔍 <?= e($summary['label']) ?> 돌아보기</h3>
  <p class="dsum-lines"><?php foreach ($summary['lines'] as $ln): ?><span><?= e($ln) ?></span> <?php endforeach; ?></p>
  <?php if ($summary['moods'] || $summary['topics']): ?>
  <div class="dsum-chips">
    <?php foreach ($summary['moods'] as $mk => $n): ?><span class="dchip" title="기분"><?= $moods[$mk][0] ?> <?= e($moods[$mk][1]) ?> <b><?= (int) $n ?></b></span><?php endforeach; ?>
    <?php foreach ($summary['topics'] as $tn => $n): ?><span class="dchip topic" title="주제"><?= e(Diary_context::topic_icon($tn)) ?> <?= e($tn) ?> <b><?= (int) $n ?></b></span><?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
