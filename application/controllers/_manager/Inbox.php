<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 문의 메일함: 도메인 메일 계정의 받은 편지함을 IMAP 으로 읽고, SMTP 로 답장을 보냅니다.
 *  - 상세를 열면 메일 서버에서 '읽음' 으로 표시 (안 읽음으로 되돌리기 가능)
 *  - 처리 상태·메모는 inbox_status, 보낸 답장은 inbox_replies (sql/migrate_inbox.sql)
 *  - 보낸 답장은 메일 계정의 보낸 편지함에도 저장
 * 접속 정보는 application/config/local.php 의 'mail' 항목 (local.sample.php 참고).
 * 로컬(localhost 등)에서는 외부 접속을 하지 않습니다.
 */
class Inbox extends Manager_Controller
{
    const PER_PAGE = 20;
    const BODY_MAX = 20000;
    const QUOTE_MAX = 8000;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('inbox_model');
        $this->load->library(array('updater', 'mail_inbox', 'mail_sender', 'mail_signature'));
    }

    private function open(&$err)
    {
        if ($this->updater->is_local()) { $err = '로컬에서는 메일 서버에 접속하지 않아요. 실서버에서 확인해 주세요.'; return NULL; }
        $cfg = Mail_inbox::config();
        if ($cfg === NULL) { $err = '메일 계정이 아직 설정되지 않았어요. application/config/local.php 에 mail 항목(host, user, pass)을 추가해 주세요.'; return NULL; }
        $mb = new Mail_inbox();
        if (! $mb->connect($cfg)) { $err = $mb->error; return NULL; }
        return $mb;
    }

    private function from_name()
    {
        return $this->settings->get('inbox_from_name', '오늘이야기');
    }

    /** 저장한 서명, 없으면 기본 서명 (미리보기용) */
    private function signature_preview()
    {
        $c = Mail_inbox::config();
    }

    public function index()
    {
        $page = max(1, (int) $this->input->get('page'));
        $err = ''; $res = array('total' => 0, 'rows' => array());
        $mb = $this->open($err);
        if ($mb) { $res = $mb->lists($page, self::PER_PAGE); $mb->close(); }
        $keys = array();
        foreach ($res['rows'] as $r) $keys[] = $r['key'];
        $this->render('_manager/inbox', array(
            'mode' => 'list', 'err' => $err, 'rows' => $res['rows'], 'total' => $res['total'], 'page' => $page,
            'pages' => max(1, (int) ceil($res['total'] / self::PER_PAGE)),
            'ready' => $this->inbox_model->ready(), 'statuses' => $this->inbox_model->statuses($keys), 'counts' => $this->inbox_model->counts(),
            'reply_counts' => $this->inbox_model->reply_counts($keys), 'sent_count' => $this->inbox_model->sent_count(),
            'from_name' => $this->from_name(), 'signature' => $this->settings->get('inbox_signature', ''), 'sig_now' => $this->signature_preview(),
        ), '문의 메일');
    }

    public function view($uid = 0)
    {
        $uid = (int) $uid;
        $err = ''; $msg = NULL;
        $mb = $this->open($err);
        if ($mb) {
            $msg = $mb->message($uid);
            if ($msg !== NULL && ! $msg['seen'] && $mb->set_seen($uid, TRUE)) $msg['seen'] = TRUE;   // 열면 읽음 처리
            $mb->close();
            if ($msg === NULL) $err = '메일을 불러오지 못했어요.';
        }
        $subj = $msg ? $msg['subject'] : '';
        $this->render('_manager/inbox', array(
            'mode' => 'view', 'err' => $err, 'msg' => $msg,
            'ready' => $this->inbox_model->ready(),
            'st' => $msg ? $this->inbox_model->status($msg['key']) : NULL,
            'replies' => $msg ? $this->inbox_model->replies($msg['key']) : array(),
            'reply_subject' => preg_match('/^\s*re\s*:/i', $subj) ? $subj : 'Re: ' . $subj,
            'from_name' => $this->from_name(), 'sig_now' => $this->signature_preview(),
            'mail_user' => ($c = Mail_inbox::config()) ? $c['user'] : '',
        ), '문의 메일');
    }

    /** 보낸 답장 목록 (최근순, DB 기록 기준 — 메일 서버에 접속하지 않음) */
    public function sent()
    {
        $page = max(1, (int) $this->input->get('page'));
        $per = self::PER_PAGE;
        $cnt = $this->inbox_model->sent_count();
        $this->render('_manager/inbox', array(
            'mode' => 'sent', 'ready' => $this->inbox_model->ready(), 'rows' => $this->inbox_model->sent_list($per, ($page - 1) * $per),
            'sent_count' => $cnt, 'page' => $page, 'pages' => max(1, (int) ceil($cnt['all'] / $per)),
        ), '보낸 답장');
    }

    /** 보낸 답장 → 원래 메일 열기: Message-ID 로 받은편지함에서 찾아 이동 */
    public function orig($key = '')
    {
        $mid = $this->inbox_model->message_id((string) $key);
        $uid = 0; $err = '';
        if ($mid !== '' && ($mb = $this->open($err))) { $uid = $mb->uid_by_message_id($mid); $mb->close(); }
        if ($uid > 0) redirect('_manager/inbox/view/' . $uid);
        $this->flash_err('원래 메일을 받은편지함에서 찾지 못했어요. 메일 계정에서 지웠거나 다른 폴더로 옮겼을 수 있어요.' . ($err !== '' ? ' (' . $err . ')' : ''));
        redirect('_manager/inbox/sent');
    }

    /** POST: 안 읽음 / 읽음으로 표시 */
    public function seen($uid = 0)
    {
        $uid = (int) $uid;
        if ($this->input->method() !== 'post') redirect('_manager/inbox');
        $unseen = $this->input->post('do') === 'unseen';
        $err = '';
        $mb = $this->open($err);
        if ($mb) {
            $ok = $mb->set_seen($uid, ! $unseen);
            $mb->close();
            $ok ? $this->flash_ok($unseen ? '안 읽음으로 표시했어요.' : '읽음으로 표시했어요.') : $this->flash_err('읽음 표시를 바꾸지 못했어요.');
        } else {
            $this->flash_err($err);
        }
        redirect($unseen ? '_manager/inbox' : '_manager/inbox/view/' . $uid);
    }

    /** POST: 처리 상태·메모 저장 */
    public function status($uid = 0)
    {
        $uid = (int) $uid;
        if ($this->input->method() !== 'post') redirect('_manager/inbox');
        if (! $this->inbox_model->ready()) { $this->flash_err('sql/migrate_inbox.sql 을 먼저 실행해 주세요.'); redirect('_manager/inbox/view/' . $uid); }
        $status = (string) $this->input->post('status');
        $memo = trim((string) $this->input->post('memo'));
        $err = '';
        $mb = $this->open($err);
        $msg = $mb ? $mb->message($uid) : NULL;
        if ($mb) $mb->close();
        if ($msg === NULL) {
            $this->flash_err($err !== '' ? $err : '메일을 불러오지 못했어요.');
        } elseif (! isset(Inbox_model::STATUS[$status])) {
            $this->flash_err('알 수 없는 상태예요.');
        } else {
            $this->inbox_model->save_status($msg, $status, $memo, $this->admin['id']);
            $this->flash_ok('처리 상태를 「' . Inbox_model::STATUS[$status][0] . '」(으)로 저장했어요.');
        }
        redirect('_manager/inbox/view/' . $uid);
    }

    /** POST: 답장 보내기 → 보낸 편지함 저장 → 기록 → 상태 변경 */
    public function reply($uid = 0)
    {
        $uid = (int) $uid;
        if ($this->input->method() !== 'post') redirect('_manager/inbox');
        $back = '_manager/inbox/view/' . $uid;
        if (! $this->inbox_model->ready()) { $this->flash_err('sql/migrate_inbox.sql 을 먼저 실행해 주세요.'); redirect($back); }

        $subject = trim(preg_replace('/[\r\n]+/', ' ', (string) $this->input->post('subject')));
        $body = trim(str_replace("\r\n", "\n", (string) $this->input->post('body')));
        $status = (string) $this->input->post('status');
        if (! isset(Inbox_model::STATUS[$status])) $status = 'done';
        if ($body === '') { $this->flash_err('답장 내용을 입력해 주세요.'); redirect($back); }
        if (mb_strlen($body) > self::BODY_MAX) { $this->flash_err('답장이 너무 길어요 (' . number_format(self::BODY_MAX) . '자까지).'); redirect($back); }
        if ($subject === '') $subject = '문의 답변';

        $err = '';
        $mb = $this->open($err);
        $msg = $mb ? $mb->message($uid) : NULL;
        if ($msg === NULL) { if ($mb) $mb->close(); $this->flash_err($err !== '' ? $err : '메일을 불러오지 못했어요.'); redirect($back); }
        $to = $msg['reply_addr'];
        if ($to === '') { $mb->close(); $this->flash_err('보낸 사람의 이메일 주소를 찾지 못해 답장할 수 없어요.'); redirect($back); }

        // 본문 = 답장 + 서명 + 원문 인용. 텍스트판과 HTML판을 함께 만들어 multipart/alternative 로 보냄
        $cfg = Mail_inbox::config();
        $h = function ($s) { return nl2br(htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'), FALSE); };
        $text = $body;
        $html = '<div style="font-family:\'Apple SD Gothic Neo\',\'Malgun Gothic\',sans-serif;font-size:14px;line-height:1.7;color:#222">' . $h($body) . '</div>';
        if ($this->input->post('use_sig')) {
            $text .= $sig['text'];
            $html .= $sig['html'];
        }
        $orig = $msg['text'];
        if (mb_strlen($orig) > self::QUOTE_MAX) $orig = mb_substr($orig, 0, self::QUOTE_MAX) . "\n...";
        if ($orig !== '') {
            $head = ($msg['date'] !== '' ? $msg['date'] . ', ' : '') . $msg['from'] . ' 님이 작성:';
            $orig = str_replace("\r\n", "\n", $orig);
            $text .= "\n\n" . $head . "\n" . preg_replace('/^/m', '> ', $orig);
            $html .= '<div style="margin-top:24px;color:#666;font-size:13px">' . $h($head)
                . '<blockquote style="margin:6px 0 0;padding:0 0 0 12px;border-left:3px solid #ddd;color:#666">' . $h($orig) . '</blockquote></div>';
        }
        $html = '<!doctype html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>';

        $mail = Mail_sender::build(array(
            'from' => $cfg['user'], 'from_name' => $this->from_name(), 'to' => $to, 'subject' => $subject, 'body' => $text, 'html' => $html,
            'in_reply_to' => $msg['message_id'], 'references' => $msg['references'],
        ));
        $sender = new Mail_sender();
        $ok = $sender->open(Mail_sender::config($cfg)) && $sender->send($cfg['user'], $to, $mail['raw']);
        $sender->close();

        $saved = '';
        if ($ok) {
            $folder = $mb->sent_folder(isset($cfg['sent_folder']) ? (string) $cfg['sent_folder'] : '');
            if ($folder !== NULL && $mb->append($folder, $mail['raw'])) $saved = $folder;
        }
        $mb->close();

        $this->inbox_model->add_reply(array(
            'msg_key' => $msg['key'], 'to_email' => $to, 'subject' => mb_substr($subject, 0, 255), 'body' => $text,
            'sent_message_id' => $ok ? $mail['message_id'] : '', 'result' => $ok ? 'sent' : 'failed',
            'error' => $ok ? '' : mb_substr($sender->error, 0, 255), 'saved_folder' => $saved, 'admin_id' => $this->admin['id'],
        ));
        if ($ok) {
            $this->inbox_model->save_status($msg, $status, NULL, $this->admin['id']);
            $this->flash_ok($to . ' 에게 답장을 보냈어요. 상태: ' . Inbox_model::STATUS[$status][0]
                . ($saved !== '' ? ' · 보낸 편지함(' . $saved . ')에 저장했어요.' : ' · 보낸 편지함에는 저장하지 못했어요.'));
        } else {
            $this->flash_err('답장을 보내지 못했어요. ' . $sender->error . ' (쓴 내용은 아래 기록에 남아 있어요)');
        }
        redirect($back);
    }

    /** POST: 보내는 이름·서명 저장 */
    public function settings()
    {
        if ($this->input->method() !== 'post') redirect('_manager/inbox');
        $name = trim(preg_replace('/[\r\n"\\\\<>]+/', ' ', (string) $this->input->post('from_name')));
        $sig = trim(str_replace("\r\n", "\n", (string) $this->input->post('signature')));
        $this->load->library('mail_signature');
        if (mb_strlen($sig) > Mail_signature::MAX) { $this->flash_err('서명은 ' . number_format(Mail_signature::MAX) . '자까지 저장할 수 있어요. (지금 ' . number_format(mb_strlen($sig)) . '자)'); redirect('_manager/inbox'); }
        $isHtml = Mail_signature::is_html($sig);
        if ($isHtml) $sig = Mail_signature::clean($sig);   // 저장할 때 정리해 두면 미리보기와 실제 메일이 같음
        $this->settings->set('inbox_from_name', mb_substr($name, 0, 40));
        $this->settings->set('inbox_signature', $sig);
        $this->flash_ok('보내는 이름과 서명을 저장했어요.' . ($isHtml ? ' HTML 서명은 답장에 표·글꼴 모양 그대로 들어가요.' : ''));
        redirect('_manager/inbox');
    }

    /** POST: 발송 서버 접속·로그인만 시험 (메일은 보내지 않음) */
    public function smtp_test()
    {
        if ($this->input->method() !== 'post') redirect('_manager/inbox');
        $cfg = $this->updater->is_local() ? NULL : Mail_inbox::config();
        if ($cfg === NULL) {
            $this->flash_err($this->updater->is_local() ? '로컬에서는 메일 서버에 접속하지 않아요.' : '메일 계정이 아직 설정되지 않았어요.');
        } else {
            $c = Mail_sender::config($cfg);
            $s = new Mail_sender();
            if ($s->open($c)) { $s->close(); $this->flash_ok('발송 서버(' . $c['host'] . ':' . $c['port'] . ') 접속과 로그인에 성공했어요.'); }
            else $this->flash_err($s->error);
        }
        redirect('_manager/inbox');
    }
}
