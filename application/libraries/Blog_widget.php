<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 여행·축제 메뉴의 "혼자 즐기는 이야기" 위젯: 네이버·다음(카카오) 블로그 검색 결과의 제목·짧은 요약·링크만 보여 줌 (본문은 가져오지 않음).
 *  - 주제는 요일별로 하나 (TOPICS). 하루에 한 번만 검색해 settings 에 캐시하므로 방문마다 외부 API 를 부르지 않음.
 *  - 키: 관리자 > 설정의 NAVER API HUB Client ID/Secret (NAVER_HUB_*, 개발자센터의 검색 API 는 신규 신청 종료),
 *        카카오 REST API 키 (OAUTH_KAKAO_ID, 카카오 개발자 콘솔에서 검색 API 사용 가능해야 함). 둘 중 하나만 있어도 동작.
 *        HUB 키가 없고 예전 개발자센터 키(OAUTH_NAVER_*)에 검색 API 가 이미 있으면 그걸로 호출 (2027-06-30 지원 종료 예정)
 *  - 검색이 실패하면 어제 캐시를 그대로 보여 주고, 30분 뒤에 다시 시도.
 */
class Blog_widget
{
    /** 요일(date('w'): 0=일) → 검색어 */
    const TOPICS = array(
        0 => '혼자 가기 좋은 국내여행', 1 => '직장인 혼자 취미 추천', 2 => '집에서 혼자 하는 취미', 3 => '혼자 가기 좋은 국내여행',
        4 => '직장인 혼자 취미 추천', 5 => '주말 혼행 코스', 6 => '주말 혼행 코스',
    );
    /** 주제별 꾸밈: 아이콘, 제목, 한 줄 소개, 색(CSS 클래스) — 우리 사이트의 고유한 안내 문구 */
    const META = array(
        '혼자 가기 좋은 국내여행' => array('🚆', '혼자라서 더 좋은 국내 여행', '눈치 볼 일 없이, 걷고 싶은 만큼 걷는 여행. 먼저 다녀온 사람들의 혼행 이야기를 모았어요.', 'a'),
        '직장인 혼자 취미 추천' => array('🎨', '퇴근 후 나만의 취미 찾기', '회사 밖에서 나를 채워 줄 취미가 필요할 때. 직장인들이 직접 쓴 시작 후기를 골라 봤어요.', 'b'),
        '집에서 혼자 하는 취미' => array('🏠', '집에서 즐기는 혼자만의 시간', '밖에 나가기 귀찮은 날에도 충분히 즐거운, 집콕 취미 이야기예요.', 'c'),
        '주말 혼행 코스' => array('🧳', '이번 주말, 혼자 떠나볼까요', '하루 이틀이면 충분한 주말 혼행 코스. 가기 전에 후기부터 읽어 보세요.', 'd'),
    );
    const CACHE_VERSION = 2;
    const PER_SOURCE = 4;
    const RETRY_SECONDS = 1800;
    const AD_WORDS = array('협찬', '광고', '체험단', '원고료', '소정의', '제공받', '파트너스');

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('settings', 'http_client'));
    }

    /** 주제의 꾸밈 정보: array(icon, title, intro, tone) */
    public static function meta($topic) { return isset(self::META[$topic]) ? self::META[$topic] : array('🧳', $topic, '', 'a'); }

    public static function topic($ts = NULL) { return self::TOPICS[(int) date('w', $ts ?: time())]; }

    private function keys()
    {
        $s = $this->CI->settings;
        $hub = $s->api_key('NAVER_HUB_ID') !== '' && $s->api_key('NAVER_HUB_SECRET') !== '';
        return array(
            'hub' => $hub,
            'nid' => $hub ? $s->api_key('NAVER_HUB_ID') : $s->api_key('OAUTH_NAVER_ID'),
            'nsec' => $hub ? $s->api_key('NAVER_HUB_SECRET') : $s->api_key('OAUTH_NAVER_SECRET'),
            'kakao' => $s->api_key('OAUTH_KAKAO_ID'),
        );
    }

    /** 위젯 데이터: array('topic' => 검색어, 'items' => [[title, snippet, url, blog, date, src], ...]) — 키가 없거나 결과가 없으면 items 가 빔 */
    public function get()
    {
        $k = $this->keys();
        $has = ($k['nid'] !== '' && $k['nsec'] !== '') || $k['kakao'] !== '';
        $topic = self::topic();
        if (! $has) return array('topic' => $topic, 'items' => array());

        $s = $this->CI->settings;
        $cache = json_decode((string) $s->get('blogw_cache', ''), TRUE);
        if (! is_array($cache) || empty($cache['items'])) $cache = array('day' => '', 'topic' => $topic, 'items' => array());
        if ($cache['day'] === date('Ymd') && $cache['topic'] === $topic && (int) (isset($cache['v']) ? $cache['v'] : 0) === self::CACHE_VERSION) return $cache;

        $last = (int) $s->get('blogw_try', '0');
        // 캐시 형식이 바뀐 직후(버전 불일치)에는 30분을 기다리지 않고 1분 간격으로만 제한
        $wait = ((int) (isset($cache['v']) ? $cache['v'] : 0) === self::CACHE_VERSION) ? self::RETRY_SECONDS : 60;
        if (time() - $last < $wait) return $cache;   // 방금 시도했으면 어제 것을 그대로
        $s->set('blogw_try', (string) time());                       // 여러 방문자가 동시에 검색하지 않도록 먼저 기록

        $items = $this->fetch($topic, $k);
        if (! $items) return $cache;
        $cache = array('v' => self::CACHE_VERSION, 'day' => date('Ymd'), 'topic' => $topic, 'items' => $items);
        $s->set('blogw_cache', json_encode($cache, JSON_UNESCAPED_UNICODE));
        return $cache;
    }

    private function fetch($topic, $k)
    {
        $naver = $kakao = array();
        try { if ($k['nid'] !== '' && $k['nsec'] !== '') $naver = $this->naver($topic, $k); } catch (Throwable $e) { log_message('error', 'Blog_widget naver: ' . $e->getMessage()); }
        try { if ($k['kakao'] !== '') $kakao = $this->kakao($topic, $k); } catch (Throwable $e) { log_message('error', 'Blog_widget kakao: ' . $e->getMessage()); }
        $withimg = 0; foreach ($kakao as $x) if ($x['img'] !== '') $withimg++;
        if ($kakao && ! $withimg) log_message('error', 'Blog_widget kakao: ' . count($kakao) . '건 모두 썸네일 없음');   // 다음 응답에 이미지가 없을 때만 기록 (로그는 오류만 남김)
        $out = array(); $seen = array();
        for ($i = 0; $i < self::PER_SOURCE; $i++) {   // 네이버·다음을 번갈아
            foreach (array($naver, $kakao) as $src) {
                if (! isset($src[$i])) continue;
                $key = preg_replace('#^https?://(www\.|m\.)?#', '', $src[$i]['url']);
                if (isset($seen[$key])) continue;
                $seen[$key] = TRUE; $out[] = $src[$i];
            }
        }
        return $out;
    }

    private function naver($topic, $k)
    {
        $q = array('query' => $topic, 'display' => 20, 'sort' => 'sim');
        if ($k['hub']) {   // NAVER API HUB: 주소·인증 헤더가 예전 개발자센터와 다름 (응답 필드는 같음)
            $url = 'https://naverapihub.apigw.ntruss.com/search/v1/blog?' . http_build_query($q);
            $headers = array('X-NCP-APIGW-API-KEY-ID: ' . $k['nid'], 'X-NCP-APIGW-API-KEY: ' . $k['nsec']);
        } else {
            $url = 'https://openapi.naver.com/v1/search/blog.json?' . http_build_query($q);
            $headers = array('X-Naver-Client-Id: ' . $k['nid'], 'X-Naver-Client-Secret: ' . $k['nsec']);
        }
        list($code, $body) = $this->CI->http_client->get_with_headers($url, $headers, 5);
        $d = json_decode($body, TRUE);
        if ($code !== 200 || ! isset($d['items'])) throw new RuntimeException('HTTP ' . $code);
        $o = array();
        foreach ($d['items'] as $r) {
            $date = preg_match('/^(\d{4})(\d{2})(\d{2})$/', (string) $r['postdate'], $m) ? "{$m[1]}-{$m[2]}-{$m[3]}" : '';
            $it = $this->item($r['title'], $r['description'], $r['link'], $r['bloggername'], $date, '네이버', '');
            if ($it) $o[] = $it;
            if (count($o) >= self::PER_SOURCE) break;
        }
        return $o;
    }

    private function kakao($topic, $k)
    {
        $url = 'https://dapi.kakao.com/v2/search/blog?' . http_build_query(array('query' => $topic, 'size' => 20, 'sort' => 'accuracy'));
        list($code, $body) = $this->CI->http_client->get_with_headers($url, array('Authorization: KakaoAK ' . $k['kakao']), 5);
        $d = json_decode($body, TRUE);
        if ($code !== 200 || ! isset($d['documents'])) throw new RuntimeException('HTTP ' . $code);
        $o = array();
        foreach ($d['documents'] as $r) {
            $it = $this->item($r['title'], $r['contents'], $r['url'], $r['blogname'], substr((string) $r['datetime'], 0, 10), '다음', isset($r['thumbnail']) ? $r['thumbnail'] : '');
            if ($it) $o[] = $it;
            if (count($o) >= self::PER_SOURCE) break;
        }
        return $o;
    }

    /** 태그·엔티티를 정리하고, 광고성 글과 이상한 주소는 건너뜀 (NULL) */
    private function item($title, $snippet, $url, $blog, $date, $src, $img = '')
    {
        $clean = function ($s) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $s), ENT_QUOTES, 'UTF-8'))); };
        $title = $clean($title); $snippet = $clean($snippet); $url = trim((string) $url);
        if ($title === '' || ! preg_match('#^https?://#i', $url)) return NULL;
        $snippet = trim(preg_replace('/(#\S+\s*)+/u', ' ', $snippet));   // 해시태그 모음은 요약으로 쓸모가 없어 뺌
        $snippet = trim(preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $snippet));
        $img = trim((string) $img);
        if (strpos($img, 'http://') === 0) $img = 'https://' . substr($img, 7);
        if (! preg_match('#^https://#i', $img)) $img = '';
        foreach (self::AD_WORDS as $w) if (mb_strpos($title . ' ' . $snippet, $w) !== FALSE) return NULL;
        return array('title' => mb_strimwidth($title, 0, 80, '…'), 'snippet' => mb_strimwidth($snippet, 0, 90, '…'), 'url' => $url,
            'blog' => mb_strimwidth($clean($blog), 0, 24, '…'), 'date' => $date, 'src' => $src, 'img' => $img);
    }
}
