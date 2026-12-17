<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 커뮤니티 게시판: boards(게시판 목록) + board_posts(모든 게시판의 글) + board_comments
 * 신고는 reports 테이블을 target_type 'bpost' | 'bcomment' 로 함께 씁니다. 운영자 글(공지)은 member_id = 0.
 */
class Board_model extends CI_Model
{
    const PER_PAGE = 20;
    const COMMENT_MAX = 500;
    const COMMENT_GAP = 10;      // 같은 회원의 연속 댓글 최소 간격(초)
    const COMMENT_DAILY = 50;
    const POST_GAP = 30;         // 연속 글쓰기 최소 간격(초)
    const POST_DAILY = 20;
    const RESERVED_TAG = '공지';  // 운영자만 쓰는 말머리
    const INDEX_BOARDS = array('free', 'review', 'travel');   // 개별 글도 검색엔진 색인을 허용하는 게시판 (나머지 게시판 글은 noindex)
    const INDEX_MIN_TEXT = array('free' => 200);               // 게시판별 색인 최소 본문 길이(태그 뺀 글자 수). 짧은 잡담 글은 색인하지 않음

    private $ready = NULL;
    private $boards = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('boards') && $this->db->table_exists('board_posts') && $this->db->table_exists('board_comments');
        return $this->ready;
    }

    // ------------------------------------------------------------ 본문(에디터 HTML)
    /** is_html 칸이 있는가 (migrate_board_editor.sql 을 실행했는가). 없으면 에디터 대신 일반 입력칸을 씀 */
    public function editor_ready()
    {
        static $ok = NULL;
        if ($ok === NULL) $ok = $this->ready() && $this->db->field_exists('is_html', 'board_posts') && $this->db->table_exists('board_drafts')
            && $this->db->table_exists('diary_images') && $this->db->field_exists('board_post_id', 'diary_images');
        return $ok;
    }

    /** 본문 안의 상대 사진 주소를 화면용 절대 주소로 (이야기와 같은 방식) */
    public static function fix_src($html)
    {
        return str_replace('src="uploads/diary/', 'src="' . base_url('uploads/diary/'), (string) $html);
    }

    /**
     * 에디터가 보낸 본문을 정리: 일반 글자면 문단으로 바꾸고, 허용된 태그만 남기고, 비속어·광고 링크·연락처를 가림.
     * @return array(html, text(태그 뺀 글자), hits(가린 횟수))
     */
    public function prepare_body($raw, $member_id)
    {
        $raw = (string) $raw;
        if ($raw === strip_tags($raw)) {   // 태그가 하나도 없으면 줄바꿈 기준으로 문단 만들기 (에디터를 못 불러온 경우)
            $paras = array();
            foreach (preg_split("/\n/", trim($raw)) as $line) $paras[] = '<p>' . ($line === '' ? '<br>' : htmlspecialchars($line, ENT_QUOTES, 'UTF-8')) . '</p>';
            $raw = implode('', $paras);
        }
        $this->load->library(array('html_sanitizer', 'content_filter'));
        $this->load->model('diary_model');
        $clean = $this->html_sanitizer->clean($raw, $this->diary_model->member_images((int) $member_id), base_url());   // 사진은 본인이 올린 것만 남음
        $f = $this->content_filter->filter_html($clean['html']);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(array('</p>', '<br>', '</li>', '</h2>', '</h3>', '</h4>'), ' ', preg_replace('~<iframe\b[^>]*></iframe>~', ' [영상] ', $f['html']))), ENT_QUOTES, 'UTF-8')));
        return array('html' => $f['html'], 'text' => $text, 'hits' => $f['hits'], 'images' => $clean['images']);
    }

    /** 본문 글자 수 (HTML 태그·연속 공백 뺀 것) */
    public static function text_length($body)
    {
        return mb_strlen(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $body), ENT_QUOTES, 'UTF-8'))));
    }

    /**
     * 개별 글을 검색엔진에 내보낼지: INDEX_BOARDS 게시판의 숨김 아닌 글(탈퇴 회원 글 제외)이고,
     * INDEX_MIN_TEXT 에 기준이 있는 게시판이면 본문이 그 길이 이상일 때만. 글 화면과 sitemap.xml 이 같이 씀.
     * $p: board, body, hidden, member_status
     */
    public static function post_indexable($p)
    {
        if (! in_array($p['board'], self::INDEX_BOARDS, TRUE) || (int) $p['hidden'] !== 0 || $p['member_status'] !== 'active') return FALSE;
        $min = self::INDEX_MIN_TEXT;
        return ! isset($min[$p['board']]) || self::text_length($p['body']) >= $min[$p['board']];
    }

    /** 글에 붙은 대상(후기·공유)의 주소 / 아이콘 / 이름 */
    public static function ref_url($type, $id)
    {
        switch ($type) {
            case 'show': return 'show/' . $id;
            case 'movie': return 'movies/' . $id;
            case 'test': return $id === 'lotto' ? 'lotto' : ($id === 'ladder' ? 'game/ladder' : 'test/' . $id);
            case 'place': return 'travel/place/' . $id;
            case 'festival': return 'travel/festival/' . $id;
            case 'daily': return 'daily/' . $id;
            case 'fortune': return $id === 'today' ? 'today' : 'today/' . $id;
            case 'game':
                $CI =& get_instance();
                $CI->load->library('game_records');
                $info = $CI->game_records->parse($id);
                return $info ? $info['def']['url'] : 'play';
        }
        return '';
    }

    public static function ref_icon($type)
    {
        $m = array('show' => '🎭', 'movie' => '🎬', 'test' => '🧩', 'game' => '🏆', 'place' => '📍', 'festival' => '🎪', 'daily' => '🧩', 'fortune' => '🔮');
        return isset($m[$type]) ? $m[$type] : '🔗';
    }

    public static function ref_label($type)
    {
        $m = array('show' => '공연', 'movie' => '영화', 'test' => '테스트', 'game' => '게임', 'place' => '여행지', 'festival' => '축제', 'daily' => '데일리 퀴즈', 'fortune' => '운세');
        return isset($m[$type]) ? $m[$type] : '';
    }

    /** 놀이터·운세 공유 글 뱃지 (피드에서 일반 글과 구분): array(글자, css 클래스) 또는 NULL */
    public static function cert_badge($type)
    {
        $m = array('test' => array('🧪 테스트인증', 'cert-test'), 'game' => array('🏆 게임기록', 'cert-game'),
            'daily' => array('🧩 퀴즈인증', 'cert-daily'), 'fortune' => array('🔮 운세 한마디', 'cert-fortune'));
        return isset($m[(string) $type]) ? $m[(string) $type] : NULL;
    }

    /** 유튜브 주소(글자) 하나를 영상 플레이어 HTML 로. 유튜브 주소가 아니면 FALSE. 개인정보 보호 모드(youtube-nocookie.com)로 불러옴 */
    private static function youtube_box($url)
    {
        $url = html_entity_decode(trim((string) $url), ENT_QUOTES, 'UTF-8');
        if (! preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^\s"<]*?&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~i', $url, $m)) return FALSE;
        return '<div class="video-embed"><iframe src="https://www.youtube-nocookie.com/embed/' . $m[1] . '" title="동영상" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture; fullscreen"></iframe></div>';
    }

    /**
     * 에디터 글: 한 문단에 유튜브 링크(또는 주소 글자)만 있을 때 영상 플레이어로 바꿈.
     * 저장된 글은 그대로 두고 화면에 그릴 때만 바꿉니다.
     */
    private static function embed_videos($html)
    {
        // <p><a href="유튜브 주소">…</a></p>
        $html = preg_replace_callback('~<p>\s*<a\b[^>]*?\bhref="([^"]+)"[^>]*>.*?</a>\s*</p>~is', function ($mm) {
            $r = Board_model::youtube_box($mm[1]);
            return $r === FALSE ? $mm[0] : $r;
        }, $html);
        // <p>https://youtu.be/…</p> (주소를 글자로만 붙여 넣은 경우)
        return preg_replace_callback('~<p>\s*(https?://[^\s<]+)\s*</p>~i', function ($mm) {
            $r = Board_model::youtube_box($mm[1]);
            return $r === FALSE ? $mm[0] : $r;
        }, $html);
    }

    /** 일반 글자 글(에디터를 쓰지 않은 예전 글): 줄바꿈은 그대로, 유튜브 주소만 있는 줄은 영상으로 */
    private static function plain_with_videos($text)
    {
        $out = array();
        foreach (preg_split("/\r?\n/", (string) $text) as $line) {
            $box = self::youtube_box($line);
            $out[] = $box !== FALSE ? $box : htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '<br>';
        }
        return preg_replace('~<br>$~', '', implode('', $out));
    }

    /** 화면에 그릴 본문 HTML (정리된 HTML 이거나 일반 글자를 이스케이프+줄바꿈한 것) */
    public static function display_body($p)
    {
        if (! class_exists('Html_sanitizer', FALSE)) require_once APPPATH . 'libraries/Html_sanitizer.php';   // 라이브러리를 아직 불러오지 않은 화면(글 보기)에서도 쓸 수 있게
        return ! empty($p['is_html']) ? Html_sanitizer::wrap_videos(self::embed_videos(self::fix_src($p['body']))) : self::plain_with_videos($p['body']);
    }

    /** 에디터에 이어 넣을 HTML (예전 일반 글자 글은 문단으로 바꿈) */
    public static function editor_html($p)
    {
        if (! empty($p['is_html'])) return self::fix_src($p['body']);
        $out = '';
        foreach (preg_split("/\n/", (string) $p['body']) as $line) $out .= '<p>' . ($line === '' ? '<br>' : htmlspecialchars($line, ENT_QUOTES, 'UTF-8')) . '</p>';
        return $out;
    }

    // ------------------------------------------------------------ 사진·임시저장
    const DRAFT_KEEP_DAYS = 30;
    const DRAFT_MAX_PER_MEMBER = 20;

    /** 글에 실제로 쓴 사진(경로 목록)을 이 글에 연결하고, 빠진 사진은 지움. 사진 파일 지우기까지 함 */
    public function sync_images($post_id, $member_id, $used_paths)
    {
        $post_id = (int) $post_id; $member_id = (int) $member_id;
        foreach ($used_paths as $p) {
            $this->db->query('UPDATE diary_images SET board_post_id = ? WHERE member_id = ? AND path = ? AND diary_id IS NULL AND (board_post_id IS NULL OR board_post_id = ?)', array($post_id, $member_id, $p, $post_id));
        }
        $gone = array();
        foreach ($this->db->select('path')->get_where('diary_images', array('board_post_id' => $post_id, 'member_id' => $member_id))->result_array() as $r) {
            if (! in_array($r['path'], $used_paths, TRUE)) $gone[] = $r['path'];
        }
        $this->load->library('image_uploader');
        foreach ($gone as $p) { $this->db->delete('diary_images', array('path' => $p)); $this->image_uploader->delete($p); }
        // 올리기만 하고 어디에도 안 쓴 오래된 사진 정리 (이야기와 같은 규칙)
        $this->load->model('diary_model');
        foreach ($this->diary_model->stale_images($member_id) as $p) $this->image_uploader->delete($p);
    }

    public function get_draft($member_id, $slot)
    {
        return $this->db->get_where('board_drafts', array('member_id' => (int) $member_id, 'slot' => (string) $slot))->row_array();
    }

    public function save_draft($member_id, $slot, $title, $body)
    {
        $member_id = (int) $member_id;
        $now = date('Y-m-d H:i:s');
        $this->db->query('INSERT INTO board_drafts (member_id, slot, title, body, updated_at) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), updated_at = VALUES(updated_at)', array($member_id, $slot, $title, $body, $now));
        $this->db->query('DELETE FROM board_drafts WHERE updated_at < ?', array(date('Y-m-d H:i:s', strtotime('-' . self::DRAFT_KEEP_DAYS . ' days'))));
        foreach ($this->db->query('SELECT id FROM board_drafts WHERE member_id = ? ORDER BY updated_at DESC LIMIT 100 OFFSET ' . self::DRAFT_MAX_PER_MEMBER, array($member_id))->result_array() as $e) $this->db->delete('board_drafts', array('id' => (int) $e['id']));
        return $now;
    }

    public function delete_draft($member_id, $slot)
    {
        $this->db->delete('board_drafts', array('member_id' => (int) $member_id, 'slot' => (string) $slot));
    }

    /** 에디터 화면에 넘길 값: 임시저장 칸 이름, 서버 임시저장(글보다 새로운 것만), 글을 마지막으로 고친 시각, 사진 업로드 가능 여부 */
    public function editor_context($member_id, $slot, $post)
    {
        $this->load->library('image_uploader');
        $dr = $this->get_draft($member_id, $slot);
        $draft = NULL;
        if ($dr && ! ($post && strtotime($dr['updated_at']) < strtotime($post['updated_at']))) {
            $draft = array('title' => $dr['title'], 'body' => self::fix_src($dr['body']), 'mood' => NULL, 'visibility' => 'private', 'date' => '', 'ts' => strtotime($dr['updated_at']) * 1000);
        }
        return array('slot' => $slot, 'draft' => $draft, 'updated' => $post ? strtotime($post['updated_at']) * 1000 : 0,
            'upload_ok' => $this->image_uploader->available(), 'mid' => (int) $member_id);
    }

    // ------------------------------------------------------------ 게시판 목록
    /** 모든 게시판(노출 안 함 포함), 순서대로. 키로 찾기 쉽게 key => 행 */
    public function all()
    {
        if ($this->boards === NULL) {
            $this->boards = array();
            if ($this->ready()) foreach ($this->db->order_by('sort_order', 'ASC')->order_by('board_key', 'ASC')->get('boards')->result_array() as $b) $this->boards[$b['board_key']] = $b;
        }
        return $this->boards;
    }

    public function enabled()
    {
        return array_filter($this->all(), function ($b) { return (int) $b['enabled'] === 1; });
    }

    /**
     * 허브 상단 탭용 대분류. config/board_groups.php 의 묶음대로, 노출 중인 게시판이 있는 그룹만. 어느 그룹에도 없는 게시판은 '기타'.
     * @param array $boards enabled() 결과
     * @return array 그룹키 => array('name' => 이름, 'boards' => array(board_key => 게시판 행))
     */
    public function groups($boards)
    {
        $CI =& get_instance();
        $CI->config->load('board_groups', TRUE, TRUE);
        $def = (array) $CI->config->item('board_groups', 'board_groups');
        $out = array(); $used = array();
        foreach ($def as $gk => $g) {
            $list = array();
            foreach ($g['boards'] as $bk) if (isset($boards[$bk])) { $list[$bk] = $boards[$bk]; $used[$bk] = TRUE; }
            // 그룹 안에서는 관리자에서 정한 순서(sort_order)를 따름
            $list = array_intersect_key($boards, $list);
            if ($list) $out[$gk] = array('name' => $g['name'], 'boards' => $list);
        }
        $rest = array_diff_key($boards, $used);
        if ($rest) $out['etc'] = array('name' => (string) ($CI->config->item('board_group_etc', 'board_groups') ?: '기타'), 'boards' => $rest);
        return $out;
    }

    /** 사이트맵용: 개별 글 색인을 허용한 게시판(INDEX_BOARDS) 중 노출 중인 곳의 공개 글 최근순 */
    public function sitemap_rows($limit = 2000)
    {
        $keys = array();
        foreach ($this->enabled() as $k => $b) if (in_array($k, self::INDEX_BOARDS, TRUE) && ! in_array($b['kind'], array('meetup', 'diary'), TRUE)) $keys[] = $k;
        if (! $keys) return array();
        $this->db->select("p.id, p.board, p.body, p.hidden, COALESCE(m.status, 'active') AS member_status, p.created_at, p.updated_at", FALSE)
            ->from('board_posts p')->join('members m', 'm.id = p.member_id', 'left')
            ->where('p.hidden', 0)->where("(p.member_id = 0 OR m.status = 'active')", NULL, FALSE)->where_in('p.board', $keys)
            ->order_by('p.id', 'DESC')->limit((int) $limit);
        return array_values(array_filter($this->db->get()->result_array(), array('Board_model', 'post_indexable')));   // 최소 길이 기준 (글 화면과 같은 판단)
    }

    /** 노출 중인 게시판 한 개 (없거나 숨김이면 NULL) */
    /**
     * 목록·메뉴·탭에 보여 줄 게시판: 노출 중인 게시판에서 공지 게시판(notice)을 뺀 것.
     * 공지 게시판은 "전체 공지" 보관함으로만 쓰고(모든 게시판 목록 위에 뜸, global_notices), 게시판으로는 보이지 않음.
     * 글 보기·관리자 기능은 board()/enabled() 를 그대로 써서 공지 글 주소(/community/notice/번호)는 계속 열림.
     */
    public function listed()
    {
        $b = $this->enabled();
        unset($b['notice']);
        return $b;
    }

    public function board($key)
    {
        $all = $this->enabled();
        return isset($all[$key]) ? $all[$key] : NULL;
    }

    public static function tag_list($b)
    {
        return $b['tags'] === '' ? array() : array_values(array_filter(array_map('trim', explode(',', $b['tags']))));
    }

    /** 운영자만 글을 쓰는 게시판인가: 말머리가 운영자 전용 '공지' 하나뿐인 게시판 (회원은 읽기·댓글만) */
    public static function staff_only($b)
    {
        $t = self::tag_list($b);
        return $t !== array() && self::member_tags($b) === array();
    }

    /** 회원이 고를 수 있는 말머리 (운영자 전용 말머리 제외) */
    public static function member_tags($b)
    {
        return array_values(array_diff(self::tag_list($b), array(self::RESERVED_TAG)));
    }

    public function save_board($key, $f)
    {
        $this->db->update('boards', $f, array('board_key' => $key));
    }

    public function counts_by_board()
    {
        $out = array();
        if (! $this->ready()) return $out;
        foreach ($this->db->query('SELECT board, COUNT(*) c FROM board_posts GROUP BY board')->result_array() as $r) $out[$r['board']] = (int) $r['c'];
        return $out;
    }

    // ------------------------------------------------------------ 글
    private function visible_base($board)
    {
        $this->db->from('board_posts p')->join('members m', 'm.id = p.member_id', 'left')->where('p.hidden', 0)
            ->where("(p.member_id = 0 OR m.status = 'active')", NULL, FALSE);
        if (is_array($board)) {   // 대분류(그룹)에 속한 여러 게시판
            if ($board) $this->db->where_in('p.board', $board); else $this->db->where('1 = 0', NULL, FALSE);
        } elseif ($board !== '') {
            $this->db->where('p.board', $board);
        }
    }

    private function filters($q, $tag)
    {
        if ($q !== '') $this->db->group_start()->like('p.title', $q)->or_like('p.body', $q)->group_end();
        if ($tag !== '') $this->db->where('p.tag', $tag);
    }

    public function count($board, $q = '', $tag = '')
    {
        $this->visible_base($board);
        $this->filters($q, $tag);
        return (int) $this->db->count_all_results();
    }

    /** 통합 검색: 노출 중인 게시판(오늘이야기 제외)의 공개 글 중 제목·본문에 검색어가 있는 글. 반환 array(rows, count) */
    public function search_public($q, $n = 6)
    {
        if (! $this->ready()) return array('rows' => array(), 'count' => 0);
        $keys = array();
        foreach ($this->enabled() as $k => $b) if ($b['kind'] !== 'diary') $keys[] = $k;
        if (! $keys) return array('rows' => array(), 'count' => 0);
        $this->visible_base($keys);
        $this->filters($q, '');
        $cnt = (int) $this->db->count_all_results();
        $this->visible_base($keys);
        $this->filters($q, '');
        $rows = $this->db->select("p.id, p.board, p.title, p.created_at, COALESCE(m.nickname, '운영자') AS nickname", FALSE)
            ->order_by('p.id', 'DESC')->limit((int) $n)->get()->result_array();
        return array('rows' => $rows, 'count' => $cnt);
    }

    private static $LIST_COLS = "p.id, p.board, p.title, p.body, p.tag, p.pinned, p.rating, p.ref_type, p.ref_id, p.ref_title, p.views, p.created_at, p.member_id, COALESCE(m.nickname, '운영자') AS nickname, (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id AND c.hidden = 0) AS comment_count";

    public function lists($board, $page, $q = '', $tag = '')
    {
        $this->visible_base($board);
        $this->filters($q, $tag);
        $rows = $this->db->select(self::$LIST_COLS . ', ' . member_icon_col(), FALSE)->order_by('p.pinned', 'DESC')->order_by('p.id', 'DESC')
            ->limit(self::PER_PAGE, (max(1, (int) $page) - 1) * self::PER_PAGE)->get()->result_array();
        return $this->attach_likes($rows);
    }

    /** 목록의 각 글에 공감 수(likes)를 붙임. 투표 테이블이 아직 없으면 붙이지 않음(화면에서 숨김) */
    private function attach_likes($rows)
    {
        if (! $rows || ! $this->votes_ready()) return $rows;
        $info = $this->vote_info('post', array_column($rows, 'id'));
        foreach ($rows as &$r) $r['likes'] = $info[(int) $r['id']]['like'];
        unset($r);
        return $rows;
    }

    public function latest($board, $n = 4)
    {
        $this->visible_base($board);
        return $this->db->select(self::$LIST_COLS . ', ' . member_icon_col(), FALSE)->order_by('p.pinned', 'DESC')->order_by('p.id', 'DESC')->limit((int) $n)->get()->result_array();
    }

    /** 공연·영화(review)·여행지·축제(travel) 후기: 그 대상에 달린 후기 + 평균 별점 */
    public function reviews_for($ref_type, $ref_id, $n = 5, $board = 'review')
    {
        $this->visible_base($board);
        $this->db->where('p.ref_type', $ref_type)->where('p.ref_id', (string) $ref_id);
        $rows = $this->db->select(self::$LIST_COLS . ', ' . member_icon_col(), FALSE)->order_by('p.id', 'DESC')->limit((int) $n)->get()->result_array();
        $this->visible_base($board);
        $this->db->where('p.ref_type', $ref_type)->where('p.ref_id', (string) $ref_id);
        $st = $this->db->select('COUNT(*) AS n, AVG(p.rating) AS avg_rating', FALSE)->get()->row_array();
        return array('rows' => $rows, 'count' => (int) $st['n'], 'avg' => $st['avg_rating'] !== NULL ? round((float) $st['avg_rating'], 1) : NULL);
    }

    /** 숨김·차단 글도 돌려줌 (보여 줄지는 컨트롤러가 판단) */
    public function find($id)
    {
        return $this->db->select("p.*, COALESCE(m.nickname, '운영자') AS nickname, " . member_icon_col() . ", COALESCE(m.status, 'active') AS member_status", FALSE)->from('board_posts p')
            ->join('members m', 'm.id = p.member_id', 'left')->where('p.id', (int) $id)->get()->row_array();
    }

    /** $f: board, member_id, title, body, filtered, tag, rating, ref_type, ref_id, ref_title, pinned */
    public function insert($f)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->insert('board_posts', $f + array('pinned' => 0, 'filtered' => 0, 'created_at' => $now, 'updated_at' => $now));
        return (int) $this->db->insert_id();
    }

    public function update($id, $f)
    {
        $this->db->update('board_posts', $f + array('updated_at' => date('Y-m-d H:i:s')), array('id' => (int) $id));
    }

    public function add_view($id)
    {
        $this->db->set('views', 'views + 1', FALSE)->where('id', (int) $id)->update('board_posts');
    }

    public function set_hidden($id, $hidden, $reason = NULL)
    {
        $this->db->update('board_posts', array('hidden' => $hidden ? 1 : 0, 'hidden_reason' => $hidden ? $reason : NULL), array('id' => (int) $id));
    }

    public function set_pinned($id, $pinned)
    {
        $this->db->update('board_posts', array('pinned' => $pinned ? 1 : 0), array('id' => (int) $id));
    }

    public function delete($id)
    {
        $id = (int) $id;
        $post = $this->find($id);
        if ($post && $post['board'] === 'meetup') {   // 모임 글: 참여자에게 알리고 모임 정보도 함께 삭제
            $this->load->model('meetup_model');
            $this->meetup_model->remove_post($id, $post['title']);
        }
        $cids = array_column($this->db->select('id')->get_where('board_comments', array('post_id' => $id))->result_array(), 'id');
        $this->db->delete('board_comments', array('post_id' => $id));
        $this->delete_votes('comment', $cids);
        $this->delete_votes('post', array($id));
        if ($this->db->field_exists('board_post_id', 'diary_images')) {   // 글에 쓴 사진 파일·행 정리
            $this->load->library('image_uploader');
            foreach ($this->db->select('path')->get_where('diary_images', array('board_post_id' => $id))->result_array() as $r) $this->image_uploader->delete($r['path']);
            $this->db->delete('diary_images', array('board_post_id' => $id));
        }
        if ($this->db->table_exists('board_drafts')) $this->db->delete('board_drafts', array('slot' => 'post-' . $id));
        $this->db->delete('board_posts', array('id' => $id));
        $this->db->delete('reports', array('target_type' => 'bpost', 'target_id' => $id));
        if ($cids) $this->db->where('target_type', 'bcomment')->where_in('target_id', $cids)->delete('reports');
    }

    /** 관리자: 최근 글(모든 게시판, 숨김 포함) */
    public function recent_all($n = 30)
    {
        return $this->db->select("p.id, p.board, p.title, p.pinned, p.hidden, p.created_at, COALESCE(m.nickname, '운영자') AS nickname", FALSE)->from('board_posts p')
            ->join('members m', 'm.id = p.member_id', 'left')->order_by('p.id', 'DESC')->limit((int) $n)->get()->result_array();
    }

    public function seconds_since_last_post($member_id)
    {
        $r = $this->db->select('created_at')->where('member_id', (int) $member_id)->order_by('id', 'DESC')->limit(1)->get('board_posts')->row_array();
        return $r ? max(0, time() - strtotime($r['created_at'])) : 999999;
    }

    public function posts_today($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('board_posts');
    }

    // ------------------------------------------------------------ 댓글
    public function comments($post_id, $limit = 300)
    {
        return $this->db->select('c.*, m.nickname, ' . member_icon_col(), FALSE)->from('board_comments c')->join('members m', 'm.id = c.member_id')
            ->where('c.post_id', (int) $post_id)->where('c.hidden', 0)->where('m.status', 'active')
            ->order_by('c.id', 'ASC')->limit((int) $limit)->get()->result_array();
    }

    public function comment($id)
    {
        return $this->db->select('c.*, m.nickname, p.member_id AS post_owner, p.board AS board', FALSE)->from('board_comments c')
            ->join('board_posts p', 'p.id = c.post_id')->join('members m', 'm.id = c.member_id')->where('c.id', (int) $id)->get()->row_array();
    }

    public function add_comment($post_id, $member_id, $body, $filtered)
    {
        $this->db->insert('board_comments', array('post_id' => (int) $post_id, 'member_id' => (int) $member_id, 'body' => $body,
            'filtered' => $filtered ? 1 : 0, 'hidden' => 0, 'created_at' => date('Y-m-d H:i:s')));
        return (int) $this->db->insert_id();
    }

    public function delete_comment($id)
    {
        $this->db->delete('board_comments', array('id' => (int) $id));
        $this->delete_votes('comment', array($id));
        $this->db->delete('reports', array('target_type' => 'bcomment', 'target_id' => (int) $id));
    }

    public function set_comment_hidden($id, $hidden, $reason = NULL)
    {
        $this->db->update('board_comments', array('hidden' => $hidden ? 1 : 0, 'hidden_reason' => $hidden ? $reason : NULL), array('id' => (int) $id));
    }

    public function seconds_since_last_comment($member_id)
    {
        $r = $this->db->select('created_at')->where('member_id', (int) $member_id)->order_by('id', 'DESC')->limit(1)->get('board_comments')->row_array();
        return $r ? max(0, time() - strtotime($r['created_at'])) : 999999;
    }

    public function comments_today($member_id)
    {
        return (int) $this->db->where('member_id', (int) $member_id)->where('created_at >=', date('Y-m-d 00:00:00'))->count_all_results('board_comments');
    }

    // ------------------------------------------------------------ 좋아요 / 글쎄요
    const HOT_DAYS = 14;   // 허브 인기글: 최근 며칠 안에 쓴 글만

    /** board_votes 테이블이 있는가 (migrate_board_votes.sql 을 실행했는가). 없으면 투표 버튼을 숨김 */
    public function votes_ready()
    {
        static $ok = NULL;
        if ($ok === NULL) $ok = $this->ready() && $this->db->table_exists('board_votes');
        return $ok;
    }

    /**
     * 글('post') 또는 댓글('comment') 여러 개의 표 현황. @return array 번호 => array(like, dislike, mine(1|-1|0))
     */
    public function vote_info($type, $ids, $member_id = 0)
    {
        $out = array();
        $ids = array_values(array_unique(array_map('intval', (array) $ids)));
        foreach ($ids as $i) $out[$i] = array('like' => 0, 'dislike' => 0, 'mine' => 0);
        if (! $ids || ! $this->votes_ready()) return $out;
        $rows = $this->db->select('target_id, SUM(vote = 1) AS up, SUM(vote = -1) AS down', FALSE)->where('target_type', $type)
            ->where_in('target_id', $ids)->group_by('target_id')->get('board_votes')->result_array();
        foreach ($rows as $r) { $out[(int) $r['target_id']]['like'] = (int) $r['up']; $out[(int) $r['target_id']]['dislike'] = (int) $r['down']; }
        if ((int) $member_id > 0) {
            $mine = $this->db->select('target_id, vote')->where('target_type', $type)->where('member_id', (int) $member_id)->where_in('target_id', $ids)->get('board_votes')->result_array();
            foreach ($mine as $r) $out[(int) $r['target_id']]['mine'] = (int) $r['vote'];
        }
        return $out;
    }

    /** 글 보기 화면용: 글 한 개와 그 댓글들의 표 현황을 한 번에 */
    public function vote_data($post_id, $comments, $member_id = 0)
    {
        $pid = (int) $post_id;
        $post = $this->vote_info('post', array($pid), $member_id);
        return array('ready' => $this->votes_ready(), 'post' => $post[$pid],
            'comments' => $this->vote_info('comment', array_column($comments, 'id'), $member_id));
    }

    /**
     * 투표: 같은 표를 다시 누르면 취소, 다른 표를 누르면 바꿈. @param $vote 1 | -1
     * @return int 이 회원의 지금 표 (1 | -1 | 0=취소됨)
     */
    public function cast_vote($type, $id, $member_id, $vote)
    {
        $where = array('target_type' => $type, 'target_id' => (int) $id, 'member_id' => (int) $member_id);
        $row = $this->db->select('id, vote')->get_where('board_votes', $where)->row_array();
        if ($row && (int) $row['vote'] === (int) $vote) {
            $this->db->delete('board_votes', array('id' => (int) $row['id']));
            return 0;
        }
        $this->db->query('INSERT INTO board_votes (target_type, target_id, member_id, vote, created_at) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE vote = VALUES(vote), created_at = VALUES(created_at)', array($type, (int) $id, (int) $member_id, (int) $vote, date('Y-m-d H:i:s')));
        return (int) $vote;
    }

    /**
     * 허브 인기글: 최근 HOT_DAYS 일 안에 쓴 글 중 공감이 많은 순. $fill 이 FALSE 면 공감이 1개 이상인 글만,
     * TRUE 면 공감 순으로 먼저 채우고 모자라면 최신 글로 n 개를 채웁니다.
     * 동행·모임 글은 모집이 끝나지 않은 것(방장이 마감하지 않았고 모임 일시가 지나지 않음)만 넣습니다.
     * 공지는 넣지 않습니다: 공지 게시판·운영자 전용 게시판의 글과, 다른 게시판에서 상단 고정(공지)한 글.
     */
    public function top_liked($n = 3, $fill = FALSE)
    {
        $staff = $this->notice_boards();   // 쿼리 빌더를 쓰므로 아래 쿼리보다 먼저
        $votes = $this->votes_ready();
        if (! $votes && ! $fill) return array();
        $now = date('Y-m-d H:i:s');
        $since = date('Y-m-d H:i:s', time() - self::HOT_DAYS * 86400);
        $meetup = $this->db->table_exists('meetups');
        $sql = "SELECT p.id, p.board, p.title, p.tag, p.pinned, p.views, p.created_at, COALESCE(m.nickname, '운영자') AS nickname, " . member_icon_col() . ", b.name AS board_name, b.icon AS board_icon,
                " . ($votes ? "(SELECT COUNT(*) FROM board_votes v WHERE v.target_type = 'post' AND v.target_id = p.id AND v.vote = 1)" : "0") . " AS likes,
                (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id AND c.hidden = 0) AS comment_count
            FROM board_posts p
            JOIN boards b ON b.board_key = p.board AND b.enabled = 1 AND b.kind IN ('post', 'meetup')
            LEFT JOIN members m ON m.id = p.member_id"
            . ($meetup ? " LEFT JOIN meetups mt ON mt.post_id = p.id" : '') . "
            WHERE p.hidden = 0 AND p.pinned = 0 AND (p.member_id = 0 OR m.status = 'active') AND p.created_at >= ?
              AND p.board NOT IN (" . implode(', ', array_map(array($this->db, 'escape'), $staff)) . ")
              AND "
            . ($meetup ? "(p.board <> 'meetup' OR (mt.post_id IS NOT NULL AND mt.closed = 0 AND mt.meet_at > ?))" : "p.board <> 'meetup'") . "
            " . ($fill ? '' : 'HAVING likes > 0') . "
            ORDER BY likes DESC, p.id DESC LIMIT " . max(1, (int) $n);
        return $this->db->query($sql, $meetup ? array($since, $now) : array($since))->result_array();
    }

    // ------------------------------------------------------------ 허브: 통합 피드
    /** 피드에 넣는 게시판 키들 (노출 중이고 오늘이야기가 아닌 것) */
    private function feed_keys()
    {
        $k = array();
        foreach ($this->listed() as $key => $b) if ($b['kind'] !== 'diary') $k[] = $key;   // 공지는 피드 위 "전체 공지"로 따로 보여 줌
        return $k;
    }

    private function feed_base($board, $tag = '')
    {
        // 게시판 목록 조회(get)가 쿼리 빌더를 비우므로, 조건을 쌓기 전에 먼저 읽어 둠
        $keys = $board === '' ? $this->feed_keys() : array();
        $this->visible_base($board);
        if ($board === '') {
            if ($keys) $this->db->where_in('p.board', $keys); else $this->db->where('1 = 0', NULL, FALSE);
        }
        if ($tag !== '') $this->db->where('p.tag', $tag);
    }

    public function feed_count($board = '', $tag = '')
    {
        $this->feed_base($board, $tag);
        return (int) $this->db->count_all_results();
    }

    /**
     * 모든 게시판(또는 한 게시판)의 글을 최신순으로. 각 글에 excerpt(본문 요약), thumb(첫 사진 주소 또는 ''), likes 가 붙습니다.
     */
    public function feed($board = '', $page = 1, $tag = '')
    {
        $this->feed_base($board, $tag);
        return $this->feed_rows(self::PER_PAGE, (max(1, (int) $page) - 1) * self::PER_PAGE);
    }

    /** feed_base() 로 조건을 건 뒤 호출: 글을 가져와 요약·첫 사진·공감 수를 붙임 */
    private function feed_rows($limit, $offset)
    {
        $isHtml = $this->db->field_exists('is_html', 'board_posts') ? 'p.is_html' : '0 AS is_html';
        $rows = $this->db->select("p.id, p.board, p.title, p.tag, p.pinned, p.views, p.created_at, p.ref_type, $isHtml, LEFT(p.body, 6000) AS body_head,
            COALESCE(m.nickname, '운영자') AS nickname, " . member_icon_col() . ",
            (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id AND c.hidden = 0) AS comment_count", FALSE)
            ->order_by('p.id', 'DESC')->limit((int) $limit, (int) $offset)->get()->result_array();
        foreach ($rows as &$r) {
            $head = (string) $r['body_head'];
            $r['thumb'] = '';
            if (! empty($r['is_html'])) {
                if (preg_match('/<img\b[^>]*?\bsrc="([^"]+)"/i', $head, $mm)) {
                    $src = self::fix_src('src="' . $mm[1] . '"');
                    if (preg_match('/src="([^"]+)"/', $src, $m2) && strpos($m2[1], base_url('uploads/')) === 0) $r['thumb'] = $m2[1];
                }
                $head = html_entity_decode(strip_tags(str_replace(array('</p>', '<br>', '</li>', '</h2>', '</h3>', '</h4>'), ' ', preg_replace('~<iframe\b[^>]*></iframe>~', ' [영상] ', $head))), ENT_QUOTES, 'UTF-8');
            }
            $r['excerpt'] = mb_substr(trim(preg_replace('/\s+/u', ' ', $head)), 0, 140);
            unset($r['body_head']);
        }
        unset($r);
        return $this->attach_likes($rows);
    }

    /** 글 하단 '같이 읽으면 좋은 이야기': 같은 게시판의 다른 글 (공지 제외, 최신순) */
    public function related_posts($board, $exclude_id, $n = 3)
    {
        $this->feed_base((string) $board);
        $this->db->where('p.id <>', (int) $exclude_id)->where('p.pinned', 0);
        return $this->feed_rows($n, 0);
    }

    /** 작성자 카드용: 이 회원이 쓴 공개 글 수 */
    public function author_posts($member_id)
    {
        if ((int) $member_id < 1) return 0;
        return (int) $this->db->where('member_id', (int) $member_id)->where('hidden', 0)->count_all_results('board_posts');
    }

    /** 홈 '실시간 이야기'용: 모든 게시판의 최신 글 n개 (요약·사진·공감 수 포함) */
    /**
     * 모든 게시판 목록 맨 위에 띄울 "전체 공지": 공지 게시판(notice)에서 상단 고정한 글 (최신순, 최대 $n개).
     * 관리자 > 게시판에서 "전체 게시판"으로 공지를 쓰거나, 공지 게시판 글의 상단 고정을 켜고 끄면 전체 공지에 올리고 내림.
     */
    public function global_notices($n = 3)
    {
        $all = $this->all();
        if (! isset($all['notice'])) return array();   // 숨김 설정과 상관없이 (공지 게시판은 목록에 안 보이는 보관함)
        return $this->db->select('id, title, created_at')->from('board_posts')
            ->where('board', 'notice')->where('pinned', 1)->where('hidden', 0)
            ->order_by('id', 'DESC')->limit((int) $n)->get()->result_array();
    }

    /** 공지로 보는 게시판: 공지 게시판(notice) + 회원이 쓸 수 없는 운영자 전용 게시판 */
    public function notice_boards()
    {
        $k = array('notice');
        foreach ($this->enabled() as $key => $b) if (self::staff_only($b)) $k[] = $key;
        return array_values(array_unique($k));
    }

    /** 전체 게시판 최신 글. $no_notice 면 공지 게시판·운영자 전용 게시판 글과 상단 고정 글을 뺌 (메인 '오늘의 이야기'용) */
    public function latest_feed($n = 6, $no_notice = FALSE)
    {
        $staff = $no_notice ? $this->notice_boards() : array();   // 쿼리 빌더를 쓰므로 조건을 쌓기 전에
        $this->feed_base('');
        if ($no_notice) $this->db->where_not_in('p.board', $staff)->where('p.pinned', 0);
        return $this->feed_rows($n, 0);
    }

    /** 게시판별 가장 최근 글 시각. @return array board_key => 'Y-m-d H:i:s' */
    public function latest_by_board()
    {
        $out = array();
        if (! $this->ready()) return $out;
        foreach ($this->db->query('SELECT board, MAX(created_at) AS t FROM board_posts WHERE hidden = 0 GROUP BY board')->result_array() as $r) $out[$r['board']] = $r['t'];
        return $out;
    }

    /** '방금 전' / 'n분 전' / 'n시간 전' / 'n일 전' / 날짜 */
    public static function ago($datetime)
    {
        $d = time() - strtotime($datetime);
        if ($d < 60) return '방금 전';
        if ($d < 3600) return floor($d / 60) . '분 전';
        if ($d < 86400) return floor($d / 3600) . '시간 전';
        if ($d < 86400 * 7) return floor($d / 86400) . '일 전';
        return substr($datetime, 0, 10);
    }

    /** 글(들) 또는 댓글(들)에 달린 표 삭제 */
    private function delete_votes($type, $ids)
    {
        if (! $this->votes_ready() || ! $ids) return;
        $this->db->where('target_type', $type)->where_in('target_id', array_map('intval', (array) $ids))->delete('board_votes');
    }

    // ------------------------------------------------------------ 관리자: 글·댓글 관리
    const ADMIN_PER = 20;

    private function admin_filter($f)
    {
        $this->db->from('board_posts p')->join('members m', 'm.id = p.member_id', 'left');
        if ($f['board'] !== '') $this->db->where('p.board', $f['board']);
        if ($f['q'] !== '') $this->db->group_start()->like('p.title', $f['q'])->or_like('m.nickname', $f['q'])->group_end();
        if ($f['st'] === 'hidden') $this->db->where('p.hidden', 1);
        elseif ($f['st'] === 'pinned') $this->db->where('p.pinned', 1);
        elseif ($f['st'] === 'staff') $this->db->where('p.member_id', 0);
    }

    /** 관리자 글 목록용 개수. $f: board(''=전체), q, st('' | hidden | pinned | staff) */
    public function admin_count($f)
    {
        $this->admin_filter($f);
        return (int) $this->db->count_all_results();
    }

    /** 숨김·차단 글까지 모두. 각 글에 댓글 수(comments, 숨김 포함)·숨김 댓글 수(hidden_comments)·공감 수(likes)·작성자 상태가 붙음 */
    public function admin_posts($f, $page)
    {
        $this->admin_filter($f);
        $rows = $this->db->select("p.id, p.board, p.title, p.pinned, p.hidden, p.hidden_reason, p.member_id, p.views, p.created_at, COALESCE(m.nickname, '운영자') AS nickname,
            COALESCE(m.status, 'active') AS member_status,
            (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id) AS comments,
            (SELECT COUNT(*) FROM board_comments c WHERE c.post_id = p.id AND c.hidden = 1) AS hidden_comments", FALSE)
            ->order_by('p.id', 'DESC')->limit(self::ADMIN_PER, (max(1, (int) $page) - 1) * self::ADMIN_PER)->get()->result_array();
        if ($rows && $this->votes_ready()) {
            $info = $this->vote_info('post', array_column($rows, 'id'));
            foreach ($rows as &$r) $r['likes'] = $info[(int) $r['id']]['like'];
            unset($r);
        }
        return $rows;
    }

    /** 한 글의 댓글 전부 (숨김·차단 회원 포함, 오래된 순). 공감 수(likes)가 붙음 */
    public function admin_comments($post_id)
    {
        $rows = $this->db->select("c.*, COALESCE(m.nickname, '(탈퇴)') AS nickname, " . member_icon_col() . ", COALESCE(m.status, 'withdrawn') AS member_status", FALSE)->from('board_comments c')
            ->join('members m', 'm.id = c.member_id', 'left')->where('c.post_id', (int) $post_id)->order_by('c.id', 'ASC')->limit(1000)->get()->result_array();
        if ($rows && $this->votes_ready()) {
            $info = $this->vote_info('comment', array_column($rows, 'id'));
            foreach ($rows as &$r) $r['likes'] = $info[(int) $r['id']]['like'];
            unset($r);
        }
        return $rows;
    }

    /** 숨김 글·댓글 수 (관리자 화면 안내용) */
    public function admin_hidden_counts()
    {
        $r = $this->db->query('SELECT (SELECT COUNT(*) FROM board_posts WHERE hidden = 1) AS p, (SELECT COUNT(*) FROM board_comments WHERE hidden = 1) AS c')->row_array();
        return array('posts' => (int) $r['p'], 'comments' => (int) $r['c']);
    }

    // ------------------------------------------------------------ 탈퇴
    /** 회원 탈퇴: 이 회원의 글(그 글의 댓글 포함)과 댓글을 모두 삭제 */
    public function delete_by_member($member_id)
    {
        if (! $this->ready()) return;
        $mid = (int) $member_id;
        if ($mid < 1) return;
        if ($this->votes_ready()) $this->db->delete('board_votes', array('member_id' => $mid));
        if ($this->db->table_exists('board_drafts')) $this->db->delete('board_drafts', array('member_id' => $mid));
        foreach ($this->db->select('id')->get_where('board_posts', array('member_id' => $mid))->result_array() as $r) $this->delete($r['id']);
        $cids = array_column($this->db->select('id')->get_where('board_comments', array('member_id' => $mid))->result_array(), 'id');
        $this->db->delete('board_comments', array('member_id' => $mid));
        $this->delete_votes('comment', $cids);
        if ($cids) $this->db->where('target_type', 'bcomment')->where_in('target_id', $cids)->delete('reports');
    }
}
