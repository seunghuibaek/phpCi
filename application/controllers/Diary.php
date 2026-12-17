<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 오늘 이야기: 공개 목록/보기, 내 이야기, 쓰기/수정/삭제, 사진 업로드(Ajax)
 * - 공개(public) 이야기는 누구나, 나만 보기(private) 이야기는 작성자만 볼 수 있습니다. (남의 비공개 글은 404)
 * - 본문은 Html_sanitizer 로 허용 목록만 남겨 저장하고, 사진은 Image_uploader 가 1200px 이하 WebP 로 변환합니다.
 * - 글·제목·댓글은 Content_filter 로 비속어·광고 링크·연락처를 *로 가려 저장하고, 회원 신고가 쌓이면 자동으로 숨깁니다. (운영자는 관리자 > 신고·필터)
 * - 기본은 noindex. 단 공개(public)이고 숨김이 아닌 이야기 보기와, 공개 목록 첫 쪽(필터·쪽 이동 없음)만 색인을 허용합니다. 나만 보기·숨김 글은 항상 noindex.
 */
class Diary extends Public_Controller
{
    const MAX_BODY_BYTES = 400000;
    const MAX_TEXT_CHARS = 20000;
    const MEMBER_QUOTA = 104857600;   // 회원당 사진 100MB
    const DAILY_UPLOADS = 40;         // 하루 업로드 장수

    public function __construct()
    {
        parent::__construct();
        $this->load->model('diary_model');
        $this->load->library('diary_context');
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-diary';
        $this->output->set_header('X-Robots-Tag: noindex, follow');   // 색인은 안 해도 링크는 따라가게 (회원이 쓴 외부 링크는 Html_sanitizer 가 rel="nofollow ugc")
    }

    /** 검색엔진 색인을 허용 (기본 noindex 해제) */
    private function allow_index()
    {
        $this->meta['noindex'] = FALSE;
        $this->output->set_header('X-Robots-Tag: index, follow');
    }

    private function page_meta($title)
    {
    }

    private function can_view($d)
    {
        if ($this->is_owner($d)) return TRUE;   // 작성자는 나만 보기·숨김 글도 볼 수 있음 (숨김이면 안내 문구가 나옴)
        if ($d['visibility'] !== 'public' || (int) $d['hidden'] === 1) return FALSE;
        return ! isset($d['member_status']) || $d['member_status'] === 'active';
    }

    private function is_owner($d)
    {
        return $this->member !== NULL && (int) $d['member_id'] === (int) $this->member['id'];
    }

    private function json($data, $status = 200)
    {
        $this->output->set_status_header($status)->set_header('Cache-Control: no-store')
            ->set_content_type('application/json', 'utf-8')->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    private function flash_data()
    {
        if ($this->member === NULL || ! isset($this->session)) return array('flash_ok' => '', 'flash_err' => '');
        return array('flash_ok' => $this->session->flashdata('ok'), 'flash_err' => $this->session->flashdata('err'));
    }

    // ------------------------------------------------------------ 사이드바
    /**
     * 오른쪽 사이드바 자료.
     * $owner_id: 지금 보는 글(목록)의 주인 (모르면 0). 카테고리는 주인 기준(없으면 로그인한 나), 주제는 내 글을 보는 중이면 내 것·아니면 공개 글 전체.
     */
    private function sidebar_data($owner_id, $cur_c = 0, $cur_t = '', $read_diary = NULL, $mine = FALSE)
    {
        $this->load->model('stats_model');
        $me = $this->member !== NULL ? (int) $this->member['id'] : 0;
        $owner = (int) $owner_id;
        $is_me = $me > 0 && $owner === $me;
        $cat_owner = $owner > 0 ? $owner : $me;
        $cat_me = $cat_owner > 0 && $cat_owner === $me;
        return array(
            'me' => $me, 'is_me' => $is_me, 'owner' => $owner, 'cur_c' => (int) $cur_c, 'cur_t' => (string) $cur_t,
            'cat_owner' => $cat_owner, 'cat_me' => $cat_me,
            'cat_owner_name' => ($cat_owner > 0 && ! $cat_me) ? $this->diary_model->member_nickname($cat_owner) : '',
            'cat_base' => $cat_me ? 'diary/mine' : 'diary',
            'cats' => $cat_owner > 0 ? $this->diary_model->side_categories($cat_owner, $cat_me) : array(),
            'cat_total' => $cat_owner > 0 ? $this->diary_model->side_total($cat_owner, $cat_me) : 0,
            'tag_base' => $is_me ? 'diary/mine' : 'diary',
            'topics' => $this->diary_model->side_topics($is_me ? $me : 0),
            'recent' => $this->diary_model->side_recent($owner, $is_me),
            'recent_owner_name' => ($owner > 0 && ! $is_me) ? $this->diary_model->member_nickname($owner) : '',
            'comments' => $this->diary_model->side_comments($owner),
            'stats' => $me > 0 ? $this->diary_model->member_stats($me) : NULL,
            // 이야기 보기에서는 사이트 전체 방문자 대신 그 이야기를 읽은 사람 수 (공개 이야기만, 나머지는 NULL)
            // 내 이야기 목록에서는 내 공개 이야기를 읽은 사람 수 (사이트 전체 방문자는 공개 목록에서만)
            'visitors' => ($read_diary === NULL && ! $mine) ? $this->stats_model->visitor_summary() : NULL,
            'my_reads' => ($mine && $me > 0) ? $this->diary_model->my_read_summary($me) : NULL,
            'reads' => ($read_diary !== NULL && $read_diary['visibility'] === 'public' && (int) $read_diary['hidden'] === 0) ? $this->diary_model->read_count($read_diary['id']) : NULL,
        );
    }

    // ------------------------------------------------------------ 목록
    /** ?y=2026&m=11 → array(연, 월). 값이 이상하면 0 (전체). 월은 연이 있을 때만 */
    private function period_filter()
    {
        $y = (int) $this->input->get('y'); $m = (int) $this->input->get('m');
        if ($y < 2000 || $y > 2100) return array(0, 0);
        return array($y, ($m >= 1 && $m <= 12) ? $m : 0);
    }

    private function list_data($mode, $base, $page)
    {
        list($y, $m) = $this->period_filter();
        $mine = $mode === 'mine';
        $mid = $mine ? (int) $this->member['id'] : 0;
        $t = (string) $this->input->get('t');
        if (! Diary_context::is_topic($t)) $t = '';
        $cid = max(0, (int) $this->input->get('c'));   // 카테고리 번호 (내 이야기에서는 내 카테고리 글만, 공개 목록에서는 그 회원의 공개 글만 나옴)
        $total = $mine ? $this->diary_model->count_by_member($mid, $y, $m, $t, $cid) : $this->diary_model->count_public($y, $m, $t, $cid);
        $rows = $mine ? $this->diary_model->list_by_member($mid, $page, Diary_model::PER_PAGE, $y, $m, $t, $cid) : $this->diary_model->list_public($page, $y, $m, $t, $cid);
        // 카테고리 이름은 보여 줄 글이 있을 때만 알려 줌 (번호를 돌려 보며 남의 카테고리 이름을 알아내지 못하게)
        $cat = ($cid > 0 && $total > 0) ? $this->diary_model->category_info($cid) : NULL;
        if ($page > 1 && ! $rows) show_404();
        $periods = $this->diary_model->period_counts($mid);
        $label = $y ? ($y . '년' . ($m ? ' ' . $m . '월' : '')) : '';
        // 기간 요약(내 이야기만): 연·월을 고르면 그 기간, 아니면 이번 달
        $summary = NULL;
        if ($mine) {
            $sy = $y ?: (int) date('Y'); $sm = $y ? $m : (int) date('n');
            $summary = Diary_context::summarize($this->diary_model->context_rows($mid, $sy, $sm), $y ? $label : '이번 달');
        }
        $qp = array();
        if ($y) $qp[] = 'y=' . $y;
        if ($y && $m) $qp[] = 'm=' . $m;
        $qs_clear = $qp ? '?' . implode('&', $qp) : '';
        if ($t !== '') $qp[] = 't=' . rawurlencode($t);
        if ($cid > 0) $qp[] = 'c=' . $cid;
        $owner = $mine ? $mid : ($cat ? (int) $cat['member_id'] : 0);   // 사이드바 기준: 내 이야기이면 나, 카테고리를 보는 중이면 그 회원
        return array(
            'side' => $this->sidebar_data($owner, $cid, $t, NULL, $mine),
            'mode' => $mode, 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / Diary_model::PER_PAGE)), 'base' => $base,
            'y' => $y, 'm' => $m, 'periods' => $periods, 'label' => $label,
            'topic' => $t, 'cid' => $cid, 'cat' => $cat, 'summary' => $summary, 'qs_clear' => $qs_clear,
            'qs' => $qp ? '?' . implode('&', $qp) : '',
        ) + $this->flash_data();
    }

    /** /diary : 공개 이야기 (?y=연&m=월 로 기간별 보기) */
    public function index($page = 1)
    {
        $page = max(1, (int) $page);
        $this->meta['wide'] = TRUE;
        $data = $this->list_data('public', 'diary', $page);
        $this->page_meta(($data['label'] !== '' ? $data['label'] . ' ' : '') . '오늘 이야기');
        if ($page === 1 && ! $this->input->get()) $this->allow_index();
        $this->render('diary/list', $data);
    }

    /** /diary/mine : 내 이야기 (비공개 포함) */
    public function mine($page = 1)
    {
        $this->require_login();
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $page = max(1, (int) $page);
        $this->meta['wide'] = TRUE;
        $data = $this->list_data('mine', 'diary/mine', $page);
        $data['pending_draft'] = $this->diary_model->pending_new_draft($this->member['id']);
        $this->page_meta(($data['label'] !== '' ? $data['label'] . ' ' : '') . '내 이야기');
        $this->render('diary/list', $data);
    }

    // ------------------------------------------------------------ 보기
    public function view($id = 0)
    {
        $d = $this->diary_model->find($id);
        if (! $d || ! $this->can_view($d)) show_404();
        if ($d['visibility'] !== 'public') $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->page_meta($d['title']);
        $this->meta['wide'] = TRUE;
        $this->meta['description'] = $d['excerpt'];
        $is_hidden = (int) $d['hidden'] === 1;
        $open = $d['visibility'] === 'public' && ! $is_hidden;   // 댓글·신고는 공개되어 있고 숨김이 아닐 때만
        if ($open && (! isset($d['member_status']) || $d['member_status'] === 'active')) $this->allow_index();   // 공개 글만 색인
        $this->load->model(array('comment_model', 'report_model'));
        if ($open && ! $this->is_owner($d)) $this->record_read($d);
        $data = array('side' => $this->sidebar_data($d['member_id'], (int) $d['category_id'], '', $d), 'd' => $d, 'body' => $this->diary_model->display_html($d['body'], TRUE), 'owner' => $this->is_owner($d), 'topics' => Diary_context::topic_list($d['topics']),
            'is_hidden' => $is_hidden, 'show_comments' => $open, 'comments' => $open ? $this->comment_model->list_for_diary($d['id']) : array(),
            'reasons' => Report_model::reasons(), 'me_id' => $this->member !== NULL ? (int) $this->member['id'] : 0,
            'draft' => ($this->member !== NULL && isset($this->session)) ? (string) $this->session->flashdata('draft') : '');
        if ($this->member !== NULL) $data['csrf'] = $this->csrf_token();
        $this->render('diary/view', $data + $this->flash_data());
    }

    /** 공개 이야기를 연 사람을 한 번만 기록: 회원은 번호, 비회원은 (IP+UA+사이트 고유값) 해시. IP 원문은 저장하지 않음. 글쓴이 본인·봇은 제외 */
    private function record_read($d)
    {
        $ua = (string) $this->input->server('HTTP_USER_AGENT');
        if ($this->visit_logger->is_bot($ua)) return;
        if ($this->member !== NULL) {
            $key = 'm' . (int) $this->member['id'];
        } else {
            $local = is_file(APPPATH . 'config/local.php') ? (require APPPATH . 'config/local.php') : array();
            $salt = isset($local['encryption_key']) ? $local['encryption_key'] : 'salt';
            $key = 'g' . md5((string) $this->input->ip_address() . '|' . $ua . '|diary|' . $salt);
        }
        $this->diary_model->record_read($d['id'], $key);
    }

    // ------------------------------------------------------------ 쓰기 / 수정
    public function write()
    {
        $this->require_login();
        $this->form(NULL);
    }

    public function edit($id = 0)
    {
        $this->require_login();
        $d = $this->diary_model->find($id);
        if (! $d || ! $this->is_owner($d)) show_404();
        $this->form($d);
    }

    private function form($d)
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $today = date('Y-m-d');
        $v = $d ? array('date' => $d['diary_date'], 'title' => $d['title'], 'visibility' => $d['visibility'], 'mood' => $d['mood'], 'category' => $d['category_id'], 'new_category' => '', 'body' => $this->diary_model->display_html($d['body']))
                : array('date' => $today, 'title' => '', 'visibility' => 'private', 'mood' => NULL, 'category' => NULL, 'new_category' => '', 'body' => '');
        $err = '';
        $slot = $d ? (int) $d['id'] : 0;   // 임시저장 칸: 0=새 글, 그 외=수정 중인 이야기 번호

        if ($this->input->method() === 'post') {
            $this->verify_csrf();
            $v['date'] = trim((string) $this->input->post('diary_date'));
            $v['title'] = trim((string) $this->input->post('title'));
            $v['visibility'] = $this->input->post('visibility') === 'public' ? 'public' : 'private';
            $v['mood'] = Diary_context::mood_or_null($this->input->post('mood'));
            $v['category'] = $this->diary_model->own_category($this->member['id'], $this->input->post('category_id'));   // 내 카테고리만
            $v['new_category'] = trim(preg_replace('/\s+/u', ' ', (string) $this->input->post('new_category')));
            $raw = (string) $this->input->post('body');
            $v['body'] = $raw;

            $dt = DateTime::createFromFormat('Y-m-d', $v['date']);
            if (! mb_check_encoding($v['title'] . $raw, 'UTF-8')) { $err = '올바르지 않은 문자가 들어 있어요. 다시 입력해 주세요.'; $v['title'] = ''; $raw = ''; $v['body'] = ''; }
            elseif (! $dt || $dt->format('Y-m-d') !== $v['date']) $err = '날짜를 올바르게 입력하세요.';
            elseif ($v['date'] > $today) $err = '오늘보다 뒤의 날짜는 쓸 수 없어요.';
            elseif ($v['date'] < '2000-01-01') $err = '날짜를 올바르게 입력하세요.';
            elseif (mb_strlen($v['title']) < 1) $err = '제목을 입력하세요.';
            elseif (mb_strlen($v['title']) > 80) $err = '제목은 80자 이내로 입력하세요.';
            elseif (strlen($raw) > self::MAX_BODY_BYTES) $err = '글이 너무 깁니다. 나누어 써 주세요.';
            elseif (($cerr = $this->new_category_problem($v['new_category'])) !== '') $err = $cerr;
            else {
                $this->load->library('html_sanitizer');
                $clean = $this->html_sanitizer->clean($raw, $this->diary_model->member_images($this->member['id']), base_url());
                // 비속어·광고 링크·연락처를 *로 (제목과 본문 모두). 마스킹은 글자 수를 바꾸지 않으므로 길이 검사에 영향 없음
                $this->load->library('content_filter');
                $fh = $this->content_filter->filter_html($clean['html']);
                $ft = $this->content_filter->filter_text($v['title']);
                $clean['html'] = $fh['html'];
                $v['title'] = $ft['text'];
                $hits = $fh['hits'] + $ft['hits'];
                $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(array('</p>', '<br>', '</li>', '</h2>', '</h3>', '</h4>'), ' ', preg_replace('~<iframe\b[^>]*></iframe>~', ' [영상] ', $clean['html']))), ENT_QUOTES, 'UTF-8')));
                if ($text === '' && ! $clean['images']) $err = '내용을 입력하세요.';
                elseif (mb_strlen($text) > self::MAX_TEXT_CHARS) $err = '글이 너무 깁니다. (최대 ' . number_format(self::MAX_TEXT_CHARS) . '자)';
                else {
                    $tp = Diary_context::detect_topics($v['title'] . ' ' . $text);
                    if ($v['new_category'] !== '') $v['category'] = $this->diary_model->category_by_name($this->member['id'], $v['new_category']);   // 새 카테고리는 글이 저장될 때 만듦
                    $row = array(
                        'category_id' => $v['category'],
                        'diary_date' => $v['date'], 'title' => $v['title'], 'body' => $clean['html'],
                        'excerpt' => mb_substr($text, 0, 120), 'cover' => $clean['images'] ? $clean['images'][0] : NULL, 'visibility' => $v['visibility'],
                        'mood' => $v['mood'], 'topics' => $tp !== '' ? $tp : NULL, 'filtered' => $hits > 0 ? 1 : 0,
                    );
                    if ($d) { $this->diary_model->update($d['id'], $row); $id = (int) $d['id']; }
                    else { $id = $this->diary_model->insert($row + array('member_id' => (int) $this->member['id'])); }
                    $this->load->library('image_uploader');
                    foreach ($this->diary_model->sync_images($id, $this->member['id'], $clean['images']) as $p) $this->image_uploader->delete($p);
                    foreach ($this->diary_model->stale_images($this->member['id']) as $p) $this->image_uploader->delete($p);
                    $this->diary_model->delete_draft($this->member['id'], $slot);   // 저장했으니 임시저장은 정리
                    $this->session->set_flashdata('ok', ($d ? '이야기를 수정했어요.' : '이야기를 저장했어요.') . ($hits > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌어 저장됐어요.' : ''));
                    redirect('diary/' . $id);
                }
            }
            // 오류가 나면 입력 내용을 그대로 되돌려 보여 줌 (화면용 주소로 변환)
            $v['body'] = $this->diary_model->display_html($raw);
        }

        $this->ensure_session();
        $this->page_meta($d ? '이야기 수정' : '이야기 쓰기');
        $this->load->library('image_uploader');
        $this->render('diary/form', array(
            'd' => $d, 'v' => $v, 'moods' => Diary_context::moods(), 'categories' => $this->diary_model->categories($this->member['id']), 'error' => $err, 'csrf' => $this->csrf_token(), 'today' => $today,
            'upload_ok' => $this->image_uploader->available(),
            'slot' => $slot, 'draft' => $this->draft_for_client($slot, $d), 'mid' => (int) $this->member['id'],
        ));
    }

    /** 새 카테고리 이름 검사: 문제가 있으면 안내 문구, 없으면 '' (비어 있으면 만들지 않음) */
    private function new_category_problem($name)
    {
        if ($name === '') return '';
        if (mb_strlen($name) > Diary_model::CATEGORY_NAME_MAX) return '카테고리 이름은 ' . Diary_model::CATEGORY_NAME_MAX . '자 이내로 입력하세요.';
        if (preg_match('/[\x00-\x1F\x7F<>]/u', $name)) return '카테고리 이름에 쓸 수 없는 문자가 있어요.';
        $this->load->library('content_filter');
        $f = $this->content_filter->filter_text($name);
        if ($f['hits'] > 0) return '카테고리 이름에 쓸 수 없는 표현(비속어·광고 링크·연락처)이 들어 있어요.';
        $exists = $this->db->where('member_id', (int) $this->member['id'])->where('name', $name)->count_all_results('diary_categories') > 0;
        if (! $exists && $this->diary_model->category_count($this->member['id']) >= Diary_model::CATEGORY_MAX) return '카테고리는 ' . Diary_model::CATEGORY_MAX . '개까지 만들 수 있어요. 기존 카테고리를 골라 주세요.';
        return '';
    }

    // ------------------------------------------------------------ 삭제
    public function delete($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('diary/' . (int) $id);
        $this->verify_csrf();
        $d = $this->diary_model->find($id);
        if (! $d || ! $this->is_owner($d)) show_404();
        $this->load->library('image_uploader');
        foreach ($this->diary_model->delete($d['id']) as $p) $this->image_uploader->delete($p);
        $this->session->set_flashdata('ok', '이야기를 삭제했어요.');
        redirect('diary/mine');
    }

    // ------------------------------------------------------------ 댓글 (회원만)
    private function bounce($diary_id, $type, $msg)
    {
        $this->session->set_flashdata($type, $msg);
        redirect('diary/' . (int) $diary_id . '#comments');
    }

    /** POST /diary/comment/번호 */
    public function comment($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('diary/' . (int) $id);
        $this->verify_csrf();
        $d = $this->diary_model->find($id);
        if (! $d || ! $this->can_view($d) || $d['visibility'] !== 'public' || (int) $d['hidden'] === 1) show_404();

        $this->load->model('comment_model');
        $mid = (int) $this->member['id'];
        $body = (string) $this->input->post('body');
        $body = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace("\r", '', $body));
        $body = trim(preg_replace("/\n{3,}/", "\n\n", $body));
        $this->session->set_flashdata('draft', $body);   // 오류가 나도 쓴 글이 사라지지 않게
        if (! mb_check_encoding($body, 'UTF-8')) $this->bounce($d['id'], 'err', '올바르지 않은 문자가 들어 있어요.');
        if ($body === '') $this->bounce($d['id'], 'err', '댓글 내용을 입력하세요.');
        if (mb_strlen($body) > Comment_model::MAX_LEN) $this->bounce($d['id'], 'err', '댓글은 ' . Comment_model::MAX_LEN . '자 이내로 써 주세요.');
        if ($this->comment_model->seconds_since_last($mid) < Comment_model::MIN_GAP_SECONDS) $this->bounce($d['id'], 'err', '댓글을 너무 빨리 쓰고 있어요. 잠시 뒤에 다시 시도해 주세요.');
        if ($this->comment_model->count_today($mid) >= Comment_model::DAILY_LIMIT) $this->bounce($d['id'], 'err', '오늘 쓸 수 있는 댓글 수를 넘었어요.');

        $this->load->library('content_filter');
        $f = $this->content_filter->filter_text($body);
        $this->comment_model->add($d['id'], $mid, $f['text'], $f['hits'] > 0);
        $this->session->set_flashdata('draft', '');
        $this->bounce($d['id'], 'ok', '댓글을 남겼어요.' . ($f['hits'] > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌어 등록됐어요.' : ''));
    }

    /** POST /diary/comment/delete/번호 : 댓글 쓴 사람 또는 그 이야기의 주인 */
    public function comment_delete($cid = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('diary');
        $this->verify_csrf();
        $this->load->model('comment_model');
        $c = $this->comment_model->find($cid);
        $me = (int) $this->member['id'];
        if (! $c || ((int) $c['member_id'] !== $me && (int) $c['diary_owner'] !== $me)) show_404();
        $this->comment_model->delete($c['id']);
        $this->bounce($c['diary_id'], 'ok', '댓글을 삭제했어요.');
    }

    // ------------------------------------------------------------ 신고 (회원만)
    /** POST /diary/report : target_type=diary|comment, target_id, reason, detail */
    public function report()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('diary');
        $this->verify_csrf();
        $this->load->model(array('comment_model', 'report_model'));
        $type = (string) $this->input->post('target_type');
        $tid = (int) $this->input->post('target_id');
        $reason = (string) $this->input->post('reason');
        $reasons = Report_model::reasons();
        $me = (int) $this->member['id'];

        if ($type === 'comment') {
            $c = $this->comment_model->find($tid);
            $d = $c ? $this->diary_model->find($c['diary_id']) : NULL;
            if (! $c || ! $d || (int) $c['hidden'] === 1) show_404();
            $own = (int) $c['member_id'] === $me;
        } elseif ($type === 'diary') {
            $d = $this->diary_model->find($tid);
            if (! $d) show_404();
            $own = (int) $d['member_id'] === $me;
        } else {
            show_404();
        }
        // 공개되어 보이는 글에 대해서만 신고할 수 있음 (비공개·숨김·차단된 작성자의 글은 신고 대상이 아님)
        if ($d['visibility'] !== 'public' || (int) $d['hidden'] === 1 || (isset($d['member_status']) && $d['member_status'] !== 'active')) show_404();
        $back = 'diary/' . (int) $d['id'] . ($type === 'comment' ? '#comments' : '');
        if ($own) { $this->session->set_flashdata('err', '내가 쓴 글은 신고할 수 없어요.'); redirect($back); }
        if (! isset($reasons[$reason])) { $this->session->set_flashdata('err', '신고 사유를 선택해 주세요.'); redirect($back); }
        if ($this->report_model->count_today($me) >= Report_model::DAILY_LIMIT) { $this->session->set_flashdata('err', '오늘 할 수 있는 신고 수를 넘었어요.'); redirect($back); }

        $detail = trim((string) $this->input->post('detail'));
        $detail = mb_check_encoding($detail, 'UTF-8') ? mb_substr(str_replace(array("\r", "\n"), ' ', $detail), 0, 200) : '';
        $this->load->library('content_filter');
        $detail = $this->content_filter->filter_text($detail)['text'];

        if ($this->report_model->add($type, $tid, $me, $reason, $detail) === 'dup') {
            $this->session->set_flashdata('err', '이미 신고하셨어요.');
            redirect($back);
        }
        // 서로 다른 회원 N명이 신고하면 운영자 확인 전까지 자동으로 숨김
        if ($this->report_model->open_reporters($type, $tid) >= Report_model::AUTO_HIDE_AT) {
            if ($type === 'comment') $this->comment_model->set_hidden($tid, TRUE, 'auto');
            else $this->diary_model->set_hidden($tid, TRUE, 'auto');
        }
        $this->session->set_flashdata('ok', '신고가 접수됐어요. 운영자가 확인할게요. 알려 주셔서 고마워요.');
        redirect($back);
    }

    // ------------------------------------------------------------ 임시저장 · 세션 유지 (Ajax)
    /** 쓰기 화면이 읽을 임시저장 정보. 수정 중인 글이면 글보다 새로운 임시저장만 */
    private function draft_for_client($slot, $d)
    {
        $dr = $this->diary_model->get_draft($this->member['id'], $slot);
        if (! $dr) return NULL;
        if ($d && strtotime($dr['updated_at']) < strtotime($d['updated_at'])) return NULL;
        return array('title' => $dr['title'], 'body' => $this->diary_model->display_html($dr['body']), 'mood' => $dr['mood'],
            'visibility' => $dr['visibility'], 'date' => $dr['diary_date'], 'ts' => strtotime($dr['updated_at']) * 1000);
    }

    private function ajax_guard()
    {
        if (strtoupper($this->input->method()) !== 'POST') { $this->json(array('ok' => FALSE, 'message' => 'method'), 405); return FALSE; }
        if ($this->member === NULL) { $this->json(array('ok' => FALSE, 'message' => '로그인이 필요합니다.', 'login' => TRUE), 401); return FALSE; }
        if ($this->input->get_request_header('X-Requested-With') !== 'fetch') { $this->json(array('ok' => FALSE, 'message' => 'forbidden'), 403); return FALSE; }
        $this->verify_csrf(TRUE);
        return TRUE;
    }

    /**
     * GET /diary/ping : 에디터가 열려 있는 동안 주기적으로 호출 -> 세션을 유지하고 보안 토큰을 새로 알려 줌.
     * 로그인 유지 기기에서 세션이 만료됐다면 이 요청에서 자동으로 복원되고, 새 토큰이 내려옴.
     */
    public function ping()
    {
        $this->output->set_header('Cache-Control: no-store');
        if ($this->member === NULL) return $this->json(array('ok' => TRUE, 'member' => FALSE));
        $this->json(array('ok' => TRUE, 'member' => TRUE, 'csrf' => $this->csrf_token()));
    }

    /** POST /diary/category : name -> 카테고리를 바로 만들고(이미 있으면 그것을) 번호·이름을 돌려줌. 글 저장과 무관 */
    public function category_add()
    {
        if (! $this->ajax_guard()) return;
        $name = trim(preg_replace('/\s+/u', ' ', (string) $this->input->post('name')));
        if ($name === '') return $this->json(array('ok' => FALSE, 'message' => '추가할 카테고리 이름을 입력하세요.'), 422);
        if (! mb_check_encoding($name, 'UTF-8')) return $this->json(array('ok' => FALSE, 'message' => '올바르지 않은 문자가 들어 있어요.'), 422);
        if (($err = $this->new_category_problem($name)) !== '') return $this->json(array('ok' => FALSE, 'message' => $err), 422);
        $id = $this->diary_model->category_by_name($this->member['id'], $name);
        if (! $id) return $this->json(array('ok' => FALSE, 'message' => '카테고리를 만들지 못했어요. 잠시 뒤 다시 시도해 주세요.'), 500);
        $this->json(array('ok' => TRUE, 'id' => $id, 'name' => $name, 'count' => $this->diary_model->category_count($this->member['id']), 'max' => Diary_model::CATEGORY_MAX));
    }

    // ------------------------------------------------------------ 카테고리 관리 (이름 바꾸기·삭제)
    /** GET /diary/categories : 내 카테고리 목록과 이름 바꾸기·삭제 */
    public function categories()
    {
        $this->require_login();
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->page_meta('카테고리 관리');
        $this->render('diary/categories', array(
            'cats' => $this->diary_model->categories_with_count($this->member['id']), 'csrf' => $this->csrf_token(),
            'max' => Diary_model::CATEGORY_MAX, 'name_max' => Diary_model::CATEGORY_NAME_MAX,
        ) + $this->flash_data());
    }

    /** POST /diary/categories/rename/번호 : name */
    public function category_rename($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('diary/categories');
        $this->verify_csrf();
        $cat = $this->diary_model->own_category_row($this->member['id'], $id);
        if (! $cat) show_404();
        $name = trim(preg_replace('/\s+/u', ' ', (string) $this->input->post('name')));
        if ($name === '') return $this->category_bounce('err', '새 카테고리 이름을 입력하세요.');
        if (! mb_check_encoding($name, 'UTF-8')) return $this->category_bounce('err', '올바르지 않은 문자가 들어 있어요.');
        if ($name === $cat['name']) return $this->category_bounce('ok', '이름이 그대로예요.');
        if (($err = $this->new_category_problem($name)) !== '') return $this->category_bounce('err', $err);
        if (! $this->diary_model->rename_category($this->member['id'], $cat['id'], $name)) return $this->category_bounce('err', '같은 이름의 카테고리가 이미 있어요.');
        $this->category_bounce('ok', '카테고리 이름을 「' . $name . '」(으)로 바꿨어요.');
    }

    /** POST /diary/categories/delete/번호 : 이야기는 지우지 않고 카테고리만 없앰 */
    public function category_delete($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('diary/categories');
        $this->verify_csrf();
        $cat = $this->diary_model->own_category_row($this->member['id'], $id);
        if (! $cat) show_404();
        $n = $this->diary_model->delete_category($this->member['id'], $cat['id']);
        $this->category_bounce('ok', '카테고리 「' . $cat['name'] . '」을(를) 삭제했어요.' . ($n > 0 ? ' 이 카테고리의 이야기 ' . $n . '편은 카테고리 없이 그대로 남아 있어요.' : ''));
    }

    private function category_bounce($type, $msg)
    {
        $this->session->set_flashdata($type, $msg);
        redirect('diary/categories');
    }

    /** POST /diary/draft : slot(new|이야기번호), title, body, mood, visibility, diary_date */
    public function draft()
    {
        if (! $this->ajax_guard()) return;
        $mid = (int) $this->member['id'];
        $slot = (string) $this->input->post('slot');
        $diary_id = 0;
        if ($slot !== 'new') {
            if (! ctype_digit($slot) || (int) $slot < 1) return $this->json(array('ok' => FALSE, 'message' => 'slot'), 400);
            $d = $this->diary_model->find((int) $slot);
            if (! $d || ! $this->is_owner($d)) return $this->json(array('ok' => FALSE, 'message' => 'not found'), 404);
            $diary_id = (int) $slot;
        }
        $title = trim((string) $this->input->post('title'));
        $raw = (string) $this->input->post('body');
        if (! mb_check_encoding($title . $raw, 'UTF-8')) return $this->json(array('ok' => FALSE, 'message' => 'encoding'), 400);
        if (strlen($raw) > self::MAX_BODY_BYTES) return $this->json(array('ok' => FALSE, 'message' => '글이 너무 길어 임시저장할 수 없어요.'), 413);

        $this->load->library('html_sanitizer');
        $clean = $this->html_sanitizer->clean($raw, $this->diary_model->member_images($mid), base_url());
        $text = trim(html_entity_decode(strip_tags(str_replace('<', ' <', $clean['html'])), ENT_QUOTES, 'UTF-8'));
        if ($title === '' && $text === '' && ! $clean['images']) {   // 비어 있으면 저장해 둘 이유가 없음
            $this->diary_model->delete_draft($mid, $diary_id);
            return $this->json(array('ok' => TRUE, 'saved' => FALSE));
        }
        $date = trim((string) $this->input->post('diary_date'));
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        $date = ($dt && $dt->format('Y-m-d') === $date && $date >= '2000-01-01' && $date <= date('Y-m-d')) ? $date : NULL;
        $at = $this->diary_model->save_draft($mid, $diary_id, array(
            'diary_date' => $date, 'title' => mb_substr($title, 0, 80), 'body' => $clean['html'],
            'mood' => Diary_context::mood_or_null($this->input->post('mood')),
            'visibility' => $this->input->post('visibility') === 'public' ? 'public' : 'private',
        ));
        $this->json(array('ok' => TRUE, 'saved' => TRUE, 'saved_at' => $at, 'ts' => strtotime($at) * 1000));
    }

    /** POST /diary/draft/delete : slot — 불러오기를 '버리기' 했을 때 */
    public function draft_delete()
    {
        if (! $this->ajax_guard()) return;
        $slot = (string) $this->input->post('slot');
        if ($slot !== 'new' && (! ctype_digit($slot) || (int) $slot < 1)) return $this->json(array('ok' => FALSE, 'message' => 'slot'), 400);
        $this->diary_model->delete_draft($this->member['id'], $slot === 'new' ? 0 : (int) $slot);
        $this->json(array('ok' => TRUE));
    }

    // ------------------------------------------------------------ 사진 업로드 (Ajax, multipart)
    public function upload()
    {
        if (strtoupper($this->input->method()) !== 'POST') return $this->json(array('ok' => FALSE, 'message' => 'method'), 405);
        // post_max_size 를 넘으면 PHP 가 본문을 통째로 버려서 토큰도 사진도 비어 있음 -> 원인을 알려 줌
        if (empty($_POST) && empty($_FILES) && (int) $this->input->server('CONTENT_LENGTH') > 0) {
            return $this->json(array('ok' => FALSE, 'message' => '사진이 서버 업로드 한도(' . ini_get('post_max_size') . ')보다 커요. 크기를 줄여서 올려 주세요.'), 413);
        }
        if ($this->member === NULL) return $this->json(array('ok' => FALSE, 'message' => '로그인이 필요합니다.'), 401);
        if ($this->input->get_request_header('X-Requested-With') !== 'fetch') return $this->json(array('ok' => FALSE, 'message' => 'forbidden'), 403);
        $this->verify_csrf(TRUE);

        $f = isset($_FILES['image']) ? $_FILES['image'] : NULL;
        if (! $f || ! is_array($f) || is_array($f['error'])) return $this->json(array('ok' => FALSE, 'message' => '사진을 받지 못했습니다.'), 400);
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            return $this->json(array('ok' => FALSE, 'message' => '사진이 서버 업로드 한도(' . ini_get('upload_max_filesize') . ')보다 커요. 크기를 줄여서 올려 주세요.'), 413);
        }
        if ($f['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file($f['tmp_name'])) return $this->json(array('ok' => FALSE, 'message' => '업로드에 실패했어요. 다시 시도해 주세요.'), 400);

        $mid = (int) $this->member['id'];
        $use = $this->diary_model->image_usage($mid);
        if ($use['today'] >= self::DAILY_UPLOADS) return $this->json(array('ok' => FALSE, 'message' => '오늘은 사진을 더 올릴 수 없어요. (하루 ' . self::DAILY_UPLOADS . '장)'), 429);
        if ($use['bytes'] >= self::MEMBER_QUOTA) return $this->json(array('ok' => FALSE, 'message' => '사진 보관 용량(100MB)을 모두 썼어요. 안 쓰는 이야기의 사진을 지워 주세요.'), 413);

        $this->load->library('image_uploader');
        $img = $this->image_uploader->process($f['tmp_name'], $mid);
        if ($img === FALSE) return $this->json(array('ok' => FALSE, 'message' => $this->image_uploader->error()), 422);
        $this->diary_model->add_image($mid, $img);
        $this->json(array('ok' => TRUE, 'url' => base_url($img['path']), 'width' => $img['width'], 'height' => $img['height']));
    }
}
