<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 받은 편지함 읽기 전용 IMAP 클라이언트 (PHP imap 확장 없이 소켓으로 동작).
 * 접속 정보는 application/config/local.php 의 'mail' 항목: host, port(기본 993), user, pass
 * 메일은 BODY.PEEK 으로 읽고, 읽음 표시는 set_seen() 으로 따로 바꿈. 지우는 기능은 없음.
 * 답장 발송은 Mail_sender(SMTP), 보낸 메일은 append() 로 보낸 편지함에 저장.
 */
class Mail_inbox
{
    private $fp = NULL;
    private $tag = 0;
    private $lits = array();
    public $error = '';

    /** 설정 (없으면 NULL) */
    public static function config()
    {
        $f = APPPATH . 'config/local.php';
        $l = is_file($f) ? (require $f) : array();
        $m = (is_array($l) && isset($l['mail']) && is_array($l['mail'])) ? $l['mail'] : array();
        if (empty($m['host']) || empty($m['user']) || ! isset($m['pass']) || $m['pass'] === '') return NULL;
        // secure: 'ssl'(993, 처음부터 암호화) / 'tls'(143, STARTTLS 로 암호화) / 'none'(143, 암호화 없음)
        $sec = isset($m['secure']) ? strtolower((string) $m['secure']) : ((empty($m['port']) || (int) $m['port'] === 993) ? 'ssl' : 'tls');
        $m['secure'] = in_array($sec, array('ssl', 'tls', 'none'), TRUE) ? $sec : 'ssl';
        $m['port'] = ! empty($m['port']) ? (int) $m['port'] : ($m['secure'] === 'ssl' ? 993 : 143);
        // verify: FALSE 면 인증서 확인을 건너뜀 (공유 호스팅 인증서의 이름이 메일 주소와 다를 때)
        $m['verify'] = isset($m['verify']) ? (bool) $m['verify'] : TRUE;
        return $m;
    }

    public function connect($c)
    {
        $sec = isset($c['secure']) ? $c['secure'] : 'ssl';
        $vf = ! isset($c['verify']) || $c['verify'];
        $ctx = stream_context_create(array('ssl' => array(
            'verify_peer' => $vf, 'verify_peer_name' => $vf, 'allow_self_signed' => ! $vf, 'peer_name' => $c['host'],
        )));
        $scheme = $sec === 'ssl' ? 'ssl://' : 'tcp://';
        $this->fp = @stream_socket_client($scheme . $c['host'] . ':' . $c['port'], $en, $es, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (! $this->fp) {
            $last = error_get_last();
            $why = $es !== '' ? $es : (isset($last['message']) ? strip_tags($last['message']) : '');
            $this->error = '메일 서버에 연결하지 못했어요 (' . $sec . ', 포트 ' . $c['port'] . ($why !== '' ? ': ' . $why : '') . ')';
            return FALSE;
        }
        stream_set_timeout($this->fp, 20);
        fgets($this->fp, 4096);   // 인사말
        if ($sec === 'tls') {
            $r = $this->cmd('STARTTLS');
            $ok = $r['ok'] && @stream_socket_enable_crypto($this->fp, TRUE,
                STREAM_CRYPTO_METHOD_TLS_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT : 0));
            if (! $ok) {
                $last = error_get_last();
                $this->error = 'STARTTLS 암호화에 실패했어요' . (isset($last['message']) ? ' (' . strip_tags($last['message']) . ')' : '') . '.';
                $this->close();
                return FALSE;
            }
        }
        $r = $this->cmd('LOGIN ' . $this->q($c['user']) . ' ' . $this->q($c['pass']));
        if (! $r['ok']) { $this->error = '로그인에 실패했어요. 계정 정보를 확인해 주세요.'; $this->close(); return FALSE; }
        $r = $this->cmd('SELECT INBOX');
        if (! $r['ok']) { $this->error = '받은 편지함을 열지 못했어요.'; $this->close(); return FALSE; }
        return TRUE;
    }

    public function close()
    {
        if ($this->fp) { @fwrite($this->fp, "Z LOGOUT\r\n"); @fclose($this->fp); }
        $this->fp = NULL;
    }

    private function q($s)
    {
        return '"' . addcslashes((string) $s, "\"\\") . '"';
    }

    /** 명령 실행: 리터럴({n})은 \0L<번호>\0 자리표시로 바꿔 $this->lits 에 보관 */
    private function cmd($c)
    {
        $tag = 'A' . (++$this->tag);
        fwrite($this->fp, $tag . ' ' . $c . "\r\n");
        $this->lits = array();
        $buf = '';
        for ($guard = 0; $guard < 100000; $guard++) {
            $line = fgets($this->fp, 65536);
            if ($line === FALSE) return array('ok' => FALSE, 'text' => $buf);
            if (strpos($line, $tag . ' ') === 0) return array('ok' => (bool) preg_match('/^' . $tag . ' OK/i', $line), 'text' => $buf);
            while (preg_match('/\{(\d+)\}\r?\n$/', $line, $mm)) {
                $n = (int) $mm[1];
                $data = '';
                while (strlen($data) < $n) {
                    $chunk = fread($this->fp, min(65536, $n - strlen($data)));
                    if ($chunk === FALSE || $chunk === '') break;
                    $data .= $chunk;
                }
                $this->lits[] = $data;
                $line = preg_replace('/\{\d+\}\r?\n$/', "\0L" . (count($this->lits) - 1) . "\0", $line);
                $more = fgets($this->fp, 65536);
                if ($more === FALSE) break;
                $line .= $more;
            }
            $buf .= $line;
        }
        return array('ok' => FALSE, 'text' => $buf);
    }

    /** 최신순 목록 (page 1 부터). 반환: array('total'=>n, 'rows'=>[uid, seen, from, subject, date]) */
    public function lists($page, $per)
    {
        $r = $this->cmd('UID SEARCH ALL');
        $uids = array();
        if (preg_match('/\* SEARCH ([\d ]*)/', $r['text'], $m)) $uids = array_map('intval', preg_split('/\s+/', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY));
        sort($uids);
        $uids = array_reverse($uids);
        $total = count($uids);
        $pick = array_slice($uids, ($page - 1) * $per, $per);
        $rows = array();
        if ($pick) {
            $r = $this->cmd('UID FETCH ' . implode(',', $pick) . ' (UID FLAGS BODY.PEEK[HEADER.FIELDS (FROM SUBJECT DATE MESSAGE-ID)])');
            foreach (preg_split('/^\* \d+ FETCH /m', $r['text'], -1, PREG_SPLIT_NO_EMPTY) as $blk) {
                if (! preg_match('/UID (\d+)/', $blk, $u)) continue;
                $hd = array();
                if (preg_match('/\0L(\d+)\0/', $blk, $lm) && isset($this->lits[(int) $lm[1]])) $hd = $this->headers($this->lits[(int) $lm[1]]);
                $rows[(int) $u[1]] = array(
                    'uid' => (int) $u[1],
                    'seen' => (bool) preg_match('/FLAGS \([^)]*\\\\Seen/i', $blk),
                    'from' => $this->dec(isset($hd['from']) ? $hd['from'] : ''),
                    'subject' => $this->dec(isset($hd['subject']) ? $hd['subject'] : ''),
                    'date' => isset($hd['date']) ? $hd['date'] : '',
                );
                $rows[(int) $u[1]]['key'] = self::key($hd);
            }
        }
        $out = array();
        foreach ($pick as $u) if (isset($rows[$u])) $out[] = $rows[$u];
        return array('total' => $total, 'rows' => $out);
    }

    /** 한 통 읽기: array(uid, seen, key, message_id, references, from, from_addr, reply_addr, to, subject, date, text, attachments[]) 또는 NULL */
    public function message($uid)
    {
        $r = $this->cmd('UID FETCH ' . (int) $uid . ' (UID FLAGS BODY.PEEK[]<0.1500000>)');
        if (! $r['ok'] || ! preg_match('/\0L(\d+)\0/', $r['text'], $lm) || ! isset($this->lits[(int) $lm[1]])) return NULL;
        $p = $this->part($this->lits[(int) $lm[1]]);
        $hd = $p['h'];
        $text = $p['plain'] !== '' ? $p['plain'] : $this->html_text($p['html']);
        $from_addr = self::addr(isset($hd['from']) ? $hd['from'] : '');
        $reply = self::addr(isset($hd['reply-to']) ? $hd['reply-to'] : '');
        return array(
            'uid' => (int) $uid,
            'seen' => (bool) preg_match('/FLAGS \([^)]*\\\\Seen/i', $r['text']),
            'key' => self::key($hd),
            'message_id' => self::clean(isset($hd['message-id']) ? $hd['message-id'] : ''),
            'references' => self::clean(isset($hd['references']) ? $hd['references'] : ''),
            'from' => $this->dec(isset($hd['from']) ? $hd['from'] : ''),
            'from_addr' => $from_addr,
            'reply_addr' => $reply !== '' ? $reply : $from_addr,
            'to' => $this->dec(isset($hd['to']) ? $hd['to'] : ''),
            'subject' => $this->dec(isset($hd['subject']) ? $hd['subject'] : ''),
            'date' => isset($hd['date']) ? $hd['date'] : '',
            'text' => trim($text),
            'attachments' => $p['att'],
        );
    }

    /** Message-ID 로 받은편지함의 메일 UID 찾기 (보낸 답장 목록 → 원래 메일로 이동). 없으면 0 */
    public function uid_by_message_id($mid)
    {
        $mid = trim((string) $mid);
        if ($mid === '' || preg_match('/[\r\n\0]/', $mid)) return 0;
        $r = $this->cmd('UID SEARCH HEADER Message-ID ' . $this->q($mid));
        if ($r['ok'] && preg_match('/\* SEARCH ([\d ]+)/', $r['text'], $m)) {
            $uids = array_map('intval', preg_split('/\s+/', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY));
            if ($uids) return max($uids);
        }
        return 0;
    }

    /** 읽음 / 안 읽음 표시 */
    public function set_seen($uid, $seen)
    {
        $r = $this->cmd('UID STORE ' . (int) $uid . ' ' . ($seen ? '+' : '-') . 'FLAGS.SILENT (\\Seen)');
        return $r['ok'];
    }

    /** 보낸 편지함 이름 찾기 (설정 sent_folder > \Sent 표시 > 흔한 이름 > 없으면 Sent 만들기). 실패 시 NULL */
    public function sent_folder($prefer = '')
    {
        if ($prefer !== '') return $prefer;
        $names = array();
        foreach (array('%', 'INBOX.%', 'INBOX/%') as $pat) {
            $r = $this->cmd('LIST "" ' . $this->q($pat));
            if (! $r['ok']) continue;
            foreach (preg_split("/\r?\n/", $r['text']) as $ln) {
                if (! preg_match('/^\* LIST \(([^)]*)\) (?:"(?:[^"\\\\]|\\\\.)*"|NIL) (.+)$/i', trim($ln), $m)) continue;
                $n = trim($m[2]);
                if (preg_match('/^\0L(\d+)\0$/', $n, $lm)) $n = isset($this->lits[(int) $lm[1]]) ? $this->lits[(int) $lm[1]] : '';
                elseif ($n !== '' && $n[0] === '"') $n = stripcslashes(substr($n, 1, -1));
                if ($n === '') continue;
                if (stripos($m[1], '\\Sent') !== FALSE) return $n;
                $names[] = $n;
            }
        }
        foreach (array('Sent', 'Sent Messages', 'Sent Items', 'sent-mail', 'INBOX.Sent', 'INBOX/Sent') as $want) {
            foreach ($names as $n) if (strcasecmp($n, $want) === 0) return $n;
        }
        $r = $this->cmd('CREATE "Sent"');
        return $r['ok'] ? 'Sent' : NULL;
    }

    /** 메일 원문을 폴더에 넣기 (읽음 상태로) */
    public function append($folder, $raw)
    {
        $raw = preg_replace("/\r?\n/", "\r\n", $raw);
        $tag = 'A' . (++$this->tag);
        fwrite($this->fp, $tag . ' APPEND ' . $this->q($folder) . ' (\\Seen) {' . strlen($raw) . "}\r\n");
        $line = fgets($this->fp, 4096);
        if ($line === FALSE || $line === '' || $line[0] !== '+') return FALSE;
        fwrite($this->fp, $raw . "\r\n");
        for ($guard = 0; $guard < 1000; $guard++) {
            $line = fgets($this->fp, 65536);
            if ($line === FALSE) return FALSE;
            if (strpos($line, $tag . ' ') === 0) return (bool) preg_match('/^' . $tag . ' OK/i', $line);
        }
        return FALSE;
    }

    /** 메일 구분값: Message-ID 의 sha1 (없으면 보낸 사람·날짜·제목으로) */
    public static function key($hd)
    {
        $id = self::clean(isset($hd['message-id']) ? $hd['message-id'] : '');
        if ($id === '') $id = 'x:' . (isset($hd['from']) ? $hd['from'] : '') . '|' . (isset($hd['date']) ? $hd['date'] : '') . '|' . (isset($hd['subject']) ? $hd['subject'] : '');
        return sha1($id);
    }

    /** 헤더 값에서 이메일 주소 하나 꺼내기 (형식이 맞지 않으면 '') */
    public static function addr($v)
    {
        $v = (string) $v;
        $a = preg_match('/<([^<>\s]+@[^<>\s]+)>/', $v, $m) ? $m[1] : (preg_match('/[^\s<>"\',;:]+@[^\s<>"\',;:]+/', $v, $m) ? $m[0] : '');
        return filter_var($a, FILTER_VALIDATE_EMAIL) ? strtolower($a) : '';
    }

    private static function clean($v)
    {
        return trim(substr(preg_replace('/[\r\n\0]+/', ' ', (string) $v), 0, 2000));
    }

    // ---------------------------------------------------------------- 파싱
    private function headers($raw)
    {
        $raw = preg_replace("/\r?\n[ \t]+/", ' ', $raw);
        $h = array();
        foreach (preg_split("/\r?\n/", $raw) as $ln) {
            if (strpos($ln, ':') === FALSE) continue;
            list($k, $v) = explode(':', $ln, 2);
            $k = strtolower(trim($k));
            if (! isset($h[$k])) $h[$k] = trim($v);
        }
        return $h;
    }

    private function dec($s)
    {
        $s = (string) $s;
        if ($s === '') return '';
        $o = function_exists('iconv_mime_decode') ? @iconv_mime_decode($s, 2, 'UTF-8') : FALSE;
        if ($o === FALSE || $o === '') $o = function_exists('mb_decode_mimeheader') ? mb_decode_mimeheader($s) : $s;
        return $o;
    }

    private function param($v, $name)
    {
        return preg_match('/' . $name . '\s*=\s*(?:"([^"]*)"|([^;\s]+))/i', $v, $m) ? (isset($m[2]) && $m[2] !== '' ? $m[2] : $m[1]) : '';
    }

    private function utf8($s, $cs)
    {
        $cs = strtolower(trim($cs));
        if ($cs === '' || $cs === 'utf-8' || $cs === 'utf8') return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'CP949');
        $o = @mb_convert_encoding($s, 'UTF-8', $cs);
        return $o === FALSE ? $s : $o;
    }

    /** MIME 부분 하나를 해석. 반환: h(헤더), plain, html, att(첨부 이름들) */
    private function part($raw, $depth = 0)
    {
        $out = array('h' => array(), 'plain' => '', 'html' => '', 'att' => array());
        $pos = strpos($raw, "\r\n\r\n");
        $sep = 4;
        if ($pos === FALSE) { $pos = strpos($raw, "\n\n"); $sep = 2; }
        $head = $pos === FALSE ? $raw : substr($raw, 0, $pos);
        $body = $pos === FALSE ? '' : substr($raw, $pos + $sep);
        $h = $this->headers($head);
        $out['h'] = $h;
        $ct = isset($h['content-type']) ? $h['content-type'] : 'text/plain';
        $type = strtolower(trim(strtok($ct, ';')));
        $disp = isset($h['content-disposition']) ? $h['content-disposition'] : '';
        if (strpos($type, 'multipart/') === 0 && $depth < 6) {
            $b = $this->param($ct, 'boundary');
            if ($b === '') return $out;
            foreach (preg_split('/\r?\n?--' . preg_quote($b, '/') . '(?:--)?[ \t]*\r?\n?/', $body) as $seg) {
                if (trim($seg) === '') continue;
                $s = $this->part($seg, $depth + 1);
                if ($out['plain'] === '') $out['plain'] = $s['plain'];
                if ($out['html'] === '') $out['html'] = $s['html'];
                $out['att'] = array_merge($out['att'], $s['att']);
            }
            return $out;
        }
        $name = $this->param($disp, 'filename') ?: $this->param($ct, 'name');
        if (stripos($disp, 'attachment') === 0 || ($name !== '' && strpos($type, 'text/') !== 0)) {
            $out['att'][] = $this->dec($name !== '' ? $name : $type);
            return $out;
        }
        $cte = strtolower(trim(isset($h['content-transfer-encoding']) ? $h['content-transfer-encoding'] : ''));
        if ($cte === 'base64') $body = base64_decode($body);
        elseif ($cte === 'quoted-printable') $body = quoted_printable_decode($body);
        $body = $this->utf8($body, $this->param($ct, 'charset'));
        if ($type === 'text/html') $out['html'] = $body;
        elseif ($type === 'text/plain') $out['plain'] = $body;
        return $out;
    }

    private function html_text($html)
    {
        if ($html === '') return '';
        $html = preg_replace('#<(script|style|head)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>|</(p|div|tr|li|h[1-6])>#i', "\n", $html);
        $t = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace("/[ \t]+/", ' ', $t)));
    }
}
