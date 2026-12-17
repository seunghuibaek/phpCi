<?php
$write = $member ? site_url('community/meetup/write') : site_url('login?next=' . rawurlencode('/community/meetup/write'));
// 필터를 유지한 채 하나만 켜고 끄는 주소 (같은 값을 다시 누르면 해제)
$link = function ($key, $val) use ($f) {
    $p = $f; unset($p['q']);
    if ($f['q'] !== '') $p['q'] = $f['q'];
    if ($key === 'area' || $key === 'sido') { if ($key === 'area') $p['sido'] = ''; else $p['area'] = ''; }
    $p[$key] = ($f[$key] === $val) ? '' : $val;
    $p = array_filter($p, function ($v) { return $v !== '' && $v !== 0 && $v !== NULL; });
    return site_url('community/meetup') . ($p ? '?' . http_build_query($p) : '');
};
$any = FALSE; foreach ($f as $v) if ($v !== '' && $v !== 0) $any = TRUE;
$chips = array(
    array('open', 1, '모집중만'), array('when', 'today', '오늘'), array('when', 'weekend', '이번 주말'), array('area', 'metro', '서울/경기'),
    array('age', '2030', '2030'), array('fee', 'free', '무료'), array('fee', '10000', '1만원 이하'),
);
?>
<div class="dh">
  <div><h1><?= e(trim($b['icon'] . ' ' . $b['name'])) ?></h1><p class="lead-p"><?= e($b['description']) ?> 신청과 글쓰기는 로그인한 회원만 할 수 있어요.</p></div>
  <a class="btn" href="<?= e($write) ?>">✍️ 모임 만들기</a>
</div>
<?php $this->load->view('community/_tabs', array('active' => 'meetup')); ?>
<?php $this->load->view('community/_rules', array('rules_short' => TRUE)); ?>
<?php $this->load->view('meetup/_nav', array('active' => 'list')); ?>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<div class="rwrap2"><div class="fbar" role="group" aria-label="빠른 필터">
  <?php foreach ($chips as $c): $on = ($f[$c[0]] === $c[1]) || ($c[0] === 'open' && $f['open'] === 1); ?>
    <a class="fchip <?= $on ? 'on' : '' ?>" href="<?= e($link($c[0], $c[1])) ?>"><?= e($c[2]) ?></a>
  <?php endforeach; ?>
  <?php foreach ($tags as $t): ?><a class="fchip <?= $f['tag'] === $t ? 'on' : '' ?>" href="<?= e($link('tag', $t)) ?>"><?= e($t) ?></a><?php endforeach; ?>
  <?php if ($any): ?><a class="fchip all" href="<?= e(site_url('community/meetup')) ?>">✕ 필터 해제</a><?php endif; ?>
</div></div>

<form class="sform" method="get" action="<?= site_url('community/meetup') ?>" role="search">
  <?php foreach (array('when', 'area', 'age', 'fee', 'tag') as $k): if ($f[$k] !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e($f[$k]) ?>"><?php endif; endforeach; ?>
  <?php if ($f['open']): ?><input type="hidden" name="open" value="1"><?php endif; ?>
  <select name="sido" aria-label="지역" onchange="this.form.submit()">
    <option value="">전체 지역</option>
    <?php foreach ($sidos as $s): ?><option value="<?= e($s) ?>" <?= $f['sido'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="제목·지역·장소 검색" maxlength="40" aria-label="모임 검색">
  <button class="btn sm" type="submit">검색</button>
</form>

<?php if ($page === 1) $this->load->view('community/_global_notices'); ?>

<?php if (! $rows): ?>
  <div class="card my-empty"><p><?= $any ? '조건에 맞는 모임이 없어요. 필터를 줄여 보세요.' : '아직 올라온 모임이 없어요.' ?></p>
    <p><a class="btn sm" href="<?= e($write) ?>">모임 만들기</a> <a class="btn sm ghost" href="<?= e(site_url('community/meetup/wish')) ?>">원하는 모임 요청하기</a></p></div>
<?php else: ?>
  <p class="datelabel">모임 <?= number_format($total) ?>건 <?= $any ? '' : '· 모집중인 모임이 위에 보여요' ?></p>
  <ul class="mlist"><?php foreach ($rows as $r) $this->load->view('meetup/_row', array('r' => $r)); ?></ul>
  <?php
  $qp = array_filter($f, function ($v) { return $v !== '' && $v !== 0; });
  $qs = $qp ? '?' . http_build_query($qp) : '';
  if ($pages > 1): ?>
  <nav class="pager" aria-label="페이지">
    <?php if ($page > 1): ?><a href="<?= e(site_url('community/meetup' . ($page - 1 > 1 ? '/page/' . ($page - 1) : '') . $qs)) ?>">← 이전</a><?php endif; ?>
    <?php $from = max(1, $page - 4); $to = min($pages, $from + 8); $from = max(1, $to - 8);
    for ($i = $from; $i <= $to; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e(site_url('community/meetup' . ($i > 1 ? '/page/' . $i : '') . $qs)) ?>"><?= $i ?></a><?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= e(site_url('community/meetup/page/' . ($page + 1) . $qs)) ?>">다음 →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
<p class="note">성별·연령 대상과 연락처 공개 범위는 방장이 정한 안내예요. 처음 만나는 분과의 모임은 사람 많은 공개된 장소에서 하시고, 금전 요구나 이상한 권유는 글·댓글의 신고 버튼으로 알려 주세요.</p>
