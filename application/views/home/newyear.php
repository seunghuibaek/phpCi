<?php
// 신년운세. $mode(index|zodiac|day), $i, $h1, $info(그해 간지), $zodiac·$stems·$intro·$samjae_note(문구), $samjae, $months, $births
$y_ = (int) $info['year'];
$base = 'year/' . $y_;
$slugs = Fortune_daily::SLUGS;
$stars = function ($n) { return '<span class="stars" aria-label="별 5개 중 ' . (int) $n . '개">' . str_repeat('★', (int) $n) . str_repeat('☆', 5 - (int) $n) . '</span>'; };
$levels = array(0 => '⚠️ 주의', 1 => '🙂 보통', 2 => '🌟 좋음');
$stemName = function ($k) { return Fortune_daily::STEMS[$k] . Fortune_daily::STEM_ELEMENT[$k]; };
// 줄마다 한 문단. "직장인: ..." 처럼 시작하면 앞부분을 굵게
$paras = function ($text) {
    $out = '';
    foreach (explode("\n", str_replace("\r", '', (string) $text)) as $line) {
        if (trim($line) === '') continue;
        $out .= '<p>' . preg_replace('/^([^:.]{2,16}): /u', '<b>$1</b><br>', e(trim($line))) . '</p>';
    }
    return $out;
};
?>
<header class="sj-hero card">
<h1><?= e($h1) ?></h1>
<p class="datelabel"><?= e($info['name']) ?>년(<?= e($info['hanja']) ?>年) · <?= e($info['color']) ?> <?= e($info['animal']) ?>의 해 · <?= $y_ ?>년 입춘(2월 4일 무렵)부터</p>
<?php if ($mode === 'index'): ?><p class="sj-lead"><?= e($intro) ?> 띠로 가볍게 보거나, 태어난 날의 일간으로 조금 더 나에게 맞춰 보세요.</p><?php endif; ?>
</header>

<nav class="tabs ft-signs" aria-label="띠별 <?= $y_ ?> 운세">
  <a class="btn<?= $mode === 'index' ? '' : ' ghost' ?>" href="<?= site_url($base) ?>">모아보기</a>
  <?php foreach ($slugs as $k => $sl): ?><a class="btn<?= $mode === 'zodiac' && $i === $k ? '' : ' ghost' ?>" href="<?= site_url($base . '/' . $sl) ?>"><?= e(Fortune_daily::ZODIAC[$k]) ?>띠</a> <?php endforeach; ?>
</nav>

<?php if ($mode === 'index'): ?>
<h2>띠별 한눈에 보기</h2>
<div class="grid">
  <?php foreach ($zodiac as $k => $z): ?>
  <a class="card" href="<?= site_url($base . '/' . $slugs[$k]) ?>">
    <h3><?= e(Fortune_daily::ZODIAC[$k]) ?>띠 <?= $stars($z['stars']) ?></h3>
    <p><?= e($z['title']) ?></p>
  </a>
  <?php endforeach; ?>
</div>

<h2>삼재에 해당하는 띠</h2>
<p><?= $y_ ?>년은
  <?php foreach ($samjae['zodiac'] as $n_ => $k): ?><?= $n_ ? '·' : '' ?><a href="<?= site_url($base . '/' . $slugs[$k]) ?>"><?= e(Fortune_daily::ZODIAC[$k]) ?>띠</a><?php endforeach; ?>가 <?= e($samjae['stage']) ?>(삼재 세 해 가운데 <?= array('들삼재' => '첫', '눌삼재' => '둘째', '날삼재' => '마지막')[$samjae['stage']] ?> 해)에 해당해요. 삼재는 조심하며 지내자는 옛 풍습이에요. <?= e($samjae_note) ?></p>

<?php else:
  $t = $mode === 'zodiac' ? $zodiac[$i] : $stems[$i];
?>
<nav class="tabs ny-toc" aria-label="이 페이지의 목차">
  <?php foreach (array('total' => '총운', 'money' => '재물', 'work' => '일·학업', 'love' => '연애·관계', 'health' => '건강', 'todo' => '실천', 'months' => '월별') + ($mode === 'zodiac' ? array('births' => '출생연도') : array()) as $id => $label): ?><a class="btn ghost sm" href="#<?= $id ?>"><?= $label ?></a> <?php endforeach; ?>
</nav>

<section class="card" id="total">
  <p><?= $stars($t['stars']) ?><?php if (! empty($t['rel'])): ?> <span class="pill"><?= e($t['rel']) ?></span><?php endif; ?></p>
  <h2><?= e($t['title']) ?></h2>
  <?= $paras($t['total']) ?>
</section>
<section class="card"><h3>🌸 상반기 (2월~7월)</h3><?= $paras($t['half1']) ?></section>
<section class="card"><h3>🍂 하반기 (8월~다음 해 1월)</h3><?= $paras($t['half2']) ?></section>
<?php foreach (array('money' => '💰 재물운', 'work' => '💼 일·학업운', 'love' => '💞 연애·인간관계', 'health' => '🌿 건강') as $key => $label): ?>
<section class="card" id="<?= $key ?>"><h3><?= $label ?></h3><?= $paras($t[$key]) ?></section>
<?php endforeach; ?>
<?php foreach (array('good' => '✨ 올해의 기회', 'care' => '⚠️ 조심할 것', 'todo' => '✅ 이렇게 해 보세요') as $key => $label): ?>
<section class="card"<?= $key === 'todo' ? ' id="todo"' : '' ?>><h3><?= $label ?></h3><ul><?php foreach ($t[$key] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul></section>
<?php endforeach; ?>
<p class="card"><b>올해의 한마디</b> · <?= e($t['line']) ?></p>

<h2 id="months">월별 흐름</h2>
<p class="note">달의 경계는 절기 기준이에요. 예를 들어 3월 운은 경칩(3월 6일 무렵)부터입니다.</p>
<?php foreach ($months as $m): ?>
<section class="card">
  <h3><?= e($m[0]) ?> <small class="muted"><?= e($m[1]) ?> · <?= e($m[2]) ?>월</small> <span class="pill"><?= $levels[$m[3]] ?></span></h3>
  <?= $paras($m[4]) ?>
</section>
<?php endforeach; ?>

<?php if ($mode === 'zodiac'): ?>
<h2 id="births"><?= e(Fortune_daily::ZODIAC[$i]) ?>띠 출생연도별 <?= $y_ ?>년</h2>
<?php foreach ($births as $y): ?>
<section class="card"><h3><?= (int) $y[0] ?>년생 <small class="muted"><?= e($y[2]) ?>년 · <?= (int) $y[1] ?>세(연 나이)</small></h3><?= $paras($y[3]) ?></section>
<?php endforeach; ?>
<p class="note">띠는 입춘(2월 4일 무렵)을 기준으로 바뀌어요. 1월~2월 초에 태어났다면 앞 해의 띠를 확인해 보세요.</p>
<?php endif; ?>
<?php endif; ?>

<h2 id="day">일간으로 보는 <?= $y_ ?> 운세</h2>
<p>일간은 태어난 날의 천간으로, 사주에서 '나'를 뜻해요. 내 일간을 모르면 <a href="<?= site_url('saju') ?>">생년월일로 사주 확인하기</a>에서 바로 알 수 있어요.</p>
<nav class="tabs" aria-label="일간별 <?= $y_ ?> 운세">
  <?php foreach (Fortune_newyear::STEM_SLUGS as $k => $sl): ?><a class="btn<?= $mode === 'day' && $i === $k ? '' : ' ghost' ?>" href="<?= site_url($base . '/day/' . $sl) ?>"><?= e($stemName($k)) ?></a> <?php endforeach; ?>
</nav>

<?php $this->load->view('partials/share_bar', array('share_title' => $h1, 'share_label' => '이 운세 공유하기')); ?>
<p class="note">전통 명리의 띠·십신 관계를 바탕으로 재미있게 풀어 쓴 콘텐츠예요. 중요한 결정과 건강 문제는 전문가와 상의하세요. <a href="<?= site_url('today') ?>">오늘의 운세</a> · <a href="<?= site_url('travel') ?>">새해에 가 볼 만한 축제</a></p>
<?php $this->load->view('partials/next_picks', array('current' => 'saju', 'mode' => 'fortune', 'heading' => '새해 운세를 봤다면')); ?>
