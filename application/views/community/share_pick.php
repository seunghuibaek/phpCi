<p class="crumb"><a href="<?= e(site_url('community')) ?>">커뮤니티</a> › <a href="<?= e(site_url('community/play')) ?>"><?= e($b['name']) ?></a> › 기록 공유</p>
<h1>🏆 기록 공유</h1>
<?php if (! $recs): ?>
  <div class="card my-empty"><p>아직 저장된 기록이 없어요.</p>
    <p class="muted">게임을 끝까지 하면 최고 기록이 마이페이지에 저장돼요. 저장은 게임이 끝나고 몇 초 뒤에 이뤄지니, 잠시 뒤 다시 눌러 보세요.</p>
    <p><a class="btn sm" href="<?= e(site_url($slug)) ?>">게임으로 돌아가기</a></p></div>
<?php else: ?>
  <p class="lead-p">공유할 기록을 고르면 글쓰기 화면에 미리 채워 드려요. 올리기 전에 내용을 확인하고 고칠 수 있어요.</p>
  <ul class="blist">
    <?php foreach ($recs as $r): ?>
    <li><span class="bl-title"><?= e($r['name']) ?> · <?= e($r['label']) ?> <b><?= e($r['text']) ?></b></span>
      <a class="btn sm" href="<?= e(site_url('community/play/write?share=' . rawurlencode('game:' . $r['key']))) ?>">이 기록으로 글쓰기</a></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
