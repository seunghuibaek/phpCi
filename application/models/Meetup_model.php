<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 동행·모임 게시판: 모임 정보(meetups) · 참여 신청(meetup_members) · 모임 요청(meetup_wishes) · 키워드 알림(meetup_alerts)
 * 모임 글 본문은 board_posts(board = 'meetup')에 있고, meetups.post_id 로 이어집니다.
 */
class Meetup_model extends CI_Model
{
    const PER_PAGE = 20;
    const WISH_GROUP_MIN = 3;       // 비슷한 요청이 이만큼 모이면 알림
    const ALERT_MAX = 5;            // 회원당 키워드 알림 수
    const WISH_DAILY = 5;
    const MAX_CAPACITY = 50;

    private $ready = NULL;

    public static function sidos()
    {
        return array('서울', '경기', '인천', '부산', '대구', '광주', '대전', '울산', '세종', '강원', '충북', '충남', '전북', '전남', '경북', '경남', '제주', '온라인');
    }

    public static function ages()
    {
        return array('10s' => '10대', '20s' => '20대', '30s' => '30대', '40s' => '40대', '50s' => '50대', '60s' => '60대 이상');
    }

    public static function genders()
    {
        return array('any' => '성별 무관', 'f' => '여성', 'm' => '남성');
    }

    public function ready()
    {
        if ($this->ready === NULL) {
            $this->ready = TRUE;
            foreach (array('meetups', 'meetup_members', 'meetup_wishes', 'meetup_alerts', 'notifications') as $t) if (! $this->db->table_exists($t)) $this->ready = FALSE;
        }
        return $this->ready;
    }

    // ------------------------------------------------------------ 상태·뱃지 (화면용)
    /** open | full | closed(방장 마감) | past(일시 지남) */
    public static function state($m, $joined)
    {
        if ((int) $m['closed'] === 1) return 'closed';
        if (strtotime($m['meet_at']) <= time()) return 'past';
        if ((int) $joined >= (int) $m['capacity']) return 'full';
        return 'open';
    }

    /** 목록·상세에 붙이는 뱃지: array(array(css, 글자), ...) */
    public static function badges($m, $joined)
    {
        $st = self::state($m, $joined);
        $out = array();
        $left = max(0, (int) $m['capacity'] - (int) $joined);
        if ($st === 'open') {
            $out[] = $left <= 1 ? array('hot', '마감 임박 · 1자리 남음') : array('ok', '모집중 · ' . $left . '자리 남음');
        } else {
            $out[] = array('off', $st === 'past' ? '종료' : '모집 마감');
        }
        if ($st === 'open' || $st === 'full') {
            $at = strtotime($m['meet_at']);
            $days = (int) floor((strtotime(date('Y-m-d', $at)) - strtotime(date('Y-m-d'))) / 86400);
            if ($days === 0) $out[] = array('day', (int) date('G', $at) >= 17 ? '오늘 저녁' : '오늘');
            elseif ($days === 1) $out[] = array('day', '내일');
            elseif ($days >= 2 && $days <= 7) $out[] = array('day', 'D-' . $days);
        }
        return $out;
    }

    public static function when_text($meet_at)
    {
        $t = strtotime($meet_at);
        $w = array('일', '월', '화', '수', '목', '금', '토');
        return date('n월 j일', $t) . '(' . $w[(int) date('w', $t)] . ') ' . date('H:i', $t);
    }

    public static function target_text($m)
    {
        $g = self::genders();
        $ages = array();
        foreach (self::ages() as $k => $v) if (in_array($k, explode(',', $m['ages']), TRUE)) $ages[] = $v;
        return ($m['gender'] !== 'any' ? $g[$m['gender']] . ' · ' : '') . ($ages ? implode(', ', $ages) : '연령 무관');
    }

    public static function fee_text($fee)
    {
        return (int) $fee > 0 ? number_format((int) $fee) . '원' : '무료';
    }

    // ------------------------------------------------------------ 모임 글
    private static $COLS = "p.id, p.title, p.tag, p.pinned, p.views, p.created_at, p.member_id, COALESCE(m.nickname, '운영자') AS nickname,
        mt.sido, mt.gu, mt.place, mt.meet_at, mt.capacity, mt.join_mode, mt.gender, mt.ages, mt.fee, mt.closed,
        (SELECT COUNT(*) FROM meetup_members mm WHERE mm.post_id = p.id AND mm.status = 'joined') AS joined,
        (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id AND c.hidden = 0) AS comment_count";

    private function base($f)
    {
        $this->db->from('board_posts p')->join('meetups mt', 'mt.post_id = p.id')->join('members m', 'm.id = p.member_id', 'left')
            ->where('p.board', 'meetup')->where('p.hidden', 0)->where("(p.member_id = 0 OR m.status = 'active')", NULL, FALSE);
        $now = date('Y-m-d H:i:s');
        if (! empty($f['open'])) $this->db->where('mt.closed', 0)->where('mt.meet_at >', $now)
            ->where('(SELECT COUNT(*) FROM meetup_members mm WHERE mm.post_id = p.id AND mm.status = \'joined\') < mt.capacity', NULL, FALSE);
        if (! empty($f['sido'])) $this->db->where('mt.sido', $f['sido']);
        if (! empty($f['area']) && $f['area'] === 'metro') $this->db->where_in('mt.sido', array('서울', '경기'));
        if (! empty($f['tag'])) $this->db->where('p.tag', $f['tag']);
        if (! empty($f['q'])) $this->db->group_start()->like('p.title', $f['q'])->or_like('p.body', $f['q'])->or_like('mt.gu', $f['q'])->or_like('mt.place', $f['q'])->group_end();
        if (! empty($f['when'])) {
            $dow = (int) date('N');
            if ($f['when'] === 'today') {
                $this->db->where('mt.meet_at >=', date('Y-m-d 00:00:00'))->where('mt.meet_at <=', date('Y-m-d 23:59:59'));
            } elseif ($f['when'] === 'weekend') {
                $start = $dow >= 6 ? date('Y-m-d') : date('Y-m-d', strtotime('+' . (6 - $dow) . ' days'));
                $end = date('Y-m-d', strtotime('+' . (7 - $dow) . ' days'));
                $this->db->where('mt.meet_at >=', $start . ' 00:00:00')->where('mt.meet_at <=', $end . ' 23:59:59');
            }
        }
        if (! empty($f['age']) && $f['age'] === '2030') $this->db->group_start()->where('mt.ages', '')->or_where('FIND_IN_SET(\'20s\', mt.ages) >', 0, FALSE)->or_where('FIND_IN_SET(\'30s\', mt.ages) >', 0, FALSE)->group_end();
        if (isset($f['fee']) && $f['fee'] !== '') {
            if ($f['fee'] === 'free') $this->db->where('mt.fee', 0);
            elseif ($f['fee'] === '10000') $this->db->where('mt.fee <=', 10000);
        }
    }

    /** 이 여행지(또는 축제)에 붙은 모집 중인 모임 (일시가 빠른 순) */
    public function for_place($contentid, $n = 3, $type = 'place')
    {
        $this->base(array('open' => 1));
        return $this->db->select(self::$COLS, FALSE)->where('p.ref_type', $type === 'festival' ? 'festival' : ($type === 'show' ? 'show' : 'place'))->where('p.ref_id', (string) $contentid)
            ->order_by('mt.meet_at', 'ASC')->limit((int) $n)->get()->result_array();
    }

    /** 모집 중인 웰니스 모임: 말머리가 '웰니스'이거나 웰니스 장소(place_themes w-…)에 붙은 모임 (일시가 빠른 순) */
    public function for_wellness($n = 4)
    {
        $this->base(array('open' => 1));
        $this->db->group_start()->where('p.tag', '웰니스');
        if ($this->db->table_exists('place_themes')) {
            $this->db->or_where("(p.ref_type = 'place' AND p.ref_id IN (SELECT contentid FROM place_themes WHERE theme LIKE 'w-%'))", NULL, FALSE);
        }
        $this->db->group_end();
        return $this->db->select(self::$COLS, FALSE)->order_by('mt.meet_at', 'ASC')->limit((int) $n)->get()->result_array();
    }

    public function count($f)
    {
        $this->base($f);
        return (int) $this->db->count_all_results();
    }

    /** 모집 중인 모임이 먼저(일시가 빠른 순), 마감·종료는 아래로 */
    public function lists($f, $page)
    {
        $this->base($f);
        $now = $this->db->escape(date('Y-m-d H:i:s'));
        $open = "(mt.closed = 0 AND mt.meet_at > $now)";
        return $this->db->select(self::$COLS, FALSE)->order_by('p.pinned', 'DESC')->order_by($open, 'DESC', FALSE)
            ->order_by("IF($open, mt.meet_at, NULL)", 'ASC', FALSE)->order_by('p.id', 'DESC')
            ->limit(self::PER_PAGE, (max(1, (int) $page) - 1) * self::PER_PAGE)->get()->result_array();
    }

    /** 모임 글 한 건 (모임 정보 + 참여 인원). 글이 숨김이어도 돌려줌 */
    public function find($post_id)
    {
        return $this->db->query("SELECT mt.*, (SELECT COUNT(*) FROM meetup_members mm WHERE mm.post_id = mt.post_id AND mm.status = 'joined') AS joined FROM meetups mt WHERE mt.post_id = ?", array((int) $post_id))->row_array();
    }

    public function save($post_id, $f)
    {
        if ($this->find($post_id)) $this->db->update('meetups', $f, array('post_id' => (int) $post_id));
        else $this->db->insert('meetups', $f + array('post_id' => (int) $post_id));
    }

    public function set_closed($post_id, $closed)
    {
        $this->db->update('meetups', array('closed' => $closed ? 1 : 0), array('post_id' => (int) $post_id));
    }

    // ------------------------------------------------------------ 참여 신청
    public function member_row($post_id, $member_id)
    {
        return $this->db->get_where('meetup_members', array('post_id' => (int) $post_id, 'member_id' => (int) $member_id))->row_array();
    }

    /** 방장용: 신청자 전체(상태 순) */
    public function applicants($post_id)
    {
        return $this->db->select('mm.*, m.nickname', FALSE)->from('meetup_members mm')->join('members m', 'm.id = mm.member_id')
            ->where('mm.post_id', (int) $post_id)->where_in('mm.status', array('pending', 'joined', 'rejected'))
            ->order_by("FIELD(mm.status, 'pending', 'joined', 'rejected')", '', FALSE)->order_by('mm.id', 'ASC')->get()->result_array();
    }

    public function joined_names($post_id)
    {
        return array_column($this->db->select('m.nickname', FALSE)->from('meetup_members mm')->join('members m', 'm.id = mm.member_id')
            ->where('mm.post_id', (int) $post_id)->where('mm.status', 'joined')->order_by('mm.id', 'ASC')->get()->result_array(), 'nickname');
    }

    private function joined_count($post_id)
    {
        return (int) $this->db->where(array('post_id' => (int) $post_id, 'status' => 'joined'))->count_all_results('meetup_members');
    }

    /**
     * 참여 신청. 정원 확인과 저장을 한 트랜잭션(모임 행 잠금)에서 해서 동시에 눌러도 정원을 넘지 않음.
     * @return array(ok, status('joined'|'pending'), msg, joined)
     */
    public function join($post_id, $member_id, $note)
    {
        $pid = (int) $post_id; $mid = (int) $member_id;
        $this->db->trans_start();
        $mt = $this->db->query('SELECT * FROM meetups WHERE post_id = ? FOR UPDATE', array($pid))->row_array();
        $joined = $this->joined_count($pid);
        $res = array('ok' => FALSE, 'status' => '', 'msg' => '', 'joined' => $joined);
        $ex = $this->member_row($pid, $mid);
        $st = $mt ? self::state($mt, $joined) : 'closed';
        if (! $mt || $st === 'closed' || $st === 'past') $res['msg'] = '모집이 마감된 모임이에요.';
        elseif ($ex && in_array($ex['status'], array('joined', 'pending'), TRUE)) $res['msg'] = '이미 신청한 모임이에요.';
        elseif ($ex && $ex['status'] === 'rejected') $res['msg'] = '이 모임은 방장이 신청을 받지 않았어요.';
        elseif ($st === 'full') $res['msg'] = '정원이 가득 찼어요.';
        else {
            $status = $mt['join_mode'] === 'approval' ? 'pending' : 'joined';
            $now = date('Y-m-d H:i:s');
            if ($ex) $this->db->update('meetup_members', array('status' => $status, 'note' => $note, 'updated_at' => $now), array('id' => $ex['id']));
            else $this->db->insert('meetup_members', array('post_id' => $pid, 'member_id' => $mid, 'status' => $status, 'note' => $note, 'created_at' => $now, 'updated_at' => $now));
            $res = array('ok' => TRUE, 'status' => $status, 'msg' => '', 'joined' => $joined + ($status === 'joined' ? 1 : 0));
        }
        $this->db->trans_complete();
        return $res;
    }

    /** 방장 승인/거절. @return array(ok, msg, joined) */
    public function decide($post_id, $member_id, $accept)
    {
        $pid = (int) $post_id;
        $this->db->trans_start();
        $mt = $this->db->query('SELECT * FROM meetups WHERE post_id = ? FOR UPDATE', array($pid))->row_array();
        $row = $this->member_row($pid, $member_id);
        $joined = $this->joined_count($pid);
        $res = array('ok' => FALSE, 'msg' => '처리할 신청이 없어요.', 'joined' => $joined);
        if ($mt && $row && $row['status'] === 'pending') {
            if ($accept && $joined >= (int) $mt['capacity']) {
                $res['msg'] = '정원이 가득 차서 수락할 수 없어요.';
            } else {
                $this->db->update('meetup_members', array('status' => $accept ? 'joined' : 'rejected', 'updated_at' => date('Y-m-d H:i:s')), array('id' => $row['id']));
                $res = array('ok' => TRUE, 'msg' => '', 'joined' => $joined + ($accept ? 1 : 0));
            }
        }
        $this->db->trans_complete();
        return $res;
    }

    /** 신청/참여 취소 (본인). 거절된 기록은 그대로 둠 */
    public function cancel($post_id, $member_id)
    {
        $row = $this->member_row($post_id, $member_id);
        if (! $row || ! in_array($row['status'], array('joined', 'pending'), TRUE)) return FALSE;
        $this->db->update('meetup_members', array('status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')), array('id' => $row['id']));
        return TRUE;
    }

    /** 내 모임: 내가 연 모임 + 신청/참여한 모임 */
    public function mine($member_id)
    {
        $mid = (int) $member_id;
        $this->db->from('board_posts p')->join('meetups mt', 'mt.post_id = p.id')->join('members m', 'm.id = p.member_id', 'left')->where('p.board', 'meetup')->where('p.member_id', $mid);
        $hosted = $this->db->select(self::$COLS . ', (SELECT COUNT(*) FROM meetup_members x WHERE x.post_id = p.id AND x.status = \'pending\') AS pending_cnt', FALSE)->order_by('mt.meet_at', 'DESC')->limit(50)->get()->result_array();
        $this->db->from('board_posts p')->join('meetups mt', 'mt.post_id = p.id')->join('members m', 'm.id = p.member_id', 'left')
            ->join('meetup_members me', 'me.post_id = p.id')->where('p.board', 'meetup')->where('me.member_id', $mid)->where_in('me.status', array('joined', 'pending', 'rejected'));
        $applied = $this->db->select(self::$COLS . ', me.status AS my_status', FALSE)->order_by('mt.meet_at', 'DESC')->limit(50)->get()->result_array();
        return array('hosted' => $hosted, 'applied' => $applied);
    }

    /** 모임 글이 지워질 때 호출: 참여자에게 알리고 모임 관련 행 삭제 */
    public function remove_post($post_id, $title)
    {
        if (! $this->ready()) return;
        $pid = (int) $post_id;
        $this->load->model('notification_model');
        foreach ($this->db->select('member_id')->where('post_id', $pid)->where_in('status', array('joined', 'pending'))->get('meetup_members')->result_array() as $r) {
            $this->notification_model->add($r['member_id'], 'meetup', '신청한 모임 「' . mb_substr($title, 0, 40) . '」이(가) 삭제됐어요.', 'community/meetup/mine');
        }
        $this->db->delete('meetup_members', array('post_id' => $pid));
        $this->db->delete('meetups', array('post_id' => $pid));
        $this->db->update('meetup_wishes', array('post_id' => NULL, 'status' => 'open'), array('post_id' => $pid));
    }

    // ------------------------------------------------------------ 모임 요청(역제안)
    public function wishes($limit = 60)
    {
        $rows = $this->db->select("w.*, m.nickname, (SELECT COUNT(*) FROM meetup_wishes c WHERE c.parent_id = w.id) AS extra", FALSE)->from('meetup_wishes w')->join('members m', 'm.id = w.member_id')
            ->where('w.parent_id', 0)->where('w.status', 'open')->where('m.status', 'active')->where('w.created_at >=', date('Y-m-d H:i:s', time() - 30 * 86400))
            ->order_by('w.id', 'DESC')->limit((int) $limit)->get()->result_array();
        foreach ($rows as &$r) $r['supporters'] = 1 + (int) $r['extra'];
        return $rows;
    }

    public function wish($id)
    {
        return $this->db->get_where('meetup_wishes', array('id' => (int) $id))->row_array();
    }

    public function wishes_today($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('meetup_wishes');
    }

    public function add_wish($member_id, $parent_id, $sido, $tag, $text, $when)
    {
        $this->db->insert('meetup_wishes', array('member_id' => (int) $member_id, 'parent_id' => (int) $parent_id, 'sido' => $sido, 'tag' => $tag,
            'wish_text' => $text, 'when_text' => $when, 'status' => 'open', 'notified' => 0, 'created_at' => date('Y-m-d H:i:s')));
        return (int) $this->db->insert_id();
    }

    /** 이미 이 요청(원 요청 포함)에 참여한 회원인지 */
    public function wish_supported($parent_id, $member_id)
    {
        $p = $this->wish($parent_id);
        if ($p && (int) $p['member_id'] === (int) $member_id) return TRUE;
        return $this->db->where(array('parent_id' => (int) $parent_id, 'member_id' => (int) $member_id))->count_all_results('meetup_wishes') > 0;
    }

    /** 요청 한 묶음의 회원 번호들 (원 요청자 포함, 중복 없음) */
    public function wish_members($parent_id)
    {
        $p = $this->wish($parent_id);
        if (! $p) return array();
        $ids = array((int) $p['member_id']);
        foreach ($this->db->select('member_id')->get_where('meetup_wishes', array('parent_id' => (int) $parent_id))->result_array() as $r) $ids[] = (int) $r['member_id'];
        return array_values(array_unique($ids));
    }

    public function wish_mark_notified($parent_id)
    {
        $this->db->update('meetup_wishes', array('notified' => 1), array('id' => (int) $parent_id));
    }

    /** 요청에서 모임이 열림: 요청 묶음을 완료 처리하고 요청한 회원 번호들을 돌려줌 */
    public function wish_done($parent_id, $post_id)
    {
        $ids = $this->wish_members($parent_id);
        $this->db->update('meetup_wishes', array('status' => 'done', 'post_id' => (int) $post_id), array('id' => (int) $parent_id));
        $this->db->update('meetup_wishes', array('status' => 'done', 'post_id' => (int) $post_id), array('parent_id' => (int) $parent_id));
        return $ids;
    }

    public function delete_wish($id, $member_id)
    {
        $w = $this->wish($id);
        if (! $w || (int) $w['member_id'] !== (int) $member_id) return FALSE;
        if ((int) $w['parent_id'] === 0) $this->db->delete('meetup_wishes', array('parent_id' => (int) $id));
        $this->db->delete('meetup_wishes', array('id' => (int) $id));
        return TRUE;
    }

    // ------------------------------------------------------------ 키워드 알림
    public function alerts($member_id)
    {
        return $this->db->order_by('id', 'ASC')->get_where('meetup_alerts', array('member_id' => (int) $member_id))->result_array();
    }

    public function add_alert($member_id, $sido, $tag, $keyword)
    {
        $this->db->insert('meetup_alerts', array('member_id' => (int) $member_id, 'sido' => $sido, 'tag' => $tag, 'keyword' => $keyword, 'created_at' => date('Y-m-d H:i:s')));
    }

    public function delete_alert($id, $member_id)
    {
        $this->db->delete('meetup_alerts', array('id' => (int) $id, 'member_id' => (int) $member_id));
        return $this->db->affected_rows() > 0;
    }

    /** 새 모임 글과 조건이 맞는 알림 신청 회원 번호들 (글쓴이 제외, 중복 없음) */
    public function alert_targets($author_id, $sido, $tag, $text)
    {
        $ids = array();
        foreach ($this->db->query('SELECT a.* FROM meetup_alerts a JOIN members m ON m.id = a.member_id WHERE m.status = \'active\' AND a.member_id <> ?', array((int) $author_id))->result_array() as $a) {
            if ($a['sido'] !== '' && $a['sido'] !== $sido) continue;
            if ($a['tag'] !== '' && $a['tag'] !== $tag) continue;
            if ($a['keyword'] !== '' && mb_stripos($text, $a['keyword']) === FALSE) continue;
            $ids[(int) $a['member_id']] = TRUE;
        }
        return array_keys($ids);
    }

    // ------------------------------------------------------------ 탈퇴
    public function delete_by_member($member_id)
    {
        if (! $this->ready()) return;
        $mid = (int) $member_id;
        $this->db->delete('meetup_members', array('member_id' => $mid));
        $this->db->delete('meetup_alerts', array('member_id' => $mid));
        foreach ($this->db->select('id')->get_where('meetup_wishes', array('member_id' => $mid, 'parent_id' => 0))->result_array() as $r) $this->db->delete('meetup_wishes', array('parent_id' => (int) $r['id']));
        $this->db->delete('meetup_wishes', array('member_id' => $mid));
    }
}
