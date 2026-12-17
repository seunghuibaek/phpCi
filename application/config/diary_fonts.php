<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 이야기 에디터 글꼴 목록 (이 파일 한 곳만 고치면 에디터 드롭다운·화면 표시·서버 허용 목록이 모두 바뀝니다)
 *
 * 키(영문 소문자·숫자·하이픈) => array(
 *     'label'  => 드롭다운에 보이는 이름,
 *     'family' => CSS font-family 값,
 *     'src'    => 'google' | 'local',
 *     'gfamily'=> (google) 구글 폰트 주소의 family 값  예) 'Nanum+Myeongjo'
 *     'file'   => (local)  assets/fonts/ 안의 woff2 파일명,
 *     'size'   => (선택) 이 글꼴은 작아 보일 때 키우는 비율  예) '1.15em'
 * )
 *
 * 새 글꼴(woff2) 추가: ① 파일을 assets/fonts/ 에 넣고 ② 아래에 한 줄 추가. (글꼴 파일의 사용 조건을 꼭 확인하세요)
 * 키를 지우면 그 글꼴로 쓴 기존 글은 기본 글꼴로 보입니다.
 * 로컬 글꼴은 용량이 커서(수백 KB) 드롭다운에서 미리보기를 하지 않고, 쓰는 글에서만 내려받습니다.
 */
$config['diary_fonts'] = array(
    // ---- 구글 폰트
    'gowun-dodum'    => array('label' => '고운돋움',       'family' => "'Gowun Dodum', sans-serif",     'src' => 'google', 'gfamily' => 'Gowun+Dodum'),
    'nanum-myeongjo' => array('label' => '나눔명조',       'family' => "'Nanum Myeongjo', serif",       'src' => 'google', 'gfamily' => 'Nanum+Myeongjo'),
    'nanum-pen'      => array('label' => '나눔손글씨 펜',  'family' => "'Nanum Pen Script', cursive",   'src' => 'google', 'gfamily' => 'Nanum+Pen+Script', 'size' => '1.3em'),
    'gaegu'          => array('label' => '개구',           'family' => "'Gaegu', cursive",              'src' => 'google', 'gfamily' => 'Gaegu', 'size' => '1.1em'),
    'black-han-sans' => array('label' => '블랙한산스',     'family' => "'Black Han Sans', sans-serif",  'src' => 'google', 'gfamily' => 'Black+Han+Sans'),
    // ---- 이 사이트에 포함한 글꼴 (assets/fonts/)
    'binggrae-samanco'   => array('label' => '빙그레 싸만코체',   'family' => "'Binggrae Samanco', sans-serif",    'src' => 'local', 'file' => 'BinggraeSamanco.woff2', 'size' => '1.25em'),
    'cafe24-supermagic'  => array('label' => '카페24 슈퍼매직',   'family' => "'Cafe24 Supermagic', sans-serif",   'src' => 'local', 'file' => 'Cafe24Supermagic-Regular-v1.0.woff2'),
    'changwon-dangam'    => array('label' => '창원단감아삭체',    'family' => "'Changwon Dangam Round', sans-serif", 'src' => 'local', 'file' => 'ChangwonDangamRound.woff2'),
    'mapo-backpacking'   => array('label' => '마포 배낭여행',     'family' => "'Mapo Backpacking', sans-serif",    'src' => 'local', 'file' => 'MapoBackpacking.woff2'),
    'mapo-dacapo'        => array('label' => '마포 다카포',       'family' => "'Mapo Dacapo', sans-serif",         'src' => 'local', 'file' => 'MapoDacapo.woff2'),
    'mapo-flowerisland'  => array('label' => '마포 꽃섬',         'family' => "'Mapo FlowerIsland', sans-serif",   'src' => 'local', 'file' => 'MapoFlowerIsland.woff2'),
    'mapo-goldenpier'    => array('label' => '마포 금빛나루',     'family' => "'Mapo GoldenPier', sans-serif",     'src' => 'local', 'file' => 'MapoGoldenPier.woff2'),
    'mapo-hongdae'       => array('label' => '마포 홍대프리덤',   'family' => "'Mapo HongdaeFreedom', sans-serif", 'src' => 'local', 'file' => 'MapoHongdaeFreedom.woff2'),
    'mapo-peacefull'     => array('label' => '마포 피스풀',       'family' => "'Mapo Peacefull', sans-serif",      'src' => 'local', 'file' => 'MapoPeacefull.woff2'),
);
