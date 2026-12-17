<section class="panel flush">
  <h2 class="pad">박스오피스 (<?= $movies ? e($movies[0]['target_date']) : '데이터 없음' ?>)</h2>
  <?php if ($movies): ?>
  <table class="tbl wide"><thead><tr><th class="num">순위</th><th>영화</th><th>변동</th><th class="num">일 관객</th><th class="num">누적 관객</th><th class="num">스크린</th></tr></thead><tbody>
  <?php foreach ($movies as $r): ?><tr><td class="num"><?= (int) $r['rank_no'] ?></td><td><a href="<?= site_url('movies/' . $r['movie_cd']) ?>" target="_blank" rel="noopener"><?= e($r['name']) ?></a></td><td><?= e(rank_change($r)) ?></td><td class="num"><?= number_format($r['audi_cnt']) ?></td><td class="num"><?= number_format($r['audi_acc']) ?></td><td class="num"><?= number_format($r['scrn_cnt']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php else: ?><p class="muted pad">아직 수집된 순위가 없습니다. <a href="<?= mgr_url('api') ?>">API 갱신</a>에서 영화 순위를 갱신하세요.</p><?php endif; ?>
</section>

<section class="panel flush">
  <div class="panel-head pad"><h2>축제·행사 (<?= number_format($total) ?>건)</h2>
    <form method="get" class="filters"><input type="search" name="q" value="<?= e($q) ?>" placeholder="행사명 검색"><button class="btn sm ghost">검색</button></form></div>
  <p class="muted pad">잘못된 정보나 부적절한 행사는 ‘숨김’으로 사이트에서 뺄 수 있습니다. 숨겨도 다음 갱신 때 다시 나타나지 않습니다.</p>
  <table class="tbl wide"><thead><tr><th>행사</th><th>지역</th><th>기간</th><th>상태</th><th></th></tr></thead><tbody>
  <?php foreach ($fests as $f): $st = place_status($f, $today); ?>
    <tr class="<?= $f['hidden'] ? 'dim' : '' ?>"><td><a href="<?= site_url('travel/festival/' . $f['contentid']) ?>" target="_blank" rel="noopener"><?= e($f['title']) ?></a><?= $f['overview'] ? '' : ' <span class="pill draft">설명 없음</span>' ?></td>
      <td><?= e(region_label($f['region'], $regions)) ?></td><td><?= e(place_period($f)) ?></td>
      <td><span class="pill <?= $st === 'ongoing' ? 'ok' : ($st === 'upcoming' ? 'info' : 'draft') ?>"><?= array('ongoing' => '진행 중', 'upcoming' => '예정', 'ended' => '종료')[$st] ?></span><?= $f['hidden'] ? ' <span class="pill fail">숨김</span>' : '' ?></td>
      <td class="row-actions"><form method="post" action="<?= mgr_url('data/hide/' . $f['contentid']) ?>"><?= csrf_input($csrf) ?><button class="linkbtn"><?= $f['hidden'] ? '다시 보이기' : '숨김' ?></button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php if ($pages > 1): ?><nav class="pager"><?php for ($i = 1; $i <= min($pages, 40); $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query(array('q' => $q, 'page' => $i))) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
</section>
