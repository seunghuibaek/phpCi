<?php
// 타로 카드 한 장의 뜻. $c 카드, $i 번호, $cards 전체
$n = count($cards);
$prev = $cards[($i + $n - 1) % $n];
$next = $cards[($i + 1) % $n];
?>
<header class="sj-hero card">
<h1><?= e($c['name']) ?> 카드 뜻</h1>
<figure class="tarot-face">
  <img src="<?= e($c['img']) ?>" width="480" height="716" alt="<?= e('타로 ' . $c['name'] . ' 카드 그림') ?>">
  <figcaption><?= e($c['num']) ?> · <?= e($c['name']) ?></figcaption>
</figure>
<p class="note"><?= e($c['en']) ?> · <?= e($c['keys']) ?></p>
<p class="sj-lead"><?= e($c['about']) ?></p>
</header>

<?php foreach (array('up' => '⬆️ 정방향', 'rev' => '⬇️ 역방향') as $side => $title): ?>
<section class="card story">
  <h2><?= $title ?></h2>
  <?php foreach (array('total' => '오늘의 운', 'love' => '연애·관계', 'money' => '재물', 'work' => '일·학업') as $key => $label): ?>
  <h3><?= $label ?></h3>
  <p><?= e($c[$side][$key]) ?></p>
  <?php endforeach; ?>
</section>
<?php endforeach; ?>
<p class="card"><b>카드가 건네는 말</b> · <?= e($c['advice']) ?></p>

<p><a class="btn" href="<?= site_url('tarot') ?>">🃏 나도 오늘의 카드 뽑아보기</a></p>
<p><a href="<?= site_url('tarot/' . $prev['slug']) ?>">← <?= e($prev['name']) ?></a> · <a href="<?= site_url('tarot/' . $next['slug']) ?>"><?= e($next['name']) ?> →</a></p>
<?php $this->load->view('partials/share_bar', array('share_title' => '타로 ' . $c['name'] . ' 카드 뜻', 'share_label' => '이 카드 공유하기')); ?>
<p class="note">재미로 즐기는 콘텐츠예요.</p>
