<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'third_party/Parsedown.php';

/**
 * 마크다운 -> HTML (Parsedown). 글은 관리자만 작성하므로 인라인 HTML(<figure> 등)을 허용합니다.
 * 변환 후 h2/h3 에 id 를 붙이고 목차 목록을 함께 돌려줍니다.
 */
class Md
{
    private $parser;

    public function __construct()
    {
        $this->parser = new Parsedown();
        $this->parser->setBreaksEnabled(FALSE);
        $this->parser->setUrlsLinked(TRUE);
    }

    /** @return array html, toc (list of array(depth, id, text)) */
    public function render($markdown)
    {
        $html = $this->parser->text((string) $markdown);
        $toc = array(); $i = 0;
        $html = preg_replace_callback('#<h([23])>(.*?)</h\1>#us', function ($m) use (&$toc, &$i) {
            $i++;
            $id = 'sec-' . $i;
            $toc[] = array('depth' => (int) $m[1], 'id' => $id, 'text' => trim(strip_tags($m[2])));
            return '<h' . $m[1] . ' id="' . $id . '">' . $m[2] . '</h' . $m[1] . '>';
        }, $html);
        // 외부 링크는 새 창 + noopener
        $html = preg_replace_callback('#<a href="(https?://[^"]+)"#i', function ($m) {
            return '<a href="' . $m[1] . '" rel="noopener" target="_blank"';
        }, $html);
        return array('html' => $html, 'toc' => $toc);
    }
}
