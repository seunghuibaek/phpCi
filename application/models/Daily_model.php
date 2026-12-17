<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 데일리 체크리스트·연속 기록 (member_daily, sql/migrate_daily.sql)
 *  - 출석(visit)  : 로그인한 채 사이트를 열면 (Public_Controller, 세션당 하루 한 번)
 *  - 운세(fortune): 오늘의 운세·사주 화면을 열면 (Today, Saju)
 *  - 게임(play)   : 놀이터 게임·테스트 화면에서 처음 조작하면 (assets/js/play/util.js → POST /record/daily)
 *  - 데일리 퀴즈  : 오늘 문제를 끝내면 (assets/js/games/daily-core.js → POST /record/daily)
 *  - 오늘이야기   : 오늘 쓴 이야기가 있으면 (diaries 를 바로 셈, 따로 저장 안 함)
 * 날짜는 서버 시간(한국 시간) 기준. 400일 지난 줄은 Updater::purge_old_data 가 지움.
 */
class Daily_model extends CI_Model
{
    const KEEP_DAYS = 400;

    private $ready = NULL;

    public function ready()
    {
        if ($this->ready === NULL) $this->ready = $this->db->table_exists('member_daily');
        return $this->ready;
    }

    /** 오늘 기록. $what: visit | fortune | play | quiz ($slug: 데일리 퀴즈 슬러그, 예: wordle) */
    public function mark($member_id, $what, $slug = '')
    {
        if (! $this->ready() || (int) $member_id < 1) return;
        $f = $what === 'fortune' ? 1 : 0;
        $p = $what === 'play' ? 1 : 0;
        $q = $what === 'quiz' ? (string) $slug : '';
        $this->db->query('INSERT INTO member_daily (member_id, day, fortune, played, quizzes, first_at) VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE fortune = GREATEST(fortune, VALUES(fortune)), played = GREATEST(played, VALUES(played)),
            quizzes = IF(VALUES(quizzes) = \'\' OR FIND_IN_SET(VALUES(quizzes), quizzes), quizzes, CONCAT_WS(\',\', NULLIF(quizzes, \'\'), VALUES(quizzes)))',
            array((int) $member_id, date('Y-m-d'), $f, $p, $q, date('Y-m-d H:i:s')));
    }

    /** $days(날짜 => TRUE) 에서 오늘(오늘 기록이 아직 없으면 어제)부터 거꾸로 이어진 날 수 */
    private static function streak($days, $today)
    {
        $d = isset($days[$today]) ? $today : date('Y-m-d', strtotime($today . ' -1 day'));
        $n = 0;
        while (isset($days[$d])) { $n++; $d = date('Y-m-d', strtotime($d . ' -1 day')); }
        return $n;
    }

    /** 가장 길게 이어진 날 수 */
    private static function best($days)
    {
        $list = array_keys($days);
        sort($list);
        $best = 0; $run = 0; $prev = NULL;
        foreach ($list as $d) {
            $run = ($prev !== NULL && date('Y-m-d', strtotime($prev . ' +1 day')) === $d) ? $run + 1 : 1;
            $best = max($best, $run);
            $prev = $d;
        }
        return $best;
    }

    /**
     * 마이페이지·홈의 오늘의 체크리스트. 테이블이 없으면 NULL.
     * 반환: items(key, icon, label, done, url, detail), done, total, combo, visit_streak, visit_best, quiz_streak, quiz_best, quiz_games(title, icon, url, done), recent(최근 14일: date, label, visit, quiz)
     */
    public function summary($member_id)
    {
        if (! $this->ready()) return NULL;
        $mid = (int) $member_id;
        $today = date('Y-m-d');
        $rows = $this->db->select('day, fortune, played, quizzes')->where('member_id', $mid)
            ->where('day >=', date('Y-m-d', strtotime('-' . self::KEEP_DAYS . ' days')))->get('member_daily')->result_array();
        $visit = array(); $quiz = array(); $by = array();
        foreach ($rows as $r) {
            $visit[$r['day']] = TRUE;
            if ($r['quizzes'] !== '') $quiz[$r['day']] = TRUE;
            $by[$r['day']] = $r;
        }
        $t = isset($by[$today]) ? $by[$today] : array('fortune' => 0, 'played' => 0, 'quizzes' => '');
        $solved = array_filter(explode(',', (string) $t['quizzes']));

        // 데일리 퀴즈 목록 (config/games.php 의 daily 분류)
        $qgames = array(); $next = '';
        foreach (games_all() as $g) {
            if ($g['group_key'] !== 'daily') continue;
            $short = substr($g['slug'], strpos($g['slug'], '/') + 1);
            $done = in_array($short, $solved, TRUE);
            $qgames[] = array('title' => $g['title'], 'icon' => $g['icon'], 'url' => site_url($g['slug']), 'done' => $done);
            if (! $done && $next === '') $next = $g['slug'];
        }
        $nq = count(array_filter($qgames, function ($g) { return $g['done']; }));

        $items = array(
            array('key' => 'visit', 'icon' => '📅', 'label' => '출석 체크', 'done' => TRUE, 'url' => site_url('mypage') . '#daily', 'detail' => ''),
            array('key' => 'fortune', 'icon' => '🔮', 'label' => '오늘의 운세 보기', 'done' => (int) $t['fortune'] === 1, 'url' => site_url('today'), 'detail' => ''),
            array('key' => 'quiz', 'icon' => '🧩', 'label' => '데일리 퀴즈 풀기', 'done' => $nq > 0, 'url' => site_url($next !== '' ? $next : 'daily'), 'detail' => $nq . '/' . count($qgames)),
            array('key' => 'play', 'icon' => '🎮', 'label' => '미니게임 한 판', 'done' => (int) $t['played'] === 1, 'url' => site_url('play'), 'detail' => ''),
        );
        // 오늘이야기: 게시판이 켜져 있을 때만 (오늘 쓴 이야기가 있으면 완료)
        $this->load->model('board_model');
        if ($this->db->table_exists('diaries') && (! $this->board_model->ready() || $this->board_model->board('diary'))) {
            $wrote = $this->db->where('member_id', $mid)->where('created_at >=', $today . ' 00:00:00')->count_all_results('diaries') > 0;
            $items[] = array('key' => 'diary', 'icon' => '📝', 'label' => '오늘이야기 남기기', 'done' => $wrote, 'url' => site_url($wrote ? 'diary/mine' : 'diary/write'), 'detail' => '');
        }
        $done = count(array_filter($items, function ($it) { return $it['done']; }));

        $recent = array();
        for ($i = 13; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $recent[] = array('date' => $d, 'label' => (int) substr($d, 5, 2) . '/' . (int) substr($d, 8, 2), 'visit' => isset($visit[$d]), 'quiz' => isset($quiz[$d]));
        }
        return array(
            'items' => $items, 'done' => $done, 'total' => count($items), 'combo' => $done === count($items),
            'visit_streak' => self::streak($visit, $today), 'visit_best' => self::best($visit),
            'quiz_streak' => self::streak($quiz, $today), 'quiz_best' => self::best($quiz),
            'quiz_games' => $qgames, 'recent' => $recent,
        );
    }

    public function delete_by_member($member_id)
    {
        if ($this->ready()) $this->db->delete('member_daily', array('member_id' => (int) $member_id));
    }

    /** 보관 기간이 지난 줄 정리 (Updater::purge_old_data) */
    public function purge_old()
    {
        if ($this->ready()) $this->db->delete('member_daily', array('day <' => date('Y-m-d', strtotime('-' . self::KEEP_DAYS . ' days'))));
    }
}
