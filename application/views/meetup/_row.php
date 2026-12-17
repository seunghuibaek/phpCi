<?php // 모임 한 줄 카드. $r: Meetup_model::lists 한 행, $extra: 추가 글자(선택)
$joined = (int) $r['joined'];
$badges = Meetup_model::badges($r, $joined);
$st = Meetup_model::state($r, $joined);
?>
<li class="mrow <?= ($st === 'open') ? '' : 'off' ?>">
  <a class="mrow-link" href="<?= e(site_url('community/meetup/' . $r['id'])) ?>">
    <span class="mbadges"><?php foreach ($badges as $bd): ?><span class="mb <?= e($bd[0]) ?>"><?= e($bd[1]) ?></span><?php endforeach; ?></span>
    <b class="mtitle"><?= $r['tag'] !== NULL ? '<span class="ctag">' . e($r['tag']) . '</span> ' : '' ?><?= e($r['title']) ?><?= (int) $r['comment_count'] > 0 ? ' <span class="cc">[' . (int) $r['comment_count'] . ']</span>' : '' ?></b>
    <span class="mmeta">
      <span>📍 <?= e($r['sido'] . ($r['gu'] !== '' ? ' ' . $r['gu'] : '')) ?></span>
      <span>🗓 <?= e(Meetup_model::when_text($r['meet_at'])) ?></span>
      <span>👥 <?= $joined ?>/<?= (int) $r['capacity'] ?>명</span>
      <span>💰 <?= e(Meetup_model::fee_text($r['fee'])) ?></span>
      <span>🎯 <?= e(Meetup_model::target_text($r)) ?></span>
      <?php if ($r['join_mode'] === 'approval'): ?><span>✋ 방장 승인</span><?php endif; ?>
    </span>
    <span class="mfoot"><?= e($r['nickname']) ?><?= isset($extra) ? ' · ' . e($extra) : '' ?></span>
  </a>
</li>
