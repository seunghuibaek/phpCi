<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Saju extends Public_Controller
{
    public function index()
    {
        $this->mark_daily('fortune');   // 데일리 체크리스트 "오늘의 운세 보기"
        $this->meta = array(
            'description' => '생년월일시를 입력하면 사주 여덟 글자와 오행 분포를 이야기 형식으로 풀어 드립니다.',
            'body_class' => 'pg-saju', 'og_image' => base_url('assets/og/saju.jpg'),
        );
        $this->render('home/saju');
    }

    /** 사주 궁합: 계산은 브라우저에서 (assets/js/lib/match.js), 생년월일은 서버로 오지 않음 */
    public function match()
    {
        $this->meta = array(
            'description' => '두 사람의 생년월일로 보는 무료 사주 궁합. 일간·일지·띠·오행을 비교해 연인, 친구, 직장 동료, 부모와 자녀 사이를 풀어 드려요.',
            'canonical' => site_url('saju/match'), 'body_class' => 'pg-saju pg-match', 'og_image' => base_url('assets/og/saju-match.jpg'),
        );
        $this->render('home/match');
    }
}
