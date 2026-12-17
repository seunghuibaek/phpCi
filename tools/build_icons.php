<?php
/**
 * 사이트 아이콘 만들기 (시안 C "말풍선 속 해돋이") → assets/
 *
 *   php tools/build_icons.php
 *
 * 같은 도형 정의로 SVG 와 PNG·ICO 를 함께 만듭니다(512 단위 좌표).
 *   - FULL : 시안 원본 비율. 큰 크기(홈 화면·앱 아이콘 180/192/512)용
 *   - SMALL: 32px 이하에서도 또렷하도록 말풍선을 키우고 햇살·지평선을 두껍게 한 보정판. 파비콘 32·48, 헤더 로고용
 *   - TINY : 16px 전용. 햇살은 뭉개져 보여서 빼고 해와 지평선만 크게
 * 만드는 파일: icon.svg(파비콘, SMALL), icon-full.svg, favicon.ico(16·32·48), favicon-32.png, logo.png(128, SMALL),
 *            apple-touch-icon.png(180, 모서리 없음: iOS 가 직접 둥글게 깎음), icon-192.png, icon-512.png,
 *            icon-maskable-512.png(안드로이드 앱 아이콘)
 * 로고를 바꾸면 공유 이미지에도 들어가므로 php tools/build_og_images.php 도 다시 실행하세요.
 */
if (PHP_SAPI !== 'cli') exit;
$OUT = dirname(__DIR__) . '/assets';

const C_BG = '#F2684B', C_BUBBLE = '#FFF8EE', C_SUN = '#F7B73C', C_INK = '#1F2B45';

$FULL = array(
    'bubble' => array(92, 122, 422, 356, 36),          // x1, y1, x2, y2, 모서리
    'tail' => array(array(180, 348), array(180, 414), array(248, 348)),
    'sun' => array(256, 287, 64),                       // 중심 x, y(=지평선), 반지름
    'line' => array(144, 368, 287, 17),                 // x1, x2, y, 두께
    'rays' => array(100, 128, 17),                      // 안쪽·바깥쪽 반지름, 두께 (90°, 55°, 125°)
);
$TINY = array(
    'bubble' => array(44, 64, 468, 392, 64),
    'tail' => array(array(124, 384), array(124, 474), array(240, 384)),
    'sun' => array(256, 304, 112),
    'line' => array(96, 416, 304, 48),
    'rays' => NULL,
);
$SMALL = array(
    'bubble' => array(60, 84, 452, 380, 52),
    'tail' => array(array(140, 372), array(140, 456), array(236, 372)),
    'sun' => array(256, 300, 86),
    'line' => array(112, 400, 300, 34),
    'rays' => array(122, 166, 34),
);

function rays($g)
{
    if (empty($g['rays'])) return array();
    list($cx, $cy) = $g['sun']; list($r1, $r2) = $g['rays'];
    $out = array();
    foreach (array(90, 55, 125) as $deg) {
        $a = deg2rad($deg);
        $out[] = array($cx + cos($a) * $r1, $cy - sin($a) * $r1, $cx + cos($a) * $r2, $cy - sin($a) * $r2);
    }
    return $out;
}

// ---------------------------------------------------------------- SVG

function svg($g, $rounded = TRUE)
{
    $f = function ($n) { return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'); };
    list($x1, $y1, $x2, $y2, $br) = $g['bubble'];
    list($cx, $cy, $sr) = $g['sun'];
    list($lx1, $lx2, $ly, $lw) = $g['line'];
    $t = $g['tail'];
    $s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">'
        . '<rect width="512" height="512"' . ($rounded ? ' rx="112"' : '') . ' fill="' . C_BG . '"/>'
        . '<rect x="' . $x1 . '" y="' . $y1 . '" width="' . ($x2 - $x1) . '" height="' . ($y2 - $y1) . '" rx="' . $br . '" fill="' . C_BUBBLE . '"/>'
        . '<path d="M' . $t[0][0] . ' ' . $t[0][1] . 'L' . $t[1][0] . ' ' . $t[1][1] . 'L' . $t[2][0] . ' ' . $t[2][1] . 'Z" fill="' . C_BUBBLE . '"/>'
        . '<path d="M' . ($cx - $sr) . ' ' . $cy . 'A' . $sr . ' ' . $sr . ' 0 0 1 ' . ($cx + $sr) . ' ' . $cy . 'Z" fill="' . C_SUN . '"/>'
        . '<g stroke="' . C_INK . '" stroke-linecap="round" fill="none">'
        . '<path stroke-width="' . $lw . '" d="M' . $lx1 . ' ' . $ly . 'H' . $lx2 . '"/>';
    $rw = $g['rays'] ? $g['rays'][2] : 0;
    foreach (rays($g) as $r) $s .= '<path stroke-width="' . $rw . '" d="M' . $f($r[0]) . ' ' . $f($r[1]) . 'L' . $f($r[2]) . ' ' . $f($r[3]) . '"/>';
    return $s . '</g></svg>' . "\n";
}

// ---------------------------------------------------------------- PNG (GD, 4배로 그린 뒤 줄여서 부드럽게)

function col($im, $hex) { $h = ltrim($hex, '#'); return imagecolorallocate($im, hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))); }

function rrect($im, $x1, $y1, $x2, $y2, $r, $c)
{
    imagefilledrectangle($im, (int) ($x1 + $r), (int) $y1, (int) ($x2 - $r), (int) $y2, $c);
    imagefilledrectangle($im, (int) $x1, (int) ($y1 + $r), (int) $x2, (int) ($y2 - $r), $c);
    foreach (array(array($x1 + $r, $y1 + $r), array($x2 - $r, $y1 + $r), array($x1 + $r, $y2 - $r), array($x2 - $r, $y2 - $r)) as $p)
        imagefilledellipse($im, (int) $p[0], (int) $p[1], (int) (2 * $r), (int) (2 * $r), $c);
}

function thick($im, $x1, $y1, $x2, $y2, $w, $c)
{
    $a = atan2($y2 - $y1, $x2 - $x1); $dx = sin($a) * $w / 2; $dy = -cos($a) * $w / 2;
    imagefilledpolygon($im, array((int) ($x1 + $dx), (int) ($y1 + $dy), (int) ($x2 + $dx), (int) ($y2 + $dy), (int) ($x2 - $dx), (int) ($y2 - $dy), (int) ($x1 - $dx), (int) ($y1 - $dy)), $c);
    imagefilledellipse($im, (int) $x1, (int) $y1, (int) $w, (int) $w, $c);
    imagefilledellipse($im, (int) $x2, (int) $y2, (int) $w, (int) $w, $c);
}

function master($g, $rounded, $k = 4)
{
    $N = 512 * $k;
    $im = imagecreatetruecolor($N, $N);
    imagealphablending($im, FALSE);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, TRUE);
    $bg = col($im, C_BG);
    if ($rounded) rrect($im, 0, 0, $N - 1, $N - 1, 112 * $k, $bg); else imagefilledrectangle($im, 0, 0, $N - 1, $N - 1, $bg);
    list($x1, $y1, $x2, $y2, $br) = $g['bubble'];
    rrect($im, $x1 * $k, $y1 * $k, $x2 * $k, $y2 * $k, $br * $k, col($im, C_BUBBLE));
    $t = $g['tail'];
    imagefilledpolygon($im, array($t[0][0] * $k, $t[0][1] * $k, $t[1][0] * $k, $t[1][1] * $k, $t[2][0] * $k, $t[2][1] * $k), col($im, C_BUBBLE));
    list($cx, $cy, $sr) = $g['sun'];
    imagefilledarc($im, $cx * $k, $cy * $k, 2 * $sr * $k, 2 * $sr * $k, 180, 360, col($im, C_SUN), IMG_ARC_PIE);
    $ink = col($im, C_INK);
    list($lx1, $lx2, $ly, $lw) = $g['line'];
    thick($im, $lx1 * $k, $ly * $k, $lx2 * $k, $ly * $k, $lw * $k, $ink);
    foreach (rays($g) as $r) thick($im, $r[0] * $k, $r[1] * $k, $r[2] * $k, $r[3] * $k, $g['rays'][2] * $k, $ink);
    return $im;
}

function resized($src, $size)
{
    $d = imagecreatetruecolor($size, $size);
    imagealphablending($d, FALSE); imagesavealpha($d, TRUE);
    imagefill($d, 0, 0, imagecolorallocatealpha($d, 0, 0, 0, 127));
    // 큰 차이로 한 번에 줄이면 거칠어서 절반씩 단계적으로 줄임
    $cur = $src; $w = imagesx($src);
    while ($w / 2 >= $size * 2) {
        $n = imagecreatetruecolor((int) ($w / 2), (int) ($w / 2));
        imagealphablending($n, FALSE); imagesavealpha($n, TRUE);
        imagecopyresampled($n, $cur, 0, 0, 0, 0, (int) ($w / 2), (int) ($w / 2), $w, $w);
        if ($cur !== $src) imagedestroy($cur);
        $cur = $n; $w = (int) ($w / 2);
    }
    imagecopyresampled($d, $cur, 0, 0, 0, 0, $size, $size, $w, $w);
    if ($cur !== $src) imagedestroy($cur);
    return $d;
}

function png_bytes($im) { ob_start(); imagepng($im, NULL, 9); return ob_get_clean(); }

/** PNG 를 담은 ICO (Windows Vista+ · 모든 최신 브라우저 지원) */
function ico(array $pngs)
{
    $n = count($pngs);
    $head = pack('vvv', 0, 1, $n); $dir = ''; $data = ''; $off = 6 + 16 * $n;
    foreach ($pngs as $size => $bytes) {
        $dir .= pack('CCCCvvVV', $size >= 256 ? 0 : $size, $size >= 256 ? 0 : $size, 0, 0, 1, 32, strlen($bytes), $off);
        $data .= $bytes; $off += strlen($bytes);
    }
    return $head . $dir . $data;
}

file_put_contents($OUT . '/icon.svg', svg($SMALL));
file_put_contents($OUT . '/icon-full.svg', svg($FULL));

$tiny = master($TINY, TRUE);
$small = master($SMALL, TRUE);
$full = master($FULL, TRUE);
$square = master($FULL, FALSE);
$made = array();
$save = function ($im, $name) use ($OUT, &$made) { file_put_contents($OUT . '/' . $name, png_bytes($im)); $made[] = $name; };

$icoParts = array();
foreach (array(16, 32, 48) as $s) { $r = resized($s === 16 ? $tiny : $small, $s); $icoParts[$s] = png_bytes($r); if ($s === 32) $save($r, 'favicon-32.png'); imagedestroy($r); }
file_put_contents($OUT . '/favicon.ico', ico($icoParts)); $made[] = 'favicon.ico';
$save(resized($small, 128), 'logo.png');
$save(resized($square, 180), 'apple-touch-icon.png');
$save(resized($square, 512), 'icon-maskable-512.png');   // 안드로이드가 원하는 모양으로 깎음 (그림은 가운데 80% 안에 있음)
$save(resized($full, 192), 'icon-192.png');
$save(resized($full, 512), 'icon-512.png');

// 비교용 미리보기 (저장소에 넣지 않음): 인자로 경로를 주면 만듦
if (! empty($argv[1])) {
    $sheet = imagecreatetruecolor(760, 300);
    imagefill($sheet, 0, 0, col($sheet, '#FFF8EE'));
    $x = 20;
    foreach (array(array($full, 256), array($small, 128), array($small, 48), array($small, 32), array($tiny, 16), array($full, 32), array($full, 16)) as $p) {
        $r = resized($p[0], $p[1]); imagealphablending($sheet, TRUE);
        imagecopy($sheet, $r, $x, 20, 0, 0, $p[1], $p[1]); $x += $p[1] + 20; imagedestroy($r);
    }
    imagepng($sheet, $argv[1]);
}
echo 'wrote ' . implode(', ', $made) . ", icon.svg, icon-full.svg\n";
