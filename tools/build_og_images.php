<?php
/**
 * 공유 이미지(og:image, 1200x630 JPG) 만들기 → assets/og/
 *
 *   py -3.13 tools/build_og_fonts.py          (처음 한 번: 글꼴 준비)
 *   node tools/export_share_data.mjs          (심리테스트 유형 문구를 바꿨다면)
 *   php tools/build_og_images.php ["사이트 이름"]
 *
 * 카카오톡·페이스북·X 미리보기는 SVG 를 못 쓰므로 JPG 로 미리 만들어 둡니다. 이모지는 GD 로 그릴 수 없어 글자와 색으로만 구성.
 * 만드는 이미지: default, today, week, today-{띠}, week-{띠}, saju, saju-match, tarot, tarot-{카드}, test, test-{테스트}, test-{테스트}-{결과}
 */
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', 1);
$ROOT = dirname(__DIR__);
$FONT_B = __DIR__ . '/.og-fonts/NotoSansKR-Heavy.ttf';
$FONT_M = __DIR__ . '/.og-fonts/NotoSansKR-Medium.ttf';
if (! is_file($FONT_B) || ! is_file($FONT_M)) exit("글꼴이 없습니다. 먼저 py -3.13 tools/build_og_fonts.py 를 실행하세요.\n");
$OUT = $ROOT . '/assets/og';
if (! is_dir($OUT)) mkdir($OUT, 0755, TRUE);

$config = array();
require $ROOT . '/application/config/quiz_share.php';
$QUIZ = $config['quiz_share'];

const W = 1200, H = 630;

function hex($im, $h, $a = 0)
{
    $h = ltrim($h, '#');
    return imagecolorallocatealpha($im, hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)), $a);
}

/** 대각선 그라데이션 */
function gradient($im, $c1, $c2)
{
    $a = array_map('hexdec', str_split(ltrim($c1, '#'), 2));
    $b = array_map('hexdec', str_split(ltrim($c2, '#'), 2));
    for ($x = 0; $x < W + H; $x += 2) {
        $t = $x / (W + H);
        $c = imagecolorallocate($im, (int) ($a[0] + ($b[0] - $a[0]) * $t), (int) ($a[1] + ($b[1] - $a[1]) * $t), (int) ($a[2] + ($b[2] - $a[2]) * $t));
        imageline($im, $x, 0, $x - H, H, $c);
        imageline($im, $x + 1, 0, $x + 1 - H, H, $c);
    }
}

function text_w($font, $size, $s) { $b = imagettfbbox($size, 0, $font, $s); return $b[2] - $b[0]; }

/** 공백 기준 줄바꿈 (한 줄이 너무 길면 글자 단위) */
function wrap($font, $size, $s, $maxW)
{
    $lines = array(); $cur = '';
    foreach (preg_split('/\s+/u', trim($s)) as $w) {
        $try = $cur === '' ? $w : $cur . ' ' . $w;
        if (text_w($font, $size, $try) <= $maxW) { $cur = $try; continue; }
        if ($cur !== '') $lines[] = $cur;
        $cur = $w;
        while (text_w($font, $size, $cur) > $maxW) {   // 띄어쓰기 없는 긴 낱말
            $cut = mb_strlen($cur) - 1;
            while ($cut > 1 && text_w($font, $size, mb_substr($cur, 0, $cut)) > $maxW) $cut--;
            $lines[] = mb_substr($cur, 0, $cut);
            $cur = mb_substr($cur, $cut);
        }
    }
    if ($cur !== '') $lines[] = $cur;
    return $lines;
}

function center($im, $font, $size, $y, $s, $color) { imagettftext($im, $size, 0, (int) ((W - text_w($font, $size, $s)) / 2), $y, $color, $font, $s); }

function card($file, $kicker, $title, $summary, $c1, $c2)
{
    global $FONT_B, $FONT_M, $SITE, $ROOT, $OUT;
    $im = imagecreatetruecolor(W, H);
    gradient($im, $c1, $c2);
    $ink = hex($im, '#111827'); $mut = hex($im, '#374151'); $panel = hex($im, '#FFFFFF', 28);
    imagefilledrectangle($im, 60, 60, W - 60, H - 60, $panel);   // 반투명 흰 판으로 글자 대비 확보

    // 제목: 최대 2줄이 되도록 글자 크기를 줄여 가며 맞춤
    $size = 84;
    do { $tl = wrap($FONT_B, $size, $title, W - 220); $size -= 4; } while (count($tl) > 2 && $size > 40);
    $size += 4;
    $sl = $summary !== '' ? array_slice(wrap($FONT_M, 34, $summary, W - 240), 0, 2) : array();
    $lh = (int) ($size * 1.32);
    $block = ($kicker !== '' ? 64 : 0) + count($tl) * $lh + ($sl ? 24 + count($sl) * 50 : 0);
    $y = (int) ((H - 70 - $block) / 2) + 30;
    if ($kicker !== '') { center($im, $FONT_M, 30, $y + 30, $kicker, $mut); $y += 64; }
    foreach ($tl as $l) { $y += $lh; center($im, $FONT_B, $size, $y - (int) ($lh * 0.22), $l, $ink); }
    if ($sl) { $y += 24; foreach ($sl as $l) { $y += 50; center($im, $FONT_M, 34, $y - 10, $l, $mut); } }

    // 아래: 로고 + 사이트 이름
    $logo = @imagecreatefrompng($ROOT . '/assets/logo.png');
    $nameW = text_w($FONT_M, 26, $SITE);
    $x0 = (int) ((W - (44 + 12 + $nameW)) / 2);
    if ($logo) { imagecopyresampled($im, $logo, $x0, H - 128, 0, 0, 44, 44, imagesx($logo), imagesy($logo)); imagedestroy($logo); }
    imagettftext($im, 26, 0, $x0 + 56, H - 96, $mut, $FONT_M, $SITE);

    imagejpeg($im, $OUT . '/' . $file . '.jpg', 86);
    imagedestroy($im);
    return $file;
}

$made = array();
$BLUE = array('#DCEBFF', '#EDE4FF'); $WARM = array('#FFF3C7', '#FFE1E6'); $MINT = array('#DCF5E7', '#DCEBFF');
$made[] = card('default', '', $SITE, '축제·공연·영화·운세·놀이터를 매일 새롭게', $BLUE[0], $BLUE[1]);
$made[] = card('today', '매일 0시 업데이트', '오늘의 운세', '12띠·출생연도별·별자리 운세와 오늘의 일진', $WARM[0], $WARM[1]);
$made[] = card('week', '월요일~일요일', '이번 주 운세', '한 주의 흐름과 띠별·별자리 주간 운세', $MINT[0], $MINT[1]);
$Z = array('rat' => '쥐', 'ox' => '소', 'tiger' => '호랑이', 'rabbit' => '토끼', 'dragon' => '용', 'snake' => '뱀', 'horse' => '말', 'sheep' => '양', 'monkey' => '원숭이', 'rooster' => '닭', 'dog' => '개', 'pig' => '돼지');
foreach ($Z as $slug => $z) {
    $made[] = card('today-' . $slug, '오늘의 운세', $z . '띠 오늘의 운세', '출생연도별 운세와 행운의 색·숫자', $WARM[0], $WARM[1]);
    $made[] = card('week-' . $slug, '이번 주 운세', $z . '띠 이번 주 운세', '요일별 점수와 출생연도별 주간 운세', $MINT[0], $MINT[1]);
}
$made[] = card('saju', '생년월일로 보는', '사주 풀이', '사주팔자와 오행, 나만의 오늘의 운세', $WARM[0], $BLUE[1]);
$made[] = card('test', '무료 · 로그인 없이', '심리테스트 · 성향 테스트', 'MBTI 성향 검사, 동물 성향, RPG 직업 테스트', $BLUE[0], $WARM[1]);
$TEST_TITLE = array('animal' => array('나는 어떤 동물일까?', '12개 질문으로 찾는 16가지 동물 유형'), 'mbti' => array('MBTI 성향 검사', '24문항으로 알아보는 16가지 성격 유형'), 'rpg' => array('내 안의 RPG 직업은?', '8가지 모험 속 선택으로 알아보는 나의 직업'));
foreach ($QUIZ as $test => $q) {
    $made[] = card('test-' . $test, $q['kicker'], $TEST_TITLE[$test][0], $TEST_TITLE[$test][1], $BLUE[0], $WARM[1]);
    foreach ($q['types'] as $code => $t) {
        $title = $test === 'mbti' ? $code . ' ' . $t['name'] : '나는 ' . $t['name'] . '!';
        $made[] = card('test-' . $test . '-' . $code, $q['kicker'] . ' 결과', $title, $t['summary'], $t['colors'][0], $t['colors'][1]);
    }
}
// 타로: 목록 + 카드 22장 (카드 한 장 주소를 공유하면 그 카드 이름이 미리보기에 보임)
$made[] = card('tarot', '무료 · 로그인 없이', '원카드 타로', '오늘의 운·연애·재물·일, 카드 한 장으로 보는 하루', $BLUE[1], $WARM[0]);
$config = array();
require $ROOT . '/application/config/tarot.php';
foreach ($config['tarot_cards'] as $c) $made[] = card('tarot-' . $c['slug'], '타로 ' . $c['num'] . '번 · ' . $c['en'], $c['name'] . ' 카드', $c['keys'], $BLUE[1], $WARM[0]);
$made[] = card('saju-match', '생년월일 두 개면 끝', '사주 궁합', '우리 사이는 몇 점? 일간·일지·띠로 보는 궁합', $WARM[1], $BLUE[1]);
$bytes = 0; foreach ($made as $f) $bytes += filesize($OUT . '/' . $f . '.jpg');
echo count($made), " images → assets/og/ (" . round($bytes / 1024) . " KB)\n";
