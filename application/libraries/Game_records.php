<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 회원 게임 기록: 키 검증(화이트리스트), 더 좋은 기록일 때만 저장, 마이페이지 표시용 가공.
 * 키 형식과 허용 범위는 config/game_records.php 참고.
 */
class Game_records
{
    const MAX_KEYS_PER_REQUEST = 60;

    private $CI;
    private $defs;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('game_records', TRUE);
        $this->defs = $this->CI->config->item('game_records', 'game_records');
    }

    /** 'sudoku.best.easy' -> array(def, param) 또는 NULL(허용하지 않는 키) */
    public function parse($key)
    {
        $key = (string) $key;
        if (strlen($key) > 60 || ! preg_match('/^([a-z0-9]+\.(?:best|wins))(?:\.([A-Za-z0-9_-]{1,12}))?$/', $key, $m)) return NULL;
        if (! isset($this->defs[$m[1]])) return NULL;
        $def = $this->defs[$m[1]];
        $param = isset($m[2]) ? $m[2] : '';
        if (! $this->param_ok($def['param'], $param)) return NULL;
        return array('def' => $def, 'param' => $param, 'prefix' => $m[1]);
    }

    private function param_ok($kind, $p)
    {
        switch ($kind) {
            case 'none':   return $p === '';
            case 'level':  return in_array($p, array('easy', 'medium', 'hard'), TRUE);
            case 'size':   return ctype_digit($p) && (int) $p >= 3 && (int) $p <= 8;
            case 'disks':  return ctype_digit($p) && (int) $p >= 3 && (int) $p <= 10;
            case 'range':  return in_array($p, array('100', '1000', '10000'), TRUE);
            case 'mode':   return in_array($p, array('ko', 'en'), TRUE);
            case 'target': return in_array($p, array('big', 'mid', 'small'), TRUE);
        }
        return FALSE;
    }

    /** 허용 범위 안의 정수인지 */
    public function value_ok($info, $v)
    {
        if (! is_int($v) && ! (is_float($v) && $v == floor($v))) return FALSE;
        $v = (int) $v;
        return $v >= $info['def']['limit'][0] && $v <= $info['def']['limit'][1];
    }

    /**
     * 여러 기록을 한 번에 저장. 더 좋은 기록일 때만 갱신합니다.
     * @param array $scores key => value
     * @return array array('saved' => 갱신된 개수, 'skipped' => 거부된 개수)
     */
    public function save_many($member_id, $scores)
    {
        $saved = 0; $skipped = 0; $n = 0; $now = date('Y-m-d H:i:s');
        foreach ($scores as $key => $val) {
            if (++$n > self::MAX_KEYS_PER_REQUEST) { $skipped++; continue; }
            $info = $this->parse($key);
            if ($info === NULL || ! $this->value_ok($info, $val)) { $skipped++; continue; }
            $better = $info['def']['dir'] === 'min' ? 'VALUES(`value`) < `value`' : 'VALUES(`value`) > `value`';
            $this->CI->db->query(
                "INSERT INTO game_scores (member_id, game_key, `value`, achieved_at, updated_at) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE achieved_at = IF($better, VALUES(achieved_at), achieved_at), `value` = IF($better, VALUES(`value`), `value`), updated_at = VALUES(updated_at)",
                array((int) $member_id, $key, (int) $val, $now, $now)
            );
            if ($this->CI->db->affected_rows() > 0) $saved++;
        }
        return array('saved' => $saved, 'skipped' => $skipped);
    }

    /** 이 게임 주소(예: puzzle/sudoku)의 기록 정의가 있는가 */
    public function has_url($url)
    {
        foreach ($this->defs as $d) if ($d['url'] === $url) return TRUE;
        return FALSE;
    }

    /** 회원이 저장해 둔 이 게임(주소)의 기록들: array(array(key, name, label, text, value)) — 공유 글 미리 쓰기용 */
    public function records_for_url($member_id, $url)
    {
        $out = array();
        foreach ($this->CI->db->order_by('game_key', 'ASC')->get_where('game_scores', array('member_id' => (int) $member_id))->result_array() as $r) {
            $info = $this->parse($r['game_key']);
            if ($info === NULL || $info['def']['url'] !== $url) continue;
            $label = $this->param_label($info['def']['param'], $info['param']);
            $out[] = array('key' => $r['game_key'], 'name' => $info['def']['name'], 'label' => $label !== '' ? $label : ($info['def']['type'] === 'wins' ? '누적' : '최고 기록'),
                'text' => $this->format_value($info['def']['unit'], $r['value']), 'type' => $info['def']['type'], 'url' => $info['def']['url']);
        }
        return $out;
    }

    /** 키 하나의 기록 한 건 (이 회원 것만). 없으면 NULL */
    public function record_of($member_id, $key)
    {
        $info = $this->parse($key);
        if ($info === NULL) return NULL;
        $r = $this->CI->db->get_where('game_scores', array('member_id' => (int) $member_id, 'game_key' => $key))->row_array();
        if (! $r) return NULL;
        $label = $this->param_label($info['def']['param'], $info['param']);
        return array('key' => $key, 'name' => $info['def']['name'], 'label' => $label !== '' ? $label : ($info['def']['type'] === 'wins' ? '누적' : '최고 기록'),
            'text' => $this->format_value($info['def']['unit'], $r['value']), 'type' => $info['def']['type'], 'url' => $info['def']['url'],
            'param_label' => $label, 'dir' => $info['def']['dir']);
    }

    // ------------------------------------------------------------ 표시용
    public function param_label($kind, $p)
    {
        $c = $this->CI->config;
        switch ($kind) {
            case 'level':  $a = $c->item('game_record_levels', 'game_records'); return isset($a[$p]) ? $a[$p] : $p;
            case 'target': $a = $c->item('game_record_targets', 'game_records'); return isset($a[$p]) ? $a[$p] : $p;
            case 'mode':   $a = $c->item('game_record_modes', 'game_records'); return isset($a[$p]) ? $a[$p] : $p;
            case 'size':   return $p . '×' . $p . ' 판';
            case 'disks':  return '원판 ' . $p . '개';
            case 'range':  return '1~' . number_format((int) $p);
        }
        return '';
    }

    public function format_value($unit, $v)
    {
        $v = (int) $v;
        switch ($unit) {
            case 'time':  return sprintf('%02d:%02d', intdiv($v, 60), $v % 60) . ($v >= 3600 ? ' (' . intdiv($v, 3600) . '시간 이상)' : '');
            case 'score': return number_format($v) . '점';
            case 'moves': return number_format($v) . '번 이동';
            case 'tries': return number_format($v) . '번 시도';
            case 'wins':  return number_format($v) . '승';
            case 'hits':  return number_format($v) . '개 명중';
            case 'cpm':   return number_format($v) . '타/분';
            case 'ms':    return number_format($v) . 'ms';
        }
        return (string) $v;
    }

    /** 마이페이지: 게임별로 묶은 기록 목록 [ {name,url,rows:[{label,text,date}]} ] 과 요약 */
    public function for_member($member_id)
    {
        $rows = $this->CI->db->order_by('updated_at', 'DESC')->get_where('game_scores', array('member_id' => (int) $member_id))->result_array();
        $order = array_keys($this->defs);
        $this->CI->config->load('games', TRUE);
        $catalog = (array) $this->CI->config->item('games', 'games');
        $groups = array();
        foreach ($rows as $r) {
            $info = $this->parse($r['game_key']);
            if ($info === NULL) continue; // 정의에서 빠진 옛 키는 숨김
            $d = $info['def'];
            if (! isset($groups[$info['prefix']])) $groups[$info['prefix']] = array('name' => $d['name'], 'url' => $d['url'], 'sort' => array_search($info['prefix'], $order), 'rows' => array(), 'updated' => $r['updated_at'],
                'icon' => isset($catalog[$d['url']]['icon']) ? $catalog[$d['url']]['icon'] : '🎮', 'tone' => isset($catalog[$d['url']]['tone']) ? $catalog[$d['url']]['tone'] : 'sky');
            $label = $this->param_label($d['param'], $info['param']);
            $groups[$info['prefix']]['rows'][] = array(
                'label' => $label !== '' ? $label : ($d['type'] === 'wins' ? '누적' : '최고 기록'),
                'text' => $this->format_value($d['unit'], $r['value']),
                'date' => substr($r['achieved_at'], 0, 10),
                'param' => $info['param'],
            );
        }
        uasort($groups, function ($a, $b) { return $a['sort'] <=> $b['sort']; });
        foreach ($groups as &$g) usort($g['rows'], function ($a, $b) { return strnatcmp($a['param'], $b['param']); });
        return array_values($groups);
    }
}
