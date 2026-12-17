<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 심리테스트 / 성향 테스트 / 짤 생성기 */
class Quiz extends Public_Controller
{
    private $tests = array(
        'animal' => array(
            'title' => '동물 성향 테스트 (MBTI 변형) - 나는 어떤 동물? ',
            'description' => '12개 질문으로 알아보는 나의 동물 유형 테스트. 16가지 결과별로 성격, 연애 스타일, 일하는 방식, 잘 맞는 유형까지 자세히 해설합니다.',
        ),
        'mbti' => array(
            'title' => 'MBTI 성향 검사 (무료, 24문항) - 나의 16가지 성격 유형은? ',
            'description' => '24개 질문으로 알아보는 MBTI 스타일 성향 검사. 외향·내향, 현실·직관, 사고·감정, 계획·즉흥 비율과 16가지 유형별 성격·연애·직업 해설, 공유용 결과 카드 이미지까지 무료로 제공합니다.',
        ),
        'rpg' => array(
            'title' => 'RPG 직업 테스트 - 내 안의 숨은 직업은? ',
            'description' => '8가지 상황에서 고른 선택으로 전사, 마법사, 궁수, 성직자, 도적, 음유시인 중 나의 직업과 성향을 알려 드립니다.',
        ),
    );

    public function index()
    {
        $this->meta = array(
            'description' => 'MBTI 성향 검사, 동물 성향 테스트, RPG 직업 테스트, 나만의 짤 생성기를 무료로 즐겨 보세요.',
            'wide' => TRUE, 'body_class' => 'pg-play', 'og_image' => base_url('assets/og/test.jpg'),
        );
        $items = array();
        foreach (play_items() as $it) {
            if ($it['group'] === '심리테스트') $items[] = $it;
        }
        $this->render('play/hub', array('items' => $items, 'heading' => '심리테스트 · 성향 테스트'));
    }

    public function show($slug = '')
    {
        if ($slug === 'meme') {
            $this->meta = array(
                'description' => '사진을 올리거나 배경을 골라 위·아래 글자를 넣고 PNG로 저장하는 무료 짤 생성기입니다. 이미지는 서버로 전송되지 않습니다.',
                'body_class' => 'pg-play pg-meme',
            );
            $this->render('play/meme');
            return;
        }
        if (! isset($this->tests[$slug])) {
            show_404();
        }
        $this->meta = array(
            'title' => $this->tests[$slug]['title'] . '| ' . $site,
            'description' => $this->tests[$slug]['description'],
            'body_class' => 'pg-play pg-quiz', 'og_image' => base_url('assets/og/test-' . $slug . '.jpg'),
        );
        // 공유된 결과 주소 (/test/animal?r=ENFP): 카카오톡·SNS 미리보기에 그 결과가 보이게 하고, 화면 위에 "친구의 결과"를 알려 줌.
        // canonical 은 ?r 없는 테스트 주소라 검색 색인은 하나로 모임 (config/quiz_share.php 는 node tools/export_share_data.mjs 로 생성)
        $shared = NULL;
        $from = '';
        $r = (string) $this->input->get('r');
        if ($r !== '') {
            $this->config->load('quiz_share', TRUE);
            $qs = $this->config->item('quiz_share', 'quiz_share');
            if (isset($qs[$slug]['types'][$r])) {
                $t = $qs[$slug]['types'][$r];
                $shared = array('code' => $r, 'name' => $t['name'], 'emoji' => $t['emoji'], 'summary' => $t['summary']);
                $label = $slug === 'mbti' ? $r . ' ' . $t['name'] : $t['name'];
                $this->meta['title'] = '나는 ' . $label . '! - ' . $qs[$slug]['kicker'] . ' 결과 | ' . $site;
                $this->meta['description'] = $t['summary'] . '. 나는 어떤 유형일까? 무료로 테스트해 보세요.';
                $this->meta['og_image'] = base_url('assets/og/test-' . $slug . '-' . $r . '.jpg');
                // ⚔️ 도전장 (?r=결과&n=보낸 사람): 이름은 글자·숫자·공백만 12자까지. 미리보기 제목과 화면 위 안내에 씀
                $from = mb_substr(trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N} ._\-]/u', '', (string) $this->input->get('n')))), 0, 12);
                if ($from !== '') {
                    $this->meta['title'] = '⚔️ ' . $from . '님의 도전장: 나는 ' . $label . '! 너는? - ' . $qs[$slug]['kicker'] . ' | ' . $site;
                    $this->meta['description'] = '테스트하고 ' . $from . '님과의 궁합을 확인해 보세요. ' . $t['summary'] . '.';
                }
            }
        }
        $this->render('play/quiz', array('test' => $slug, 'shared' => $shared, 'from' => $from));
    }
}
