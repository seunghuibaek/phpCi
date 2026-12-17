/**
 * 사주(四柱) 계산 엔진 — 외부 의존성 없음, 브라우저/Node 공용.
 *
 * - 일주: 율리우스 일수(JDN) 기반 60갑자 순환
 * - 년주/월주: 태양 황경(절기) 기준. 입춘(315°)에서 해가 바뀌고, 30°마다 월이 바뀜
 * - 시주: 2시간 단위. 일간으로 시간(時干) 결정
 * - 입력은 한국 표준시(KST, UTC+9)의 양력 날짜/시각
 *
 * 한계: 태양 황경은 근사식(오차 약 ±0.01°, 시간으로 10~15분)이므로 절기 경계 ±15분 이내
 * 출생은 틀릴 수 있습니다. 천문연 API의 24절기 시각과 대조해 보정 예정.
 */

export const STEMS = ['갑', '을', '병', '정', '무', '기', '경', '신', '임', '계']         ;
export const STEMS_HANJA = ['甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸']         ;
export const BRANCHES = ['자', '축', '인', '묘', '진', '사', '오', '미', '신', '유', '술', '해']         ;
export const BRANCHES_HANJA = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥']         ;
export const ZODIAC = ['쥐', '소', '호랑이', '토끼', '용', '뱀', '말', '양', '원숭이', '닭', '개', '돼지']         ;

                                                  
export const ELEMENTS            = ['목', '화', '토', '금', '수'];
export const STEM_ELEMENT            = ['목', '목', '화', '화', '토', '토', '금', '금', '수', '수'];
export const BRANCH_ELEMENT            = ['수', '토', '목', '목', '토', '화', '화', '토', '금', '금', '토', '수'];

                         
                      
                         
              
               
              
                
 

                             
               
                        
              
                     
                
                  
 

                                                                                      
                                                        
export const GOD_GROUPS             = ['비겁', '식상', '재성', '관성', '인성'];
const GODS          = [
  ['비견', '겁재'],
  ['식신', '상관'],
  ['편재', '정재'],
  ['편관', '정관'],
  ['편인', '정인'],
];
/** 지지의 본기(本氣) 천간 인덱스 — 십성 판정용 */
export const BRANCH_MAIN_STEM = [9, 5, 0, 1, 4, 2, 3, 5, 6, 7, 4, 8];

/** 일간(dayStem) 기준으로 본 다른 천간(otherStem)의 십성 */
export function tenGod(dayStem        , otherStem        )      {
  const d = mod(Math.floor(otherStem / 2) - Math.floor(dayStem / 2), 5);
  const samePolarity = dayStem % 2 === otherStem % 2;
  return GODS[d][samePolarity ? 0 : 1];
}

export function godGroup(g     )           {
  return GOD_GROUPS[GODS.findIndex((a) => a.includes(g))];
}

/** 지지 관계: 같음 / 충(정반대) / 육합 / 삼합 / 없음 */
                                                            
const SIX_HARMONY = [[0, 1], [2, 11], [3, 10], [4, 9], [5, 8], [6, 7]];
const TRIPLE = [[8, 0, 4], [11, 3, 7], [2, 6, 10], [5, 9, 1]];
export function branchRelation(a        , b        )                 {
  if (a === b) return '같음';
  if (mod(a - b, 12) === 6) return '충';
  if (SIX_HARMONY.some(([x, y]) => (x === a && y === b) || (x === b && y === a))) return '합';
  if (TRIPLE.some((g) => g.includes(a) && g.includes(b))) return '삼합';
  return null;
}

                                       

                             
                    
                                    
                                      
                                     
                     
                     
                    
               
                
              
                        
                      
                  
                 
               
                            
                                       
                                        
 

const mod = (n        , m        ) => ((n % m) + m) % m;

function makePillar(stem        , branch        )         {
  return {
    stem,
    branch,
    name: STEMS[stem] + BRANCHES[branch],
    hanja: STEMS_HANJA[stem] + BRANCHES_HANJA[branch],
  };
}

/** 60갑자 인덱스(0=갑자) → 간지 */
export function pillarFromIndex(i        )         {
  const n = mod(i, 60);
  return makePillar(n % 10, n % 12);
}

/** 달력 날짜의 율리우스 일수(정수, 정오 기준) */
function julianDayNumber(y        , m        , d        )         {
  const ms = Date.UTC(y, m - 1, d);
  return Math.round(ms / 86400000) + 2440588;
}

/** 일진(일주). 1900-01-01 = 갑술일(10) 기준 */
export function dayPillar(y        , m        , d        )         {
  return pillarFromIndex(julianDayNumber(y, m, d) - 2415021 + 10);
}

/** KST 시각의 태양 겉보기 황경(도). Meeus 근사식 */
export function sunLongitude(y        , m        , d        , h = 12, min = 0)         {
  const utcMs = Date.UTC(y, m - 1, d, h, min) - 9 * 3600 * 1000;
  const jd = utcMs / 86400000 + 2440587.5;
  const T = (jd - 2451545.0) / 36525;
  const rad = Math.PI / 180;
  const L0 = 280.46646 + 36000.76983 * T + 0.0003032 * T * T;
  const M = (357.52911 + 35999.05029 * T - 0.0001537 * T * T) * rad;
  const C =
    (1.914602 - 0.004817 * T - 0.000014 * T * T) * Math.sin(M) +
    (0.019993 - 0.000101 * T) * Math.sin(2 * M) +
    0.000289 * Math.sin(3 * M);
  const omega = (125.04 - 1934.136 * T) * rad;
  return mod(L0 + C - 0.00569 - 0.00478 * Math.sin(omega), 360);
}

function assertValidDate(i            )       {
  const dt = new Date(Date.UTC(i.year, i.month - 1, i.day));
  const ok =
    Number.isInteger(i.year) &&
    i.year >= 1900 &&
    i.year <= 2100 &&
    dt.getUTCFullYear() === i.year &&
    dt.getUTCMonth() === i.month - 1 &&
    dt.getUTCDate() === i.day;
  if (!ok) throw new RangeError('유효하지 않은 날짜입니다 (지원 범위: 1900~2100년).');
  if (i.hour !== undefined && !(Number.isInteger(i.hour) && i.hour >= 0 && i.hour <= 23)) {
    throw new RangeError('시는 0~23 사이여야 합니다.');
  }
  if (i.minute !== undefined && !(Number.isInteger(i.minute) && i.minute >= 0 && i.minute <= 59)) {
    throw new RangeError('분은 0~59 사이여야 합니다.');
  }
}

export function calcSaju(input            )             {
  assertValidDate(input);
  const { year, month, day } = input;
  const hasTime = input.hour !== undefined;
  const hour = input.hour ?? 12;
  const minute = input.minute ?? 0;

  // 월주: 황경 315°(입춘)부터 30°씩 인월(寅)→묘월→...→축월
  const lon = sunLongitude(year, month, day, hour, minute);
  const monthIdx = Math.floor(mod(lon - 315, 360) / 30); // 0 = 인월
  const monthBranch = (2 + monthIdx) % 12;

  // 년주: 1~2월에 자월/축월(monthIdx 10,11)이면 아직 전년도(입춘 전)
  const sajuYear = month <= 2 && monthIdx >= 10 ? year - 1 : year;
  const yearPillar = pillarFromIndex(sajuYear - 4);

  // 월간: 인월의 천간 = (년간 % 5) * 2 + 2
  const monthStem = ((yearPillar.stem % 5) * 2 + 2 + monthIdx) % 10;
  const monthPillar = makePillar(monthStem, monthBranch);

  const dayP = dayPillar(year, month, day);

  let hourPillar                = null;
  if (hasTime) {
    const hourBranch = Math.floor((hour * 60 + minute + 60) / 120) % 12; // 23:00~00:59 = 자시
    // 23시대(야자시)는 시간(時干)을 다음 날 일간 기준으로 계산, 일주는 당일 유지
    const stemBase = hour === 23 ? (dayP.stem + 1) % 10 : dayP.stem;
    const hourStem = ((stemBase % 5) * 2 + hourBranch) % 10;
    hourPillar = makePillar(hourStem, hourBranch);
  }

  const pillars = [yearPillar, monthPillar, dayP, ...(hourPillar ? [hourPillar] : [])];
  const elementCount                          = { 목: 0, 화: 0, 토: 0, 금: 0, 수: 0 };
  for (const p of pillars) {
    elementCount[STEM_ELEMENT[p.stem]]++;
    elementCount[BRANCH_ELEMENT[p.branch]]++;
  }

  // 십성 분포와 신강/신약
  const godGroups                           = { 비겁: 0, 식상: 0, 재성: 0, 관성: 0, 인성: 0 };
  const others = [
    ...[yearPillar, monthPillar, ...(hourPillar ? [hourPillar] : [])].map((p) => p.stem),
    ...pillars.map((p) => BRANCH_MAIN_STEM[p.branch]),
  ];
  for (const s of others) godGroups[godGroup(tenGod(dayP.stem, s))]++;
  const monthGroup = godGroup(tenGod(dayP.stem, BRANCH_MAIN_STEM[monthPillar.branch]));
  const support = godGroups.비겁 + godGroups.인성 + (monthGroup === '비겁' || monthGroup === '인성' ? 1.5 : 0);
  const ratio = support / (others.length + 1.5);
  const strength           = ratio >= 0.55 ? '강' : ratio <= 0.4 ? '약' : '중';

  return {
    input,
    godGroups,
    strength,
    dayBranchGod: tenGod(dayP.stem, BRANCH_MAIN_STEM[dayP.branch]),
    year: yearPillar,
    month: monthPillar,
    day: dayP,
    hour: hourPillar,
    zodiac: ZODIAC[yearPillar.branch],
    dayMasterElement: STEM_ELEMENT[dayP.stem],
    elementCount,
  };
}
