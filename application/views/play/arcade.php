<?php
$hasLevels = ! empty($game['levels']);
?>
<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › <a href="<?= site_url($group) ?>"><?= e($group_name) ?></a> › <?= e($game['name']) ?></p>
<h1><?= $game['icon'] ?> <?= e($game['name']) ?><?= $level_label !== '' ? ' <span class="pill">' . e($level_label) . '</span>' : '' ?></h1>
<p class="lead-p"><?= e($game['desc']) ?>.<?= $hasLevels ? ' ' . e($game['levels'][$level][1]) : '' ?></p>

<?php if ($hasLevels): ?>
<nav class="lvtabs" aria-label="난이도 선택">
  <?php foreach ($game['levels'] as $lv => $info): ?>
    <a href="<?= site_url($key . '/' . $lv) ?>" class="<?= $lv === $level ? 'on' : '' ?>"><?= e($info[0]) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php $CI =& get_instance(); $CI->load->model('board_model'); $playOn = $CI->board_model->ready() && $CI->board_model->board('play'); ?>
<div id="game" class="gx" data-game="<?= e($game['slug']) ?>" data-level="<?= e($level) ?>" data-base="<?= e(asset('assets/js/games/boot.js')) ?>"<?= $playOn ? ' data-community-write="' . e(site_url('community/play/write')) . '" data-login-url="' . e(site_url('login')) . '" data-member="' . (! empty($member) ? '1' : '0') . '"' : '' ?>>
  <noscript><p class="note">이 게임은 JavaScript가 필요합니다.</p></noscript>
</div>
<?php $this->load->view('play/_story_btn', array('slug' => $key, 'name' => $game['name'], 'icon' => $game['icon'], 'kicker' => '🎮 놀이터 · ' . $group_name, 'tone' => isset($game['tone']) ? $game['tone'] : '', 'level' => $level)); ?>
<?php $this->load->view('community/_share_btn', array('slug' => $key)); ?>
<?php $this->load->view('partials/next_picks', array('current' => $key, 'heading' => '한 판 끝났다면 이것도 해 보세요')); ?>

<section class="prose">
  <h2><?= e($game['name']) ?> 소개</h2>
  <p><?= e($game['about']) ?></p>
  <h2>게임 방법</h2>
  <ol><?php foreach ($game['howto'] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ol>
  <h2>공략 팁</h2>
  <ul><?php foreach ($game['tips'] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
  <?php if ($hasLevels): ?>
  <h2>난이도 안내</h2>
  <ul><?php foreach ($game['levels'] as $lv => $info): ?><li><a href="<?= site_url($key . '/' . $lv) ?>"><b><?= e($info[0]) ?></b></a> — <?= e($info[1]) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <p class="note">기록(최고 점수·클리어 시간)은 내 브라우저에 저장됩니다. 로그인한 회원은 최고 기록이 마이페이지에도 자동으로 저장돼요.</p>
</section>

<?php if ($related): ?>
<div class="sec-head"><h2>다른 <?= e($group_name) ?> 게임</h2><a href="<?= site_url($group) ?>">전체 보기 →</a></div>
<div class="grid three">
  <?php foreach ($related as $it): ?>
    <a class="card play-card <?= e($it['tone']) ?>" href="<?= site_url($it['slug']) ?>"><span class="si"><?= $it['icon'] ?></span><b><?= e($it['title']) ?></b><p><?= e($it['desc']) ?></p><span class="go">시작하기 →</span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script type="module" src="<?= asset('assets/js/games/boot.js') ?>"></script>
