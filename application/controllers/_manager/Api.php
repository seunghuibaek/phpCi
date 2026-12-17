<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** 영화 순위 / 축제 정보 API 수동 호출 + 자동 갱신 설정 */
class Api extends Manager_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('updater');
        require_once APPPATH . 'libraries/Video_digest.php';   // 영상 분야 기본값·설정 해석만 씀 (생성자 실행 없이)
        $this->load->model(array('log_model', 'movie_model', 'place_model', 'show_model', 'exhibit_model', 'push_model'));
    }

    public function index()
    {
        $s = $this->settings;
        $this->render('_manager/api', array(
            'logs' => $this->log_model->recent(30),
            'movie' => $this->movie_model->counts(), 'place' => $this->place_model->counts(), 'show' => $this->show_model->counts(),
            'last_ok' => array('movies' => $s->get('last_ok_movies', ''), 'travel' => $s->get('last_ok_travel', ''), 'details' => $s->get('last_ok_details', ''), 'shows' => $s->get('last_ok_shows', ''), 'show_rank' => $s->get('last_ok_show_rank', ''), 'weather' => $s->get('last_ok_weather', '')),
            'exhibit' => $this->exhibit_model->counts(), 'exhibit_ready' => $this->exhibit_model->ready(), 'exhibit_ok' => $s->get('last_ok_exhibits', ''),
            'weather_ready' => $this->db->table_exists('weather_cache'),
            'auto' => $s->get('auto_update', '1') === '1', 'movies_hour' => (int) $s->get('movies_hour', '6'), 'travel_hour' => (int) $s->get('travel_hour', '6'), 'shows_hour' => (int) $s->get('shows_hour', '6'), 'shows_details_per_run' => (int) $s->get('shows_details_per_run', '40'),
            'details_per_run' => (int) $s->get('travel_details_per_run', '40'),
            'has_key' => array('movies' => $s->api_key('KOBIS_KEY') !== '', 'travel' => $s->api_key('DATA_GO_KR_KEY') !== '', 'kmdb' => $s->api_key('KMDB_KEY') !== '', 'shows' => $s->api_key('KOPIS_KEY') !== '', 'youtube' => $s->api_key('YOUTUBE_KEY') !== ''),
            'feed' => array('auto' => $s->get('feed_auto', '1') === '1', 'hour' => (int) $s->get('feed_hour', '6'), 'keywords' => $s->get('feed_yt_keywords', '과학 상식,세계 여행,역사 이야기,요리 레시피'),
                'yt_count' => (int) $s->get('feed_yt_count', '4'), 'heritage_count' => (int) $s->get('feed_heritage_count', '2'), 'yt_topics' => $s->get('yt_topics', Video_digest::DEFAULT_TOPICS), 'last_ok' => $s->get('last_ok_feed', ''),
                'drafts' => (int) $this->db->query("SELECT COUNT(*) n FROM posts WHERE status = 'draft' AND (slug LIKE 'yt-%' OR slug LIKE 'heritage-%')")->row()->n),
            'cron_url' => site_url('cron/run/all') . '?token=' . $s->get('cron_token', '(설정 저장 시 생성)'),
            'push_url' => site_url('cron/run/push') . '?token=' . $s->get('cron_token', '(설정 저장 시 생성)'),
            'push' => array('ready' => $this->push_model->ready(), 'subs' => $this->push_model->ready() ? $this->push_model->count() : 0, 'last_ok' => $s->get('last_ok_push', '')),
            'lock' => $s->get('lock_until', ''),
        ), 'API 갱신');
    }

    /** 수동 실행 (Ajax). task: movies | travel | details */
    public function run()
    {
        if ($this->input->method() !== 'post') redirect('_manager/api');
        $task = (string) $this->input->post('task');
        $opts = array('force' => $this->input->post('force') === '1');
        if ($this->input->post('details')) $opts['details'] = max(1, min(200, (int) $this->input->post('details')));
        $res = $this->updater->run($task, 'manual', $opts);
        $this->json($res);
    }

    public function save_auto()
    {
        if ($this->input->method() !== 'post') redirect('_manager/api');
        $s = $this->settings;
        $s->set('auto_update', $this->input->post('auto_update') === '1' ? '1' : '0');
        $s->set('movies_hour', (string) max(0, min(23, (int) $this->input->post('movies_hour'))));
        $s->set('travel_hour', (string) max(0, min(23, (int) $this->input->post('travel_hour'))));
        $s->set('shows_hour', (string) max(0, min(23, (int) $this->input->post('shows_hour'))));
        $s->set('shows_details_per_run', (string) max(0, min(200, (int) $this->input->post('shows_details_per_run'))));
        $s->set('travel_details_per_run', (string) max(0, min(200, (int) $this->input->post('details_per_run'))));
        $s->set('feed_auto', $this->input->post('feed_auto') === '1' ? '1' : '0');
        $s->set('feed_hour', (string) max(0, min(23, (int) $this->input->post('feed_hour'))));
        $s->set('feed_heritage_count', (string) max(0, min(5, (int) $this->input->post('feed_heritage_count'))));
        $topics = Video_digest::parse_topics((string) $this->input->post('yt_topics'));
        $s->set('yt_topics', implode("
", array_map(function ($n, $qs) { return $n . ': ' . implode(', ', $qs); }, array_keys($topics), $topics)));
        if ($s->get('cron_token', '') === '' || $this->input->post('regen_token') === '1') $s->set('cron_token', bin2hex(random_bytes(20)));
        $this->flash_ok('자동 갱신 설정을 저장했습니다.');
        redirect('_manager/api');
    }

    /** 멈춘 잠금 해제 */
    public function unlock()
    {
        if ($this->input->method() === 'post') { $this->db->query("UPDATE settings SET svalue = '' WHERE skey = 'lock_until'"); $this->flash_ok('잠금을 해제했습니다.'); }
        redirect('_manager/api');
    }
}
