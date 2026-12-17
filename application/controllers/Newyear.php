<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 신년운세 (서버에서 HTML 완성). 문구 파일(config/newyear_YYYY.php)이 있는 해만 열림
 *   /year                   가장 최근 해로 이동
 *   /year/2027              모아보기
 *   /year/2027/rat          띠별 (Fortune_daily::SLUGS)
 *   /year/2027/day/gap      일간별 (Fortune_newyear::STEM_SLUGS)
 */
class Newyear extends Public_Controller
{
    private $info;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('fortune_daily', 'fortune_newyear'));
    }

    /** 해를 확인하고 그해 문구를 불러옴 */
    private function open($year)
    {
        $year = (int) $year;
        if (! in_array($year, Fortune_newyear::years(), TRUE)) show_404();
        $this->config->load('newyear_' . $year);
        $this->info = Fortune_newyear::info($year);
        return $year;
    }

    private function page($data, $title, $desc, $path)
    {
        $this->mark_daily('fortune');
        $this->meta = array(
            'canonical' => site_url($path), 'wide' => TRUE, 'body_class' => 'pg-today pg-year', 'og_image' => base_url('assets/og/saju.jpg'),
        );
        $this->render('home/newyear', $data + array('info' => $this->info, 'zodiac' => $this->config->item('ny_zodiac'), 'stems' => $this->config->item('ny_stem'),
            'intro' => (string) $this->config->item('ny_intro'), 'samjae' => Fortune_newyear::samjae($this->info['year']), 'samjae_note' => (string) $this->config->item('ny_samjae')));
    }

    /** /year → 가장 최근 해 */
    public function latest()
    {
        if (! Fortune_newyear::latest()) show_404();
        redirect('year/' . Fortune_newyear::latest());
    }

    public function index($year = 0)
    {
        $y = $this->open($year);
        $n = $this->info;
        $this->page(array('mode' => 'index', 'i' => NULL, 'h1' => $y . ' ' . $n['name'] . '년 신년운세'),
            $y . ' 신년운세 - 띠별·일간별 무료 운세 (' . $n['name'] . '년 ' . $n['color'] . ' ' . $n['animal'] . '띠 해)',
            $y . '년 ' . $n['name'] . '년 신년운세를 12띠와 일간 10가지로 풀어 드립니다. 총운·재물·일·연애·건강과 월별 흐름, 삼재 띠까지 확인하세요.', 'year/' . $y);
    }

    public function zodiac($year = 0, $slug = '')
    {
        $y = $this->open($year);
        $b = array_search($slug, Fortune_daily::SLUGS, TRUE);
        if ($b === FALSE) show_404();
        $z = $this->config->item('ny_zodiac')[$b];
        $name = Fortune_daily::ZODIAC[$b] . '띠';
        $births = Fortune_newyear::birth_years($y, $b);
        $this->page(array('mode' => 'zodiac', 'i' => $b, 'h1' => $y . '년 ' . $name . ' 운세', 'months' => Fortune_newyear::zodiac_months($y, $b), 'births' => $births),
            $y . '년 ' . $name . ' 운세 - 월별·출생연도별 신년운세',
            $y . '년 ' . $name . ' 운세: ' . $z['title'] . '. ' . implode('·', array_slice(array_column($births, 0), -4)) . '년생 풀이와 월별 흐름을 확인하세요.', 'year/' . $y . '/' . $slug);
    }

    public function day($year = 0, $slug = '')
    {
        $y = $this->open($year);
        $s = array_search($slug, Fortune_newyear::STEM_SLUGS, TRUE);
        if ($s === FALSE) show_404();
        $t = $this->config->item('ny_stem')[$s];
        $name = Fortune_daily::STEMS[$s] . Fortune_daily::STEM_ELEMENT[$s] . ' 일간';
        $this->page(array('mode' => 'day', 'i' => $s, 'h1' => $y . '년 ' . $name . ' 운세', 'months' => Fortune_newyear::stem_months($y, $s)),
            $y . '년 ' . $name . '(' . Fortune_daily::STEMS_HANJA[$s] . ') 신년운세 - 월별 흐름',
            $y . '년 ' . $name . ' 운세: ' . $t['title'] . '. 재물·일·연애·건강과 월별 흐름을 확인하세요.', 'year/' . $y . '/day/' . $slug);
    }
}
