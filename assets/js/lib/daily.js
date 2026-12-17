/** 오늘의 운세: 일진(오늘의 간지)과 나의 사주/띠의 관계로 계산 (오락용) */
import {
  BRANCHES,
  BRANCH_ELEMENT,
  STEM_ELEMENT,
  ZODIAC,
  branchRelation,
  dayPillar,
  godGroup,
  pillarFromIndex,
  tenGod,
} from './saju.js';
                                                                  
                                         
import { renderExtraHTML } from './daily-extra.js';
import { renderSignHTML } from './sign.js';

                      
               
                
              
 

/** 한국 시간 기준 오늘 */
export function kstToday(now         = Date.now())      {
  const k = new Date(now + 9 * 3600 * 1000);
  return { year: k.getUTCFullYear(), month: k.getUTCMonth() + 1, day: k.getUTCDate() };
}

const esc = (s        ) =>
  s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] );
const clamp = (n        ) => Math.max(20, Math.min(98, Math.round(n)));
const mod = (n        , m        ) => ((n % m) + m) % m;
const ELEMENT_INDEX                          = { 목: 0, 화: 1, 토: 2, 금: 3, 수: 4 };

// ---------- 오늘의 기운 (모든 사람 공통) ----------

const STEM_VIBE = [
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
];

const LUCKY                                                                         = {
  목: { color: '초록색', numbers: '3, 8', direction: '동쪽' },
  화: { color: '붉은색', numbers: '2, 7', direction: '남쪽' },
  토: { color: '노란색', numbers: '5, 10', direction: '중앙' },
  금: { color: '흰색', numbers: '4, 9', direction: '서쪽' },
  수: { color: '검정·남색', numbers: '1, 6', direction: '북쪽' },
};

// ---------- 나의 오늘의 운세 (일간 vs 오늘의 십성) ----------

                    
                
               
                            
                                              
 

const GOD_DAILY                        = {
  비견: { title: '나를 닮은 기운의 날', text: '자신감과 주관이 또렷해지는 날입니다. 혼자 밀고 나가기에 좋지만 고집이 부딪힐 수 있으니 동료에게 양보 한마디를 건네 보세요.', s: [68, 50, 60, 65, 72] },
  겁재: { title: '경쟁과 지출을 조심할 날', text: '승부욕이 올라오는 날입니다. 충동구매와 내기, 보증은 피하고 한 템포 늦춰 생각하면 손실을 막을 수 있습니다.', s: [52, 35, 52, 58, 62] },
  식신: { title: '여유와 즐거움의 날', text: '맛있는 음식, 취미, 창작에서 기쁨을 얻는 날입니다. 마음의 여유가 좋은 아이디어와 인연을 불러옵니다.', s: [82, 72, 78, 75, 80] },
  상관: { title: '재능과 말이 빛나는 날', text: '아이디어가 번뜩이고 표현력이 살아납니다. 다만 직설적인 한마디가 오해를 살 수 있으니 말끝을 부드럽게 다듬으세요.', s: [70, 62, 66, 62, 66] },
  편재: { title: '기회와 활동의 날', text: '뜻밖의 수입이나 새로운 만남이 찾아오기 쉬운 날입니다. 움직일수록 기회가 늘지만 과욕은 금물입니다.', s: [80, 88, 76, 72, 68] },
  정재: { title: '알뜰한 결실의 날', text: '꾸준히 해 온 노력이 돈이나 성과로 돌아옵니다. 계약, 정산, 계획 점검에 유리한 안정적인 날입니다.', s: [82, 90, 72, 74, 70] },
  편관: { title: '긴장과 도전의 날', text: '책임과 압박이 느껴지는 날입니다. 몸을 무리하지 말고 어려운 일은 우선순위를 정해 하나씩 해결하세요.', s: [55, 50, 50, 62, 52] },
  정관: { title: '질서와 인정의 날', text: '규칙을 지키고 약속을 챙기면 평가와 신뢰가 오릅니다. 면접, 보고, 공식적인 자리에 좋은 날입니다.', s: [80, 70, 74, 88, 72] },
  편인: { title: '직관과 사색의 날', text: '혼자 생각하고 공부하기에 좋은 날입니다. 우유부단해지기 쉬우니 작은 결정은 빨리 내리는 편이 좋습니다.', s: [66, 55, 58, 66, 64] },
  정인: { title: '도움과 안정의 날', text: '귀인의 도움이나 따뜻한 조언을 받기 쉬운 날입니다. 배움과 휴식에도 좋으니 마음 편히 하루를 보내세요.', s: [84, 68, 72, 80, 82] },
};

const REL_TEXT                         = {
  충: '오늘의 기운이 내 배우자궁(일지)과 정면으로 부딪혀 감정 기복이나 일정 변경이 생기기 쉽습니다. 서두르지 말고 한 박자 쉬어 가세요.',
  합: '오늘의 기운이 내 일지와 서로 끌어당겨 좋은 인연과 협력이 따르는 날입니다. 부탁이나 제안을 해 보기에 좋습니다.',
  삼합: '오늘의 기운이 내 일지와 뜻을 맞춰 일이 순조롭게 풀립니다. 모임이나 팀 작업에 힘이 실립니다.',
  같음: '오늘의 지지가 내 일지와 같아 나 자신에게 집중하게 되는 날입니다. 스스로를 돌보는 시간을 가져 보세요.',
};

                                
                
           
                
               
                   
                                                                                        
                                                                                 
 

export function personalDaily(r            , date     , gender         )                {
  const t = dayPillar(date.year, date.month, date.day);
  const god = tenGod(r.day.stem, t.stem);
  const info = GOD_DAILY[god];
  const rel = branchRelation(r.day.branch, t.branch);
  const adj = rel === '충' ? -10 : rel === '합' ? 8 : rel === '삼합' ? 5 : 0;
  const group = godGroup(god);
  const loveBonus = (gender === 'm' && group === '재성') || (gender === 'f' && group === '관성') ? 8 : 0;
  const [total, wealth, love, work, health] = info.s;

  // 도움이 되는 오행: 신강이면 기운을 덜어 주는 식상, 아니면 나를 돕는 인성
  const dm = ELEMENT_INDEX[r.dayMasterElement];
  const luckyEl = (['목', '화', '토', '금', '수']             )[r.strength === '강' ? (dm + 1) % 5 : (dm + 4) % 5];

  return {
    today: t,
    god,
    title: info.title,
    text: info.text,
    relation: rel ? REL_TEXT[rel] : '',
    scores: {
      total: clamp(total + adj),
      wealth: clamp(wealth + adj),
      love: clamp(love + adj + loveBonus),
      work: clamp(work + adj),
      health: clamp(health + adj),
    },
    lucky: { element: luckyEl, ...LUCKY[luckyEl] },
  };
}

// ---------- 띠별 오늘의 운세 ----------

                              
               
                         
                
              
              
                
                
               
 

                              
                 
               
                  
                           
                              
                
               
 

const YEAR_REL_ADJ                         = { 같음: 8, 합: 10, 삼합: 6, 충: -12 };

const ZODIAC_REL                                                  = {
  같음: { score: 85, text: '오늘은 내 띠의 날입니다. 존재감이 커지고 하고 싶은 일에 힘이 실리지만, 자신감이 지나치면 실수로 이어질 수 있어요.' },
  합: { score: 88, text: '좋은 인연과 협력의 기운이 흐르는 날입니다. 부탁, 제안, 만남에 유리합니다.' },
  삼합: { score: 82, text: '뜻이 맞는 사람과 순조롭게 일이 풀리는 날입니다. 모임이나 팀 작업에 좋습니다.' },
  충: { score: 55, text: '일정 변경이나 뜻밖의 변동이 생기기 쉬운 날입니다. 서두르지 말고 이동과 운전에 조심하세요.' },
};

const ZODIAC_ELEMENT_REL                                    = [
  { score: 70, text: '오늘의 기운과 결이 비슷해 무난하게 흘러가는 날입니다. 평소 하던 일을 차분히 이어 가세요.' },
  { score: 78, text: '오늘의 기운이 나를 북돋아 주는 날입니다. 미뤄 둔 일을 시작하기에 좋습니다.' },
  { score: 60, text: '오늘의 기운에 살짝 눌리는 느낌이 드는 날입니다. 무리한 약속은 줄이고 체력을 아끼세요.' },
  { score: 76, text: '내가 흐름을 주도할 수 있는 날입니다. 적극적으로 나서면 성과를 기대할 수 있습니다.' },
  { score: 66, text: '주변에 에너지를 나누어 주게 되는 날입니다. 베풀되 내 체력도 안배하세요.' },
];

export function zodiacDaily(date     )                {
  const t = dayPillar(date.year, date.month, date.day);
  const stemEl = ELEMENT_INDEX[STEM_ELEMENT[t.stem]];
  return BRANCHES.map((_, b) => {
    const rel = branchRelation(b, t.branch);
    let data = rel ? ZODIAC_REL[rel] : undefined;
    if (!data) data = ZODIAC_ELEMENT_REL[mod(ELEMENT_INDEX[BRANCH_ELEMENT[b]] - stemEl, 5)];
    const years           = [];
    for (let y = 1948; y <= date.year; y++) if (mod(y - 4, 12) === b) years.push(y);
    years.reverse(); // 최근 출생부터

    // 같은 띠라도 출생연도의 천간이 달라 오늘의 일간과 맺는 관계(십성)가 다름
    const yearFortunes                = years.map((y) => {
      const yp = pillarFromIndex(y - 4);
      const god = tenGod(yp.stem, t.stem);
      const info = GOD_DAILY[god];
      return {
        year: y,
        ganji: yp.name,
        age: date.year - y + 1,
        score: clamp(info.s[0] + (rel ? YEAR_REL_ADJ[rel] ?? 0 : 0)),
        title: info.title,
        text: info.text,
      };
    });
    return { branch: b, name: ZODIAC[b] + '띠', years, yearFortunes, score: data.score, text: data.text };
  });
}

// ---------- HTML 조각 (서버 빌드와 브라우저에서 동일하게 사용) ----------

// 행운 숫자 → 로또 고정수, 좋은 방향 → 그쪽 지방 축제 (Fortune_daily::lucky_links 와 같아야 함)
const LUCKY_GO = { 동쪽: ['east', '동쪽'], 남쪽: ['south', '남쪽'], 중앙: ['center', '중부'], 서쪽: ['west', '서쪽'], 북쪽: ['north', '북쪽'] };
function luckyLinks(lucky) {
  const [dir, label] = LUCKY_GO[lucky.direction];
  return `<p class="row"><a class="btn ghost sm" href="/lotto?inc=${lucky.numbers.replace(/ /g, '')}">🎱 행운 숫자로 로또 번호 뽑기</a> <a class="btn ghost sm" href="/travel/list?dir=${dir}">🧭 ${label} 지방 축제 보기</a></p>`;
}

function scoreRow(label        , n        )         {
  return `<div class="srow"><span class="sname">${esc(label)}</span><span class="sbar"><span class="sfill" style="width:${n}%"></span></span><span class="snum">${n}</span></div>`;
}

export function dateLabel(d     )         {
  return `${d.year}년 ${d.month}월 ${d.day}일`;
}

/** /today 페이지: 오늘의 기운 + 띠별 운세 */
export function renderTodayHTML(date     )         {
  const t = dayPillar(date.year, date.month, date.day);
  const z = zodiacDaily(date);
  const el = STEM_ELEMENT[t.stem];
  const lucky = LUCKY[el];
  const cards = z
    .map(
      (x) =>
        `<div class="card zcard"><h3>${esc(x.name)}</h3>${scoreRow('띠 전체', x.score)}<p>${esc(x.text)}</p>` +
        `<div class="ylist">${x.yearFortunes
          .map(
            (y) =>
              `<details class="yitem"><summary><span class="yy">${y.year}년생 ${esc(y.ganji)}</span><span class="ya">${y.age}세</span><span class="ys">${y.score}점</span></summary><p><b>${esc(y.title)}</b><br>${esc(y.text)}</p></details>`,
          )
          .join('')}</div></div>`,
    )
    .join('');
  return (
    `<p class="datelabel">${esc(dateLabel(date))}</p>` +
    `<div class="card"><h2>오늘의 일진: ${esc(t.name)}일 (${esc(t.hanja)})</h2>` +
    `<p>${esc(STEM_VIBE[t.stem])} 오늘은 ${esc(ZODIAC[t.branch])}(${esc(BRANCHES[t.branch])})의 날이기도 합니다.</p>` +
    `<p>행운의 색 <b>${esc(lucky.color)}</b> · 행운의 숫자 <b>${esc(lucky.numbers)}</b> · 좋은 방향 <b>${esc(lucky.direction)}</b></p>${luckyLinks(lucky)}</div>` +
    renderExtraHTML(date) +
    renderSignHTML(date) +
    `<h2>띠별 오늘의 운세</h2><div class="grid">${cards}</div>`
  );
}

/** /saju 결과 안의 "나의 오늘의 운세" */
export function renderPersonalHTML(r            , date     , gender         )         {
  const p = personalDaily(r, date, gender);
  return (
    `<div class="card"><p class="datelabel">${esc(dateLabel(date))} · 오늘은 ${esc(p.today.name)}일</p>` +
    `<h3>${esc(p.title)}</h3><p>${esc(p.text)}</p>` +
    (p.relation ? `<p>${esc(p.relation)}</p>` : '') +
    scoreRow('총운', p.scores.total) +
    scoreRow('재물운', p.scores.wealth) +
    scoreRow('사랑운', p.scores.love) +
    scoreRow('일·학업운', p.scores.work) +
    scoreRow('건강운', p.scores.health) +
    `<p>나에게 힘이 되는 오행은 <b>${esc(p.lucky.element)}</b>입니다. 행운의 색 <b>${esc(p.lucky.color)}</b> · 숫자 <b>${esc(p.lucky.numbers)}</b> · 방향 <b>${esc(p.lucky.direction)}</b></p>${luckyLinks(p.lucky)}</div>`
  );
}
