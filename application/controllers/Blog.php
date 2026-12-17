<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Blog extends Public_Controller
{
    const PER_PAGE = 12;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('post_model', 'category_model'));
    }

    private function listing($category, $page)
    {
        $page = max(1, (int) $page);
        $cid = $category ? $category['id'] : NULL;
        $total = $this->post_model->count_published($cid);
        // 전체 목록 1쪽은 첫 글을 가로로 크게(대표 글) 보여 주므로 1개를 더 가져와 아래 3칸 격자가 빈칸 없이 채워지게 함
        // (12개만 가져오면 대표 1 + 격자 11 → 마지막 줄에 빈칸). 2쪽부터는 그만큼 밀어서 가져옴
        $extra = $category ? 0 : 1;
        $pages = max(1, 1 + (int) ceil(max(0, $total - (self::PER_PAGE + $extra)) / self::PER_PAGE));
        if ($page > $pages) show_404();
        $limit = self::PER_PAGE + ($page === 1 ? $extra : 0);
        $offset = $page === 1 ? 0 : self::PER_PAGE + $extra + ($page - 2) * self::PER_PAGE;
        $this->meta = array(
            'title' => ($category ? $category['name'] . ' - ' : '') . "매거진 - 여행·축제·운세·영화 이야기 | {$site}" . ($page > 1 ? " ({$page}페이지)" : ''),
            'description' => $category && $category['description'] ? $category['description'] : '축제와 여행 코스, 사주와 운세, 영화 이야기를 사진과 함께 자세히 풀어 쓴 글 모음입니다.',
            'wide' => TRUE, 'body_class' => 'pg-blog',
            'canonical' => site_url(($category ? 'stories/category/' . $category['slug'] : 'stories') . ($page > 1 ? '/page/' . $page : '')),
        );
        $this->render('blog/index', array(
            'posts' => $this->post_model->latest($limit, $cid, $offset),
            'cats' => $this->category_model->all_with_counts(), 'current' => $category, 'total' => $total,
            'page' => $page, 'pages' => $pages,
            'base' => $category ? 'stories/category/' . $category['slug'] : 'stories',
            'all_total' => $this->post_model->count_published(),
        ));
    }

    public function index($page = 1) { $this->listing(NULL, $page); }

    /** 예전 /blog/... 주소 → /stories/... 로 301 (쿼리 문자열 유지) */
    public function legacy()
    {
        $rest = preg_replace('#^/index(?=/|$)#', '', substr($this->uri->uri_string(), strlen('blog')));   // /blog/index → /stories
        $qs = (string) $this->input->server('QUERY_STRING');
        redirect('stories' . $rest . ($qs !== '' ? '?' . $qs : ''), 'location', 301);
    }

    public function category($slug = '', $x = '', $page = 1)
    {
        $cat = $this->category_model->by_slug($slug);
        if (! $cat) show_404();
        $this->listing($cat, $x === 'page' ? $page : 1);
    }

    public function view($slug = '')
    {
        $preview = FALSE;
        $post = $this->post_model->get_public($slug);
        if (! $post) {
            // 관리자는 초안/예약 글도 미리볼 수 있다 (세션이 있는 경우만)
            $post = $this->post_model->get_public($slug, TRUE);
            if ($post) {
                $this->load->library(array('session', 'admin_auth'));
                if ($this->admin_auth->current() === NULL) $post = NULL; else $preview = TRUE;
            }
        }
        if (! $post) show_404();
        if (! $preview) {
            $this->visit_logger->attach_post($post['id']);
        }
        $this->load->library('md');
        $r = $this->md->render($post['content']);
        list($newer, $older) = $this->post_model->neighbors($post);
        $cover = $post['cover'] !== '' ? $this->cover_url($post['cover']) : '';
        $this->meta = array(
            'title' => "{$post['title']} | {$site}", 'description' => $post['description'] !== '' ? $post['description'] : truncate_text($post['content'], 140),
            'noindex' => $preview, 'og_image' => $cover, 'canonical' => site_url('stories/' . $post['slug']), 'body_class' => 'pg-post',
        );
        $comments = $this->comment_state($post, $preview);
        $this->render('blog/view', array(
            'comments_box' => $comments,
            'post' => $post, 'html' => $r['html'], 'toc' => $r['toc'], 'preview' => $preview, 'cover_url' => $cover,
            'newer' => $newer, 'older' => $older, 'related' => $this->post_model->related($post, 3),
            'tags' => $this->post_model->tag_list($post['tags']),
            'minutes' => reading_minutes($post['content']),
        ));
    }

    // ------------------------------------------------------------ 댓글 (회원만)
    /** 글 아래 댓글 구역에 넘길 값. 미리보기이거나 sql/migrate_post_comments.sql 실행 전이면 NULL → 숨김 */
    private function comment_state($post, $preview)
    {
        if ($preview) return NULL;
        $this->load->model(array('post_comment_model', 'report_model', 'board_model'));
        if (! $this->post_comment_model->ready()) return NULL;
        $m = $this->member !== NULL;
        return array(
            'comments' => $this->post_comment_model->list_for_post($post['id']), 'reasons' => Report_model::reasons(),
            'me_id' => $m ? (int) $this->member['id'] : 0, 'csrf' => $m ? $this->csrf_token() : '',
            'draft' => $m ? (string) $this->session->flashdata('draft') : '',
            'flash_ok' => $m ? $this->session->flashdata('ok') : '', 'flash_err' => $m ? $this->session->flashdata('err') : '',
        );
    }

    /** 댓글·신고 POST 공통: 로그인·CSRF 확인 */
    private function member_post()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('stories');
        $this->verify_csrf();
        $this->load->model(array('post_comment_model', 'report_model', 'board_model'));
        if (! $this->post_comment_model->ready()) show_404();
    }

    /** 댓글 구역으로 되돌아가며 안내 */
    private function bounce($slug, $type, $msg)
    {
        $this->session->set_flashdata($type, $msg);
        redirect('stories/' . $slug . '#comments');
    }

    private function is_public($status, $published_at)
    {
        return $status === 'published' && $published_at <= date('Y-m-d H:i:s');
    }

    public function comment($id = 0)
    {
        $this->member_post();
        $post = $this->post_model->find($id);
        if (! $post || ! $this->is_public($post['status'], $post['published_at'])) show_404();
        $slug = $post['slug'];

        $mid = (int) $this->member['id'];
        $body = (string) $this->input->post('body');
        if (! mb_check_encoding($body, 'UTF-8')) $this->bounce($slug, 'err', '올바르지 않은 문자가 들어 있어요.');
        $body = trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace("\r", '', $body))));
        $this->session->set_flashdata('draft', $body);
        if ($body === '') $this->bounce($slug, 'err', '댓글 내용을 입력하세요.');
        if (mb_strlen($body) > Board_model::COMMENT_MAX) $this->bounce($slug, 'err', '댓글은 ' . Board_model::COMMENT_MAX . '자 이내로 써 주세요.');
        if ($this->post_comment_model->seconds_since_last($mid) < Board_model::COMMENT_GAP) $this->bounce($slug, 'err', '댓글을 너무 빨리 쓰고 있어요. 잠시 뒤에 다시 시도해 주세요.');
        if ($this->post_comment_model->count_today($mid) >= Board_model::COMMENT_DAILY) $this->bounce($slug, 'err', '오늘 쓸 수 있는 댓글 수를 넘었어요.');

        $this->load->library('content_filter');
        $f = $this->content_filter->filter_text($body);
        $this->post_comment_model->add($post['id'], $mid, $f['text'], $f['hits'] > 0);
        $this->session->set_flashdata('draft', '');
        $this->bounce($slug, 'ok', '댓글을 남겼어요.' . ($f['hits'] > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌어 등록됐어요.' : ''));
    }

    /** 본인 댓글만 삭제 (운영자는 관리자 > 신고·필터에서) */
    public function comment_delete($cid = 0)
    {
        $this->member_post();
        $c = $this->post_comment_model->find($cid);
        if (! $c || (int) $c['member_id'] !== (int) $this->member['id']) show_404();
        $this->post_comment_model->delete($c['id']);
        $this->bounce($c['slug'], 'ok', '댓글을 삭제했어요.');
    }

    public function report()
    {
        $this->member_post();
        $me = (int) $this->member['id'];
        $tid = (int) $this->input->post('target_id');
        $c = $this->post_comment_model->find($tid);
        if ($this->input->post('target_type') !== 'pcomment' || ! $c || (int) $c['hidden'] === 1 || $c['member_status'] !== 'active'
            || ! $this->is_public($c['post_status'], $c['published_at'])) show_404();
        $reason = (string) $this->input->post('reason');
        if ((int) $c['member_id'] === $me) $this->bounce($c['slug'], 'err', '내가 쓴 댓글은 신고할 수 없어요.');
        if (! array_key_exists($reason, Report_model::reasons())) $this->bounce($c['slug'], 'err', '신고 사유를 선택해 주세요.');
        if ($this->report_model->count_today($me) >= Report_model::DAILY_LIMIT) $this->bounce($c['slug'], 'err', '오늘 할 수 있는 신고 수를 넘었어요.');

        $detail = trim((string) $this->input->post('detail'));
        $detail = mb_check_encoding($detail, 'UTF-8') ? mb_substr(str_replace(array("\r", "\n"), ' ', $detail), 0, 200) : '';
        $this->load->library('content_filter');
        $detail = $this->content_filter->filter_text($detail)['text'];

        if ($this->report_model->add('pcomment', $tid, $me, $reason, $detail) === 'dup') $this->bounce($c['slug'], 'err', '이미 신고하셨어요.');
        if ($this->report_model->open_reporters('pcomment', $tid) >= Report_model::AUTO_HIDE_AT) $this->post_comment_model->set_hidden($tid, TRUE, 'auto');
        $this->bounce($c['slug'], 'ok', '신고가 접수됐어요. 운영자가 확인할게요. 알려 주셔서 고마워요.');
    }

    /** 업로드 이미지는 /uploads/..., 외부 주소는 그대로 */
    private function cover_url($c)
    {
        return preg_match('#^https?://#i', $c) ? $c : base_url(ltrim($c, '/'));
    }
}
