<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 자동 갱신 진입점
 *  1) 외부 cron(또는 cron-job.org 같은 무료 호출 서비스):  GET /cron/run/all?token=관리자에_표시된_토큰
 *       task: movies | travel | details | shows | show_details | show_rank | feed(블로그 초안) | all(예정 시각이 지난 작업만) | force(영화+여행+공연 모두)
 *  2) 방문자 브라우저:  POST /cron/tick  (페이지 하단 스크립트가 예정 시각 이후 첫 방문에서 호출)
 *  3) 서버 CLI:  php index.php cron run all <token>
 */
class Cron extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        db_guard(TRUE);
        $this->load->library(array('settings', 'updater'));
        $this->output->set_header('X-Robots-Tag: noindex');
        $this->output->set_header('Cache-Control: no-store');
    }

    private function out($data, $status = 200)
    {
        $this->output->set_status_header($status)->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    public function run($task = 'all', $cli_token = '')
    {
        // 로컬(localhost 등)에서는 토큰이 있어도 실행하지 않음 (실서버에서만 동작)
        if ($this->updater->is_local()) return $this->out(array('ok' => FALSE, 'message' => 'disabled on local'), 403);
        $token = $this->input->is_cli_request() ? $cli_token : (string) $this->input->get('token');
        $saved = $this->settings->get('cron_token', '');
        if ($saved === '' || ! hash_equals($saved, $token)) return $this->out(array('ok' => FALSE, 'message' => 'forbidden'), 403);

        if ($task === 'push') return $this->out(array('ok' => TRUE, 'push' => $this->updater->daily_push(TRUE)));   // 수동 발송(테스트): 오늘 아직 못 받은 구독에
        if ($task !== 'all' && $task !== 'force' && ! isset(Updater::TASKS[$task])) return $this->out(array('ok' => FALSE, 'message' => 'unknown task'), 404);

        // 외부 cron(cron-job.org 등)은 응답 제한 시간이 30초 정도라, 상세 정보를 수십 건씩 받는
        // travel·shows 같은 작업은 끝나기 전에 timeout 처리된다. 웹 호출은 '접수' 응답을 먼저 보내
        // 연결을 끊고 작업은 서버에서 계속 진행한다(결과는 관리자 > API 로그). ?wait=1 이면 기존처럼 끝까지 기다린다.
        $background = ! $this->input->is_cli_request() && $this->input->get('wait') !== '1';
        if ($background) $this->respond_early(array('ok' => TRUE, 'accepted' => TRUE, 'task' => $task,
            'message' => '작업을 접수했습니다. 결과는 관리자 > API 로그에서 확인하세요.'));

        $res = array();
        if ($task === 'all') $res = $this->updater->run_due('cron');
        elseif ($task === 'force') { foreach (array('movies', 'travel', 'shows', 'show_rank') as $t) $res[$t] = $this->updater->run($t, 'cron'); }
        else $res[$task] = $this->updater->run($task, 'cron');

        $this->updater->purge_old_data();
        $this->updater->daily_alerts();   // 찜한 일정 알림 (하루 한 번)
        $this->updater->daily_push();     // 웹 푸시 (아침 8시 이후 하루 한 번)
        if (! $background) $this->out(array('ok' => TRUE, 'results' => $res));
    }

    /** 응답을 먼저 보내고 HTTP 연결을 닫는다. 이후 코드는 클라이언트와 무관하게 서버에서 계속 실행된다. */
    private function respond_early($data)
    {
        @ignore_user_abort(TRUE);
        @set_time_limit(600);
        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        while (ob_get_level() > 0) @ob_end_clean();
        if (! headers_sent()) {
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Robots-Tag: noindex');
            header('Cache-Control: no-store');
            header('Content-Encoding: none');            // 서버 gzip 이 응답을 붙잡아 두지 않도록
            header('Content-Length: ' . strlen($body));
            header('Connection: close');
        }
        echo $body;
        @flush();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();         // PHP-FPM
        elseif (function_exists('litespeed_finish_request')) litespeed_finish_request(); // LiteSpeed
    }

    public function tick()
    {
        if (strtoupper($this->input->method()) !== 'POST') return $this->out(array('ok' => FALSE), 405);
        if (! $this->updater->is_due()) return $this->out(array('ok' => TRUE, 'ran' => FALSE));
        $res = $this->updater->run_due('auto');
        $this->updater->purge_old_data();
        $this->updater->daily_alerts();
        $this->out(array('ok' => TRUE, 'ran' => ! empty($res)));
    }
}
