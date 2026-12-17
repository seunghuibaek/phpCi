<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 1일 1투표  POST /poll/vote  (choice=a|b, reason=이유 한마디(회원만, 선택))
 *  - 자바스크립트(assets/js/poll.js)는 X-Requested-With: fetch 로 보내고 새 투표 칸 HTML 을 JSON 으로 받음
 *  - 비회원 투표는 fetch 요청만 받고 같은 사이트 Origin 인지 확인 (다른 사이트에서 몰래 투표시키지 못하게)
 *  - 회원은 CSRF 토큰도 확인. 자바스크립트 없이 폼으로 보내면 회원만 가능하고 커뮤니티로 돌아감
 */
class Poll extends Public_Controller
{
    private function json($data, $status = 200)
    {
        $this->output->set_status_header($status)->set_header('Cache-Control: no-store')->set_header('X-Robots-Tag: noindex')
            ->set_content_type('application/json', 'utf-8')->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    public function vote()
    {
        if ($this->input->method() !== 'post') redirect('community');
        $ajax = $this->input->get_request_header('X-Requested-With') === 'fetch';
        $origin = (string) $this->input->get_request_header('Origin');
        if ($origin !== '') {
            $o = parse_url($origin);
            $host = isset($o['host']) ? $o['host'] . (isset($o['port']) ? ':' . $o['port'] : '') : '';
            if ($host === '' || strcasecmp($host, (string) $this->input->server('HTTP_HOST')) !== 0) return $this->json(array('ok' => FALSE, 'message' => '잘못된 요청이에요.'), 403);
        }
        if ($this->member !== NULL) $this->verify_csrf($ajax);
        elseif (! $ajax) redirect('login?next=' . rawurlencode('/community'));

        $this->load->library('daily_poll');
        if (! $this->daily_poll->ready()) return $ajax ? $this->json(array('ok' => FALSE, 'message' => '아직 투표를 할 수 없어요.'), 404) : redirect('community');
        $q = $this->daily_poll->question();
        $choice = (string) $this->input->post('choice');
        if (! $q || ! in_array($choice, array('a', 'b'), TRUE)) return $ajax ? $this->json(array('ok' => FALSE, 'message' => '선택지를 골라 주세요.'), 400) : redirect('community');
        // 하루에 한 사람 한 표: 회원은 회원번호, 비회원은 이 브라우저 쿠키 (없으면 지금 만듦)
        $voter = $this->daily_poll->voter($this->member, TRUE);
        $res = $this->daily_poll->vote($q, $voter, $this->member, $choice, (string) $this->input->post('reason'));
        $msg = $res === 'voted' ? '투표했어요!' : ($res === 'reason' ? '이유를 남겼어요.' : '오늘은 이미 투표했어요.');
        if (! $ajax) {
            $this->session->set_flashdata('ok', $msg);
            redirect('community#poll');
        }
        $st = $this->daily_poll->state($this->member, $this->member !== NULL ? $this->csrf_token() : '');
        // 투표 직후에는 비회원 쿠키가 이번 응답에서야 생기므로, 결과를 바로 그리도록 내 선택을 채워 넣음
        if ($st['mine'] === '') {
            $st['mine'] = $choice;
            $st['counts'] = $this->daily_poll->counts($st['q']);
            $st['reasons'] = $this->daily_poll->reasons($st['q']);
        }
        $this->json(array('ok' => TRUE, 'message' => $msg, 'html' => $this->load->view('community/_poll', array('poll' => $st), TRUE)));
    }
}
