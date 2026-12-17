/** 오늘의 운세 확장 콘텐츠: 기운 풀이, 시간대별 흐름, 하면 좋은 일, 일간별 운세, 오늘의 한마디 (오락용) */
import {
  BRANCHES,
  BRANCHES_HANJA,
  BRANCH_ELEMENT,
  STEMS,
  STEMS_HANJA,
  STEM_ELEMENT,
  branchRelation,
  dayPillar,
  tenGod,
} from './saju.js';
                                              

               
               
                
              
 

const esc = (s        ) =>
  s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] );
const clamp = (n        ) => Math.max(20, Math.min(98, Math.round(n)));
const mod = (n        , m        ) => ((n % m) + m) % m;
const EI                          = { 목: 0, 화: 1, 토: 2, 금: 3, 수: 4 };

/** a가 b를 낳는가(상생) / 이기는가(상극) */
const generates = (a         , b         ) => mod(EI[b] - EI[a], 5) === 1;
const controls = (a         , b         ) => mod(EI[b] - EI[a], 5) === 2;

function scoreRow(label        , n        )         {
  return `<div class="srow"><span class="sname">${esc(label)}</span><span class="sbar"><span class="sfill" style="width:${n}%"></span></span><span class="snum">${n}</span></div>`;
}

// ---------- 1. 오늘의 기운 풀이 (천간 오행 x 지지 오행) ----------

export function energyReading(stem        , branch        )         {
  const s = STEM_ELEMENT[stem];
  const b = BRANCH_ELEMENT[branch];
  if (s === b) return `하늘과 땅이 모두 ${s}의 기운으로 모인 날입니다. ${s}의 성질이 평소보다 뚜렷하게 드러나니, 그 성질을 살리는 일에 집중하면 효율이 오르고 한쪽으로 치우친 부분은 의식적으로 균형을 맞추면 좋습니다.`;
  if (generates(s, b)) return `하늘의 ${s} 기운이 땅의 ${b} 기운을 키워 주는 흐름입니다. 들인 노력이 결과로 이어지기 쉬운 날이라 미뤄 둔 일을 하나라도 끝내 두면 뿌듯함이 큽니다.`;
  if (generates(b, s)) return `땅의 ${b} 기운이 하늘의 ${s} 기운을 받쳐 주는 흐름입니다. 주변의 도움과 지원이 따르는 날이니 혼자 끌어안지 말고 부탁할 일은 부탁해 보세요.`;
  if (controls(s, b)) return `하늘의 ${s} 기운이 땅의 ${b} 기운을 누르는 형세입니다. 추진력은 있지만 밀어붙이면 마찰이 생길 수 있으니 주변 의견을 한 번 더 듣고 움직이세요.`;
  return `땅의 ${b} 기운이 하늘의 ${s} 기운을 누르는 형세입니다. 마음이 무겁거나 일이 더디게 느껴질 수 있으니 서두르지 말고 컨디션 관리와 기본 업무에 집중하세요.`;
}

// ---------- 2. 시간대별 흐름 (12시진) ----------

                           
                 
               
                
                
                            
 

const pad = (n        ) => String(mod(n, 24)).padStart(2, '0');

export function hourFlow(date     )             {
  const t = dayPillar(date.year, date.month, date.day);
  const dayEl = STEM_ELEMENT[t.stem];
  return BRANCHES.map((_, b) => {
    const rel = branchRelation(b, t.branch);
    let score = rel === '합' ? 88 : rel === '삼합' ? 82 : rel === '같음' ? 76 : rel === '충' ? 45 : 64;
    const he = BRANCH_ELEMENT[b];
    if (generates(he, dayEl)) score += 6;
    else if (generates(dayEl, he)) score += 2;
    else if (controls(he, dayEl)) score -= 6;
    score = clamp(score);
    const start = 23 + b * 2;
    return {
      branch: b,
      name: `${BRANCHES[b]}시(${BRANCHES_HANJA[b]})`,
      range: `${pad(start)}:00~${pad(start + 2)}:00`,
      score,
      label: score >= 80 ? '좋음' : score >= 62 ? '무난' : '주의',
    };
  });
}

// ---------- 3. 오행별 행동 가이드 ----------

                 
                 
                  
               
               
               
 

const GUIDE                         = {
  목: {
    good: ['새 계획 세우기와 첫 걸음 떼기', '산책이나 가벼운 스트레칭', '배우고 싶던 것 알아보기'],
    avoid: ['감정적으로 화를 내는 일', '무리한 일정 욱여넣기'],
    food: '푸른 잎채소와 새콤한 과일',
    item: '식물이나 나무 소재 소품',
    time: '오전 3시~7시 무렵(인·묘시)',
  },
  화: {
    good: ['발표, 면접, 사람 앞에 서는 일', '연락이 뜸했던 사람에게 안부 묻기', '운동으로 땀 흘리기'],
    avoid: ['급한 성격으로 말실수하기', '밤늦게까지 흥분 상태 유지하기'],
    food: '따뜻한 국물과 붉은 과일',
    item: '붉은 계열 포인트 소품',
    time: '오전 9시~오후 1시 무렵(사·오시)',
  },
  토: {
    good: ['서류, 계약, 가계부 같은 정리 업무', '오래 미룬 약속 확정하기', '집이나 책상 정돈'],
    avoid: ['고민만 길게 하다 결정 미루기', '과식과 야식'],
    food: '고구마, 단호박 등 뿌리채소',
    item: '도자기 컵이나 노란빛 소품',
    time: '오전 7~9시, 오후 1~3시, 오후 7~9시 무렵(진·미·술시)',
  },
  금: {
    good: ['불필요한 것 정리와 지출 점검', '단호하게 거절해야 할 일 정리하기', '마감과 품질 점검'],
    avoid: ['날 선 말투로 상처 주기', '완벽을 요구하며 스스로 몰아붙이기'],
    food: '배, 도라지, 흰 살 생선',
    item: '금속 소재 액세서리',
    time: '오후 3시~7시 무렵(신·유시)',
  },
  수: {
    good: ['자료 조사와 정보 모으기', '충분한 수면과 휴식', '이야기 쓰기, 생각 정리하기'],
    avoid: ['걱정을 혼자 키우기', '찬 음식과 몸을 차게 하는 습관'],
    food: '검은콩, 미역, 따뜻한 차',
    item: '남색·검정 계열 소품',
    time: '밤 9시~새벽 1시 무렵(해·자시)',
  },
};

// ---------- 4. 일간별 오늘의 운세 (10 일간 x 오늘의 십성) ----------

const DM_NATURE = [
  '큰 나무', '풀과 덩굴', '태양', '촛불', '큰 산', '기름진 땅', '단단한 쇠', '보석', '큰 강', '이슬비',
];

                                                                            

const AREA                    = {
  비견: {
    money: '수입은 평소 수준입니다. 친구나 동료와 함께 쓰는 돈이 늘 수 있으니 더치페이 기준을 정해 두세요.',
    love: '나와 비슷한 취향을 가진 사람에게 끌립니다. 내 주장만 앞세우지 않으면 대화가 편안합니다.',
    work: '내 방식대로 밀고 나갈 힘이 있습니다. 협업이 필요한 일은 역할을 먼저 나누어 두세요.',
    health: '체력은 안정적입니다. 어깨와 목이 뻣뻣해지기 쉬우니 중간중간 스트레칭을 하세요.',
  },
  겁재: {
    money: '새는 돈을 조심할 날입니다. 충동구매, 즉흥적인 투자, 지인에게 돈 빌려주기는 미루세요.',
    love: '질투나 비교하는 마음이 올라올 수 있습니다. 상대의 말을 끝까지 듣는 것이 관계를 지킵니다.',
    work: '경쟁자가 의식되는 하루입니다. 남과 비교하기보다 어제의 나와 견주면 마음이 가벼워집니다.',
    health: '과로와 과음에 약한 날입니다. 일찍 잠자리에 드는 것이 가장 좋은 보약입니다.',
  },
  식신: {
    money: '먹고 즐기는 데 쓰는 돈이 아깝지 않은 날입니다. 큰돈이 아니라면 나를 위한 작은 보상이 좋습니다.',
    love: '편안하고 다정한 분위기가 흐릅니다. 맛집 데이트나 따뜻한 안부 연락이 호감을 높입니다.',
    work: '여유 있는 태도가 좋은 결과를 부릅니다. 아이디어 회의나 창작 작업에 어울립니다.',
    health: '입맛이 도는 날이라 과식이 걱정입니다. 천천히 꼭꼭 씹어 먹으면 컨디션이 좋습니다.',
  },
  상관: {
    money: '재능을 돈으로 바꿀 아이디어가 떠오릅니다. 다만 즉흥 지출은 한 번 더 따져 보세요.',
    love: '말솜씨와 매력이 살아납니다. 농담이 상처가 되지 않도록 말끝을 부드럽게 다듬으세요.',
    work: '표현력이 필요한 일에 강합니다. 윗사람에게 직설적으로 말하기보다 제안 형태로 전하세요.',
    health: '신경이 예민해져 잠을 설치기 쉽습니다. 자기 전에는 화면을 줄이고 조용히 보내세요.',
  },
  편재: {
    money: '뜻밖의 수입이나 좋은 제안이 들어올 수 있습니다. 반가워도 조건은 꼼꼼히 확인하세요.',
    love: '새로운 만남의 기회가 열려 있습니다. 활동 범위를 넓히면 인연이 닿기 쉽습니다.',
    work: '발로 뛰는 일, 영업, 거래에 유리합니다. 여러 일을 벌이기보다 두세 가지에 집중하세요.',
    health: '활동량이 많아지는 날입니다. 수분 보충과 충분한 식사를 거르지 마세요.',
  },
  정재: {
    money: '꾸준히 모은 노력이 결실로 돌아오는 날입니다. 정산, 저축, 계약 정리에 좋습니다.',
    love: '성실하고 믿음직한 모습이 호감을 얻습니다. 약속을 지키는 것이 최고의 표현입니다.',
    work: '맡은 일을 차근차근 끝내기에 좋습니다. 숫자와 일정 관리를 꼼꼼히 점검해 보세요.',
    health: '생활 리듬이 안정적입니다. 규칙적인 식사와 가벼운 운동이 컨디션을 유지해 줍니다.',
  },
  편관: {
    money: '예상 밖의 지출이 생길 수 있습니다. 비상금을 확인해 두고 큰 결제는 미루세요.',
    love: '긴장감이 감정에 묻어나기 쉽습니다. 날 선 반응 대신 잠시 숨을 고른 뒤 답하세요.',
    work: '책임이 무겁게 느껴지는 날입니다. 우선순위를 적어 한 가지씩 처리하면 부담이 줄어듭니다.',
    health: '몸이 긴장하고 쉽게 피로해집니다. 무리한 운동보다 따뜻한 샤워와 휴식이 낫습니다.',
  },
  정관: {
    money: '규칙을 지키는 소비가 이득이 됩니다. 공과금, 세금, 보험 같은 고정 지출을 점검하세요.',
    love: '예의 바르고 진중한 태도가 신뢰를 줍니다. 결혼이나 진지한 관계 이야기에도 어울립니다.',
    work: '평가와 인정이 따르는 날입니다. 보고, 면접, 공식 발표를 준비된 상태로 맞이하세요.',
    health: '무난하지만 자세가 굳기 쉽습니다. 오래 앉아 있었다면 잠깐 일어나 몸을 풀어 주세요.',
  },
  편인: {
    money: '결정을 오래 미루다 기회를 놓칠 수 있습니다. 작은 지출은 빠르게, 큰 지출은 하루 더 생각하세요.',
    love: '속마음을 털어놓기 어려운 날입니다. 짧은 문장으로 솔직하게 전하는 연습을 해 보세요.',
    work: '공부, 연구, 기획처럼 혼자 파고드는 일에 강합니다. 방해받지 않는 시간을 확보하세요.',
    health: '생각이 많아 잠이 얕아질 수 있습니다. 가벼운 산책으로 머리를 비우는 것이 도움이 됩니다.',
  },
  정인: {
    money: '큰 수입은 아니어도 도움받을 일이 생깁니다. 부모, 선배, 상사의 조언을 귀담아들으세요.',
    love: '따뜻하게 보살펴 주는 사람과 가까워집니다. 감사 표현이 관계를 한층 깊게 합니다.',
    work: '배움과 자격, 문서 작업에 좋은 날입니다. 모르는 것은 물어보면 기꺼이 도와줍니다.',
    health: '마음이 편안해 컨디션이 좋습니다. 따뜻한 차와 충분한 휴식으로 에너지를 채우세요.',
  },
};

/** [총운, 재물, 사랑, 일, 건강] */
const GOD_META                                                                              = {
  비견: { title: '나를 닮은 기운의 날', s: [68, 50, 60, 65, 72] },
  겁재: { title: '경쟁과 지출을 조심할 날', s: [52, 35, 52, 58, 62] },
  식신: { title: '여유와 즐거움의 날', s: [82, 72, 78, 75, 80] },
  상관: { title: '재능과 말이 빛나는 날', s: [70, 62, 66, 62, 66] },
  편재: { title: '기회와 활동의 날', s: [80, 88, 76, 72, 68] },
  정재: { title: '알뜰한 결실의 날', s: [82, 90, 72, 74, 70] },
  편관: { title: '긴장과 도전의 날', s: [55, 50, 50, 62, 52] },
  정관: { title: '질서와 인정의 날', s: [80, 70, 74, 88, 72] },
  편인: { title: '직관과 사색의 날', s: [66, 55, 58, 66, 64] },
  정인: { title: '도움과 안정의 날', s: [84, 68, 72, 80, 82] },
};

                            
               
               
                 
           
                
                
                        
                                           
             
 

export function stemDaily(date     )              {
  const t = dayPillar(date.year, date.month, date.day);
  return STEMS.map((_, s) => {
    const god = tenGod(s, t.stem);
    const m = GOD_META[god];
    return {
      stem: s,
      name: `${STEMS[s]}${STEM_ELEMENT[s]}(${STEMS_HANJA[s]})`,
      nature: DM_NATURE[s],
      god,
      title: m.title,
      total: clamp(m.s[0]),
      scores: [clamp(m.s[1]), clamp(m.s[2]), clamp(m.s[3]), clamp(m.s[4])],
      area: AREA[god],
    };
  });
}

// ---------- 5. 오늘의 한마디 ----------

const QUOTES = [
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
];

export function todayQuote(date     )         {
  const n = Math.floor(Date.UTC(date.year, date.month - 1, date.day) / 86400000);
  return QUOTES[mod(n, QUOTES.length)];
}

// ---------- HTML ----------

export function renderExtraHTML(date     )         {
  const t = dayPillar(date.year, date.month, date.day);
  const el = STEM_ELEMENT[t.stem];
  const g = GUIDE[el];
  const hours = hourFlow(date);
  const best = hours.reduce((a, b) => (b.score > a.score ? b : a));
  const worst = hours.reduce((a, b) => (b.score < a.score ? b : a));

  const energy =
    `<div class="card"><h2>오늘의 기운 풀이</h2><p>${esc(energyReading(t.stem, t.branch))}</p>` +
    `<p class="quote">“${esc(todayQuote(date))}”</p></div>`;

  const hourHTML =
    `<h2>시간대별 흐름</h2><p>오늘의 일지(${esc(BRANCHES[t.branch])})와 각 시간대의 기운이 맺는 관계로 살펴본 흐름입니다. ` +
    `가장 좋은 시간은 <b>${esc(best.name)} ${best.range}</b>, 조심할 시간은 <b>${esc(worst.name)} ${worst.range}</b>입니다. 중요한 약속이나 결정은 좋은 시간대에 잡아 보세요.</p>` +
    `<div class="hours">${hours
      .map(
        (h) =>
          `<div class="hour ${h.label === '좋음' ? 'good' : h.label === '주의' ? 'warn' : ''}"><b>${esc(h.name)}</b><small>${h.range}</small><span>${h.score}점 · ${h.label}</span></div>`,
      )
      .join('')}</div>`;

  const guideHTML =
    `<h2>오늘 하면 좋은 일과 조심할 일</h2><div class="grid two">` +
    `<div class="card"><h3>👍 하면 좋은 일</h3><ul class="dl">${g.good.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div>` +
    `<div class="card"><h3>⚠️ 조심할 일</h3><ul class="dl">${g.avoid.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div></div>` +
    `<div class="card"><h3>오늘의 행운 더하기</h3><p>행운의 시간 <b>${esc(g.time)}</b> · 어울리는 음식 <b>${esc(g.food)}</b> · 행운 아이템 <b>${esc(g.item)}</b></p></div>`;

  const stemHTML =
    `<h2>일간별 오늘의 운세</h2><p>사주의 중심인 일간(태어난 날의 천간) 10가지 기준으로 본 오늘의 운세입니다. 내 일간을 모른다면 <a href="/saju/">생년월일로 사주를 확인</a>해 보세요.</p>` +
    `<div class="grid">${stemDaily(date)
      .map(
        (x) =>
          `<div class="card zcard"><h3>${esc(x.name)} · ${esc(x.nature)}</h3>` +
          `<p><b>${esc(x.title)}</b></p>${scoreRow('총운', x.total)}` +
          `<details class="yitem"><summary><span class="yy">분야별 운세 보기</span></summary>` +
          `${scoreRow('재물운', x.scores[0])}<p><b>재물</b> ${esc(x.area.money)}</p>` +
          `${scoreRow('사랑운', x.scores[1])}<p><b>사랑</b> ${esc(x.area.love)}</p>` +
          `${scoreRow('일·학업운', x.scores[2])}<p><b>일</b> ${esc(x.area.work)}</p>` +
          `${scoreRow('건강운', x.scores[3])}<p><b>건강</b> ${esc(x.area.health)}</p></details></div>`,
      )
      .join('')}</div>`;

  return energy + hourHTML + guideHTML + stemHTML;
}
