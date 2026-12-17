<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 공유 미리보기용 축제 사진을 우리 서버에 복사해 두기 (uploads/og/festival/{contentid}.jpg|png)
 *
 * 카카오톡 공유는 og:image 주소의 사진을 카카오 서버가 직접 받아 가는데, TourAPI 사진 서버(tong.visitkorea.or.kr)는
 * HEAD 요청을 405 로 거절하고 Content-Type 을 비표준 "image/jpg" 로 보내 미리보기에서 사진이 빠지는 일이 있습니다.
 * 그래서 사진을 우리 도메인의 정적 파일로 내보냅니다(Apache 가 HEAD·image/jpeg 를 정상 처리).
 *
 *   - 원본 바이트를 그대로 저장합니다(자르기·압축 없음): 공공누리 3유형(변경금지) 조건을 지키기 위함. 1·3유형 사진만 대상(place_image 와 같은 기준).
 *   - prefetch(): 축제 갱신(Tour_api::run) 때 진행·예정 축제 사진을 미리 받아 둠. purge(): 오래된 파일 정리.
 *   - url($p): 저장된 파일이 있으면 우리 주소, 없으면 원래 주소(그래도 동작은 함).
 */
class Og_image_cache
{
    const DIR = 'uploads/og/festival/';
    const MAX_BYTES = 5242880;   // 5MB 넘는 사진은 받지 않음 (카카오 권장 한도)

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('http_client');
    }

    private static function id($p) { return preg_replace('/[^0-9A-Za-z_-]/', '', (string) $p['contentid']); }

    /** 저장된 파일 경로 (없으면 NULL) */
    public function local($p)
    {
        $id = self::id($p);
        if ($id === '') return NULL;
        foreach (array('jpg', 'png') as $ext) if (is_file(FCPATH . self::DIR . $id . '.' . $ext)) return self::DIR . $id . '.' . $ext;
        return NULL;
    }

    /** og:image 로 쓸 주소: 우리 서버 복사본 → 없으면 원래 주소 → 사진이 없으면 '' */
    public function url($p)
    {
        $remote = place_image($p);
        if ($remote === '') return '';
        $f = $this->local($p);
        return $f !== NULL ? base_url($f) . '?v=' . filemtime(FCPATH . $f) : $remote;
    }

    /**
     * 페이지에서 호출: 아직 복사본이 없으면 한 번 받아 둠(짧은 제한 시간). 실패하면 하루 동안 다시 시도하지 않음(.fail 표시).
     * 카카오가 처음 페이지를 읽으러 올 때부터 우리 주소의 사진을 쓰게 하려는 것.
     */
    public function ensure($p)
    {
        if (place_image($p) === '' || $this->local($p) !== NULL) return;
        $fail = FCPATH . self::DIR . self::id($p) . '.fail';
        if (is_file($fail) && filemtime($fail) > time() - 86400) return;
        if ($this->fetch($p, 6)) { @file_put_contents(FCPATH . self::DIR . self::id($p) . '.src', place_image($p)); @unlink($fail); }
        elseif (is_dir(FCPATH . self::DIR) || @mkdir(FCPATH . self::DIR, 0755, TRUE)) @touch($fail);
    }

    /** 사진 하나 받기. 성공하면 TRUE */
    public function fetch($p, $timeout = 15)
    {
        $remote = place_image($p);
        $id = self::id($p);
        if ($remote === '' || $id === '') return FALSE;
        try {
            list($code, $body) = $this->CI->http_client->get($remote, array(), $timeout, array('accept' => 'image/*'));
        } catch (Exception $e) { return FALSE; }
        if ($code !== 200 || $body === '' || strlen($body) > self::MAX_BYTES) return FALSE;
        $info = @getimagesizefromstring($body);
        if (! $info || ! in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG), TRUE) || $info[0] < 200 || $info[1] < 200) return FALSE;
        $dir = FCPATH . self::DIR;
        if (! is_dir($dir) && ! @mkdir($dir, 0755, TRUE)) return FALSE;
        $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        foreach (array('jpg', 'png') as $old) if ($old !== $ext) @unlink($dir . $id . '.' . $old);
        $tmp = $dir . $id . '.tmp';
        if (@file_put_contents($tmp, $body) === FALSE) return FALSE;
        return @rename($tmp, $dir . $id . '.' . $ext);
    }

    /**
     * 진행·예정 축제 중 사진이 아직 없거나 원본 주소가 바뀐 것을 최대 $limit 장 받음.
     * 원본 주소가 바뀌었는지는 파일과 함께 남긴 .src 메모로 확인.
     */
    public function prefetch($limit = 60)
    {
        $this->CI->load->model('place_model');
        $n = 0; $fail = 0; $t0 = microtime(TRUE);
        foreach ($this->CI->place_model->live_festivals() as $p) {
            if ($n + $fail >= $limit || microtime(TRUE) - $t0 > 40) break;   // 호스팅 실행 시간 제한 안에서 끝나도록 (남은 건 다음 갱신 때)
            $remote = place_image($p);
            if ($remote === '') continue;
            $memo = FCPATH . self::DIR . self::id($p) . '.src';
            $have = $this->local($p);
            if ($have !== NULL && is_file($memo) && trim((string) @file_get_contents($memo)) === $remote) {
                @touch(FCPATH . $have); @touch($memo);   // 아직 진행 중인 축제의 사진은 정리(purge) 대상에서 빠지도록 날짜만 갱신
                continue;
            }
            if ($this->fetch($p)) { @file_put_contents($memo, $remote); $n++; } else $fail++;
            usleep(100000);
        }
        return array($n, $fail);
    }

    /** $days 일 넘게 갱신되지 않은 사진 정리 (끝난 축제는 prefetch 대상에서 빠지므로 자연히 오래됨) */
    public function purge($days = 120)
    {
        $dir = FCPATH . self::DIR;
        if (! is_dir($dir)) return 0;
        $n = 0; $limit = time() - $days * 86400;
        foreach (glob($dir . '*') ?: array() as $f) {
            if (preg_match('/\.(jpg|png|src|tmp|fail)$/', $f) && filemtime($f) < $limit && @unlink($f)) $n++;
        }
        return $n;
    }
}
