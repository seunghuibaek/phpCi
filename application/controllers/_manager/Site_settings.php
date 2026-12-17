<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Site_settings extends Manager_Controller
{
    private static $KEYS = array(
        'KOBIS_KEY' => '영화진흥위원회(KOBIS) 인증키 - 박스오피스',
        'DATA_GO_KR_KEY' => '공공데이터포털 인증키 - 한국관광공사 TourAPI(축제·관광지)',
        'KOPIS_KEY' => '공연예술통합전산망(KOPIS) 인증키 - 공연 정보',
        'YOUTUBE_KEY' => 'YouTube Data API v3 키 - 매거진 볼거리 주간 영상 모음(금~일 발행)',
        'KMDB_KEY' => 'KMDb 인증키 - 포스터·줄거리 (선택)',
        'LIBRARY_KEY' => '도서관 정보나루 인증키 - 매거진 책 이야기 (data4library.kr 에서 신청·승인)',
        'NAVER_HUB_ID' => 'NAVER API HUB - Client ID (블로그 검색 위젯. 네이버 클라우드 콘솔 > API HUB > Application 에서 발급)',
        'NAVER_HUB_SECRET' => 'NAVER API HUB - Client Secret',
        'OAUTH_NAVER_ID' => '네이버 로그인 - Client ID',
        'OAUTH_NAVER_SECRET' => '네이버 로그인 - Client Secret',
        'OAUTH_KAKAO_ID' => '카카오 로그인 - REST API 키 (Client ID)',
        'OAUTH_KAKAO_SECRET' => '카카오 로그인 - Client Secret (보안 탭에서 코드 발급·활성화)',
        'OAUTH_KAKAO_ADMIN_KEY' => '카카오 - 대표 어드민 키 (연결 해제 웹훅 인증용, 앱 키 > 어드민 키)',
        'OAUTH_KAKAO_APP_ID' => '카카오 - 앱 ID (선택: 웹훅의 app_id 확인용)',
        'KAKAO_MAP_KEY' => '카카오맵(페이지 안 지도) - JavaScript 키 (지도 전용. 비우면 아래 카카오톡 공유 키를 씀. 카카오맵 사용 설정이 켜진 앱의 JavaScript 키를 넣고, 그 앱의 플랫폼 > Web 에도 사이트 도메인을 등록하세요). 이 키는 극단서울앱에서 가져왔습니다.',
        'KAKAO_JS_KEY' => '카카오톡 공유 - JavaScript 키 (앱 키 > JavaScript 키. 플랫폼 > Web 에 사이트 도메인 등록 필요. 비우면 카카오톡 버튼 숨김)',
        'OAUTH_GOOGLE_ID' => 'Google 로그인 - 클라이언트 ID',
        'OAUTH_GOOGLE_SECRET' => 'Google 로그인 - 클라이언트 보안 비밀',
    );

    public function index()
    {
        $masked = array();
        foreach (self::$KEYS as $k => $label) {
            $v = $this->settings->api_key($k);
            $masked[$k] = array('label' => $label, 'set' => $v !== '', 'hint' => $v !== '' ? str_repeat('•', 8) . substr($v, -4) : '');
        }
        $this->load->library('oauth_client');
        $sns = array();
        foreach (array('naver' => 'https://developers.naver.com/apps/', 'kakao' => 'https://developers.kakao.com/console/app', 'google' => 'https://console.cloud.google.com/apis/credentials') as $k => $console) {
            $sns[$k] = array('label' => $this->oauth_client->label($k), 'redirect' => $this->oauth_client->redirect_uri($k), 'console' => $console, 'on' => $this->oauth_client->enabled($k));
            if ($k === 'kakao') $sns[$k]['webhook'] = site_url('oauth/webhook/kakao');
        }
        $this->render('_manager/settings', array(
            'sns' => $sns, 'https' => (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'),
            'keys' => $masked, 'site_name' => $this->settings->get('site_name', ''), 'adsense' => $this->settings->get('adsense_head', ''), 'ad_infeed' => $this->settings->get('ad_infeed', ''), 'ad_article' => $this->settings->get('ad_article', ''), 'affiliate_act_url' => $this->settings->get('affiliate_act_url', ''),
            'retention' => (int) $this->settings->get('visit_retention_days', '180'),
            'season_mode' => (string) $this->settings->get('season_mode', 'auto'),
            'robots_extra' => (string) $this->settings->get('robots_extra', ''),
        ), '설정');
    }

    public function save()
    {
        if ($this->input->method() !== 'post') redirect('_manager/site_settings');
        $s = $this->settings;
        $name = trim((string) $this->input->post('site_name'));
        if ($name !== '') $s->set('site_name', mb_substr($name, 0, 60));
        $s->set('adsense_head', (string) $this->input->post('adsense_head'));
        $s->set('ad_infeed', (string) $this->input->post('ad_infeed'));
        $s->set('ad_article', (string) $this->input->post('ad_article'));
        foreach (array('affiliate_act_url') as $ak) {   // 제휴 대표 링크(숙소·액티비티): https 주소만
            $aff = trim((string) $this->input->post($ak));
            $s->set($ak, preg_match('#^https://[^\s<>"\']+$#i', $aff) ? mb_substr($aff, 0, 500) : '');
        }
        $sm = (string) $this->input->post('season_mode');
        $s->set('season_mode', ($sm === 'auto' || isset(season_list()[$sm])) ? $sm : 'auto');
        $s->set('visit_retention_days', (string) max(30, min(730, (int) $this->input->post('retention'))));
        // robots.txt 추가 줄: 주석(#…)과 robots 지시어 줄만, 30줄·2,000자까지 (다음 웹마스터도구 인증 등)
        $lines = array(); $bad = 0;
        foreach (preg_split('/\r\n|\r|\n/', (string) $this->input->post('robots_extra')) as $l) {
            $l = trim($l);
            if ($l === '') continue;
            if (preg_match('/^#[^\x00-\x08\x0b-\x1f]*$/u', $l) || preg_match('/^(User-agent|Allow|Disallow|Sitemap|Crawl-delay)\s*:\s*[^\x00-\x1f]*$/i', $l)) $lines[] = mb_substr($l, 0, 300);
            else $bad++;
        }
        $s->set('robots_extra', mb_substr(implode("\n", array_slice($lines, 0, 30)), 0, 2000));
        foreach (array_keys(self::$KEYS) as $k) {
            $v = trim((string) $this->input->post('key_' . $k));
            if ($this->input->post('clear_' . $k) === '1') $s->set('key_' . strtolower($k), '');
            elseif ($v !== '') $s->set('key_' . strtolower($k), preg_replace('/\s+/', '', $v));   // 비워 두면 기존 값 유지
        }
        $this->flash_ok('설정을 저장했습니다.' . ($bad ? ' (robots.txt 추가 줄 중 ' . $bad . '줄은 형식이 맞지 않아 뺐어요. # 으로 시작하는 줄이나 User-agent·Allow·Disallow·Sitemap 줄만 넣을 수 있어요)' : ''));
        redirect('_manager/site_settings');
    }

    public function password()
    {
        if ($this->input->method() !== 'post') redirect('_manager/site_settings');
        $cur = (string) $this->input->post('current'); $new = (string) $this->input->post('new'); $new2 = (string) $this->input->post('new2');
        if (! password_verify($cur, $this->admin['password_hash'])) $this->flash_err('현재 비밀번호가 올바르지 않습니다.');
        elseif ($new !== $new2) $this->flash_err('새 비밀번호 확인이 일치하지 않습니다.');
        elseif (($p = $this->admin_auth->password_problem($new)) !== '') $this->flash_err($p);
        else { $this->admin_auth->set_password($this->admin['id'], $new); $this->flash_ok('비밀번호를 변경했습니다.'); }
        redirect('_manager/site_settings');
    }
}
