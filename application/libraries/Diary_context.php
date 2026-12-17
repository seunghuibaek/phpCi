<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 이야기의 맥락: 기분(회원이 직접 선택) + 주제(본문에서 키워드로 자동 추출) + 기간별 요약 문장.
 * - 모두 서버 안에서 규칙(사전)으로만 처리합니다. 이야기 내용을 외부 서비스로 보내지 않습니다.
 * - 주제는 '단어가 여러 번/강한 단어가 나올 때'만 붙여 오탐을 줄입니다. (문장의 의미까지 이해하지는 못함)
 */
class Diary_context
{
    /** 기분: 키 => array(이모지, 표시 이름, '가장 많았던 기분' 문장에 쓸 표현) */
    private static $moods = array(
        'happy'   => array('😄', '좋음', '기분 좋은 날'),
        'excited' => array('🥰', '설렘', '설레는 날'),
        'soso'    => array('🙂', '보통', '평온한 날'),
        'tired'   => array('😴', '피곤', '피곤한 날'),
        'sad'     => array('😢', '슬픔', '마음이 가라앉은 날'),
        'angry'   => array('😠', '화남', '속상하고 화가 난 날'),
    );

    /**
     * 주제: 이름 => array(아이콘, array(키워드 => 가중치))
     * 가중치 2 = 그 단어만으로도 주제로 볼 만한 강한 단어, 1 = 흔히 쓰여 두 번 이상 나와야 의미 있는 약한 단어
     * 합계가 THRESHOLD 이상이면 그 주제로 판단합니다.
     */
    private static $topics = array(
        '여행' => array('✈️', array('여행' => 2, '공항' => 2, '비행기' => 2, '호텔' => 2, '숙소' => 2, '관광' => 2, '해외' => 1, '제주' => 2, '출국' => 2, '입국' => 2, '캐리어' => 2, '기차' => 1, '렌터카' => 2, '펜션' => 2, '리조트' => 2, '바다' => 1, '여행지' => 2, '게스트하우스' => 2)),
        '캠핑·나들이' => array('⛺', array('캠핑' => 2, '텐트' => 2, '피크닉' => 2, '나들이' => 2, '소풍' => 2, '글램핑' => 2, '야영' => 2, '공원' => 1, '단풍' => 1, '벚꽃' => 1)),
        '음식·맛집' => array('🍽️', array('맛집' => 2, '맛있' => 1, '먹었' => 1, '점심' => 1, '저녁' => 1, '아침밥' => 1, '카페' => 1, '커피' => 1, '요리' => 2, '레시피' => 2, '디저트' => 2, '브런치' => 2, '배달' => 1, '식당' => 1, '고기' => 1, '라면' => 1, '케이크' => 1)),
        '운동' => array('💪', array('운동' => 2, '헬스' => 2, '러닝' => 2, '조깅' => 2, '등산' => 2, '수영' => 2, '요가' => 2, '필라테스' => 2, '산책' => 1, '자전거' => 1, '축구' => 1, '농구' => 1, '야구' => 1, '테니스' => 1, '스트레칭' => 1)),
        '가족' => array('👨‍👩‍👧', array('가족' => 2, '엄마' => 1, '아빠' => 1, '부모님' => 2, '아들' => 1, '딸' => 1, '동생' => 1, '할머니' => 1, '할아버지' => 1, '남편' => 1, '아내' => 1, '아이' => 1, '조카' => 1, '어머니' => 1, '아버지' => 1, '누나' => 1, '언니' => 1, '오빠' => 1)),
        '친구·만남' => array('🧑‍🤝‍🧑', array('친구' => 2, '모임' => 2, '동창' => 2, '약속' => 1, '만났' => 1, '술자리' => 2, '회식' => 2, '수다' => 1, '소개팅' => 2, '데이트' => 2, '연인' => 1)),
        '일·직장' => array('💼', array('회사' => 2, '출근' => 2, '퇴근' => 2, '회의' => 2, '야근' => 2, '업무' => 2, '프로젝트' => 2, '상사' => 1, '팀장' => 1, '동료' => 1, '발표' => 1, '보고서' => 2, '출장' => 2, '면접' => 2, '월급' => 1, '거래처' => 2)),
        '공부' => array('📚', array('공부' => 2, '시험' => 2, '수업' => 2, '과제' => 2, '도서관' => 2, '학원' => 2, '자격증' => 2, '강의' => 2, '숙제' => 2, '학교' => 1, '시험공부' => 2, '독서실' => 2, '토익' => 2)),
        '문화·취미' => array('🎬', array('영화' => 2, '드라마' => 2, '독서' => 2, '음악' => 1, '콘서트' => 2, '게임' => 2, '전시' => 2, '공연' => 2, '뮤지컬' => 2, '넷플릭스' => 2, '노래' => 1, '그림' => 1, '사진' => 1, '책을' => 1, '웹툰' => 2, '유튜브' => 1, '악기' => 2)),
        '건강' => array('🏥', array('병원' => 2, '감기' => 2, '아파' => 1, '아팠' => 1, '두통' => 2, '약을' => 1, '몸살' => 2, '열이' => 1, '컨디션' => 1, '진료' => 2, '치과' => 2, '검진' => 2, '주사' => 1, '수술' => 2)),
        '쇼핑' => array('🛍️', array('쇼핑' => 2, '샀' => 1, '구매' => 2, '택배' => 1, '주문' => 1, '세일' => 2, '할인' => 1, '백화점' => 2, '마트' => 1, '장을' => 1, '선물' => 1, '옷을' => 1)),
        '기념일·행사' => array('🎉', array('생일' => 2, '결혼' => 2, '기념일' => 2, '졸업' => 2, '명절' => 2, '추석' => 2, '설날' => 2, '크리스마스' => 2, '돌잔치' => 2, '파티' => 2, '축하' => 1, '청첩장' => 2, '입학' => 2)),
        '날씨' => array('🌦️', array('날씨' => 2, '비가' => 1, '눈이' => 1, '더웠' => 1, '추웠' => 1, '맑았' => 1, '흐렸' => 1, '장마' => 2, '태풍' => 2, '폭염' => 2, '한파' => 2, '미세먼지' => 2, '바람이' => 1)),
    );

    const THRESHOLD = 2;      // 주제로 인정하는 점수
    const MAX_TOPICS = 3;     // 글 하나에 붙는 주제 수

    // ------------------------------------------------------------ 기분
    public static function moods() { return self::$moods; }

    /** 허용된 기분 키면 그대로, 아니면 NULL */
    public static function mood_or_null($key)
    {
        $key = (string) $key;
        return isset(self::$moods[$key]) ? $key : NULL;
    }

    public static function mood_label($key)
    {
        return isset(self::$moods[$key]) ? self::$moods[$key][0] . ' ' . self::$moods[$key][1] : '';
    }

    // ------------------------------------------------------------ 주제
    public static function topic_names() { return array_keys(self::$topics); }

    public static function topic_icon($name) { return isset(self::$topics[$name]) ? self::$topics[$name][0] : '🏷️'; }

    public static function is_topic($name) { return isset(self::$topics[(string) $name]); }

    /**
     * 글(제목+본문 글자)에서 주제 찾기. 점수 높은 순으로 최대 MAX_TOPICS 개.
     * @return string 쉼표로 이은 주제 이름 (없으면 '')
     */
    public static function detect_topics($text)
    {
        $text = (string) $text;
        if (mb_strlen($text) < 4) return '';
        $scores = array();
        foreach (self::$topics as $name => $def) {
            $score = 0;
            foreach ($def[1] as $kw => $w) {
                $n = substr_count($text, $kw);
                if ($n > 0) $score += $w * min($n, 3); // 같은 단어를 반복해도 한 단어당 최대 3번까지만 인정
            }
            if ($score >= self::THRESHOLD) $scores[$name] = $score;
        }
        arsort($scores);
        return implode(',', array_slice(array_keys($scores), 0, self::MAX_TOPICS));
    }

    /** 'a,b' -> array('a','b') (허용된 주제 이름만) */
    public static function topic_list($csv)
    {
        $out = array();
        foreach (explode(',', (string) $csv) as $t) {
            $t = trim($t);
            if ($t !== '' && isset(self::$topics[$t])) $out[] = $t;
        }
        return $out;
    }

    // ------------------------------------------------------------ 기간 요약
    /**
     * @param array  $rows  각 행: mood, topics (이야기 한 편씩)
     * @param string $label '이번 달', '2026년 11월', '2026년' 등
     * @return array|NULL  이야기가 없으면 NULL
     */
    public static function summarize($rows, $label)
    {
        $total = count($rows);
        if ($total === 0) return NULL;

        $mc = array(); $tc = array(); $with_mood = 0;
        foreach ($rows as $r) {
            if (! empty($r['mood']) && isset(self::$moods[$r['mood']])) { $mc[$r['mood']] = (isset($mc[$r['mood']]) ? $mc[$r['mood']] : 0) + 1; $with_mood++; }
            foreach (self::topic_list(isset($r['topics']) ? $r['topics'] : '') as $t) $tc[$t] = (isset($tc[$t]) ? $tc[$t] : 0) + 1;
        }
        arsort($mc); arsort($tc);

        $lines = array();
        $lines[] = $label . '은 이야기를 ' . $total . '편 썼어요.';

        if ($tc) {
            $names = array_keys($tc);
            $top = $names[0];
            $line = '「' . $top . '」 이야기가 가장 많았어요 (' . $tc[$top] . '편).';
            if (isset($names[1])) $line .= ' 「' . $names[1] . '」 이야기도 있었어요 (' . $tc[$names[1]] . '편).';
            $lines[] = $line;
        }
        if ($mc) {
            $keys = array_keys($mc);
            $top = $keys[0];
            $tie = isset($keys[1]) && $mc[$keys[1]] === $mc[$top];
            $lines[] = $tie
                ? self::$moods[$top][2] . '과 ' . self::$moods[$keys[1]][2] . '이 비슷하게 많았어요.'
                : self::$moods[$top][2] . '이 가장 많았어요 (' . $mc[$top] . '편).';
        }
        if (! $tc && ! $mc) $lines[] = '기분을 고르면 기간별 기분 흐름도 함께 보여 드려요.';

        return array('label' => $label, 'total' => $total, 'moods' => $mc, 'topics' => $tc, 'lines' => $lines, 'with_mood' => $with_mood);
    }
}
