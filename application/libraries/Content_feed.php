<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 매거진 '읽을거리' 자동 수집 (하루 1회, Updater 'feed')
 *  - 국가유산청 국가유산 검색 OpenAPI(키 불필요) → 유산 소개 + 이 사이트 데이터로 만든 "함께 둘러보기"
 *    (유산 반경 30km 안의 진행·예정 축제, 20km 안의 관광지, 지도 링크)
 *  - 함께 둘러볼 곳이 1곳 이상 붙으면 바로 발행, 하나도 없으면 원문 소개뿐이라 초안으로만 둠.
 *  - 영상 1편 = 초안 1개였던 YouTube 수집은 2026-11-30 중단(영상+설명 요약만으로는 독자적 내용이 부족). 예전 yt-* 초안은 그대로 남음.
 *    대신 주간 영상 모음(libraries/Video_digest.php, 정기 글 작업)으로 발행합니다.
 * 같은 원본은 슬러그로 중복을 막습니다. 정기 정리 글(주말 축제·주간 박스오피스·월간 운세)은 libraries/Content_digest.php.
 */
class Content_feed
{
    const CATS = array(
        'watch' => array('볼거리', '엄선한 교양·여행·과학 영상'),
        'read'  => array('읽을거리', '국가유산과 역사 속 이야기'),
    );
    /** 예전 초안에 넣던 안내 문단 (남아 있는 초안에서 지우기 위해서만 둠) */
    const OLD_NOTE = "> ✍️ **발행 전에 직접 써 주세요:** 이 글을 고른 이유, 감상 포인트, 함께 보면 좋은 내용 2~3문단. (이 안내 문단은 지우고 발행)\n\n";
    const NEAR_FEST_KM = 30;
    const NEAR_SPOT_KM = 20;

    private $CI;
    private $http;
    private $log = array();

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('settings', 'http_client'));
        $this->CI->load->model(array('post_model', 'place_model'));
        $this->http = $this->CI->http_client;
    }

    /** @return array message, items */
    public function run()
    {
        // 예전 초안의 "직접 써 주세요" 안내 문단 정리
        $this->CI->db->query("UPDATE posts SET content = REPLACE(content, ?, '') WHERE status = 'draft' AND (slug LIKE 'heritage-%' OR slug LIKE 'yt-%')", array(self::OLD_NOTE));
        $fixed = $this->repair_escaped_html();
        if ($fixed) $this->log[] = "예전 읽을거리 {$fixed}건 HTML 표시 고침";
        $made = 0;
        try {
            list($pub, $draft) = $this->src_heritage();
            $made = $pub + $draft;
            $this->log[] = "읽을거리 발행 {$pub}건" . ($draft ? ", 초안 {$draft}건(함께 둘러볼 곳 없음)" : '');
        } catch (Exception $e) {
            // 성공으로 기록하면 그날은 다시 시도하지 않으므로 실패로 넘김 (Updater 가 갱신 기록에 남기고 잠시 뒤 재시도)
            throw new RuntimeException('읽을거리 실패: ' . $e->getMessage(), 0, $e);
        }
        return array('items' => $made, 'message' => implode(' / ', $this->log));
    }

    // ------------------------------------------------------------ 읽을거리: 국가유산청

    /** @return array(발행 수, 초안 수) */
    private function src_heritage()
    {
        $want = max(0, min(5, (int) $this->CI->settings->get('feed_heritage_count', '2')));
        $base = 'https://www.khs.go.kr/cha/';
        $kinds = array('11' => '국보', '12' => '보물', '13' => '사적');
        $pub = 0; $draft = 0; $tries = 0;
        $fests = NULL; $spots = NULL;
        while ($pub + $draft < $want && $tries++ < $want * 4) {
            $kd = (string) array_rand($kinds);
            $list = $this->xml($base . 'SearchKindOpenapiList.do', array('ccbaKdcd' => $kd, 'pageUnit' => 1, 'pageIndex' => 1));
            $total = (int) $list->totalCnt;
            if ($total < 1) continue;
            $list = $this->xml($base . 'SearchKindOpenapiList.do', array('ccbaKdcd' => $kd, 'pageUnit' => 1, 'pageIndex' => mt_rand(1, $total)));
            if (! isset($list->item)) continue;
            $it = $list->item[0];
            $asno = (string) $it->ccbaAsno; $ctcd = (string) $it->ccbaCtcd;
            if ((string) $it->ccbaCncl === 'Y' || ! preg_match('/^\d+$/', $asno . $ctcd)) continue;   // 지정 해제된 유산 제외
            $slug = 'heritage-' . $kd . '-' . $asno . '-' . $ctcd;
            if ($this->CI->post_model->slug_exists($slug)) continue;

            $dt = $this->xml($base . 'SearchKindOpenapiDt.do', array('ccbaKdcd' => $kd, 'ccbaAsno' => $asno, 'ccbaCtcd' => $ctcd));
            $d = $dt->item[0];
            $name = trim((string) $d->ccbaMnm1);
            $body = self::clean_source((string) $d->content);   // 원문에 섞인 <br>·<b> 같은 HTML 정리
            if ($name === '' || mb_strlen($body) < 200) continue;   // 설명이 짧으면 읽을거리로 부족
            $hanja = trim((string) $d->ccbaMnm2);
            $era = trim((string) $d->ccceName);
            $place = trim(preg_replace('/\s+/u', ' ', (string) $d->ccbaLcad));
            $img = preg_replace('#^http://#', 'https://', trim((string) $d->imageUrl));
            // 좌표: 목록·상세 응답의 경도·위도 (없거나 0 이면 주변 정보 없이)
            $lon = (float) (string) ($d->longitude ?: $it->longitude);
            $lat = (float) (string) ($d->latitude ?: $it->latitude);
            $geo = ($lat > 32 && $lat < 39 && $lon > 124 && $lon < 132) ? array('mapy' => $lat, 'mapx' => $lon, 'contentid' => '') : NULL;

            $facts = array();
            $facts[] = '- **구분**: ' . $kinds[$kd] . (trim((string) $d->gcodeName) !== '' ? ' · ' . trim((string) $d->gcodeName) : '');
            if ($era !== '') $facts[] = '- **시대**: ' . $era;
            if ($place !== '') $facts[] = '- **소재지**: ' . $place;
            if ($geo) $facts[] = '- **지도**: [카카오맵 길찾기](https://map.kakao.com/link/to/' . rawurlencode($name) . ',' . $lat . ',' . $lon . ')';
            $paras = array();
            foreach (preg_split('/\n+/u', $body) as $p) { $p = trim($p); if ($p !== '') $paras[] = self::bold_marks($this->md_esc($p)); }

            // 함께 둘러보기: 이 사이트의 축제·관광지 데이터
            $around = '';
            if ($geo) {
                if ($fests === NULL) { $fests = $this->CI->place_model->live_festivals(); $spots = $this->CI->place_model->spots_with_geo(); }
                $around = $this->around($geo, $name, $fests, $spots);
            }

            $md = ($img !== '' ? "![" . $this->md_esc($name) . "]({$img})\n\n" : '')
                . "## 한눈에 보기\n\n" . implode("\n", $facts) . "\n\n"
                . "## 이야기\n\n" . implode("\n\n", $paras) . "\n\n"
                . $around
                . "---\n\n유산 소개: 국가유산청 국가유산 검색 OpenAPI ([국가유산포털](https://www.heritage.go.kr))" . ($around !== '' ? '. 함께 둘러볼 곳은 이 사이트가 모은 축제·관광지 정보(한국관광공사 TourAPI)로 ' . date('Y년 n월 j일') . '에 정리했어요. 축제 일정은 바뀔 수 있으니 각 페이지의 최신 안내를 확인하세요.' : '') . "\n";
            $status = $around !== '' ? 'published' : 'draft';
            $this->save($status, 'read', $slug, $name . ($hanja !== '' && $hanja !== $name ? " ({$hanja})" : '') . ' 이야기', summary_text(strtr($body, array(self::B1 => '', self::B2 => ''))), $md,
                $kinds[$kd] . ',국가유산,역사' . ($era !== '' ? ',' . preg_replace('/\s.*$/u', '', $era) : ''), $img, $name, '국가유산청');
            if ($status === 'published') $pub++; else $draft++;
        }
        return array($pub, $draft);
    }

    /** 유산 주변의 진행·예정 축제(30km)·관광지(20km) 목록. 없으면 '' */
    private function around($geo, $name, $fests, $spots)
    {
        $near = function ($pool, $km, $n) use ($geo) {
            $out = array();
            foreach ($pool as $x) { $d = place_distance_km($geo, $x); if ($d <= $km) { $x['dist'] = $d; $out[] = $x; } }
            usort($out, function ($a, $b) { return $a['dist'] <=> $b['dist']; });
            return array_slice($out, 0, $n);
        };
        $f = $near($fests, self::NEAR_FEST_KM, 4);
        $s = $near($spots, self::NEAR_SPOT_KM, 4);
        if (! $f && ! $s) return '';
        $md = "## 함께 둘러보기\n\n" . $this->md_esc($name) . self::eul($name) . ' 찾는 길에 들르기 좋은 곳을 거리순으로 모았어요.' . "\n\n";
        if ($f) {
            $md .= "**가까운 축제·행사**\n\n";
            foreach ($f as $x) $md .= '- [' . $this->md_esc($x['title']) . '](/travel/festival/' . $x['contentid'] . ') · ' . place_period($x) . ' · 약 ' . number_format($x['dist'], 1) . "km\n";
            $md .= "\n";
        }
        if ($s) {
            $md .= "**가까운 관광지**\n\n";
            foreach ($s as $x) $md .= '- [' . $this->md_esc($x['title']) . '](/travel/place/' . $x['contentid'] . ') · 약 ' . number_format($x['dist'], 1) . "km\n";
            $md .= "\n";
        }
        return $md;
    }

    // ------------------------------------------------------------ 원문 HTML 정리

    const B1 = "\x01";   // 굵게 시작 표시 (마크다운 이스케이프 뒤에 ** 로 바꿈)
    const B2 = "\x02";

    /** 국가유산청 원문: <br>·</p> → 줄바꿈, <b>/<strong> → 굵게 표시, 나머지 태그 제거, &amp; 같은 엔티티 풀기 */
    private static function clean_source($html)
    {
        $t = str_replace("\r", '', $html);
        $t = preg_replace('#<\s*br\s*/?\s*>#iu', "\n", $t);
        $t = preg_replace('#</\s*(p|div|li)\s*>#iu', "\n", $t);
        $t = preg_replace('#<\s*(b|strong)\b[^>]*>(.*?)<\s*/\s*\1\s*>#isu', self::B1 . '$2' . self::B2, $t);
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // 원문이 두 번 인코딩된 경우(&amp;lt;제2초강대왕도&amp;gt;) 한 번 더 풀고, 태그는 위에서 다 지웠으니
        // 남은 < > 는 작품 제목 괄호로 보고 〈 〉 로 (마크다운·HTML 이스케이프 뒤 &lt; 가 글자로 보이지 않게)
        if (preg_match('/&(?:[a-z]+|#\d+);/i', $t)) $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = strtr($t, array('<' => '〈', '>' => '〉'));
        $t = preg_replace("/[ \t\x{00A0}]+/u", ' ', $t);
        return trim(preg_replace("/\n\s*\n+/u", "\n", $t));
    }

    /** 이스케이프된 문단 안의 굵게 표시를 마크다운 ** 로 */
    private static function bold_marks($s)
    {
        $s = preg_replace('/' . self::B1 . '\s*(.*?)\s*' . self::B2 . '/su', '**$1**', $s);
        return strtr($s, array(self::B1 => '', self::B2 => ''));
    }

    /**
     * 예전에 HTML 을 그대로 이스케이프해 저장한 국가유산 글 고치기 (&lt;br/&gt; 가 화면에 글자로 보이던 문제).
     * 본문·요약에 &lt;태그&gt; 가 남은 heritage-* 글만 대상. @return 고친 글 수
     */
    public function repair_escaped_html()
    {
        $db = $this->CI->db;
        $rows = $db->select('id, content, description')->like('slug', 'heritage-', 'after')->get('posts')->result_array();
        $n = 0;
        foreach ($rows as $r) {
            $c = $r['content'];
            $c = strtr($c, array('&amp;lt;' => '〈', '&amp;gt;' => '〉'));   // 두 번 인코딩된 원문의 <작품명>
            $c = preg_replace('#&lt;\s*br\s*/?\s*&gt;#iu', "\n\n", $c);
            $c = preg_replace('#&lt;\s*/\s*(p|div|li)\s*&gt;#iu', "\n\n", $c);
            $c = preg_replace('#&lt;\s*(b|strong)\b.*?&gt;(.*?)&lt;\s*/\s*\1\s*&gt;#isu', '**$2**', $c);
            $c = preg_replace('#&lt;\s*/?\s*[a-z][a-z0-9]*\b[^&]*?&gt;#iu', '', $c);   // 나머지 태그
            $c = preg_replace("/\n{3,}/u", "\n\n", $c);
            $desc = self::repair_desc($r['description'], $c);
            if ($c === $r['content'] && $desc === $r['description']) continue;
            $db->where('id', $r['id'])->update('posts', array('content' => $c, 'description' => mb_substr($desc, 0, 300)));
            $n++;
        }
        // 예전 YouTube 글(yt-*): 요약이 "채널 · 영상 설명" 앞 140자를 그냥 자른 것이라 문장 중간·챕터 시각(00:37 오프닝…)에서 끊김.
        // 140자 그대로이거나 시각 목록이 들어간 요약만 고침 (관리자가 고친 요약은 대개 길이가 달라 건드리지 않음)
        foreach ($db->select('id, description')->like('slug', 'yt-', 'after')->get('posts')->result_array() as $r) {
            $d = (string) $r['description'];
            if (mb_strlen($d) !== 140 && ! preg_match('/(?:^|\s)\d{1,2}:\d{2}(?::\d{2})?\s/u', $d)) continue;
            $new = self::yt_desc($d);
            if ($new === $d || $new === '') continue;
            $db->where('id', $r['id'])->update('posts', array('description' => $new));
            $n++;
        }
        return $n;
    }

    /** "채널 · 설명…" → 챕터 시각부터 뒤를 버리고, 마지막 완성된 문장까지만 (없으면 단어 경계 + …) */
    private static function yt_desc($d)
    {
        $d = summary_text($d, 100000);
        $d = trim(preg_replace('/\s*(?:^|\s)\d{1,2}:\d{2}(?::\d{2})?\s.*$/su', '', $d));   // 첫 챕터 시각부터 끝까지
        $d = trim(preg_replace('/\s*(?:https?:\/\/|#)\S*.*$/su', '', $d));                     // 링크·해시태그부터 끝까지
        if (preg_match('/^(.*[.!?。…~]|.*[다요죠])(?=\s|$)/su', $d, $m) && mb_strlen($m[1]) >= 30) return $m[1];   // 마지막 문장 끝까지
        return mb_strlen($d) > 120 ? truncate_text($d, 120) : $d;
    }

    /**
     * 요약 고치기: 자동으로 만든 요약(= 본문 '이야기' 첫머리를 자른 것)일 때만 문장 단위로 다시 만듦.
     * 관리자가 직접 고친 요약은 엔티티만 풀고 그대로 둠.
     */
    private static function repair_desc($desc, $content)
    {
        $plain = function ($s) { return summary_text($s, 100000); };
        $old = strtr($plain($desc), array('<' => '〈', '>' => '〉'));
        if (! preg_match('/## 이야기\s*\n(.*?)(?:\n## |\n---|$)/su', $content, $m)) return $old;
        $story = preg_replace('/\\\\([*_\[\]`])/u', '$1', str_replace('**', '', $m[1]));   // 마크다운 굵게·이스케이프(\*) 제거
        $story = $plain($story);
        $key = function ($s) { return preg_replace('/[\s…]+/u', '', $s); };
        if ($old !== '' && mb_strpos($key($story), $key($old)) !== 0) return $old;   // 직접 쓴 요약
        return summary_text($story);
    }

    // ------------------------------------------------------------ 공통

    /** 받침이 있으면 '을', 없으면 '를' (한글이 아닌 글자로 끝나면 '을(를)') */
    private static function eul($word)
    {
        $w = preg_replace('/\s*\([^()]*\)\s*$/u', '', (string) $word);   // 끝의 괄호 설명은 빼고 판단: "반가사유상(1962-2)" → "반가사유상"
        $c = mb_substr(preg_replace('/[\s\p{P}]+$/u', '', $w), -1);
        $o = mb_ord($c, 'UTF-8');
        if ($o < 0xAC00 || $o > 0xD7A3) return '을(를)';
        return (($o - 0xAC00) % 28) ? '을' : '를';
    }

    private function save($status, $cat, $slug, $title, $desc, $md, $tags, $cover, $cover_alt, $credit)
    {
        $tags = implode(',', array_slice(array_unique(array_filter(array_map('trim', explode(',', $tags)))), 0, 6));
        $this->CI->post_model->save(0, array(
            'category_id' => $this->category_id($cat), 'title' => mb_substr($title, 0, 200), 'slug' => $slug,
            'description' => mb_substr($desc, 0, 300), 'content' => $md, 'tags' => mb_substr($tags, 0, 255),
            'cover' => preg_match('#^https://#', $cover) ? mb_substr($cover, 0, 255) : '', 'cover_alt' => mb_substr($cover_alt, 0, 200),
            'image_credit' => mb_substr($credit, 0, 200), 'status' => $status, 'published_at' => date('Y-m-d H:i:s'),
        ));
    }

    /** 카테고리가 없으면 만든다 (slug: watch / read) */
    private function category_id($slug)
    {
        $db = $this->CI->db;
        $row = $db->get_where('categories', array('slug' => $slug))->row_array();
        if ($row) return (int) $row['id'];
        $max = (int) $db->select_max('sort_order', 'm')->get('categories')->row()->m;
        $db->insert('categories', array('slug' => $slug, 'name' => self::CATS[$slug][0], 'description' => self::CATS[$slug][1], 'sort_order' => $max + 1, 'created_at' => date('Y-m-d H:i:s')));
        return (int) $db->insert_id();
    }

    private function xml($url, $params)
    {
        list($code, $body) = $this->http->get($url, $params, 20, array('accept' => 'application/xml, text/xml, */*'));
        if ($code >= 400) throw new RuntimeException('국가유산 HTTP ' . $code);
        $prev = libxml_use_internal_errors(TRUE);
        $x = simplexml_load_string(trim($body), 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_use_internal_errors($prev);
        if ($x === FALSE) throw new RuntimeException('국가유산 응답이 XML 이 아닙니다.');
        return $x;
    }

    /** 원문에 섞인 HTML·마크다운 기호가 본문 서식을 깨지 않도록 */
    private function md_esc($s) { return strtr(htmlspecialchars((string) $s, ENT_NOQUOTES, 'UTF-8'), array('*' => '\*', '_' => '\_', '[' => '\[', ']' => '\]', '`' => '\`')); }
}
