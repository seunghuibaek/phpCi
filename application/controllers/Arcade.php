<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 퍼즐 / 아케이드 / 데일리 퀴즈 게임 (레지스트리: config/games.php) */
class Arcade extends Public_Controller
{
    private $groups;
    private $games;

    public function __construct()
    {
        parent::__construct();
        $this->config->load('games', TRUE);
        $this->groups = $this->config->item('game_groups', 'games');
        $this->games = $this->config->item('games', 'games');
    }

    /** /puzzle, /arcade, /daily : 그룹 목록 */
    public function group($g = '')
    {
        if (! isset($this->groups[$g])) show_404();
        $items = array();
        foreach (games_all() as $it) if ($it['group_key'] === $g) $items[] = $it;
        $this->meta = array(
            'title' => $this->groups[$g][0] . ' 게임 모음 | ' . $site,
            'description' => $this->groups[$g][1] . '. 무료 온라인 게임을 설치 없이 바로 즐겨 보세요.',
            'wide' => TRUE, 'body_class' => 'pg-play',
        );
        $this->render('play/hub', array('items' => $items, 'heading' => $this->groups[$g][0] . ' 게임'));
    }

    /** /{group}/{slug}  또는 /{group}/{slug}/{level} */
    public function show($g = '', $slug = '', $level = '')
    {
        $key = $g . '/' . $slug;
        if (! isset($this->groups[$g]) || ! isset($this->games[$key])) show_404();
        $game = $this->games[$key];
        $related = array();
        foreach (games_all() as $it) if ($it['slug'] !== $key && $it['group_key'] === $g) $related[] = $it;
        shuffle($related);
        $data = array('key' => $key, 'game' => $game, 'group' => $g, 'group_name' => $this->groups[$g][0], 'related' => array_slice($related, 0, 4), 'level' => '', 'level_label' => '');

        if (! empty($game['levels'])) {
            if ($level === '') {                       // 난이도 선택 페이지
                $this->meta = array(
                    'title' => $game['name'] . ' 하기 - 초급·중급·고급 난이도 선택 | ' . $site,
                    'description' => $game['name'] . ': ' . $game['desc'] . '. 난이도를 골라 무료로 즐겨 보세요.',
                    'body_class' => 'pg-play',
                );
                $this->render('play/arcade_levels', $data);
                return;
            }
            if (! isset($game['levels'][$level])) show_404();
            $data['level'] = $level;
            $data['level_label'] = $game['levels'][$level][0];
            $this->meta = array(
                'title' => $game['name'] . ' ' . $game['levels'][$level][0] . ' - 무료 온라인 ' . $game['name'] . ' | ' . $site,
                'description' => $game['name'] . ' ' . $game['levels'][$level][0] . ' 난이도: ' . $game['levels'][$level][1] . ' 설치 없이 바로 플레이하세요.',
                'body_class' => 'pg-play pg-arcade',
            );
        } else {
            if ($level !== '') show_404();
            $this->meta = array(
                'title' => $game['name'] . ' - 오늘의 문제 | ' . $site,
                'description' => $game['name'] . ': ' . $game['desc'] . '. 매일 자정(한국 시간)에 새 문제로 바뀝니다.',
                'body_class' => 'pg-play pg-arcade',
            );
        }
        $this->render('play/arcade', $data);
    }
}
