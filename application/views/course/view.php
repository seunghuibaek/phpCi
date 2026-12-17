<?php
// 주말 나들이 코스. $c: Course_builder::route() (stops, total_km, weekend, title), $names: 정류장 이름
$stops = $c['stops'];
?>
<p class="crumb"><a href="<?= site_url('travel') ?>">여행</a> › 나들이 코스</p>
<h1>🧭 <?= e($c['title']) ?></h1>
<?php if (! $stops): ?>
  <div class="card course-empty"><p>코스에 넣을 장소를 찾지 못했어요. 축제나 여행지 상세 화면의 <b>🧭 주말 나들이 코스 만들기</b>에서 다시 골라 주세요.</p>
    <p><a class="btn sm" href="<?= site_url('travel/list') ?>">진행 중인 축제 보기</a></p></div>
<?php else: ?>
  <p class="course-sum"><b><?= e($c['weekend']) ?></b> · <?= count($stops) ?>곳<?= $c['total_km'] !== '' ? ' · 이동 약 ' . e($c['total_km']) : '' ?></p>
  <ol class="course-list">
    <?php foreach ($stops as $i => $s): ?>
      <?php if ($s['leg']): ?>
        <li class="course-leg<?= $s['leg']['far'] ? ' far' : '' ?>" aria-label="이동"><span><?= e($s['leg']['mode']) ?> 약 <?= e($s['leg']['time']) ?> · <?= e($s['leg']['km']) ?><?= $s['leg']['far'] ? ' — 멀어서 하루 코스로는 빠듯해요' : '' ?></span> <a href="<?= e($s['leg']['route']) ?>" target="_blank" rel="noopener nofollow">길찾기 ↗</a></li>
      <?php endif; ?>
      <li class="course-stop k-<?= e($s['kind']) ?>">
        <span class="cs-no" aria-hidden="true"><?= $i + 1 ?></span>
        <a class="cs-img" href="<?= e($s['url']) ?>" tabindex="-1" aria-hidden="true"><?php if ($s['img'] !== ''): ?><img src="<?= e($s['img']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span><?= $s['icon'] ?></span><?php endif; ?></a>
        <div class="cs-body">
          <span class="cs-kind"><?= $s['icon'] ?> <?= e($s['label']) ?></span>
          <a class="cs-title" href="<?= e($s['url']) ?>"><?= e($s['title']) ?></a>
          <?php if ($s['meta'] !== ''): ?><small class="cs-meta"><?= e($s['meta']) ?></small><?php endif; ?>
          <?php if ($s['weekend'] === 'off'): ?><small class="cs-warn">⚠️ <?= e($c['when']) ?>에는 열리지 않아요. 기간을 확인하세요.</small><?php elseif ($s['weekend'] === 'ok'): ?><small class="cs-ok">✓ <?= e($c['when']) ?>에 열려요</small><?php endif; ?>
          <?php $ml = map_links($s['title'], $s['lat'] ?: NULL, $s['lng'] ?: NULL, $s['addr']); if ($ml): ?><p class="maplinks"><?= map_links_html($ml) ?></p><?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
  <p class="note">이동 시간은 직선거리로 어림한 값이라 길 사정·교통에 따라 달라요. 축제·공연 일정과 가게 영업시간은 출발 전 공식 안내에서 꼭 확인하세요.</p>
  <?php $this->load->view('partials/share_bar', array('share_url' => site_url('course') . '?' . http_build_query(array_filter(array('s' => array_values($save['keys']), 't' => $save['title'], 'd' => $save['d']), function ($v) { return $v !== '' && $v !== array(); })), 'share_title' => $c['title'] . ': ' . implode(' → ', $names), 'share_label' => '같이 갈 사람에게 코스 공유하기')); ?>
  <?php if (! empty($save) && $save['ready']): ?>
  <section class="card course-save" aria-label="내 코스로 저장">
    <?php if ($save['flash_err'] !== ''): ?><p class="course-save-err" role="alert"><?= e($save['flash_err']) ?></p><?php endif; ?>
    <?php if ($save['member']): ?>
      <form method="post" action="<?= site_url('course/save') ?>">
        <input type="hidden" name="csrf_token" value="<?= e($save['csrf']) ?>">
        <?php foreach ($save['keys'] as $k): ?><input type="hidden" name="s[]" value="<?= e($k) ?>"><?php endforeach; ?>
        <input type="hidden" name="t" value="<?= e($save['title']) ?>"><input type="hidden" name="d" value="<?= e($save['d']) ?>">
        <button class="btn" type="submit">⭐ 내 코스로 저장</button>
        <small class="muted">마이페이지 &gt; <a href="<?= site_url('mypage/courses') ?>">내 나들이 코스</a>에서 다시 볼 수 있어요.</small>
      </form>
    <?php else: ?>
      <p><a class="btn ghost sm" href="<?= e($save['login']) ?>">로그인하고 내 코스로 저장</a> <small class="muted">로그인하지 않아도 위의 공유 버튼이나 이 화면의 주소(링크)로 코스를 나눌 수 있어요. 저장은 회원만 할 수 있어요.</small></p>
    <?php endif; ?>
  </section>
  <?php endif; ?>
  <p class="course-again"><a class="btn ghost sm" href="<?= e($stops[0]['url']) ?>#course">다른 곳으로 다시 만들기</a></p>
<?php endif; ?>
