<?php
/**
 * 게임 화면 아래 "📸 결과 이미지 만들기 (인스타 스토리)" 버튼 (assets/js/play/story-card.js 가 그림)
 * $slug: 게임 주소(예: puzzle/sudoku)  $name: 게임 이름  $icon: 이모지  $kicker: 위쪽 작은 글씨  $tone: 색(config/games.php 의 tone)  $level: 지금 난이도
 * 기록 정의는 config/game_records.php 에서 이 주소(url)를 쓰는 항목을 모아 넘김. 기록을 저장하지 않는 게임이면 그리지 않음.
 */
$CI =& get_instance();
$CI->config->load('game_records', TRUE);
$defs = array();
foreach ((array) $CI->config->item('game_records', 'game_records') as $prefix => $d) {
    if ($d['url'] !== $slug) continue;
    $defs[] = array('prefix' => $prefix, 'unit' => $d['unit'], 'dir' => $d['dir'], 'type' => $d['type'], 'param' => $d['param']);
}
if (! $defs) return;
$cfg = array(
    'slug' => $slug, 'name' => $name, 'emoji' => isset($icon) ? $icon : '🎮', 'kicker' => isset($kicker) ? $kicker : '🎮 놀이터', 'tone' => isset($tone) ? $tone : '',
    'level' => isset($level) ? (string) $level : '', 'defs' => $defs,
    'labels' => array(
        'level' => $CI->config->item('game_record_levels', 'game_records'),
        'target' => $CI->config->item('game_record_targets', 'game_records'),
        'mode' => $CI->config->item('game_record_modes', 'game_records'),
    ),
    'file' => preg_replace('/[^a-z0-9]+/i', '-', $slug),
);
?>
<div class="story-box" data-story="<?= e(json_encode($cfg, JSON_UNESCAPED_UNICODE)) ?>"></div>
<script type="module" src="<?= asset('assets/js/play/story-card.js') ?>"></script>
