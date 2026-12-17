<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 동행·모임 게시판 (/community/meetup ...): 조건 필터 목록, 모임 글쓰기, 참여 신청(선착순/방장 승인), 내 모임,
 * 모임 요청(역제안), 키워드 알림, 일정(ICS) 내려받기.
 *  - 글 본문·댓글·신고·삭제는 일반 게시판(Community)과 같은 board_posts 를 쓰므로 그쪽 기능을 그대로 이용합니다.
 *  - 연락처(오픈채팅)는 meetups.contact 에 따로 저장하고 방장과 참여가 확정된 회원에게만 보여 줍니다.
 *  - 성별·연령 대상은 안내용입니다. (회원 정보에 성별·나이가 없어서 신청 때 막지는 않음)
 */
class Meetup extends Public_Controller
{
    const KEY = 'meetup';
    const MAX_TITLE = 80;
    const MAX_BODY = 5000;
    /** 연락처 칸에 링크를 넣을 때 허용하는 메신저 도메인 */
    private static $CONTACT_HOSTS = array('open.kakao.com', 'band.us', 'discord.gg', 'discord.com', 't.me', 'chat.whatsapp.com', 'line.me', 'invite.kakao.com');

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('board_model', 'meetup_model', 'notification_model'));
        $this->meta['noindex'] = TRUE;
        $this->meta['body_class'] = 'pg-diary pg-board pg-meetup';
        $this->output->set_header('X-Robots-Tag: noindex, follow');   // 색인은 안 해도 링크는 따라가게 (회원이 쓴 외부 링크는 Html_sanitizer 가 rel="nofollow ugc")
    }

    // ------------------------------------------------------------ 공통
    private function board()
    {
        if (! $this->board_model->ready() || ! $this->meetup_model->ready()) show_404();
        $b = $this->board_model->board(self::KEY);
        if (! $b || $b['kind'] !== 'meetup') show_404();
        return $b;
    }

    private function page_meta($t)
    {
        $this->meta['wide'] = TRUE;
    }

    private function flash_data()
    {
        if ($this->member === NULL || ! isset($this->session)) return array('flash_ok' => '', 'flash_err' => '');
        return array('flash_ok' => $this->session->flashdata('ok'), 'flash_err' => $this->session->flashdata('err'));
    }

    private function me()
    {
        return $this->member !== NULL ? (int) $this->member['id'] : 0;
    }

    private function back($path, $type, $msg)
    {
        $this->session->set_flashdata($type, $msg);
        redirect($path);
    }

    private function clean($s, $multiline = FALSE)
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace("\r", '', (string) $s));
        return $multiline ? trim(preg_replace("/\n{3,}/", "\n\n", $s)) : trim(preg_replace('/\s+/u', ' ', $s));
    }

    /** 비속어·광고·연락처를 가린 글자 */
    private function masked($s)
    {
        $this->load->library('content_filter');
        return $this->content_filter->filter_text($s);
    }

    /** 모임 글 + 모임 정보. 없거나 볼 수 없으면 404 */
    private function load_meetup($id, $need_owner = FALSE)
    {
        $this->board();
        $p = $this->board_model->find($id);
        $m = $p ? $this->meetup_model->find($p['id']) : NULL;
        if (! $p || ! $m || $p['board'] !== self::KEY) show_404();
        $owner = $this->me() > 0 && (int) $p['member_id'] === $this->me();
        if (! $owner && ((int) $p['hidden'] === 1 || $p['member_status'] !== 'active')) show_404();
        if ($need_owner && ! $owner) show_404();
        return array($p, $m, $owner);
    }

    private function post_guard()
    {
        $this->require_login();
        if ($this->input->method() !== 'post') redirect('community/meetup');
        $this->verify_csrf();
    }

    private function url($p)
    {
        return 'community/meetup/' . (int) $p['id'];
    }

    // ------------------------------------------------------------ 목록 (조건 필터)
    public function index($page = 1)
    {
        $b = $this->board();
        $page = max(1, (int) $page);
        $tags = Board_model::tag_list($b);
        $f = array(
            'when' => in_array($this->input->get('when'), array('today', 'weekend'), TRUE) ? $this->input->get('when') : '',
            'area' => $this->input->get('area') === 'metro' ? 'metro' : '',
            'sido' => in_array($this->input->get('sido'), Meetup_model::sidos(), TRUE) ? $this->input->get('sido') : '',
            'age' => $this->input->get('age') === '2030' ? '2030' : '',
            'fee' => in_array($this->input->get('fee'), array('free', '10000'), TRUE) ? $this->input->get('fee') : '',
            'open' => $this->input->get('open') === '1' ? 1 : 0,
            'tag' => in_array($this->input->get('tag'), $tags, TRUE) ? $this->input->get('tag') : '',
            'q' => '',
        );
        $q = trim((string) $this->input->get('q'));
        if (mb_check_encoding($q, 'UTF-8')) $f['q'] = mb_substr($q, 0, 40);
        if ($f['sido'] !== '') $f['area'] = '';
        $total = $this->meetup_model->count($f);
        $rows = $this->meetup_model->lists($f, $page);
        if ($page > 1 && ! $rows) show_404();
        $this->page_meta($b['name']);
        $this->render('meetup/index', array(
            'b' => $b, 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / Meetup_model::PER_PAGE)),
            'f' => $f, 'tags' => $tags, 'sidos' => Meetup_model::sidos(),
            'pending_total' => 0,
        ) + $this->flash_data());
    }

    // ------------------------------------------------------------ 보기
    public function view($id = 0)
    {
        $b = $this->board();
        list($p, $m, $owner) = $this->load_meetup($id);
        $me = $this->me();
        $hidden = (int) $p['hidden'] === 1;
        if (! $hidden && ! $owner && ! $this->visit_logger->is_bot((string) $this->input->server('HTTP_USER_AGENT'))) $this->board_model->add_view($p['id']);
        $this->load->model('report_model');
        $joined = (int) $m['joined'];
        $mine = $me > 0 ? $this->meetup_model->member_row($p['id'], $me) : NULL;
        $my_status = $mine ? $mine['status'] : '';
        $can_contact = $owner || $my_status === 'joined';
        $this->page_meta($p['title']);
        $comments = $hidden ? array() : $this->board_model->comments($p['id']);
        $data = array('p' => $p, 'm' => $m, 'b' => $b, 'owner' => $owner, 'hidden' => $hidden, 'joined' => $joined,
            'state' => Meetup_model::state($m, $joined), 'badges' => Meetup_model::badges($m, $joined),
            'my_status' => $my_status, 'can_contact' => $can_contact,
            'applicants' => $owner ? $this->meetup_model->applicants($p['id']) : array(),
            'names' => $this->meetup_model->joined_names($p['id']),
            'comments' => $comments, 'votes' => $this->board_model->vote_data($p['id'], $comments, $me), 'reasons' => Report_model::reasons(), 'me_id' => $me,
            'draft' => ($this->member !== NULL && isset($this->session)) ? (string) $this->session->flashdata('draft') : '');
        if ($this->member !== NULL) $data['csrf'] = $this->csrf_token();
        $this->render('meetup/view', $data + $this->flash_data());
    }

    /** 신청 화면이 몇 초마다 불러 인원·상태를 갱신 */
    public function status($id = 0)
    {
        list($p, $m) = $this->load_meetup($id);
        $joined = (int) $m['joined'];
        $this->output->set_header('Cache-Control: no-store')->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(array('joined' => $joined, 'capacity' => (int) $m['capacity'], 'state' => Meetup_model::state($m, $joined),
                'left' => max(0, (int) $m['capacity'] - $joined)), JSON_UNESCAPED_UNICODE));
    }

    // ------------------------------------------------------------ 쓰기 / 수정
    public function write()
    {
        $this->require_login();
        $b = $this->board();
        $this->form($b, NULL, NULL);
    }

    public function edit($id = 0)
    {
        $this->require_login();
        $b = $this->board();
        list($p, $m) = $this->load_meetup($id, TRUE);
        $this->form($b, $p, $m);
    }

    private function contact_problem($c)
    {
        if ($c === '') return '';
        if (mb_strlen($c) > 150) return '연락처·오픈채팅 링크는 150자 이내로 입력하세요.';
        if (preg_match('#^https?://#i', $c)) {
            $host = strtolower((string) parse_url($c, PHP_URL_HOST));
            if (! filter_var($c, FILTER_VALIDATE_URL) || stripos($c, 'https://') !== 0) return '링크는 https:// 로 시작하는 주소만 쓸 수 있어요.';
            $ok = FALSE;
            foreach (self::$CONTACT_HOSTS as $h) if ($host === $h || substr($host, -strlen('.' . $h)) === '.' . $h) $ok = TRUE;
            if (! $ok) return '오픈채팅 링크는 카카오톡·밴드·디스코드·텔레그램·왓츠앱·라인 주소만 쓸 수 있어요.';
        }
        return '';
    }

    /** 모임에 붙일 여행지: 새 글이면 ?place=ID(또는 폼의 place_ref), 수정이면 이미 붙은 것(바꾸지 않음). 없으면 NULL */
    private function place_ref($p)
    {
        if ($p) return NULL;
        $sid = trim((string) ($this->input->method() === 'post' ? $this->input->post('show_ref') : $this->input->get('show')));
        if ($sid !== '') return $this->show_ref($sid);
        $id = trim((string) ($this->input->method() === 'post' ? $this->input->post('place_ref') : $this->input->get('place')));
        if ($id === '' || ! preg_match('/^\d{1,20}$/', $id)) return NULL;
        $this->load->model('place_model');
        $row = $this->place_model->find($id);
        if (! $row || ! in_array($row['kind'], array('spot', 'trip', 'festival'), TRUE)) return NULL;
        if ($row['kind'] === 'festival' && (string) $row['end_dt'] < today_ymd()) return NULL;   // 끝난 축제는 모임을 열 수 없음
        return array('row' => $row, 'type' => $row['kind'] === 'festival' ? 'festival' : 'place', 'regions' => $this->place_model->region_map());
    }

    /** 모임에 붙일 공연: ?show=공연번호(또는 폼의 show_ref). 끝난 공연·없는 공연은 NULL. 여행지와 같은 모양(row, type, regions)으로 돌려줌 */
    private function show_ref($id)
    {
        $id = preg_replace('/[^0-9A-Za-z]/', '', (string) $id);
        if ($id === '' || ! $this->db->table_exists('shows')) return NULL;
        $this->load->model('show_model');
        $s = $this->show_model->find($id);
        if (! $s || (string) $s['end_dt'] < today_ymd()) return NULL;
        $row = array('contentid' => $s['show_id'], 'title' => $s['title'], 'start_dt' => $s['start_dt'], 'end_dt' => $s['end_dt'],
            'addr' => '', 'region' => '', 'venue' => $s['venue'], 'area' => $s['area']);
        return array('row' => $row, 'type' => 'show', 'regions' => array());
    }

    private function form($b, $p, $m)
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $me = $this->me();
        $tags = Board_model::member_tags($b);
        $editor = $this->board_model->editor_ready();
        $slot = $p ? 'post-' . (int) $p['id'] : 'new-' . self::KEY;
        $wish = NULL;
        if (! $p) {
            $wid = (int) ($this->input->method() === 'post' ? $this->input->post('wish') : $this->input->get('wish'));
            $w = $wid > 0 ? $this->meetup_model->wish($wid) : NULL;
            if ($w && (int) $w['parent_id'] === 0 && $w['status'] === 'open') $wish = $w;
        }
        $pref = $this->place_ref($p);
        $v = $p ? array(
            'title' => $p['title'], 'body' => $editor ? Board_model::editor_html($p) : $p['body'], 'tag' => (string) $p['tag'], 'sido' => $m['sido'], 'gu' => $m['gu'], 'place' => $m['place'],
            'date' => substr($m['meet_at'], 0, 10), 'time' => substr($m['meet_at'], 11, 5), 'capacity' => (int) $m['capacity'], 'join_mode' => $m['join_mode'],
            'gender' => $m['gender'], 'ages' => array_filter(explode(',', $m['ages'])), 'fee' => (int) $m['fee'], 'question' => $m['question'], 'contact' => $m['contact'],
        ) : array(
            'title' => $wish ? $wish['wish_text'] : '', 'body' => '', 'tag' => $wish ? $wish['tag'] : '', 'sido' => $wish ? $wish['sido'] : '', 'gu' => '', 'place' => '',
            'date' => date('Y-m-d', strtotime('+3 days')), 'time' => '19:00', 'capacity' => 4, 'join_mode' => 'instant', 'gender' => 'any', 'ages' => array(), 'fee' => 0, 'question' => '', 'contact' => '',
        );
        // 말머리 미리 고르기: ?tag=웰니스 처럼 넘어오거나, 웰니스 장소(place_themes w-…)에서 열면 '웰니스'
        if (! $p && $this->input->method() !== 'post') {
            $qt = trim((string) $this->input->get('tag'));
            if ($qt === '' && $pref && $pref['type'] === 'place' && $this->db->table_exists('place_themes')) {
                $this->load->model('place_model');
                foreach ($this->place_model->themes_of($pref['row']['contentid']) as $tk) if (strpos($tk, 'w-') === 0) { $qt = '웰니스'; break; }
            }
            if ($qt !== '' && in_array($qt, $tags, TRUE)) $v['tag'] = $qt;
        }
        if (! $p && $pref && $this->input->method() !== 'post') {   // 여행지 상세에서 넘어오면 제목·지역·장소를 미리 채움
            $pp = $pref['row'];
            $fest = $pref['type'] === 'festival';
            $show = $pref['type'] === 'show';
            $v['title'] = mb_substr('「' . $pp['title'] . '」 같이 ' . ($show ? '봐요' : '가요'), 0, self::MAX_TITLE);
            if (($fest || $show) && preg_match('/^\d{8}$/', (string) $pp['start_dt']) && preg_match('/^\d{8}$/', (string) $pp['end_dt'])) {   // 축제 기간 안의 날짜로
                $want = max(strtotime($pp['start_dt']), strtotime('+3 days'));
                $v['date'] = date('Y-m-d', min($want, strtotime($pp['end_dt'])));
            }
            $v['place'] = mb_substr($show ? (string) $pp['venue'] : $pp['title'], 0, 60);
            // 시·도: 주소 맨 앞 글자(서울특별시, 충청북도 …)로 먼저 찾고, 안 되면 지역 코드의 짧은 이름으로
            $abbr = array('서울' => '서울', '경기' => '경기', '인천' => '인천', '부산' => '부산', '대구' => '대구', '광주' => '광주', '대전' => '대전', '울산' => '울산', '세종' => '세종',
                '강원' => '강원', '충청북' => '충북', '충북' => '충북', '충청남' => '충남', '충남' => '충남', '전북' => '전북', '전라북' => '전북', '전남' => '전남', '전라남' => '전남',
                '경상북' => '경북', '경북' => '경북', '경상남' => '경남', '경남' => '경남', '제주' => '제주');
            $first = (string) preg_replace('/\s.*$/su', '', trim((string) $pp['addr']));
            foreach ($abbr as $pre => $sd) if ($first !== '' && strpos($first, $pre) === 0) { $v['sido'] = $sd; break; }
            if ($v['sido'] === '') {
                $short = $show ? show_area_short($pp['area']) : (isset($pref['regions'][$pp['region']]) ? $pref['regions'][$pp['region']] : '');
                if (in_array($short, Meetup_model::sidos(), TRUE)) $v['sido'] = $short;
            }
            $w = preg_split('/\s+/', trim((string) $pp['addr']));
            if (isset($w[1]) && preg_match('/[시군구]$/u', $w[1])) $v['gu'] = mb_substr($w[1], 0, 20);
            foreach ($show ? array('공연', '기타') : array($fest ? '축제' : '여행', '여행', '기타') as $tg0) if (in_array($tg0, $tags, TRUE)) { $v['tag'] = $tg0; break; }
            $msg = $show ? '에 같이 보실 분을 찾아요. 보고 싶은 이유나 원하는 날짜, 만나는 장소를 적어 주세요.' : '에 같이 가실 분을 찾아요. 가고 싶은 이유나 일정, 이동 방법을 적어 주세요.';
            $v['body'] = $editor ? '<p>「' . e($pp['title']) . '」' . $msg . '</p>' : '「' . $pp['title'] . '」' . $msg;
        }
        $err = '';
        if ($this->input->method() === 'post') {
            $this->verify_csrf();
            $in = $this->input;
            $all_text = (string) $in->post('title') . $in->post('body') . $in->post('place') . $in->post('gu') . $in->post('question') . $in->post('contact') . $in->post('tag');
            if (! mb_check_encoding($all_text, 'UTF-8')) {
                $err = '올바르지 않은 문자가 들어 있어요. 다시 입력해 주세요.';
            } else {
                $v['title'] = $this->clean($in->post('title'));
                $pb = $editor ? $this->board_model->prepare_body((string) $in->post('body'), $me) : NULL;
                $v['body'] = $editor ? $pb['html'] : $this->clean($in->post('body'), TRUE);
                $blen = $editor ? mb_strlen($pb['text']) : mb_strlen($v['body']);
                $tg = trim((string) $in->post('tag'));
                $v['tag'] = in_array($tg, $tags, TRUE) ? $tg : '';
                $v['sido'] = in_array($in->post('sido'), Meetup_model::sidos(), TRUE) ? (string) $in->post('sido') : '';
                $v['gu'] = mb_substr($this->clean($in->post('gu')), 0, 20);
                $v['place'] = mb_substr($this->clean($in->post('place')), 0, 60);
                $v['date'] = trim((string) $in->post('meet_date'));
                $v['time'] = trim((string) $in->post('meet_time'));
                $v['capacity'] = (int) $in->post('capacity');
                $v['join_mode'] = $in->post('join_mode') === 'approval' ? 'approval' : 'instant';
                $v['gender'] = in_array($in->post('gender'), array('f', 'm'), TRUE) ? (string) $in->post('gender') : 'any';
                $ages = is_array($in->post('ages')) ? $in->post('ages') : array();
                $v['ages'] = array_values(array_intersect(array_keys(Meetup_model::ages()), $ages));
                $v['fee'] = max(0, (int) preg_replace('/\D/', '', (string) $in->post('fee')));
                $v['question'] = mb_substr($this->clean($in->post('question')), 0, 100);
                $v['contact'] = $this->clean($in->post('contact'));
                $dt = DateTime::createFromFormat('Y-m-d H:i', $v['date'] . ' ' . $v['time']);
                $valid_dt = $dt && $dt->format('Y-m-d H:i') === $v['date'] . ' ' . $v['time'];
                $joined = $m ? (int) $m['joined'] : 0;
                if ($v['title'] === '') $err = '제목을 입력하세요.';
                elseif (mb_strlen($v['title']) > self::MAX_TITLE) $err = '제목은 ' . self::MAX_TITLE . '자 이내로 입력하세요.';
                elseif ($tags && $v['tag'] === '') $err = '모임 종류(말머리)를 선택하세요.';
                elseif ($v['sido'] === '') $err = '지역(시·도)을 선택하세요.';
                elseif ($v['sido'] !== '온라인' && $v['gu'] === '') $err = '시·구를 입력하세요. (예: 마포구, 수원시)';
                elseif (! $valid_dt) $err = '모임 날짜와 시간을 올바르게 입력하세요.';
                elseif (! $p && $dt->getTimestamp() <= time()) $err = '모임 일시는 지금보다 뒤여야 해요.';
                elseif ($dt->getTimestamp() > strtotime('+1 year')) $err = '모임 일시는 1년 안으로 정해 주세요.';
                elseif ($v['capacity'] < 1 || $v['capacity'] > Meetup_model::MAX_CAPACITY) $err = '모집 인원은 1~' . Meetup_model::MAX_CAPACITY . '명으로 입력하세요. (방장 제외)';
                elseif ($p && $v['capacity'] < $joined) $err = '이미 참여가 확정된 ' . $joined . '명보다 적게 줄일 수 없어요.';
                elseif ($v['fee'] > 1000000) $err = '예상 회비를 확인해 주세요.';
                elseif ($editor ? $pb['text'] === '' : $v['body'] === '') $err = '모임 소개를 입력하세요.';
                elseif ($blen > self::MAX_BODY || strlen($v['body']) > 100000) $err = '소개가 너무 길어요. (최대 ' . number_format(self::MAX_BODY) . '자)';
                elseif (($ce = $this->contact_problem($v['contact'])) !== '') $err = $ce;
                elseif (! $p && $this->board_model->seconds_since_last_post($me) < Board_model::POST_GAP) $err = '글을 너무 빨리 쓰고 있어요. 잠시 뒤에 다시 시도해 주세요.';
                elseif (! $p && $this->board_model->posts_today($me) >= Board_model::POST_DAILY) $err = '오늘 쓸 수 있는 글 수를 넘었어요.';
                else {
                    $ft = $this->masked($v['title']); $fb = $editor ? array('text' => $pb['html'], 'hits' => $pb['hits']) : $this->masked($v['body']); $fq = $this->masked($v['question']); $fp = $this->masked($v['place']);
                    $hits = $ft['hits'] + $fb['hits'] + $fq['hits'] + $fp['hits'];
                    $meet_at = $dt->format('Y-m-d H:i:00');
                    $info = array('sido' => $v['sido'], 'gu' => $v['gu'], 'place' => $fp['text'], 'meet_at' => $meet_at, 'capacity' => $v['capacity'], 'join_mode' => $v['join_mode'],
                        'gender' => $v['gender'], 'ages' => implode(',', $v['ages']), 'fee' => $v['fee'], 'question' => $fq['text'], 'contact' => $v['contact']);
                    $row = array('title' => $ft['text'], 'body' => $fb['text'], 'tag' => $v['tag'] !== '' ? $v['tag'] : NULL);
                    if ($editor) $row['is_html'] = 1;
                    $this->load->model('notification_model');
                    if ($p) {
                        $row['filtered'] = ($hits > 0 || (int) $p['filtered'] === 1) ? 1 : 0;
                        $this->board_model->update($p['id'], $row);
                        $this->meetup_model->save($p['id'], $info);
                        $id = (int) $p['id'];
                        if ($meet_at !== $m['meet_at'] || $v['sido'] !== $m['sido'] || $v['gu'] !== $m['gu'] || $fp['text'] !== $m['place']) {   // 일정·장소가 바뀌면 참여자에게 알림
                            foreach ($this->db->select('member_id')->where('post_id', $id)->where_in('status', array('joined', 'pending'))->get('meetup_members')->result_array() as $r)
                                $this->notification_model->add($r['member_id'], 'meetup', '「' . mb_substr($ft['text'], 0, 30) . '」 모임의 일정·장소가 바뀌었어요. 확인해 주세요.', 'community/meetup/' . $id);
                        }
                    } else {
                        if ($pref) $row += array('ref_type' => $pref['type'], 'ref_id' => (string) $pref['row']['contentid'], 'ref_title' => mb_substr($pref['row']['title'], 0, 120));
                        $id = $this->board_model->insert($row + array('board' => self::KEY, 'member_id' => $me, 'filtered' => $hits > 0 ? 1 : 0));
                        $this->meetup_model->save($id, $info);
                        $this->notify_new($id, $me, $ft['text'], $v, $editor ? $pb['text'] : $fb['text'], $wish);
                    }
                    if ($editor) {
                        $this->board_model->sync_images($id, $me, $pb['images']);
                        $this->board_model->delete_draft($me, $slot);
                    }
                    $this->session->set_flashdata('ok', ($p ? '모임을 수정했어요.' : '모임을 올렸어요.') . ($hits > 0 ? ' 비속어나 광고성 링크·연락처 일부는 *로 바뀌어 저장됐어요.' : ''));
                    redirect('community/meetup/' . $id);
                }
            }
        }
        if ($editor && $err !== '') $v['body'] = Board_model::fix_src($v['body']);   // 실패 후 다시 그릴 때 사진 주소를 화면용으로
        $this->ensure_session();
        $this->page_meta($p ? '모임 수정' : '모임 만들기');
        $this->render('meetup/form', array('p' => $p, 'm' => $m, 'b' => $b, 'v' => $v, 'tags' => $tags, 'error' => $err, 'csrf' => $this->csrf_token(), 'wish' => $wish, 'pref' => $pref,
            'sidos' => Meetup_model::sidos(), 'age_opts' => Meetup_model::ages(), 'genders' => Meetup_model::genders(), 'joined' => $m ? (int) $m['joined'] : 0, 'editor' => $editor,
            'ectx' => $editor ? $this->board_model->editor_context($me, $slot, $p) : NULL));
    }

    /** 새 모임이 올라왔을 때: 키워드 알림 + (요청에서 열렸다면) 요청한 사람들에게 알림 */
    private function notify_new($post_id, $author, $title, $v, $body, $wish)
    {
        $url = 'community/meetup/' . $post_id;
        $sent = array();
        if ($wish) {
            foreach ($this->meetup_model->wish_done($wish['id'], $post_id) as $mid) {
                if ($mid === (int) $author) continue;
                $this->notification_model->add($mid, 'wish', '요청하신 모임이 열렸어요: ' . mb_substr($title, 0, 40), $url);
                $sent[$mid] = TRUE;
            }
        }
        foreach ($this->meetup_model->alert_targets($author, $v['sido'], $v['tag'], $title . ' ' . $body . ' ' . $v['gu'] . ' ' . $v['place']) as $mid) {
            if (isset($sent[$mid])) continue;
            $this->notification_model->add($mid, 'alert', '관심 조건의 새 모임: ' . mb_substr($title, 0, 40) . ' (' . $v['sido'] . ($v['gu'] !== '' ? ' ' . $v['gu'] : '') . ')', $url);
        }
    }

    // ------------------------------------------------------------ 참여 신청 / 취소 / 승인 / 마감
    public function join($id = 0)
    {
        $this->post_guard();
        list($p, $m, $owner) = $this->load_meetup($id);
        $back = $this->url($p);
        if ($owner) $this->back($back, 'err', '내가 연 모임이에요.');
        if ((int) $p['hidden'] === 1) show_404();
        $note = mb_substr($this->clean($this->input->post('note')), 0, 200);
        if (! mb_check_encoding($note, 'UTF-8')) $note = '';
        if ($m['question'] !== '' && $note === '') $this->back($back, 'err', '방장의 질문에 답을 적어 주세요.');
        $note = $this->masked($note)['text'];
        $me = $this->me();
        $r = $this->meetup_model->join($p['id'], $me, $note);
        if (! $r['ok']) $this->back($back, 'err', $r['msg']);
        $nick = $this->member['nickname'];
        $title = mb_substr($p['title'], 0, 30);
        if ($r['status'] === 'joined') {
            $this->notification_model->add($p['member_id'], 'meetup', $nick . ' 님이 「' . $title . '」에 참여했어요. (' . $r['joined'] . '/' . $m['capacity'] . '명)', $back);
            if ($r['joined'] >= (int) $m['capacity']) $this->notification_model->add($p['member_id'], 'meetup', '「' . $title . '」 정원이 모두 찼어요.', $back);
            $this->back($back, 'ok', '참여가 확정됐어요! ' . ($m['contact'] !== '' ? '아래 연락처로 모임에 입장하세요.' : ''));
        }
        $this->notification_model->add($p['member_id'], 'meetup', $nick . ' 님이 「' . $title . '」 참여를 신청했어요. 승인해 주세요.', $back);
        $this->back($back, 'ok', '신청했어요. 방장이 수락하면 알려 드릴게요.');
    }

    public function cancel($id = 0)
    {
        $this->post_guard();
        list($p, $m) = $this->load_meetup($id);
        $back = $this->url($p);
        $row = $this->meetup_model->member_row($p['id'], $this->me());
        $was = $row ? $row['status'] : '';
        if (! $this->meetup_model->cancel($p['id'], $this->me())) $this->back($back, 'err', '취소할 신청이 없어요.');
        $this->notification_model->add($p['member_id'], 'meetup', $this->member['nickname'] . ' 님이 「' . mb_substr($p['title'], 0, 30) . '」 ' . ($was === 'joined' ? '참여를' : '신청을') . ' 취소했어요.', $back);
        $this->back($back, 'ok', $was === 'joined' ? '참여를 취소했어요.' : '신청을 취소했어요.');
    }

    /** 방장: 신청 수락/거절 */
    public function decide($id = 0)
    {
        $this->post_guard();
        list($p, $m) = $this->load_meetup($id, TRUE);
        $back = $this->url($p);
        $target = (int) $this->input->post('member_id');
        $accept = $this->input->post('do') === 'accept';
        $r = $this->meetup_model->decide($p['id'], $target, $accept);
        if (! $r['ok']) $this->back($back, 'err', $r['msg']);
        $title = mb_substr($p['title'], 0, 30);
        $this->notification_model->add($target, 'meetup', $accept ? '「' . $title . '」 참여가 수락됐어요! 모임 글에서 연락처를 확인하세요.' : '「' . $title . '」 참여 신청이 받아들여지지 않았어요.', $back);
        if ($accept && $r['joined'] >= (int) $m['capacity']) $this->notification_model->add($p['member_id'], 'meetup', '「' . $title . '」 정원이 모두 찼어요.', $back);
        $this->back($back, 'ok', $accept ? '수락했어요.' : '거절했어요.');
    }

    /** 방장: 모집 마감 / 다시 열기 */
    public function close($id = 0)
    {
        $this->post_guard();
        list($p) = $this->load_meetup($id, TRUE);
        $close = $this->input->post('do') !== 'open';
        $this->meetup_model->set_closed($p['id'], $close);
        $this->back($this->url($p), 'ok', $close ? '모집을 마감했어요.' : '모집을 다시 열었어요.');
    }

    // ------------------------------------------------------------ 일정 내려받기(ICS)
    public function ics($id = 0)
    {
        list($p, $m) = $this->load_meetup($id);
        $esc = function ($s) { return str_replace(array('\\', ';', ',', "\n"), array('\\\\', '\;', '\,', '\n'), (string) $s); };
        $start = strtotime($m['meet_at']);
        $loc = trim($m['sido'] . ' ' . $m['gu'] . ' ' . $m['place']);
        $lines = array('BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//meetup//KO', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
            'UID:meetup-' . (int) $p['id'] . '@' . parse_url(site_url(), PHP_URL_HOST), 'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . date('Ymd\THis', $start), 'DTEND:' . date('Ymd\THis', $start + 7200),
            'SUMMARY:' . $esc($p['title']), 'LOCATION:' . $esc($loc), 'URL:' . site_url('community/meetup/' . (int) $p['id']), 'END:VEVENT', 'END:VCALENDAR');
        $this->output->set_content_type('text/calendar', 'utf-8')->set_header('Content-Disposition: attachment; filename="meetup-' . (int) $p['id'] . '.ics"')
            ->set_output(implode("\r\n", $lines) . "\r\n");
    }

    // ------------------------------------------------------------ 내 모임
    public function mine()
    {
        $this->require_login();
        $b = $this->board();
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->page_meta('내 모임');
        $this->render('meetup/mine', array('b' => $b, 'mine' => $this->meetup_model->mine($this->me())) + $this->flash_data());
    }

    // ------------------------------------------------------------ 모임 요청(역제안)
    public function wish_index()
    {
        $b = $this->board();
        $this->page_meta('모임 요청');
        $data = array('b' => $b, 'wishes' => $this->meetup_model->wishes(), 'tags' => Board_model::member_tags($b), 'sidos' => Meetup_model::sidos(),
            'me_id' => $this->me(), 'min' => Meetup_model::WISH_GROUP_MIN);
        $sup = array();
        if ($this->me() > 0) foreach ($data['wishes'] as $w) $sup[$w['id']] = $this->meetup_model->wish_supported($w['id'], $this->me());
        $data['supported'] = $sup;
        if ($this->member !== NULL) $data['csrf'] = $this->csrf_token();
        $this->render('meetup/wishes', $data + $this->flash_data());
    }

    public function wish_add()
    {
        $this->post_guard();
        $b = $this->board();
        $tags = Board_model::member_tags($b);
        $text = $this->clean($this->input->post('wish_text'));
        $when = mb_substr($this->clean($this->input->post('when_text')), 0, 30);
        $sido = in_array($this->input->post('sido'), Meetup_model::sidos(), TRUE) ? (string) $this->input->post('sido') : '';
        $tg = trim((string) $this->input->post('tag'));
        $tag = in_array($tg, $tags, TRUE) ? $tg : '';
        $back = 'community/meetup/wish';
        if (! mb_check_encoding($text . $when . $tg, 'UTF-8')) $this->back($back, 'err', '올바르지 않은 문자가 들어 있어요.');
        if ($text === '' || mb_strlen($text) > 100) $this->back($back, 'err', '어떤 모임을 원하는지 100자 이내로 적어 주세요.');
        if ($sido === '') $this->back($back, 'err', '지역을 선택하세요.');
        if ($this->meetup_model->wishes_today($this->me()) >= Meetup_model::WISH_DAILY) $this->back($back, 'err', '오늘 올릴 수 있는 요청 수를 넘었어요.');
        $this->meetup_model->add_wish($this->me(), 0, $sido, $tag, $this->masked($text)['text'], $this->masked($when)['text']);
        $this->back($back, 'ok', '모임 요청을 올렸어요. 비슷한 요청이 ' . Meetup_model::WISH_GROUP_MIN . '명 모이면 알려 드릴게요.');
    }

    /** "나도 원해요" */
    public function wish_join($id = 0)
    {
        $this->post_guard();
        $this->board();
        $w = $this->meetup_model->wish($id);
        $back = 'community/meetup/wish';
        if (! $w || (int) $w['parent_id'] !== 0 || $w['status'] !== 'open') show_404();
        if ($this->meetup_model->wish_supported($w['id'], $this->me())) $this->back($back, 'err', '이미 참여한 요청이에요.');
        $this->meetup_model->add_wish($this->me(), $w['id'], $w['sido'], $w['tag'], $w['wish_text'], $w['when_text']);
        $members = $this->meetup_model->wish_members($w['id']);
        if (count($members) >= Meetup_model::WISH_GROUP_MIN && ! (int) $w['notified']) {
            $this->meetup_model->wish_mark_notified($w['id']);
            foreach ($members as $mid) $this->notification_model->add($mid, 'wish', '「' . mb_substr($w['wish_text'], 0, 40) . '」 같은 모임을 원하는 분이 ' . count($members) . '명 모였어요! 직접 모임을 열어 보세요.', $back);
        }
        $this->back($back, 'ok', '나도 원해요를 눌렀어요.');
    }

    public function wish_delete($id = 0)
    {
        $this->post_guard();
        $this->board();
        $this->back('community/meetup/wish', $this->meetup_model->delete_wish($id, $this->me()) ? 'ok' : 'err', $this->meetup_model->wish($id) === NULL ? '요청을 삭제했어요.' : '삭제할 수 없어요.');
    }

    // ------------------------------------------------------------ 키워드 알림
    public function alerts()
    {
        $this->require_login();
        $b = $this->board();
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->page_meta('모임 알림 설정');
        $this->render('meetup/alerts', array('b' => $b, 'alerts' => $this->meetup_model->alerts($this->me()), 'tags' => Board_model::member_tags($b),
            'sidos' => Meetup_model::sidos(), 'csrf' => $this->csrf_token(), 'max' => Meetup_model::ALERT_MAX) + $this->flash_data());
    }

    public function alert_add()
    {
        $this->post_guard();
        $b = $this->board();
        $back = 'community/meetup/alerts';
        $sido = in_array($this->input->post('sido'), Meetup_model::sidos(), TRUE) ? (string) $this->input->post('sido') : '';
        $tg = trim((string) $this->input->post('tag'));
        $tag = in_array($tg, Board_model::member_tags($b), TRUE) ? $tg : '';
        $kw = mb_substr($this->clean($this->input->post('keyword')), 0, 20);
        if (! mb_check_encoding($kw . $tg, 'UTF-8')) $kw = '';
        if ($sido === '' && $tag === '' && $kw === '') $this->back($back, 'err', '지역·종류·키워드 중 하나 이상을 정해 주세요.');
        if (count($this->meetup_model->alerts($this->me())) >= Meetup_model::ALERT_MAX) $this->back($back, 'err', '알림은 ' . Meetup_model::ALERT_MAX . '개까지 만들 수 있어요.');
        $this->meetup_model->add_alert($this->me(), $sido, $tag, $kw);
        $this->back($back, 'ok', '알림을 만들었어요. 조건에 맞는 새 모임이 올라오면 알림함으로 알려 드려요.');
    }

    public function alert_delete($id = 0)
    {
        $this->post_guard();
        $this->board();
        $this->meetup_model->delete_alert($id, $this->me());
        $this->back('community/meetup/alerts', 'ok', '알림을 삭제했어요.');
    }
}
