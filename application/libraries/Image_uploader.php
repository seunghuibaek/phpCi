<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 이야기 사진 처리: 형식 검증 -> (스마트폰 회전 보정) -> 가로 1200px 이하로 축소 -> WebP(품질 80) 저장
 * - 움직이는 GIF 는 변환하면 움직임이 사라지므로 원본 그대로 저장합니다(용량 제한 있음).
 * - 사진을 메모리에 펼치기 전에 가로·세로·픽셀 수를 먼저 보고, 서버 메모리를 넘을 만한 크기는 거부합니다.
 * - 저장 위치: uploads/diary/{회원번호}/{YYYYMM}/{무작위16자}.webp  (파일명은 항상 서버가 새로 만듦)
 */
class Image_uploader
{
    const MAX_WIDTH = 1200;       // 이 폭을 넘으면 줄임
    const WEBP_QUALITY = 80;
    const MAX_INPUT_BYTES = 15728640;   // 원본 15MB
    const MAX_PIXELS = 40000000;        // 4천만 화소 (예: 8000x5000)
    const MAX_GIF_BYTES = 3145728;      // 움직이는 GIF 3MB

    private $last_error = '';

    public function error() { return $this->last_error; }

    private function fail($msg)
    {
        $this->last_error = $msg;
        return FALSE;
    }

    private function mem_limit_bytes()
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '' || $v === '-1') return PHP_INT_MAX;
        $n = (float) $v;
        switch (strtolower(substr($v, -1))) {
            case 'g': $n *= 1024;
            case 'm': $n *= 1024;
            case 'k': $n *= 1024;
        }
        return (int) $n;
    }

    /** 변환 기능이 있는 서버인지 */
    public function available()
    {
        return extension_loaded('gd') && function_exists('imagewebp') && function_exists('imagescale');
    }

    private function is_animated_gif($file)
    {
        // 프레임마다 "그래픽 제어 확장(21 F9 04 ..) 뒤에 이미지 디스크립터(2C)"가 한 번씩 나옴 -> 2번 이상이면 움직이는 GIF
        // (GIF 는 최대 15MB 까지만 여기에 도달하므로 통째로 읽어도 안전)
        $data = @file_get_contents($file);
        if ($data === FALSE) return FALSE;
        return preg_match_all('#\x21\xF9\x04.{4}\x00\x2C#s', $data) > 1;
    }

    /**
     * @param string $tmp_file 업로드된 임시 파일 경로
     * @param int    $member_id
     * @return array|FALSE  array('path' => 'uploads/diary/..', 'width' =>, 'height' =>, 'bytes' =>)  실패 시 FALSE (error() 로 사유)
     */
    public function process($tmp_file, $member_id)
    {
        $this->last_error = '';
        if (! is_file($tmp_file)) return $this->fail('파일을 받지 못했습니다.');
        $size = filesize($tmp_file);
        if ($size <= 0) return $this->fail('빈 파일입니다.');
        if ($size > self::MAX_INPUT_BYTES) return $this->fail('사진 한 장은 15MB 이하여야 합니다.');

        // 확장자·클라이언트가 보낸 형식은 믿지 않고 파일 내용으로 판별
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $fi->file($tmp_file);
        $types = array('image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp');
        if (! isset($types[$mime])) return $this->fail('JPG, PNG, GIF, WEBP 사진만 올릴 수 있어요.');
        $kind = $types[$mime];

        $info = @getimagesize($tmp_file);
        if (! $info || empty($info[0]) || empty($info[1])) return $this->fail('사진을 읽을 수 없어요. 손상된 파일일 수 있습니다.');
        $w = (int) $info[0]; $h = (int) $info[1];
        if ($w * $h > self::MAX_PIXELS) return $this->fail('사진 해상도가 너무 커요. (최대 약 4천만 화소) 크기를 줄여서 올려 주세요.');

        $dir = FCPATH . 'uploads/diary/' . (int) $member_id . '/' . date('Ym');
        if (! is_dir($dir) && ! @mkdir($dir, 0755, TRUE)) return $this->fail('uploads 폴더에 쓸 수 없습니다. 운영자에게 알려 주세요.');
        $base = bin2hex(random_bytes(8));

        // 움직이는 GIF: 그대로 저장
        if ($kind === 'gif' && $this->is_animated_gif($tmp_file)) {
            if ($size > self::MAX_GIF_BYTES) return $this->fail('움직이는 GIF 는 3MB 이하만 올릴 수 있어요.');
            if ($w > 2000 || $h > 2000) return $this->fail('움직이는 GIF 는 가로·세로 2000px 이하만 올릴 수 있어요.');
            $dest = $dir . '/' . $base . '.gif';
            if (! @copy($tmp_file, $dest)) return $this->fail('저장에 실패했습니다.');
            return array('path' => 'uploads/diary/' . (int) $member_id . '/' . date('Ym') . '/' . $base . '.gif', 'width' => $w, 'height' => $h, 'bytes' => filesize($dest));
        }

        if (! $this->available()) return $this->fail('이 서버는 사진 변환을 지원하지 않아 올릴 수 없어요.');

        // 메모리 사전 점검: 원본(w*h*4) + 축소본 + 여유. 서버 측정값(약 16바이트/화소)에 맞춘 보수적 추정
        $need = (int) ($w * $h * 12) + 8 * 1048576;
        if ($need > $this->mem_limit_bytes() - memory_get_usage(TRUE)) return $this->fail('사진 해상도가 너무 커서 처리할 수 없어요. 크기를 줄여서 올려 주세요.');

        $loaders = array('jpeg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'gif' => 'imagecreatefromgif', 'webp' => 'imagecreatefromwebp');
        if (! function_exists($loaders[$kind])) return $this->fail('이 서버는 ' . strtoupper($kind) . ' 사진을 지원하지 않아요.');
        $im = @$loaders[$kind]($tmp_file);
        if (! $im) return $this->fail('사진을 읽을 수 없어요. 손상된 파일일 수 있습니다.');

        // 스마트폰 사진 회전 보정 (EXIF Orientation)
        if ($kind === 'jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp_file);
            $o = is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
            $rot = array(3 => 180, 6 => -90, 8 => 90);
            if (isset($rot[$o]) && function_exists('imagerotate')) {
                $r = imagerotate($im, $rot[$o], 0);
                if ($r) { imagedestroy($im); $im = $r; }
            }
        }
        if (! imageistruecolor($im)) imagepalettetotruecolor($im);
        imagealphablending($im, FALSE);
        imagesavealpha($im, TRUE);

        // 가로 1200px 초과 시 축소 (세로는 비율대로)
        $cw = imagesx($im); $ch = imagesy($im);
        if ($cw > self::MAX_WIDTH) {
            $small = imagescale($im, self::MAX_WIDTH, -1, IMG_BICUBIC);
            if (! $small) { imagedestroy($im); return $this->fail('사진 축소에 실패했습니다.'); }
            imagedestroy($im);
            $im = $small;
            imagealphablending($im, FALSE);
            imagesavealpha($im, TRUE);
            $cw = imagesx($im); $ch = imagesy($im);
        }

        $dest = $dir . '/' . $base . '.webp';
        $ok = @imagewebp($im, $dest, self::WEBP_QUALITY);
        imagedestroy($im);
        if (! $ok || ! is_file($dest) || filesize($dest) < 12) { @unlink($dest); return $this->fail('WebP 변환에 실패했습니다.'); }
        return array('path' => 'uploads/diary/' . (int) $member_id . '/' . date('Ym') . '/' . $base . '.webp', 'width' => $cw, 'height' => $ch, 'bytes' => filesize($dest));
    }

    /** 저장된 사진 파일 삭제 (경로 형식을 다시 확인해 uploads/diary 밖은 건드리지 않음) */
    public function delete($rel_path)
    {
        if (! preg_match('#^uploads/diary/\d+/\d{6}/[a-f0-9]{16}\.(webp|gif)$#', (string) $rel_path)) return FALSE;
        $f = FCPATH . $rel_path;
        return is_file($f) ? @unlink($f) : TRUE;
    }
}
