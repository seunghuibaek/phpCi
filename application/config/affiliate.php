<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 제휴 링크 (링크프라이스 딥링크). 축제 상세의 "숙소·즐길 거리" 박스(views/partials/stay_box.php)가 씀.
 *
 * 링크 모양: affiliate_url 의 {m}=제휴사, {tu}=이동할 주소(URL 인코딩)   ← a= 는 공개되는 제휴 ID(링크마다 노출되는 값)
 * 'target' 의 {q} 자리에 지역 검색어가 들어갑니다. kw 에 있는 지역(광역시·제주)은 그 이름으로, 없으면 장소 주소의 "도 시·군"(충청북도 괴산군 → 충북 괴산)으로 검색해요. 주소에서도 못 뽑으면 관리자 > 설정의 대표 링크로 대신 연결해요.
 * 지역을 늘리려면 해당 사이트에서 그 검색어로 결과가 제대로 나오는지 먼저 확인하고 kw 에 추가하세요.
 */
$config['affiliate_url'] = 'https://linkmoa.kr/click.php?m={m}&a=A100711023&l=9999&l_cd1=3&l_cd2=0&tu={tu}';

$config['affiliate_merchants'] = array(
    'myrealtrip' => array(
        'label' => '마이리얼트립', 'noun' => '여행',   // 통합 검색(투어·티켓·숙소)
        'setting' => 'affiliate_act_url',
        'target' => 'https://www.myrealtrip.com/search?q={q}',
        'kw' => array('서울' => '서울', '부산' => '부산', '대구' => '대구', '인천' => '인천', '대전' => '대전', '울산' => '울산', '세종' => '세종', '제주' => '제주도'),
    ),
);

// 쿠팡 파트너스 다이나믹 배너 (views/partials/coupang_box.php). 값은 파트너스에서 받은 배너 코드 그대로 (공개되는 값).
// 비우면(array()) 광고가 모든 화면에서 사라집니다.
$config['coupang_banner'] = array('id' => 1063891, 'template' => 'carousel', 'trackingCode' => 'AF4033959', 'width' => 680, 'height' => 140);
