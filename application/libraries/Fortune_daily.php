<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 오늘의 운세 서버 렌더링 (검색엔진이 읽을 수 있도록 HTML 을 서버에서 완성)
 *
 * assets/js/lib/saju.js · daily.js · daily-extra.js · sign.js 의 "날짜 → 운세" 계산을 PHP 로 옮긴 것입니다.
 * 같은 날짜면 JS 와 글자 하나까지 같은 결과가 나와야 합니다. 문구·점수를 바꿀 때는 JS 와 이 파일을 함께 고치고
 * `node tools/fortune_parity.mjs` 로 두 결과가 같은지 확인하세요.
 *
 * 날짜는 array('y' => 2026, 'm' => 11, 'd' => 30) 형식(한국 날짜)입니다.
 */
class Fortune_daily
{
    const STEMS = array('갑', '을', '병', '정', '무', '기', '경', '신', '임', '계');
    const STEMS_HANJA = array('甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸');
    const BRANCHES = array('자', '축', '인', '묘', '진', '사', '오', '미', '신', '유', '술', '해');
    const BRANCHES_HANJA = array('子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥');
    const ZODIAC = array('쥐', '소', '호랑이', '토끼', '용', '뱀', '말', '양', '원숭이', '닭', '개', '돼지');
    const STEM_ELEMENT = array('목', '목', '화', '화', '토', '토', '금', '금', '수', '수');
    const BRANCH_ELEMENT = array('수', '토', '목', '목', '토', '화', '화', '토', '금', '금', '토', '수');
    const EI = array('목' => 0, '화' => 1, '토' => 2, '금' => 3, '수' => 4);
    const GODS = array(array('비견', '겁재'), array('식신', '상관'), array('편재', '정재'), array('편관', '정관'), array('편인', '정인'));

    /** 띠별 주소 (/today/rat). 순서는 지지(자축인묘…) 순 */
    const SLUGS = array('rat', 'ox', 'tiger', 'rabbit', 'dragon', 'snake', 'horse', 'sheep', 'monkey', 'rooster', 'dog', 'pig');

    // ---------- 기본 계산 (saju.js) ----------

    private static function mod($n, $m) { return (($n % $m) + $m) % $m; }
    private static function clamp($n) { return max(20, min(98, (int) round($n))); }
    private static function esc($s) { return htmlspecialchars((string) $s, ENT_COMPAT | ENT_HTML401, 'UTF-8'); }

    /** 1970-01-01 부터 지난 날 수 (JS 의 Date.UTC(...)/86400000) */
    public static function epoch_day(array $d) { return intdiv(gmmktime(0, 0, 0, $d['m'], $d['d'], $d['y']), 86400); }

    /** 'YYYY-MM-DD' → 날짜 배열 (잘못된 날짜면 NULL) */
    public static function parse_ymd($s)
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $s, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return NULL;
        return array('y' => (int) $m[1], 'm' => (int) $m[2], 'd' => (int) $m[3]);
    }

    public static function iso(array $d) { return sprintf('%04d-%02d-%02d', $d['y'], $d['m'], $d['d']); }

    /** 날짜에 n일 더하기 */
    public static function shift(array $d, $n) { return self::parse_ymd(gmdate('Y-m-d', gmmktime(0, 0, 0, $d['m'], $d['d'] + $n, $d['y']))); }

    /** 한국 날짜 기준 오늘 */
    public static function kst_today() { return self::parse_ymd(gmdate('Y-m-d', time() + 9 * 3600)); }

    public static function pillar_from_index($i)
    {
        $n = self::mod($i, 60);
        $s = $n % 10; $b = $n % 12;
        return array('stem' => $s, 'branch' => $b, 'name' => self::STEMS[$s] . self::BRANCHES[$b], 'hanja' => self::STEMS_HANJA[$s] . self::BRANCHES_HANJA[$b]);
    }

    /** 일진(일주). 1900-01-01 = 갑술일 */
    public static function day_pillar(array $d) { return self::pillar_from_index(self::epoch_day($d) + 2440588 - 2415021 + 10); }

    public static function ten_god($day_stem, $other_stem)
    {
        $g = self::mod(intdiv($other_stem, 2) - intdiv($day_stem, 2), 5);
        return self::GODS[$g][($day_stem % 2 === $other_stem % 2) ? 0 : 1];
    }

    public static function branch_relation($a, $b)
    {
        if ($a === $b) return '같음';
        if (self::mod($a - $b, 12) === 6) return '충';
        foreach (array(array(0, 1), array(2, 11), array(3, 10), array(4, 9), array(5, 8), array(6, 7)) as $p) {
            if (($p[0] === $a && $p[1] === $b) || ($p[0] === $b && $p[1] === $a)) return '합';
        }
        foreach (array(array(8, 0, 4), array(11, 3, 7), array(2, 6, 10), array(5, 9, 1)) as $g) {
            if (in_array($a, $g, TRUE) && in_array($b, $g, TRUE)) return '삼합';
        }
        return NULL;
    }

    private static function generates($a, $b) { return self::mod(self::EI[$b] - self::EI[$a], 5) === 1; }
    private static function controls($a, $b) { return self::mod(self::EI[$b] - self::EI[$a], 5) === 2; }

    // ---------- 오늘의 기운 (daily.js) ----------

    const STEM_VIBE = array(
        '곧게 뻗는 큰 나무의 날입니다. 새로운 시작과 추진에 힘이 실립니다.',
        '유연한 풀꽃의 날입니다. 부드러운 소통과 협상이 잘 통합니다.',
        '환한 태양의 날입니다. 활기가 넘쳐 발표나 공개적인 자리에 좋습니다.',
        '은은한 촛불의 날입니다. 차분한 집중과 섬세한 작업, 따뜻한 대화에 어울립니다.',
        '묵직한 큰 산의 날입니다. 신중한 결정과 신뢰 쌓기에 좋습니다.',
        '기름진 논밭의 날입니다. 정리와 살림, 꼼꼼한 마무리에 힘이 실립니다.',
        '단단한 쇠의 날입니다. 결단하고 정리하고 단호하게 거절하기 좋습니다.',
        '빛나는 보석의 날입니다. 디테일을 다듬고 품질을 점검하기에 알맞습니다.',
        '넓은 강물의 날입니다. 큰 그림을 그리고 새로운 정보를 모으기에 좋습니다.',
        '촉촉한 이슬비의 날입니다. 감성과 직관이 살아나니 휴식과 사색에 어울립니다.',
    );

    const LUCKY = array(
        '목' => array('color' => '초록색', 'numbers' => '3, 8', 'direction' => '동쪽'),
        '화' => array('color' => '붉은색', 'numbers' => '2, 7', 'direction' => '남쪽'),
        '토' => array('color' => '노란색', 'numbers' => '5, 10', 'direction' => '중앙'),
        '금' => array('color' => '흰색', 'numbers' => '4, 9', 'direction' => '서쪽'),
        '수' => array('color' => '검정·남색', 'numbers' => '1, 6', 'direction' => '북쪽'),
    );

    /** 십성별 제목·문구·점수 [총운, 재물, 사랑, 일, 건강] */
    const GOD_DAILY = array(
        '비견' => array('title' => '나를 닮은 기운의 날', 'text' => '자신감과 주관이 또렷해지는 날입니다. 혼자 밀고 나가기에 좋지만 고집이 부딪힐 수 있으니 동료에게 양보 한마디를 건네 보세요.', 's' => array(68, 50, 60, 65, 72)),
        '겁재' => array('title' => '경쟁과 지출을 조심할 날', 'text' => '승부욕이 올라오는 날입니다. 충동구매와 내기, 보증은 피하고 한 템포 늦춰 생각하면 손실을 막을 수 있습니다.', 's' => array(52, 35, 52, 58, 62)),
        '식신' => array('title' => '여유와 즐거움의 날', 'text' => '맛있는 음식, 취미, 창작에서 기쁨을 얻는 날입니다. 마음의 여유가 좋은 아이디어와 인연을 불러옵니다.', 's' => array(82, 72, 78, 75, 80)),
        '상관' => array('title' => '재능과 말이 빛나는 날', 'text' => '아이디어가 번뜩이고 표현력이 살아납니다. 다만 직설적인 한마디가 오해를 살 수 있으니 말끝을 부드럽게 다듬으세요.', 's' => array(70, 62, 66, 62, 66)),
        '편재' => array('title' => '기회와 활동의 날', 'text' => '뜻밖의 수입이나 새로운 만남이 찾아오기 쉬운 날입니다. 움직일수록 기회가 늘지만 과욕은 금물입니다.', 's' => array(80, 88, 76, 72, 68)),
        '정재' => array('title' => '알뜰한 결실의 날', 'text' => '꾸준히 해 온 노력이 돈이나 성과로 돌아옵니다. 계약, 정산, 계획 점검에 유리한 안정적인 날입니다.', 's' => array(82, 90, 72, 74, 70)),
        '편관' => array('title' => '긴장과 도전의 날', 'text' => '책임과 압박이 느껴지는 날입니다. 몸을 무리하지 말고 어려운 일은 우선순위를 정해 하나씩 해결하세요.', 's' => array(55, 50, 50, 62, 52)),
        '정관' => array('title' => '질서와 인정의 날', 'text' => '규칙을 지키고 약속을 챙기면 평가와 신뢰가 오릅니다. 면접, 보고, 공식적인 자리에 좋은 날입니다.', 's' => array(80, 70, 74, 88, 72)),
        '편인' => array('title' => '직관과 사색의 날', 'text' => '혼자 생각하고 공부하기에 좋은 날입니다. 우유부단해지기 쉬우니 작은 결정은 빨리 내리는 편이 좋습니다.', 's' => array(66, 55, 58, 66, 64)),
        '정인' => array('title' => '도움과 안정의 날', 'text' => '귀인의 도움이나 따뜻한 조언을 받기 쉬운 날입니다. 배움과 휴식에도 좋으니 마음 편히 하루를 보내세요.', 's' => array(84, 68, 72, 80, 82)),
    );

    // ---------- 띠별 운세 (daily.js) ----------

    const YEAR_REL_ADJ = array('같음' => 8, '합' => 10, '삼합' => 6, '충' => -12);

    const ZODIAC_REL = array(
        '같음' => array('score' => 85, 'text' => '오늘은 내 띠의 날입니다. 존재감이 커지고 하고 싶은 일에 힘이 실리지만, 자신감이 지나치면 실수로 이어질 수 있어요.'),
        '합' => array('score' => 88, 'text' => '좋은 인연과 협력의 기운이 흐르는 날입니다. 부탁, 제안, 만남에 유리합니다.'),
        '삼합' => array('score' => 82, 'text' => '뜻이 맞는 사람과 순조롭게 일이 풀리는 날입니다. 모임이나 팀 작업에 좋습니다.'),
        '충' => array('score' => 55, 'text' => '일정 변경이나 뜻밖의 변동이 생기기 쉬운 날입니다. 서두르지 말고 이동과 운전에 조심하세요.'),
    );

    const ZODIAC_ELEMENT_REL = array(
        array('score' => 70, 'text' => '오늘의 기운과 결이 비슷해 무난하게 흘러가는 날입니다. 평소 하던 일을 차분히 이어 가세요.'),
        array('score' => 78, 'text' => '오늘의 기운이 나를 북돋아 주는 날입니다. 미뤄 둔 일을 시작하기에 좋습니다.'),
        array('score' => 60, 'text' => '오늘의 기운에 살짝 눌리는 느낌이 드는 날입니다. 무리한 약속은 줄이고 체력을 아끼세요.'),
        array('score' => 76, 'text' => '내가 흐름을 주도할 수 있는 날입니다. 적극적으로 나서면 성과를 기대할 수 있습니다.'),
        array('score' => 66, 'text' => '주변에 에너지를 나누어 주게 되는 날입니다. 베풀되 내 체력도 안배하세요.'),
    );

    public static function zodiac_daily(array $date)
    {
        $t = self::day_pillar($date);
        $stem_el = self::EI[self::STEM_ELEMENT[$t['stem']]];
        $out = array();
        foreach (self::BRANCHES as $b => $_) {
            $rel = self::branch_relation($b, $t['branch']);
            $data = $rel ? self::ZODIAC_REL[$rel] : self::ZODIAC_ELEMENT_REL[self::mod(self::EI[self::BRANCH_ELEMENT[$b]] - $stem_el, 5)];
            $years = array();
            for ($y = 1948; $y <= $date['y']; $y++) if (self::mod($y - 4, 12) === $b) $years[] = $y;
            $years = array_reverse($years);   // 최근 출생부터
            $yf = array();
            foreach ($years as $y) {
                $yp = self::pillar_from_index($y - 4);
                $info = self::GOD_DAILY[self::ten_god($yp['stem'], $t['stem'])];
                $yf[] = array(
                    'year' => $y, 'ganji' => $yp['name'], 'age' => $date['y'] - $y + 1,
                    'score' => self::clamp($info['s'][0] + ($rel ? self::YEAR_REL_ADJ[$rel] : 0)),
                    'title' => $info['title'], 'text' => $info['text'],
                );
            }
            $out[] = array('branch' => $b, 'name' => self::ZODIAC[$b] . '띠', 'slug' => self::SLUGS[$b], 'relation' => $rel,
                'years' => $years, 'yearFortunes' => $yf, 'score' => $data['score'], 'text' => $data['text']);
        }
        return $out;
    }

    // ---------- 확장 콘텐츠 (daily-extra.js) ----------

    public static function energy_reading($stem, $branch)
    {
        $s = self::STEM_ELEMENT[$stem];
        $b = self::BRANCH_ELEMENT[$branch];
        if ($s === $b) return "하늘과 땅이 모두 {$s}의 기운으로 모인 날입니다. {$s}의 성질이 평소보다 뚜렷하게 드러나니, 그 성질을 살리는 일에 집중하면 효율이 오르고 한쪽으로 치우친 부분은 의식적으로 균형을 맞추면 좋습니다.";
        if (self::generates($s, $b)) return "하늘의 {$s} 기운이 땅의 {$b} 기운을 키워 주는 흐름입니다. 들인 노력이 결과로 이어지기 쉬운 날이라 미뤄 둔 일을 하나라도 끝내 두면 뿌듯함이 큽니다.";
        if (self::generates($b, $s)) return "땅의 {$b} 기운이 하늘의 {$s} 기운을 받쳐 주는 흐름입니다. 주변의 도움과 지원이 따르는 날이니 혼자 끌어안지 말고 부탁할 일은 부탁해 보세요.";
        if (self::controls($s, $b)) return "하늘의 {$s} 기운이 땅의 {$b} 기운을 누르는 형세입니다. 추진력은 있지만 밀어붙이면 마찰이 생길 수 있으니 주변 의견을 한 번 더 듣고 움직이세요.";
        return "땅의 {$b} 기운이 하늘의 {$s} 기운을 누르는 형세입니다. 마음이 무겁거나 일이 더디게 느껴질 수 있으니 서두르지 말고 컨디션 관리와 기본 업무에 집중하세요.";
    }

    public static function hour_flow(array $date)
    {
        $t = self::day_pillar($date);
        $day_el = self::STEM_ELEMENT[$t['stem']];
        $pad = function ($n) { return str_pad((string) self::mod($n, 24), 2, '0', STR_PAD_LEFT); };
        $out = array();
        foreach (self::BRANCHES as $b => $_) {
            $rel = self::branch_relation($b, $t['branch']);
            $score = $rel === '합' ? 88 : ($rel === '삼합' ? 82 : ($rel === '같음' ? 76 : ($rel === '충' ? 45 : 64)));
            $he = self::BRANCH_ELEMENT[$b];
            if (self::generates($he, $day_el)) $score += 6;
            elseif (self::generates($day_el, $he)) $score += 2;
            elseif (self::controls($he, $day_el)) $score -= 6;
            $score = self::clamp($score);
            $start = 23 + $b * 2;
            $out[] = array(
                'branch' => $b, 'name' => self::BRANCHES[$b] . '시(' . self::BRANCHES_HANJA[$b] . ')',
                'range' => $pad($start) . ':00~' . $pad($start + 2) . ':00', 'score' => $score,
                'label' => $score >= 80 ? '좋음' : ($score >= 62 ? '무난' : '주의'),
            );
        }
        return $out;
    }

    const GUIDE = array(
        '목' => array(
            'good' => array('새 계획 세우기와 첫 걸음 떼기', '산책이나 가벼운 스트레칭', '배우고 싶던 것 알아보기'),
            'avoid' => array('감정적으로 화를 내는 일', '무리한 일정 욱여넣기'),
            'food' => '푸른 잎채소와 새콤한 과일', 'item' => '식물이나 나무 소재 소품', 'time' => '오전 3시~7시 무렵(인·묘시)',
        ),
        '화' => array(
            'good' => array('발표, 면접, 사람 앞에 서는 일', '연락이 뜸했던 사람에게 안부 묻기', '운동으로 땀 흘리기'),
            'avoid' => array('급한 성격으로 말실수하기', '밤늦게까지 흥분 상태 유지하기'),
            'food' => '따뜻한 국물과 붉은 과일', 'item' => '붉은 계열 포인트 소품', 'time' => '오전 9시~오후 1시 무렵(사·오시)',
        ),
        '토' => array(
            'good' => array('서류, 계약, 가계부 같은 정리 업무', '오래 미룬 약속 확정하기', '집이나 책상 정돈'),
            'avoid' => array('고민만 길게 하다 결정 미루기', '과식과 야식'),
            'food' => '고구마, 단호박 등 뿌리채소', 'item' => '도자기 컵이나 노란빛 소품', 'time' => '오전 7~9시, 오후 1~3시, 오후 7~9시 무렵(진·미·술시)',
        ),
        '금' => array(
            'good' => array('불필요한 것 정리와 지출 점검', '단호하게 거절해야 할 일 정리하기', '마감과 품질 점검'),
            'avoid' => array('날 선 말투로 상처 주기', '완벽을 요구하며 스스로 몰아붙이기'),
            'food' => '배, 도라지, 흰 살 생선', 'item' => '금속 소재 액세서리', 'time' => '오후 3시~7시 무렵(신·유시)',
        ),
        '수' => array(
            'good' => array('자료 조사와 정보 모으기', '충분한 수면과 휴식', '이야기 쓰기, 생각 정리하기'),
            'avoid' => array('걱정을 혼자 키우기', '찬 음식과 몸을 차게 하는 습관'),
            'food' => '검은콩, 미역, 따뜻한 차', 'item' => '남색·검정 계열 소품', 'time' => '밤 9시~새벽 1시 무렵(해·자시)',
        ),
    );

    const DM_NATURE = array('큰 나무', '풀과 덩굴', '태양', '촛불', '큰 산', '기름진 땅', '단단한 쇠', '보석', '큰 강', '이슬비');

    const AREA = array(
        '비견' => array(
            'money' => '수입은 평소 수준입니다. 친구나 동료와 함께 쓰는 돈이 늘 수 있으니 더치페이 기준을 정해 두세요.',
            'love' => '나와 비슷한 취향을 가진 사람에게 끌립니다. 내 주장만 앞세우지 않으면 대화가 편안합니다.',
            'work' => '내 방식대로 밀고 나갈 힘이 있습니다. 협업이 필요한 일은 역할을 먼저 나누어 두세요.',
            'health' => '체력은 안정적입니다. 어깨와 목이 뻣뻣해지기 쉬우니 중간중간 스트레칭을 하세요.',
        ),
        '겁재' => array(
            'money' => '새는 돈을 조심할 날입니다. 충동구매, 즉흥적인 투자, 지인에게 돈 빌려주기는 미루세요.',
            'love' => '질투나 비교하는 마음이 올라올 수 있습니다. 상대의 말을 끝까지 듣는 것이 관계를 지킵니다.',
            'work' => '경쟁자가 의식되는 하루입니다. 남과 비교하기보다 어제의 나와 견주면 마음이 가벼워집니다.',
            'health' => '과로와 과음에 약한 날입니다. 일찍 잠자리에 드는 것이 가장 좋은 보약입니다.',
        ),
        '식신' => array(
            'money' => '먹고 즐기는 데 쓰는 돈이 아깝지 않은 날입니다. 큰돈이 아니라면 나를 위한 작은 보상이 좋습니다.',
            'love' => '편안하고 다정한 분위기가 흐릅니다. 맛집 데이트나 따뜻한 안부 연락이 호감을 높입니다.',
            'work' => '여유 있는 태도가 좋은 결과를 부릅니다. 아이디어 회의나 창작 작업에 어울립니다.',
            'health' => '입맛이 도는 날이라 과식이 걱정입니다. 천천히 꼭꼭 씹어 먹으면 컨디션이 좋습니다.',
        ),
        '상관' => array(
            'money' => '재능을 돈으로 바꿀 아이디어가 떠오릅니다. 다만 즉흥 지출은 한 번 더 따져 보세요.',
            'love' => '말솜씨와 매력이 살아납니다. 농담이 상처가 되지 않도록 말끝을 부드럽게 다듬으세요.',
            'work' => '표현력이 필요한 일에 강합니다. 윗사람에게 직설적으로 말하기보다 제안 형태로 전하세요.',
            'health' => '신경이 예민해져 잠을 설치기 쉽습니다. 자기 전에는 화면을 줄이고 조용히 보내세요.',
        ),
        '편재' => array(
            'money' => '뜻밖의 수입이나 좋은 제안이 들어올 수 있습니다. 반가워도 조건은 꼼꼼히 확인하세요.',
            'love' => '새로운 만남의 기회가 열려 있습니다. 활동 범위를 넓히면 인연이 닿기 쉽습니다.',
            'work' => '발로 뛰는 일, 영업, 거래에 유리합니다. 여러 일을 벌이기보다 두세 가지에 집중하세요.',
            'health' => '활동량이 많아지는 날입니다. 수분 보충과 충분한 식사를 거르지 마세요.',
        ),
        '정재' => array(
            'money' => '꾸준히 모은 노력이 결실로 돌아오는 날입니다. 정산, 저축, 계약 정리에 좋습니다.',
            'love' => '성실하고 믿음직한 모습이 호감을 얻습니다. 약속을 지키는 것이 최고의 표현입니다.',
            'work' => '맡은 일을 차근차근 끝내기에 좋습니다. 숫자와 일정 관리를 꼼꼼히 점검해 보세요.',
            'health' => '생활 리듬이 안정적입니다. 규칙적인 식사와 가벼운 운동이 컨디션을 유지해 줍니다.',
        ),
        '편관' => array(
            'money' => '예상 밖의 지출이 생길 수 있습니다. 비상금을 확인해 두고 큰 결제는 미루세요.',
            'love' => '긴장감이 감정에 묻어나기 쉽습니다. 날 선 반응 대신 잠시 숨을 고른 뒤 답하세요.',
            'work' => '책임이 무겁게 느껴지는 날입니다. 우선순위를 적어 한 가지씩 처리하면 부담이 줄어듭니다.',
            'health' => '몸이 긴장하고 쉽게 피로해집니다. 무리한 운동보다 따뜻한 샤워와 휴식이 낫습니다.',
        ),
        '정관' => array(
            'money' => '규칙을 지키는 소비가 이득이 됩니다. 공과금, 세금, 보험 같은 고정 지출을 점검하세요.',
            'love' => '예의 바르고 진중한 태도가 신뢰를 줍니다. 결혼이나 진지한 관계 이야기에도 어울립니다.',
            'work' => '평가와 인정이 따르는 날입니다. 보고, 면접, 공식 발표를 준비된 상태로 맞이하세요.',
            'health' => '무난하지만 자세가 굳기 쉽습니다. 오래 앉아 있었다면 잠깐 일어나 몸을 풀어 주세요.',
        ),
        '편인' => array(
            'money' => '결정을 오래 미루다 기회를 놓칠 수 있습니다. 작은 지출은 빠르게, 큰 지출은 하루 더 생각하세요.',
            'love' => '속마음을 털어놓기 어려운 날입니다. 짧은 문장으로 솔직하게 전하는 연습을 해 보세요.',
            'work' => '공부, 연구, 기획처럼 혼자 파고드는 일에 강합니다. 방해받지 않는 시간을 확보하세요.',
            'health' => '생각이 많아 잠이 얕아질 수 있습니다. 가벼운 산책으로 머리를 비우는 것이 도움이 됩니다.',
        ),
        '정인' => array(
            'money' => '큰 수입은 아니어도 도움받을 일이 생깁니다. 부모, 선배, 상사의 조언을 귀담아들으세요.',
            'love' => '따뜻하게 보살펴 주는 사람과 가까워집니다. 감사 표현이 관계를 한층 깊게 합니다.',
            'work' => '배움과 자격, 문서 작업에 좋은 날입니다. 모르는 것은 물어보면 기꺼이 도와줍니다.',
            'health' => '마음이 편안해 컨디션이 좋습니다. 따뜻한 차와 충분한 휴식으로 에너지를 채우세요.',
        ),
    );

    public static function stem_daily(array $date)
    {
        $t = self::day_pillar($date);
        $out = array();
        foreach (self::STEMS as $s => $_) {
            $god = self::ten_god($s, $t['stem']);
            $m = self::GOD_DAILY[$god];
            $out[] = array(
                'stem' => $s, 'name' => self::STEMS[$s] . self::STEM_ELEMENT[$s] . '(' . self::STEMS_HANJA[$s] . ')',
                'nature' => self::DM_NATURE[$s], 'god' => $god, 'title' => $m['title'], 'total' => self::clamp($m['s'][0]),
                'scores' => array(self::clamp($m['s'][1]), self::clamp($m['s'][2]), self::clamp($m['s'][3]), self::clamp($m['s'][4])),
                'area' => self::AREA[$god],
            );
        }
        return $out;
    }

    const QUOTES = array(
        '작게 시작한 한 걸음이 오늘의 방향을 정합니다.',
        '서두르지 않아도 멈추지만 않으면 닿습니다.',
        '내가 할 수 있는 일에 마음을 쓰면 하루가 가벼워집니다.',
        '완벽한 때를 기다리기보다 괜찮은 지금을 쓰세요.',
        '고마움을 말로 꺼내는 순간 관계가 부드러워집니다.',
        '쉬는 것도 일의 일부입니다. 오늘은 충분히 쉬어도 좋습니다.',
        '비교는 내려놓고 어제의 나와만 겨루어 보세요.',
        '한 번 더 들어 주는 것이 가장 큰 배려입니다.',
        '오늘 정리한 책상이 내일의 마음을 정리해 줍니다.',
        '실수는 배움의 값입니다. 오래 붙들지 마세요.',
        '작은 약속을 지키는 사람이 큰 신뢰를 얻습니다.',
        '잘 먹고 잘 자는 것만으로도 절반은 성공한 하루입니다.',
        '마음이 복잡할수록 할 일을 세 줄로 줄여 보세요.',
        '웃음은 가장 값싸고 확실한 컨디션 관리법입니다.',
        '모르는 것을 묻는 용기가 가장 빠른 지름길입니다.',
        '오늘의 걱정 대부분은 내일이면 작아져 있습니다.',
        '좋은 말 한마디가 누군가의 하루를 바꿉니다.',
        '꾸준함은 재능을 이깁니다. 오늘도 조금만 하세요.',
        '지금 가진 것을 세어 보면 생각보다 풍요롭습니다.',
        '화가 날 때는 열을 세고, 답장은 한 시간 뒤에 하세요.',
        '길을 잃었다면 잠시 걷고, 걸으며 다시 정하면 됩니다.',
        '남의 시선보다 내 마음의 소리에 먼저 귀 기울이세요.',
        '정리하고 비우면 새로운 기운이 들어올 자리가 생깁니다.',
        '오늘 하루도 무사히 지나가는 것이 큰 복입니다.',
        '가까운 사람에게 먼저 안부를 건네 보세요.',
        '시작이 어렵다면 5분만 해 보겠다고 정하세요.',
        '몸을 움직이면 생각도 따라 움직입니다.',
        '기대를 조금 낮추면 기쁨은 더 크게 찾아옵니다.',
        '지금의 고민도 나중엔 좋은 이야기가 됩니다.',
        '오늘 심은 작은 습관이 한 해를 바꿉니다.',
        '쉼표가 있어야 문장이 읽히듯, 하루에도 쉼표를 찍으세요.',
    );

    public static function today_quote(array $date) { return self::QUOTES[self::mod(self::epoch_day($date), count(self::QUOTES))]; }

    // ---------- 별자리 (sign.js) ----------

    const SIGNS = array(
        array('name' => '염소자리', 'symbol' => '♑', 'period' => '12.22~1.19', 'element' => '흙', 'trait' => '책임감이 강하고 목표를 향해 묵묵히 걸어가는 성실한 별자리입니다.'),
        array('name' => '물병자리', 'symbol' => '♒', 'period' => '1.20~2.18', 'element' => '공기', 'trait' => '독창적이고 자유로우며 남다른 시선으로 세상을 보는 별자리입니다.'),
        array('name' => '물고기자리', 'symbol' => '♓', 'period' => '2.19~3.20', 'element' => '물', 'trait' => '감수성이 풍부하고 상상력이 깊어 사람의 마음을 잘 헤아리는 별자리입니다.'),
        array('name' => '양자리', 'symbol' => '♈', 'period' => '3.21~4.19', 'element' => '불', 'trait' => '시작하는 용기와 추진력이 으뜸이며 솔직하고 에너지가 넘치는 별자리입니다.'),
        array('name' => '황소자리', 'symbol' => '♉', 'period' => '4.20~5.20', 'element' => '흙', 'trait' => '차분하고 끈기 있으며 안정과 즐거움을 소중히 여기는 별자리입니다.'),
        array('name' => '쌍둥이자리', 'symbol' => '♊', 'period' => '5.21~6.20', 'element' => '공기', 'trait' => '호기심이 많고 말솜씨가 뛰어나며 변화에 빠르게 적응하는 별자리입니다.'),
        array('name' => '게자리', 'symbol' => '♋', 'period' => '6.21~7.22', 'element' => '물', 'trait' => '가족과 동료를 아끼는 따뜻한 마음과 섬세한 보살핌이 돋보이는 별자리입니다.'),
        array('name' => '사자자리', 'symbol' => '♌', 'period' => '7.23~8.22', 'element' => '불', 'trait' => '당당하고 관대하며 주변을 환하게 만드는 존재감을 가진 별자리입니다.'),
        array('name' => '처녀자리', 'symbol' => '♍', 'period' => '8.23~9.22', 'element' => '흙', 'trait' => '분석력이 좋고 꼼꼼하며 맡은 일을 정확하게 해내는 별자리입니다.'),
        array('name' => '천칭자리', 'symbol' => '♎', 'period' => '9.23~10.22', 'element' => '공기', 'trait' => '균형 감각과 센스가 뛰어나 사람 사이를 부드럽게 잇는 별자리입니다.'),
        array('name' => '전갈자리', 'symbol' => '♏', 'period' => '10.23~11.21', 'element' => '물', 'trait' => '집중력과 통찰력이 깊고 한번 마음먹으면 끝까지 가는 별자리입니다.'),
        array('name' => '사수자리', 'symbol' => '♐', 'period' => '11.22~12.21', 'element' => '불', 'trait' => '낙천적이고 모험을 즐기며 넓은 세상을 향해 나아가는 별자리입니다.'),
    );

    const SIGN_POOL = array(
        'total' => array(
            '마음먹은 대로 흐름이 풀리는 날입니다. 자신감을 갖고 하나씩 해 나가세요.',
            '큰 변화는 없지만 편안하게 흘러가는 하루입니다. 평소 하던 일을 차분히 이어 가세요.',
            '작은 행운이 슬쩍 찾아옵니다. 열린 마음으로 제안을 받아들여 보세요.',
            '생각이 많아지기 쉬운 날입니다. 고민은 종이에 적어 두면 훨씬 가벼워집니다.',
            '주변의 도움이 힘이 되는 날입니다. 혼자 해결하려 하지 말고 도움을 청해 보세요.',
            '에너지가 다소 떨어질 수 있습니다. 무리한 일정은 줄이고 쉬는 시간을 챙기세요.',
            '새로운 아이디어가 번뜩이는 날입니다. 떠오른 생각은 바로 메모해 두세요.',
            '하루의 끝에 뿌듯함이 남는 날입니다. 해야 할 일의 우선순위만 잘 정하면 충분합니다.',
        ),
        'love' => array(
            '다정한 말 한마디가 관계를 부드럽게 합니다. 오늘은 먼저 안부를 건네 보세요.',
            '솔직한 표현이 오해를 풀어 줍니다. 돌려 말하기보다 담백하게 전하세요.',
            '새로운 사람과의 만남에서 좋은 느낌을 받을 수 있습니다. 모임에 가볍게 참석해 보세요.',
            '연인이나 가까운 사람과 소소한 시간을 보내기 좋은 날입니다. 함께 걷거나 식사해 보세요.',
            '감정이 예민해지기 쉽습니다. 서운한 일은 하루 쉬었다가 이야기하는 편이 좋습니다.',
            '상대의 이야기를 끝까지 들어 주면 마음의 거리가 가까워집니다.',
            '혼자만의 시간이 오히려 마음을 단단하게 해 주는 날입니다.',
            '고마운 마음을 표현하면 뜻밖의 따뜻한 반응이 돌아옵니다.',
        ),
        'money' => array(
            '지출을 점검하기 좋은 날입니다. 구독과 고정비를 한 번 정리해 보세요.',
            '작은 수입이나 환급 소식이 있을 수 있습니다. 놓친 혜택이 없는지 확인해 보세요.',
            '충동구매 유혹이 있는 날입니다. 장바구니에 담고 하루 뒤에 결정하세요.',
            '큰 결정보다 계획을 세우는 데 적합합니다. 이번 달 목표 금액을 정해 보세요.',
            '사람들과 함께 쓰는 돈이 늘 수 있으니 한도를 미리 정해 두세요.',
            '꾸준한 저축 습관이 빛을 발하는 날입니다. 소액이라도 자동이체를 점검하세요.',
            '남의 말만 믿고 하는 투자는 피하세요. 직접 확인한 정보가 기준입니다.',
            '필요한 곳에 아끼지 않고 쓰면 오히려 만족도가 큽니다.',
        ),
        'work' => array(
            '집중이 잘 되는 날입니다. 가장 어려운 일을 오전에 먼저 처리해 보세요.',
            '협업이 잘 풀립니다. 의견을 나누고 역할을 분명히 하면 속도가 붙습니다.',
            '작은 실수에 주의가 필요한 날입니다. 제출 전에 한 번 더 확인하세요.',
            '새로운 제안이나 기획을 꺼내기에 좋습니다. 근거 자료를 함께 준비하세요.',
            '일정이 갑자기 바뀔 수 있으니 여유 시간을 남겨 두세요.',
            '배움이 성과로 이어지는 날입니다. 모르는 것은 바로 물어보세요.',
            '인정받을 기회가 있습니다. 결과물을 보기 좋게 정리해 공유해 보세요.',
            '중요한 결정은 내일로 미루고 오늘은 자료 정리에 집중하세요.',
        ),
    );
    const SIGN_COLORS = array('하늘색', '연두색', '분홍색', '노란색', '흰색', '남색', '주황색', '보라색', '민트색', '베이지');
    const SIGN_ITEMS = array('따뜻한 차 한 잔', '좋아하는 노래', '작은 수첩', '편한 운동화', '손수건', '향긋한 핸드크림', '물병', '이어폰', '책 한 권', '작은 간식');

    /** sign.js 의 hash() 와 같은 32비트 결정적 해시 (Math.imul 을 64비트 정수로 흉내) */
    public static function hash(...$n)
    {
        $M = 0xFFFFFFFF;
        $h = 2166136261;
        foreach ($n as $x) {
            $h = ($h ^ (($x + 0x9e3779b9) & $M)) & $M;
            $h = ($h * 16777619) & $M;
            $h ^= $h >> 13;
        }
        return $h;
    }

    public static function sign_daily(array $date)
    {
        $dn = self::epoch_day($date);
        $out = array();
        foreach (self::SIGNS as $i => $sign) {
            $pick = function ($k, $pool) use ($dn, $i) { return $pool[self::hash($dn, $i, $k) % count($pool)]; };
            $out[] = array(
                'sign' => $sign, 'score' => 55 + (self::hash($dn, $i, 99) % 41),
                'total' => $pick(1, self::SIGN_POOL['total']), 'love' => $pick(2, self::SIGN_POOL['love']),
                'money' => $pick(3, self::SIGN_POOL['money']), 'work' => $pick(4, self::SIGN_POOL['work']),
                'color' => self::SIGN_COLORS[self::hash($dn, $i, 5) % count(self::SIGN_COLORS)],
                'number' => 1 + self::mod(self::hash($dn, $i, 6), 45),
                'item' => self::SIGN_ITEMS[self::hash($dn, $i, 7) % count(self::SIGN_ITEMS)],
            );
        }
        return $out;
    }

    // ---------- HTML ----------
    //
    // $url: NULL 이면 JS(renderTodayHTML)와 똑같은 HTML(검증용), 함수면 띠 이름에 띠별 페이지 링크를 붙임.
    //       function ($path) { return site_url($path); } 형태.

    const LUCKY_GO = array('동쪽' => array('east', '동쪽'), '남쪽' => array('south', '남쪽'), '중앙' => array('center', '중부'), '서쪽' => array('west', '서쪽'), '북쪽' => array('north', '북쪽'));

    /** 행운 숫자 → 로또 고정수, 좋은 방향 → 그쪽 지방 축제 (daily.js luckyLinks 와 같아야 함) */
    private static function lucky_links(array $lucky, $url)
    {
        list($dir, $label) = self::LUCKY_GO[$lucky['direction']];
        $to = function ($path) use ($url) { return $url ? self::esc($url($path)) : '/' . $path; };
        return '<p class="row"><a class="btn ghost sm" href="' . $to('lotto?inc=' . str_replace(' ', '', $lucky['numbers'])) . '">🎱 행운 숫자로 로또 번호 뽑기</a> <a class="btn ghost sm" href="' . $to('travel/list?dir=' . $dir) . '">🧭 ' . $label . ' 지방 축제 보기</a></p>';
    }

    private static function score_row($label, $n)
    {
        return '<div class="srow"><span class="sname">' . self::esc($label) . '</span><span class="sbar"><span class="sfill" style="width:' . $n . '%"></span></span><span class="snum">' . $n . '</span></div>';
    }

    public static function date_label(array $d) { return $d['y'] . '년 ' . $d['m'] . '월 ' . $d['d'] . '일'; }

    public static function render_extra_html(array $date, $url = NULL)
    {
        $t = self::day_pillar($date);
        $g = self::GUIDE[self::STEM_ELEMENT[$t['stem']]];
        $hours = self::hour_flow($date);
        $best = $hours[0]; $worst = $hours[0];
        foreach ($hours as $h) { if ($h['score'] > $best['score']) $best = $h; if ($h['score'] < $worst['score']) $worst = $h; }

        $energy = '<div class="card"><h2>오늘의 기운 풀이</h2><p>' . self::esc(self::energy_reading($t['stem'], $t['branch'])) . '</p>'
            . '<p class="quote">“' . self::esc(self::today_quote($date)) . '”</p></div>';

        $hour_html = '<h2>시간대별 흐름</h2><p>오늘의 일지(' . self::esc(self::BRANCHES[$t['branch']]) . ')와 각 시간대의 기운이 맺는 관계로 살펴본 흐름입니다. '
            . '가장 좋은 시간은 <b>' . self::esc($best['name']) . ' ' . $best['range'] . '</b>, 조심할 시간은 <b>' . self::esc($worst['name']) . ' ' . $worst['range'] . '</b>입니다. 중요한 약속이나 결정은 좋은 시간대에 잡아 보세요.</p>'
            . '<div class="hours">';
        foreach ($hours as $h) {
            $cls = $h['label'] === '좋음' ? 'good' : ($h['label'] === '주의' ? 'warn' : '');
            $hour_html .= '<div class="hour ' . $cls . '"><b>' . self::esc($h['name']) . '</b><small>' . $h['range'] . '</small><span>' . $h['score'] . '점 · ' . $h['label'] . '</span></div>';
        }
        $hour_html .= '</div>';

        $li = function ($xs) { $o = ''; foreach ($xs as $x) $o .= '<li>' . self::esc($x) . '</li>'; return $o; };
        $guide_html = '<h2>오늘 하면 좋은 일과 조심할 일</h2><div class="grid two">'
            . '<div class="card"><h3>👍 하면 좋은 일</h3><ul class="dl">' . $li($g['good']) . '</ul></div>'
            . '<div class="card"><h3>⚠️ 조심할 일</h3><ul class="dl">' . $li($g['avoid']) . '</ul></div></div>'
            . '<div class="card"><h3>오늘의 행운 더하기</h3><p>행운의 시간 <b>' . self::esc($g['time']) . '</b> · 어울리는 음식 <b>' . self::esc($g['food']) . '</b> · 행운 아이템 <b>' . self::esc($g['item']) . '</b></p></div>';

        $saju = $url ? self::esc($url('saju')) : '/saju/';
        $stem_html = '<h2>일간별 오늘의 운세</h2><p>사주의 중심인 일간(태어난 날의 천간) 10가지 기준으로 본 오늘의 운세입니다. 내 일간을 모른다면 <a href="' . $saju . '">생년월일로 사주를 확인</a>해 보세요.</p><div class="grid">';
        foreach (self::stem_daily($date) as $x) {
            $stem_html .= '<div class="card zcard"><h3>' . self::esc($x['name']) . ' · ' . self::esc($x['nature']) . '</h3>'
                . '<p><b>' . self::esc($x['title']) . '</b></p>' . self::score_row('총운', $x['total'])
                . '<details class="yitem"><summary><span class="yy">분야별 운세 보기</span></summary>'
                . self::score_row('재물운', $x['scores'][0]) . '<p><b>재물</b> ' . self::esc($x['area']['money']) . '</p>'
                . self::score_row('사랑운', $x['scores'][1]) . '<p><b>사랑</b> ' . self::esc($x['area']['love']) . '</p>'
                . self::score_row('일·학업운', $x['scores'][2]) . '<p><b>일</b> ' . self::esc($x['area']['work']) . '</p>'
                . self::score_row('건강운', $x['scores'][3]) . '<p><b>건강</b> ' . self::esc($x['area']['health']) . '</p></details></div>';
        }
        $stem_html .= '</div>';
        return $energy . $hour_html . $guide_html . $stem_html;
    }

    public static function render_sign_html(array $date)
    {
        $cards = '';
        foreach (self::sign_daily($date) as $x) {
            $cards .= '<div class="card zcard"><h3>' . $x['sign']['symbol'] . ' ' . self::esc($x['sign']['name']) . ' <small>' . self::esc($x['sign']['period']) . ' · ' . self::esc($x['sign']['element']) . '</small></h3>'
                . '<div class="srow"><span class="sname">오늘의 운</span><span class="sbar"><span class="sfill" style="width:' . $x['score'] . '%"></span></span><span class="snum">' . $x['score'] . '</span></div>'
                . '<p>' . self::esc($x['total']) . '</p>'
                . '<details class="yitem"><summary><span class="yy">분야별 운세와 행운 보기</span></summary>'
                . '<p><b>연애</b> ' . self::esc($x['love']) . '</p><p><b>금전</b> ' . self::esc($x['money']) . '</p><p><b>일</b> ' . self::esc($x['work']) . '</p>'
                . '<p>행운의 색 <b>' . self::esc($x['color']) . '</b> · 행운의 숫자 <b>' . $x['number'] . '</b> · 행운 아이템 <b>' . self::esc($x['item']) . '</b></p>'
                . '<p class="trait">' . self::esc($x['sign']['trait']) . '</p></details></div>';
        }
        return '<h2>별자리 오늘의 운세</h2><p>양력 생일로 정해지는 12별자리 기준의 오늘의 운세입니다. 내 별자리는 카드에 적힌 기간으로 찾을 수 있어요.</p>'
            . '<div class="grid">' . $cards . '</div>';
    }

    private static function year_items(array $yf)
    {
        $o = '';
        foreach ($yf as $y) {
            $o .= '<details class="yitem"><summary><span class="yy">' . $y['year'] . '년생 ' . self::esc($y['ganji']) . '</span><span class="ya">' . $y['age'] . '세</span><span class="ys">' . $y['score'] . '점</span></summary><p><b>' . self::esc($y['title']) . '</b><br>' . self::esc($y['text']) . '</p></details>';
        }
        return $o;
    }

    /** /today, /today/2026-11-30 본문 (JS renderTodayHTML 과 같은 구성) */
    public static function render_today_html(array $date, $url = NULL, $date_path = '')
    {
        $t = self::day_pillar($date);
        $lucky = self::LUCKY[self::STEM_ELEMENT[$t['stem']]];
        $cards = '';
        foreach (self::zodiac_daily($date) as $x) {
            $name = self::esc($x['name']);
            if ($url) $name = '<a href="' . self::esc($url('today/' . ($date_path !== '' ? $date_path . '/' : '') . $x['slug'])) . '">' . $name . ' 운세</a>';
            $cards .= '<div class="card zcard"><h3>' . $name . '</h3>' . self::score_row('띠 전체', $x['score']) . '<p>' . self::esc($x['text']) . '</p>'
                . '<div class="ylist">' . self::year_items($x['yearFortunes']) . '</div></div>';
        }
        return '<p class="datelabel">' . self::esc(self::date_label($date)) . '</p>'
            . '<div class="card"><h2>오늘의 일진: ' . self::esc($t['name']) . '일 (' . self::esc($t['hanja']) . ')</h2>'
            . '<p>' . self::esc(self::STEM_VIBE[$t['stem']]) . ' 오늘은 ' . self::esc(self::ZODIAC[$t['branch']]) . '(' . self::esc(self::BRANCHES[$t['branch']]) . ')의 날이기도 합니다.</p>'
            . '<p>행운의 색 <b>' . self::esc($lucky['color']) . '</b> · 행운의 숫자 <b>' . self::esc($lucky['numbers']) . '</b> · 좋은 방향 <b>' . self::esc($lucky['direction']) . '</b></p>' . self::lucky_links($lucky, $url) . '</div>'
            . self::render_extra_html($date, $url)
            . self::render_sign_html($date)
            . '<h2>띠별 오늘의 운세</h2><div class="grid">' . $cards . '</div>';
    }

    // ---------- 띠별 페이지 (/today/rat, /today/2026-11-30/rat) ----------

    const REL_LABEL = array('같음' => '같은 띠의 날', '합' => '육합(서로 끌어당김)', '삼합' => '삼합(뜻이 맞음)', '충' => '충(정면으로 부딪힘)');

    /** 띠별 페이지에 쓸 요약 데이터 (제목·설명 문구용) */
    public static function zodiac_summary(array $date, $b)
    {
        $t = self::day_pillar($date);
        $z = self::zodiac_daily($date)[$b];
        $best = $z['yearFortunes'] ? $z['yearFortunes'][0] : NULL;
        foreach ($z['yearFortunes'] as $y) if ($y['score'] > $best['score']) $best = $y;
        return array('day' => $t, 'z' => $z, 'best_year' => $best);
    }

    public static function render_zodiac_html(array $date, $b, $url)
    {
        $s = self::zodiac_summary($date, $b);
        $t = $s['day']; $z = $s['z'];
        $zn = self::ZODIAC[$b] . '띠';
        $lucky = self::LUCKY[self::STEM_ELEMENT[$t['stem']]];
        $hour = self::hour_flow($date)[$b];
        $rel = $z['relation'] ? self::REL_LABEL[$z['relation']] : '오행(' . self::BRANCH_ELEMENT[$b] . ')으로 본 관계';

        $o = '<p class="datelabel">' . self::esc(self::date_label($date)) . ' · ' . self::esc($t['name']) . '일(' . self::esc($t['hanja']) . ')</p>'
            . '<div class="card"><h2>' . self::esc($zn) . ' 전체 운세</h2>' . self::score_row('띠 전체', $z['score'])
            . '<p>' . self::esc($z['text']) . '</p>'
            . '<p>오늘의 일진은 ' . self::esc($t['name']) . '일로, ' . self::esc(self::ZODIAC[$t['branch']]) . '(' . self::esc(self::BRANCHES[$t['branch']]) . ')의 날입니다. '
            . self::esc($zn) . '(' . self::esc(self::BRANCHES[$b]) . ')와 오늘의 관계는 <b>' . self::esc($rel) . '</b>입니다.</p>'
            . '<p>' . self::esc($zn) . '의 시간인 <b>' . self::esc($hour['name']) . ' ' . $hour['range'] . '</b>의 흐름은 ' . $hour['score'] . '점(' . $hour['label'] . ')입니다.</p>'
            . '<p>행운의 색 <b>' . self::esc($lucky['color']) . '</b> · 행운의 숫자 <b>' . self::esc($lucky['numbers']) . '</b> · 좋은 방향 <b>' . self::esc($lucky['direction']) . '</b></p>' . self::lucky_links($lucky, $url) . '</div>';

        $o .= '<h2>' . self::esc($zn) . ' 출생연도별 운세</h2>'
            . '<p>같은 ' . self::esc($zn) . '라도 태어난 해의 천간이 달라 오늘의 기운과 맺는 관계가 다릅니다. 나이는 ' . $date['y'] . '년 기준 한국 나이입니다.</p>'
            . '<div class="grid">';
        foreach ($z['yearFortunes'] as $y) {
            $o .= '<div class="card zcard"><h3>' . $y['year'] . '년생 ' . self::esc($zn) . ' <small>' . self::esc($y['ganji']) . '년 · ' . $y['age'] . '세</small></h3>'
                . self::score_row('오늘의 운', $y['score']) . '<p><b>' . self::esc($y['title']) . '</b></p><p>' . self::esc($y['text']) . '</p></div>';
        }
        $o .= '</div>';

        $o .= '<div class="card"><h2>오늘의 기운 풀이</h2><p>' . self::esc(self::energy_reading($t['stem'], $t['branch'])) . '</p>'
            . '<p class="quote">“' . self::esc(self::today_quote($date)) . '”</p></div>';
        return $o;
    }
}
