<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 웹 푸시 (VAPID, 본문 없는 신호 방식)
 *
 * 본문을 암호화해 보내려면 구독마다 ECDH·HKDF·AES-GCM 이 필요하지만, 이 사이트는 알림 내용을 서버에서 매번 새로 만들 수 있어서
 * 푸시에는 본문을 싣지 않습니다. 브라우저의 서비스 워커가 신호를 받으면 POST /push/message 로 내용을 받아 알림을 띄웁니다.
 * 필요한 것은 PHP openssl·curl 확장뿐입니다(외부 라이브러리 없음).
 *
 * VAPID 키 쌍(P-256)은 처음 필요할 때 만들어 settings 의 vapid_private(PEM)·vapid_public 에 저장합니다.
 * 키를 바꾸면 기존 구독은 모두 쓸 수 없게 되므로(브라우저가 다시 구독해야 함) 함부로 지우지 마세요.
 */
class Web_push
{
    /** 허용하는 푸시 서비스 주소 (서버가 이 주소로 요청을 보내므로 아무 주소나 받으면 안 됨) */
    const ENDPOINT_RE = '#^https://(fcm\.googleapis\.com/fcm/send/|fcm\.googleapis\.com/wp/|updates\.push\.services\.mozilla\.com/|[a-z0-9.-]+\.push\.apple\.com/|web\.push\.apple\.com/|[a-z0-9.-]+\.notify\.windows\.com/)[\x21-\x7e]+$#i';

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public static function valid_endpoint($url)
    {
        return is_string($url) && strlen($url) <= 600 && (bool) preg_match(self::ENDPOINT_RE, $url);
    }

    public static function b64u($bin) { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }

    public function available() { return function_exists('openssl_pkey_new') && function_exists('curl_init'); }

    /** 키 쌍 준비 (없으면 생성). 반환: 공개키(브라우저 applicationServerKey 용, base64url) 또는 실패 시 '' */
    public function public_key()
    {
        $pub = $this->CI->settings->get('vapid_public', '');
        if ($pub !== '' && $this->CI->settings->get('vapid_private', '') !== '') return $pub;
        if (! $this->available()) return '';
        $opt = array('curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC);
        $k = @openssl_pkey_new($opt);
        if (! $k) {   // openssl.cnf 를 못 찾는 환경(윈도우 PHP 등): 빈 설정 파일을 만들어 지정해 다시 시도
            $cnf = APPPATH . 'cache/openssl_min.cnf';
            if (! is_file($cnf)) @file_put_contents($cnf, "[req]\ndefault_bits=2048\ndistinguished_name=dn\n[dn]\n");
            $opt['config'] = $cnf;
            $k = @openssl_pkey_new($opt);
        }
        if (! $k) return '';
        if (! @openssl_pkey_export($k, $pem, NULL, isset($opt['config']) ? array('config' => $opt['config']) : NULL)) return '';
        $d = openssl_pkey_get_details($k);
        if (empty($d['ec']['x']) || empty($d['ec']['y'])) return '';
        $pub = self::b64u("\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT));
        $this->CI->settings->set('vapid_private', $pem);
        $this->CI->settings->set('vapid_public', $pub);
        return $pub;
    }

    /** VAPID JWT (ES256). $aud = 푸시 서비스 origin */
    public function jwt($aud)
    {
        $head = self::b64u(json_encode(array('typ' => 'JWT', 'alg' => 'ES256')));
        $claims = self::b64u(json_encode(array('aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => rtrim(site_url(), '/'))));
        $pem = $this->CI->settings->get('vapid_private', '');
        if ($pem === '' || ! openssl_sign($head . '.' . $claims, $der, $pem, OPENSSL_ALGO_SHA256)) return '';
        return $head . '.' . $claims . '.' . self::b64u(self::der_to_raw($der));
    }

    /** ECDSA DER 서명 → JOSE 의 r||s (각 32바이트) */
    public static function der_to_raw($der)
    {
        $o = 3;   // 30 LL 02
        if (ord($der[1]) & 0x80) $o++;
        $rl = ord($der[$o]); $r = substr($der, $o + 1, $rl);
        $o += 1 + $rl + 1;   // 02 SL
        $sl = ord($der[$o]); $s = substr($der, $o + 1, $sl);
        $fix = function ($x) { $x = ltrim($x, "\0"); return str_pad($x, 32, "\0", STR_PAD_LEFT); };
        return $fix($r) . $fix($s);
    }

    /**
     * 구독 여러 개에 신호 보내기 (동시 $conc 개). $subs: array(array('id'=>..,'endpoint'=>..)).
     * 반환: id => HTTP 상태(0 = 연결 실패). 201 정상, 404·410 은 만료된 구독.
     */
    public function send_many(array $subs, $conc = 20, $ttl = 43200)
    {
        $out = array();
        if (! $subs || $this->public_key() === '') return $out;
        $pub = $this->CI->settings->get('vapid_public', '');
        $jwts = array();
        foreach (array_chunk($subs, $conc) as $chunk) {
            $mh = curl_multi_init(); $hs = array();
            foreach ($chunk as $s) {
                $p = parse_url($s['endpoint']);
                $aud = $p['scheme'] . '://' . $p['host'];
                if (! isset($jwts[$aud])) $jwts[$aud] = $this->jwt($aud);
                $ch = curl_init($s['endpoint']);
                curl_setopt_array($ch, array(CURLOPT_POST => TRUE, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_HTTPHEADER => array('Authorization: vapid t=' . $jwts[$aud] . ', k=' . $pub, 'TTL: ' . (int) $ttl, 'Urgency: normal', 'Content-Length: 0')));
                curl_multi_add_handle($mh, $ch);
                $hs[$s['id']] = $ch;
            }
            do { $st = curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 1.0); } while ($running && $st === CURLM_OK);
            foreach ($hs as $id => $ch) {
                $out[$id] = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
            }
            curl_multi_close($mh);
        }
        return $out;
    }
}
