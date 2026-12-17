<h1>일별 박스오피스</h1>
<?php $this->load->view('partials/show_tabs', array('active' => 'movies')); ?>
<?php if (! $rows): ?>
  <p id="err" role="alert" class="pg-movies-err">박스오피스 데이터가 아직 없습니다. 잠시 후 다시 확인해 주세요.</p>
<?php else: ?>
  <p class="datelabel">기준일 <?= e($date) ?><?= $updated_at ? ' · ' . e(substr($updated_at, 0, 16)) . ' 업데이트' : '' ?></p>
  <p><?= e(movie_overview_story($rows, $date)) ?></p>
  <?php $max = 1; foreach ($rows as $r) $max = max($max, (int) $r['audi_cnt']); ?>
  <ol class="bo-list">
    <?php foreach ($rows as $r): $info = isset($infos[$r['movie_cd']]) ? $infos[$r['movie_cd']] : NULL; $poster = $info ? safe_img($info['poster']) : ''; ?>
    <li class="card bo-row">
      <div class="bo-rank"><?= (int) $r['rank_no'] ?></div>
      <?php if ($poster !== ''): ?><img class="bo-thumb" src="<?= e($poster) ?>" alt="<?= e($r['name']) ?> 포스터" width="56" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
      <div class="bo-body">
        <a href="<?= site_url('movies/' . $r['movie_cd']) ?>"><b><?= e($r['name']) ?></b></a>
        <span class="bo-chg <?= $r['is_new'] ? 'new' : ($r['rank_inten'] > 0 ? 'up' : ($r['rank_inten'] < 0 ? 'down' : '')) ?>"><?= e(rank_change($r)) ?></span>
        <div class="bo-bar"><span style="width:<?= round($r['audi_cnt'] / $max * 100, 1) ?>%"></span></div>
        <div class="bo-meta">일 관객 <?= e(people($r['audi_cnt'])) ?> · 누적 <?= e(people($r['audi_acc'])) ?></div>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>
<p class="note">박스오피스 정보는 매일 오전 6시에 영화진흥위원회 영화관입장권통합전산망 오픈 API에서 가져와 갱신합니다. 가장 최근에 집계된 날짜 기준이며 집계 시점에 따라 실제와 다를 수 있습니다.</p>
