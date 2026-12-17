<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 커뮤니티 게시판 관리
 *  - 게시판별 노출/비노출, 이름·아이콘·설명·말머리·순서 (노출을 끄면 메뉴에서 사라지고 주소로도 열리지 않음. 글은 그대로 보관)
 *  - 운영자 공지 쓰기(맨 위 고정)
 *  - 글·댓글 관리(posts, comments): 모든 게시판 글 검색·필터·페이지, 선택한 글 일괄 숨김/고정/삭제, 글별 댓글 숨김/삭제
 * 신고로 쌓인 항목의 처리와 비속어 필터 설정은 '신고·필터' 화면에서 합니다.
 */
class Boards extends Manager_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('board_model');
    }

    public function index()
    {
        $ready = $this->board_model->ready();
        $this->render('_manager/boards', array(
            'ready' => $ready, 'boards' => $ready ? $this->board_model->all() : array(),
            'counts' => $this->board_model->counts_by_board(),
        ), '게시판');
    }

    /** POST: 모든 게시판 설정 한꺼번에 저장 */
    public function save()
    {
        if ($this->input->method() !== 'post' || ! $this->board_model->ready()) redirect('_manager/boards');
        $in = $this->input->post(NULL, TRUE);
        $enabled = isset($in['enabled']) && is_array($in['enabled']) ? $in['enabled'] : array();
        $n = 0;
        foreach ($this->board_model->all() as $key => $b) {
            $name = isset($in['name'][$key]) ? trim(preg_replace('/\s+/u', ' ', (string) $in['name'][$key])) : $b['name'];
            if ($name === '' || mb_strlen($name) > 30) { $this->flash_err('게시판 이름은 1~30자로 입력하세요. (' . $b['name'] . ')'); redirect('_manager/boards'); }
            $tags = array();
            foreach (explode(',', isset($in['tags'][$key]) ? (string) $in['tags'][$key] : $b['tags']) as $t) {
                $t = trim($t);
                if ($t !== '' && mb_strlen($t) <= 10 && ! in_array($t, $tags, TRUE)) $tags[] = $t;
            }
            $f = array(
                'name' => $name,
                'icon' => mb_substr(trim((string) (isset($in['icon'][$key]) ? $in['icon'][$key] : $b['icon'])), 0, 4),
                'description' => mb_substr(trim((string) (isset($in['description'][$key]) ? $in['description'][$key] : $b['description'])), 0, 120),
                'sort_order' => (int) (isset($in['sort'][$key]) ? $in['sort'][$key] : $b['sort_order']),
                'enabled' => isset($enabled[$key]) ? 1 : 0,
            );
            if ($b['kind'] !== 'diary') $f['tags'] = mb_substr(implode(',', array_slice($tags, 0, 8)), 0, 80);
            if ($b['kind'] === 'post') $f['use_rating'] = isset($in['rating'][$key]) ? 1 : 0;   // 별점은 일반 글 게시판만 (한 줄 글·모임·오늘이야기 제외)
            $this->board_model->save_board($key, $f);
            $n++;
        }
        $this->flash_ok('게시판 설정을 저장했습니다. (' . $n . '개)');
        redirect('_manager/boards');
    }

    /** POST: 운영자 공지 (맨 위에 고정) */
    public function notice()
    {
        if ($this->input->method() !== 'post' || ! $this->board_model->ready()) redirect('_manager/boards');
        $key = (string) $this->input->post('board');
        $all = $this->board_model->all();
        $title = trim(preg_replace('/\s+/u', ' ', (string) $this->input->post('title')));
        $body = trim(str_replace("\r", '', (string) $this->input->post('body')));
        if (! isset($all[$key]) || $all[$key]['kind'] !== 'post') $this->flash_err('공지를 올릴 게시판을 고르세요.');
        elseif ($title === '' || mb_strlen($title) > 80) $this->flash_err('제목은 1~80자로 입력하세요.');
        elseif ($body === '' || mb_strlen($body) > 10000) $this->flash_err('내용은 1~10,000자로 입력하세요.');
        else {
            $tags = Board_model::tag_list($all[$key]);
            $this->board_model->insert(array('board' => $key, 'member_id' => 0, 'title' => $title, 'body' => $body, 'pinned' => 1,
                'tag' => in_array(Board_model::RESERVED_TAG, $tags, TRUE) ? Board_model::RESERVED_TAG : NULL));
            $this->flash_ok($key === 'notice' ? '전체 공지를 올렸습니다. 모든 게시판 목록 맨 위에 보입니다.' : '공지를 올렸습니다. 해당 게시판 맨 위에 고정됩니다.');
        }
        redirect('_manager/boards');
    }

    /** POST: do = pin | unpin | delete, id */
    public function post_act()
    {
        if ($this->input->method() !== 'post' || ! $this->board_model->ready()) redirect('_manager/boards');
        $do = (string) $this->input->post('do');
        $id = (int) $this->input->post('id');
        if ($id < 1 || ! $this->board_model->find($id)) { $this->flash_err('글을 찾을 수 없습니다.'); redirect('_manager/boards'); }
        if ($do === 'pin' || $do === 'unpin') { $this->board_model->set_pinned($id, $do === 'pin'); $this->flash_ok($do === 'pin' ? '맨 위에 고정했습니다.' : '고정을 풀었습니다.'); }
        elseif ($do === 'delete') { $this->board_model->delete($id); $this->flash_ok('글을 삭제했습니다.'); }
        redirect('_manager/boards');
    }

    // ------------------------------------------------------------ 글·댓글 관리
    private function post_filter()
    {
        $boards = $this->board_model->all();
        $board = trim((string) $this->input->get('board'));
        if (! isset($boards[$board]) || $boards[$board]['kind'] === 'diary') $board = '';
        $q = trim((string) $this->input->get('q'));
        $q = mb_check_encoding($q, 'UTF-8') ? mb_substr($q, 0, 40) : '';
        $st = (string) $this->input->get('st');
        if (! in_array($st, array('hidden', 'pinned', 'staff'), TRUE)) $st = '';
        return array('board' => $board, 'q' => $q, 'st' => $st);
    }

    /** 되돌아갈 목록 주소: 허용한 조건(board, q, st, page)만 다시 조립 */
    private function posts_back($src)
    {
        $qs = array();
        parse_str((string) $src, $in);
        $boards = $this->board_model->all();
        if (isset($in['board']) && isset($boards[$in['board']])) $qs['board'] = $in['board'];
        if (isset($in['q']) && is_string($in['q']) && mb_check_encoding($in['q'], 'UTF-8') && $in['q'] !== '') $qs['q'] = mb_substr($in['q'], 0, 40);
        if (isset($in['st']) && in_array($in['st'], array('hidden', 'pinned', 'staff'), TRUE)) $qs['st'] = $in['st'];
        if (isset($in['page']) && (int) $in['page'] > 1) $qs['page'] = (int) $in['page'];
        return '_manager/boards/posts' . ($qs ? '?' . http_build_query($qs) : '');
    }

    /** GET: 모든 게시판 글 목록 (필터·검색·20개씩 페이지) */
    public function posts()
    {
        if (! $this->board_model->ready()) redirect('_manager/boards');
        $f = $this->post_filter();
        $page = max(1, (int) $this->input->get('page'));
        $total = $this->board_model->admin_count($f);
        $rows = $this->board_model->admin_posts($f, $page);
        if ($page > 1 && ! $rows) redirect('_manager/boards/posts');
        $this->render('_manager/board_posts', array(
            'boards' => $this->board_model->all(), 'f' => $f, 'rows' => $rows, 'total' => $total, 'page' => $page,
            'pages' => max(1, (int) ceil($total / Board_model::ADMIN_PER)), 'hid' => $this->board_model->admin_hidden_counts(),
            'votes' => $this->board_model->votes_ready(),
        ), '커뮤니티 글 관리');
    }

    /** POST: 선택한 글 한꺼번에 처리. ids[], do = delete | hide | unhide | pin | unpin */
    public function posts_bulk()
    {
        if ($this->input->method() !== 'post' || ! $this->board_model->ready()) redirect('_manager/boards');
        $back = $this->posts_back($this->input->post('back'));
        $do = (string) $this->input->post('do');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->input->post('ids')))));
        if (! in_array($do, array('delete', 'hide', 'unhide', 'pin', 'unpin'), TRUE)) { $this->flash_err('처리 방법을 고르세요.'); redirect($back); }
        if (! $ids) { $this->flash_err('글을 하나 이상 선택하세요.'); redirect($back); }
        $ids = array_slice($ids, 0, 100);
        $n = 0;
        foreach ($ids as $id) {
            if (! $this->board_model->find($id)) continue;
            if ($do === 'delete') $this->board_model->delete($id);
            elseif ($do === 'hide') $this->board_model->set_hidden($id, TRUE, 'admin');
            elseif ($do === 'unhide') $this->board_model->set_hidden($id, FALSE);
            else $this->board_model->set_pinned($id, $do === 'pin');
            $n++;
        }
        $label = array('delete' => '삭제', 'hide' => '숨김', 'unhide' => '숨김 해제', 'pin' => '고정', 'unpin' => '고정 해제');
        $this->flash_ok($n . '개 글을 ' . $label[$do] . '했습니다.');
        redirect($back);
    }

    /** GET: 한 글의 댓글 전체 (숨김 포함) 와 댓글별 처리 */
    public function comments($id = 0)
    {
        if (! $this->board_model->ready()) redirect('_manager/boards');
        $p = $this->board_model->find((int) $id);
        if (! $p) { $this->flash_err('글을 찾을 수 없습니다.'); redirect('_manager/boards/posts'); }
        $this->render('_manager/board_comments', array(
            'p' => $p, 'boards' => $this->board_model->all(), 'comments' => $this->board_model->admin_comments($p['id']),
            'votes' => $this->board_model->votes_ready(),
        ), '댓글 관리');
    }

    /** POST: 댓글 처리. id, do = delete | hide | unhide */
    public function comment_act()
    {
        if ($this->input->method() !== 'post' || ! $this->board_model->ready()) redirect('_manager/boards');
        $do = (string) $this->input->post('do');
        $c = $this->db->get_where('board_comments', array('id' => (int) $this->input->post('id')))->row_array();
        if (! $c || ! in_array($do, array('delete', 'hide', 'unhide'), TRUE)) { $this->flash_err('댓글을 찾을 수 없습니다.'); redirect('_manager/boards/posts'); }
        if ($do === 'delete') $this->board_model->delete_comment($c['id']);
        else $this->board_model->set_comment_hidden($c['id'], $do === 'hide', 'admin');
        $this->flash_ok(array('delete' => '댓글을 삭제했습니다.', 'hide' => '댓글을 숨겼습니다.', 'unhide' => '댓글 숨김을 풀었습니다.')[$do]);
        redirect('_manager/boards/comments/' . (int) $c['post_id']);
    }
}
