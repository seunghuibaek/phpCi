<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 서버에 저장하는 게임 기록 정의.
 * 게임 JS 가 localStorage 에 저장하는 키(접두어.best|wins.매개변수)와 같은 이름을 씁니다. (assets/js/play/util.js 의 store())
 * 여기에 없는 키는 서버가 거부합니다.
 *
 *  name   : 게임 이름        url  : 게임 주소(마이페이지 링크)
 *  type   : best(최고 기록) | wins(누적 승리)
 *  unit   : time(초 -> mm:ss) score moves tries wins hits cpm ms
 *  dir    : max(클수록 좋음) | min(작을수록 좋음)
 *  limit  : 값의 허용 범위 [최소, 최대]  (비정상 값 방지)
 *  param  : level(난이도 easy/medium/hard) | size(숫자 -> N×N) | disks | range | mode | target | none
 */
$config['game_records'] = array(
    // ---- 퍼즐
    'g2048.best'     => array('name' => '2048',            'url' => 'puzzle/2048',        'type' => 'best', 'unit' => 'score', 'dir' => 'max', 'limit' => array(1, 99999999), 'param' => 'size'),
    'sudoku.best'    => array('name' => '스도쿠',          'url' => 'puzzle/sudoku',      'type' => 'best', 'unit' => 'time',  'dir' => 'min', 'limit' => array(5, 86400),    'param' => 'level'),
    'mines.best'     => array('name' => '지뢰찾기',        'url' => 'puzzle/minesweeper', 'type' => 'best', 'unit' => 'time',  'dir' => 'min', 'limit' => array(2, 86400),    'param' => 'level'),
    'nono.best'      => array('name' => '네모로직',        'url' => 'puzzle/nonogram',    'type' => 'best', 'unit' => 'time',  'dir' => 'min', 'limit' => array(2, 86400),    'param' => 'level'),
    'baseball.best'  => array('name' => '숫자야구',        'url' => 'puzzle/baseball',    'type' => 'best', 'unit' => 'tries', 'dir' => 'min', 'limit' => array(1, 100),      'param' => 'level'),
    'memory.best'    => array('name' => '카드 짝 맞추기',  'url' => 'puzzle/memory',      'type' => 'best', 'unit' => 'tries', 'dir' => 'min', 'limit' => array(1, 10000),    'param' => 'level'),
    'updown.best'    => array('name' => '업다운',          'url' => 'puzzle/updown',      'type' => 'best', 'unit' => 'tries', 'dir' => 'min', 'limit' => array(1, 100),      'param' => 'range'),
    'sliding.best'   => array('name' => '슬라이딩 퍼즐',   'url' => 'puzzle/sliding',     'type' => 'best', 'unit' => 'moves', 'dir' => 'min', 'limit' => array(1, 100000),   'param' => 'size'),
    'lights.best'    => array('name' => '라이트 아웃',     'url' => 'puzzle/lightsout',   'type' => 'best', 'unit' => 'moves', 'dir' => 'min', 'limit' => array(1, 100000),   'param' => 'size'),
    'hanoi.best'     => array('name' => '하노이 탑',       'url' => 'puzzle/hanoi',       'type' => 'best', 'unit' => 'moves', 'dir' => 'min', 'limit' => array(1, 100000),   'param' => 'disks'),
    // ---- 보드게임 (누적 승리)
    'janggi.wins'    => array('name' => '장기',            'url' => 'board/janggi',       'type' => 'wins', 'unit' => 'wins',  'dir' => 'max', 'limit' => array(1, 1000000),  'param' => 'level'),
    'othello.wins'   => array('name' => '오델로',          'url' => 'board/othello',      'type' => 'wins', 'unit' => 'wins',  'dir' => 'max', 'limit' => array(1, 1000000),  'param' => 'level'),
    'omok.wins'      => array('name' => '오목',            'url' => 'board/omok',         'type' => 'wins', 'unit' => 'wins',  'dir' => 'max', 'limit' => array(1, 1000000),  'param' => 'level'),
    'c4.wins'        => array('name' => '사목(Connect 4)', 'url' => 'board/connect4',     'type' => 'wins', 'unit' => 'wins',  'dir' => 'max', 'limit' => array(1, 1000000),  'param' => 'level'),
    // ---- 아케이드
    'mole.best'      => array('name' => '두더지 잡기',     'url' => 'arcade/mole',        'type' => 'best', 'unit' => 'score', 'dir' => 'max', 'limit' => array(1, 99999999), 'param' => 'level'),
    'melon.best'     => array('name' => '수박 게임',       'url' => 'arcade/watermelon',  'type' => 'best', 'unit' => 'score', 'dir' => 'max', 'limit' => array(1, 99999999), 'param' => 'level'),
    'tetris.best'    => array('name' => '테트리스',        'url' => 'arcade/tetris',      'type' => 'best', 'unit' => 'score', 'dir' => 'max', 'limit' => array(1, 99999999), 'param' => 'level'),
    'breakout.best'  => array('name' => '벽돌깨기',        'url' => 'arcade/breakout',    'type' => 'best', 'unit' => 'score', 'dir' => 'max', 'limit' => array(1, 99999999), 'param' => 'level'),
    'snake.best'     => array('name' => '스네이크',        'url' => 'arcade/snake',       'type' => 'best', 'unit' => 'score', 'dir' => 'max', 'limit' => array(1, 99999999), 'param' => 'level'),
    // ---- 미니게임
    'reaction.best'  => array('name' => '반응속도 테스트', 'url' => 'game/reaction',      'type' => 'best', 'unit' => 'ms',    'dir' => 'min', 'limit' => array(80, 3000),    'param' => 'none'),
    'aim.best'       => array('name' => '에임 트레이너',   'url' => 'game/aim',           'type' => 'best', 'unit' => 'hits',  'dir' => 'max', 'limit' => array(1, 300),      'param' => 'target'),
    'typing.best'    => array('name' => '타자 속도 측정기', 'url' => 'game/typing',        'type' => 'best', 'unit' => 'cpm',   'dir' => 'max', 'limit' => array(1, 2000),     'param' => 'mode'),
);

$config['game_record_levels'] = array('easy' => '초급', 'medium' => '중급', 'hard' => '고급');
$config['game_record_targets'] = array('big' => '큰 표적', 'mid' => '보통 표적', 'small' => '작은 표적');
$config['game_record_modes'] = array('ko' => '한글', 'en' => '영문');
