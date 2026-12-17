<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 웹 푸시 알림 (매일 아침 운세). 구독은 브라우저 localStorage 의 내 띠와 함께 저장하고, 로그인과는 무관합니다.
 *   GET  /push/key       공개키 (applicationServerKey)
 *   POST /push/subscribe {endpoint, sign}      구독 저장·내 띠 갱신
 *   POST /push/unsubscribe {endpoint}          구독 삭제
 *   POST /push/message   {endpoint}            서비스 워커가 알림 내용을 받아 감 (푸시에는 본문이 없음)
 * 발송은 Updater::daily_push (cron). 설명은 libraries/Web_push.php.
 */
class Push extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        db_guard(TRUE);
        $this->load->library(array('settings', 'web_push'));
        $this->load->model('push_model');
        $this->output->set_header('Cache-Control: no-store')->set_header('X-Robots-Tag: noindex, nofollow');
    }

    private function json($data, $status = 200)
    {
        $this->output->set_status_header($status)->set_content_type('application/json', 'utf-8')->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /** POST JSON 본문 (최대 2KB) */
    private function body()
    {
        if (strtoupper($this->input->method()) !== 'POST') return NULL;
        $raw = file_get_contents('php://input', FALSE, NULL, 0, 2048);
        $j = json_decode((string) $raw, TRUE);
        return is_array($j) ? $j : NULL;
    }

    private function ep($b)
    {
        $e = is_array($b) && isset($b['endpoint']) ? $b['endpoint'] : '';
        return Web_push::valid_endpoint($e) ? $e : '';
    }

    public function key()
    {
        if (! $this->push_model->ready() || ! $this->web_push->available()) return $this->json(array('ok' => FALSE), 404);
        $k = $this->web_push->public_key();
        return $k === '' ? $this->json(array('ok' => FALSE), 404) : $this->json(array('ok' => TRUE, 'key' => $k));
    }

    public function subscribe()
    {
        $b = $this->body();
        if ($b === NULL) return $this->json(array('ok' => FALSE), 405);
        if (! $this->push_model->ready()) return $this->json(array('ok' => FALSE), 404);
        $e = $this->ep($b);
        if ($e === '') return $this->json(array('ok' => FALSE, 'message' => 'bad endpoint'), 400);
        $this->load->library('fortune_daily');
        $sign = isset($b['sign']) && in_array($b['sign'], Fortune_daily::SLUGS, TRUE) ? $b['sign'] : '';
        return $this->push_model->add($e, $sign) ? $this->json(array('ok' => TRUE)) : $this->json(array('ok' => FALSE), 503);
    }

    public function unsubscribe()
    {
        $b = $this->body();
        if ($b === NULL) return $this->json(array('ok' => FALSE), 405);
        $e = $this->ep($b);
        if ($e !== '' && $this->push_model->ready()) $this->push_model->remove($e);
        return $this->json(array('ok' => TRUE));
    }

    /** 알림에 보여 줄 제목·본문·이동 주소. 구독을 모르면(삭제됨 등) 일반 문구 */
    public function message()
    {
        $b = $this->body();
        if ($b === NULL) return $this->json(array('ok' => FALSE), 405);
        $sub = ($e = $this->ep($b)) !== '' && $this->push_model->ready() ? $this->push_model->find($e) : NULL;
        $this->load->library('fortune_daily');
        return $this->json(array('ok' => TRUE) + self::compose($sub ? $sub['sign'] : '', $this->db));
    }

    /** 알림 내용 만들기: 금요일에는 이번 주말 행사, 그 밖에는 내 띠(없으면 일진) 오늘의 운세 */
    public static function compose($sign, $db)
    {
        $d = Fortune_daily::kst_today();
        $site = rtrim(site_url(), '/');
        if ((int) gmdate('w', gmmktime(0, 0, 0, $d['m'], $d['d'], $d['y'])) === 5) {   // 금요일
            $CI =& get_instance();
            $CI->load->library('mood_picks'); $CI->load->model('place_model');
            list($from, $to) = Mood_picks::window(today_ymd());
            $n = $CI->place_model->count_between($from, $to);
            if ($n > 0) return array('title' => '🎪 이번 주말 어디 가지?', 'body' => md_label($from) . ' ~ ' . md_label($to) . ' 전국 행사 ' . $n . '개를 모아 뒀어요.', 'url' => '/travel/weekend');
        }
        $i = $sign !== '' ? array_search($sign, Fortune_daily::SLUGS, TRUE) : FALSE;
        if ($i !== FALSE) {
            $z = Fortune_daily::zodiac_daily($d)[$i];
            return array('title' => '🔮 오늘의 ' . $z['name'] . ' 운세 ' . $z['score'] . '점', 'body' => $z['text'], 'url' => '/today/' . $sign);
        }
        $t = Fortune_daily::day_pillar($d);
        return array('title' => '🔮 오늘의 운세가 도착했어요', 'body' => '오늘의 일진은 ' . $t['name'] . '일이에요. 내 띠 운세를 확인해 보세요.', 'url' => '/today');
    }
}
