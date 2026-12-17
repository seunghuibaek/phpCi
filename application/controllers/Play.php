<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 놀이터 허브 + 미니게임(반응속도·에임·타자·사다리) */
class Play extends Public_Controller
{
    private $games = array(
        'reaction' => array(
            'title' => '반응속도 테스트 - 내 반응속도는 몇 ms? ',
            'description' => '화면이 초록색으로 바뀌면 바로 클릭하세요. 5번 측정한 평균 반응속도와 또래 비교 등급을 알려 드립니다.',
        ),
        'aim' => array(
            'title' => '에임 트레이너 - 30초 표적 맞추기 ',
            'description' => '30초 동안 나타나는 표적을 클릭해 점수, 정확도, 평균 반응 시간을 측정하는 무료 에임 연습 게임입니다.',
        ),
        'typing' => array(
            'title' => '타자 속도 측정기 - 한글 타수·정확도 측정 ',
            'description' => '짧은 글을 따라 치면서 분당 타수(타/분)와 정확도를 측정하는 무료 한글 타자 연습입니다.',
        ),
        'ladder' => array(
            'title' => '사다리 타기 - 인원·결과 직접 정하는 온라인 사다리 게임 ',
            'description' => '2~8명이 참가하는 무료 온라인 사다리 타기. 결과 항목을 직접 적거나 당첨·꽝, 순서, 벌칙으로 채우고 귀여운 동물 캐릭터가 사다리를 타고 내려가요.',
        ),
    );

    public function index()
    {
        $this->meta = array(
            'description' => '동물 성향 테스트, RPG 직업 테스트, 짤 생성기, 로또 번호 조합기, 반응속도·에임·타자 게임, 사다리 타기까지 한곳에서 즐기세요.',
            'wide' => TRUE, 'body_class' => 'pg-play',
        );
        $this->render('play/hub', array('items' => array_merge(play_items(), games_all()), 'heading' => '놀이터'));
    }

    public function game($slug = '')
    {
        if (! isset($this->games[$slug])) {
            show_404();
        }
        $this->meta = array(
            'description' => $this->games[$slug]['description'],
            'body_class' => 'pg-play pg-game',
        );
        $this->render('play/' . $slug);
    }
}
