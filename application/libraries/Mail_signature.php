<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 사이트가 보내는 메일(문의 답장·비밀번호 재설정)의 서명: 일반 텍스트 또는 HTML(표·인라인 스타일) 둘 다 지원.
 * 관리자 > 문의 메일에서 저장한 서명을 쓰고, 비워 두면 standard() 의 기본 서명.
 *
 *   is_html($s)   : 태그가 있으면 HTML 서명으로 봄
 *   clean($html)  : 메일용 허용 목록으로 정리 (script·이벤트 속성·javascript: 주소 등 제거, 표·스타일·링크는 유지)
 *   to_text($html): HTML 서명을 텍스트 메일용으로 (표 칸·줄 → 줄바꿈)
 *
 * 메일 프로그램은 <style> 블록·외부 CSS 를 대부분 무시하므로 서명은 인라인 style 로 쓰는 것이 좋습니다.
 */
class Mail_signature
{
    const MAX = 5000;

    private static $TAGS = array('table', 'tbody', 'thead', 'tfoot', 'tr', 'td', 'th', 'div', 'span', 'p', 'br', 'hr', 'a', 'b', 'strong',
        'i', 'em', 'u', 'small', 'font', 'img', 'ul', 'ol', 'li', 'center');
    private static $ATTRS = array('style', 'href', 'target', 'title', 'cellpadding', 'cellspacing', 'border', 'width', 'height', 'align',
        'valign', 'bgcolor', 'color', 'face', 'size', 'src', 'alt', 'colspan', 'rowspan');

    /** 기본 서명. 홈페이지 주소·로고는 메일 계정의 도메인에서 (접속한 Host 헤더는 쓰지 않음) */
    public static function standard($site, $email)
    {
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        $domain = (string) substr((string) strrchr((string) $email, '@'), 1);
        if ($domain === '') $domain = '';
        $url = 'https://' . $domain;
        $row = function ($label, $href, $text) use ($h) {
            return '<tr><td style="padding:1px 10px 1px 0;font-size:12px;color:#9CA3AF;white-space:nowrap">' . $label . '</td>'
                . '<td style="padding:1px 0;font-size:12px"><a href="' . $h($href) . '" style="color:#1F2B45;text-decoration:none">' . $h($text) . '</a></td></tr>';
        };
        return '<table cellpadding="0" cellspacing="0" border="0" style="font-family:\'Apple SD Gothic Neo\',\'Malgun Gothic\',Arial,sans-serif;line-height:1.5;border-collapse:separate;background:#FFF8EE;border-radius:14px;max-width:460px">'
            . '<tr><td valign="middle" style="padding:18px 16px 18px 18px"><a href="' . $h($url) . '"><img src="' . $h($url . '/assets/logo.png') . '" alt="' . $h($site) . '" width="60" height="60" style="display:block;border:0;border-radius:14px"></a></td>'
            . '<td valign="middle" style="padding:16px 22px 16px 0"><div style="border-left:3px solid #F2684B;padding-left:14px">'
            . '<div style="font-size:15px;font-weight:700;color:#1F2B45">' . $h($site) . '</div>'
            . '<div style="font-size:12px;font-weight:600;color:#F2684B;margin:1px 0 7px">운영지원팀</div>'
            . '<table cellpadding="0" cellspacing="0" border="0">' . $row('홈페이지', $url, $domain)
            . ($email !== '' ? $row('이메일', 'mailto:' . $email, $email) : '')
            . '</table></div></td></tr></table>';
    }

    /** 지금 쓰는 서명 원문: 저장해 둔 것, 없으면 기본 서명 */
    public static function current($saved, $site, $email)
    {
        $saved = trim(str_replace("\r\n", "\n", (string) $saved));
        return $saved !== '' ? $saved : self::standard($site, $email);
    }

    /** 메일에 붙일 조각: array('text' => 텍스트판 꼬리, 'html' => HTML판 꼬리) */
    public static function parts($saved, $site, $email)
    {
        $sig = self::current($saved, $site, $email);
        if (trim((string) $saved) === '') {   // 기본 서명의 텍스트판은 항목과 값을 한 줄에
            $domain = substr((string) strrchr((string) $email, '@'), 1) ?: '';
            return array('text' => "

-- 
" . $site . " 운영지원팀
홈페이지 https://" . $domain . ($email !== '' ? "
이메일 " . $email : ''),
                'html' => '<div style="margin-top:28px">' . $sig . '</div>');
        }
        if (self::is_html($sig)) {
            return array('text' => "\n\n-- \n" . self::to_text($sig), 'html' => '<div style="margin-top:28px">' . self::clean($sig) . '</div>');
        }
        return array('text' => "\n\n-- \n" . $sig,
            'html' => '<div style="margin-top:28px;color:#555;font-size:13px">-- <br>' . nl2br(htmlspecialchars($sig, ENT_QUOTES, 'UTF-8'), FALSE) . '</div>');
    }

    public static function is_html($s) { return (bool) preg_match('/<\s*[a-z][a-z0-9]*[\s>\/]/i', (string) $s); }

    public static function clean($html)
    {
        $html = trim((string) $html);
        if ($html === '') return '';
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(TRUE);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__sig">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__sig') ?: $doc->documentElement;
        self::walk($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $n) $out .= $doc->saveHTML($n);
        return trim($out);
    }

    private static function walk(DOMNode $node)
    {
        foreach (iterator_to_array($node->childNodes) as $n) {
            if ($n instanceof DOMComment || $n instanceof DOMProcessingInstruction) { $node->removeChild($n); continue; }
            if (! $n instanceof DOMElement) continue;
            $tag = strtolower($n->tagName);
            if (in_array($tag, array('script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'svg', 'math'), TRUE)) {
                $node->removeChild($n); continue;   // 위험하거나 메일에 쓸모없는 태그는 내용까지 제거
            }
            if (! in_array($tag, self::$TAGS, TRUE)) {   // 모르는 태그는 껍데기만 벗기고 내용 유지
                self::walk($n);
                while ($n->firstChild) $node->insertBefore($n->firstChild, $n);
                $node->removeChild($n); continue;
            }
            foreach (iterator_to_array($n->attributes) as $a) {
                $name = strtolower($a->name); $val = trim($a->value);
                $keep = in_array($name, self::$ATTRS, TRUE);
                if ($keep && $name === 'href') $keep = (bool) preg_match('#^(https?://|mailto:|tel:)#i', $val);
                if ($keep && $name === 'src') $keep = (bool) preg_match('#^https://#i', $val);   // 이미지는 https 주소만
                if ($keep && $name === 'style') $keep = ! preg_match('/expression\s*\(|javascript:|url\s*\(|@import|behavior\s*:/i', $val);
                if ($keep && $name === 'target') $keep = $val === '_blank';
                if (! $keep) $n->removeAttribute($a->name);
            }
            if ($tag === 'img' && ! $n->hasAttribute('src')) { $node->removeChild($n); continue; }   // 주소가 없는 그림은 깨진 아이콘만 남음
            if ($tag === 'a' && $n->getAttribute('target') === '_blank') $n->setAttribute('rel', 'noopener');
            self::walk($n);
        }
    }

    public static function to_text($html)
    {
        $t = preg_replace('/\s+/u', ' ', (string) $html);   // HTML 소스의 줄바꿈·들여쓰기는 의미 없음 → 태그 기준으로만 줄을 나눔
        $t = preg_replace('#<\s*br\s*/?\s*>#i', "\n", $t);
        $t = preg_replace('#</\s*(tr|div|p|li|table|h[1-6])\s*>#i', "\n", $t);
        $t = preg_replace('#</\s*t[dh]\s*>#i', "\n", $t);
        $t = preg_replace('#<\s*a\s[^>]*href="(https?://[^"]+)"[^>]*>\s*\1\s*</a>#i', '$1', $t);   // 주소가 그대로 보이는 링크는 주소만
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array();
        foreach (preg_split('/\n/u', $t) as $l) { $l = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $l)); if ($l !== '') $lines[] = $l; }
        return implode("\n", $lines);
    }
}
