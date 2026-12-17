<?php
$scopeUrl = function ($c) { return site_url('show/rank') . ($c !== 'ALL' ? '?c=' . $c : ''); };
?>
<h1>공연 예매 순위 TOP</h1>
<?php $this->load->view('partials/show_tabs', array('active' => 'rank')); ?>
<?php if ($meta_rank): ?>
<p class="datelabel"><?= e(show_ymd($meta_rank['rank_from'])) ?> ~ <?= e(show_ymd($meta_rank['rank_to'])) ?> 예매 기준 · <?= e(substr($meta_rank['fetched_at'], 0, 16)) ?> 갱신</p>
<?php endif; ?>
<p>최근 일주일 동안 예매가 많았던 공연 순위입니다. 장르를 골라 보세요. 순위는 매일 아침 한 번 갱신됩니다.</p>

<div class="rwrap2"><div class="fbar" role="group" aria-label="장르 선택">
  <?php foreach ($scopes as $c => $label): ?>
    <a class="fchip <?= $scope === $c ? 'on' : '' ?>" href="<?= e($scopeUrl($c)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div></div>

<?php if ($rows): ?>
<ol class="rank-list">
  <?php foreach ($rows as $r):
      $img = show_img($r['poster']);
      $linked = $r['in_shows'] !== NULL && (int) $r['hidden'] === 0;
      $pl = show_price_label(array('price_min' => $r['price_min']));
      $tag = $linked ? 'a' : 'div';
  ?>
  <li class="rank-item <?= (int) $r['rnum'] <= 3 ? 'top' : '' ?>">
    <<?= $tag ?> class="rank-row" <?= $linked ? 'href="' . e(site_url('show/' . $r['show_id'])) . '"' : '' ?>>
      <span class="rank-no"><?= (int) $r['rnum'] ?></span>
      <span class="rank-img"><?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="<?= e($r['title']) ?> 포스터" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="noimg" aria-hidden="true">🎭</span><?php endif; ?></span>
      <span class="rank-body">
        <b><?= e($r['title']) ?></b>
        <span class="pmeta"><?= e($r['genre']) ?> · <?= e($r['area']) ?> · <?= e($r['venue']) ?></span>
        <span class="pmeta"><?= e(str_replace('~', ' ~ ', $r['period'])) ?><?= $r['perf_cnt'] ? ' · 집계 기간 ' . (int) $r['perf_cnt'] . '회 공연' : '' ?><?= $r['seats'] ? ' · ' . number_format((int) $r['seats']) . '석' : '' ?></span>
        <?php if ($pl !== ''): ?><span class="pprice"><?= e($pl) ?></span><?php endif; ?>
      </span>
    </<?= $tag ?>>
  </li>
  <?php endforeach; ?>
</ol>
<?php else: ?>
<p class="empty">아직 불러온 예매 순위가 없어요.</p>
<?php endif; ?>

<p class="note">데이터 출처: 공연예술통합전산망(KOPIS, <a href="https://www.kopis.or.kr" target="_blank" rel="noopener">www.kopis.or.kr</a>) 오픈 API 예매상황판. 순위는 KOPIS 에 연계된 예매처의 집계 기준이며 실제 판매량과 다를 수 있습니다.</p>
