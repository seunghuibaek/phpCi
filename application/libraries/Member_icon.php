<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 회원 프로필 아이콘
 *  - 회원이 올린 사진은 160x160 정사각형 WebP 로 만들어 '대기(pending)'로 저장합니다. 바로 보이지 않습니다.
 *  - 운영자가 허용하면 members.icon_path 에 들어가 글·댓글의 닉네임 앞에 나타납니다. 반려하면 파일을 지웁니다.
 *  - 대기 48시간이 지나도록 운영자가 허용·반려하지 않으면 자동 허용합니다 (auto_approve, 방문 중 10분에 한 번 확인).
 *  - 새 아이콘을 올리면 이전 대기 건은 취소되고 48시간이 새로 시작됩니다. 허용된 아이콘은 새 것이 허용될 때까지 그대로 보입니다.
 *  - 저장 위치: uploads/icons/{회원번호}/{무작위16자}.webp
 */
class Member_icon
{
    const SIZE = 160;
    const AUTO_HOURS = 48;
    const MAX_BYTES = 5242880;       // 원본 5MB
    const MAX_PIXELS = 25000000;     // 2천5백만 화소
    const DAILY_LIMIT = 5;           // 하루 신청 횟수
    const CHECK_EVERY = 600;         // 자동 허용 확인 간격(초)

    private $CI;
    private $last_error = '';

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public function error() { return $this->last_error; }

    private function fail($msg)
    {
        $this->last_error = $msg;
        return FALSE;
    }

    /** 이 기능에 필요한 테이블·칼럼이 있는지 (마이그레이션 전 서버에서 화면이 깨지지 않게) */
    public function ready()
    {
        static $ok = NULL;
        if ($ok === NULL) $ok = $this->CI->db->table_exists('member_icons') && $this->CI->db->field_exists('icon_path', 'members');
        return $ok;
    }

    public function available()
    {
        return extension_loaded('gd') && function_exists('imagewebp') && function_exists('imagecreatetruecolor');
    }

    // ------------------------------------------------------------ 회원: 올리기·취소
    /**
     * 업로드한 사진을 아이콘으로 신청
     * @return bool  실패하면 error() 로 사유
     */
    public function submit($member_id, $tmp_file)
    {
        $this->last_error = '';
        $id = (int) $member_id;
        if (! $this->ready()) return $this->fail('아이콘 기능을 아직 쓸 수 없어요. 운영자에게 알려 주세요.');
        if (! $this->available()) return $this->fail('이 서버는 사진 변환을 지원하지 않아 올릴 수 없어요.');
        if (! is_file($tmp_file)) return $this->fail('파일을 받지 못했습니다.');
        $size = filesize($tmp_file);
        if ($size <= 0) return $this->fail('빈 파일입니다.');
        if ($size > self::MAX_BYTES) return $this->fail('아이콘 사진은 5MB 이하여야 해요.');

        $recent = (int) $this->CI->db->where('member_id', $id)->where('created_at >=', date('Y-m-d H:i:s', time() - 86400))->count_all_results('member_icons');
        if ($recent >= self::DAILY_LIMIT) return $this->fail('아이콘은 하루에 ' . self::DAILY_LIMIT . '번까지만 신청할 수 있어요. 내일 다시 시도해 주세요.');

        // 확장자·클라이언트가 보낸 형식은 믿지 않고 파일 내용으로 판별
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp_file);
        $loaders = array('image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/gif' => 'imagecreatefromgif', 'image/webp' => 'imagecreatefromwebp');
        if (! isset($loaders[$mime])) return $this->fail('JPG, PNG, GIF, WEBP 사진만 올릴 수 있어요.');
        if (! function_exists($loaders[$mime])) return $this->fail('이 서버는 이 형식의 사진을 지원하지 않아요.');
        $info = @getimagesize($tmp_file);
        if (! $info || empty($info[0]) || empty($info[1])) return $this->fail('사진을 읽을 수 없어요. 손상된 파일일 수 있습니다.');
        $w = (int) $info[0]; $h = (int) $info[1];
        if ($w < 32 || $h < 32) return $this->fail('사진이 너무 작아요. 가로·세로 32px 이상으로 올려 주세요.');
        if ($w * $h > self::MAX_PIXELS) return $this->fail('사진 해상도가 너무 커요. 크기를 줄여서 올려 주세요.');

        $im = @$loaders[$mime]($tmp_file);   // 움직이는 GIF 는 첫 장면만 사용
        if (! $im) return $this->fail('사진을 읽을 수 없어요. 손상된 파일일 수 있습니다.');

        // 가운데를 정사각형으로 잘라 160px 로
        $side = min($w, $h);
        $sx = (int) (($w - $side) / 2); $sy = (int) (($h - $side) / 2);
        $out = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($out, FALSE);
        imagesavealpha($out, TRUE);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $im, 0, 0, $sx, $sy, self::SIZE, self::SIZE, $side, $side);
        imagedestroy($im);

        $rel = 'uploads/icons/' . $id . '/' . bin2hex(random_bytes(8)) . '.webp';
        $dir = FCPATH . dirname($rel);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, TRUE)) { imagedestroy($out); return $this->fail('uploads 폴더에 쓸 수 없습니다. 운영자에게 알려 주세요.'); }
        $ok = @imagewebp($out, FCPATH . $rel, 85);
        imagedestroy($out);
        if (! $ok) return $this->fail('저장에 실패했습니다.');

        // 이전 대기 건은 취소 (새로 48시간 시작)
        foreach ($this->CI->db->get_where('member_icons', array('member_id' => $id, 'status' => 'pending'))->result_array() as $old) {
            $this->delete_file($old['path']);
            $this->CI->db->update('member_icons', array('status' => 'withdrawn', 'decided_at' => date('Y-m-d H:i:s')), array('id' => (int) $old['id']));
        }
        $this->CI->db->insert('member_icons', array('member_id' => $id, 'path' => $rel, 'status' => 'pending', 'created_at' => date('Y-m-d H:i:s')));
        return TRUE;
    }

    /** 본인이 대기 중인 신청을 취소 */
    public function cancel_pending($member_id)
    {
        if (! $this->ready()) return;
        foreach ($this->CI->db->get_where('member_icons', array('member_id' => (int) $member_id, 'status' => 'pending'))->result_array() as $old) {
            $this->delete_file($old['path']);
            $this->CI->db->update('member_icons', array('status' => 'withdrawn', 'decided_at' => date('Y-m-d H:i:s')), array('id' => (int) $old['id']));
        }
    }

    /** 지금 쓰는(허용된) 아이콘 내리기. 본인과 운영자 모두 사용 */
    public function revoke($member_id)
    {
        if (! $this->ready()) return;
        $id = (int) $member_id;
        foreach ($this->CI->db->get_where('member_icons', array('member_id' => $id, 'status' => 'approved'))->result_array() as $old) {
            $this->delete_file($old['path']);
            $this->CI->db->update('member_icons', array('status' => 'replaced', 'decided_at' => date('Y-m-d H:i:s')), array('id' => (int) $old['id']));
        }
        $this->CI->db->update('members', array('icon_path' => NULL), array('id' => $id));
    }

    // ------------------------------------------------------------ 운영자: 허용·반려
    /** 대기 건 허용. 이전에 쓰던 아이콘은 교체. @return bool */
    public function approve($icon_id, $by = 'admin')
    {
        $row = $this->CI->db->get_where('member_icons', array('id' => (int) $icon_id, 'status' => 'pending'))->row_array();
        if (! $row) return FALSE;
        $m = $this->CI->db->select('id, status')->get_where('members', array('id' => (int) $row['member_id']))->row_array();
        if (! $m || $m['status'] !== 'active' || ! is_file(FCPATH . $row['path'])) {
            $this->reject($icon_id, '회원 상태 또는 파일 문제', $by);
            return FALSE;
        }
        foreach ($this->CI->db->get_where('member_icons', array('member_id' => (int) $row['member_id'], 'status' => 'approved'))->result_array() as $old) {
            $this->delete_file($old['path']);
            $this->CI->db->update('member_icons', array('status' => 'replaced', 'decided_at' => date('Y-m-d H:i:s')), array('id' => (int) $old['id']));
        }
        $this->CI->db->update('member_icons', array('status' => 'approved', 'decided_by' => $by, 'decided_at' => date('Y-m-d H:i:s')), array('id' => (int) $icon_id));
        $this->CI->db->update('members', array('icon_path' => $row['path']), array('id' => (int) $row['member_id']));
        return TRUE;
    }

    /** 대기 건 반려: 파일은 바로 지움. 반려된 건은 자동 허용되지 않음 */
    public function reject($icon_id, $reason = '', $by = 'admin')
    {
        $row = $this->CI->db->get_where('member_icons', array('id' => (int) $icon_id, 'status' => 'pending'))->row_array();
        if (! $row) return FALSE;
        $this->delete_file($row['path']);
        $this->CI->db->update('member_icons', array('status' => 'rejected', 'reason' => mb_substr(trim((string) $reason), 0, 100) ?: NULL, 'decided_by' => $by, 'decided_at' => date('Y-m-d H:i:s')), array('id' => (int) $icon_id));
        return TRUE;
    }

    /** 대기 48시간이 지난 건을 자동 허용 (10분에 한 번만 확인). @return int 허용한 개수 */
    public function auto_approve($force = FALSE)
    {
        $this->CI->load->library('settings');
        $last = (int) $this->CI->settings->get('icon_auto_checked_at', '0');
        if (! $force && time() - $last < self::CHECK_EVERY) return 0;
        if (! $this->ready()) return 0;
        $this->CI->settings->set('icon_auto_checked_at', (string) time());
        $due = $this->CI->db->select('id')->where('status', 'pending')->where('created_at <=', date('Y-m-d H:i:s', time() - self::AUTO_HOURS * 3600))
            ->order_by('id', 'ASC')->limit(200)->get('member_icons')->result_array();
        $n = 0;
        foreach ($due as $r) if ($this->approve((int) $r['id'], 'auto')) $n++;
        return $n;
    }

    /** 자동 허용까지 남은 시간(초). 이미 지났으면 0 */
    public static function seconds_left($created_at)
    {
        return max(0, strtotime($created_at) + self::AUTO_HOURS * 3600 - time());
    }

    // ------------------------------------------------------------ 조회
    /** 이 회원의 가장 최근 신청 (없으면 NULL) */
    public function latest($member_id)
    {
        if (! $this->ready()) return NULL;
        return $this->CI->db->order_by('id', 'DESC')->limit(1)->get_where('member_icons', array('member_id' => (int) $member_id, 'status !=' => 'withdrawn'))->row_array() ?: NULL;
    }

    public function pending_of($member_id)
    {
        if (! $this->ready()) return NULL;
        return $this->CI->db->order_by('id', 'DESC')->limit(1)->get_where('member_icons', array('member_id' => (int) $member_id, 'status' => 'pending'))->row_array() ?: NULL;
    }

    /** 운영자 목록용 개수 */
    public function counts()
    {
        $c = array('pending' => 0, 'approved' => 0, 'rejected' => 0);
        if (! $this->ready()) return $c;
        foreach ($this->CI->db->query("SELECT status, COUNT(*) n FROM member_icons WHERE status IN ('pending','approved','rejected') GROUP BY status")->result_array() as $r) $c[$r['status']] = (int) $r['n'];
        return $c;
    }

    // ------------------------------------------------------------ 탈퇴·정리
    /** 회원 탈퇴: 이 회원의 아이콘 파일·기록을 모두 지움 */
    public function purge_member($member_id)
    {
        if (! $this->ready()) return;
        $id = (int) $member_id;
        foreach ($this->CI->db->select('path')->get_where('member_icons', array('member_id' => $id))->result_array() as $r) $this->delete_file($r['path']);
        $this->CI->db->delete('member_icons', array('member_id' => $id));
        $this->CI->db->update('members', array('icon_path' => NULL), array('id' => $id));
        @rmdir(FCPATH . 'uploads/icons/' . $id);
    }

    private function delete_file($rel)
    {
        $rel = (string) $rel;
        if (strpos($rel, 'uploads/icons/') !== 0 || strpos($rel, '..') !== FALSE) return;   // 이 기능이 만든 경로만 지움
        $f = FCPATH . $rel;
        if (is_file($f)) @unlink($f);
    }
}
