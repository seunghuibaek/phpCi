<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Diary_model extends CI_Model
{
    const PER_PAGE = 12;

    // ------------------------------------------------------------ 이야기
    private function base_query()
    {
        return $this->db->select('d.*, m.nickname, ' . member_icon_col() . ', m.status AS member_status, (SELECT COUNT(*) FROM diary_comments c WHERE c.diary_id = d.id AND c.hidden = 0) AS comment_count, (SELECT name FROM diary_categories dc WHERE dc.id = d.category_id) AS category_name', FALSE)->from('diaries d')->join('members m', 'm.id = d.member_id', 'inner');
    }

    public function find($id)
    {
        return $this->base_query()->where('d.id', (int) $id)->get()->row_array();
    }

    /** 연(·월) 필터를 날짜 범위 조건으로. $y 가 0 이면 전체 */
    private function apply_period($y, $m)
    {
        $y = (int) $y; $m = (int) $m;
        if ($y < 2000 || $y > 2100) return;
        if ($m >= 1 && $m <= 12) {
            $start = sprintf('%04d-%02d-01', $y, $m);
            $end = date('Y-m-d', strtotime($start . ' +1 month'));
        } else {
            $start = sprintf('%04d-01-01', $y);
            $end = sprintf('%04d-01-01', $y + 1);
        }
        $this->db->where('d.diary_date >=', $start)->where('d.diary_date <', $end);
    }

    /** 주제 필터: 이야기의 topics(쉼표 목록)에 해당 주제가 들어 있는 글 */
    private function apply_topic($t)
    {
        $t = (string) $t;
        if ($t === '') return;
        $this->db->where('FIND_IN_SET(' . $this->db->escape($t) . ', d.topics) > 0', NULL, FALSE);
    }

    /** 카테고리 필터: 카테고리는 회원마다 따로라서 그 회원의 글만 나옴 */
    private function apply_category($c)
    {
        $c = (int) $c;
        if ($c > 0) $this->db->where('d.category_id', $c);
    }

    /** 카테고리 정보 (이름·주인). 없으면 NULL */
    public function category_info($id)
    {
        return $this->db->select('c.id, c.name, c.member_id, m.nickname')->from('diary_categories c')->join('members m', 'm.id = c.member_id')->where('c.id', (int) $id)->get()->row_array();
    }

    /** 공개 이야기만 (탈퇴·차단 회원 글은 제외). 이야기 날짜 최신순 */
    public function list_public($page, $y = 0, $m = 0, $t = '', $c = 0)
    {
        $this->base_query()->where('d.visibility', 'public')->where('m.status', 'active')->where('d.hidden', 0);
        $this->apply_period($y, $m);
        $this->apply_topic($t);
        $this->apply_category($c);
        return $this->db->order_by('d.diary_date', 'DESC')->order_by('d.id', 'DESC')->limit(self::PER_PAGE, max(0, ((int) $page - 1)) * self::PER_PAGE)->get()->result_array();
    }

    /** 사이트맵용: 색인을 허용하는 공개 이야기 (비공개·숨김·차단된 회원 글 제외) */
    public function sitemap_rows($limit = 2000)
    {
        return $this->db->select('d.id, d.created_at, d.updated_at')->from('diaries d')->join('members m', 'm.id = d.member_id')
            ->where('d.visibility', 'public')->where('m.status', 'active')->where('d.hidden', 0)
            ->order_by('d.id', 'DESC')->limit((int) $limit)->get()->result_array();
    }

    public function count_public($y = 0, $m = 0, $t = '', $c = 0)
    {
        $this->db->from('diaries d')->join('members m', 'm.id = d.member_id')->where('d.visibility', 'public')->where('m.status', 'active')->where('d.hidden', 0);
        $this->apply_period($y, $m);
        $this->apply_topic($t);
        $this->apply_category($c);
        return (int) $this->db->count_all_results();
    }

    public function list_by_member($member_id, $page, $per = self::PER_PAGE, $y = 0, $m = 0, $t = '', $c = 0)
    {
        $this->base_query()->where('d.member_id', (int) $member_id);
        $this->apply_period($y, $m);
        $this->apply_topic($t);
        $this->apply_category($c);
        return $this->db->order_by('d.diary_date', 'DESC')->order_by('d.id', 'DESC')->limit($per, max(0, ((int) $page - 1)) * $per)->get()->result_array();
    }

    public function count_by_member($member_id, $y = 0, $m = 0, $t = '', $c = 0)
    {
        $this->db->from('diaries d')->where('d.member_id', (int) $member_id);
        $this->apply_period($y, $m);
        $this->apply_topic($t);
        $this->apply_category($c);
        return (int) $this->db->count_all_results();
    }

    /** 기간 요약용: 이 회원의 이야기 한 편씩의 기분·주제 (주제 필터는 적용하지 않음) */
    public function context_rows($member_id, $y = 0, $m = 0)
    {
        $this->db->select('d.mood, d.topics')->from('diaries d')->where('d.member_id', (int) $member_id);
        $this->apply_period($y, $m);
        return $this->db->get()->result_array();
    }

    /**
     * 연·월별 이야기 수 (보기 필터용): array(연 => array(월 => 편수)), 최신 연도부터
     * $member_id 가 있으면 그 회원의 모든 이야기, 없으면 공개 이야기만
     */
    public function period_counts($member_id = 0)
    {
        $this->db->select('YEAR(d.diary_date) y, MONTH(d.diary_date) m, COUNT(*) c', FALSE)->from('diaries d');
        if ($member_id) {
            $this->db->where('d.member_id', (int) $member_id);
        } else {
            $this->db->join('members mm', 'mm.id = d.member_id')->where('d.visibility', 'public')->where('mm.status', 'active')->where('d.hidden', 0);
        }
        $rows = $this->db->group_by(array('YEAR(d.diary_date)', 'MONTH(d.diary_date)'))->order_by('y', 'DESC')->order_by('m', 'DESC')->get()->result_array();
        $out = array();
        foreach ($rows as $r) $out[(int) $r['y']][(int) $r['m']] = (int) $r['c'];
        return $out;
    }

    public function insert($data)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->insert('diaries', $data + array('created_at' => $now, 'updated_at' => $now));
        return (int) $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->update('diaries', $data + array('updated_at' => date('Y-m-d H:i:s')), array('id' => (int) $id));
    }

    /** 글과 사진을 함께 삭제. 지워야 할 사진 경로 목록을 돌려줌(파일 삭제는 호출자가) */
    public function delete($id)
    {
        $paths = array_column($this->db->select('path')->get_where('diary_images', array('diary_id' => (int) $id))->result_array(), 'path');
        $this->db->delete('diary_images', array('diary_id' => (int) $id));
        $this->delete_drafts_of_diary($id);
        $this->load->model('comment_model');
        $this->comment_model->delete_for_diary($id);
        $this->db->delete('diary_reads', array('diary_id' => (int) $id));
        $this->db->delete('diaries', array('id' => (int) $id));
        return $paths;
    }

    /** 운영자/신고 누적으로 숨기기·되돌리기 */
    public function set_hidden($id, $hidden, $reason = NULL)
    {
        $this->db->update('diaries', array('hidden' => $hidden ? 1 : 0, 'hidden_reason' => $hidden ? $reason : NULL), array('id' => (int) $id));
    }

    // ------------------------------------------------------------ 임시저장
    const DRAFT_KEEP_DAYS = 30;     // 이 기간이 지난 임시저장은 지움
    const DRAFT_MAX_PER_MEMBER = 20;

    /** 임시저장 1건 (diary_id 0 = 새 글) 또는 NULL */
    public function get_draft($member_id, $diary_id = 0)
    {
        return $this->db->get_where('diary_drafts', array('member_id' => (int) $member_id, 'diary_id' => (int) $diary_id))->row_array();
    }

    /** 같은 칸(회원+글)이 있으면 덮어씀 */
    public function save_draft($member_id, $diary_id, $data)
    {
        $member_id = (int) $member_id; $diary_id = (int) $diary_id;
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            'INSERT INTO diary_drafts (member_id, diary_id, diary_date, title, body, mood, visibility, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE diary_date = VALUES(diary_date), title = VALUES(title), body = VALUES(body), mood = VALUES(mood), visibility = VALUES(visibility), updated_at = VALUES(updated_at)',
            array($member_id, $diary_id, $data['diary_date'], $data['title'], $data['body'], $data['mood'], $data['visibility'], $now)
        );
        // 오래된 것·너무 많은 것 정리
        $this->db->query('DELETE FROM diary_drafts WHERE updated_at < ?', array(date('Y-m-d H:i:s', strtotime('-' . self::DRAFT_KEEP_DAYS . ' days'))));
        $extra = $this->db->query('SELECT id FROM diary_drafts WHERE member_id = ? ORDER BY updated_at DESC LIMIT 100 OFFSET ' . self::DRAFT_MAX_PER_MEMBER, array($member_id))->result_array();
        foreach ($extra as $e) $this->db->delete('diary_drafts', array('id' => (int) $e['id']));
        return $now;
    }

    public function delete_draft($member_id, $diary_id = 0)
    {
        $this->db->delete('diary_drafts', array('member_id' => (int) $member_id, 'diary_id' => (int) $diary_id));
    }

    /** 이야기를 지우면 그 글의 수정 중 임시저장도 */
    public function delete_drafts_of_diary($diary_id)
    {
        if ((int) $diary_id > 0) $this->db->delete('diary_drafts', array('diary_id' => (int) $diary_id));
    }

    /** 내용이 있는 '새 글' 임시저장이 있는지 (마이페이지·내 이야기의 이어 쓰기 안내용) */
    public function pending_new_draft($member_id)
    {
        $d = $this->get_draft($member_id, 0);
        if (! $d) return NULL;
        $has_text = trim(strip_tags((string) $d['body'])) !== '' || strpos((string) $d['body'], '<img') !== FALSE;
        return ($d['title'] !== '' || $has_text) ? $d : NULL;
    }

    // ------------------------------------------------------------ 사진
    /** 이 회원이 올린 사진: path => array(width, height) */
    public function member_images($member_id)
    {
        $out = array();
        foreach ($this->db->select('path, width, height')->get_where('diary_images', array('member_id' => (int) $member_id))->result_array() as $r) {
            $out[$r['path']] = array('width' => (int) $r['width'], 'height' => (int) $r['height']);
        }
        return $out;
    }

    public function add_image($member_id, $img)
    {
        $this->db->insert('diary_images', array(
            'member_id' => (int) $member_id, 'diary_id' => NULL, 'path' => $img['path'],
            'width' => (int) $img['width'], 'height' => (int) $img['height'], 'bytes' => (int) $img['bytes'], 'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function image_usage($member_id)
    {
        $r = $this->db->query('SELECT COALESCE(SUM(bytes),0) b, SUM(created_at >= ?) today FROM diary_images WHERE member_id = ?', array(date('Y-m-d 00:00:00'), (int) $member_id))->row_array();
        return array('bytes' => (int) $r['b'], 'today' => (int) $r['today']);
    }

    /**
     * 저장 후 사진 연결 정리: 본문에 쓴 사진은 이 글에 연결하고,
     * 이 글에 연결돼 있었지만 본문에서 빠진 사진은 삭제 대상으로 돌려줌.
     * (다른 글에 연결된 사진을 가져다 쓴 경우는 연결하지 않고 그대로 둠)
     */
    public function sync_images($diary_id, $member_id, $used_paths)
    {
        $diary_id = (int) $diary_id; $member_id = (int) $member_id;
        foreach ($used_paths as $p) {
            $this->db->query('UPDATE diary_images SET diary_id = ? WHERE member_id = ? AND path = ? AND (diary_id IS NULL OR diary_id = ?)', array($diary_id, $member_id, $p, $diary_id));
        }
        $gone = array();
        foreach ($this->db->select('path')->get_where('diary_images', array('diary_id' => $diary_id, 'member_id' => $member_id))->result_array() as $r) {
            if (! in_array($r['path'], $used_paths, TRUE)) $gone[] = $r['path'];
        }
        foreach ($gone as $p) $this->db->delete('diary_images', array('path' => $p));
        return $gone;
    }

    /** 올리기만 하고 글에 쓰지 않은 채 하루가 지난 사진 */
    public function stale_images($member_id)
    {
        $cut = date('Y-m-d H:i:s', strtotime('-1 day'));
        $where = array('member_id' => (int) $member_id, 'diary_id' => NULL, 'created_at <' => $cut);
        if ($this->db->field_exists('board_post_id', 'diary_images')) $where['board_post_id'] = NULL;   // 게시판 글에 붙은 사진은 건드리지 않음
        $rows = $this->db->select('path')->get_where('diary_images', $where)->result_array();
        // 임시저장 글이 쓰고 있는 사진은 하루가 지나도 남겨 둠 (불러오기 했을 때 사진이 사라지지 않게)
        $bodies = array_column($this->db->select('body')->get_where('diary_drafts', array('member_id' => (int) $member_id))->result_array(), 'body');
        if ($this->db->table_exists('board_drafts')) $bodies = array_merge($bodies, array_column($this->db->select('body')->get_where('board_drafts', array('member_id' => (int) $member_id))->result_array(), 'body'));
        $gone = array();
        foreach ($rows as $r) {
            foreach ($bodies as $b) if (strpos($b, $r['path']) !== FALSE) continue 2;
            $this->db->delete('diary_images', array('path' => $r['path']));
            $gone[] = $r['path'];
        }
        return $gone;
    }

    /** 회원 탈퇴 등으로 이 회원의 이야기·사진을 모두 삭제. 지워야 할 파일 경로를 돌려줌 */
    public function delete_all_of_member($member_id)
    {
        $paths = array_column($this->db->select('path')->get_where('diary_images', array('member_id' => (int) $member_id))->result_array(), 'path');
        $this->db->delete('diary_images', array('member_id' => (int) $member_id));
        $this->db->delete('diary_drafts', array('member_id' => (int) $member_id));
        $this->load->model('comment_model');
        foreach (array_column($this->db->select('id')->get_where('diaries', array('member_id' => (int) $member_id))->result_array(), 'id') as $did) {
            $this->comment_model->delete_for_diary($did);
            $this->db->delete('diary_reads', array('diary_id' => (int) $did));
        }
        $this->db->delete('diary_reads', array('reader_key' => 'm' . (int) $member_id));
        $this->db->delete('diaries', array('member_id' => (int) $member_id));
        $this->db->delete('diary_categories', array('member_id' => (int) $member_id));
        return $paths;
    }

    // ------------------------------------------------------------ 카테고리 (회원이 직접 만들고 글쓰기에서 선택)
    const CATEGORY_MAX = 20;       // 회원 한 명이 만들 수 있는 개수
    const CATEGORY_NAME_MAX = 20;  // 이름 길이

    public function categories($member_id)
    {
        return $this->db->order_by('name', 'ASC')->get_where('diary_categories', array('member_id' => (int) $member_id))->result_array();
    }

    /** 내 카테고리 번호인지 확인해 번호를 돌려줌 (남의 것이거나 없으면 NULL) */
    public function own_category($member_id, $category_id)
    {
        $id = (int) $category_id;
        if ($id < 1) return NULL;
        return $this->db->where('id', $id)->where('member_id', (int) $member_id)->count_all_results('diary_categories') > 0 ? $id : NULL;
    }

    public function category_count($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->count_all_results('diary_categories');
    }

    /** 같은 이름이 이미 있으면 그 번호를, 없으면 새로 만들어 번호를 돌려줌 */
    public function category_by_name($member_id, $name)
    {
        $row = $this->db->select('id')->get_where('diary_categories', array('member_id' => (int) $member_id, 'name' => $name))->row_array();
        if ($row) return (int) $row['id'];
        $this->db->query('INSERT IGNORE INTO diary_categories (member_id, name, created_at) VALUES (?, ?, ?)', array((int) $member_id, $name, date('Y-m-d H:i:s')));
        $row = $this->db->select('id')->get_where('diary_categories', array('member_id' => (int) $member_id, 'name' => $name))->row_array();
        return $row ? (int) $row['id'] : NULL;
    }

    /** 카테고리 한 개 (내 것만). 없으면 NULL */
    public function own_category_row($member_id, $category_id)
    {
        return $this->db->get_where('diary_categories', array('id' => (int) $category_id, 'member_id' => (int) $member_id))->row_array();
    }

    /** 내 카테고리 목록과 이야기 수(비공개 포함, 이름순) */
    public function categories_with_count($member_id)
    {
        return $this->db->query('SELECT c.id, c.name, COUNT(d.id) AS cnt FROM diary_categories c LEFT JOIN diaries d ON d.category_id = c.id WHERE c.member_id = ? GROUP BY c.id, c.name ORDER BY c.name ASC', array((int) $member_id))->result_array();
    }

    /** 이름 바꾸기. 같은 이름이 이미 있으면 FALSE */
    public function rename_category($member_id, $category_id, $name)
    {
        $dup = $this->db->where('member_id', (int) $member_id)->where('name', $name)->where('id !=', (int) $category_id)->count_all_results('diary_categories');
        if ($dup > 0) return FALSE;
        $this->db->update('diary_categories', array('name' => $name), array('id' => (int) $category_id, 'member_id' => (int) $member_id));
        return TRUE;
    }

    /** 카테고리 삭제: 그 카테고리의 이야기는 지우지 않고 "카테고리 없음"으로 바꿈. 바뀐 이야기 수를 돌려줌 */
    public function delete_category($member_id, $category_id)
    {
        $cid = (int) $category_id; $mid = (int) $member_id;
        $n = (int) $this->db->where('category_id', $cid)->where('member_id', $mid)->count_all_results('diaries');
        $this->db->update('diaries', array('category_id' => NULL), array('category_id' => $cid, 'member_id' => $mid));
        $this->db->delete('diary_categories', array('id' => $cid, 'member_id' => $mid));
        return $n;
    }

    // ------------------------------------------------------------ 이야기별 읽은 사람 수 (공개 이야기만 보여 줌)
    /** 읽은 사람 한 명을 기록 (같은 사람은 한 번만). $key: 회원은 'm번호', 비회원은 'g해시' */
    public function record_read($diary_id, $key)
    {
        $this->db->query('INSERT IGNORE INTO diary_reads (diary_id, reader_key, created_at) VALUES (?, ?, ?)', array((int) $diary_id, $key, date('Y-m-d H:i:s')));
    }

    /** 내 공개 이야기를 읽은 사람 수 (이야기가 여러 편이어도 같은 사람은 한 명): array(today, yesterday, total, posts)
     *  today·yesterday 는 그날 처음 읽은 사람 기준 */
    public function my_read_summary($member_id)
    {
        $t0 = date('Y-m-d 00:00:00'); $y0 = date('Y-m-d 00:00:00', strtotime('-1 day'));
        $r = $this->db->query(
            'SELECT COUNT(DISTINCT r.reader_key) AS total,'
            . ' COUNT(DISTINCT CASE WHEN r.created_at >= ? THEN r.reader_key END) AS today,'
            . ' COUNT(DISTINCT CASE WHEN r.created_at >= ? AND r.created_at < ? THEN r.reader_key END) AS yesterday'
            . " FROM diary_reads r JOIN diaries d ON d.id = r.diary_id WHERE d.member_id = ? AND d.visibility = 'public' AND d.hidden = 0",
            array($t0, $y0, $t0, (int) $member_id))->row_array();
        $posts = (int) $this->db->query("SELECT COUNT(*) c FROM diaries WHERE member_id = ? AND visibility = 'public' AND hidden = 0", array((int) $member_id))->row()->c;
        return array('today' => (int) $r['today'], 'yesterday' => (int) $r['yesterday'], 'total' => (int) $r['total'], 'posts' => $posts);
    }

    public function read_count($diary_id)
    {
        return (int) $this->db->where('diary_id', (int) $diary_id)->count_all_results('diary_reads');
    }

    // ------------------------------------------------------------ 사이드바 (카테고리·주제·최근 글·최근 댓글·내 활동)
    /** 카테고리별 글 수. $all=TRUE(내 것)면 비공개 포함·빈 카테고리도, 아니면 공개 글이 있는 카테고리만 */
    public function side_categories($owner_id, $all)
    {
        $join = $all ? '' : " AND d.visibility = 'public' AND d.hidden = 0";
        $sql = 'SELECT c.id, c.name, COUNT(d.id) AS cnt FROM diary_categories c LEFT JOIN diaries d ON d.category_id = c.id' . $join
             . ' WHERE c.member_id = ? GROUP BY c.id, c.name' . ($all ? '' : ' HAVING cnt > 0') . ' ORDER BY c.name ASC';
        return $this->db->query($sql, array((int) $owner_id))->result_array();
    }

    public function side_total($owner_id, $all)
    {
        $w = $all ? '' : " AND visibility = 'public' AND hidden = 0";
        return (int) $this->db->query('SELECT COUNT(*) c FROM diaries WHERE member_id = ?' . $w, array((int) $owner_id))->row()->c;
    }

    public function member_nickname($id)
    {
        $r = $this->db->select('nickname')->get_where('members', array('id' => (int) $id, 'status' => 'active'))->row_array();
        return $r ? $r['nickname'] : '';
    }

    /** 주제 모음: array(주제 => 글 수), 많은 순 12개. $member_id=0 이면 공개 글 전체. 최근 300편 기준 */
    public function side_topics($member_id)
    {
        if ($member_id) {
            $rows = $this->db->query('SELECT topics FROM diaries WHERE member_id = ? AND topics IS NOT NULL ORDER BY diary_date DESC, id DESC LIMIT 300', array((int) $member_id))->result_array();
        } else {
            $rows = $this->db->query("SELECT d.topics FROM diaries d JOIN members m ON m.id = d.member_id WHERE d.visibility = 'public' AND d.hidden = 0 AND m.status = 'active' AND d.topics IS NOT NULL ORDER BY d.diary_date DESC, d.id DESC LIMIT 300")->result_array();
        }
        $count = array();
        foreach ($rows as $r) foreach (explode(',', (string) $r['topics']) as $t) {
            $t = trim($t);
            if ($t !== '' && Diary_context::is_topic($t)) $count[$t] = isset($count[$t]) ? $count[$t] + 1 : 1;
        }
        arsort($count);
        return array_slice($count, 0, 12, TRUE);
    }

    /** 최근 글. $owner_id 가 있으면 그 회원 글(내 것이면 비공개 포함), 없으면 공개 글 전체 */
    public function side_recent($owner_id, $all, $limit = 5)
    {
        if ($owner_id) {
            $where = 'd.member_id = ?' . ($all ? '' : " AND d.visibility = 'public' AND d.hidden = 0");
            $args = array((int) $owner_id);
        } else {
            $where = "d.visibility = 'public' AND d.hidden = 0";
            $args = array();
        }
        $sql = "SELECT d.id, d.title, d.diary_date, d.visibility, m.nickname FROM diaries d JOIN members m ON m.id = d.member_id WHERE m.status = 'active' AND " . $where
             . ' ORDER BY d.diary_date DESC, d.id DESC LIMIT ' . (int) $limit;
        return $this->db->query($sql, $args)->result_array();
    }

    /** 최근 댓글 (공개되어 있고 숨김이 아닌 글의 댓글만). $owner_id 가 있으면 그 회원의 글에 달린 것만 */
    public function side_comments($owner_id, $limit = 5)
    {
        $sql = "SELECT c.id, c.body, d.id AS diary_id, d.title, cm.nickname FROM diary_comments c"
             . ' JOIN diaries d ON d.id = c.diary_id JOIN members dm ON dm.id = d.member_id JOIN members cm ON cm.id = c.member_id'
             . " WHERE d.visibility = 'public' AND d.hidden = 0 AND c.hidden = 0 AND dm.status = 'active' AND cm.status = 'active'"
             . ($owner_id ? ' AND d.member_id = ?' : '') . ' ORDER BY c.id DESC LIMIT ' . (int) $limit;
        return $this->db->query($sql, $owner_id ? array((int) $owner_id) : array())->result_array();
    }

    /** 내 활동 요약 */
    public function member_stats($member_id)
    {
        $mid = (int) $member_id;
        $from = date('Y-m-01'); $to = date('Y-m-01', strtotime('+1 month'));
        $r = $this->db->query("SELECT COUNT(*) total, COALESCE(SUM(visibility = 'public'), 0) pub, COALESCE(SUM(diary_date >= ? AND diary_date < ?), 0) month FROM diaries WHERE member_id = ?", array($from, $to, $mid))->row_array();
        $c = (int) $this->db->query('SELECT COUNT(*) c FROM diary_comments WHERE member_id = ?', array($mid))->row()->c;
        return array('total' => (int) $r['total'], 'public' => (int) $r['pub'], 'month' => (int) $r['month'], 'comments' => $c);
    }

    // ------------------------------------------------------------ 표시
    /** 저장된 본문(상대 경로 이미지)을 화면용 절대 주소로 */
    /** $wrap=TRUE: 보여 주는 화면용 (영상 iframe 을 반응형 틀로 감쌈). 에디터에 다시 넣을 때는 FALSE */
    public function display_html($body, $wrap = FALSE)
    {
        if (! class_exists('Html_sanitizer', FALSE)) require_once APPPATH . 'libraries/Html_sanitizer.php';   // 라이브러리를 아직 불러오지 않은 화면(글 보기)에서도 쓸 수 있게
        $html = str_replace('src="uploads/diary/', 'src="' . base_url('uploads/diary/'), (string) $body);
        return $wrap ? Html_sanitizer::wrap_videos($html) : $html;
    }
}
