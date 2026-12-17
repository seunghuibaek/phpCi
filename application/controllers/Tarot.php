<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 원카드 타로 (카드 22장은 config/tarot.php)
 *   /tarot            카드 뽑기 (뽑기·기록은 브라우저에서, 서버·DB 에 남기지 않음)
 *   /tarot/fool       카드 한 장의 뜻
 */
class Tarot extends Public_Controller
{
    private $cards;

    public function __construct()
    {
        parent::__construct();
        $this->config->load('tarot');
        $this->cards = $this->config->item('tarot_cards');
        foreach ($this->cards as &$c) $c['img'] = asset('assets/tarot/' . $c['slug'] . '.webp');
        unset($c);
    }

    private function page($view, $data, $title, $desc, $path, $og = 'tarot')
    {
        $this->mark_daily('fortune');
        $this->meta = array(
            'canonical' => site_url($path), 'body_class' => 'pg-saju pg-tarot', 'og_image' => base_url('assets/og/' . $og . '.jpg'),
        );
        $this->render($view, $data + array('cards' => $this->cards));
    }

    public function index()
    {
        $this->page('home/tarot', array(), '무료 원카드 타로 - 오늘·연애·재물·일 타로 한 장',
            '고민을 떠올리고 카드 한 장을 골라 보세요. 메이저 아르카나 22장의 정방향·역방향으로 오늘의 운, 연애, 재물, 일·학업을 풀어 드립니다.', 'tarot');
    }

    public function card($slug = '')
    {
        $i = array_search($slug, array_column($this->cards, 'slug'), TRUE);
        if ($i === FALSE) show_404();
        $c = $this->cards[$i];
        $this->page('home/tarot_card', array('i' => $i, 'c' => $c), $c['name'] . ' 카드 뜻 (' . $c['en'] . ') - 타로 정방향·역방향',
            '타로 ' . $c['num'] . '번 ' . $c['name'] . ' 카드: ' . $c['keys'] . '. 정방향과 역방향의 연애·재물·일 해석을 확인하세요.', 'tarot/' . $c['slug'], 'tarot-' . $c['slug']);
    }
}
