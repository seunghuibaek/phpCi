<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 게임 기록 저장 API (로그인한 회원 전용)  POST /record/save   {"scores": {"sudoku.best.easy": 312, ...}}
 * 데일리 체크리스트 기록                  POST /record/daily  {"what": "quiz", "game": "wordle"} 또는 {"what": "play"}
 * 방어: POST + JSON + X-Requested-With 헤더(다른 사이트의 폼 전송으로는 보낼 수 없음) + Origin 확인 + 키·범위 화이트리스트
 * 점수는 브라우저에서 계산되므로 조작 가능성을 완전히 막을 수는 없습니다. (개인 기록용이며 공개 랭킹에는 쓰지 마세요)
 */
class Record extends Public_Controller
{
    private function out($data, $status = 200)
    {
        $this->output->set_status_header($status)
            ->set_header('Cache-Control: no-store')
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /** 공통 방어 (POST + fetch 헤더 + 같은 사이트 Origin + 로그인). 막았으면 응답을 쓰고 TRUE */
    private function deny()
    {
        if (strtoupper($this->input->method()) !== 'POST') { $this->out(array('ok' => FALSE, 'message' => 'method'), 405); return TRUE; }
        if ($this->input->get_request_header('X-Requested-With') !== 'fetch') { $this->out(array('ok' => FALSE, 'message' => 'forbidden'), 403); return TRUE; }
        $origin = $this->input->get_request_header('Origin');
        if ($origin) {
            $o = parse_url($origin);
            $host = isset($o['host']) ? $o['host'] . (isset($o['port']) ? ':' . $o['port'] : '') : '';
            if ($host === '' || strcasecmp($host, (string) $this->input->server('HTTP_HOST')) !== 0) { $this->out(array('ok' => FALSE, 'message' => 'origin'), 403); return TRUE; }
        }
        if ($this->member === NULL) { $this->out(array('ok' => FALSE, 'message' => 'login'), 401); return TRUE; }
        return FALSE;
    }

    public function save()
    {
        if ($this->deny()) return;
        $raw = file_get_contents('php://input', FALSE, NULL, 0, 8192);
        $body = json_decode((string) $raw, TRUE);
        if (! is_array($body) || ! isset($body['scores']) || ! is_array($body['scores'])) return $this->out(array('ok' => FALSE, 'message' => 'bad request'), 400);

        $this->load->library('game_records');
        $res = $this->game_records->save_many((int) $this->member['id'], $body['scores']);
        $this->out(array('ok' => TRUE) + $res);
    }

    /** 데일리 체크리스트: 오늘 데일리 퀴즈를 끝냄(quiz) / 놀이터 게임을 함(play). 퀴즈는 config/games.php 의 daily 게임만 받음 */
    public function daily()
    {
        if ($this->deny()) return;
        $body = json_decode((string) file_get_contents('php://input', FALSE, NULL, 0, 1024), TRUE);
        $what = is_array($body) && isset($body['what']) ? (string) $body['what'] : '';
        $game = is_array($body) && isset($body['game']) ? (string) $body['game'] : '';
        if ($what === 'quiz') {
            $ok = FALSE;
            foreach (games_all() as $g) if ($g['slug'] === 'daily/' . $game) $ok = TRUE;
            if (! $ok) return $this->out(array('ok' => FALSE, 'message' => 'bad game'), 400);
        } elseif ($what === 'play') {
            $game = '';
        } else {
            return $this->out(array('ok' => FALSE, 'message' => 'bad request'), 400);
        }
        $this->load->model('daily_model');
        if (! $this->daily_model->ready()) return $this->out(array('ok' => FALSE, 'message' => 'not ready'), 404);
        $this->daily_model->mark($this->member['id'], $what, $game);
        $this->out(array('ok' => TRUE));
    }
}
