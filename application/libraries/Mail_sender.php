<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 문의 메일 답장 발송용 SMTP 클라이언트 (소켓으로 동작, 외부 라이브러리 없음).
 * 접속 정보는 local.php 의 'mail' 항목을 그대로 씁니다 (계정·비밀번호는 받는 메일과 같음).
 *   smtp_host   (기본: host)
 *   smtp_port   (기본: 587)
 *   smtp_secure 'auto'(기본, 서버가 STARTTLS 를 지원하면 사용) / 'tls'(STARTTLS 필수) / 'ssl'(465) / 'none'
 */
class Mail_sender
{
    private $fp = NULL;
    public $error = '';

    /** Mail_inbox::config() 결과에서 SMTP 설정 만들기 */
    public static function config($m)
    {
        if (! is_array($m)) return NULL;
        $sec = isset($m['smtp_secure']) ? strtolower((string) $m['smtp_secure']) : 'auto';
        return array(
            'host' => ! empty($m['smtp_host']) ? (string) $m['smtp_host'] : (string) $m['host'],
            'port' => ! empty($m['smtp_port']) ? (int) $m['smtp_port'] : 587,
            'secure' => in_array($sec, array('auto', 'tls', 'ssl', 'none'), TRUE) ? $sec : 'auto',
            'verify' => isset($m['verify']) ? (bool) $m['verify'] : TRUE,
            'user' => (string) $m['user'],
            'pass' => (string) $m['pass'],
        );
    }

    /**
     * 답장 원문 만들기. 반환: array('raw' => 메일 원문(CRLF), 'message_id' => '<...>')
     * $o: from, from_name, to, subject, body(텍스트), html(선택: 있으면 텍스트+HTML multipart/alternative), in_reply_to, references
     */
    public static function build($o)
    {
        $one = function ($s) { return trim(preg_replace('/[\r\n\0]+/', ' ', (string) $s)); };
        $enc = function ($s) {
            if ($s === '' || ! preg_match('/[^\x20-\x7e]/', $s)) return $s;
            $prev = mb_internal_encoding(); mb_internal_encoding('UTF-8');
            $o = mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n");
            mb_internal_encoding($prev);
            return $o;
        };
        $from = $one($o['from']);
        $domain = substr(strrchr($from, '@'), 1) ?: 'localhost';
        $mid = '<' . bin2hex(random_bytes(10)) . '.' . time() . '@' . $domain . '>';
        $name = $one(isset($o['from_name']) ? $o['from_name'] : '');
        $name = str_replace(array('"', '\\'), '', $name);

        $h = array();
        $h[] = 'Date: ' . date('r');
        $h[] = 'From: ' . ($name !== '' ? '"' . $enc($name) . '" ' : '') . '<' . $from . '>';
        $h[] = 'To: <' . $one($o['to']) . '>';
        $h[] = 'Subject: ' . $enc(mb_substr($one($o['subject']), 0, 200));
        $h[] = 'Message-ID: ' . $mid;
        $irt = $one(isset($o['in_reply_to']) ? $o['in_reply_to'] : '');
        if ($irt !== '' && preg_match('/^<[^<>\s]+>$/', $irt)) {
            $h[] = 'In-Reply-To: ' . $irt;
            preg_match_all('/<[^<>\s]+>/', $one(isset($o['references']) ? $o['references'] : ''), $mm);
            $refs = array_slice(array_unique(array_merge($mm[0], array($irt))), -20);
            $h[] = 'References: ' . implode("\r\n ", $refs);
        }
        $h[] = 'MIME-Version: 1.0';
        $b64 = function ($s) { return rtrim(chunk_split(base64_encode(preg_replace("/\r?\n/", "\r\n", (string) $s)), 76, "\r\n")); };
        if (empty($o['html'])) {
            $h[] = 'Content-Type: text/plain; charset=UTF-8';
            $h[] = 'Content-Transfer-Encoding: base64';
            $raw = implode("\r\n", $h) . "\r\n\r\n" . $b64($o['body']) . "\r\n";
        } else {
            // 텍스트 + HTML 을 함께 (HTML 을 못 보는 메일 프로그램은 텍스트를 보여 줌)
            $bd = '=_alt_' . bin2hex(random_bytes(12));
            $h[] = 'Content-Type: multipart/alternative; boundary="' . $bd . '"';
            $raw = implode("\r\n", $h) . "\r\n\r\nThis is a multi-part message in MIME format.\r\n"
                . '--' . $bd . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64($o['body']) . "\r\n"
                . '--' . $bd . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64($o['html']) . "\r\n"
                . '--' . $bd . "--\r\n";
        }
        return array('raw' => $raw, 'message_id' => $mid);
    }

    /** 접속 + 로그인 */
    public function open($c)
    {
        $vf = $c['verify'];
        $ctx = stream_context_create(array('ssl' => array(
            'verify_peer' => $vf, 'verify_peer_name' => $vf, 'allow_self_signed' => ! $vf, 'peer_name' => $c['host'],
        )));
        $scheme = $c['secure'] === 'ssl' ? 'ssl://' : 'tcp://';
        $this->fp = @stream_socket_client($scheme . $c['host'] . ':' . $c['port'], $en, $es, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (! $this->fp) {
            $this->error = '메일 발송 서버에 연결하지 못했어요 (' . $c['secure'] . ', 포트 ' . $c['port'] . ($es !== '' ? ': ' . $es : '') . ')';
            return FALSE;
        }
        stream_set_timeout($this->fp, 20);
        if (! $this->expect(NULL, 220, '인사')) return FALSE;
        $helo = 'EHLO ' . (substr(strrchr($c['user'], '@'), 1) ?: 'localhost');
        if (($caps = $this->expect($helo, 250, 'EHLO')) === FALSE) return FALSE;

        $tls = $c['secure'] === 'tls' || ($c['secure'] === 'auto' && stripos($caps, 'STARTTLS') !== FALSE);
        if ($tls) {
            if (! $this->expect('STARTTLS', 220, 'STARTTLS')) return FALSE;
            $ok = @stream_socket_enable_crypto($this->fp, TRUE,
                STREAM_CRYPTO_METHOD_TLS_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT : 0));
            if (! $ok) { $this->error = '발송 서버 STARTTLS 암호화에 실패했어요.'; $this->close(); return FALSE; }
            if (! $this->expect($helo, 250, 'EHLO')) return FALSE;
        }
        if (! $this->expect('AUTH LOGIN', 334, 'AUTH')
            || ! $this->expect(base64_encode($c['user']), 334, 'AUTH')
            || ! $this->expect(base64_encode($c['pass']), 235, '로그인')) {
            if (strpos($this->error, '로그인') !== FALSE || strpos($this->error, 'AUTH') !== FALSE) $this->error = '메일 발송 서버 로그인에 실패했어요. 계정 정보를 확인해 주세요. (' . $this->error . ')';
            return FALSE;
        }
        return TRUE;
    }

    /** 원문 보내기 (open 이후) */
    public function send($from, $to, $raw)
    {
        if (! $this->expect('MAIL FROM:<' . $from . '>', 250, 'MAIL FROM')) return FALSE;
        if (! $this->expect('RCPT TO:<' . $to . '>', array(250, 251), '받는 사람')) return FALSE;
        if (! $this->expect('DATA', 354, 'DATA')) return FALSE;
        $data = preg_replace('/^\./m', '..', preg_replace("/\r?\n/", "\r\n", $raw));
        if (substr($data, -2) !== "\r\n") $data .= "\r\n";
        return $this->expect($data . '.', 250, '발송') !== FALSE;
    }

    public function close()
    {
        if ($this->fp) { @fwrite($this->fp, "QUIT\r\n"); @fclose($this->fp); }
        $this->fp = NULL;
    }

    /** 명령을 보내고(NULL 이면 읽기만) 응답 코드 확인. 성공하면 응답 문자열, 실패하면 FALSE */
    private function expect($cmd, $codes, $step)
    {
        if ($cmd !== NULL) fwrite($this->fp, $cmd . "\r\n");
        $res = '';
        while (($ln = fgets($this->fp, 2048)) !== FALSE) {
            $res .= $ln;
            if (strlen($ln) < 4 || $ln[3] !== '-') break;
        }
        $code = (int) substr($res, 0, 3);
        if (! in_array($code, (array) $codes, TRUE)) {
            $last = trim(substr(strrchr("\n" . trim($res), "\n"), 1));
            $this->error = $step . ' 단계 실패' . ($last !== '' ? ': ' . mb_substr($last, 0, 150) : ' (응답 없음)');
            $this->close();
            return FALSE;
        }
        return $res;
    }
}
