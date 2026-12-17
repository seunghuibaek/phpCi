<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 커뮤니티 허브의 대분류(상단 탭). 게시판은 board_key 로 묶습니다.
 *  - 여기에 없는 게시판(관리자에서 새로 만든 것)은 자동으로 마지막 '기타' 그룹에 들어갑니다.
 *  - 그룹 안의 게시판이 하나도 노출되지 않으면 그 그룹 탭은 보이지 않습니다.
 *  - 순서는 아래 배열 순서, 그룹 안 게시판 순서는 관리자 > 게시판의 순서를 따릅니다.
 */
$config['board_groups'] = array(
    'life'    => array('name' => '일상·수다',  'boards' => array('diary', 'free', 'oneline', 'humor')),
    'culture' => array('name' => '여행·공연',  'boards' => array('review', 'travel', 'meetup')),
    'play'    => array('name' => '놀이·운세',  'boards' => array('play', 'fortune')),
    'help'    => array('name' => '안내·문의',  'boards' => array('notice', 'qna')),
);
$config['board_group_etc'] = '기타';
