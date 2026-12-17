<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 회원이 에디터로 쓴 HTML 을 허용 목록(allowlist)만 남기고 다시 만드는 정리기.
 * 원본 HTML 을 고치는 대신, 허용된 태그·속성만으로 새 HTML 문자열을 조립하므로 스크립트·이벤트 속성·위험한 주소가 남을 수 없습니다.
 *
 * 허용: p br strong em u s h2~h4 blockquote ul ol li pre code a img span hr sub sup
 *  - a    : http/https/mailto 만, rel="nofollow noopener noreferrer ugc" target="_blank" 강제
 *  - img  : 본인이 올린 uploads/diary/... 파일만 (다른 주소·base64 는 제거). 크기는 DB 값으로 다시 채움
 *  - 글자 서식 요소(span/strong/em/u/s/a ...): 글자색·배경색(style), 글자 크기·허용된 글꼴 클래스만
 *  - class: ql-align-*, ql-indent-*, ql-size-*, ql-syntax 만
 *  - iframe: 유튜브 영상(에디터의 ql-ytvideo)만. 주소에서 영상 번호(11자)만 뽑아 youtube-nocookie.com/embed/번호 로 새로 만들고, 그 밖의 iframe 은 모두 제거
 */
class Html_sanitizer
{
    private $images = array();      // 본문에서 쓴 이미지 경로
    private $allowed_imgs = array(); // path => array(width, height)
    private $base = '';
    private $videos = 0;            // 본문에서 쓴 영상 수
    const MAX_VIDEOS = 5;

    private static $drop = array('script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'option',
        'svg', 'math', 'link', 'meta', 'base', 'noscript', 'template', 'audio', 'video', 'source', 'canvas', 'head', 'title');

    private static $rename = array('b' => 'strong', 'i' => 'em', 'strike' => 's', 'del' => 's', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'div' => 'p');
    /** 글자 서식을 담는 인라인 요소 (색·크기 속성 허용) */
    private static $inline = array('span', 'strong', 'em', 'u', 's', 'sub', 'sup', 'code', 'a');
    /** 허용 글꼴: config/diary_fonts.php (설정을 읽을 수 없는 환경에서는 아래 기본값) */
    private static $fonts = 'gowun-dodum|nanum-myeongjo|nanum-pen|gaegu|black-han-sans';
    private static $allowed = array('p', 'br', 'strong', 'em', 'u', 's', 'h2', 'h3', 'h4', 'blockquote', 'ul', 'ol', 'li', 'pre', 'code', 'a', 'img', 'span', 'hr', 'sub', 'sup');

    /**
     * @param string $html         에디터가 보낸 HTML
     * @param array  $allowed_imgs path => array('width' => , 'height' => ) 이 회원이 올린 사진 목록
     * @param string $base_url     사이트 주소 (절대 주소로 들어온 이미지를 상대 경로로 바꾸기 위함)
     * @return array array('html' => 정리된 HTML, 'images' => 사용된 이미지 경로 목록)
     */
    public function clean($html, $allowed_imgs = array(), $base_url = '')
    {
        $this->images = array();
        $this->allowed_imgs = $allowed_imgs;
        $this->base = $base_url;
        $this->videos = 0;
        $html = (string) $html;
        if (trim($html) === '') return array('html' => '', 'images' => array(), 'videos' => 0);

        $prev = libxml_use_internal_errors(TRUE);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        $out = '';
        if ($root) foreach ($root->childNodes as $n) $out .= $this->node($n);
        // 최상위의 글자·인라인 요소는 문단으로 감싸 일관된 구조로
        $out = $this->wrap_loose($out);
        return array('html' => trim($out), 'images' => array_values(array_unique($this->images)), 'videos' => $this->videos);
    }

    private function wrap_loose($html)
    {
        return $html; // Quill 은 항상 블록으로 내보내므로 별도 보정은 하지 않음
    }

    private function node($n)
    {
        if ($n->nodeType === XML_TEXT_NODE || $n->nodeType === XML_CDATA_SECTION_NODE) {
            return htmlspecialchars($n->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if ($n->nodeType !== XML_ELEMENT_NODE) return ''; // 주석·처리명령 등은 버림

        $tag = strtolower($n->nodeName);
        if ($tag === 'iframe') return $this->video($n);   // 유튜브만 다시 만들어 허용, 나머지는 버림
        if (in_array($tag, self::$drop, TRUE)) return '';
        if (isset(self::$rename[$tag])) $tag = self::$rename[$tag];

        $inner = '';
        foreach ($n->childNodes as $c) $inner .= $this->node($c);

        if (! in_array($tag, self::$allowed, TRUE)) return $inner; // 모르는 태그는 껍데기만 벗기고 내용은 유지

        switch ($tag) {
            case 'br': return '<br>';
            case 'hr': return '<hr>';
            case 'img': return $this->img($n);
            case 'a':   return $this->link($n, $inner);
            case 'span': {
                $attr = $this->class_attr($n, 'span') . $this->style_attr($n);
                return $attr === '' ? $inner : '<span' . $attr . '>' . $inner . '</span>';
            }
        }
        // 빈 블록은 Quill 이 줄바꿈용으로 쓰는 <p><br></p> 만 허용 (그 외 빈 태그는 제거)
        // 에디터가 내보내는 빈 줄 <p></p> 는 높이가 0 이라 사라져 보이므로 <p><br></p> 로 (쓸 때 보던 빈 줄 그대로)
        if ($tag === 'p' && trim($inner) === '') $inner = '<br>';
        // 서식 요소(strong/em/u/s/sup/sub/code)에는 Quill 이 색·크기를 직접 붙이므로 같은 규칙으로 허용
        $attr = $this->class_attr($n, $tag) . (in_array($tag, self::$inline, TRUE) ? $this->style_attr($n) : '');
        return '<' . $tag . $attr . '>' . $inner . '</' . $tag . '>';
    }

    private function font_keys()
    {
        if (function_exists('diary_font_keys')) return implode('|', array_map(function ($k) { return preg_quote($k, '/'); }, diary_font_keys()));
        return self::$fonts;
    }

    private function class_attr($n, $tag)
    {
        $cls = trim((string) $n->getAttribute('class'));
        if ($cls === '') return '';
        $keep = array();
        foreach (preg_split('/\s+/', $cls) as $c) {
            $inline = in_array($tag, self::$inline, TRUE);
            if (preg_match('/^ql-align-(center|right|justify)$/', $c) && ! $inline) $keep[] = $c;
            elseif (preg_match('/^ql-indent-[1-8]$/', $c) && ! $inline) $keep[] = $c;
            elseif (preg_match('/^ql-size-(small|large|huge)$/', $c) && $inline) $keep[] = $c;
            elseif (preg_match('/^ql-font-(' . $this->font_keys() . ')$/', $c) && $inline) $keep[] = $c;
            elseif ($c === 'ql-syntax' && $tag === 'pre') $keep[] = $c;
        }
        return $keep ? ' class="' . implode(' ', $keep) . '"' : '';
    }

    /** style 속성: color / background-color 의 안전한 값만 */
    private function style_attr($n)
    {
        $st = (string) $n->getAttribute('style');
        if ($st === '') return '';
        $keep = array();
        foreach (explode(';', $st) as $decl) {
            $p = explode(':', $decl, 2);
            if (count($p) !== 2) continue;
            $prop = strtolower(trim($p[0])); $val = strtolower(trim($p[1]));
            if (! in_array($prop, array('color', 'background-color'), TRUE)) continue;
            if (preg_match('/^#[0-9a-f]{3,8}$/', $val) || preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/', $val)) $keep[$prop] = $val;
        }
        if (! $keep) return '';
        $s = array();
        foreach ($keep as $k => $v) $s[] = $k . ':' . $v;
        return ' style="' . implode(';', $s) . '"';
    }

    private function link($n, $inner)
    {
        $href = trim(preg_replace('/[\x00-\x20]+/', '', (string) $n->getAttribute('href')));
        if ($href === '' || ! preg_match('#^(https?://|mailto:)#i', $href) || strlen($href) > 500) return $inner;
        // http/https 는 호스트가 있어야 함
        if (preg_match('#^https?://#i', $href)) {
            $host = parse_url($href, PHP_URL_HOST);
            if (! $host) return $inner;
        }
        $e = htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<a href="' . $e . '"' . $this->style_attr($n) . ' target="_blank" rel="nofollow noopener noreferrer ugc">' . $inner . '</a>';
    }

    /** 유튜브 영상: 주소에서 영상 번호만 뽑아 안전한 주소로 새로 만듦 (iframe 의 다른 속성은 모두 버림) */
    private function video($n)
    {
        if ($this->videos >= self::MAX_VIDEOS) return '';
        $src = trim((string) $n->getAttribute('src'));
        if (! preg_match('~^(?:https:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})(?:[/?#]|$)~i', $src, $m)) return '';
        $vertical = (bool) preg_match('/(^|\s)ql-ytvideo-v(\s|$)/', (string) $n->getAttribute('class'));
        $this->videos++;
        return '<iframe class="ql-ytvideo' . ($vertical ? ' ql-ytvideo-v' : '') . '" src="https://www.youtube-nocookie.com/embed/' . $m[1] . '" title="동영상" frameborder="0" allowfullscreen></iframe>';
    }

    /** 보여 줄 때: 저장된 영상 iframe 을 반응형 틀(.video-embed)로 감싸 지연 로딩·권한을 붙임. 에디터에 다시 넣을 때는 쓰지 않음 */
    public static function wrap_videos($html)
    {
        return preg_replace_callback('~<iframe class="ql-ytvideo( ql-ytvideo-v)?" src="(https://www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]{11})"[^>]*></iframe>~', function ($m) {
            return '<div class="video-embed' . ($m[1] !== '' ? ' video-v' : '') . '"><iframe src="' . $m[2] . '" title="동영상" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture; fullscreen"></iframe></div>';
        }, (string) $html);
    }

    private function img($n)
    {
        $src = trim((string) $n->getAttribute('src'));
        if ($src === '' || stripos($src, 'data:') === 0) return '';
        if ($this->base !== '' && strpos($src, $this->base) === 0) $src = substr($src, strlen($this->base));
        elseif (preg_match('#^(https?:)?//#i', $src)) return ''; // 남의 사이트 이미지는 불가
        $src = ltrim($src, '/');
        $q = strpos($src, '?');
        if ($q !== FALSE) $src = substr($src, 0, $q);
        if (! preg_match('#^uploads/diary/\d+/\d{6}/[a-f0-9]{16}\.(webp|gif)$#', $src)) return '';
        if (! isset($this->allowed_imgs[$src])) return ''; // 본인이 올린 파일이 아님
        $this->images[] = $src;
        $w = (int) $this->allowed_imgs[$src]['width']; $h = (int) $this->allowed_imgs[$src]['height'];
        return '<img src="' . $src . '" alt="" width="' . $w . '" height="' . $h . '" loading="lazy">';
    }
}
