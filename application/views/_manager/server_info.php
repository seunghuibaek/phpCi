<?php
$icon = array('ok' => '✅', 'fail' => '❌', 'warn' => '⚠️', 'info' => 'ℹ️');
function si_bytes($b)
{
    $b = (float) $b;
    if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
    if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
    if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
    return number_format($b) . ' B';
}
function si_table($rows, $icon)
{
    echo '<div class="panel flush"><table class="tbl wide"><thead><tr><th style="width:28%">항목</th><th style="width:26%">값</th><th>설명</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td>' . $icon[$r['status']] . ' ' . e($r['label']) . '</td><td><b>' . e($r['value']) . '</b></td><td class="muted">' . e($r['note']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
$used = $disk['total'] !== NULL ? $disk['total'] - $disk['free'] : NULL;
$pct = $used !== NULL ? round($used / $disk['total'] * 100) : NULL;
?>
<p class="muted">서버와 DB 상태를 한눈에 보는 읽기 전용 페이지입니다. 새로고침하면 지금 상태로 다시 확인합니다.</p>

<div class="panel">
  <h2 style="margin-top:0">요약</h2>
  <p><?= $db['ok'] ? '✅ <b>DB 연결 정상</b>' : '❌ <b>DB 연결 실패</b>' ?><?= $db['ok'] && $db['size'] !== NULL ? ' · DB 크기 <b>' . e(si_bytes($db['size'])) . '</b>' : '' ?></p>
  <?php if ($pct !== NULL): ?>
  <p><?= $pct >= 90 ? '❌' : ($pct >= 75 ? '⚠️' : '✅') ?> 서버 디스크 사용 <b><?= $pct ?>%</b> (<?= e(si_bytes($used)) ?> / <?= e(si_bytes($disk['total'])) ?>, 여유 <?= e(si_bytes($disk['free'])) ?>)</p>
  <?php else: ?><p>ℹ️ 디스크 용량은 이 서버에서 확인할 수 없습니다.</p><?php endif; ?>
</div>

<h2>DB 연결</h2>
<?php if (! $db['ok']): ?>
  <div class="panel"><p>❌ <b>DB에 연결하지 못했습니다.</b></p><p class="muted"><?= e($db['error']) ?></p>
  <p class="muted">호스팅의 DB 서버 상태와 <code>application/config/local.php</code> 의 접속 정보를 확인하세요.</p></div>
<?php else: si_table($db['rows'], $icon); endif; ?>

<?php if ($db['tables']): ?>
<h2>DB 테이블별 크기 <small class="muted">(데이터+색인, 행 수는 추정치)</small></h2>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>테이블</th><th class="num">행 수(추정)</th><th class="num">크기</th></tr></thead>
  <tbody>
  <?php foreach ($db['tables'] as $t): ?>
    <tr><td><?= e($t['name']) ?></td><td class="num"><?= number_format((int) $t['n']) ?></td><td class="num"><?= e(si_bytes($t['bytes'])) ?></td></tr>
  <?php endforeach; ?>
    <tr><td><b>합계</b></td><td></td><td class="num"><b><?= e(si_bytes($db['size'])) ?></b></td></tr>
  </tbody>
</table></div>
<?php elseif ($db['ok']): ?>
<p class="muted">이 호스팅에서는 테이블 크기를 조회할 수 없습니다. (information_schema 접근 제한)</p>
<?php endif; ?>

<h2>디스크 · 용량</h2>
<div class="panel">
  <?php if ($pct !== NULL): ?>
    <p style="margin-top:0">서버 디스크 <b><?= $pct ?>%</b> 사용 · 여유 <b><?= e(si_bytes($disk['free'])) ?></b> / 전체 <?= e(si_bytes($disk['total'])) ?></p>
    <progress value="<?= (int) $pct ?>" max="100" style="width:100%"></progress>
    <p class="muted">공유 호스팅에서는 서버 전체 디스크가 보일 수 있어, 내 계정에 배정된 용량(호스팅 관리 화면)과는 다를 수 있습니다.</p>
  <?php else: ?><p class="muted" style="margin-top:0">디스크 용량을 확인할 수 없습니다.</p><?php endif; ?>
</div>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>폴더</th><th class="num">파일 수</th><th class="num">크기</th></tr></thead>
  <tbody>
  <?php foreach ($disk['folders'] as $f): ?>
    <tr><td><?= e($f['name']) ?></td>
      <?php if (! $f['exists']): ?><td class="num muted" colspan="2">폴더 없음</td>
      <?php else: ?><td class="num"><?= number_format($f['files']) ?><?= $f['capped'] ? '+' : '' ?></td><td class="num"><?= e(si_bytes($f['bytes'])) ?><?= $f['capped'] ? ' 이상' : '' ?></td><?php endif; ?></tr>
  <?php endforeach; ?>
  <?php if ($disk['diary_images']): ?>
    <tr><td>이야기 사진 (DB 기록 기준)</td><td class="num"><?= number_format((int) $disk['diary_images']['n']) ?></td><td class="num"><?= e(si_bytes($disk['diary_images']['b'])) ?></td></tr>
  <?php endif; ?>
  </tbody>
</table></div>

<?php foreach ($groups as $title => $rows): ?>
  <h2><?= e($title) ?></h2>
  <?php si_table($rows, $icon); ?>
<?php endforeach; ?>
