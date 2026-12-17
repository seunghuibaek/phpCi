<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lotto extends Public_Controller
{
    public function index()
    {
        $this->meta = array(
            'description' => '제외수 설정, 역대 당첨 번호 통계 필터(합계·홀짝·고저·연속·직전 회차), 이름 획수 풀이를 조합해 로또 6/45 번호를 뽑아 드립니다.',
            'wide' => TRUE, 'body_class' => 'pg-play pg-lotto',
        );
        $this->render('play/lotto');
    }
}
