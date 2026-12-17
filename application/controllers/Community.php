<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 커뮤니티: 허브(/community)와 게시판들(/community/게시판키 ...)
 *  - 게시판 목록·노출 여부·말머리는 boards 테이블(관리자 > 게시판)에서 정합니다. 노출을 끈 게시판은 모두에게 404.
 *  - 오늘이야기(kind=diary)는 /diary 가 그대로 담당하고, 여기서는 탭·허브 최신 글로만 이어 줍니다.
 *  - 글쓰기·댓글·신고는 로그인한 회원만. 글·제목·댓글은 Content_filter 로 비속어·광고 링크·연락처를 *로 가려 저장하고,
 *    서로 다른 회원 신고가 쌓이면 자동 숨김 (운영자는 관리자 > 신고·필터).
 *  - 후기 게시판(review)은 공연·영화 상세에서 ?ref=show:번호 / movie:코드 로, 여행·축제 후기(travel)는 여행지·축제 상세에서
 *    ?ref=place:번호 / festival:번호 로 대상을 붙여 쓸 수 있습니다.
 *  - 사용자 작성 화면이므로 기본 noindex(링크는 follow: 필터·쪽 이동 화면에서도 글을 찾아가게. 회원이 쓴 외부 링크는 Html_sanitizer 가 rel="nofollow ugc"). 단 허브(/community)와 게시판 목록 첫 페이지(검색·필터·쪽 이동 없음),
 *    그리고 Board_model::post_indexable() 을 통과한 개별 글(자유게시판·후기 게시판, 자유게시판은 본문 길이 기준)만 색인 허용.
 */
class Community extends Public_Controller
{
    const MAX_TITLE = 80;
    const MAX_BODY = 10000;
    const MAX_SHORT = 100;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('board_model', 'diary_model'));
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-diary pg-board';
        $this->output->set_header('X-Robots-Tag: noindex, follow');
    }

    /** 허브·게시판 목록의 기본 화면(쿼리 없음, 1쪽)만 검색엔진 색인을 허용 */
    private function allow_index($page = 1)
    {
        if ((int) $page > 1 || $this->input->get()) return;
        $this->meta['noindex'] = FALSE;
        $this->output->set_header('X-Robots-Tag: index, follow');
    }

    private function page_meta($title)
    {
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

    private function is_owner($p)
    {
        return $this->member !== NULL && (int) $p['member_id'] > 0 && (int) $p['member_id'] === (int) $this->member['id'];
    }

    /** 다른 사람에게 보여도 되는 글인가 (작성자 본인은 숨김 글도 봄) */
    private function can_view($p)
    {
        if ($this->is_owner($p)) return TRUE;
        return (int) $p['hidden'] === 0 && $p['member_status'] === 'active';
    }

    /** 노출 중인 글 게시판 (없거나 꺼져 있으면 404, 오늘이야기는 /diary 로) */
    private function board_or_404($key)
    {
        if (! $this->board_model->ready()) show_404();
        $b = $this->board_model->board((string) $key);
        if (! $b) show_404();
        if ($b['kind'] === 'diary') redirect('diary');
        if ($b['kind'] === 'meetup') redirect('community/meetup');
        return $b;
    }

    /** 글 번호로 글과 게시판을 함께 찾음 (게시판이 꺼져 있으면 404) */
    private function post_and_board($id)
    {
        if (! $this->board_model->ready()) show_404();
        $p = $this->board_model->find($id);
        $b = $p ? $this->board_model->board($p['board']) : NULL;
        if ($p && ! $b && $p['board'] === 'notice') { $all = $this->board_model->all(); $b = isset($all['notice']) ? $all['notice'] : NULL; }   // 전체 공지는 공지 게시판 숨김과 상관없이 열림
        if (! $p || ! $b || $b['kind'] === 'diary') show_404();
        return array($p, $b);
    }

    private function post_url($p)
    {
        return 'community/' . $p['board'] . '/' . (int) $p['id'];
    }

    /** 제목·본문 공통 정리: 제어문자 제거, 줄바꿈 정리 */
    private function clean_text($s, $multiline)
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace("\r", '', (string) $s));
        if ($multiline) return trim(preg_replace("/\n{3,}/", "\n\n", $s));
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private static $TESTS = array('mbti' => 'MBTI 성향 검사', 'animal' => '동물 성향 테스트', 'rpg' => 'RPG 직업 테스트', 'meme' => '짤 생성기', 'lotto' => '로또 번호 조합기', 'ladder' => '사다리 타기');

    /**
     * "show:번호" / "movie:코드" (후기 게시판), "place:번호" / "festival:번호" (여행·축제 후기), "game:기록키" / "test:슬러그" / "daily:퀴즈" (놀이터 게시판),
     * "fortune:today|띠슬러그" (운세·사주 게시판)
     *  -> 대상을 확인한 array(type, id, title), 아니면 NULL
     * 게임은 이 회원이 서버에 저장해 둔 기록이 있을 때만 인정합니다.
     */
    private function resolve_ref($raw, $board_key = 'review')
    {
        if (! preg_match('/^(show|movie|game|test|place|festival|daily|fortune):([0-9A-Za-z_.\-]{1,40})$/', (string) $raw, $m)) return NULL;
        $allowed = $board_key === 'play' ? array('game', 'test', 'daily') : ($board_key === 'travel' ? array('place', 'festival') : ($board_key === 'fortune' ? array('fortune') : array('show', 'movie')));
        if (! in_array($m[1], $allowed, TRUE)) return NULL;
        if ($m[1] === 'daily') {   // 데일리 퀴즈: config/games.php 의 daily 게임만
            foreach (games_all() as $g) if ($g['slug'] === 'daily/' . $m[2]) return array('type' => 'daily', 'id' => $m[2], 'title' => mb_substr($g['title'], 0, 120));
            return NULL;
        }
        if ($m[1] === 'fortune') {   // 오늘의 운세 (전체) 또는 띠별 운세
            $this->load->library('fortune_daily');
            if ($m[2] === 'today') return array('type' => 'fortune', 'id' => 'today', 'title' => '오늘의 운세');
            $bi = array_search($m[2], Fortune_daily::SLUGS, TRUE);
            return $bi === FALSE ? NULL : array('type' => 'fortune', 'id' => $m[2], 'title' => '오늘의 ' . Fortune_daily::ZODIAC[$bi] . '띠 운세');
        }
        if ($m[1] === 'place' || $m[1] === 'festival') {   // 여행지(관광지·여행코스)·축제: 숨김 아닌 places 행이고 종류가 맞을 때만
            if (! ctype_digit($m[2])) return NULL;
            $this->load->model('place_model');
            $r = $this->place_model->find($m[2]);
            $ok = $r && ($m[1] === 'festival' ? $r['kind'] === 'festival' : in_array($r['kind'], array('spot', 'trip'), TRUE));
            return $ok ? array('type' => $m[1], 'id' => $m[2], 'title' => mb_substr($r['title'], 0, 120)) : NULL;
        }
        if ($m[1] === 'game') {
            $this->load->library('game_records');
            $rec = $this->game_records->record_of((int) $this->member['id'], $m[2]);
            return $rec ? array('type' => 'game', 'id' => $m[2], 'title' => mb_substr($rec['name'] . ($rec['label'] !== '최고 기록' ? ' (' . $rec['label'] . ')' : ''), 0, 120)) : NULL;
        }
        if ($m[1] === 'test') return isset(self::$TESTS[$m[2]]) ? array('type' => 'test', 'id' => $m[2], 'title' => self::$TESTS[$m[2]]) : NULL;
        if ($m[1] === 'show') {
            if (! $this->db->table_exists('shows')) return NULL;
            $r = $this->db->select('title')->get_where('shows', array('show_id' => $m[2], 'hidden' => 0))->row_array();
            $title = $r ? $r['title'] : '';
        } else {
            $r = $this->db->select('name')->order_by('target_date', 'DESC')->limit(1)->get_where('movie_rank', array('movie_cd' => $m[2]))->row_array();
            $title = $r ? $r['name'] : '';
        }
        return $title !== '' ? array('type' => $m[1], 'id' => $m[2], 'title' => mb_substr($title, 0, 120)) : NULL;
    }

    // ------------------------------------------------------------ 놀이터 결과 공유 (미리 채운 글쓰기 화면으로 연결)
    /**
     * ?share=game:기록키  → 내 저장된 기록(마이페이지 기록)으로 제목·본문을 채움 (값은 서버가 DB 에서 읽으므로 주소로 조작할 수 없음)
     * ?share=test:슬러그:코드&n=이름&d=한줄 → 테스트 결과로 채움 (테스트 결과는 브라우저에서만 계산되므로 서버가 확인할 수 없고, 회원이 고쳐 쓸 수 있는 초안일 뿐)
     * ?share=test:meme → 짤 생성기로 만든 짤 공유
     * 결과 카드·짤 이미지는 브라우저가 sessionStorage 에 잠깐 넣어 두고, 글쓰기 화면의 에디터(assets/js/diary/editor.js)가 사진 올리기로 본문 맨 위에 넣습니다.
     * @return array|NULL array(ref, tag, title, body, note)
     */
    private function share_prefill($share, $n, $d, $editor)
    {
        $share = (string) $share;
        $para = array();   // array(글자, 링크 주소 또는 '')
        if (preg_match('/^game:([0-9A-Za-z_.\-]{1,40})$/', $share, $m)) {
            $ref = $this->resolve_ref($share, 'play');
            if (! $ref) return NULL;
            $rec = $this->game_records->record_of((int) $this->member['id'], $m[1]);
            $name = $ref['title'];
            $title = $name . ($rec['type'] === 'wins' ? ' ' : ' 최고 기록 ') . $rec['text'];
            $para[] = array($name . ($rec['type'] === 'wins' ? '에서 ' : '에서 최고 기록 ') . $rec['text'] . '을(를) 달성했어요!', '');
            $para[] = array('나도 도전해 보기', site_url($rec['url']));
            $para[] = array('여러분은 몇 번·몇 초 만에 깨셨나요? 댓글로 기록 남겨 주세요!', '');
            // 결과 이미지: 게임 화면의 "결과 이미지 만들기"와 같은 카드(assets/js/play/story-card.js)를 에디터가 그려 본문 맨 위에 올림
            $card = array(
                'js' => asset('assets/js/play/story-card.js'), 'slug' => $rec['url'], 'game' => $name, 'param' => $rec['param_label'],
                'label' => $rec['type'] === 'wins' ? '컴퓨터를 이긴 횟수' : '나의 최고 기록', 'value' => $rec['text'],
                'hint' => ($rec['type'] !== 'wins' && $rec['dir'] === 'min') ? '작을수록 잘한 기록이에요' : '',
            );
            return array('ref' => $ref, 'tag' => '기록자랑', 'title' => mb_substr($title, 0, 80), 'body' => $this->share_body($para, $editor), 'card' => $card,
                'note' => '마이페이지에 저장된 내 기록으로 채웠어요. 기록 이미지는 본문 맨 위에 넣어 드려요. 제목과 내용은 고쳐도 돼요.');
        }
        if ($share === 'test:meme') {
            $ref = $this->resolve_ref($share, 'play');
            if (! $ref) return NULL;
            $para[] = array('짤 생성기로 직접 만든 짤이에요!', '');
            $para[] = array('나도 짤 만들어 보기', site_url('test/meme'));
            return array('ref' => $ref, 'tag' => '', 'title' => '짤 생성기로 만든 짤 공유해요', 'body' => $this->share_body($para, $editor),
                'note' => '만든 짤을 본문 맨 위에 넣어 드려요. 제목과 내용은 자유롭게 고쳐 쓰세요.');
        }
        // 데일리 퀴즈 (?share=daily:wordle&n=w3|x&d=스포일러 없는 결과 칸) — 브라우저가 계산한 결과라 회원이 고쳐 쓸 수 있는 초안
        if (preg_match('/^daily:([a-z0-9]{1,20})$/', $share, $m)) {
            $ref = $this->resolve_ref($share, 'play');
            if (! $ref) return NULL;
            $res = preg_match('/^(w)(\d{1,2})$|^x$/', (string) $n, $rm) ? $rm : NULL;
            $title = '오늘의 ' . $ref['title'] . ($res && $res[0] !== 'x' ? ' ' . (int) $res[2] . '번 만에 성공!' : ($res ? ', 아쉽게 실패했어요' : ' 풀었어요'));
            $lines = array();
            foreach (preg_split('/\r\n|\r|\n/', mb_check_encoding((string) $d, 'UTF-8') ? strip_tags((string) $d) : '') as $ln) {
                $ln = trim($ln);
                if ($ln === '' || preg_match('#^https?://#i', $ln)) continue;   // 주소 줄은 빼고 (아래에 바른 주소를 붙임)
                $lines[] = mb_substr($ln, 0, 60);
                if (count($lines) >= 10) break;
            }
            foreach ($lines as $ln) $para[] = array($ln, '');
            $para[] = array('정답은 숨겨 둔 결과예요. 오늘 문제 나도 풀어 보기', site_url('daily/' . $ref['id']));
            return array('ref' => $ref, 'tag' => '기록자랑', 'title' => mb_substr($title, 0, 80), 'body' => $this->share_body($para, $editor),
                'note' => '오늘 결과를 정답 없이 칸만 채워 두었어요. 한마디를 덧붙여 올려 보세요.');
        }
        // 로또 번호 조합기 / 사다리 타기 (?share=test:lotto|ladder&d=결과 줄들) — 브라우저가 계산한 결과라 회원이 고쳐 쓸 수 있는 초안. 결과 카드 이미지는 브라우저가 따로 넘김
        if ($share === 'test:lotto' || $share === 'test:ladder') {
            $ref = $this->resolve_ref($share, 'play');
            if (! $ref) return NULL;
            $lotto = $share === 'test:lotto';
            $lines = array();
            foreach (preg_split('/\r\n|\r|\n/', mb_check_encoding((string) $d, 'UTF-8') ? strip_tags((string) $d) : '') as $ln) {
                $ln = trim(preg_replace('/\s+/u', ' ', $ln));
                if ($ln === '' || preg_match('#https?://#i', $ln)) continue;
                if ($lotto && ! preg_match('/^[A-J] (\d{2} ){5}\d{2}$/', $ln)) continue;   // 로또는 "A 03 11 17 25 32 41" 형식만
                $lines[] = mb_substr($ln, 0, $lotto ? 24 : 40);
                if (count($lines) >= ($lotto ? 10 : 8)) break;
            }
            foreach ($lines as $ln) $para[] = array($ln, '');
            if ($lotto) {
                $para[] = array('재미로 뽑아 본 번호예요. 로또 당첨 확률은 어떤 조합이든 같아요.', '');
                $para[] = array('나도 번호 뽑아 보기', site_url('lotto'));
                $title = '로또 번호 조합기로 뽑은 이번 주 번호';
                $note = '뽑은 번호를 채워 두었어요. 번호 카드 이미지는 본문 맨 위에 넣어 드려요. 제목과 내용은 고쳐도 돼요.';
            } else {
                $para[] = array('나도 사다리 타 보기', site_url('game/ladder'));
                $title = '사다리 타기로 정한 결과예요';
                $note = '결과를 채워 두었어요. 결과 카드 이미지는 본문 맨 위에 넣어 드려요. 제목과 내용은 고쳐도 돼요.';
            }
            return array('ref' => $ref, 'tag' => '기록자랑', 'title' => $title, 'body' => $this->share_body($para, $editor), 'note' => $note);
        }
        // 오늘의 운세 한마디 (?share=fortune:today|띠&n=한 줄 코멘트) → 운세·사주 이야기 게시판
        if (preg_match('/^fortune:([a-z]{2,10})$/', $share, $m)) {
            $ref = $this->resolve_ref($share, 'fortune');
            if (! $ref) return NULL;
            $this->load->library('fortune_daily');
            $dt = array('y' => (int) date('Y'), 'm' => (int) date('n'), 'd' => (int) date('j'));
            $pl = Fortune_daily::day_pillar($dt);
            $c = mb_check_encoding((string) $n, 'UTF-8') ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $n))), 0, 100) : '';
            $md = $dt['m'] . '월 ' . $dt['d'] . '일';
            $title = $c !== '' ? mb_substr($c, 0, 40) : $md . ' ' . $pl['name'] . '일, ' . $ref['title'] . ' 이야기';
            $para[] = array('🔮 ' . $md . '은 ' . $pl['name'] . '일(' . $pl['hanja'] . ')이에요.', '');
            if ($c !== '') $para[] = array($c, '');
            $para[] = array('여러분의 오늘 운세는 어땠나요? ' . $ref['title'] . ' 보러 가기', site_url(Board_model::ref_url('fortune', $ref['id'])));
            return array('ref' => $ref, 'tag' => '', 'title' => mb_substr($title, 0, 80), 'body' => $this->share_body($para, $editor),
                'note' => '오늘의 일진과 한마디를 채워 두었어요. 운세가 맞았는지, 오늘 어떤 일이 있었는지 자유롭게 덧붙여 주세요.');
        }
        if (preg_match('/^test:(mbti|animal|rpg):([A-Za-z]{2,12})$/', $share, $m)) {
            $code = $m[2];
            if ($m[1] !== 'rpg' && ! preg_match('/^[EI][SN][TF][JP]$/', $code)) return NULL;
            $ref = $this->resolve_ref('test:' . $m[1], 'play');
            if (! $ref) return NULL;
            $n = mb_check_encoding((string) $n, 'UTF-8') ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $n))), 0, 40) : '';
            $d = mb_check_encoding((string) $d, 'UTF-8') ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $d))), 0, 100) : '';
            $label = $m[1] === 'rpg' ? $n : $code . ($n !== '' ? ' ' . $n : '');
            $title = '나의 ' . $ref['title'] . ' 결과는 ' . $label . '!';
            $para[] = array($ref['title'] . ' 결과: ' . $label, '');
            if ($d !== '') $para[] = array($d, '');
            $para[] = array('여러분은 어떤 결과가 나왔나요? 나도 해보기', site_url('test/' . $m[1]));
            return array('ref' => $ref, 'tag' => '테스트', 'title' => mb_substr($title, 0, 80), 'body' => $this->share_body($para, $editor),
                'note' => '결과를 미리 적어 두었어요. 테스트 결과는 직접 입력한 것이라 내용은 자유롭게 고쳐 쓰세요.');
        }
        return NULL;
    }

    private function share_body($para, $editor)
    {
        $out = array();
        foreach ($para as $p) {
            if ($editor) $out[] = '<p>' . htmlspecialchars($p[0], ENT_QUOTES, 'UTF-8') . ($p[1] !== '' ? ': <a href="' . htmlspecialchars($p[1], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($p[1], ENT_QUOTES, 'UTF-8') . '</a>' : '') . '</p>';
            else $out[] = $p[0] . ($p[1] !== '' ? ': ' . $p[1] : '');
        }
        return $editor ? implode('', $out) : implode("\n", $out);
    }

    /** /community/play/share?game=puzzle/sudoku : 이 게임의 내 저장 기록 중 공유할 것을 고르는 화면 (기록이 하나면 바로 글쓰기로) */
    public function play_share()
    {
        $this->require_login();
        $b = $this->board_or_404('play');
        $slug = (string) $this->input->get('game');
        if (! preg_match('#^[a-z]+/[a-z0-9]+$#', $slug)) show_404();
        $this->load->library('game_records');
        if (! $this->game_records->has_url($slug)) show_404();
        $recs = $this->game_records->records_for_url((int) $this->member['id'], $slug);
        if (count($recs) === 1) redirect('community/play/write?share=' . rawurlencode('game:' . $recs[0]['key']));
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->page_meta('기록 공유 · ' . $b['name']);
        $this->render('community/share_pick', array('b' => $b, 'recs' => $recs, 'slug' => $slug));
    }

    // ------------------------------------------------------------ 허브
    public function index()
    {
        if (! $this->board_model->ready()) show_404();
        $boards = $this->board_model->listed();
        if (! $boards) show_404();
        $this->page_meta('커뮤니티');
        $this->meta['wide'] = TRUE;
        $this->allow_index();
        $this->meta['description'] = '오늘이야기, 자유게시판, 공연·영화 후기 등 회원들의 이야기를 한곳에서 만나 보세요.';
        // 통합 피드: ?group=대분류키 로 한 분류, ?board=게시판키 로 한 게시판만, ?page=번호
        $groups = $this->board_model->groups($boards);
        $sel = (string) $this->input->get('board');
        if (! isset($boards[$sel]) || $boards[$sel]['kind'] === 'diary') $sel = '';
        $grp = (string) $this->input->get('group');
        if (! isset($groups[$grp])) $grp = '';
        if ($sel !== '') {   // 게시판을 골랐으면 그 게시판이 속한 대분류를 펼쳐 둠
            $grp = '';
            foreach ($groups as $gk => $g) if (isset($g['boards'][$sel])) { $grp = $gk; break; }
        }
        $feedSel = $sel;
        if ($sel === '' && $grp !== '') {   // 대분류만 골랐으면 그 분류의 게시판 글을 모아서 (오늘이야기는 별도 화면이라 제외)
            $feedSel = array();
            foreach ($groups[$grp]['boards'] as $bk => $bd) if ($bd['kind'] !== 'diary') $feedSel[] = $bk;
        }
        $page = max(1, (int) $this->input->get('page'));
        // 한 게시판을 골랐으면 그 게시판의 말머리로도 거를 수 있음: ?board=humor&tag=유머
        $tagList = $sel !== '' ? Board_model::tag_list($boards[$sel]) : array();
        $tag = trim((string) $this->input->get('tag'));
        if (! in_array($tag, $tagList, TRUE)) $tag = '';
        $total = $this->board_model->feed_count($feedSel, $tag);
        $rows = $this->board_model->feed($feedSel, $page, $tag);
        if ($page > 1 && ! $rows) show_404();
        // 글쓰기 버튼: 고른 게시판, 전체 보기면 자유게시판(없으면 글을 쓸 수 있는 첫 게시판). 운영자 전용 게시판(공지)을 골랐으면 버튼 없음
        $wb = ($sel !== '' && ! Board_model::staff_only($boards[$sel])) ? $sel : '';
        if ($wb === '' && $sel === '') {
            $cands = $grp !== '' ? $groups[$grp]['boards'] : $boards;   // 대분류를 골랐으면 그 분류 안에서
            if ($grp === '' && isset($boards['free'])) $wb = 'free';
            else foreach ($cands as $k => $b) if ($b['kind'] === 'post' && ! Board_model::staff_only($b)) { $wb = $k; break; }
        }
        $this->render('community/index', array('boards' => $boards, 'groups' => $groups, 'grp' => $grp, 'sel' => $sel, 'tag' => $tag, 'tag_list' => $tagList, 'rows' => $rows, 'total' => $total, 'page' => $page,
            'pages' => max(1, (int) ceil($total / Board_model::PER_PAGE)), 'hot' => $this->board_model->top_liked(4, TRUE),
            'latest' => $this->board_model->latest_by_board(), 'write_board' => $wb,
            'oneline' => $this->oneline_box($boards), 'poll' => $this->poll_state()) + $this->flash_data());
    }

    /** 허브 맨 위 1일 1투표 (sql/migrate_poll.sql 실행 전이면 NULL → 숨김) */
    private function poll_state()
    {
        $this->load->library('daily_poll');
        return $this->daily_poll->state($this->member, $this->member !== NULL ? $this->csrf_token() : '');
    }

    /** 허브 맨 위 "오늘의 한마디" 입력창: 한 줄 게시판(oneline)이 켜져 있을 때만. 최근 한마디 3개와 (회원이면) CSRF */
    private function oneline_box($boards)
    {
        if (! isset($boards['oneline']) || $boards['oneline']['kind'] !== 'short') return NULL;
        return array('b' => $boards['oneline'], 'rows' => $this->board_model->latest('oneline', 3),
            'csrf' => $this->member !== NULL ? $this->csrf_token() : '', 'max' => self::MAX_SHORT);
    }

    // ------------------------------------------------------------ 목록
    public function board_list($key = '', $page = 1)
    {
        if ($key === 'notice') redirect('community', 'location', 301);   // 공지는 모든 게시판 목록 위에 뜨므로 따로 목록을 두지 않음
        $b = $this->board_or_404($key);
        $page = max(1, (int) $page);
        $q = trim((string) $this->input->get('q'));
        $tag = trim((string) $this->input->get('tag'));
        if (! mb_check_encoding($q . $tag, 'UTF-8')) { $q = ''; $tag = ''; }
        $q = mb_substr($q, 0, 40);
        if (! in_array($tag, Board_model::tag_list($b), TRUE)) $tag = '';
        $total = $this->board_model->count($key, $q, $tag);
        $rows = $this->board_model->lists($key, $page, $q, $tag);
        if ($page > 1 && ! $rows) show_404();
        $qp = array();
        if ($tag !== '') $qp['tag'] = $tag;
        if ($q !== '') $qp['q'] = $q;
        $this->page_meta($b['name']);
        $this->meta['wide'] = TRUE;
        $this->allow_index($page);
        $data = array(
            'b' => $b, 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / Board_model::PER_PAGE)),
            'q' => $q, 'tag' => $tag, 'qs' => $qp ? '?' . http_build_query($qp) : '', 'max_short' => self::MAX_SHORT,
            'me_id' => $this->member !== NULL ? (int) $this->member['id'] : 0,
        ) + $this->flash_data();
        if ($this->member !== NULL) $data['csrf'] = $this->csrf_token();
        $this->render('community/list', $data);
    }

    // ------------------------------------------------------------ 보기
    public function view($key = '', $id = 0)
    {
        list($p, $b) = $this->post_and_board($id);
        if ($p['board'] !== $key || ! $this->can_view($p)) show_404();
        $hidden = (int) $p['hidden'] === 1;
        $owner = $this->is_owner($p);
        if (! $hidden && ! $owner && ! $this->visit_logger->is_bot((string) $this->input->server('HTTP_USER_AGENT'))) $this->board_model->add_view($p['id']);
        $this->load->model('report_model');
        $this->page_meta($p['title']);
        $this->meta['wide'] = TRUE;
        // 자유게시판·후기 글은 색인 허용 (숨김 글·탈퇴 회원 글·짧은 자유게시판 글은 계속 noindex)
        if (Board_model::post_indexable($p)) {
            $this->allow_index();
            $this->meta['canonical'] = site_url('community/' . $p['board'] . '/' . $p['id']);
            $desc = truncate_text($p['body'], 150);
            if ($desc !== '') $this->meta['description'] = $desc;
        }
        $me_id = $this->member !== NULL ? (int) $this->member['id'] : 0;
        $comments = $hidden ? array() : $this->board_model->comments($p['id']);
        $data = array('p' => $p, 'b' => $b, 'owner' => $owner, 'hidden' => $hidden,
            'comments' => $comments, 'votes' => $this->board_model->vote_data($p['id'], $comments, $me_id),
            'related' => $hidden ? array() : $this->board_model->related_posts($p['board'], $p['id'], 3), 'author_posts' => $this->board_model->author_posts($p['member_id']), 'reasons' => Report_model::reasons(),
            'me_id' => $me_id,
            'draft' => ($this->member !== NULL && isset($this->session)) ? (string) $this->session->flashdata('draft') : '');
        if ($this->member !== NULL) $data['csrf'] = $this->csrf_token();
        $this->render('community/view', $data + $this->flash_data());
    }

    // ------------------------------------------------------------ 쓰기 / 수정 / 삭제
    public function write($key = '')
    {
        $this->require_login();
        $b = $this->board_or_404($key);
        if (Board_model::staff_only($b)) {   // 공지처럼 운영자만 쓰는 게시판
            $this->session->set_flashdata('err', '이 게시판은 운영자만 글을 쓸 수 있어요. 건의와 문의는 질문·답변 게시판에 남겨 주세요.');
            redirect('community/' . $b['board_key']);
        }
        $this->form($b, NULL);
    }

    public function edit($id = 0)
    {
        $this->require_login();
        list($p, $b) = $this->post_and_board($id);
        if (! $this->is_owner($p)) show_404();
        if ($b['kind'] === 'meetup') redirect('community/meetup/edit/' . (int) $p['id']);
        $this->form($b, $p);
    }

    private function form($b, $p)
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $short = $b['kind'] === 'short';
        $editor = ! $short && $this->board_model->editor_ready();   // 한 줄 글은 일반 입력칸, 그 외는 에디터
        $mid = (int) $this->member['id'];
        $tags = Board_model::member_tags($b);
        $slot = $p ? 'post-' . (int) $p['id'] : 'new-' . $b['board_key'];
        $v = $p ? array('title' => $p['title'], 'body' => $editor ? Board_model::editor_html($p) : $p['body'], 'tag' => (string) $p['tag'], 'rating' => (int) $p['rating'])
                : array('title' => '', 'body' => '', 'tag' => '', 'rating' => 0);
        $ref = NULL; $share_note = ''; $share_card = NULL;
        if ($p) {
            if ($p['ref_type'] !== NULL) $ref = array('type' => $p['ref_type'], 'id' => $p['ref_id'], 'title' => $p['ref_title']);
        } elseif ($b['board_key'] === 'review' || $b['board_key'] === 'travel') {
            $ref = $this->resolve_ref($this->input->method() === 'post' ? $this->input->post('ref') : $this->input->get('ref'), $b['board_key']);
        } elseif ($b['board_key'] === 'play' || $b['board_key'] === 'fortune') {   // 놀이터 결과·운세 한마디 공유: 처음 열 때만 미리 채우고, 보낼 때는 대상을 다시 확인
            if ($this->input->method() === 'post') {
                $ref = $this->resolve_ref($this->input->post('ref'), $b['board_key']);
            } else {
                $sh = $this->share_prefill($this->input->get('share'), $this->input->get('n'), $this->input->get('d'), $editor);
                if ($sh) {
                    $ref = $sh['ref'];
                    $share_note = $sh['note'];
                    if ($editor && ! empty($sh['card'])) $share_card = $sh['card'];
                    $v['title'] = $sh['title']; $v['body'] = $sh['body'];
                    $v['tag'] = in_array($sh['tag'], $tags, TRUE) ? $sh['tag'] : '';
                }
            }
        }
        $err = '';
        if ($this->input->method() === 'post') {
            $this->verify_csrf();
            $raw_t = (string) $this->input->post('title');
            $raw_b = (string) $this->input->post('body');
            if (! mb_check_encoding($raw_t . $raw_b . $this->input->post('tag'), 'UTF-8')) {
                $err = '올바르지 않은 문자가 들어 있어요. 다시 입력해 주세요.';
            } else {
                $pb = $editor ? $this->board_model->prepare_body($raw_b, $mid) : NULL;
                $v['body'] = $editor ? $pb['html'] : $this->clean_text($raw_b, ! $short);
                $blen = $editor ? mb_strlen($pb['text']) : mb_strlen($v['body']);
                $v['title'] = $short ? mb_substr(preg_replace('/\s+/u', ' ', $v['body']), 0, 40) : $this->clean_text($raw_t, FALSE);
                $tg = trim((string) $this->input->post('tag'));
                $v['tag'] = in_array($tg, $tags, TRUE) ? $tg : '';
                $rt = (int) $this->input->post('rating');
                $v['rating'] = ($b['use_rating'] && $rt >= 1 && $rt <= 5) ? $rt : 0;
                if (! $short && $v['title'] === '') $err = '제목을 입력하세요.';
                elseif (! $short && mb_strlen($v['title']) > self::MAX_TITLE) $err = '제목은 ' . self::MAX_TITLE . '자 이내로 입력하세요.';
                elseif ($editor ? $pb['text'] === '' : $v['body'] === '') $err = '내용을 입력하세요.';
                elseif ($short && $blen > self::MAX_SHORT) $err = '한마디는 ' . self::MAX_SHORT . '자 이내로 써 주세요.';
                elseif ($blen > self::MAX_BODY || strlen($v['body']) > 200000) $err = '글이 너무 깁니다. (최대 ' . number_format(self::MAX_BODY) . '자)';
                elseif ($tags && $v['tag'] === '' && ! ($p && (string) $p['tag'] === Board_model::RESERVED_TAG)) $err = '말머리를 선택하세요.';
                elseif (! $p && $this->board_model->seconds_since_last_post($mid) < Board_model::POST_GAP) $err = '글을 너무 빨리 쓰고 있어요. 잠시 뒤에 다시 시도해 주세요.';
                elseif (! $p && $this->board_model->posts_today($mid) >= Board_model::POST_DAILY) $err = '오늘 쓸 수 있는 글 수를 넘었어요.';
                else {
                    $this->load->library('content_filter');
                    $ft = $this->content_filter->filter_text($v['title']);
                    $fb = $editor ? array('text' => $pb['html'], 'hits' => $pb['hits']) : $this->content_filter->filter_text($v['body']);   // 에디터 본문은 prepare_body 에서 이미 가림
                    $hits = $ft['hits'] + $fb['hits'];
                    $row = array('title' => $ft['text'], 'body' => $fb['text'], 'rating' => $v['rating'] > 0 ? $v['rating'] : NULL);
                    if ($this->board_model->editor_ready()) $row['is_html'] = $editor ? 1 : 0;
                    if (! $p || (string) $p['tag'] !== Board_model::RESERVED_TAG) $row['tag'] = $v['tag'] !== '' ? $v['tag'] : NULL;   // 공지 말머리는 회원이 바꿀 수 없음
                    if ($p) {
                        $row['filtered'] = ($hits > 0 || (int) $p['filtered'] === 1) ? 1 : 0;
                        $this->board_model->update($p['id'], $row);
                        $id = (int) $p['id'];
                    } else {
                        $row += array('board' => $b['board_key'], 'member_id' => $mid, 'filtered' => $hits > 0 ? 1 : 0,
                            'ref_type' => $ref ? $ref['type'] : NULL, 'ref_id' => $ref ? $ref['id'] : NULL, 'ref_title' => $ref ? $ref['title'] : NULL);
                        $id = $this->board_model->insert($row);
                    }
                    if ($editor) {
                        $this->board_model->sync_images($id, $mid, $pb['images']);   // 쓴 사진을 이 글에 연결, 빠진 사진 정리
                        $this->board_model->delete_draft($mid, $slot);
                    }
                    $this->session->set_flashdata('ok', ($p ? '글을 수정했어요.' : ($short ? '한마디를 남겼어요.' : '글을 올렸어요.')) . ($hits > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌어 저장됐어요.' : ''));
                    if (! $p && $short && $this->input->post('back') === 'hub') redirect('community');   // 커뮤니티 맨 위 한마디 입력창에서 쓴 글
                    redirect('community/' . $b['board_key'] . '/' . $id);
                }
            }
        }
        // 보내기에 실패해 다시 그릴 때: 저장용 상대 사진 주소를 화면용 절대 주소로 (안 바꾸면 사진이 엑스박스로 보임)
        if ($editor && $err !== '') $v['body'] = Board_model::fix_src($v['body']);
        $this->ensure_session();
        $this->page_meta(($p ? '글 수정' : '글쓰기') . ' · ' . $b['name']);
        $this->render('community/form', array('p' => $p, 'b' => $b, 'v' => $v, 'ref' => $ref, 'tags' => $tags, 'error' => $err, 'csrf' => $this->csrf_token(),
            'max_title' => self::MAX_TITLE, 'max_body' => $short ? self::MAX_SHORT : self::MAX_BODY, 'short' => $short, 'editor' => $editor, 'share_note' => $share_note, 'share_card' => $share_card,
            'ectx' => $editor ? $this->board_model->editor_context($mid, $slot, $p) : NULL));
    }

    public function post_delete($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('community');
        $this->verify_csrf();
        list($p, $b) = $this->post_and_board($id);
        if (! $this->is_owner($p)) show_404();
        $this->board_model->delete($p['id']);
        $this->session->set_flashdata('ok', '글을 삭제했어요.');
        redirect('community/' . $b['board_key']);
    }

    // ------------------------------------------------------------ 임시저장 (Ajax)
    private function ajax_guard()
    {
        if (strtoupper($this->input->method()) !== 'POST') { $this->json(array('ok' => FALSE, 'message' => 'method'), 405); return FALSE; }
        if ($this->member === NULL) { $this->json(array('ok' => FALSE, 'message' => '로그인이 필요합니다.', 'login' => TRUE), 401); return FALSE; }
        if ($this->input->get_request_header('X-Requested-With') !== 'fetch') { $this->json(array('ok' => FALSE, 'message' => 'forbidden'), 403); return FALSE; }
        $this->verify_csrf(TRUE);
        return TRUE;
    }

    /** slot 이 올바른 칸 이름이고 이 회원이 써도 되는 칸인지 */
    private function draft_slot_ok($slot)
    {
        if (preg_match('/^new-([a-z0-9_]{1,20})$/', $slot, $m)) { $b = $this->board_model->board($m[1]); return $b && $b['kind'] !== 'diary' && $b['kind'] !== 'short'; }
        if (preg_match('/^post-([0-9]{1,10})$/', $slot, $m)) { $p = $this->board_model->find((int) $m[1]); return $p && $this->is_owner($p); }
        return FALSE;
    }

    /** POST /community/draft : slot, title, body */
    public function draft()
    {
        if (! $this->ajax_guard()) return;
        if (! $this->board_model->editor_ready()) return $this->json(array('ok' => FALSE, 'message' => 'not ready'), 404);
        $mid = (int) $this->member['id'];
        $slot = (string) $this->input->post('slot');
        if (! $this->draft_slot_ok($slot)) return $this->json(array('ok' => FALSE, 'message' => 'slot'), 400);
        $title = trim((string) $this->input->post('title'));
        $raw = (string) $this->input->post('body');
        if (! mb_check_encoding($title . $raw, 'UTF-8')) return $this->json(array('ok' => FALSE, 'message' => 'encoding'), 400);
        if (strlen($raw) > 400000) return $this->json(array('ok' => FALSE, 'message' => '글이 너무 길어 임시저장할 수 없어요.'), 413);
        $this->load->library('html_sanitizer');
        $this->load->model('diary_model');
        $clean = $this->html_sanitizer->clean($raw, $this->diary_model->member_images($mid), base_url());
        $text = trim(html_entity_decode(strip_tags(str_replace('<', ' <', preg_replace('~<iframe\b[^>]*></iframe>~', ' [영상] ', $clean['html']))), ENT_QUOTES, 'UTF-8'));
        if ($title === '' && $text === '' && ! $clean['images']) {   // 비어 있으면 저장해 둘 이유가 없음
            $this->board_model->delete_draft($mid, $slot);
            return $this->json(array('ok' => TRUE, 'saved' => FALSE));
        }
        $at = $this->board_model->save_draft($mid, $slot, mb_substr($title, 0, 120), $clean['html']);
        $this->json(array('ok' => TRUE, 'saved' => TRUE, 'saved_at' => $at, 'ts' => strtotime($at) * 1000));
    }

    /** POST /community/draft/delete : slot — 불러오기 안내에서 '버리기' 했을 때 */
    public function draft_delete()
    {
        if (! $this->ajax_guard()) return;
        $slot = (string) $this->input->post('slot');
        if (! preg_match('/^(new-[a-z0-9_]{1,20}|post-[0-9]{1,10})$/', $slot)) return $this->json(array('ok' => FALSE, 'message' => 'slot'), 400);
        if ($this->board_model->editor_ready()) $this->board_model->delete_draft($this->member['id'], $slot);
        $this->json(array('ok' => TRUE));
    }

    // ------------------------------------------------------------ 댓글 (회원만)
    private function bounce($p, $type, $msg)
    {
        $this->session->set_flashdata($type, $msg);
        redirect($this->post_url($p) . '#comments');
    }

    public function comment($id = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('community');
        $this->verify_csrf();
        list($p, $b) = $this->post_and_board($id);
        if (! $this->can_view($p) || (int) $p['hidden'] === 1) show_404();

        $mid = (int) $this->member['id'];
        $body = $this->clean_text($this->input->post('body'), TRUE);
        $this->session->set_flashdata('draft', $body);
        if (! mb_check_encoding($body, 'UTF-8')) $this->bounce($p, 'err', '올바르지 않은 문자가 들어 있어요.');
        if ($body === '') $this->bounce($p, 'err', '댓글 내용을 입력하세요.');
        if (mb_strlen($body) > Board_model::COMMENT_MAX) $this->bounce($p, 'err', '댓글은 ' . Board_model::COMMENT_MAX . '자 이내로 써 주세요.');
        if ($this->board_model->seconds_since_last_comment($mid) < Board_model::COMMENT_GAP) $this->bounce($p, 'err', '댓글을 너무 빨리 쓰고 있어요. 잠시 뒤에 다시 시도해 주세요.');
        if ($this->board_model->comments_today($mid) >= Board_model::COMMENT_DAILY) $this->bounce($p, 'err', '오늘 쓸 수 있는 댓글 수를 넘었어요.');

        $this->load->library('content_filter');
        $f = $this->content_filter->filter_text($body);
        $this->board_model->add_comment($p['id'], $mid, $f['text'], $f['hits'] > 0);
        $this->session->set_flashdata('draft', '');
        $this->bounce($p, 'ok', '댓글을 남겼어요.' . ($f['hits'] > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌어 등록됐어요.' : ''));
    }

    public function comment_delete($cid = 0)
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('community');
        $this->verify_csrf();
        if (! $this->board_model->ready()) show_404();
        $c = $this->board_model->comment($cid);
        $me = (int) $this->member['id'];
        if (! $c || ((int) $c['member_id'] !== $me && (int) $c['post_owner'] !== $me)) show_404();
        $this->board_model->delete_comment($c['id']);
        $this->session->set_flashdata('ok', '댓글을 삭제했어요.');
        redirect('community/' . $c['board'] . '/' . (int) $c['post_id'] . '#comments');
    }

    // ------------------------------------------------------------ 좋아요 / 글쎄요 (회원만, Ajax 또는 일반 전송)
    /** POST /community/vote : type(post|comment), id, vote(up|down). 같은 표를 다시 누르면 취소, 다른 표면 바꿈. 내 글·댓글에는 못 누름 */
    public function vote()
    {
        if ($this->input->method() !== 'post') redirect('community');
        $ajax = $this->input->get_request_header('X-Requested-With') === 'fetch';
        if ($this->member === NULL) {
            if ($ajax) return $this->json(array('ok' => FALSE, 'login' => TRUE, 'message' => '로그인이 필요합니다.'), 401);
            $this->require_login();
        }
        $this->verify_csrf($ajax);
        if (! $this->board_model->votes_ready()) return $this->vote_fail($ajax, '아직 사용할 수 없는 기능이에요.', 'community', 404);
        $me = (int) $this->member['id'];
        $type = (string) $this->input->post('type');
        $id = (int) $this->input->post('id');
        $v = (string) $this->input->post('vote');
        if (! in_array($type, array('post', 'comment'), TRUE) || ! in_array($v, array('up', 'down'), TRUE)) return $this->vote_fail($ajax, '잘못된 요청이에요.', 'community', 400);

        if ($type === 'comment') {
            $c = $this->board_model->comment($id);
            $p = $c ? $this->board_model->find($c['post_id']) : NULL;
            $author = $c ? (int) $c['member_id'] : 0;
            $gone = ! $c || (int) $c['hidden'] === 1;
        } else {
            $p = $this->board_model->find($id);
            $author = $p ? (int) $p['member_id'] : 0;
            $gone = ! $p;
        }
        $b = $p ? $this->board_model->board($p['board']) : NULL;
        if ($gone || ! $p || ! $b || $b['kind'] === 'diary' || ! $this->can_view($p) || (int) $p['hidden'] === 1) return $this->vote_fail($ajax, '찾을 수 없는 글이에요.', 'community', 404);
        $back = $this->post_url($p) . ($type === 'comment' ? '#c' . $id : '');
        if ($author === $me) return $this->vote_fail($ajax, $type === 'comment' ? '내가 쓴 댓글에는 누를 수 없어요.' : '내가 쓴 글에는 누를 수 없어요.', $back, 403);

        $this->board_model->cast_vote($type, $id, $me, $v === 'up' ? 1 : -1);
        $info = $this->board_model->vote_info($type, array($id), $me);
        if ($ajax) return $this->json(array('ok' => TRUE) + $info[$id]);
        redirect($back);
    }

    private function vote_fail($ajax, $msg, $back, $status)
    {
        if ($ajax) return $this->json(array('ok' => FALSE, 'message' => $msg), $status);
        $this->session->set_flashdata('err', $msg);
        redirect($back);
    }

    // ------------------------------------------------------------ 신고 (회원만)
    public function report()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('community');
        $this->verify_csrf();
        if (! $this->board_model->ready()) show_404();
        $this->load->model('report_model');
        $type = (string) $this->input->post('target_type');
        $tid = (int) $this->input->post('target_id');
        $reason = (string) $this->input->post('reason');
        $reasons = Report_model::reasons();
        $me = (int) $this->member['id'];

        if ($type === 'bcomment') {
            $c = $this->board_model->comment($tid);
            $p = $c ? $this->board_model->find($c['post_id']) : NULL;
            if (! $c || ! $p || (int) $c['hidden'] === 1) show_404();
            $own = (int) $c['member_id'] === $me;
        } elseif ($type === 'bpost') {
            $p = $this->board_model->find($tid);
            if (! $p || (int) $p['member_id'] === 0) show_404();   // 운영자 글은 신고 대상이 아님
            $own = (int) $p['member_id'] === $me;
        } else {
            show_404();
        }
        if ((int) $p['hidden'] === 1 || $p['member_status'] !== 'active' || ! $this->board_model->board($p['board'])) show_404();
        $back = $this->post_url($p) . ($type === 'bcomment' ? '#comments' : '');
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
        if ($this->report_model->open_reporters($type, $tid) >= Report_model::AUTO_HIDE_AT) {
            if ($type === 'bcomment') $this->board_model->set_comment_hidden($tid, TRUE, 'auto');
            else $this->board_model->set_hidden($tid, TRUE, 'auto');
        }
        $this->session->set_flashdata('ok', '신고가 접수됐어요. 운영자가 확인할게요. 알려 주셔서 고마워요.');
        redirect($back);
    }
}
