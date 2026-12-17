<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 1일 1투표 (밸런스 게임)
 *  - 질문: config/daily_poll.php (날짜 고정 질문이 없으면 목록을 하루에 하나씩 돌려 씀)
 *  - 투표: poll_votes (sql/migrate_poll.sql). 하루에 회원 1표(m:회원번호) / 비회원은 브라우저 쿠키 pv_id 마다 1표(g:해시)
 *  - 이유 한마디: 회원만, Content_filter 로 가려 저장. 운영자가 hidden=1 로 숨길 수 있음
 * 날짜는 서버 시간(한국 시간). 400일 지난 표는 purge_old() 가 정리.
 */
class Daily_poll
{
    const COOKIE = 'pv_id';
    const REASON_MAX = 80;
    const KEEP_DAYS = 400;

    private $CI;
    private $questions;
    private $pinned;
    private $ready = NULL;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('daily_poll', TRUE);
        $this->questions = (array) $this->CI->config->item('daily_poll', 'daily_poll');
        $this->pinned = (array) $this->CI->config->item('daily_poll_pinned', 'daily_poll');
    }

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->CI->db->table_exists('poll_votes');
        return $this->ready;
    }

    /** 그날의 질문 (Y-m-d). 반환: 질문 + key, day */
    public function question($day = NULL)
    {
        $day = $day ?: date('Y-m-d');
        $md = substr($day, 5);
        $key = (isset($this->pinned[$md]) && isset($this->questions[$this->pinned[$md]])) ? $this->pinned[$md] : NULL;
        if ($key === NULL) {
            $rot = array_values(array_diff(array_keys($this->questions), array_values($this->pinned)));   // 날짜 고정 질문은 돌림에서 뺌
            if (! $rot) return NULL;
            $key = $rot[((int) floor(strtotime($day . ' 12:00:00') / 86400)) % count($rot)];
        }
        return array_merge($this->questions[$key], array('key' => $key, 'day' => $day));
    }

    /** 지금 방문자의 투표자 키. 비회원은 쿠키가 없으면 '' ($create 이면 만들어서 내려 줌) */
    public function voter($member, $create = FALSE)
    {
        if ($member) return 'm:' . (int) $member['id'];
        $id = (string) $this->CI->input->cookie(self::COOKIE);
        if (! preg_match('/^[0-9a-f]{32}$/', $id)) {
            if (! $create) return '';
            $id = bin2hex(random_bytes(16));
            setcookie(self::COOKIE, $id, array('expires' => time() + 400 * 86400, 'path' => '/', 'secure' => is_https(), 'httponly' => TRUE, 'samesite' => 'Lax'));
        }
        return 'g:' . substr(hash('sha256', $id . '|' . config_item('encryption_key')), 0, 40);
    }

    /** 내 표 (a | b | '') */
    public function my_choice($q, $voter)
    {
        if ($voter === '' || ! $this->ready()) return '';
        $r = $this->CI->db->select('choice')->get_where('poll_votes', array('poll_day' => $q['day'], 'voter' => $voter))->row_array();
        return $r ? $r['choice'] : '';
    }

    /**
     * 투표 (이미 했으면 선택은 그대로 두고, 회원이 이유를 아직 안 남겼으면 이유만 더함).
     * 반환: 'voted' | 'reason' | 'same'(바뀐 것 없음)
     */
    public function vote($q, $voter, $member, $choice, $reason = '')
    {
        $db = $this->CI->db;
        $reason = $member ? $this->clean_reason($reason) : '';
        $mine = $this->my_choice($q, $voter);
        if ($mine === '') {
            $db->query('INSERT IGNORE INTO poll_votes (poll_day, poll_key, voter, member_id, choice, reason, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                array($q['day'], $q['key'], $voter, $member ? (int) $member['id'] : NULL, $choice, $reason !== '' ? $reason : NULL, date('Y-m-d H:i:s')));
            return 'voted';
        }
        if ($reason !== '') {
            $db->query('UPDATE poll_votes SET reason = ? WHERE poll_day = ? AND voter = ? AND reason IS NULL', array($reason, $q['day'], $voter));
            if ($db->affected_rows() > 0) return 'reason';
        }
        return 'same';
    }

    private function clean_reason($s)
    {
        $s = (string) $s;
        if (! mb_check_encoding($s, 'UTF-8')) return '';
        $s = trim(preg_replace('/\s+/u', ' ', strip_tags($s)));
        if ($s === '') return '';
        $this->CI->load->library('content_filter');
        $f = $this->CI->content_filter->filter_text(mb_substr($s, 0, self::REASON_MAX));
        return mb_substr($f['text'], 0, self::REASON_MAX);
    }

    /** 그날 결과: a, b(표 수), total, pa, pb(%) */
    public function counts($q)
    {
        $out = array('a' => 0, 'b' => 0);
        if ($this->ready()) {
            foreach ($this->CI->db->select('choice, COUNT(*) AS n', FALSE)->where('poll_day', $q['day'])->where('poll_key', $q['key'])
                ->group_by('choice')->get('poll_votes')->result_array() as $r) if (isset($out[$r['choice']])) $out[$r['choice']] = (int) $r['n'];
        }
        $t = $out['a'] + $out['b'];
        $pa = $t ? (int) round($out['a'] / $t * 100) : 50;
        return $out + array('total' => $t, 'pa' => $pa, 'pb' => 100 - $pa);
    }

    /** 이유 한마디 최근 $n 개씩 (선택별, 숨김·탈퇴 회원 제외) */
    public function reasons($q, $n = 3)
    {
        $out = array('a' => array(), 'b' => array());
        if (! $this->ready()) return $out;
        foreach (array('a', 'b') as $c) {
            $out[$c] = $this->CI->db->select("v.reason, v.created_at, m.nickname", FALSE)->from('poll_votes v')->join('members m', 'm.id = v.member_id')
                ->where('v.poll_day', $q['day'])->where('v.poll_key', $q['key'])->where('v.choice', $c)->where('v.hidden', 0)
                ->where('v.reason IS NOT NULL', NULL, FALSE)->where('m.status', 'active')
                ->order_by('v.created_at', 'DESC')->limit((int) $n)->get()->result_array();
        }
        return $out;
    }

    /**
     * 화면에 필요한 것 모두 (views/community/_poll.php). 테이블이 없거나 질문이 없으면 NULL.
     * $member: 로그인 회원 행 또는 NULL, $csrf: 회원이면 CSRF 토큰
     */
    public function state($member, $csrf = '')
    {
        if (! $this->ready()) return NULL;
        $q = $this->question();
        if (! $q) return NULL;
        $voter = $this->voter($member);
        $mine = $this->my_choice($q, $voter);
        $y = $this->question(date('Y-m-d', strtotime('-1 day')));
        $yc = $y ? $this->counts($y) : NULL;
        return array(
            'q' => $q, 'mine' => $mine, 'member' => $member !== NULL, 'csrf' => $csrf,
            'counts' => $mine !== '' ? $this->counts($q) : NULL,   // 투표하기 전에는 결과를 감춤 (따라가기 투표 방지)
            'reasons' => $mine !== '' ? $this->reasons($q) : NULL,
            'my_reason' => ($mine !== '' && $member) ? (string) $this->CI->db->select('reason')->get_where('poll_votes', array('poll_day' => $q['day'], 'voter' => $voter))->row('reason') : '',
            'yesterday' => ($y && $yc['total'] > 0) ? array('q' => $y, 'c' => $yc) : NULL,
        );
    }

    public function delete_by_member($member_id)
    {
        if ($this->ready()) $this->CI->db->delete('poll_votes', array('member_id' => (int) $member_id));
    }

    public function purge_old()
    {
        if ($this->ready()) $this->CI->db->delete('poll_votes', array('poll_day <' => date('Y-m-d', strtotime('-' . self::KEEP_DAYS . ' days'))));
    }
}
