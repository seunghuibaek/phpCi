<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 신년운세 계산 (해마다의 문구는 config/newyear_YYYY.php, 그 파일이 있는 해만 열림).
 * 한 해와 달의 경계는 사주 방식(절기)이라 입춘(2월 4일 무렵)부터 다음 해 입춘 전까지입니다.
 * 띠·십신 관계는 Fortune_daily 와 같은 계산을 씁니다.
 */
class Fortune_newyear
{
    const COLORS = array('목' => '푸른', '화' => '붉은', '토' => '황금', '금' => '흰', '수' => '검은');
    const EMOJI = array('🐭', '🐮', '🐯', '🐰', '🐲', '🐍', '🐴', '🐑', '🐵', '🐔', '🐶', '🐷');
    const STEM_SLUGS = array('gap', 'eul', 'byeong', 'jeong', 'mu', 'gi', 'gyeong', 'sin', 'im', 'gye');

    /** 절기월 12개: [표시, 시작 절기]. 마지막 달은 다음 해 1월 */
    const MONTHS = array(
        array('2월', '입춘'), array('3월', '경칩'), array('4월', '청명'), array('5월', '입하'), array('6월', '망종'), array('7월', '소서'),
        array('8월', '입추'), array('9월', '백로'), array('10월', '한로'), array('11월', '입동'), array('12월', '대설'), array('1월', '소한'),
    );

    /** 띠 월운: 단계(2 좋음 / 1 보통 / 0 주의)별 문장. 달마다 돌려 써서 한 페이지 안에서 겹치지 않게 */
    const ZMONTH = array(
        2 => array('흐름이 받쳐 줘요. 미뤄 둔 연락이나 제안을 꺼내기 좋은 달입니다.', '함께하는 일이 잘 풀려요. 약속과 계약을 잡기 좋습니다.',
            '작은 시도에 반응이 옵니다. 새로 시작해 보세요.', '도와주는 사람이 보여요. 혼자 하지 말고 부탁해 보세요.', '결과를 정리해 보여 주기 좋은 달이에요.'),
        1 => array('평소 속도를 지키면 충분한 달이에요.', '큰 변화보다 하던 일을 마무리하기 좋습니다.', '정리와 점검에 시간을 쓰세요. 다음 달이 편해져요.',
            '배우고 알아보기에 알맞은 달입니다.', '생활 리듬을 다시 맞추면 컨디션이 올라와요.', '가까운 사람과 시간을 보내며 힘을 채우세요.',
            '지출 내역을 한 번 훑어보기 좋은 때예요.', '새 일을 벌이기보다 관찰하는 편이 낫습니다.'),
        0 => array('서두르면 실수가 나기 쉬워요. 일정에 여유를 두세요.', '말이 어긋나기 쉬운 달이에요. 중요한 이야기는 글로도 남기세요.',
            '큰 결정과 지출은 한 번 더 미뤄 살펴보세요.', '무리한 약속을 줄이고 몸을 먼저 챙기세요.', '예상 밖의 변경이 있을 수 있어요. 대안을 하나 준비해 두세요.'),
    );

    /** 띠 월운에 덧붙이는 관심사: (내 띠 오행 - 그달 오행) mod 5 → 같은 해에 겹치지 않게 4가지 */
    const ZFOCUS = array(
        0 => array('나와 비슷한 처지나 목표를 가진 사람이 눈에 들어와요. 비교하기보다 정보를 나누면 서로에게 힘이 됩니다.',
            '내 주장이 평소보다 또렷해지는 때예요. 혼자 정하기 전에 함께하는 사람의 생각을 먼저 물어보세요.',
            '친구나 동료와의 약속이 늘 수 있어요. 어울리는 비용과 시간의 한도를 미리 정해 두면 편합니다.',
            '스스로 해내고 싶은 마음이 커져요. 맡을 몫을 분명히 하면 괜한 신경전을 피할 수 있습니다.'),
        1 => array('배우고 도움받는 일이 중심이 돼요. 모르는 것은 혼자 붙잡지 말고 먼저 물어보세요.',
            '문서, 신청, 예약처럼 서류가 오가는 일을 처리하기 좋아요. 기한과 조건을 함께 확인하세요.',
            '윗사람이나 경험 많은 사람의 한마디가 길잡이가 됩니다. 조언을 들으면 고맙다는 말을 꼭 전하세요.',
            '쉬면서 채우는 시간이 필요해요. 책 한 권, 강의 하나처럼 나를 위한 입력을 늘려 보세요.'),
        2 => array('해야 할 일과 책임이 늘기 쉬워요. 급한 것과 중요한 것을 나눠 순서를 정하세요.',
            '평가받거나 규칙을 지켜야 하는 상황이 생겨요. 마감과 약속 시간을 넉넉히 잡는 것이 안전합니다.',
            '몸과 마음의 긴장이 높아질 수 있어요. 일정 사이에 숨 돌릴 틈을 먼저 넣어 두세요.',
            '남의 부탁까지 떠안기 쉬운 때예요. 감당할 수 있는 만큼만 답하는 것도 책임입니다.'),
        3 => array('돈과 결과를 챙기는 일이 중심이 돼요. 받을 것과 낼 것을 한 번 정리해 보세요.',
            '손에 잡히는 성과를 만들기 좋은 때예요. 벌여 둔 일 하나를 골라 끝까지 마쳐 보세요.',
            '사고 싶은 것과 해 보고 싶은 것이 늘어요. 예산을 정하고 움직이면 후회가 없습니다.',
            '직접 발로 뛰는 만큼 얻는 흐름이에요. 연락과 방문을 미루지 마세요.'),
        4 => array('생각을 꺼내 보이는 일이 잘 맞아요. 제안, 발표, 글쓰기처럼 표현할 기회를 만들어 보세요.',
            '베풀고 챙기는 일이 많아져요. 좋은 마음이 부담이 되지 않게 상대가 원하는지 먼저 살피세요.',
            '새로운 취미나 시도에 눈이 갑니다. 작게 해 보고 맞는지 확인해 보세요.',
            '말이 많아지는 만큼 실수도 생기기 쉬워요. 중요한 메시지는 보내기 전에 한 번 더 읽어 보세요.'),
    );
    const ZHARMONY = array('내 띠와 합이 드는 달이라 사람과의 호흡이 특히 잘 맞아요.', '내 띠와 삼합을 이루는 달이라 뜻이 맞는 사람을 만나기 좋아요.', '삼합의 흐름이 이어져 미뤄 둔 협력을 다시 꺼내기 좋습니다.');
    const ZCLASH = '내 띠와 마주 보는 충의 달이에요. 이동, 변경, 의견 차이가 생기기 쉬우니 되돌리기 어려운 결정은 다음 달로 넘겨 보세요.';

    /** 절기월마다의 생활 팁 (MONTHS 와 같은 순서) */
    const SEASON = array(
        '이달의 실천: 올해 목표를 세 줄로 적고, 첫 번째 행동의 날짜를 달력에 표시해 보세요.',
        '이달의 실천: 책상과 휴대폰을 정리하고, 봄을 맞아 미뤄 둔 연락 하나를 해 보세요.',
        '이달의 실천: 바깥 공기를 쐬며 걷는 시간을 늘리고, 연초 계획 가운데 안 맞는 것은 고쳐 쓰세요.',
        '이달의 실천: 가족·가까운 사람에게 고마움을 표현하고, 기념일 지출은 미리 정해 두세요.',
        '이달의 실천: 상반기에 한 일을 중간 점검하고, 장마와 더위 전에 건강 검진을 챙겨 보세요.',
        '이달의 실천: 더위에 지치지 않게 잠자는 시간을 지키고, 휴가 계획을 미리 확정하세요.',
        '이달의 실천: 푹 쉰 뒤 하반기 목표를 다시 정하고, 구독과 자동 결제를 점검해 보세요.',
        '이달의 실천: 선선해지는 때에 배움 하나를 새로 시작하고, 명절 전후의 일정은 여유 있게 잡으세요.',
        '이달의 실천: 올해 안에 끝낼 일을 골라 마감일을 정하고, 환절기 옷차림에 신경 쓰세요.',
        '이달의 실천: 연말정산에 필요한 서류를 챙기고, 한 해 동안 도와준 사람의 이름을 적어 보세요.',
        '이달의 실천: 올해의 잘한 일 세 가지를 기록하고, 송년 약속은 감당할 만큼만 잡으세요.',
        '이달의 실천: 지난 일 년을 결산하고, 다음 해로 가져갈 것과 두고 갈 것을 나눠 보세요.',
    );

    /** 일간 월운: 그달 천간의 십신별 [단계, 문장 2가지] */
    const GMONTH = array(
        '비견' => array(1, array('내 힘으로 해내려는 마음이 커져요. 일에서는 혼자 맡는 과제에 집중력이 좋고, 사람 관계에서는 고집이 부딪힐 수 있습니다. 동료와 역할을 나누면 훨씬 수월해요.',
            '나와 비슷한 사람과 얽히는 일이 늘어요. 함께하면 든든하지만 몫을 나눌 때는 기준이 필요합니다. 돈은 쓰는 만큼 바로 기록해 두세요.')),
        '겁재' => array(0, array('경쟁과 지출이 늘기 쉬워요. 충동적인 결제와 내기, 분위기에 휩쓸린 투자는 피하세요. 빌려주는 돈은 신중해야 합니다.',
            '남이 가진 것이 커 보이는 때예요. 비교에 흔들리면 판단이 급해집니다. 큰 결정은 다음 달로 미루고 지금 가진 것을 지키세요.')),
        '식신' => array(2, array('여유 속에서 결과물이 나와요. 만들고 즐기기 좋은 달이라 취미, 창작, 요리, 모임이 모두 잘 맞습니다. 일에서는 꾸준히 해 온 것이 반응을 얻어요.',
            '마음이 편해지고 먹을 복, 사람 복이 따릅니다. 새 아이디어를 작게 시험해 보세요. 너무 느긋해 마감을 놓치지만 않으면 됩니다.')),
        '상관' => array(1, array('아이디어는 번뜩이지만 말이 앞설 수 있어요. 발표와 창작에는 좋고, 윗사람과의 대화에서는 표현을 한 번 다듬는 편이 좋습니다.',
            '틀에 박힌 것이 답답하게 느껴져요. 바꾸고 싶다면 대안을 먼저 준비하세요. 계약서와 규정은 평소보다 꼼꼼히 읽으세요.')),
        '편재' => array(2, array('활동 범위가 넓어지고 기회가 보여요. 영업, 새 만남, 부수입 시도에 좋은 달입니다. 다만 범위와 금액을 정해 두고 도전하세요.',
            '돈과 사람의 흐름이 빨라져요. 연락이 오면 일단 이야기를 들어 보세요. 들어온 것의 일부는 바로 따로 챙겨 두면 좋습니다.')),
        '정재' => array(2, array('성실함이 실속으로 돌아와요. 저축, 정산, 계약처럼 꼼꼼함이 필요한 일에 알맞습니다. 가까운 사람과의 관계도 안정적이에요.',
            '계획한 대로 움직일수록 남는 것이 커지는 달이에요. 밀린 영수증과 가계부를 정리하고, 필요한 지출은 비교해 보고 결정하세요.')),
        '편관' => array(0, array('압박이 커질 수 있어요. 갑작스러운 일이나 까다로운 요청이 올 수 있으니 일을 쪼개고 휴식 시간을 먼저 확보하세요.',
            '몸과 마음이 쉽게 지치는 때예요. 무리한 약속은 정중히 거절하고, 운전과 이동할 때 서두르지 마세요.')),
        '정관' => array(2, array('평가와 약속에서 신뢰를 얻어요. 면접, 보고, 신청처럼 공식적인 일을 처리하기 좋습니다. 단정한 태도가 점수가 돼요.',
            '맡은 책임을 해내면 인정이 따라오는 달이에요. 관계에서도 진지한 이야기를 나누기 좋습니다. 시간 약속을 특히 지키세요.')),
        '편인' => array(1, array('생각이 깊어지는 달이에요. 조사, 연구, 기획에는 좋지만 걱정으로 번지기 쉽습니다. 실행할 날짜를 정해 두세요.',
            '혼자 있는 시간이 필요해져요. 충분히 쉬되 연락을 모두 끊지는 마세요. 낯선 제안은 근거를 확인한 뒤 움직이세요.')),
        '정인' => array(2, array('도움과 배움이 들어와요. 문서, 시험, 상담에 좋은 흐름입니다. 어른이나 선배에게 조언을 구해 보세요.',
            '마음이 안정되고 뒷받침이 느껴지는 달이에요. 계약과 승인 절차가 순조로운 편입니다. 배운 것을 정리해 두면 오래 남아요.')),
    );

    /** 출생연도 천간과 그해 천간의 오행 관계((그해 - 나) mod 5). {오행} 은 그해 천간의 기운 */
    const BIRTH_LINE = array(
        1 => '타고난 기운이 올해의 {오행} 기운을 살려 주는 관계라, 쌓아 둔 것을 밖으로 펼치는 흐름이에요. 아는 것을 나누고 솜씨를 보여 줄 기회가 늘어납니다. 에너지를 많이 쓰는 만큼 쉬는 시간을 일정에 먼저 넣어 두세요.',
        0 => '올해와 같은 {오행} 기운이라 의욕과 자신감이 올라와요. 뜻이 맞는 사람을 만나기 좋지만 경쟁심과 고집도 함께 커집니다. 겨루기보다 협력할 일을 고르면 추진력이 큰 힘이 돼요.',
        4 => '올해의 {오행} 기운이 뒤를 받쳐 주는 관계예요. 배움, 문서, 계약, 주변의 도움을 활용하기 좋습니다. 받기만 하지 말고 배운 것을 직접 써 보면 흐름이 더 살아나요.',
        3 => '올해의 {오행} 기운이 나를 다듬는 관계라 책임과 평가가 늘어요. 절차와 약속을 지키면 인정으로 이어지고, 대충 넘긴 일은 다시 돌아오기 쉽습니다. 무리하지 말고 건강을 함께 챙기세요.',
        2 => '내가 올해의 {오행} 기운을 다루는 관계라 직접 움직여 성과를 거두는 흐름이에요. 돈이 되는 기회가 보일 수 있지만 욕심을 내면 일정과 지출이 함께 늘어납니다. 우선순위를 정하고 하나씩 거두세요.',
    );
    /** 연 나이 구간(하한)별 한 마디 */
    const AGE_LINE = array(
        70 => '이 나이대에는 건강과 일상의 리듬이 가장 큰 재산이에요. 낙상과 환절기를 조심하고, 정기 검진과 가벼운 걷기를 꾸준히 하세요. 가족에게 필요한 것을 먼저 말하면 마음이 편해집니다.',
        60 => '그동안의 경험이 빛을 보는 때예요. 새로 큰돈을 넣는 일은 신중히 하고 노후 자금의 흐름을 점검하세요. 모임이나 배움처럼 사람을 만나는 활동이 활력을 줍니다.',
        50 => '일의 다음 단계와 가족의 변화를 함께 생각하게 되는 시기예요. 은퇴 뒤의 생활을 숫자로 한 번 그려 보고, 혈압·혈당 같은 기본 검진을 챙기세요.',
        40 => '책임이 가장 무거운 시기라 나를 돌보는 일이 뒤로 밀리기 쉬워요. 대출과 보험, 교육비 같은 큰 지출을 정리하고 일주일에 두 번은 몸을 움직이세요.',
        30 => '경력과 생활의 기반을 다지는 때예요. 당장의 연봉보다 쌓이는 실력과 사람을 보고 고르세요. 목돈 만들기 계획을 세우기에 좋은 나이입니다.',
        20 => '해 보는 것이 곧 자산이 되는 시기예요. 완벽한 선택을 기다리기보다 작게 경험해 보고 방향을 고치세요. 저축은 금액보다 습관이 먼저입니다.',
        0 => '배우고 친구를 사귀며 나를 알아 가는 때예요. 점수와 비교에 지치지 않게 좋아하는 것 하나를 꾸준히 해 보세요. 잠을 충분히 자는 것이 실력에도 도움이 됩니다.',
    );
    const ELEMENT_WORD = array('목' => '나무', '화' => '불', '토' => '흙', '금' => '쇠', '수' => '물');

    /** 문구 파일이 있는 해 (오래된 순) */
    public static function years()
    {
        static $years = NULL;
        if ($years === NULL) {
            $years = array();
            foreach ((array) glob(APPPATH . 'config/newyear_*.php') as $f) {
                if (preg_match('/newyear_(\d{4})\.php$/', $f, $m)) $years[] = (int) $m[1];
            }
            sort($years);
        }
        return $years;
    }

    /** 메뉴·링크가 가리키는 해: 문구가 있는 가장 최근 해 */
    public static function latest() { $y = self::years(); return $y ? end($y) : 0; }

    /** 그해의 간지 정보 */
    public static function info($year)
    {
        $s = ($year - 4) % 10; $b = ($year - 4) % 12;
        $el = Fortune_daily::STEM_ELEMENT[$s];
        return array(
            'year' => $year, 'stem' => $s, 'branch' => $b,
            'name' => Fortune_daily::STEMS[$s] . Fortune_daily::BRANCHES[$b],
            'hanja' => Fortune_daily::STEMS_HANJA[$s] . Fortune_daily::BRANCHES_HANJA[$b],
            'color' => self::COLORS[$el], 'animal' => Fortune_daily::ZODIAC[$b], 'emoji' => self::EMOJI[$b],
        );
    }

    /** 삼재인 띠와 단계. @return array('stage' => 들삼재|눌삼재|날삼재, 'zodiac' => 띠 번호 3개) 해마다 반드시 한 무리가 있음 */
    public static function samjae($year)
    {
        $b = ($year - 4) % 12;
        // [띠 무리(삼합), 삼재가 드는 세 해의 지지]
        $groups = array(
            array(array(8, 0, 4), array(2, 3, 4)), array(array(5, 9, 1), array(11, 0, 1)),
            array(array(2, 6, 10), array(8, 9, 10)), array(array(11, 3, 7), array(5, 6, 7)),
        );
        foreach ($groups as $g) {
            $k = array_search($b, $g[1], TRUE);
            if ($k !== FALSE) return array('stage' => array('들삼재', '눌삼재', '날삼재')[$k], 'zodiac' => $g[0]);
        }
        return NULL;
    }

    private static function month_pillar($year, $i)
    {
        $stem = (($year - 4) % 10 % 5) * 2 + 2;   // 인월의 천간 (년간에 따라 정해짐)
        return array('stem' => ($stem + $i) % 10, 'branch' => (2 + $i) % 12);
    }

    private static function element_index($e) { return Fortune_daily::EI[$e]; }

    private static function month_label($year, $i) { return ($i === 11 ? ($year + 1) . '년 ' : '') . self::MONTHS[$i][0]; }

    /** 띠(0~11)의 월별 흐름: array(label, term, pillar, level, text) × 12 */
    public static function zodiac_months($year, $b)
    {
        $out = array();
        $used = array(0 => 0, 1 => 0, 2 => 0);
        $focus = array(0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0);
        $harmony = 0;
        foreach (self::MONTHS as $i => $m) {
            $p = self::month_pillar($year, $i);
            $rel = Fortune_daily::branch_relation($b, $p['branch']);
            $mine = self::element_index(Fortune_daily::BRANCH_ELEMENT[$b]);
            $theirs = self::element_index(Fortune_daily::BRANCH_ELEMENT[$p['branch']]);
            $d = ($mine - $theirs + 5) % 5;   // 1: 그달이 나를 도움, 2: 그달이 나를 누름
            if ($rel === '충') $level = 0;
            elseif ($rel === '합' || $rel === '삼합' || $d === 1) $level = 2;
            elseif ($d === 2) $level = 0;
            else $level = 1;
            $pool = self::ZMONTH[$level];
            $text = $pool[($b + $used[$level]++) % count($pool)] . ' ' . self::ZFOCUS[$d][$focus[$d]++ % 4];
            if ($rel === '충') $text .= "\n" . self::ZCLASH;
            elseif ($rel === '합') $text .= "\n" . self::ZHARMONY[0];
            elseif ($rel === '삼합') $text .= "\n" . self::ZHARMONY[1 + $harmony++ % 2];
            $out[] = array(self::month_label($year, $i), $m[1], self::pillar_name($p), $level, $text . "\n" . self::SEASON[$i]);
        }
        return $out;
    }

    /** 일간(0~9)의 월별 흐름 */
    public static function stem_months($year, $s)
    {
        $out = array();
        $seen = array();
        foreach (self::MONTHS as $i => $m) {
            $p = self::month_pillar($year, $i);
            $god = Fortune_daily::ten_god($s, $p['stem']);
            $g = self::GMONTH[$god];
            $n = isset($seen[$god]) ? $seen[$god] : 0;
            $seen[$god] = $n + 1;
            $out[] = array(self::month_label($year, $i), $m[1], self::pillar_name($p), $g[0], $g[1][$n % 2] . "\n" . self::SEASON[$i]);
        }
        return $out;
    }

    private static function pillar_name($p) { return Fortune_daily::STEMS[$p['stem']] . Fortune_daily::BRANCHES[$p['branch']]; }

    private static function age_line($age)
    {
        foreach (self::AGE_LINE as $from => $text) if ($age >= $from) return $text;
        return '';
    }

    /** 띠의 출생연도별 풀이: array(year, age(연 나이), pillar, text) */
    public static function birth_years($year, $b)
    {
        $out = array();
        $now = Fortune_daily::STEM_ELEMENT[($year - 4) % 10];
        for ($y = $year - 79; $y <= $year - 12; $y++) {
            if ((($y - 4) % 12) !== $b) continue;
            $stem = ($y - 4) % 10;
            $d = (Fortune_daily::EI[$now] - Fortune_daily::EI[Fortune_daily::STEM_ELEMENT[$stem]] + 5) % 5;
            $out[] = array($y, $year - $y, Fortune_daily::STEMS[$stem] . Fortune_daily::BRANCHES[$b], str_replace('{오행}', self::ELEMENT_WORD[$now], self::BIRTH_LINE[$d]) . "\n" . self::age_line($year - $y));
        }
        return $out;
    }
}
