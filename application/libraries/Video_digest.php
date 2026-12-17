<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 매거진 '볼거리' 주간 영상 모음 자동 발행 (정기 글 작업 Content_digest 에서 함께 실행)
 *
 *   week($today) : 금·토·일요일에 그 주(월~) 글 1편. slug videos-week-YYYYMMDD(그 주 월요일)
 *                  분야마다 최근 7일 안에 올라온 영상을 조회수 순으로 찾아 2편씩(채널 중복 없이) 골라
 *                  순위표 + 분야별 영상(공식 플레이어) + 길이·조회수·좋아요·하루 평균 조회수·한 줄 소개로 정리.
 *
 * 2026-11-30 에 영상 1편 = 글 1편 초안 방식은 중단했고(영상+설명 요약만으로는 독자적 내용이 부족),
 * 여러 영상을 이 사이트가 계산한 수치와 함께 묶는 주간 모음으로 다시 켰습니다.
 * 키: 관리자 > 설정의 YOUTUBE_KEY (YouTube Data API v3). 분야·검색어: 설정 yt_topics (관리자 > API 갱신).
 * 할당량: search.list 100/회 × 검색어 수 + videos.list 1 (기본 일 10,000).
 */
class Video_digest
{
    const DEFAULT_TOPICS = "예능·코미디: 예능 하이라이트, 웃긴 영상\n여행·먹방: 여행 브이로그, 먹방\n동물·자연: 동물 영상, 자연 다큐";
    const PER_TOPIC = 2;
    const MIN_TOTAL = 4;
    const DOW = array('일', '월', '화', '수', '목', '금', '토');
    const NTH = array(1 => '첫째', 2 => '둘째', 3 => '셋째', 4 => '넷째', 5 => '다섯째');

    private $CI;
    private $key = '';

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('settings', 'http_client'));
        $this->CI->load->model('post_model');
        $this->key = $this->CI->settings->api_key('YOUTUBE_KEY');
    }

    public function has_key() { return $this->key !== ''; }

    /** "분야: 검색어, 검색어" 한 줄에 한 분야 → array(분야 => array(검색어...)) */
    public static function parse_topics($text)
    {
        $out = array();
        foreach (preg_split('/\r?\n/', (string) $text) as $line) {
            if (strpos($line, ':') === FALSE) continue;
            list($name, $qs) = array_map('trim', explode(':', $line, 2));
            $qs = array_values(array_filter(array_map('trim', explode(',', $qs))));
            if ($name !== '' && $qs) $out[mb_substr($name, 0, 20)] = array_slice($qs, 0, 3);
        }
        return $out;
    }

    /** @return TRUE 발행, NULL 이미 있음/때가 아님, string 건너뛴 이유 */
    public function week($today)
    {
        $ts = mktime(12, 0, 0, (int) substr($today, 4, 2), (int) substr($today, 6, 2), (int) substr($today, 0, 4));
        $dow = (int) date('w', $ts);
        if (! in_array($dow, array(5, 6, 0), TRUE)) return NULL;
        $mon = date('Ymd', $ts - (($dow + 6) % 7) * 86400);
        $slug = 'videos-week-' . $mon;
        if ($this->CI->post_model->slug_exists($slug)) return NULL;

        $topics = self::parse_topics($this->CI->settings->get('yt_topics', self::DEFAULT_TOPICS));
        if (! $topics) return '영상 분야 설정 없음';

        // 1) 분야별 검색 → 후보 영상 번호
        $since = gmdate('Y-m-d\TH:i:s\Z', time() - 7 * 86400);
        $cand = array();   // 분야 => array(vid...)
        foreach ($topics as $name => $qs) {
            $cand[$name] = array();
            foreach ($qs as $q) {
                list($code, $d) = $this->CI->http_client->get_json('https://www.googleapis.com/youtube/v3/search', array(
                    'key' => $this->key, 'part' => 'snippet', 'type' => 'video', 'q' => $q, 'order' => 'viewCount', 'maxResults' => 15,
                    'regionCode' => 'KR', 'relevanceLanguage' => 'ko', 'videoEmbeddable' => 'true', 'safeSearch' => 'strict',
                    'publishedAfter' => $since,
                ));
                if ($code >= 400) throw new RuntimeException('YouTube HTTP ' . $code . (isset($d['error']['message']) ? ': ' . mb_substr(strip_tags($d['error']['message']), 0, 120) : ''));
                foreach ((array) @$d['items'] as $it) {
                    $vid = isset($it['id']['videoId']) ? $it['id']['videoId'] : '';
                    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $vid)) $cand[$name][] = $vid;
                }
            }
        }
        $all = array_values(array_unique(call_user_func_array('array_merge', array_values($cand))));
        if (! $all) return '최근 7일 영상 검색 결과 없음';

        // 2) 상세(길이·조회수·좋아요·전체 설명) — 50개씩
        $info = array();
        foreach (array_chunk($all, 50) as $ids) {
            list($code, $d) = $this->CI->http_client->get_json('https://www.googleapis.com/youtube/v3/videos', array(
                'key' => $this->key, 'part' => 'snippet,contentDetails,statistics,status', 'id' => implode(',', $ids),
            ));
            if ($code >= 400) throw new RuntimeException('YouTube videos HTTP ' . $code);
            foreach ((array) @$d['items'] as $v) $info[$v['id']] = $v;
        }

        // 3) 분야마다 조회수 순 2편 (쇼츠·생방송·임베드 불가·같은 채널 제외)
        $picked = array(); $usedVid = array(); $usedCh = array();
        foreach ($cand as $name => $vids) {
            $rows = array();
            foreach (array_unique($vids) as $vid) {
                if (isset($usedVid[$vid]) || ! isset($info[$vid])) continue;
                $v = $info[$vid]; $sn = $v['snippet'];
                $sec = self::seconds(isset($v['contentDetails']['duration']) ? $v['contentDetails']['duration'] : '');
                if ($sec < 90 || $sec > 3600) continue;                                    // 쇼츠·긴 생방송 다시보기 제외
                if (isset($v['status']['embeddable']) && ! $v['status']['embeddable']) continue;
                if (! empty($sn['liveBroadcastContent']) && $sn['liveBroadcastContent'] !== 'none') continue;
                if (preg_match('/#shorts?\b/i', $sn['title'] . ' ' . (isset($sn['description']) ? $sn['description'] : ''))) continue;
                if (isset($usedCh[$sn['channelId']])) continue;
                $rows[] = array(
                    'vid' => $vid, 'topic' => $name, 'sec' => $sec,
                    'title' => self::txt($sn['title']), 'channel' => self::txt($sn['channelTitle']), 'channel_id' => $sn['channelId'],
                    'published' => strtotime($sn['publishedAt']),
                    'views' => (int) @$v['statistics']['viewCount'], 'likes' => isset($v['statistics']['likeCount']) ? (int) $v['statistics']['likeCount'] : NULL,
                    'comments' => isset($v['statistics']['commentCount']) ? (int) $v['statistics']['commentCount'] : NULL,
                    'line' => self::first_line(isset($sn['description']) ? $sn['description'] : ''),
                    'thumb' => isset($sn['thumbnails']['high']['url']) ? $sn['thumbnails']['high']['url'] : "https://i.ytimg.com/vi/{$vid}/hqdefault.jpg",
                );
            }
            usort($rows, function ($a, $b) { return $b['views'] <=> $a['views']; });
            $n = 0;
            foreach ($rows as $r) {
                if ($n >= self::PER_TOPIC) break;
                if (isset($usedCh[$r['channel_id']])) continue;
                $picked[] = $r; $usedVid[$r['vid']] = 1; $usedCh[$r['channel_id']] = 1; $n++;
            }
        }
        if (count($picked) < self::MIN_TOTAL) return '고른 영상이 ' . count($picked) . '편뿐';

        return $this->publish_week($mon, $slug, $picked);
    }

    private function publish_week($mon, $slug, $picked)
    {
        $now = time();
        foreach ($picked as &$r) $r['per_day'] = (int) round($r['views'] / max(1, ($now - $r['published']) / 86400));
        unset($r);
        $rank = $picked;
        usort($rank, function ($a, $b) { return $b['views'] <=> $a['views']; });
        $top = $rank[0];
        $fast = $picked; usort($fast, function ($a, $b) { return $b['per_day'] <=> $a['per_day']; }); $fast = $fast[0];
        $totalViews = array_sum(array_column($picked, 'views'));
        $totalSec = array_sum(array_column($picked, 'sec'));
        $topics = array_values(array_unique(array_column($picked, 'topic')));

        $m = (int) substr($mon, 4, 2);
        $wk = self::NTH[(int) ceil((int) substr($mon, 6, 2) / 7)];
        $title = $m . '월 ' . $wk . ' 주 재밌는 영상 ' . count($picked) . '편: ' . implode('·', $topics);
        $intro = '최근 7일 동안 올라온 영상 가운데 ' . implode(', ', $topics) . ' 분야에서 조회수가 높은 영상을 분야마다 ' . self::PER_TOPIC . '편씩, 모두 ' . count($picked) . '편 골랐어요. '
            . '가장 많이 본 영상은 「' . $top['title'] . '」(조회수 ' . self::num($top['views']) . '회)이고, '
            . ($fast['vid'] !== $top['vid'] ? '올라온 뒤 하루 평균 조회수가 가장 높은 영상은 「' . $fast['title'] . '」(하루 ' . self::num($fast['per_day']) . '회)입니다. ' : '하루 평균 조회수로도 1위(하루 ' . self::num($top['per_day']) . '회)입니다. ')
            . '모두 보면 ' . self::dur_ko($totalSec) . ' 정도 걸려요.';

        $md = $intro . "\n\n## 한눈에 보기\n\n| 순위 | 영상 | 분야 | 길이 | 조회수 | 하루 평균 |\n|--:|---|---|--:|--:|--:|\n";
        $i = 0;
        foreach ($rank as $r) {
            $md .= '| ' . (++$i) . ' | [' . self::esc(mb_strimwidth($r['title'], 0, 60, '…', 'UTF-8')) . '](#v-' . $r['vid'] . ') | ' . self::esc($r['topic']) . ' | ' . self::dur($r['sec']) . ' | ' . self::num($r['views']) . ' | ' . self::num($r['per_day']) . " |\n";
        }
        $md .= "\n";

        $cur = NULL;
        foreach ($picked as $r) {
            if ($r['topic'] !== $cur) { $cur = $r['topic']; $md .= '## ' . self::esc($cur) . "\n\n"; }
            $md .= '<a id="v-' . $r['vid'] . '"></a>' . "\n\n### " . self::esc($r['title']) . "\n\n"
                . '<div class="video-embed"><iframe src="https://www.youtube-nocookie.com/embed/' . $r['vid'] . '" title="' . htmlspecialchars($r['title'], ENT_QUOTES, 'UTF-8') . '" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture; fullscreen"></iframe></div>' . "\n\n";
            $facts = array();
            $facts[] = '- **채널**: [' . self::esc($r['channel']) . '](https://www.youtube.com/channel/' . $r['channel_id'] . ')';
            $facts[] = '- **길이**: ' . self::dur($r['sec']) . ' · **올린 날**: ' . date('n월 j일', $r['published']) . '(' . self::DOW[(int) date('w', $r['published'])] . ')';
            $stat = '- **조회수**: ' . self::num($r['views']) . '회 (하루 평균 ' . self::num($r['per_day']) . '회)';
            if ($r['likes'] !== NULL && $r['views'] > 0) $stat .= ' · **좋아요** ' . self::num($r['likes']) . '개 (조회 1,000회당 ' . number_format($r['likes'] / $r['views'] * 1000, 1) . '개)';
            if ($r['comments'] !== NULL) $stat .= ' · **댓글** ' . self::num($r['comments']) . '개';
            $facts[] = $stat;
            if ($r['line'] !== '') $facts[] = '- **영상 설명에서**: "' . self::esc($r['line']) . '"';
            $md .= implode("\n", $facts) . "\n\n";
        }

        // 좋아요 비율 1위 (좋아요가 공개된 영상만)
        $liked = array_filter($picked, function ($r) { return $r['likes'] !== NULL && $r['views'] >= 1000; });
        if (count($liked) >= 2) {
            usort($liked, function ($a, $b) { return ($b['likes'] / $b['views']) <=> ($a['likes'] / $a['views']); });
            $l = $liked[0];
            $md .= "## 이번 주 눈에 띄는 숫자\n\n- 조회수 대비 좋아요가 가장 많은 영상: [" . self::esc($l['title']) . '](#v-' . $l['vid'] . ') — 조회 1,000회당 좋아요 ' . number_format($l['likes'] / $l['views'] * 1000, 1) . "개\n"
                . '- 고른 영상 ' . count($picked) . '편의 조회수 합계: ' . self::num($totalViews) . "회\n\n";
        }

        $md .= "---\n\n영상은 YouTube Data API 로 " . date('n월 j일') . ' 기준 최근 7일 안에 올라온 영상을 분야별 검색어로 찾아 조회수 순으로 자동으로 고른 것입니다(쇼츠·생방송·같은 채널 중복 제외). '
            . "조회수·좋아요는 정리한 시점의 값이라 지금은 더 늘었을 수 있어요. 영상의 저작권은 각 원작자에게 있으며 YouTube 공식 플레이어로 재생됩니다.\n";

        $tags = implode(',', array_slice(array_unique(array_merge(array('재밌는 영상', '이번 주 영상'), $topics, array('유튜브 추천'))), 0, 6));
        $this->CI->post_model->save(0, array(
            'category_id' => $this->category_id(), 'title' => mb_substr($title, 0, 200), 'slug' => $slug,
            'description' => mb_substr(preg_replace('/\s+/u', ' ', $intro), 0, 300), 'content' => $md, 'tags' => mb_substr($tags, 0, 255),
            'cover' => mb_substr(safe_img($top['thumb']), 0, 255), 'cover_alt' => mb_substr($top['title'], 0, 200),
            'image_credit' => mb_substr('YouTube · ' . $top['channel'], 0, 200), 'status' => 'published', 'published_at' => date('Y-m-d H:i:s'),
        ));
        return TRUE;
    }

    // ---------------------------------------------------------------- 공통

    /** 카테고리 watch(볼거리)가 없으면 만든다 */
    private function category_id()
    {
        $db = $this->CI->db;
        $row = $db->get_where('categories', array('slug' => 'watch'))->row_array();
        if ($row) return (int) $row['id'];
        $max = (int) $db->select_max('sort_order', 'm')->get('categories')->row()->m;
        $db->insert('categories', array('slug' => 'watch', 'name' => '볼거리', 'description' => '이번 주 재밌는 영상 모음', 'sort_order' => $max + 1, 'created_at' => date('Y-m-d H:i:s')));
        return (int) $db->insert_id();
    }

    /** ISO 8601 길이(PT1H2M3S) → 초 */
    private static function seconds($iso)
    {
        if (! preg_match('/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', (string) $iso, $m)) return 0;
        return (int) @$m[1] * 86400 + (int) @$m[2] * 3600 + (int) @$m[3] * 60 + (int) @$m[4];
    }

    private static function dur($s) { $s = (int) $s; return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s, 60) % 60, $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60); }
    private static function dur_ko($s) { $m = (int) round($s / 60); return $m >= 60 ? intdiv($m, 60) . '시간' . ($m % 60 ? ' ' . ($m % 60) . '분' : '') : $m . '분'; }

    private static function num($n)
    {
        $n = (int) $n;
        if ($n >= 100000000) return rtrim(rtrim(number_format($n / 100000000, 1), '0'), '.') . '억';
        if ($n >= 10000) return rtrim(rtrim(number_format($n / 10000, 1), '0'), '.') . '만';
        return number_format($n);
    }

    private static function txt($s) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }

    /** 설명의 첫 의미 있는 줄 (링크·해시태그·협찬/구독 안내 제외), 최대 80자 */
    private static function first_line($desc)
    {
        foreach (preg_split('/\r?\n/u', (string) $desc) as $l) {
            $l = self::txt($l);
            if (mb_strlen($l) < 8) continue;
            if (preg_match('~https?://|www\.|^#|구독|좋아요|알림|협찬|광고|문의|instagram|인스타|@\w~iu', $l)) continue;
            return mb_strimwidth($l, 0, 80, '…', 'UTF-8');
        }
        return '';
    }

    private static function esc($s) { return strtr(htmlspecialchars((string) $s, ENT_NOQUOTES, 'UTF-8'), array('*' => '\*', '_' => '\_', '[' => '\[', ']' => '\]', '`' => '\`', '|' => '\|')); }
}
