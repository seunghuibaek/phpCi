<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 신고·숨김·필터 관리
 *  - 신고가 들어온 이야기·댓글을 확인하고 숨기기/복원/삭제/확인 완료, 작성자 차단·해제
 *  - 비속어 추가 단어와 링크 허용 도메인 편집, 필터 시험
 * 이야기는 작성자가 직접 삭제하는 것이 원칙이라 운영자는 '숨김'(작성자만 보임)과 '차단'으로 제재합니다. (댓글은 삭제 가능)
 */
class Moderation extends Manager_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('diary_model', 'comment_model', 'report_model', 'board_model', 'post_comment_model'));
    }

    public function index()
    {
        $this->render('_manager/moderation', $this->page_data(NULL), '신고·필터');
    }

    private function page_data($test)
    {
        $groups = array();
        foreach ($this->report_model->open_groups(100) as $g) {
            $row = array('type' => $g['target_type'], 'id' => (int) $g['target_id'], 'n' => (int) $g['n'], 'last' => $g['last_at'],
                'reasons' => array_count_values(explode(',', $g['reasons'])), 'details' => $this->report_model->details_for($g['target_type'], $g['target_id']));
            if ($g['target_type'] === 'diary') {
                $d = $this->diary_model->find($g['target_id']);
                if (! $d) { $this->report_model->resolve('diary', $g['target_id']); continue; }
                $row += array('title' => $d['title'], 'text' => mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $d['body'])), ENT_QUOTES, 'UTF-8'))), 0, 300),
                    'author' => $d['nickname'], 'author_id' => (int) $d['member_id'], 'author_status' => $d['member_status'], 'hidden' => (int) $d['hidden'], 'hidden_reason' => $d['hidden_reason'],
                    'diary_id' => (int) $d['id'], 'visibility' => $d['visibility']);
            } elseif ($g['target_type'] === 'bpost') {
                $b = $this->board_model->find($g['target_id']);
                if (! $b) { $this->report_model->resolve('bpost', $g['target_id']); continue; }
                $row += array('title' => $b['title'], 'text' => mb_substr($b['body'], 0, 300), 'author' => $b['nickname'], 'author_id' => (int) $b['member_id'], 'author_status' => $b['member_status'],
                    'hidden' => (int) $b['hidden'], 'hidden_reason' => $b['hidden_reason'], 'diary_id' => (int) $b['id'], 'visibility' => '');
            } elseif ($g['target_type'] === 'bcomment') {
                $c = $this->board_model->comment($g['target_id']);
                if (! $c) { $this->report_model->resolve('bcomment', $g['target_id']); continue; }
                $mm = $this->db->select('status')->get_where('members', array('id' => $c['member_id']))->row_array();
                $row += array('title' => '', 'text' => $c['body'], 'author' => $c['nickname'], 'author_id' => (int) $c['member_id'], 'author_status' => $mm ? $mm['status'] : '',
                    'hidden' => (int) $c['hidden'], 'hidden_reason' => $c['hidden_reason'], 'diary_id' => (int) $c['post_id'], 'visibility' => '');
            } elseif ($g['target_type'] === 'pcomment') {
                $c = $this->post_comment_model->find($g['target_id']);
                if (! $c) { $this->report_model->resolve('pcomment', $g['target_id']); continue; }
                $row += array('title' => $c['post_title'], 'text' => $c['body'], 'author' => $c['nickname'], 'author_id' => (int) $c['member_id'], 'author_status' => $c['member_status'],
                    'hidden' => (int) $c['hidden'], 'hidden_reason' => $c['hidden_reason'], 'diary_id' => (int) $c['post_id'], 'visibility' => '');
            } else {
                $c = $this->comment_model->find($g['target_id']);
                if (! $c) { $this->report_model->resolve('comment', $g['target_id']); continue; }
                $m = $this->db->select('status')->get_where('members', array('id' => $c['member_id']))->row_array();
                $row += array('title' => '', 'text' => $c['body'], 'author' => $c['nickname'], 'author_id' => (int) $c['member_id'], 'author_status' => $m ? $m['status'] : '',
                    'hidden' => (int) $c['hidden'], 'hidden_reason' => $c['hidden_reason'], 'diary_id' => (int) $c['diary_id'], 'visibility' => '');
            }
            $groups[] = $row;
        }
        $hidden_diaries = $this->db->select('d.id, d.title, d.hidden_reason, d.updated_at, m.nickname', FALSE)->from('diaries d')->join('members m', 'm.id = d.member_id')
            ->where('d.hidden', 1)->order_by('d.updated_at', 'DESC')->limit(50)->get()->result_array();
        $hidden_comments = $this->db->select('c.id, c.body, c.hidden_reason, c.diary_id, m.nickname', FALSE)->from('diary_comments c')->join('members m', 'm.id = c.member_id')
            ->where('c.hidden', 1)->order_by('c.id', 'DESC')->limit(50)->get()->result_array();
        $hidden_posts = $this->board_model->ready() ? $this->db->select('p.id, p.title, p.hidden_reason, m.nickname', FALSE)->from('board_posts p')->join('members m', 'm.id = p.member_id')
            ->where('p.hidden', 1)->order_by('p.updated_at', 'DESC')->limit(50)->get()->result_array() : array();
        $hidden_bcomments = $this->board_model->ready() ? $this->db->select('c.id, c.body, c.hidden_reason, m.nickname', FALSE)->from('board_comments c')->join('members m', 'm.id = c.member_id')
            ->where('c.hidden', 1)->order_by('c.id', 'DESC')->limit(50)->get()->result_array() : array();
        $blocked = $this->db->select('id, nickname, email, created_at')->get_where('members', array('status' => 'blocked'))->result_array();
        return array(
            'groups' => $groups, 'hidden_diaries' => $hidden_diaries, 'hidden_comments' => $hidden_comments, 'hidden_posts' => $hidden_posts, 'hidden_bcomments' => $hidden_bcomments, 'blocked' => $blocked,
            'hidden_pcomments' => $this->post_comment_model->admin_list(TRUE, 50), 'recent_pcomments' => $this->post_comment_model->admin_list(),
            'reasons' => Report_model::reasons(), 'auto_at' => Report_model::AUTO_HIDE_AT,
            'filter_words' => (string) $this->settings->get('filter_words', ''), 'filter_domains' => (string) $this->settings->get('filter_allow_domains', ''),
            'test' => $test,
        );
    }

    /** POST: 신고 처리 */
    public function act()
    {
        if ($this->input->method() !== 'post') redirect('_manager/moderation');
        $do = (string) $this->input->post('do');
        $type = (string) $this->input->post('type');
        $id = (int) $this->input->post('id');
        $ok = '처리했습니다.';

        if (in_array($do, array('hide', 'restore', 'keep', 'delete_comment'), TRUE) && in_array($type, array('diary', 'comment', 'bpost', 'bcomment', 'pcomment'), TRUE) && $id > 0) {
            $setHidden = function ($hide, $reason = NULL) use ($type, $id) {
                if ($type === 'diary') $this->diary_model->set_hidden($id, $hide, $reason);
                elseif ($type === 'comment') $this->comment_model->set_hidden($id, $hide, $reason);
                elseif ($type === 'bpost') $this->board_model->set_hidden($id, $hide, $reason);
                elseif ($type === 'pcomment') $this->post_comment_model->set_hidden($id, $hide, $reason);
                else $this->board_model->set_comment_hidden($id, $hide, $reason);
            };
            if ($do === 'hide') {
                $setHidden(TRUE, 'admin');
                $this->report_model->resolve($type, $id);
                $ok = '숨김 처리했습니다. (작성자 본인에게만 보입니다)';
            } elseif ($do === 'restore') {
                $setHidden(FALSE);
                $this->report_model->resolve($type, $id);
                $ok = '숨김을 풀고 신고를 기각했습니다.';
            } elseif ($do === 'keep') {
                $this->report_model->resolve($type, $id);
                $ok = '확인 완료로 처리했습니다. (숨김 상태는 그대로)';
            } elseif ($do === 'delete_comment' && in_array($type, array('comment', 'bcomment', 'pcomment'), TRUE)) {
                if ($type === 'comment') $this->comment_model->delete($id);
                elseif ($type === 'pcomment') $this->post_comment_model->delete($id);
                else $this->board_model->delete_comment($id);
                $ok = '댓글을 삭제했습니다.';
            }
        } elseif ($do === 'block' || $do === 'unblock') {
            $mid = (int) $this->input->post('member_id');
            if ($do === 'block') $this->db->update('members', array('status' => 'blocked'), array('id' => $mid, 'status' => 'active'));
            else $this->db->update('members', array('status' => 'active'), array('id' => $mid, 'status' => 'blocked'));
            $ok = $do === 'block' ? '작성자를 차단했습니다. 로그인할 수 없고 글·댓글이 공개 화면에서 사라집니다.' : '차단을 해제했습니다.';
        }
        $this->flash_ok($ok);
        redirect('_manager/moderation');
    }

    /** POST: 필터 설정 저장 */
    public function save_filter()
    {
        if ($this->input->method() !== 'post') redirect('_manager/moderation');
        $words = array(); $domains = array();
        foreach (preg_split('/\R/u', (string) $this->input->post('filter_words')) as $w) {
            $w = trim($w);
            if ($w !== '' && mb_strlen($w) <= 30 && mb_check_encoding($w, 'UTF-8')) $words[] = $w;
        }
        foreach (preg_split('/\R/u', (string) $this->input->post('filter_allow_domains')) as $d) {
            $d = strtolower(trim($d));
            $d = preg_replace('#^https?://#', '', $d);
            $d = explode('/', preg_replace('#^www\.#', '', $d))[0];
            if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $d)) $domains[] = $d;
        }
        $this->settings->set('filter_words', implode("\n", array_slice(array_unique($words), 0, 500)));
        $this->settings->set('filter_allow_domains', implode("\n", array_slice(array_unique($domains), 0, 200)));
        $this->flash_ok('필터 설정을 저장했습니다. 지금부터 새로 쓰는 글·댓글에 적용됩니다.');
        redirect('_manager/moderation');
    }

    /** POST: 필터 시험 (저장하지 않음) */
    public function test()
    {
        if ($this->input->method() !== 'post') redirect('_manager/moderation');
        $text = mb_substr((string) $this->input->post('sample'), 0, 2000);
        $this->load->library('content_filter');
        $r = $this->content_filter->filter_text($text);
        $this->render('_manager/moderation', $this->page_data(array('in' => $text, 'out' => $r['text'], 'hits' => $r['hits'])), '신고·필터');
    }
}
