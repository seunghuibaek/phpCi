<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * API 갱신 실행기: 수동(관리자 버튼) / 자동(방문자 접속 시 비동기 호출) / cron(외부 호출) 공통.
 *  - 실행 기록은 api_logs 에 남기고, 마지막 성공/시도 시각은 settings 에 둡니다.
 *  - 동시에 두 번 돌지 않도록 settings 의 lock 값을 DB 에서 원자적으로 선점합니다.
 *
 * ivyro 같은 웹호스팅은 cron 을 못 쓰는 경우가 있어서, 자동 갱신은
 *   (1) 외부 cron 이 /cron/run/all?token=... 을 호출하거나
 *   (2) 방문자가 사이트를 열 때 페이지 하단 스크립트가 /cron/tick 을 호출하는 방식
 * 둘 다 지원합니다.
 */
class Updater
{
    const TASKS = array('movies' => '영화 박스오피스', 'travel' => '축제·관광지', 'details' => '축제 상세 설명 채우기',
        'shows' => '공연(KOPIS)', 'show_details' => '공연 상세 채우기', 'show_rank' => '공연 예매 순위', 'feed' => '매거진 읽을거리 수집', 'weather' => '축제 날씨(기상청)', 'digest' => '매거진 정기 글', 'wellness' => '웰니스 여행(관광공사)', 'exhibits' => '전시(문화포털)');
    const LOCK_SECONDS = 600;
    const RETRY_MINUTES = 30;

    private $CI;
    private $due = NULL;
    private $running = NULL;   // 지금 이 요청에서 잠금을 잡고 실행 중인 작업 (task, started, t0)

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('settings');
    }

    private function scheduled_time($task)
    {
        $hour = (int) $this->CI->settings->get(($task === 'show_rank' ? 'shows' : (in_array($task, array('weather', 'digest', 'wellness'), TRUE) ? 'travel' : ($task === 'exhibits' ? 'shows' : $task))) . '_hour', '6');   // 예매 순위는 공연, 날씨는 여행과 같은 시각대
        $hour = max(0, min(23, $hour));
        $min = $task === 'travel' ? 10 : ($task === 'shows' ? 20 : ($task === 'show_rank' ? 30 : ($task === 'feed' ? 40 : ($task === 'weather' ? 50 : ($task === 'digest' ? 55 : ($task === 'wellness' ? 15 : ($task === 'exhibits' ? 35 : 0)))))));   // 영화 06:00, 여행 06:10, 공연 06:20, 예매 순위 06:30, 읽을거리 06:40, 날씨 06:50, 정기 글 06:55 (날씨·박스오피스를 받은 뒤)
        return strtotime(date('Y-m-d') . sprintf(' %02d:%02d:00', $hour, $min));
    }

    /** 오늘 예정 시각이 지났는데 아직 성공한 갱신이 없는 작업 목록 */
    public function due_tasks()
    {
        $s = $this->CI->settings;
        if ($s->get('auto_update', '1') !== '1') return array();
        $out = array();
        foreach (array('movies', 'travel', 'shows', 'show_rank', 'show_details', 'feed', 'weather', 'digest', 'wellness', 'exhibits') as $t) {
            if ($t === 'feed' && $s->get('feed_auto', '1') !== '1') continue;   // 읽을거리 수집은 기본 켜짐, 관리자 > API 갱신에서 끌 수 있음
            $sched = $this->scheduled_time($t);
            if (time() < $sched) continue;
            $ok = $s->get('last_ok_' . $t, '');
            if ($t === 'wellness') {   // 웰니스 장소는 자주 바뀌지 않아 7일마다 (예정 시각 06:15 이후)
                if ($ok !== '' && strtotime($ok) > time() - 7 * 86400) continue;
                if (! $this->CI->db->table_exists('place_themes')) continue;   // sql/migrate_travel_guide.sql 실행 전
            } elseif ($t === 'exhibits') {   // 전시는 매일 (공연 목록 뒤 06:35), 상세는 한 번에 못 받으면 3시간마다 이어 받음
                if (! $this->CI->db->table_exists('exhibits')) continue;   // sql/migrate_exhibits.sql 실행 전
                $left = (int) $this->CI->db->query('SELECT COUNT(*) c FROM exhibits WHERE detail_at IS NULL AND end_dt >= ?', array(date('Ymd')))->row()->c;
                if ($ok !== '' && strtotime($ok) >= $sched && ! ($left > 0 && strtotime($ok) < time() - 3 * 3600)) continue;
            } elseif ($t === 'weather') {   // 날씨는 3시간마다 (예보가 하루 여러 번 바뀌고, 한 번에 다 못 받은 곳을 이어 받음)
                if ($ok !== '' && strtotime($ok) > time() - 3 * 3600) continue;
            } elseif ($t === 'show_details') {   // 공연 상세 이어 받기: 오늘 공연 목록을 받은 뒤 4시간마다 (상세 미수집 공연을 시작이 가까운 순으로, 1회 건수는 관리자 설정)
                $shows_ok = $s->get('last_ok_shows', '');
                if ($shows_ok === '' || strtotime($shows_ok) < $this->scheduled_time('shows')) continue;   // 오늘 목록 갱신 전
                if ($ok !== '' && strtotime($ok) > time() - 4 * 3600) continue;
            } elseif ($ok !== '' && strtotime($ok) >= $sched) continue;
            $try = $s->get('last_try_' . ($t === 'show_details' ? 'shows' : $t), '');   // 상세 채우기는 실행할 때 공연(shows) 시도 시각에 기록됨 (run 참고)
            if ($try !== '' && strtotime($try) > time() - self::RETRY_MINUTES * 60) continue;
            // 필수 키가 없으면 시도하지 않음
            if ($t === 'movies' && $s->api_key('KOBIS_KEY') === '') continue;
            if (in_array($t, array('travel', 'weather', 'wellness', 'exhibits'), TRUE) && $s->api_key('DATA_GO_KR_KEY') === '') continue;
            if ($t === 'weather' && ! $this->CI->db->table_exists('weather_cache')) continue;   // sql/migrate_weather.sql 실행 전
            if (in_array($t, array('shows', 'show_rank', 'show_details'), TRUE) && $s->api_key('KOPIS_KEY') === '') continue;
            $out[] = $t;
        }
        return $out;
    }

    /** 로컬 개발 환경인지 (localhost / 127.0.0.1 / ::1 / *.local / *.test). 토큰 cron(/cron/run)도 로컬에서는 막힘, 관리자 수동 버튼은 영향 없음 */
    public function is_local()
    {
        $h = strtolower(preg_replace('/:\d+$/', '', (string) (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '')));
        $h = trim($h, '[]');
        return $h === 'localhost' || $h === '127.0.0.1' || $h === '::1' || substr($h, -6) === '.local' || substr($h, -5) === '.test';
    }

    /** 페이지 하단에 갱신 호출 스크립트를 넣을지 (가벼운 판단: settings 만 사용) */
    public function is_due()
    {
        if ($this->is_local()) return FALSE; // 로컬(SSL 없음)에서는 방문자 자동 갱신을 하지 않음
        if ($this->due === NULL) {
            $lock = $this->CI->settings->get('lock_until', '');
            $this->due = ($lock === '' || strtotime($lock) < time()) && count($this->due_tasks()) > 0;
        }
        return $this->due;
    }

    private function acquire_lock()
    {
        $this->CI->settings->all();
        $now = date('Y-m-d H:i:s');
        $until = date('Y-m-d H:i:s', time() + self::LOCK_SECONDS);
        $db = $this->CI->db;
        // 키가 없으면 만들고, 있으면 만료된 경우에만 선점
        $db->query("INSERT IGNORE INTO settings (skey, svalue, updated_at) VALUES ('lock_until', '', ?)", array($now));
        $db->query("UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = 'lock_until' AND (svalue = '' OR svalue < ?)", array($until, $now, $now));
        return $db->affected_rows() === 1;
    }

    private function release_lock()
    {
        $this->CI->db->query("UPDATE settings SET svalue = '' WHERE skey = 'lock_until'");
        $this->running = NULL;
    }

    /** register_shutdown_function 용: 작업이 끝나기 전에 PHP 가 멈췄으면 잠금을 풀고 API 로그에 '중단됨'을 남김 */
    public function shutdown_cleanup()
    {
        if ($this->running === NULL) return;
        $r = $this->running; $this->running = NULL;
        $err = error_get_last();
        if ($err && ! in_array($err['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), TRUE)) $err = NULL;   // 경고·알림은 원인이 아님
        $why = ($err && stripos($err['message'], 'Maximum execution time') !== FALSE) ? '호스팅 실행 시간 제한으로 중단됨' : '작업이 끝나기 전에 중단됨' . ($err ? ' (' . mb_substr($err['message'], 0, 150) . ')' : '');
        try {
            $this->CI->db->query("UPDATE settings SET svalue = '' WHERE skey = 'lock_until'");
            $this->CI->db->insert('api_logs', array('task' => $r['task'], 'trigger_type' => $r['trigger'], 'status' => 'fail',
                'message' => $why . ' - 잠금은 자동으로 풀었어요. 다시 실행하면 이어서 받아요.', 'items' => 0,
                'started_at' => $r['started'], 'duration_ms' => (int) round((microtime(TRUE) - $r['t0']) * 1000)));
        } catch (Throwable $e) { /* 종료 중이라 DB 를 못 쓰면 잠금은 10분 뒤 저절로 풀림 */ }
    }

    /**
     * 작업 한 개 실행. 실패해도 예외를 던지지 않고 결과 배열로 돌려줍니다.
     * @return array ok, message, items
     */
    public function run($task, $trigger = 'manual', $opts = array())
    {
        if (! isset(self::TASKS[$task])) return array('ok' => FALSE, 'message' => '알 수 없는 작업입니다.', 'items' => 0);
        if (! $this->acquire_lock()) return array('ok' => FALSE, 'message' => '다른 갱신 작업이 실행 중입니다. 잠시 후 다시 시도하세요.', 'items' => 0);
        // 호스팅 실행 시간 제한 등으로 PHP 가 강제 종료돼도 잠금이 10분 동안 남지 않도록, 종료 때 정리 (정상 종료면 아무것도 안 함)
        $this->running = array('task' => $task, 'trigger' => $trigger, 'started' => date('Y-m-d H:i:s'), 't0' => microtime(TRUE));
        register_shutdown_function(array($this, 'shutdown_cleanup'));

        @set_time_limit(180);
        @ignore_user_abort(TRUE);
        $t0 = microtime(TRUE);
        $started = date('Y-m-d H:i:s');
        $s = $this->CI->settings;
        $s->set('last_try_' . ($task === 'details' ? 'travel' : ($task === 'show_details' ? 'shows' : $task)), $started);

        try {
            if ($task === 'exhibits') {
                $this->CI->load->library('exhibit_api');
                $r = $this->CI->exhibit_api->run();
            } elseif ($task === 'wellness') {
                $this->CI->load->library('wellness_api');
                $r = $this->CI->wellness_api->run();
            } elseif ($task === 'digest') {
                $this->CI->load->library('content_digest');
                $r = $this->CI->content_digest->run();
            } elseif ($task === 'weather') {
                $this->CI->load->library('weather_kma');
                $r = $this->CI->weather_kma->run();
            } elseif ($task === 'feed') {
                $this->CI->load->library('content_feed');
                $r = $this->CI->content_feed->run();
            } elseif ($task === 'movies') {
                $this->CI->load->library('movie_api');
                $r = $this->CI->movie_api->run( ! empty($opts['force']));
            } elseif ($task === 'show_rank') {
                $this->CI->load->library('kopis_api');
                $r = $this->CI->kopis_api->run_rank();
            } elseif ($task === 'shows' || $task === 'show_details') {
                $this->CI->load->library('kopis_api');
                $per = ! empty($opts['details']) ? (int) $opts['details'] : (int) $s->get('shows_details_per_run', '40');
                $r = $task === 'show_details' ? $this->CI->kopis_api->run_details(max(1, $per)) : $this->CI->kopis_api->run(max(0, $per));
            } else {
                $this->CI->load->library('tour_api');
                $per = ! empty($opts['details']) ? (int) $opts['details'] : (int) $s->get('travel_details_per_run', '40');
                $r = $task === 'details' ? $this->CI->tour_api->run_details(max(1, $per)) : $this->CI->tour_api->run(max(0, $per));
            }
            $res = array('ok' => TRUE, 'message' => $r['message'], 'items' => $r['items']);
            $s->set('last_ok_' . $task, date('Y-m-d H:i:s'));   // details / show_details 도 각자 키로 기록
        } catch (Exception $e) {
            $res = array('ok' => FALSE, 'message' => $e->getMessage(), 'items' => 0);
        }
        $this->CI->db->reconnect();   // 오래 걸린 작업 뒤 DB 연결이 끊겼으면 다시 연결
        $this->release_lock();

        $this->CI->db->insert('api_logs', array(
            'task' => $task, 'trigger_type' => $trigger, 'status' => $res['ok'] ? 'ok' : 'fail',
            'message' => mb_substr($res['message'], 0, 2000), 'items' => $res['items'],
            'started_at' => $started, 'duration_ms' => (int) round((microtime(TRUE) - $t0) * 1000),
        ));
        return $res;
    }

    /** 예정 시각이 지난 작업을 모두 실행 (자동 갱신용) */
    public function run_due($trigger = 'auto')
    {
        $results = array();
        foreach ($this->due_tasks() as $t) $results[$t] = $this->run($t, $trigger);
        return $results;
    }

    /** 하루 한 번: 찜한 공연·축제 마감·시작 알림 (Save_model::send_alerts). 같은 날 다시 부르면 아무것도 안 함. 반환: 보낸 알림 수 */
    public function daily_alerts()
    {
        $today = date('Y-m-d');
        if ($this->CI->settings->get('saved_alert_day', '') === $today) return 0;
        $this->CI->settings->set('saved_alert_day', $today);
        $this->CI->load->model('save_model');
        try { return $this->CI->save_model->send_alerts(); } catch (Exception $e) { return 0; }
    }

    /**
     * 웹 푸시 매일 발송 (한국 시간 08시 이후 첫 cron 에서 하루 한 번). $force 면 시각·하루 한 번 제한 없이 아직 오늘 못 받은 구독에 보냄.
     * 로컬(localhost)에서는 보내지 않음. 반환: 결과 배열 또는 NULL(건너뜀)
     * 실제로 발송을 시도하면 api_logs 에 'push' 로 남김 (강제 호출은 준비가 안 돼 건너뛴 이유도 남김).
     */
    public function daily_push($force = FALSE)
    {
        if ($this->is_local()) return NULL;
        $today = date('Y-m-d');
        if (! $force && ($this->CI->settings->get('push_day', '') === $today || (int) date('G') < 8)) return NULL;
        $this->CI->load->library('web_push');
        $this->CI->load->model('push_model');
        $started = date('Y-m-d H:i:s');
        $t0 = microtime(TRUE);
        $why = ! $this->CI->push_model->ready() ? 'push_subs 테이블이 없어요 (sql/migrate_push.sql 실행 필요).'
            : (! $this->CI->web_push->available() ? 'PHP openssl·curl 확장이 없어 보낼 수 없어요.' : '');
        if ($why !== '') {
            if ($force) $this->log_push(FALSE, $why, 0, $started, $t0);
            return NULL;
        }
        $this->CI->settings->set('push_day', $today);
        @set_time_limit(300);
        $total = array('ok' => 0, 'gone' => 0, 'fail' => 0);
        $targets = 0;
        for ($round = 0; $round < 10; $round++) {   // 한 번에 2000개씩, 최대 2만 구독
            $subs = $this->CI->push_model->due(2000);
            if (! $subs) break;
            $targets += count($subs);
            $r = $this->CI->push_model->record($this->CI->web_push->send_many($subs));
            foreach ($r as $k => $v) $total[$k] += $v;
            if ($r['ok'] === 0 && $r['gone'] === 0) break;   // 전부 실패하면 무한히 반복하지 않음
        }
        log_message('error', 'web push 발송: ' . json_encode($total));   // 운영 로그에 남겨 확인 (log_threshold=1 은 error 만 기록)
        $success = $targets === 0 || $total['ok'] + $total['gone'] > 0;
        $msg = $targets === 0 ? '보낼 구독이 없어요 (구독이 없거나 오늘 이미 모두 받음).'
            : "대상 {$targets}건 · 성공 {$total['ok']} · 만료 삭제 {$total['gone']} · 실패 {$total['fail']}";
        $this->log_push($success, $msg, $total['ok'], $started, $t0);
        return $total;
    }

    private function log_push($ok, $message, $items, $started, $t0)
    {
        $this->CI->db->reconnect();   // 발송이 오래 걸려 DB 연결이 끊겼으면 다시 연결
        if ($ok) $this->CI->settings->set('last_ok_push', date('Y-m-d H:i:s'));
        $this->CI->db->insert('api_logs', array(
            'task' => 'push', 'trigger_type' => 'cron', 'status' => $ok ? 'ok' : 'fail', 'message' => $message,
            'items' => $items, 'started_at' => $started, 'duration_ms' => (int) round((microtime(TRUE) - $t0) * 1000),
        ));
    }

    /** 오래된 방문 기록, 만료된 로그인 시도 정리 */
    public function purge_old_data()
    {
        $days = max(30, (int) $this->CI->settings->get('visit_retention_days', '180'));
        $db = $this->CI->db;
        // 지우기 전에 날짜별 합계를 남김 (월별·연별 통계, visit_daily 테이블이 있을 때만)
        $this->CI->load->model('stats_model');
        try { $this->CI->stats_model->rollup_daily(); } catch (Exception $e) { /* 통계 합계 실패로 정리를 막지 않음 */ }
        $db->query('DELETE FROM visits WHERE visit_date < ?', array(date('Y-m-d', strtotime("-{$days} days"))));
        $n = $db->affected_rows();
        $db->query('DELETE FROM login_attempts WHERE attempted_at < ?', array(date('Y-m-d H:i:s', strtotime('-2 days'))));
        $db->query('DELETE FROM api_logs WHERE started_at < ?', array(date('Y-m-d H:i:s', strtotime('-180 days'))));
        $this->CI->load->model('daily_model');
        $this->CI->daily_model->purge_old();   // 데일리 체크리스트 기록 (400일 보관)
        $this->CI->load->library('daily_poll');
        $this->CI->daily_poll->purge_old();    // 1일 1투표 (400일 보관)
        return $n;
    }
}
