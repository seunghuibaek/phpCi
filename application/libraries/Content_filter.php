<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 글·댓글 필터: 비속어와 광고성 정보(링크·전화번호·이메일·메신저 ID)를 '*'로 가립니다.
 * - 글은 저장하되 문제 부분만 같은 글자 수의 *로 바꿉니다. (원문은 저장하지 않음)
 * - HTML 본문은 태그를 건드리지 않고, 태그로 쪼개 쓴 단어(시<b>발</b>)도 잡습니다.
 * - 한글 사이에 공백·기호를 끼운 우회(시.발, 시 발)도 잡습니다.
 * - 허용 도메인(config + 관리자 설정 + 이 사이트 주소)의 링크는 그대로 둡니다. 허용되지 않은 <a> 링크는 글자만 남기고 링크를 없앱니다.
 * 한계: 완벽하지 않습니다(변형 표기·새 속어). 그래서 신고·자동 숨김·운영자 확인과 함께 씁니다.
 */
class Content_filter
{
    /** 글자 사이에 끼워 넣어도 같은 단어로 보는 문자(공백·구두점·기호) 최대 개수 */
    const SEP_MAX = 3;
    const SEP = '[\s\p{P}\p{S}_]';

    private $words = array();
    private $exceptions = array();
    private $allow = array();
    private $tlds = array();
    private $regex_words = NULL;

    public function __construct()
    {
        $CI =& get_instance();
        $CI->config->load('content_filter', TRUE);
        $cfg = $CI->config->item('content_filter');
        $this->words = $cfg['filter_words'];
        $this->exceptions = $cfg['filter_exceptions'];
        $this->tlds = $cfg['filter_tlds'];
        $allow = $cfg['filter_allow_domains'];

        // 관리자 설정 (줄바꿈으로 구분)
        if (isset($CI->settings) || $CI->load->library('settings')) {
            foreach (preg_split('/\R/u', (string) $CI->settings->get('filter_words', '')) as $w) {
                $w = trim($w);
                if ($w !== '' && mb_strlen($w) <= 30) $this->words[] = $w;
            }
            foreach (preg_split('/\R/u', (string) $CI->settings->get('filter_allow_domains', '')) as $d) {
                $d = $this->clean_domain($d);
                if ($d !== '') $allow[] = $d;
            }
        }
        $host = parse_url(base_url(), PHP_URL_HOST);
        if ($host) $allow[] = strtolower($host);
        $this->allow = array_values(array_unique($allow));
        $this->words = array_values(array_unique($this->words));
    }

    private function clean_domain($d)
    {
        $d = strtolower(trim($d));
        $d = preg_replace('#^https?://#', '', $d);
        $d = preg_replace('#^www\.#', '', $d);
        $d = explode('/', $d)[0];
        return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $d) ? $d : '';
    }

    public function domain_allowed($host)
    {
        $host = strtolower(preg_replace('/^www\./', '', (string) $host));
        foreach ($this->allow as $a) {
            if ($host === $a || substr($host, -strlen($a) - 1) === '.' . $a) return TRUE;
        }
        return FALSE;
    }

    // ------------------------------------------------------------ 규칙(정규식) 만들기
    /** 비속어 하나를 '글자 사이에 구분 문자가 끼어도 되는' 정규식으로 */
    private function word_regex($w)
    {
        $chars = preg_split('//u', $w, -1, PREG_SPLIT_NO_EMPTY);
        $parts = array();
        foreach ($chars as $c) $parts[] = preg_quote($c, '/');
        $core = implode(self::SEP . '{0,' . self::SEP_MAX . '}', $parts);
        // 영문 단어는 다른 영단어의 일부로는 걸리지 않게 경계를 둠
        if (preg_match('/^[a-z]+$/i', $w)) $core = '(?<![a-z])' . $core . '(?![a-z])';
        return $core;
    }

    private function words_regex()
    {
        if ($this->regex_words === NULL) {
            $alts = array();
            // 긴 단어부터 (예: 개새끼가 새끼보다 먼저 잡히도록)
            $ws = $this->words;
            usort($ws, function ($a, $b) { return mb_strlen($b) <=> mb_strlen($a); });
            foreach ($ws as $w) $alts[] = $this->word_regex($w);
            $this->regex_words = $alts ? '/(?:' . implode('|', $alts) . ')/iu' : '';
        }
        return $this->regex_words;
    }

    /** 일반 규칙: [정규식, 가릴 그룹 번호] — 링크·이메일·전화번호·메신저 ID */
    private function rules()
    {
        $tld = implode('|', array_map(function ($t) { return preg_quote($t, '/'); }, $this->tlds));
        return array(
            'email' => array('/[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+/u', 0),
            'url'   => array('/(?:https?:\/\/|www\.)[^\s<>"\'\)\]]+/iu', 0),
            'domain' => array('/(?<![\w@.\/-])(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:' . $tld . ')(?![a-z0-9-])(?:\/[^\s<>"\'\)\]]*)?/iu', 0),
            'phone' => array('/(?<!\d)01[016789][-.\s]?\d{3,4}[-.\s]?\d{4}(?!\d)/u', 0),
            'messenger' => array('/(?:카톡|카카오톡|카카오|텔레그램|텔레|라인|위챗|오픈채팅)\s*(?:아이디|ID|id|문의)?\s*[:：]?\s*@?([A-Za-z0-9_.\-]{4,})/u', 1),
        );
    }

    // ------------------------------------------------------------ 평문 / HTML
    /**
     * 평문(제목·댓글)에서 문제 부분을 *로.
     * @return array array('text' => string, 'hits' => int)
     */
    public function filter_text($text)
    {
        $text = (string) $text;
        $r = $this->mask(array($text), array());
        return array('text' => $r['segments'][0], 'hits' => $r['hits']);
    }

    /** 닉네임 등: 비속어가 들어 있는지만 */
    public function has_profanity($text)
    {
        $plain = (string) $text;
        $protect = $this->protected_ranges($plain);
        return $this->find_word_hits($plain, $protect) !== array();
    }

    /**
     * 에디터 HTML(Html_sanitizer 로 정리된 것)을 필터링.
     * @return array array('html' => string, 'hits' => int)
     */
    public function filter_html($html)
    {
        $html = (string) $html;
        if ($html === '') return array('html' => '', 'hits' => 0);
        $hits = 0;

        // 1) 허용되지 않은 도메인으로 가는 링크는 글자만 남기고 링크를 없앰
        $html = preg_replace_callback('#<a href="([^"]*)"[^>]*>(.*?)</a>#us', function ($m) use (&$hits) {
            $href = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            if (stripos($href, 'mailto:') === 0) { $hits++; return $m[2]; }
            $host = parse_url($href, PHP_URL_HOST);
            if ($host && $this->domain_allowed($host)) return $m[0];
            $hits++;
            return $m[2];
        }, $html);

        // 2) 태그와 글자를 분리해, 글자 이어붙인 상태에서 검사 (태그로 쪼갠 우회 대응)
        $tokens = preg_split('/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $segments = array(); $idx = array(); $breaks = array();
        $pendingBreak = FALSE;
        foreach ($tokens as $i => $tok) {
            if ($tok[0] === '<' && substr($tok, -1) === '>') {
                if (preg_match('#^</?(p|h[1-6]|li|ul|ol|blockquote|pre|br|hr|div)\b#i', $tok)) $pendingBreak = TRUE;
                continue;
            }
            $idx[] = $i;
            $segments[] = html_entity_decode($tok, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $breaks[] = $pendingBreak; // 이 글자 조각 앞에 블록 경계가 있었는가
            $pendingBreak = FALSE;
        }
        $r = $this->mask($segments, $breaks);
        $hits += $r['hits'];
        foreach ($idx as $k => $i) {
            $tokens[$i] = htmlspecialchars($r['segments'][$k], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        return array('html' => implode('', $tokens), 'hits' => $hits);
    }

    // ------------------------------------------------------------ 핵심: 이어붙인 글에서 찾아 가리기
    /**
     * @param string[] $segments 글자 조각들(평문이면 1개)
     * @param bool[]   $breaks   각 조각 앞에 블록 경계(줄바꿈)가 있는지 (단어가 경계를 넘어 이어지지 않게)
     */
    private function mask($segments, $breaks)
    {
        $plain = ''; $map = array(); // 조각별 시작 글자 위치
        foreach ($segments as $k => $seg) {
            // 블록 경계는 '구분 문자'(공백·기호)가 아닌 제어문자로 표시해, 문단이 다르면 한 단어로 이어 보지 않게 함
            if (! empty($breaks[$k]) && $plain !== '') $plain .= "\x01";
            $map[$k] = mb_strlen($plain);
            $plain .= $seg;
        }
        $len = mb_strlen($plain);
        if ($len === 0) return array('segments' => $segments, 'hits' => 0);

        $mask = array_fill(0, $len, FALSE);
        $hits = 0;
        $protect = $this->protected_ranges($plain);

        // 비속어
        foreach ($this->find_word_hits($plain, $protect) as $h) {
            $hits++;
            $this->mark($mask, $plain, $h[0], $h[1], TRUE);
        }
        // 링크·이메일·전화번호·메신저 ID
        foreach ($this->rules() as $name => $rule) {
            if (! preg_match_all($rule[0], $plain, $mm, PREG_OFFSET_CAPTURE)) continue;
            foreach ($mm[$rule[1]] as $m) {
                if ($m[1] < 0 || $m[0] === '') continue;
                if (($name === 'url' || $name === 'domain') && $this->url_allowed($m[0])) continue;
                $s = mb_strlen(substr($plain, 0, $m[1]));
                $hits++;
                $this->mark($mask, $plain, $s, mb_strlen($m[0]), FALSE);
            }
        }
        if ($hits === 0) return array('segments' => $segments, 'hits' => 0);

        // 조각별로 가리기 적용
        $out = array();
        foreach ($segments as $k => $seg) {
            $chars = preg_split('//u', $seg, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($chars as $j => $c) if ($mask[$map[$k] + $j]) $chars[$j] = '*';
            $s = implode('', $chars);
            $out[$k] = preg_replace('/\*{11,}/', '**********', $s); // 긴 주소가 별 줄로 늘어지지 않게
        }
        return array('segments' => $out, 'hits' => $hits);
    }

    /** 가릴 범위 표시. $letters_only 면 구분 문자(공백·기호)는 그대로 둠 */
    private function mark(&$mask, $plain, $start, $length, $letters_only)
    {
        $chars = preg_split('//u', mb_substr($plain, $start, $length), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($chars as $j => $c) {
            if ($letters_only && preg_match('/^' . self::SEP . '$/u', $c)) continue;
            $mask[$start + $j] = TRUE;
        }
    }

    /** 정상 단어(시발점 등)가 차지하는 글자 범위 */
    private function protected_ranges($plain)
    {
        $out = array();
        foreach ($this->exceptions as $w) {
            $off = 0;
            while (($p = mb_strpos($plain, $w, $off)) !== FALSE) {
                $out[] = array($p, $p + mb_strlen($w));
                $off = $p + 1;
            }
        }
        return $out;
    }

    /** 비속어 일치 목록: array(array(시작글자, 글자수), ...) (정상 단어 안에 완전히 들어가는 것은 제외) */
    private function find_word_hits($plain, $protect)
    {
        $re = $this->words_regex();
        if ($re === '' || ! preg_match_all($re, $plain, $mm, PREG_OFFSET_CAPTURE)) return array();
        $hits = array();
        foreach ($mm[0] as $m) {
            $s = mb_strlen(substr($plain, 0, $m[1]));
            $l = mb_strlen($m[0]);
            foreach ($protect as $pr) if ($s >= $pr[0] && $s + $l <= $pr[1]) continue 2;
            $hits[] = array($s, $l);
        }
        return $hits;
    }

    private function url_allowed($url)
    {
        $u = preg_match('#^https?://#i', $url) ? $url : 'http://' . $url;
        $host = parse_url($u, PHP_URL_HOST);
        return $host ? $this->domain_allowed($host) : FALSE;
    }
}
