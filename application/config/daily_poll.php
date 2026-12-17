<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 1일 1투표 (밸런스 게임) 질문. libraries/Daily_poll.php 가 날짜마다 하나를 고릅니다.
 *  - pinned: 'MM-DD' => 질문 키 — 그날은 이 질문 (명절·기념일)
 *  - questions: 키 => array(q, a, b, a_url, b_url, icon)
 *      a / b      : 두 선택지 (짧게)
 *      a_url/b_url: (선택) 투표한 뒤 "보러 가기"로 이어 줄 사이트 안 주소
 *    pinned 가 없는 날은 키 순서대로 하루에 하나씩 돌아갑니다(목록 길이만큼 지나면 반복).
 * 키는 한 번 쓰면 바꾸지 마세요(지난 투표 기록이 키로 남습니다). 새 질문은 목록 끝에 추가하세요.
 */
$config['daily_poll_pinned'] = array(
    '12-24' => 'xmas_eve',
    '12-25' => 'xmas_day',
    '12-31' => 'year_end',
    '01-01' => 'sunrise',
);

$config['daily_poll'] = array(
    'date_show'    => array('icon' => '🎭', 'q' => '연말 공연 데이트, 어떤 걸 볼까요?', 'a' => '뮤지컬', 'b' => '연극', 'a_url' => 'show?genre=%EB%AE%A4%EC%A7%80%EC%BB%AC', 'b_url' => 'show?genre=%EC%97%B0%EA%B7%B9'),
    'winter_trip'  => array('icon' => '❄️', 'q' => '겨울 여행, 어디로 갈까요?', 'a' => '따뜻한 온천·찜질방', 'b' => '눈 내리는 설산', 'a_url' => 'travel/guide/hotspring', 'b_url' => 'travel/guide/winter'),
    'fortune_type' => array('icon' => '🔮', 'q' => '운세를 볼 때 나는?', 'a' => '좋은 것만 믿는다', 'b' => '나쁜 것도 조심한다', 'a_url' => 'today', 'b_url' => 'today'),
    'game_type'    => array('icon' => '🎮', 'q' => '잠깐 쉬는 시간, 하고 싶은 게임은?', 'a' => '머리 쓰는 퍼즐', 'b' => '손맛 나는 아케이드', 'a_url' => 'puzzle', 'b_url' => 'arcade'),
    'festival'     => array('icon' => '🎪', 'q' => '축제에 가면 제일 먼저 하는 건?', 'a' => '먹거리 부스 탐방', 'b' => '공연·체험 프로그램', 'a_url' => 'travel/list', 'b_url' => 'travel/list'),
    'movie_seat'   => array('icon' => '🎬', 'q' => '영화관 좌석, 어디가 좋아요?', 'a' => '스크린 가까운 앞쪽', 'b' => '전체가 보이는 뒤쪽', 'a_url' => 'movies', 'b_url' => 'movies'),
    'travel_plan'  => array('icon' => '🧳', 'q' => '여행 계획은?', 'a' => '분 단위로 꼼꼼하게', 'b' => '가서 발길 닿는 대로', 'a_url' => 'travel/guide', 'b_url' => 'travel/guide'),
    'morning'      => array('icon' => '☀️', 'q' => '주말 아침, 나는?', 'a' => '일찍 일어나 나들이', 'b' => '늦잠이 최고의 휴식', 'a_url' => 'travel/list', 'b_url' => 'diary'),
    'sea_mountain' => array('icon' => '🏞️', 'q' => '휴가지로 더 끌리는 곳은?', 'a' => '바다', 'b' => '산', 'a_url' => 'travel/guide/beach', 'b_url' => 'travel/guide/forest'),
    'concert'      => array('icon' => '🎵', 'q' => '공연을 볼 때 더 좋은 건?', 'a' => '신나게 떼창하는 콘서트', 'b' => '조용히 몰입하는 클래식', 'a_url' => 'show', 'b_url' => 'show'),
    'food_street'  => array('icon' => '🍢', 'q' => '여행지에서 꼭 가는 곳은?', 'a' => '전통시장·야시장', 'b' => '유명 맛집 골목', 'a_url' => 'travel/guide/market', 'b_url' => 'travel/guide/foodstreet'),
    'test_trust'   => array('icon' => '🧩', 'q' => '심리테스트 결과, 얼마나 믿어요?', 'a' => '꽤 맞는 것 같다', 'b' => '그냥 재미로 본다', 'a_url' => 'test', 'b_url' => 'test'),
    'photo'        => array('icon' => '📸', 'q' => '여행 사진, 나는 주로?', 'a' => '풍경을 찍는다', 'b' => '사람을 찍는다', 'a_url' => 'travel/guide', 'b_url' => 'community/travel'),
    'rain_day'     => array('icon' => '☔', 'q' => '비 오는 휴일에 하고 싶은 건?', 'a' => '집에서 영화 몰아보기', 'b' => '실내 전시·공연 보러 가기', 'a_url' => 'movies', 'b_url' => 'show'),
    'lotto'        => array('icon' => '🎱', 'q' => '로또 1등에 당첨되면 제일 먼저?', 'a' => '조용히 출근한다', 'b' => '바로 여행을 떠난다', 'a_url' => 'lotto', 'b_url' => 'travel/guide'),
    'wordle'       => array('icon' => '🟩', 'q' => '데일리 퀴즈, 언제 풀어요?', 'a' => '자정에 바로', 'b' => '하루 중 여유 있을 때', 'a_url' => 'daily', 'b_url' => 'daily'),
    'season_pick'  => array('icon' => '🍂', 'q' => '여행하기 가장 좋은 계절은?', 'a' => '봄·가을', 'b' => '여름·겨울', 'a_url' => 'season', 'b_url' => 'season'),
    'with_whom'    => array('icon' => '👫', 'q' => '축제·공연, 누구랑 가는 게 좋아요?', 'a' => '친구·연인과 함께', 'b' => '혼자 편하게', 'a_url' => 'community/meetup', 'b_url' => 'show'),
    'saju'         => array('icon' => '🧭', 'q' => '사주에서 가장 궁금한 건?', 'a' => '재물운', 'b' => '연애운', 'a_url' => 'saju', 'b_url' => 'saju'),
    'night_view'   => array('icon' => '🌃', 'q' => '야경 명소, 어떤 게 좋아요?', 'a' => '화려한 빛축제', 'b' => '조용한 전망대', 'a_url' => 'season', 'b_url' => 'travel/guide'),
    'snack'        => array('icon' => '🍿', 'q' => '영화관 간식은?', 'a' => '달콤한 캐러멜 팝콘', 'b' => '짭짤한 오리지널 팝콘', 'a_url' => 'movies', 'b_url' => 'movies'),
    'board_game'   => array('icon' => '♟️', 'q' => '컴퓨터와 한 판 붙는다면?', 'a' => '오목', 'b' => '장기', 'a_url' => 'board/omok', 'b_url' => 'board/janggi'),
    'diary'        => array('icon' => '📔', 'q' => '하루를 기록하는 방법은?', 'a' => '글로 쓰는 일기', 'b' => '사진 한 장', 'a_url' => 'diary', 'b_url' => 'diary'),
    'island'       => array('icon' => '🏝️', 'q' => '섬 여행, 더 가고 싶은 곳은?', 'a' => '제주처럼 큰 섬', 'b' => '배 타고 가는 작은 섬', 'a_url' => 'travel/guide/island', 'b_url' => 'travel/guide/island'),
    'ticket'       => array('icon' => '🎫', 'q' => '보고 싶은 공연 티켓, 나는?', 'a' => '오픈하자마자 예매', 'b' => '후기 보고 천천히', 'a_url' => 'show/rank', 'b_url' => 'show'),
    'spicy'        => array('icon' => '🌶️', 'q' => '추운 날 생각나는 음식은?', 'a' => '얼큰한 국물', 'b' => '따끈한 호떡·붕어빵', 'a_url' => 'travel/guide/foodstreet', 'b_url' => 'travel/guide/market'),
    'mbti_ei'      => array('icon' => '🔋', 'q' => '에너지를 충전하는 방법은?', 'a' => '사람들과 어울리기', 'b' => '혼자만의 시간', 'a_url' => 'test/mbti', 'b_url' => 'test/mbti'),
    'firework'     => array('icon' => '🎆', 'q' => '불꽃놀이, 어디서 볼까요?', 'a' => '현장에서 북적북적', 'b' => '멀리서 여유롭게', 'a_url' => 'travel/list', 'b_url' => 'travel/list'),
    // 날짜 고정 질문 (pinned)
    'xmas_eve'     => array('icon' => '🎄', 'q' => '크리스마스이브, 어떻게 보낼까요?', 'a' => '북적이는 크리스마스 축제', 'b' => '집에서 케이크와 영화', 'a_url' => 'season/christmas', 'b_url' => 'movies'),
    'xmas_day'     => array('icon' => '🎅', 'q' => '크리스마스 선물로 더 좋은 건?', 'a' => '갖고 싶던 물건', 'b' => '함께하는 경험(공연·여행)', 'a_url' => 'season/christmas', 'b_url' => 'show'),
    'year_end'     => array('icon' => '🔔', 'q' => '한 해의 마지막 밤, 나는?', 'a' => '제야의 종·카운트다운 보러', 'b' => '집에서 조용히 마무리', 'a_url' => 'season/newyear', 'b_url' => 'saju'),
    'sunrise'      => array('icon' => '🌅', 'q' => '새해 첫날, 해돋이 보러 가요?', 'a' => '당연히 가야지!', 'b' => '따뜻한 이불 속이 최고', 'a_url' => 'season/newyear', 'b_url' => 'saju'),
);
