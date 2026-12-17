<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/* ===== 공통 출력/날짜 헬퍼 ===== */

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/**
 * DB 에 연결하지 못했으면(호스팅 MySQL 이 잠깐 끊긴 경우 등) 503 "잠시 점검 중" 안내를 보내고 끝냄.
 * db_debug 가 꺼져 있어 연결 실패 뒤 첫 쿼리에서 PHP 치명 오류가 나던 것을 막음. 모든 컨트롤러 생성자 맨 앞에서 호출.
 * Retry-After 를 함께 보내 검색엔진이 이 순간을 오류 페이지로 기록하지 않게 함. $json 이면 JSON 으로 답함(cron·웹훅).
 */
function db_guard($json = FALSE)
{
    $CI =& get_instance();
    if (isset($CI->db) && $CI->db->conn_id) return;
    log_message('error', 'DB 연결 실패 - 503 안내 페이지를 보냄: ' . (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ''));
    if (! headers_sent()) {
        http_response_code(503);
        header('Retry-After: 60');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        header('Content-Type: ' . ($json ? 'application/json' : 'text/html') . '; charset=UTF-8');
    }
    if ($json) { echo json_encode(array('ok' => FALSE, 'message' => 'database unavailable')); exit; }
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>잠시 점검 중이에요</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,-apple-system,"Malgun Gothic",sans-serif;background:#FFF8EE;color:#1F2B45}'
        . 'main{max-width:420px;padding:32px 24px;text-align:center}h1{font-size:1.4rem;margin:.6em 0}p{line-height:1.7;color:#475569}a{display:inline-block;margin-top:12px;padding:10px 20px;border-radius:999px;background:#F2684B;color:#fff;text-decoration:none;font-weight:700}'
        . '@media (prefers-color-scheme:dark){body{background:#0F1115;color:#ECEEF1}p{color:#9AA1AC}}</style></head>'
        . '<body><main><div style="font-size:3rem" aria-hidden="true">🛠️</div><h1>잠시 점검 중이에요</h1>'
        . '<p>지금 사이트에 접속이 몰리거나 서버를 정비하고 있어요.<br>1분쯤 뒤에 다시 시도해 주세요.</p>'
        . '<a href="javascript:location.reload()">다시 시도</a></main></body></html>';
    exit;
}

function asset($path)
{
    $f = FCPATH . ltrim($path, '/');
    $v = is_file($f) ? filemtime($f) : 0;
    return base_url(ltrim($path, '/')) . ($v ? '?v=' . $v : '');
}

/** 책 표지 작은 썸네일 주소를 큰 그림 주소로 (네이버: ?type=m1 꼬리표 제거, 알라딘: cover500) */
function book_cover_big($url)
{
    if (strpos($url, '//bookthumb-phinf.pstatic.net/') !== FALSE) return preg_replace('#\?.*$#', '', $url);
    return preg_replace('#(//image\.aladin\.co\.kr/.*)/cover(?:200|sum)?/#', '$1/cover500/', $url);
}

/** 사이트 색감 계절: key => 이름 */
function season_list()
{
    return array('spring' => '봄', 'summer' => '여름', 'autumn' => '가을', 'winter' => '겨울');
}

/**
 * 지금 적용할 계절. 관리자 설정(season_mode)이 봄·여름·가을·겨울 중 하나면 그대로, 'auto'(기본)면 한국 시간 기준 월로 정함
 * 3~5월 봄 / 6~8월 여름 / 9~11월 가을 / 12~2월 겨울
 */
function current_season()
{
    static $v = NULL;
    if ($v !== NULL) return $v;
    $mode = '';
    $CI =& get_instance();
    if (isset($CI->settings)) $mode = (string) $CI->settings->get('season_mode', 'auto');
    if (isset(season_list()[$mode])) return $v = $mode;
    $m = (int) date('n');
    return $v = ($m >= 3 && $m <= 5) ? 'spring' : (($m >= 6 && $m <= 8) ? 'summer' : (($m >= 9 && $m <= 11) ? 'autumn' : 'winter'));
}

/** 한국 시간 기준 오늘 'Ymd' */
function today_ymd() { return date('Ymd'); }

function ymd_to_ts($s) { return gmmktime(0, 0, 0, (int) substr($s, 4, 2), (int) substr($s, 6, 2), (int) substr($s, 0, 4)); }

function days_between($a, $b) { return (int) round((ymd_to_ts($b) - ymd_to_ts($a)) / 86400); }

/** 2026-11-09 11:22:33 -> 2026.11.09 */
function fmt_date($dt) { return $dt ? date('Y.m.d', strtotime($dt)) : ''; }

function fmt_num($n) { return number_format((float) $n); }

/** 한 자리 소수까지, 불필요한 0 제거 */
function ko_dec($n)
{
    $s = number_format($n, 1);
    return rtrim(rtrim($s, '0'), '.');
}

function reading_minutes($body)
{
    $t = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', '', (string) $body);
    $t = preg_replace('/<[^>]+>/u', '', $t);
    $t = preg_replace('/[#>*_`|\-]/u', '', $t);
    $t = preg_replace('/\s+/u', '', $t);
    return max(1, (int) round(mb_strlen($t) / 500));
}

/**
 * 글 요약(검색 결과·카드용): 문장 단위로 $max 자 안에서 끊음. 첫 문장이 너무 길면 단어 경계에서 자르고 '…'.
 * 남은 HTML 엔티티(&lt; 등, 원문이 두 번 인코딩된 경우 포함)는 풀고 태그는 지움.
 */
function summary_text($s, $max = 150)
{
    $s = strip_tags(preg_replace('#<\s*br\s*/?\s*>#iu', ' ', (string) $s));   // 진짜 태그를 먼저 지우고
    // 엔티티 풀기 (두 번 인코딩된 &amp;lt; 도). 풀려서 나온 < > 는 글자이므로 다시 지우지 않음
    for ($i = 0; $i < 3 && preg_match('/&(?:[a-z]+|#\d+|#x[0-9a-f]+);/i', $s); $i++) $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    if (mb_strlen($s) <= $max) return $s;
    // 문장 끝: 마침표·물음표·느낌표(뒤에 공백) 또는 '다.' '요.' 처럼 끝나는 곳
    $out = '';
    foreach (preg_split('/(?<=[.!?。])\s+/u', $s) as $sent) {
        if ($out !== '' && mb_strlen($out . ' ' . $sent) > $max) break;
        $out = $out === '' ? $sent : $out . ' ' . $sent;
    }
    if (mb_strlen($out) <= $max) return $out;
    return truncate_text($out, $max - 1);
}

function truncate_text($s, $max)
{
    $s = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $s)));
    if (mb_strlen($s) <= $max) return $s;
    $cut = mb_substr($s, 0, $max);
    $cut = preg_replace('/\s\S*$/u', '', $cut);
    return $cut . '…';
}

/** 외부 이미지 주소는 https 만 허용 (http 이미지는 https 로 변환) */
function safe_img($url)
{
    $url = trim((string) $url);
    if ($url === '') return '';
    if (strpos($url, 'http://') === 0) $url = 'https://' . substr($url, 7);
    return preg_match('#^https://#i', $url) ? $url : '';
}

/* ===== 영화 표시 헬퍼 (원본 movies.ts 이식) ===== */

function people($n)
{
    $n = (int) $n;
    if ($n >= 10000) return ko_dec($n / 10000) . '만 명';
    return number_format($n) . '명';
}

function money($n)
{
    $n = (float) $n;
    if ($n >= 100000000) return ko_dec($n / 100000000) . '억 원';
    if ($n >= 10000) return number_format(round($n / 10000)) . '만 원';
    return number_format($n) . '원';
}

function rank_change($r)
{
    if (! empty($r['is_new'])) return 'NEW';
    if ($r['rank_inten'] > 0) return '▲' . $r['rank_inten'];
    if ($r['rank_inten'] < 0) return '▼' . (-$r['rank_inten']);
    return '-';
}

function days_since_open($openDt, $targetDt)
{
    if (! $openDt) return NULL;
    $a = strtotime($openDt . ' UTC'); $b = strtotime($targetDt . ' UTC');
    if (! $a || ! $b) return NULL;
    return (int) round(($b - $a) / 86400) + 1;
}

function movie_overview_story($rows, $targetDt)
{
    if (empty($rows)) return '';
    $first = $rows[0]; $second = isset($rows[1]) ? $rows[1] : NULL;
    $total = 0; foreach ($rows as $r) $total += $r['audi_cnt'];
    $share = $total ? (int) round($first['audi_cnt'] / $total * 100) : 0;
    $day = days_since_open($first['open_dt'], $targetDt);
    $s = "{$targetDt} 박스오피스 1위는 「{$first['name']}」입니다. 하루 동안 " . people($first['audi_cnt']) . "이 관람해 상위 " . count($rows) . "편 관객의 {$share}%를 차지했고, 지금까지 누적 " . people($first['audi_acc']) . "을 모았습니다.";
    if ($day) $s .= " 개봉 {$day}일째의 성적입니다.";
    if ($second) $s .= " 2위 「{$second['name']}」과는 " . people($first['audi_cnt'] - $second['audi_cnt']) . ' 차이입니다.';
    $new = array();
    foreach ($rows as $r) if (! empty($r['is_new'])) $new[] = '「' . $r['name'] . '」';
    if ($new) $s .= ' 이번에 새로 순위에 오른 작품은 ' . implode(', ', $new) . '입니다.';
    return $s;
}

function movie_story($r)
{
    $day = days_since_open($r['open_dt'], $r['target_date']);
    $perScreen = $r['scrn_cnt'] ? (int) round($r['audi_cnt'] / $r['scrn_cnt']) : 0;
    $s = "「{$r['name']}」은 {$r['target_date']} 기준 박스오피스 {$r['rank_no']}위입니다.";
    if ($day) $s .= " 개봉 {$day}일째이며";
    $s .= ' 이날 ' . people($r['audi_cnt']) . '이 관람했고 누적 관객은 ' . people($r['audi_acc']) . ', 누적 매출은 ' . money($r['sales_acc']) . '입니다.';
    if ($perScreen) $s .= ' ' . number_format($r['scrn_cnt']) . '개 스크린에서 상영되어 스크린당 약 ' . number_format($perScreen) . '명이 찾았습니다.';
    if (! empty($r['is_new'])) $s .= ' 이번에 새로 순위권에 진입했습니다.';
    elseif ($r['rank_inten'] > 0) $s .= " 전일보다 {$r['rank_inten']}계단 올랐습니다.";
    elseif ($r['rank_inten'] < 0) $s .= ' 전일보다 ' . (-$r['rank_inten']) . '계단 내려왔습니다.';
    else $s .= ' 전일과 같은 순위를 지켰습니다.';
    return $s;
}

function movie_ticket_price($r) { return $r['audi_acc'] ? (int) round($r['sales_acc'] / $r['audi_acc']) : 0; }

function movie_plot_paragraphs($plot)
{
    $plot = str_replace("\r", '', (string) $plot);
    $sent = preg_split('/(?<=[.!?。])\s+/u', $plot, -1, PREG_SPLIT_NO_EMPTY);
    $out = array();
    for ($i = 0; $i < count($sent); $i += 3) $out[] = implode(' ', array_slice($sent, $i, 3));
    return $out;
}

function movie_genre_table()
{
    return array(
        '드라마' => array('who' => '인물의 감정과 이야기의 결을 천천히 따라가고 싶은 분', 'tip' => '배우들의 표정과 대사 사이의 여운에 집중하면 더 깊이 와닿습니다.'),
        '코미디' => array('who' => '가볍게 웃으며 기분 전환을 하고 싶은 분', 'tip' => '여럿이 함께 보면 웃음 포인트가 배가 됩니다.'),
        '액션' => array('who' => '시원한 속도감과 볼거리를 원하는 분', 'tip' => '가능하면 큰 스크린과 좋은 음향의 상영관을 추천합니다.'),
        '애니메이션' => array('who' => '따뜻한 이야기와 눈이 즐거운 화면을 좋아하는 분, 가족 단위 관객', 'tip' => '자막판과 더빙판이 함께 상영되는지 확인하고 취향에 맞게 고르세요.'),
        '스릴러' => array('who' => '긴장감 있는 전개와 반전을 즐기는 분', 'tip' => '초반 단서를 놓치지 않으면 후반부가 훨씬 흥미로워집니다.'),
        '공포' => array('who' => '서늘한 분위기와 긴장을 즐기는 분', 'tip' => '음향이 중요한 장르라 소리가 좋은 상영관이 어울립니다.'),
        '로맨스' => array('who' => '설레는 감정선을 따라가고 싶은 분, 데이트 코스를 찾는 분', 'tip' => '두 사람의 관계가 변하는 순간들을 눈여겨보세요.'),
        'SF' => array('who' => '상상력 넘치는 세계관과 설정을 좋아하는 분', 'tip' => '세계관 설명이 많으니 초반 장면에 집중하면 이해가 쉽습니다.'),
        '다큐멘터리' => array('who' => '실제 이야기와 사실에서 울림을 얻고 싶은 분', 'tip' => '관람 전에 다룬 주제의 배경을 가볍게 알아 두면 좋습니다.'),
        '범죄' => array('who' => '사건의 실마리를 쫓는 전개를 좋아하는 분', 'tip' => '인물 간 관계도를 머릿속에 그려 가며 보면 재미가 커집니다.'),
        '가족' => array('who' => '온 가족이 함께 볼 영화를 찾는 분', 'tip' => '아이와 함께라면 상영 시간과 관람 등급을 확인하세요.'),
        '판타지' => array('who' => '현실 너머의 모험과 세계에 빠지고 싶은 분', 'tip' => '시각 효과가 돋보이는 장르라 큰 화면에서 보기를 권합니다.'),
        '미스터리' => array('who' => '숨겨진 진실을 추리하는 재미를 좋아하는 분', 'tip' => '사소한 장면도 복선일 수 있으니 눈을 떼지 마세요.'),
        '전쟁' => array('who' => '역사적 배경과 묵직한 이야기에 관심 있는 분', 'tip' => '시대 배경을 알고 보면 장면의 의미가 더 선명해집니다.'),
        '뮤지컬' => array('who' => '음악과 무대 같은 연출을 즐기는 분', 'tip' => '음향이 좋은 상영관에서 보면 넘버의 감동이 커집니다.'),
    );
}

function movie_genre_info($info)
{
    $t = movie_genre_table(); $out = array();
    foreach ((array) $info['genres'] as $g) if (isset($t[$g])) $out[] = $t[$g];
    return $out;
}

function movie_recommend_for($info, $row)
{
    $out = array();
    foreach (array_slice(movie_genre_info($info), 0, 2) as $g) $out[] = $g['who'];
    if (! empty($info['show_tm']) && $info['show_tm'] <= 100) $out[] = '부담 없는 러닝타임으로 영화를 보고 싶은 분';
    if (! empty($info['show_tm']) && $info['show_tm'] >= 150) $out[] = '긴 호흡의 이야기에 몰입하는 분';
    if ($row['rank_no'] <= 3) $out[] = '지금 가장 많이 보는 화제작을 놓치고 싶지 않은 분';
    return $out ? $out : array('최근 극장가에서 화제인 작품이 궁금한 분');
}

function movie_viewing_points($info)
{
    $pts = array();
    foreach (array_slice(movie_genre_info($info), 0, 2) as $g) $pts[] = $g['tip'];
    if (! empty($info['show_tm'])) {
        $h = intdiv($info['show_tm'], 60); $m = $info['show_tm'] % 60;
        $pts[] = "러닝타임은 {$info['show_tm']}분({$h}시간" . ($m ? " {$m}분" : '') . ')입니다. ' . ($info['show_tm'] >= 140 ? '화장실은 미리 다녀오시길 권합니다.' : '부담 없이 보기 좋은 길이입니다.');
    }
    if (! empty($info['watch_grade'])) $pts[] = "관람 등급은 「{$info['watch_grade']}」입니다. 동반 관람 전에 확인하세요.";
    if (! empty($info['directors'])) $pts[] = implode(', ', $info['directors']) . ' 감독의 연출 스타일에 주목해 보세요.';
    return $pts;
}

/* ===== 여행 표시 헬퍼 (원본 travel.ts 이식) ===== */

function md_label($s) { return $s ? ((int) substr($s, 4, 2)) . '월 ' . ((int) substr($s, 6, 2)) . '일' : ''; }

function place_period($f)
{
    if (empty($f['start_dt'])) return '';
    return $f['start_dt'] === $f['end_dt'] ? md_label($f['start_dt']) : md_label($f['start_dt']) . ' ~ ' . md_label($f['end_dt']);
}

function place_status($f, $today)
{
    if ($f['end_dt'] < $today) return 'ended';
    if ($f['start_dt'] > $today) return 'upcoming';
    return 'ongoing';
}

function place_badge($f, $today)
{
    $s = place_status($f, $today);
    if ($s === 'ended') return '종료';
    if ($s === 'ongoing') {
        $left = days_between($today, $f['end_dt']);
        return $left === 0 ? '오늘 마지막 날' : "진행 중 · {$left}일 남음";
    }
    $d = days_between($today, $f['start_dt']);
    return $d === 1 ? '내일 시작' : "D-{$d}";
}

/* ===== 색인(noindex) 규칙: 내용이 빈약한 페이지는 검색엔진에 내보내지 않음 =====
 * 페이지의 <meta robots> 와 sitemap.xml 이 같은 함수를 쓰므로 기준은 여기 한 곳에서만 바꾸세요.
 *   축제: 끝난 지 FESTIVAL_INDEX_GRACE_DAYS 일이 지났거나, 소개글이 FESTIVAL_MIN_OVERVIEW 자 미만(상세 미수집)
 *   영화: 줄거리가 없고 순위 기록도 MOVIE_MIN_RANK_DAYS 일 미만
 *   공연: 상세(줄거리·출연진)를 못 받았거나, 끝난 지 SHOW_INDEX_GRACE_DAYS 일이 지남
 */
const FESTIVAL_INDEX_GRACE_DAYS = 14;   // 축제가 끝난 뒤에도 후기·사진을 찾는 검색이 있어 2주는 유지
const FESTIVAL_MIN_OVERVIEW = 80;
const MOVIE_MIN_RANK_DAYS = 7;
const SHOW_MIN_STORY = 80;               // 줄거리가 이보다 짧은 공연은 목록 정보뿐이라 색인 제외 (애드센스 '가치가 별로 없는 콘텐츠' 대응)
const SHOW_INDEX_GRACE_DAYS = 14;       // 공연도 끝난 뒤 후기·관람평을 찾는 검색이 있어 2주는 유지 (공연 데이터는 30일 뒤 정리)

/** @param string $end_dt YYYYMMDD  @param bool $has_detail 상세를 받았나  @param int $story_len 줄거리 글자 수 */
function show_indexable($end_dt, $has_detail, $today, $story_len = 0)
{
    if (! $has_detail) return FALSE;
    if ((int) $story_len < SHOW_MIN_STORY) return FALSE;
    return ! ($end_dt && $end_dt < $today && days_between($end_dt, $today) > SHOW_INDEX_GRACE_DAYS);
}

/** @param string $end_dt YYYYMMDD  @param int $overview_len 소개글 글자 수 */
function festival_indexable($end_dt, $overview_len, $today)
{
    if ((int) $overview_len < FESTIVAL_MIN_OVERVIEW) return FALSE;
    if ($end_dt && $end_dt < $today && days_between($end_dt, $today) > FESTIVAL_INDEX_GRACE_DAYS) return FALSE;
    return TRUE;
}

/** @param bool $has_plot 줄거리 있음  @param int $rank_days 박스오피스 순위 기록 일수 */
function movie_indexable($has_plot, $rank_days)
{
    return $has_plot || (int) $rank_days >= MOVIE_MIN_RANK_DAYS;
}

/**
 * 지도 링크 (카카오맵 길찾기 · 네이버 지도). 반환: [[글자, 주소, class], ...] — 좌표도 주소도 없으면 빈 배열
 *   카카오: 공식 링크 형식 map.kakao.com/link/map|to/이름,위도,경도 (좌표로 정확한 위치에 핀)
 *   네이버: 웹 지도는 좌표 링크 형식이 공개돼 있지 않아 주소(없으면 이름)로 검색
 * $name 장소 이름, $lat 위도, $lng 경도, $addr 주소
 */
function map_links($name, $lat, $lng, $addr = '')
{
    $name = trim(preg_replace('/\s+/u', ' ', preg_replace('/[,\/]+/u', ' ', (string) $name)));   // 카카오 링크는 쉼표·빗금으로 값을 나누므로 제거
    $out = array();
    if (is_numeric($lat) && is_numeric($lng) && (float) $lat != 0.0 && (float) $lng != 0.0) {
        $ll = ((float) $lat) . ',' . ((float) $lng);
        $nm = rawurlencode($name !== '' ? mb_substr($name, 0, 40) : '위치');
        $out[] = array('카카오맵 길찾기', 'https://map.kakao.com/link/to/' . $nm . ',' . $ll, 'kakao');
    }
    // 네이버 검색어: 주소에서 괄호(동 이름)를 빼고, "○○로 12" / "○○길 3-1" 처럼 건물 번호까지만 (층·건물명은 검색을 빗나가게 함)
    $a = trim(preg_replace('/\s+/u', ' ', preg_replace('/\([^)]*\)/u', ' ', (string) $addr)));
    if ($a !== '' && preg_match('/^(.+?(?:로|길)\s*\d+(?:-\d+)?)(?=\s|$|,)/u', $a, $mm)) $a = $mm[1];
    $q = $a !== '' ? $a : $name;
    if ($q !== '') $out[] = array('네이버 지도에서 보기', 'https://map.naver.com/p/search/' . rawurlencode(mb_substr($q, 0, 80)), 'naver');
    return $out;
}

/** 지도 링크 버튼 묶음 HTML */
function map_links_html($links)
{
    $o = '';
    foreach ($links as $l) $o .= '<a class="maplink ' . e($l[2]) . '" href="' . e($l[1]) . '" target="_blank" rel="noopener nofollow">' . e($l[0]) . '</a> ';
    return trim($o);
}

/** 축제·관광지 행의 지도 링크 */
function place_map_link($p)
{
    return map_links($p['title'], isset($p['mapy']) ? $p['mapy'] : NULL, isset($p['mapx']) ? $p['mapx'] : NULL, isset($p['addr']) ? $p['addr'] : '');
}

/** 웰니스 분야 그림 (assets/img/wellness/키.webp, 없으면 '' → 이모지로 대신) */
function wellness_img($key)
{
    $key = preg_replace('/[^a-z-]/', '', (string) $key);
    return is_file(FCPATH . 'assets/img/wellness/' . $key . '.webp') ? asset('assets/img/wellness/' . $key . '.webp') : '';
}

function place_summary($p, $max = 120) { return truncate_text($p['overview'], $max); }

/**
 * 관광공사 홈페이지 칸 → 화면용 HTML. 값이 <a href="...">이름</a>, 주소만, "공식 홈페이지 www…" 처럼 섞여 오므로
 * 안에 있는 주소(http·https·www.)는 새 창으로 여는 링크로, 나머지 글자는 그대로(이스케이프) 보여 줌.
 */
function place_homepage_html($raw)
{
    $raw = (string) $raw;
    // <a href="주소">이름</a> 는 "이름 주소" 로 풀어 둠 (이름이 주소와 같으면 한 번만)
    $raw = preg_replace_callback('#<a\b[^>]*href\s*=\s*["\']?([^"\'\s>]+)[^>]*>(.*?)</a>#isu', function ($m) {
        $label = trim(strip_tags($m[2]));
        $url = trim($m[1]);
        return ($label !== '' && stripos($url, preg_replace('#^https?://#i', '', $label)) === FALSE) ? $label . ' ' . $url : $url;
    }, $raw);
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<br\s*/?>#i', ' ', $raw)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($text === '') return '';
    $parts = preg_split('#((?:https?://|www\.)[^\s<>"\'(),]+)#iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = ''; $seen = array();
    foreach ($parts as $i => $s) {
        if ($i % 2 === 0) { $out .= e($s); continue; }
        $s = rtrim($s, '.;:');
        $href = preg_match('#^https?://#i', $s) ? $s : 'http://' . $s;
        $key = strtolower(rtrim(preg_replace('#^https?://(www\.)?#i', '', $href), '/'));
        if (isset($seen[$key])) continue;   // 같은 주소가 두 번 나오면 한 번만
        $seen[$key] = 1;
        $out .= '<a href="' . e($href) . '" target="_blank" rel="noopener noreferrer nofollow">' . e($s) . '</a>';
    }
    return trim($out);
}

/** 공공누리 1·3유형 이미지만 노출 */
function place_image($p) { return in_array($p['copyright'], array('Type1', 'Type3'), TRUE) ? safe_img($p['image']) : ''; }

function region_label($code, $regions) { return isset($regions[$code]) ? $regions[$code] : ''; }

/**
 * "울산 크리스마스 마켓" 처럼 이름에 이미 지역명이 있으면 지역을 다시 붙이지 않음 (메타 설명의 "울산 울산 …" 방지).
 * 지역 짧은 이름(울산)과 '광역시·특별시·도' 를 뗀 이름(전남광주통합특별시 → 전남광주) 둘 다 확인.
 */
function region_title($region, $title)
{
    $region = trim((string) $region); $title = trim((string) $title);
    if ($region === '') return $title;
    $bare = preg_replace('/(특별자치시|특별자치도|통합특별시|특별시|광역시|자치시|자치도|도)$/u', '', $region);
    foreach (array_unique(array($region, $bare)) as $r) {
        if ($r !== '' && mb_strpos($title, $r) !== FALSE) return $title;
    }
    // 통합 지역명의 일부로 시작하는 이름 ("전남광주" + "광주 비엔날레")
    $first = preg_replace('/^(19|20)\d{2}\s*/u', '', $title);
    $first = preg_split('/\s+/u', $first)[0];
    if (mb_strlen($first) >= 2 && mb_strpos($region, $first) !== FALSE) return $title;
    return $region . ' ' . $title;
}

function place_festival_story($f, $regions, $today)
{
    $where = region_label($f['region'], $regions);
    $st = place_status($f, $today);
    $days = ($f['start_dt'] && $f['end_dt']) ? days_between($f['start_dt'], $f['end_dt']) + 1 : 0;
    $t = "「{$f['title']}」은 " . ($where ? $where . ' ' : '') . ($f['addr'] ? "({$f['addr']})" : '') . '에서 ' . place_period($f) . ' ' . ($days > 1 ? "{$days}일간 " : '') . '열리는 행사입니다.';
    if ($st === 'upcoming') $t .= ' 시작까지 ' . days_between($today, $f['start_dt']) . '일 남았으니 일정을 미리 챙겨 두세요.';
    elseif ($st === 'ongoing') {
        $left = days_between($today, $f['end_dt']);
        $t .= ' 지금 한창 진행 중이며 ' . ($left === 0 ? '오늘이 마지막 날입니다' : "{$left}일 더 즐길 수 있습니다") . '.';
    }
    if ($f['start_dt'] && $f['end_dt']) {
        $dow = array('일', '월', '화', '수', '목', '금', '토');
        $a = (int) gmdate('w', ymd_to_ts($f['start_dt'])); $b = (int) gmdate('w', ymd_to_ts($f['end_dt']));
        $weekend = $days >= 2 || $a === 0 || $a === 6;
        $t .= " {$dow[$a]}요일에 시작해 {$dow[$b]}요일에 끝나" . ($weekend ? '며 주말에 걸쳐 있어 나들이 일정으로 잡기 좋습니다' : '니 평일 일정이라면 시간을 미리 확인하세요') . '.';
    }
    return $t;
}

function place_distance_km($a, $b)
{
    if (empty($a['mapy']) || empty($a['mapx']) || empty($b['mapy']) || empty($b['mapx'])) return INF;
    $r = M_PI / 180;
    $x = ($b['mapx'] - $a['mapx']) * $r * cos((($a['mapy'] + $b['mapy']) / 2) * $r);
    $y = ($b['mapy'] - $a['mapy']) * $r;
    return sqrt($x * $x + $y * $y) * 6371;
}

function place_nearby($p, $pool, $n = 4, $maxKm = 40)
{
    $list = array();
    foreach ($pool as $x) {
        if ($x['contentid'] === $p['contentid']) continue;
        $d = place_distance_km($p, $x);
        if ($d <= $maxKm) $list[] = array($d, $x);
    }
    usort($list, function ($a, $b) { return $a[0] <=> $b[0]; });
    return array_map(function ($o) { return $o[1]; }, array_slice($list, 0, $n));
}

/**
 * 같은 기간(남은 기간 기준)에 $maxKm 안에서 열리는 다른 축제 (가까운 순). 각 항목에 'dist'(km), 'overlap'(겹치는 날 수) 추가.
 * $pool: Place_model::live_festivals() 결과
 */
function festival_same_time($f, $pool, $today, $n = 4, $maxKm = 30)
{
    $from = max($f['start_dt'], $today);
    $list = array();
    foreach ($pool as $x) {
        if ($x['contentid'] === $f['contentid'] || $x['start_dt'] > $f['end_dt'] || $x['end_dt'] < $from) continue;
        $d = place_distance_km($f, $x);
        if ($d > $maxKm) continue;
        $x['dist'] = $d;
        $x['overlap'] = days_between(max($from, $x['start_dt']), min($f['end_dt'], $x['end_dt'])) + 1;
        $list[] = $x;
    }
    usort($list, function ($a, $b) { return $a['dist'] <=> $b['dist']; });
    return array_slice($list, 0, $n);
}

function month_range($ym)
{
    list($y, $m) = array_map('intval', explode('-', $ym));
    $days = (int) gmdate('t', gmmktime(0, 0, 0, $m, 1, $y));
    $p = str_replace('-', '', $ym);
    return array('first' => $p . '01', 'last' => $p . sprintf('%02d', $days), 'days' => $days);
}

/** 일요일 시작 달력. 주 단위 배열 */
function month_calendar($ym, $fs)
{
    list($y, $m) = array_map('intval', explode('-', $ym));
    $r = month_range($ym);
    $lead = (int) gmdate('w', gmmktime(0, 0, 0, $m, 1, $y));
    $cells = array();
    for ($i = 0; $i < $lead; $i++) $cells[] = array('date' => NULL, 'day' => 0, 'weekday' => $i, 'events' => array());
    for ($day = 1; $day <= $r['days']; $day++) {
        $date = str_replace('-', '', $ym) . sprintf('%02d', $day);
        $ev = array();
        foreach ($fs as $f) if ($f['start_dt'] <= $date && $f['end_dt'] >= $date) $ev[] = $f;
        $cells[] = array('date' => $date, 'day' => $day, 'weekday' => ($lead + $day - 1) % 7, 'events' => $ev);
    }
    while (count($cells) % 7) $cells[] = array('date' => NULL, 'day' => 0, 'weekday' => count($cells) % 7, 'events' => array());
    return array_chunk($cells, 7);
}

function month_story($ym, $fs, $regions)
{
    $m = (int) substr($ym, 5);
    if (! $fs) return "{$m}월에 예정된 행사 정보가 아직 없습니다. 새 소식이 올라오는 대로 갱신합니다.";
    $r = month_range($ym);
    $cells = array();
    foreach (month_calendar($ym, $fs) as $w) foreach ($w as $c) if ($c['date']) $cells[] = $c;
    $busiest = $cells[0];
    foreach ($cells as $c) if (count($c['events']) > count($busiest['events'])) $busiest = $c;
    $startedIn = 0;
    foreach ($fs as $f) if ($f['start_dt'] >= $r['first']) $startedIn++;
    $carried = count($fs) - $startedIn;
    $longest = NULL;
    foreach ($fs as $f) {
        if (days_between($f['start_dt'], $f['end_dt']) > 120) continue;
        if ($longest === NULL || days_between($f['start_dt'], $f['end_dt']) > days_between($longest['start_dt'], $longest['end_dt'])) $longest = $f;
    }
    $by = array();
    foreach ($fs as $f) { $by[$f['region']] = (isset($by[$f['region']]) ? $by[$f['region']] : 0) + 1; }
    arsort($by);
    $top = array();
    foreach (array_slice($by, 0, 3, TRUE) as $c => $n) $top[] = region_label($c, $regions) . " {$n}곳";
    $dow = array('일', '월', '화', '수', '목', '금', '토');
    $wd = $dow[(int) gmdate('w', ymd_to_ts($busiest['date']))];
    $t = "{$m}월에는 전국에서 " . count($fs) . "개의 축제와 행사가 열립니다. 이번 달에 새로 시작하는 행사가 {$startedIn}개, 지난달부터 이어지는 행사가 {$carried}개입니다.";
    $t .= " 가장 많은 행사가 겹치는 날은 {$m}월 " . ((int) substr($busiest['date'], 6)) . "일({$wd})로 " . count($busiest['events']) . '개의 행사를 한꺼번에 즐길 수 있습니다.';
    $span = $longest ? days_between($longest['start_dt'], $longest['end_dt']) + 1 : 0;
    if ($longest && $span > 7) $t .= " 가장 오래 열리는 행사는 {$span}일간 이어지는 「{$longest['title']}」입니다.";
    if ($top) $t .= ' 지역별로는 ' . implode(', ', $top) . ' 순으로 행사가 많습니다.';
    return $t;
}

function region_story($code, $regions, $fests, $spots, $today)
{
    $name = region_label($code, $regions);
    $ongoing = array();
    foreach ($fests as $f) if (place_status($f, $today) === 'ongoing') $ongoing[] = $f;
    $t = "{$name}에서는 지금 " . ($fests ? count($fests) . '개의 행사가 진행되거나 예정되어 있습니다' : '진행 중이거나 예정된 행사가 없습니다') . '.';
    if ($ongoing) $t .= ' 이 중 ' . implode(', ', array_map(function ($f) { return '「' . $f['title'] . '」'; }, array_slice($ongoing, 0, 3))) . '은(는) 바로 지금 즐길 수 있습니다.';
    if ($spots) $t .= ' 함께 둘러볼 만한 관광지로 ' . implode(', ', array_map(function ($s) { return $s['title']; }, array_slice($spots, 0, 4))) . ' 등 ' . count($spots) . '곳을 소개합니다.';
    return $t;
}

/* ===== 오늘의 일진 (assets/js/lib/saju.js dayPillar 와 같은 계산) ===== */

function day_pillar($y, $m, $d)
{
    $stems = array('갑', '을', '병', '정', '무', '기', '경', '신', '임', '계');
    $stemsH = array('甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸');
    $br = array('자', '축', '인', '묘', '진', '사', '오', '미', '신', '유', '술', '해');
    $brH = array('子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥');
    $jd = (int) round(gmmktime(0, 0, 0, $m, $d, $y) / 86400) + 2440588;
    $n = (((($jd - 2415021 + 10) % 60) + 60) % 60);
    return array('name' => $stems[$n % 10] . $br[$n % 12], 'hanja' => $stemsH[$n % 10] . $brH[$n % 12]);
}

/* ===== 놀이터(심리테스트·로또·미니게임) 목록: 허브 공용 ===== */

function play_items()
{
    return array(
        array('slug' => 'today', 'icon' => '🔮', 'tone' => 'lav', 'group' => '운세·사주', 'title' => '오늘의 운세', 'desc' => '오늘의 일진과 띠별·출생연도별 운세를 한 편의 글로 읽어 보세요.'),
        array('slug' => 'saju', 'icon' => '🧭', 'tone' => 'peach', 'group' => '운세·사주', 'title' => '나의 사주', 'desc' => '생년월일로 보는 재물운·사랑운·직업운, 일간 이야기로 풀어 드려요.'),
        array('slug' => 'saju/match', 'icon' => '💞', 'tone' => 'rose', 'group' => '운세·사주', 'title' => '사주 궁합', 'desc' => '두 사람의 생년월일로 보는 연인·친구·직장·가족 궁합.', 'added' => '2026-12-07'),
        array('slug' => 'tarot', 'icon' => '🃏', 'tone' => 'butter', 'group' => '운세·사주', 'title' => '원카드 타로', 'desc' => '고민을 떠올리며 한 장 고르기. 오늘의 운·연애·재물·일 타로 풀이.', 'added' => '2026-12-07'),
        array('slug' => 'test/mbti', 'icon' => '🧩', 'tone' => 'sky', 'group' => '심리테스트', 'title' => 'MBTI 성향 검사 (24문항)', 'desc' => '24개 질문으로 보는 나의 16가지 성격 유형. 성향 비율과 연애·직업 해설, 공유용 결과 카드 이미지까지.'),
        array('slug' => 'test/animal', 'icon' => '🐾', 'tone' => 'lav', 'group' => '심리테스트', 'title' => '동물 성향 테스트 (MBTI 변형)', 'desc' => '12가지 질문으로 알아보는 나의 동물 유형. 16가지 결과마다 성격·연애·일 스타일을 길게 풀어 드려요.'),
        array('slug' => 'test/rpg', 'icon' => '⚔️', 'tone' => 'rose', 'group' => '심리테스트', 'title' => '나의 RPG 직업 테스트', 'desc' => '8가지 상황 선택으로 보는 내 안의 직업. 전사·마법사·궁수·성직자·도적·음유시인 중 나는?'),
        array('slug' => 'test/meme', 'icon' => '🖼️', 'tone' => 'butter', 'group' => '심리테스트', 'title' => '짤 생성기', 'desc' => '사진이나 배경을 고르고 글자를 얹어 나만의 짤을 만들어 PNG로 저장하세요.'),
        array('slug' => 'lotto', 'icon' => '🎱', 'tone' => 'peach', 'group' => '로또', 'title' => '로또 번호 조합기', 'desc' => '제외수·과거 당첨 번호 통계 필터·이름 획수 풀이로 조건에 맞는 번호를 뽑아 보세요.'),
        array('slug' => 'game/reaction', 'icon' => '⚡', 'tone' => 'mint', 'group' => '미니게임', 'title' => '반응속도 테스트', 'desc' => '화면이 초록색으로 바뀌는 순간 클릭! 5번의 평균 반응속도를 재 보세요.'),
        array('slug' => 'game/aim', 'icon' => '🎯', 'tone' => 'sky', 'group' => '미니게임', 'title' => '에임 트레이너', 'desc' => '30초 동안 나타나는 표적을 최대한 빠르고 정확하게 맞혀 보세요.'),
        array('slug' => 'game/typing', 'icon' => '⌨️', 'tone' => 'butter', 'group' => '미니게임', 'title' => '타자 속도 측정기', 'desc' => '짧은 글을 따라 치며 분당 타수와 정확도를 확인하세요.'),
        array('slug' => 'game/ladder', 'icon' => '🪜', 'tone' => 'peach', 'group' => '미니게임', 'title' => '사다리 타기', 'desc' => '2~8명, 결과를 직접 정하고 동물 친구들이 사다리를 타요. 커피 내기·순서 정하기에 딱!', 'added' => '2026-11-26'),
    );
}

/** 게임 레지스트리(config/games.php) → 허브용 목록 */
function games_all()
{
    static $cache = NULL;
    if ($cache !== NULL) return $cache;
    $CI =& get_instance();
    $CI->config->load('games', TRUE);
    $groups = $CI->config->item('game_groups', 'games');
    $out = array();
    foreach ($CI->config->item('games', 'games') as $key => $g) {
        $gk = substr($key, 0, strpos($key, '/'));
        $out[] = array('slug' => $key, 'icon' => $g['icon'], 'tone' => $g['tone'], 'group' => $groups[$gk][0], 'group_key' => $gk,
            'title' => $g['name'], 'desc' => $g['desc'], 'added' => isset($g['added']) ? $g['added'] : '');
    }
    return $cache = $out;
}

/** 홈 배너용 추천 게임: 분류별로 하루 단위로 돌아가며 1개씩 + 심리테스트·로또 */
function games_featured($seed)
{
    $by = array();
    foreach (games_all() as $g) $by[$g['group_key']][] = $g;
    $out = array();
    foreach (array('daily', 'puzzle', 'arcade', 'board') as $i => $k) {
        if (! empty($by[$k])) $out[] = $by[$k][($seed + $i * 3) % count($by[$k])];
    }
    $fixed = array();
    foreach (play_items() as $it) if (in_array($it['slug'], array('test/animal', 'lotto'), TRUE)) $fixed[] = $it;
    return array_merge($out, $fixed);
}

/**
 * 놀이터 배지: 주소(slug) => 'new' | 'hot'
 *  - new: 항목의 added(YYYY-MM-DD)가 30일 안 (play_items() / config/games.php 의 'added')
 *  - hot: 최근 7일 방문자가 많은 게임·테스트 상위 5개 (play_popular)
 */
function play_badges()
{
    static $out = NULL;
    if ($out !== NULL) return $out;
    $out = array();
    $since = date('Y-m-d', strtotime('-30 days'));
    foreach (array_merge(play_items(), games_all()) as $it) {
        if (! empty($it['added']) && $it['added'] >= $since && $it['added'] <= date('Y-m-d')) $out[$it['slug']] = 'new';
    }
    foreach (play_popular() as $slug) if (! isset($out[$slug])) $out[$slug] = 'hot';
    return $out;
}

/**
 * 최근 7일 방문자(봇 제외)가 많은 게임·테스트·로또 주소 상위 $n 개 (운세·사주 제외, 3명 이상만).
 * 난이도 주소(/puzzle/2048/easy)는 게임 주소로 합쳐 셉니다. visits 를 매번 세지 않도록 1시간 동안 settings 에 보관.
 */
function play_popular($n = 5)
{
    $CI =& get_instance();
    $raw = (string) $CI->settings->get('play_popular_cache', '');
    if (preg_match('/^(\d+):(.*)$/s', $raw, $m) && time() - (int) $m[1] < 3600) {
        $list = json_decode($m[2], TRUE);
        if (is_array($list)) return array_slice($list, 0, $n);
    }
    $slugs = array();
    foreach (array_merge(play_items(), games_all()) as $it) if ($it['group'] !== '운세·사주') $slugs[$it['slug']] = TRUE;
    $uv = array();
    $rows = $CI->db->query("SELECT path, COUNT(DISTINCT visitor_hash) AS uv FROM visits WHERE visit_date >= ? AND is_bot = 0 AND section = 'etc' GROUP BY path",
        array(date('Y-m-d', strtotime('-7 days'))))->result_array();
    foreach ($rows as $r) {
        $seg = explode('/', trim($r['path'], '/'));
        $k2 = isset($seg[1]) ? $seg[0] . '/' . $seg[1] : '';
        $key = ($k2 !== '' && isset($slugs[$k2])) ? $k2 : (isset($slugs[$seg[0]]) ? $seg[0] : '');
        if ($key !== '') $uv[$key] = (isset($uv[$key]) ? $uv[$key] : 0) + (int) $r['uv'];
    }
    $uv = array_filter($uv, function ($v) { return $v >= 3; });
    arsort($uv);
    $list = array_slice(array_keys($uv), 0, 10);
    $CI->settings->set('play_popular_cache', time() . ':' . json_encode($list));
    return array_slice($list, 0, $n);
}

/**
 * "다음엔 이것도" 카드: 게임 화면(한 판 끝난 뒤)과 운세·사주 화면 아래에 붙습니다. 날짜마다 바뀌고, 지금 보고 있는 항목은 뺍니다.
 *  - $mode 'play'   : 오늘의 데일리 퀴즈 + 다른 분류 게임 + 오늘의 운세(운세 화면이면 사주) + 오늘이야기
 *  - $mode 'fortune': 오늘의 데일리 퀴즈 + 추천 게임 + 진행 중인 축제 + 공연
 * 반환: array(array(url, icon, tone, title, desc, kicker), ...)
 */
function next_picks($current = '', $mode = 'play')
{
    $CI =& get_instance();
    $seed = (int) date('z') + (int) date('Y') * 7 + hexdec(substr(md5((string) $current), 0, 4));
    $card = function ($it, $kicker) {
        return array('url' => site_url($it['slug']), 'icon' => $it['icon'], 'tone' => $it['tone'], 'title' => $it['title'], 'desc' => $it['desc'], 'kicker' => $kicker);
    };
    $by = array();
    foreach (games_all() as $g) if ($g['slug'] !== $current) $by[$g['group_key']][] = $g;
    $cur_group = strpos((string) $current, '/') !== FALSE ? strstr((string) $current, '/', TRUE) : '';
    $out = array();
    if (! empty($by['daily'])) $out[] = $card($by['daily'][$seed % count($by['daily'])], $cur_group === 'daily' ? '다른 오늘의 문제' : '오늘의 문제');
    $others = array();
    foreach (array('puzzle', 'arcade', 'board') as $k) if ($k !== $cur_group && ! empty($by[$k])) $others = array_merge($others, $by[$k]);
    if ($others) $out[] = $card($others[($seed * 7) % count($others)], '이런 게임은 어때요');

    if ($mode === 'fortune') {
        $CI->load->model('place_model');
        $today = today_ymd();
        $fests = array();
        foreach ($CI->place_model->live_festivals() as $f) if (place_status($f, $today) === 'ongoing') $fests[] = $f;
        if ($fests) {
            $f = $fests[$seed % count($fests)];
            $out[] = array('url' => site_url('travel/festival/' . $f['contentid']), 'icon' => '🎪', 'tone' => 'peach', 'title' => $f['title'],
                'desc' => trim(region_label($f['region'], $CI->place_model->region_map()) . ' · ' . place_period($f), ' ·'), 'kicker' => '지금 열리는 축제');
        }
        if ($CI->db->table_exists('shows')) {
            $CI->load->model('show_model');
            $shows = $CI->show_model->home_picks(8);
            if ($shows) {
                $s = $shows[$seed % count($shows)];
                $out[] = array('url' => site_url('show/' . $s['show_id']), 'icon' => '🎭', 'tone' => 'lav', 'title' => $s['title'],
                    'desc' => trim(show_area_short($s['area']) . ' ' . $s['venue'] . ' · ' . show_period($s)), 'kicker' => '요즘 공연');
            }
        }
        return $out;
    }

    foreach (play_items() as $it) {
        if ($it['slug'] === ($current === 'today' ? 'saju' : 'today')) { $out[] = $card($it, '오늘의 운세'); break; }
    }
    $CI->load->model('board_model');
    if ($CI->board_model->ready() && $CI->board_model->board('diary')) {
        $out[] = array('url' => site_url('diary'), 'icon' => '📝', 'tone' => 'mint', 'title' => '오늘이야기',
            'desc' => '오늘 하루를 짧게 남기고, 다른 사람들의 하루도 구경해 보세요.', 'kicker' => '쉬어 가기');
    }
    return $out;
}

/** 이야기 에디터 글꼴 설정 (config/diary_fonts.php): 키 => array(label, family, src, ...) */
function diary_fonts()
{
    static $fonts = NULL;
    if ($fonts === NULL) {
        $CI =& get_instance();
        $CI->config->load('diary_fonts', TRUE);
        $fonts = (array) $CI->config->item('diary_fonts', 'diary_fonts');
    }
    return $fonts;
}

/** 글꼴 키 목록 (에디터 허용 목록, 서버 Html_sanitizer 허용 목록) */
function diary_font_keys() { return array_keys(diary_fonts()); }

/**
 * 이야기 화면의 <head> 대용 출력: 구글 폰트 <link> + 로컬 @font-face + 글꼴 클래스 CSS (<style>)
 * @param string|NULL $body   본문 HTML. 주면 그 안에서 쓴 글꼴만 불러옴(읽기 화면). NULL 이면 전체(에디터)
 * @param bool        $picker 에디터 드롭다운 라벨 CSS 포함 여부
 */
function diary_fonts_head($body = NULL, $picker = FALSE)
{
    $all = diary_fonts();
    $use = $all;
    if ($body !== NULL) {
        preg_match_all('/ql-font-([a-z0-9-]+)/', (string) $body, $m);
        $use = array_intersect_key($all, array_flip($m[1]));
        if (! $use) return '';
    }
    $out = ''; $css = ''; $g = array();
    foreach ($use as $key => $f) {
        $size = ! empty($f['size']) ? ' font-size:' . $f['size'] . ';' : '';
        // 이모지는 Twemoji 로 그려지도록 마지막 일반 글꼴 앞에 끼워 넣음 (글꼴을 바꿔도 이모지 그림체가 같게)
        $fam = preg_replace('/, *(sans-serif|serif|cursive|monospace)$/', ", 'Twemoji', $1", $f['family']);
        $css .= '.ql-font-' . $key . ' {font-family:' . $fam . ';' . $size . "}\n";
        if ($f['src'] === 'google') {
            $g[] = 'family=' . $f['gfamily'];
        } else {
            $name = preg_replace("/^'|'.*$/", '', $f['family']);
            $css .= "@font-face {font-family:'" . $name . "'; src:url('" . base_url('assets/fonts/' . $f['file']) . "') format('woff2'); font-weight:400; font-style:normal; font-display:swap;}\n";
        }
        if ($picker) {
            $sel = '.pg-diary .ql-snow .ql-picker.ql-font .ql-picker-label[data-value="' . $key . '"]::before, .pg-diary .ql-snow .ql-picker.ql-font .ql-picker-item[data-value="' . $key . '"]::before';
            // 드롭다운 미리보기: 구글 폰트는 그대로, 로컬 글꼴은 이름 글자만 담은 작은 파일(assets/fonts/preview/키.woff2,
            // tools/build_font_previews.py 로 생성)을 따로 불러옴. 그 파일이 없으면 이름만 보여 줌
            $pv = '';
            if ($f['src'] === 'google') {
                $pv = ' font-family:' . $f['family'] . ';';
            } elseif (is_file(FCPATH . 'assets/fonts/preview/' . $key . '.woff2')) {
                $css .= "@font-face {font-family:'pv-" . $key . "'; src:url('" . base_url('assets/fonts/preview/' . $key . '.woff2') . "') format('woff2'); font-display:swap;}\n";
                $pv = " font-family:'pv-" . $key . "', sans-serif;";
            }
            $css .= $sel . " {content:'" . str_replace("'", "\\'", $f['label']) . "';" . $pv . "}\n";
        }
    }
    if ($g) $out .= '<link rel="stylesheet" href="' . htmlspecialchars('https://fonts.googleapis.com/css2?' . implode('&', $g) . '&display=swap', ENT_QUOTES) . '">' . "\n";
    return $out . '<style>' . "\n" . $css . '</style>' . "\n";
}


/* ===== 공연(KOPIS) 표시 헬퍼 ===== */

/** '20261119' -> '2026.11.19' */
function show_ymd($s) { return strlen((string) $s) === 8 ? substr($s, 0, 4) . '.' . substr($s, 4, 2) . '.' . substr($s, 6, 2) : ''; }

function show_period($s)
{
    if ($s['start_dt'] === $s['end_dt']) return show_ymd($s['start_dt']);
    return show_ymd($s['start_dt']) . ' ~ ' . ((isset($s['openrun']) && $s['openrun'] === 'Y') ? '오픈런' : show_ymd($s['end_dt']));
}

/**
 * 전시 주소 중복 정리: 제공처가 "서울특별시 강남구 삼성로147길 4 서울 강남구 삼성로147길 4"처럼 같은 주소를
 * 정식 표기 + 줄인 표기로 두 번 보낼 때 앞쪽 한 번만 남김. 반복이 아니면 그대로 돌려줌.
 */
function exhibit_clean_addr($addr)
{
    $addr = trim(preg_replace('/\s+/u', ' ', (string) $addr));
    $t = $addr === '' ? array() : explode(' ', $addr);
    $n = count($t);
    if ($n < 4 || $n % 2 === 1) return $addr;
    $h = $n / 2;
    $a = array_slice($t, 1, $h - 1); $b = array_slice($t, $h + 1);
    // 앞 절반 = 뒤 절반(첫 낱말만 "서울특별시"↔"서울"처럼 줄여 쓴 것 허용)
    if ($a === $b && ($t[0] === $t[$h] || mb_strpos($t[0], $t[$h]) === 0)) return implode(' ', array_slice($t, 0, $h));
    return $addr;
}

/** 출연진 문자열(쉼표·줄바꿈 구분, 끝의 "등" 포함 가능) → 이름 배열 */
function show_cast_names($cast_txt)
{
    $out = array();
    foreach (preg_split('/[,\n]/u', (string) $cast_txt) as $n) {
        $n = trim(preg_replace('/\s*등$/u', '', trim($n)));
        if ($n !== '' && ! in_array($n, $out, TRUE)) $out[] = $n;
    }
    return $out;
}

/** 검색 결과 제목용 짧은 날짜: 올해면 '12.16' · '12.16~12.31', 다른 해면 연도까지 */
function show_title_date($s, $today)
{
    $y = substr($today, 0, 4); $st = (string) $s['start_dt']; $en = (string) $s['end_dt'];
    if (strlen($st) !== 8) return '';
    $open = isset($s['openrun']) && $s['openrun'] === 'Y';
    $f = function ($d) use ($y) { return (substr($d, 0, 4) === $y ? '' : substr($d, 0, 4) . '.') . substr($d, 4, 2) . '.' . substr($d, 6, 2); };
    if ($st === $en) return $f($st);
    return $f($st) . '~' . ($open ? '오픈런' : (substr($en, 0, 4) === substr($st, 0, 4) ? substr($en, 4, 2) . '.' . substr($en, 6, 2) : $f($en)));
}

/**
 * 공연 상세의 검색 결과용 제목·설명. 제목: 이름 · 날짜 공연장 · 출연 A, B 외 (길면 출연진 → 공연장 순으로 덜어 냄)
 * 설명: 출연 A, B, C · 기간 · 지역 공연장. 장르 「이름」 줄거리  (출연진이 없으면 그 부분은 빠짐)
 * @return array(title, description)
 */
function show_seo($s, $area, $today, $site)
{
    $cast = show_cast_names(isset($s['cast_txt']) ? $s['cast_txt'] : '');
    $date = show_title_date($s, $today);
    $venue = trim((string) $s['venue']);
    $make = function ($n_cast, $with_venue) use ($s, $cast, $date, $venue) {
        $mid = trim($date . ($with_venue && $venue !== '' ? ' ' . $venue : ''));
        $t = $s['title'] . ($mid !== '' ? ' · ' . $mid : '');
        if ($n_cast > 0 && $cast) $t .= ' · 출연 ' . implode(', ', array_slice($cast, 0, $n_cast)) . (count($cast) > $n_cast ? ' 외' : '');
        return $t;
    };
    $title = $make(2, TRUE);
    if (mb_strlen($title) > 60) $title = $make(1, TRUE);
    if (mb_strlen($title) > 60) $title = $make(0, TRUE);
    if (mb_strlen($title) > 60) $title = $make(0, FALSE);
    $lead = ($cast ? '출연 ' . implode(', ', array_slice($cast, 0, 5)) . (count($cast) > 5 ? ' 외' : '') . ' · ' : '')
        . show_period($s) . ' · ' . trim(($area !== '' && mb_strpos($venue, $area) === 0 ? '' : $area . ' ') . $venue) . '.';
    $desc = truncate_text($lead . ' ' . $s['genre'] . ' 「' . $s['title'] . '」 ' . $s['story'], 150);
    return array($title . ' | ' . $site, $desc);
}

/** ongoing / upcoming / ended (날짜 기준: KOPIS 상태값이 하루 늦게 바뀌는 것을 피함) */
function show_status($s, $today) { return place_status($s, $today); }

function show_badge($s, $today)
{
    $st = place_status($s, $today);
    if ($st === 'ended') return '공연 종료';
    if ($st === 'ongoing') {
        if ($s['end_dt'] === $today) return '오늘 마지막';
        if ($s['end_dt'] === date('Ymd', ymd_to_ts($today) + 86400) && (! isset($s['openrun']) || $s['openrun'] !== 'Y')) return '내일 마지막';
        return '공연 중';
    }
    $d = days_between($today, $s['start_dt']);
    return $d === 1 ? '내일 시작' : "D-{$d}";
}

/** 종료가 임박한 공연의 예매 안내 문구 (KOPIS 에는 예매 마감일 값이 없어 종료일로 짐작). 해당 없으면 '' */
function show_booking_note($s, $today)
{
    if (place_status($s, $today) !== 'ongoing' || (isset($s['openrun']) && $s['openrun'] === 'Y')) return '';
    if ($s['end_dt'] === $today) return '오늘이 마지막 공연이에요. 예매는 이미 마감됐을 수 있으니 예매처에서 확인해 주세요.';
    if ($s['end_dt'] === date('Ymd', ymd_to_ts($today) + 86400)) return '내일이 마지막 공연이에요. 예매가 곧 마감될 수 있으니 예매처에서 확인해 주세요.';
    return '';
}

/** 서울특별시 -> 서울, 충청북도 -> 충북 ... */
function show_area_short($area)
{
    static $map = array('충청북도' => '충북', '충청남도' => '충남', '전라남도' => '전남', '경상북도' => '경북', '경상남도' => '경남',
        '전북특별자치도' => '전북', '전라북도' => '전북', '전남광주통합특별시' => '전남광주');
    $area = trim((string) $area);
    if (isset($map[$area])) return $map[$area];
    return preg_replace('/(특별자치시|특별자치도|특별시|광역시|도)$/u', '', $area);
}

/** 카드·상세에 보일 가격 요약: '30,000원~' / '무료' / '' (모름) */
function show_price_label($s)
{
    if (! isset($s['price_min']) || $s['price_min'] === NULL) return '';
    return (int) $s['price_min'] === 0 ? '무료' : number_format((int) $s['price_min']) . '원~';
}

/** 가격 안내문을 좌석별 줄로 나눔 ("R석 150,000원, S석 120,000원" -> 2줄). 숫자 안의 쉼표(150,000)는 건드리지 않음 */
function show_price_lines($text)
{
    $parts = preg_split('/,\s+/u', trim((string) $text));
    return array_values(array_filter(array_map('trim', $parts), function ($v) { return $v !== ''; }));
}

/** 포스터·소개 이미지는 https 만 (http 는 https 로 바꿔 줌) */
function show_img($url) { return safe_img($url); }

/** 예매처 링크는 http(s) 만 허용 */
function show_safe_link($url)
{
    $url = trim((string) $url);
    return preg_match('#^https?://#i', $url) ? $url : '';
}


/** 커뮤니티 메뉴: 노출 중인 게시판 (key => 행). 테이블이 없으면 빈 배열이라 메뉴도 나타나지 않음 */
function community_menu()
{
    static $m = NULL;
    if ($m === NULL) {
        $CI =& get_instance();
        $CI->load->model('board_model');
        $m = $CI->board_model->ready() ? $CI->board_model->listed() : array();   // 공지 게시판은 메뉴에서 뺌
    }
    return $m;
}

/** 게시판 주소 (오늘이야기는 /diary) */
function community_url($b)
{
    return $b['kind'] === 'diary' ? site_url('diary') : site_url('community/' . $b['board_key']);
}

/** 로그인한 회원의 안 읽은 알림 수 (테이블이 없으면 0) */
function notif_unread($member)
{
    static $n = NULL;
    if ($n === NULL) {
        $n = 0;
        if (! empty($member)) {
            $CI =& get_instance();
            $CI->load->model('notification_model');
            $n = $CI->notification_model->unread_count((int) $member['id']);
        }
    }
    return $n;
}

/** 로그인한 회원의 안 읽은 쪽지 수. 비회원이거나 쪽지 테이블이 없으면 NULL (쪽지 메뉴·버튼을 숨길 때 씀) */
function msg_unread($member)
{
    static $n = FALSE;
    if ($n === FALSE) {
        $n = NULL;
        if (! empty($member)) {
            $CI =& get_instance();
            $CI->load->model('message_model');
            if ($CI->message_model->ready()) $n = $CI->message_model->unread_count((int) $member['id']);
        }
    }
    return $n;
}

/** 닉네임 옆 '쪽지' 링크. 비회원($me_id 0)·본인·운영자(번호 0) 글이거나 쪽지 기능이 없으면 '' */
function msg_link($member_id, $me_id)
{
    $id = (int) $member_id;
    if (! $me_id || $id < 1 || $id === (int) $me_id) return '';
    $CI =& get_instance();
    $CI->load->model('message_model');
    if (! $CI->message_model->ready()) return '';
    return ' <a class="msg-to" href="' . e(site_url('messages/write?to=' . $id)) . '" rel="nofollow" title="쪽지 보내기" aria-label="쪽지 보내기">✉️</a>';
}

/** 신년운세 링크용: array(해, 메뉴 이름 "🐑 2027 신년운세"). 문구 파일(config/newyear_YYYY.php)이 있는 가장 최근 해 */
function newyear_link()
{
    static $out = NULL;
    if ($out === NULL) {
        get_instance()->load->library(array('fortune_daily', 'fortune_newyear'));
        $y = Fortune_newyear::latest();
        $out = array($y, Fortune_newyear::info($y)['emoji'] . ' ' . $y . ' 신년운세');
    }
    return $out;
}

/**
 * 게시판 글쓰기 폼(<form>)에 붙일 에디터 속성 문자열 (이야기 에디터 assets/js/diary/editor.js 가 읽음)
 * $ctx: Board_model::editor_context() 결과
 */
function board_editor_attrs($ctx, $csrf, $max, $placeholder, $has_error = FALSE)
{
    $a = array(
        'id' => 'boardForm', 'data-key-prefix' => 'board', 'data-slot' => $ctx['slot'], 'data-mid' => (int) $ctx['mid'],
        'data-draft' => json_encode($ctx['draft'], JSON_UNESCAPED_UNICODE), 'data-diary-updated' => $ctx['updated'], 'data-error' => $has_error ? '1' : '',
        'data-draft-url' => site_url('community/draft'), 'data-draft-delete-url' => site_url('community/draft/delete'),
        'data-ping-url' => site_url('diary/ping'), 'data-login-url' => site_url('login'),
        'data-emoji-url' => asset('assets/js/diary/emoji-data.json'), 'data-fonts' => json_encode(diary_font_keys()),
        'data-upload' => $ctx['upload_ok'] ? '1' : '0', 'data-upload-url' => site_url('diary/upload'), 'data-csrf' => $csrf,
        'data-max' => (int) $max, 'data-placeholder' => $placeholder,
    );
    $out = '';
    foreach ($a as $k => $v) $out .= ' ' . $k . '="' . e($v) . '"';
    return $out;
}

/**
 * 글 본문 HTML 의 빈 alt 사진에 설명 채우기: "제목 사진 1", "제목 사진 2" …
 * 회원 글 사진은 저장할 때 alt="" 로 정리되므로(Html_sanitizer) 화면에 보여 줄 때 글 제목으로 채움. 이미 alt 가 있는 사진은 그대로.
 */
function img_alt_fill($html, $label)
{
    $label = trim(preg_replace('/\s+/u', ' ', (string) $label));
    if ($label === '') $label = '본문';
    $n = 0;
    return preg_replace_callback('/<img\b([^>]*?)\salt=""([^>]*)>/i', function ($m) use ($label, &$n) {
        $n++;
        return '<img' . $m[1] . ' alt="' . e(mb_substr($label, 0, 80) . ' 사진 ' . $n) . '"' . $m[2] . '>';
    }, (string) $html);
}

/** 닉네임 앞에 붙는 프로필 아이콘 <img> (허용된 아이콘이 없으면 빈 문자열) */
function member_icon_img($path)
{
    $path = (string) $path;
    if ($path === '' || strpos($path, 'uploads/icons/') !== 0 || strpos($path, '..') !== FALSE) return '';
    return '<img class="mi" src="' . e(base_url($path)) . '" alt="프로필 아이콘" width="20" height="20" loading="lazy"> ';
}

/** 쿼리에 붙일 아이콘 칼럼 (마이그레이션 전 서버에서도 쿼리가 깨지지 않게) */
function member_icon_col($alias = 'm')
{
    static $has = NULL;
    if ($has === NULL) $has = get_instance()->db->field_exists('icon_path', 'members');
    return $has ? $alias . '.icon_path' : 'NULL AS icon_path';
}

/* ===== 광고 자리 (관리자 > 설정 의 광고 코드) ===== */

/** 설정에 광고 코드가 있으면 감싸서 돌려줌, 없으면 ''. $key: infeed | article */
function ad_slot($key, $class = '')
{
    $CI =& get_instance();
    $code = trim((string) $CI->settings->get('ad_' . $key, ''));
    if ($code === '') return '';
    return '<div class="ad-slot ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" aria-label="광고"><span class="ad-label">광고</span>' . $code . '</div>';
}

/** 본문 HTML 의 첫 <h2> 앞에 본문 광고를 넣음 (h2 가 없거나 광고 코드가 없으면 그대로) */
function ad_before_first_h2($html)
{
    $ad = ad_slot('article', 'in-article');
    if ($ad === '' || ! preg_match('/<h2[\s>]/i', $html, $m, PREG_OFFSET_CAPTURE)) return $html;
    return substr($html, 0, $m[0][1]) . $ad . substr($html, $m[0][1]);
}

/**
 * 주소(충청북도 괴산군 …)에서 검색어로 쓸 [표시 이름, 검색어]를 뽑음.
 * 광역시·특별시는 그 이름(광주광역시 → 광주), 시·군은 접미사를 떼고 도 이름을 앞에 붙임(충북 괴산: 강원 고성·경남 고성처럼 같은 이름 구분).
 * 뽑을 수 없으면 array('', '').
 */
function affiliate_place_keyword($addr)
{
    $prov = array('경기도' => '경기', '강원도' => '강원', '강원특별자치도' => '강원', '충청북도' => '충북', '충청남도' => '충남', '경상북도' => '경북', '경상남도' => '경남',
        '전라북도' => '전북', '전북특별자치도' => '전북', '전라남도' => '전남', '제주특별자치도' => '제주');
    $p = ''; $toks = array_slice(preg_split('/\s+/u', trim((string) $addr)), 0, 3);
    foreach ($toks as $tok) {
        if (isset($prov[$tok])) { $p = $prov[$tok]; continue; }
        if (preg_match('/^(.{2,}?)(특별자치시|특별시|광역시)$/u', $tok, $m)) return array($m[1], $m[1]);
        if (preg_match('/^(.{2,}?)(시|군)$/u', $tok, $m)) { $c = mb_strlen($m[1]) >= 2 ? $m[1] : $tok; return array($c, trim($p . ' ' . $c)); }
    }
    return array('', '');
}

/**
 * 제휴 링크 목록 (config/affiliate.php). 검색어가 정해지면 그 지역 검색 딥링크, 없으면 관리자 설정의 대표 링크.
 * 검색어: 지역 표(kw: 광역시·제주)가 먼저, 없으면 주소의 "도 시·군".
 * @param string $region 지역 짧은 이름(부산 …)  @param string $addr 장소 주소  @return array 라벨 => https 주소
 */
function affiliate_links($region, $addr = '')
{
    $CI =& get_instance();
    $CI->config->load('affiliate', TRUE);
    $tpl = (string) $CI->config->item('affiliate_url', 'affiliate');
    list($city, $cityq) = affiliate_place_keyword($addr);
    $out = array();
    foreach ((array) $CI->config->item('affiliate_merchants', 'affiliate') as $m => $d) {
        $name = isset($d['kw'][$region]) ? $region : $city;
        $q = isset($d['kw'][$region]) ? $d['kw'][$region] : $cityq;
        if ($q !== '') {
            $tu = str_replace('{q}', rawurlencode($q), $d['target']);
            $out[$name . ' ' . $d['noun'] . ' · ' . $d['label']] = str_replace(array('{m}', '{tu}'), array($m, rawurlencode($tu)), $tpl);
        } else {
            $u = trim((string) $CI->settings->get($d['setting'], ''));
            if (preg_match('#^https://#i', $u)) $out[$d['label'] . ' 둘러보기'] = $u;
        }
    }
    return $out;
}

// ---------------------------------------------------------------- 구조화 데이터 (schema.org JSON-LD)
// 검색 결과에 날짜·장소·가격이 표시되도록 상세 페이지에 넣습니다. 값은 모두 JSON 으로 이스케이프되고 </script> 는 HEX_TAG 로 막습니다.

function ld_script(array $data)
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>' . "\n";
}

/** YYYYMMDD → YYYY-MM-DD (형식이 아니면 빈 문자열) */
function ld_date($s)
{
    $s = (string) $s;
    return preg_match('/^\d{8}$/', $s) ? substr($s, 0, 4) . '-' . substr($s, 4, 2) . '-' . substr($s, 6, 2) : '';
}

/** 빵부스러기: $items = array(array('이름', '주소(경로 또는 전체 URL)'), ...) — 마지막(현재 페이지)은 주소를 비워도 됨 */
function ld_breadcrumbs(array $items)
{
    $list = array();
    foreach (array_values($items) as $i => $it) {
        $row = array('@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0]);
        if (! empty($it[1])) $row['item'] = strpos($it[1], 'http') === 0 ? $it[1] : site_url($it[1]);
        $list[] = $row;
    }
    return ld_script(array('@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list));
}

function ld_event_base($type, $name, $start, $end, $place_name, $address, $desc, $img, $url)
{
    $ld = array('@context' => 'https://schema.org', '@type' => $type, 'name' => $name, 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => array('@type' => 'Place', 'name' => $place_name !== '' ? $place_name : $address, 'address' => $address !== '' ? $address : $place_name), 'url' => $url);
    if ($start !== '') $ld['startDate'] = $start;
    if ($end !== '') $ld['endDate'] = $end;
    $desc = trim(preg_replace('/\s+/u', ' ', (string) $desc));
    if ($desc !== '') $ld['description'] = mb_substr($desc, 0, 300);
    if ($img !== '') $ld['image'] = array($img);
    return $ld;
}

/** 축제 상세: Event + 빵부스러기 */
function ld_festival($p, $region, $img)
{
    $url = site_url('travel/festival/' . $p['contentid']);
    $ld = ld_event_base('Event', $p['title'], ld_date($p['start_dt']), ld_date($p['end_dt']), '', (string) $p['addr'], $p['overview'], $img, $url);
    if (! empty($p['mapy']) && ! empty($p['mapx'])) $ld['location']['geo'] = array('@type' => 'GeoCoordinates', 'latitude' => (float) $p['mapy'], 'longitude' => (float) $p['mapx']);
    return ld_script($ld) . ld_breadcrumbs(array(array('여행', 'travel'), array($region, 'travel/region/' . $p['region']), array($p['title'])));
}

/** 공연 상세: Event(공연장·가격·예매 링크) + 빵부스러기 */
function ld_show($s, $img)
{
    $v = ! empty($s['venue_info']) ? $s['venue_info'] : array();
    $addr = ! empty($v['addr']) ? $v['addr'] : trim($s['area'] . ' ' . $s['venue']);
    $ld = ld_event_base('Event', $s['title'], ld_date($s['start_dt']), ($s['openrun'] ?? 'N') === 'Y' ? '' : ld_date($s['end_dt']), (string) $s['venue'], $addr, $s['story'], $img, site_url('show/' . $s['show_id']));
    if (! empty($s['cast_txt'])) {
        $ld['performer'] = array();
        foreach (array_slice(array_filter(array_map('trim', preg_split('/[,\n]/u', (string) $s['cast_txt']))), 0, 8) as $n) $ld['performer'][] = array('@type' => 'Person', 'name' => preg_replace('/\s*등$/u', '', $n));
        if (! $ld['performer']) unset($ld['performer']);
    }
    $book = '';
    foreach ((array) $s['links'] as $l) { $u = function_exists('show_safe_link') ? show_safe_link($l['url'] ?? '') : ''; if ($u !== '') { $book = $u; break; } }
    if ($s['price_min'] !== NULL && $s['price_min'] !== '' && $book !== '') {
        $ld['offers'] = array('@type' => 'Offer', 'url' => $book, 'price' => (string) (int) $s['price_min'], 'priceCurrency' => 'KRW');
    }
    return ld_script($ld) . ld_breadcrumbs(array(array('공연', 'show'), array($s['genre'], show_hub_path($s['genre']) !== '' ? show_hub_path($s['genre']) : 'show?genre=' . rawurlencode($s['genre'])), array($s['title'])));
}

/** 영화 상세: Movie + 빵부스러기 */
function ld_movie($row, $info)
{
    $ld = array('@context' => 'https://schema.org', '@type' => 'Movie', 'name' => $row['name'], 'url' => site_url('movies/' . $row['movie_cd']));
    if (! empty($info['name_en'])) $ld['alternateName'] = $info['name_en'];
    if (! empty($row['open_dt'])) $ld['datePublished'] = $row['open_dt'];
    $img = safe_img($info['poster'] ?? '');
    if ($img !== '') $ld['image'] = $img;
    $plot = trim(preg_replace('/\s+/u', ' ', (string) ($info['plot'] ?? '')));
    if ($plot !== '') $ld['description'] = mb_substr($plot, 0, 300);
    if (! empty($info['genres'])) $ld['genre'] = array_values($info['genres']);
    foreach (array('directors' => 'director', 'actors' => 'actor') as $k => $prop) {
        if (empty($info[$k])) continue;
        $ld[$prop] = array();
        foreach (array_slice($info[$k], 0, 6) as $n) $ld[$prop][] = array('@type' => 'Person', 'name' => $n);
    }
    if (! empty($info['rating']) && (int) ($info['rating_votes'] ?? 0) > 0) {
        $ld['aggregateRating'] = array('@type' => 'AggregateRating', 'ratingValue' => (float) $info['rating'], 'bestRating' => 10, 'ratingCount' => (int) $info['rating_votes']);
    }
    return ld_script($ld) . ld_breadcrumbs(array(array('박스오피스', 'movies'), array($row['name'])));
}

/** 관광지 상세: TouristAttraction + 빵부스러기 */
function ld_place($p, $region, $img)
{
    $ld = array('@context' => 'https://schema.org', '@type' => 'TouristAttraction', 'name' => $p['title'], 'url' => site_url('travel/place/' . $p['contentid']));
    if ($p['addr'] !== '') $ld['address'] = $p['addr'];
    $ov = trim(preg_replace('/\s+/u', ' ', (string) $p['overview']));
    if ($ov !== '') $ld['description'] = mb_substr($ov, 0, 300);
    if ($img !== '') $ld['image'] = array($img);
    if (! empty($p['tel'])) $ld['telephone'] = $p['tel'];
    if (! empty($p['mapy']) && ! empty($p['mapx'])) $ld['geo'] = array('@type' => 'GeoCoordinates', 'latitude' => (float) $p['mapy'], 'longitude' => (float) $p['mapx']);
    return ld_script($ld) . ld_breadcrumbs(array(array('여행', 'travel'), array($region, 'travel/region/' . $p['region']), array($p['title'])));
}

// ---------------------------------------------------------------- 공연 롱테일 허브 (/show/genre/{장르}/{지역}, /show/area/{지역})
/** KOPIS 장르 이름 => 주소용 영문 (목록에 없는 장르는 허브를 만들지 않음) */
function show_genre_slugs()
{
    return array('연극' => 'play', '뮤지컬' => 'musical', '서양음악(클래식)' => 'classic', '한국음악(국악)' => 'gugak', '대중음악' => 'concert',
        '무용(서양/한국무용)' => 'dance', '대중무용' => 'popdance', '서커스/마술' => 'circus', '복합' => 'complex');
}

/** 장르 이름에서 짧게 읽히는 말 (제목·문장용): '서양음악(클래식)' => '클래식' */
function show_genre_short($g)
{
    static $m = array('서양음악(클래식)' => '클래식', '한국음악(국악)' => '국악', '무용(서양/한국무용)' => '무용', '서커스/마술' => '서커스·마술');
    return isset($m[$g]) ? $m[$g] : $g;
}

/** 시도 짧은 이름(show_area_short 결과) => 주소용 영문 */
function show_area_slugs()
{
    return array('서울' => 'seoul', '부산' => 'busan', '대구' => 'daegu', '인천' => 'incheon', '광주' => 'gwangju', '대전' => 'daejeon', '울산' => 'ulsan', '세종' => 'sejong',
        '경기' => 'gyeonggi', '강원' => 'gangwon', '충북' => 'chungbuk', '충남' => 'chungnam', '전북' => 'jeonbuk', '전남' => 'jeonnam', '경북' => 'gyeongbuk', '경남' => 'gyeongnam', '제주' => 'jeju');
}

/** 허브 주소(경로). 장르·지역 이름이 목록에 없으면 '' ($genre 이 '' 이면 지역 허브, $area 가 '' 이면 장르 허브) */
function show_hub_path($genre = '', $area = '')
{
    $g = show_genre_slugs(); $a = show_area_slugs();
    $as = $area !== '' ? ($a[show_area_short($area)] ?? '') : '';
    if ($area !== '' && $as === '') return '';
    if ($genre === '') return $as !== '' ? 'show/area/' . $as : '';
    if (! isset($g[$genre])) return '';
    return 'show/genre/' . $g[$genre] . ($as !== '' ? '/' . $as : '');
}

/** 허브 본문 첫 단락: 건수·진행 중·곧 끝나는 공연·공연장·가격을 문장으로 (페이지마다 내용이 달라지게) */
function show_hub_story($label, $rows, $today)
{
    $n = count($rows);
    if (! $n) return "{$label} 공연 정보가 아직 없습니다.";
    $on = array_values(array_filter($rows, function ($s) use ($today) { return $s['start_dt'] <= $today; }));
    $t = "지금 {$label} 공연은 {$n}개가 진행 중이거나 예정되어 있습니다.";
    if ($on) {
        $t .= ' 이 중 ' . count($on) . '개는 바로 오늘 볼 수 있어요.';
        usort($on, function ($a, $b) { return strcmp($a['end_dt'], $b['end_dt']); });
        $soon = $on[0];
        if ($soon['end_dt'] !== '99999999' && days_between($today, $soon['end_dt']) <= 14 && ($soon['openrun'] ?? 'N') !== 'Y') $t .= ' 가장 먼저 막을 내리는 공연은 「' . $soon['title'] . '」(' . show_ymd($soon['end_dt']) . '까지)입니다.';
    }
    $venues = array();
    foreach ($rows as $s) if ($s['venue'] !== '') $venues[$s['venue']] = ($venues[$s['venue']] ?? 0) + 1;
    arsort($venues);
    if (count($venues) > 1) $t .= ' 공연장은 ' . implode(', ', array_slice(array_keys($venues), 0, 3)) . ' 등에서 가장 많이 열립니다.';
    $prices = array_filter(array_column($rows, 'price_min'), function ($p) { return $p !== NULL && $p !== '' && (int) $p > 0; });
    if ($prices) $t .= ' 티켓은 ' . number_format((int) min($prices)) . '원부터 시작합니다.';
    return $t;
}
