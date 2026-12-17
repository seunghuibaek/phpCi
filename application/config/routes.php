<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'home';
$route['404_override'] = 'errors_page';
$route['translate_uri_dashes'] = FALSE;

// ---- 관리자: 주소는 /_manager (직관적인 /admin 대신 사용) ----
$route['_manager'] = '_manager/dashboard';  // 나머지 /_manager/* 는 controllers/_manager 폴더로 자동 연결

// ---- 오늘의 운세 / 사주 ----
$route['today'] = 'today';
$route['week'] = 'week';
$route['year'] = 'newyear/latest';
$route['year/(\d{4})'] = 'newyear/index/$1';
$route['year/(\d{4})/day/([a-z]+)'] = 'newyear/day/$1/$2';
$route['year/(\d{4})/([a-z]+)'] = 'newyear/zodiac/$1/$2';
$route['saju'] = 'saju';
$route['saju/match'] = 'saju/match';
$route['tarot'] = 'tarot';
$route['tarot/([a-z-]+)'] = 'tarot/card/$1';

// ---- 영화 ----
$route['movies'] = 'movies';
$route['movies/(:any)'] = 'movies/detail/$1';

// ---- 여행·축제 ----
$route['travel'] = 'travel/lists';            // /travel/ 은 행사 목록이 먼저 나옴
$route['travel/calendar'] = 'travel/calendar';
$route['travel/near'] = 'travel/near';
$route['travel/near_list'] = 'travel/near_list';
$route['travel/guide'] = 'travel/guide';
$route['travel/guide/([a-z]+)'] = 'travel/theme/$1';
$route['travel/wellness'] = 'travel/wellness';
$route['travel/wellness/(w-[a-z]+)'] = 'travel/wellness/$1';
$route['travel/list'] = 'travel/lists';
$route['travel/month/(:any)'] = 'travel/month/$1';
$route['travel/region/([^/]+)/(\d{4}-\d{2})'] = 'travel/region_month/$1/$2';   // 지역 × 월 허브
$route['travel/weekend'] = 'travel/weekend';                   // 이번 주말 (전국)
$route['travel/weekend/([^/]+)'] = 'travel/weekend/$1';        // 이번 주말 (지역)
$route['travel/region/(:any)'] = 'travel/region/$1';
$route['travel/festival/(:any)'] = 'travel/festival/$1';
$route['travel/place/(:any)'] = 'travel/place/$1';
$route['exhibit'] = 'exhibit/index';             // 전시 (공연·영화 > 전시 탭)
$route['exhibit/(:num)'] = 'exhibit/detail/$1';
$route['show'] = 'show/index';
$route['search'] = 'search/index';   // 통합 검색 (헤더 검색 "전체")
$route['season'] = 'season/index';    // 시즌 기획 허브 (config/seasons.php)
$route['course'] = 'course/index';
$route['course/save'] = 'course/save';              // 회원: 코스 저장 (POST)
$route['course/delete/(:num)'] = 'course/delete/$1'; // 회원: 저장한 코스 삭제 (POST)
$route['mypage/courses'] = 'course/mine';          // 마이페이지 > 내 나들이 코스
$route['poll/vote'] = 'poll/vote';      // 1일 1투표 (커뮤니티 맨 위)    // 주말 나들이 코스 (축제·관광지 상세의 코스 만들기)
$route['season/([a-z]+)'] = 'season/view/$1';
$route['push/key'] = 'push/key';
$route['push/subscribe'] = 'push/subscribe';
$route['push/unsubscribe'] = 'push/unsubscribe';
$route['push/message'] = 'push/message';
$route['show/rank'] = 'show/rank';
$route['show/genre/([a-z]+)'] = 'show/hub/$1';           // 장르 허브
$route['show/genre/([a-z]+)/([a-z]+)'] = 'show/hub/$1/$2'; // 장르 × 지역 허브
$route['show/area/([a-z]+)'] = 'show/hub/-/$1';            // 지역 허브
$route['show/(:any)'] = 'show/detail/$1';

// ---- 블로그 ----
$route['play'] = 'play';
foreach (array('puzzle', 'arcade', 'board', 'daily') as $g) {
    $route[$g] = 'arcade/group/' . $g;
    $route[$g . '/(:any)'] = 'arcade/show/' . $g . '/$1';
    $route[$g . '/(:any)/(:any)'] = 'arcade/show/' . $g . '/$1/$2';
}
$route['game/(:any)'] = 'play/game/$1';
$route['test'] = 'quiz';
$route['test/(:any)'] = 'quiz/show/$1';
$route['lotto'] = 'lotto';
// 매거진 (예전 이름 블로그). 컨트롤러는 Blog 그대로, 공개 주소만 /stories
$route['stories'] = 'blog/index';
$route['stories/category/(:any)/page/(:num)'] = 'blog/category/$1/page/$2';
$route['stories/category/(:any)'] = 'blog/category/$1';
$route['stories/page/(:num)'] = 'blog/index/$1';
$route['stories/comment/delete/(:num)'] = 'blog/comment_delete/$1';
$route['stories/comment/(:num)'] = 'blog/comment/$1';
$route['stories/report'] = 'blog/report';
$route['stories/(:any)'] = 'blog/view/$1';
// 예전 /blog/... 주소는 같은 /stories/... 로 영구 이동 (공유·검색에 남은 링크 보존)
$route['blog'] = 'blog/legacy';
$route['blog/(.+)'] = 'blog/legacy';

// ---- 회원 ----
$route['join'] = 'member/join';
$route['login'] = 'member/login';
$route['logout'] = 'member/logout';
$route['mypage'] = 'member/mypage';
$route['mypage/profile'] = 'member/profile';
$route['mypage/landing'] = 'member/landing';
$route['mypage/icon'] = 'member/icon';
$route['mypage/icon/delete'] = 'member/icon_delete';
$route['mypage/activity'] = 'member/activity';
$route['mypage/saved'] = 'saves/index';        // 찜한 일정 (공연·축제)
$route['saved/toggle'] = 'saves/toggle';
$route['saved/clear'] = 'saves/clear';
$route['mypage/withdraw'] = 'member/withdraw';
$route['record/save'] = 'record/save';
$route['record/daily'] = 'record/daily';   // 데일리 체크리스트 (퀴즈 완료·게임 함)

// ---- 오늘 이야기 ----
$route['diary'] = 'diary/index';
$route['diary/page/(:num)'] = 'diary/index/$1';
$route['diary/mine'] = 'diary/mine';
$route['diary/mine/page/(:num)'] = 'diary/mine/$1';
$route['diary/write'] = 'diary/write';
$route['diary/upload'] = 'diary/upload';
$route['diary/ping'] = 'diary/ping';
$route['diary/category'] = 'diary/category_add';
$route['diary/categories'] = 'diary/categories';
$route['diary/categories/rename/(:num)'] = 'diary/category_rename/$1';
$route['diary/categories/delete/(:num)'] = 'diary/category_delete/$1';
$route['diary/draft'] = 'diary/draft';
$route['diary/draft/delete'] = 'diary/draft_delete';
$route['diary/edit/(:num)'] = 'diary/edit/$1';
$route['diary/delete/(:num)'] = 'diary/delete/$1';
$route['diary/comment/delete/(:num)'] = 'diary/comment_delete/$1';
$route['diary/comment/(:num)'] = 'diary/comment/$1';
$route['diary/report'] = 'diary/report';
$route['diary/(:num)'] = 'diary/view/$1';

// ---- 커뮤니티 (허브 + 게시판들). 게시판 목록은 boards 테이블, 오늘이야기는 /diary ----
$route['community'] = 'community/index';
$route['community/report'] = 'community/report';
$route['community/vote'] = 'community/vote';
$route['community/play/share'] = 'community/play_share';
$route['community/draft'] = 'community/draft';
$route['community/draft/delete'] = 'community/draft_delete';
$route['community/meetup'] = 'meetup/index';
$route['community/meetup/page/(:num)'] = 'meetup/index/$1';
$route['community/meetup/write'] = 'meetup/write';
$route['community/meetup/mine'] = 'meetup/mine';
$route['community/meetup/wish'] = 'meetup/wish_index';
$route['community/meetup/wish/add'] = 'meetup/wish_add';
$route['community/meetup/wish/join/(:num)'] = 'meetup/wish_join/$1';
$route['community/meetup/wish/delete/(:num)'] = 'meetup/wish_delete/$1';
$route['community/meetup/alerts'] = 'meetup/alerts';
$route['community/meetup/alerts/add'] = 'meetup/alert_add';
$route['community/meetup/alerts/delete/(:num)'] = 'meetup/alert_delete/$1';
$route['community/meetup/edit/(:num)'] = 'meetup/edit/$1';
$route['community/meetup/join/(:num)'] = 'meetup/join/$1';
$route['community/meetup/cancel/(:num)'] = 'meetup/cancel/$1';
$route['community/meetup/decide/(:num)'] = 'meetup/decide/$1';
$route['community/meetup/close/(:num)'] = 'meetup/close/$1';
$route['community/meetup/status/(:num)'] = 'meetup/status/$1';
$route['community/meetup/ics/(:num)'] = 'meetup/ics/$1';
$route['community/meetup/(:num)'] = 'meetup/view/$1';
$route['notifications'] = 'notifications/index';
$route['notifications/go/(:num)'] = 'notifications/go/$1';
$route['notifications/read_all'] = 'notifications/read_all';
$route['community/post/delete/(:num)'] = 'community/post_delete/$1';
$route['community/edit/(:num)'] = 'community/edit/$1';
$route['community/comment/delete/(:num)'] = 'community/comment_delete/$1';
$route['community/comment/(:num)'] = 'community/comment/$1';
$route['community/([a-z0-9_]+)'] = 'community/board_list/$1';
$route['community/([a-z0-9_]+)/page/(:num)'] = 'community/board_list/$1/$2';
$route['community/([a-z0-9_]+)/write'] = 'community/write/$1';
$route['community/([a-z0-9_]+)/(:num)'] = 'community/view/$1/$2';

// ---- SNS 로그인 (네이버·카카오·구글) ----
$route['oauth/(naver|kakao|google|mock)'] = 'oauth/start/$1';
$route['oauth/(naver|kakao|google|mock)/callback'] = 'oauth/callback/$1';
$route['oauth/link/(naver|kakao|google|mock)'] = 'oauth/link/$1';
$route['oauth/unlink/(naver|kakao|google|mock)'] = 'oauth/unlink/$1';
$route['join/social'] = 'oauth/finish';
$route['oauth/webhook/kakao'] = 'webhook/kakao';   // 카카오 연결 해제 웹훅 (카카오 서버가 호출)

// ---- 안내 페이지 ----
$route['about'] = 'pages/show/about';
$route['privacy'] = 'pages/show/privacy';
$route['contact'] = 'pages/show/contact';

// ---- 검색엔진용 ----
$route['sitemap\.xml'] = 'seo/sitemap';
$route['robots\.txt'] = 'seo/robots';
$route['rss\.xml'] = 'seo/rss';

// ---- 자동 갱신 (외부 cron 호출용) ----
$route['cron/run/(:any)'] = 'cron/run/$1';
$route['cron/tick'] = 'cron/tick';
