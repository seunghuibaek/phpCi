<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 방문 기록. 개인정보 보호를 위해 IP 원문은 저장하지 않고,
 * (IP + User-Agent + 날짜 + 사이트 고유 값)의 해시만 저장합니다. 날짜가 바뀌면 해시도 바뀌어 장기 추적이 불가능합니다.
 */
class Visit_logger
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    private function section($path)
    {
        $first = explode('/', trim($path, '/'))[0];
        if ($first === '') return 'home';
        return in_array($first, array('today', 'week', 'saju', 'tarot', 'movies', 'travel', 'show', 'community', 'diary', 'blog', 'stories', 'about', 'privacy'), TRUE) ? $first : 'etc';
    }

    public function is_bot($ua)
    {
        if ($ua === '') return TRUE;
        // 네이버·다음 앱 안의 브라우저(NAVER(inapp; …), DaumApps)는 사람이므로 봇 검사에서 뺌
        $inapp = (bool) preg_match('/NAVER\(inapp|DaumApps/i', $ua);
        if (preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|mediapartners|lighthouse|pingdom|uptime|monitor|curl|wget|python-requests|go-http|headless|yeti|feedfetcher|preview|scrapy|httpclient|java\//i', $ua)) return TRUE;
        if (! $inapp && preg_match('/daum|naver/i', $ua)) return TRUE;
        // 이름에 bot 이 없는 수집기·검사 도구·AI 수집기·SEO 도구·라이브러리 기본 UA
        if (preg_match('/semrush|ahrefs|mj12|dotbot|petalbot|bytespider|amazonaws|gptbot|claude|anthropic|perplexity|ccbot|applebot|dataforseo|serpstat|zoominfo|censys|zgrab|masscan|nmap|nikto|sqlmap|nuclei|expanse|netcraft|researchscan|libwww|lwp-|okhttp|axios|node-fetch|undici|aiohttp|httpx|reqwest|guzzle|apache-http|jakarta|postman|insomnia|phantomjs|playwright|puppeteer|selenium|webdriver|gtmetrix|pagespeed|chrome-lighthouse|statuscake|site24x7|datadog|newrelic|uptimerobot|checkly|validator|scanner|fetcher|archive\.org|wayback|ia_archiver|feedly|inoreader|rss|kakaotalk-scrap|kakaostory|facebot|twitterbot|linkedinbot|slackbot|telegrambot|whatsapp|discord|skypeuri|pinterest|google-|googleother|adsbot|apis-google|storebot|duplex|read-aloud|headlesschrome|electron\/|go-resty|colly|hackney|mechanize|winhttp/i', $ua)) return TRUE;
        // 너무 짧거나 브라우저 모양(Mozilla/ 또는 Opera/)이 아닌 UA 는 사람 브라우저가 아님
        if (strlen($ua) < 20 || ! preg_match('/^(Mozilla|Opera)\//', $ua)) return TRUE;
        return FALSE;
    }

    /** 사람이 열 일이 없는 주소(워드프레스·설정 파일 탐색, 서비스 워커 등): UA 가 브라우저여도 봇으로 집계 */
    public function is_probe_path($path)
    {
        return (bool) preg_match('#^/(wp-(?:admin|includes|content|json|login|[a-z0-9_-]+\.php)|wordpress|xmlrpc|\.|cgi-bin|phpmyadmin|pma|administrator|vendor/|server-status|boaform|actuator|owa/|ecp/|serviceworker\.js|sw\.js|service-worker\.js|firebase-messaging-sw\.js|ads\.txt\.|config\.|backup|database\.|db\.)#i', $path)
            || (bool) preg_match('#\.(php\d?|asp|aspx|jsp|cgi|env|sql|bak|zip|tar|gz|ini|yml|yaml|git)$#i', $path);
    }

    private function device($ua)
    {
        if (preg_match('/ipad|tablet|(android(?!.*mobile))/i', $ua)) return 'tablet';
        if (preg_match('/mobile|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua)) return 'mobile';
        return 'desktop';
    }

    private $last_id = NULL;

    /** 방금 기록한 방문에 글 번호를 붙임 (글별 조회수 집계용) */
    public function attach_post($post_id)
    {
        if (! $this->last_id) return;
        $this->CI->db->query('UPDATE visits SET post_id = ? WHERE id = ?', array((int) $post_id, $this->last_id));
        if ($this->confirm_since() === '') $this->count_view($this->last_id, FALSE);   // 화면 열림 확인을 안 쓰면 여기서 바로 셈
    }

    /**
     * 글 조회수 올리기: 사람 방문만, 같은 방문자는 글마다 하루 한 번. (운영자 브라우저는 방문 기록 자체가 없어 세지 않음)
     * $confirmed: 화면 열림이 확인된 방문끼리 중복을 따질지 (아니면 먼저 기록된 방문과 비교)
     */
    private function count_view($visit_id, $confirmed)
    {
        $dup = $confirmed ? 'd.id <> v.id AND d.confirmed = 1' : 'd.id < v.id';
        $this->CI->db->query('UPDATE posts p JOIN visits v ON v.post_id = p.id AND v.id = ? AND v.is_bot = 0 SET p.views = p.views + 1
            WHERE NOT EXISTS (SELECT 1 FROM visits d WHERE d.visit_date = v.visit_date AND d.visitor_hash = v.visitor_hash AND d.post_id = v.post_id AND ' . $dup . ')', array($visit_id));
    }

    /** 운영자 브라우저 표시 쿠키: 관리자로 로그인한 적이 있으면 방문을 세지 않음 (Manager_Controller 가 심음) */
    const SKIP_COOKIE = 'bs_nocount';

    private function salt()
    {
        $local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
        return isset($local['encryption_key']) ? $local['encryption_key'] : 'salt';
    }

    /** '화면 열림 확인'을 쓰는지: sql/migrate_visit_confirm.sql 을 실행하면 적용일이 설정에 생김 */
    public function confirm_since()
    {
        return (string) $this->CI->settings->get('visit_confirm_since', '');
    }

    private function sign($id)
    {
        return substr(hash_hmac('sha256', 'visit|' . $id, $this->salt()), 0, 20);
    }

    /** 이번 방문의 확인용 값 (푸터 스크립트가 seen 으로 돌려보냄). 확인할 것이 없으면 '' */
    public function token()
    {
        if (! $this->last_id || $this->confirm_since() === '') return '';
        return $this->last_id . '.' . $this->sign($this->last_id);
    }

    /** 브라우저에서 화면이 열렸다는 신호를 받은 방문을 확인 처리 (어제·오늘 기록만) */
    public function confirm($token)
    {
        if ($this->confirm_since() === '' || ! preg_match('/^([0-9]{1,20})\.([0-9a-f]{20})$/', (string) $token, $m)) return FALSE;
        if (! hash_equals($this->sign($m[1]), $m[2])) return FALSE;
        $this->CI->db->query('UPDATE visits SET confirmed = 1 WHERE id = ? AND confirmed = 0 AND visit_date >= ?', array($m[1], date('Y-m-d', strtotime('-1 day'))));
        if ($this->CI->db->affected_rows() > 0) $this->count_view($m[1], TRUE);   // 같은 신호가 다시 와도 한 번만
        return TRUE;
    }

    /** 없는 페이지(404)는 방문에서 뺌. 봇 기록은 봇 요청 수에 쓰므로 남김 */
    public function discard()
    {
        if ($this->last_id) $this->CI->db->query('DELETE FROM visits WHERE id = ? AND is_bot = 0', array($this->last_id));
        $this->last_id = NULL;
    }

    public function log($post_id = NULL)
    {
        if ($this->CI->input->is_cli_request()) return;
        if (strtoupper($this->CI->input->method()) !== 'GET') return;
        if ($this->CI->input->is_ajax_request()) return;
        if ((string) $this->CI->input->cookie(self::SKIP_COOKIE) !== '') return;

        $path = '/' . trim($this->CI->uri->uri_string(), '/');
        if (strpos($path, '/_manager') === 0 || strpos($path, '/cron') === 0) return;
        $path = mb_substr($path, 0, 191);

        $ua = (string) $this->CI->input->server('HTTP_USER_AGENT');
        $ip = (string) $this->CI->input->ip_address();
        $hash = md5($ip . '|' . $ua . '|' . date('Y-m-d') . '|' . $this->salt());

        $ref = '';
        $refHost = parse_url((string) $this->CI->input->server('HTTP_REFERER'), PHP_URL_HOST);
        $myHost = parse_url(base_url(), PHP_URL_HOST);
        if ($refHost && strcasecmp($refHost, $myHost) !== 0) $ref = mb_substr(strtolower(preg_replace('/^www\./i', '', $refHost)), 0, 100);

        $this->CI->db->insert('visits', array(
            'visit_date' => date('Y-m-d'), 'visited_at' => date('Y-m-d H:i:s'), 'visitor_hash' => $hash,
            'path' => $path, 'section' => $this->section($path), 'post_id' => $post_id,
            'referrer_host' => $ref, 'device' => $this->device($ua), 'is_bot' => ($this->is_bot($ua) || $this->is_probe_path($path)) ? 1 : 0,
        ));
        $this->last_id = $this->CI->db->insert_id();
    }
}
