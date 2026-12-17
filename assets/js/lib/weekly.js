/** 주간 운세: 월~일 7일의 일진, 띠별, 별자리별 일일 점수를 모아 한 주의 흐름으로 풀이 (오락용) */
import { BRANCHES, BRANCH_ELEMENT, STEM_ELEMENT, ZODIAC, dayPillar } from './saju.js';
                                         
import { zodiacDaily } from './daily.js';
import { energyReading } from './daily-extra.js';
import { hash, signDaily } from './sign.js';

                      
               
                
              
 

const DOW = ['일', '월', '화', '수', '목', '금', '토'];
const DAY_MS = 86400000;
const esc = (s        ) =>
  s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] );
const mod = (n        , m        ) => ((n % m) + m) % m;
const EI                          = { 목: 0, 화: 1, 토: 2, 금: 3, 수: 4 };
const generates = (a         , b         ) => mod(EI[b] - EI[a], 5) === 1;
const controls = (a         , b         ) => mod(EI[b] - EI[a], 5) === 2;

const toMs = (d     ) => Date.UTC(d.year, d.month - 1, d.day);
const fromMs = (ms        )      => {
  const d = new Date(ms);
  return { year: d.getUTCFullYear(), month: d.getUTCMonth() + 1, day: d.getUTCDate() };
};

/** 월요일 시작 주의 7일 */
export function weekDays(date     )        {
  const ms = toMs(date);
  const dow = new Date(ms).getUTCDay(); // 0=일
  const monday = ms - mod(dow - 1, 7) * DAY_MS;
  return Array.from({ length: 7 }, (_, i) => fromMs(monday + i * DAY_MS));
}

export const dayLabel = (d     ) => `${d.month}월 ${d.day}일(${DOW[new Date(toMs(d)).getUTCDay()]})`;

const weekIndex = (days       ) => Math.floor(toMs(days[0]) / (7 * DAY_MS));

                          
            
                
                
                
               
 

/** 요일별 일진 흐름 (모든 사람 공통) */
export function weekFlow(date     )            {
  return weekDays(date).map((d) => {
    const p = dayPillar(d.year, d.month, d.day);
    const s = STEM_ELEMENT[p.stem];
    const b = BRANCH_ELEMENT[p.branch];
    const score = s === b ? 72 : generates(s, b) ? 78 : generates(b, s) ? 84 : controls(s, b) ? 64 : 58;
    return { date: d, label: dayLabel(d), ganji: `${p.name}일`, score, text: energyReading(p.stem, p.branch) };
  });
}

const ADVICE = [
  '한 주 동안 무리하게 일정을 채우기보다 사이사이 쉬는 틈을 두면 끝까지 힘이 남습니다.',
  '이번 주는 작은 약속을 잘 지키는 것이 큰 신뢰로 돌아옵니다.',
  '미뤄 둔 정리를 한 가지만 끝내도 주말이 한결 가벼워집니다.',
  '주변 사람에게 먼저 안부를 건네면 뜻밖의 좋은 소식이 따라옵니다.',
  '말을 아끼고 들어 주는 쪽이 이득인 한 주입니다.',
  '새로운 시도는 주 초반에, 마무리와 점검은 주 후반에 하면 순조롭습니다.',
  '수면과 식사 리듬을 지키는 것만으로도 운의 절반은 챙기는 한 주입니다.',
  '지출은 계획한 만큼만, 기대는 조금 낮게 잡으면 만족도가 올라갑니다.',
];

const LOVE = [
  '가까운 사람과 대화할 시간을 따로 잡아 보세요. 소소한 식사 약속이 관계를 깊게 합니다.',
  '새 인연의 기회가 주 중반에 열립니다. 모임이나 소개 자리를 가볍게 받아들여 보세요.',
  '서운함이 쌓이기 쉬운 한 주입니다. 속마음은 미루지 말고 부드럽게 전하세요.',
  '혼자만의 시간이 연애운과 인간관계를 오히려 정리해 주는 한 주입니다.',
];
const MONEY = [
  '고정 지출을 점검하면 새는 돈을 막을 수 있습니다.',
  '주 후반에 작은 수입이나 환급 소식이 있을 수 있습니다.',
  '충동구매 유혹이 있으니 장바구니에 담아 두고 이틀 뒤에 결정하세요.',
  '큰 결정은 서두르지 말고 비교와 확인에 시간을 쓰세요.',
];
const WORK = [
  '집중이 잘 되는 주입니다. 어려운 일은 오전에, 회의는 오후에 배치해 보세요.',
  '협업에서 성과가 납니다. 역할과 마감을 처음에 분명히 해 두세요.',
  '사소한 실수에 주의가 필요한 한 주입니다. 제출 전에 한 번 더 확인하세요.',
  '새 제안을 꺼내기에 좋은 때입니다. 근거 자료를 함께 준비하세요.',
];

function tierSentence(avg        )         {
  if (avg >= 78) return '전반적으로 기운이 좋아 하고 싶던 일을 시작하기 알맞은 활기찬 한 주입니다.';
  if (avg >= 68) return '큰 굴곡 없이 무난하게 흘러가는 한 주입니다. 꾸준함이 힘이 됩니다.';
  return '속도를 늦추고 차분히 보내면 좋은 한 주입니다. 무리한 도전보다 정비에 힘쓰세요.';
}

                           
               
              
              
                                         
                                          
                                            
               
                                                        
 

/** 12띠 주간 운세 (7일 일일 점수의 평균과 최고/최저일) */
export function zodiacWeek(date     )             {
  const days = weekDays(date);
  const wk = weekIndex(days);
  const perDay = days.map((d) => zodiacDaily(d));
  return ZODIAC.map((z, b) => {
    const daily = days.map((d, i) => ({ label: dayLabel(d), score: perDay[i][b].score }));
    return summarize(`${z}띠`, `${BRANCHES[b]}(${z})`, daily, wk, b, false);
  });
}

/** 12별자리 주간 운세 */
export function signWeek(date     )             {
  const days = weekDays(date);
  const wk = weekIndex(days);
  const perDay = days.map((d) => signDaily(d));
  return perDay[0].map((first, i) => {
    const daily = days.map((d, k) => ({ label: dayLabel(d), score: perDay[k][i].score }));
    return summarize(`${first.sign.symbol} ${first.sign.name}`, `${first.sign.period} · ${first.sign.element}`, daily, wk, 100 + i, true);
  });
}

function summarize(name        , sub        , daily                                    , wk        , key        , withExtra         )           {
  const avg = Math.round(daily.reduce((a, x) => a + x.score, 0) / daily.length);
  const best = daily.reduce((a, x) => (x.score > a.score ? x : a));
  const worst = daily.reduce((a, x) => (x.score < a.score ? x : a));
  const text =
    `${tierSentence(avg)} 가장 좋은 날은 ${best.label}(${best.score}점)이니 중요한 약속이나 결정은 이날에 잡아 보세요. ` +
    `${worst.label}(${worst.score}점)은 변동이 생기기 쉬우니 일정에 여유를 두세요. ${ADVICE[hash(wk, key, 1) % ADVICE.length]}`;
  const item           = { name, sub, avg, best, worst, daily, text };
  if (withExtra) {
    item.extra = {
      love: LOVE[hash(wk, key, 2) % LOVE.length],
      money: MONEY[hash(wk, key, 3) % MONEY.length],
      work: WORK[hash(wk, key, 4) % WORK.length],
    };
  }
  return item;
}

// ---------- HTML ----------

function scoreRow(label        , n        )         {
  return `<div class="srow"><span class="sname">${esc(label)}</span><span class="sbar"><span class="sfill" style="width:${n}%"></span></span><span class="snum">${n}</span></div>`;
}

function itemCard(x          )         {
  return (
    `<div class="card zcard"><h3>${esc(x.name)} <small>${esc(x.sub)}</small></h3>` +
    scoreRow('주간 운', x.avg) +
    `<p>${esc(x.text)}</p>` +
    `<details class="yitem"><summary><span class="yy">요일별 점수${x.extra ? ', 분야별 운세' : ''} 보기</span></summary>` +
    x.daily.map((d) => scoreRow(d.label.replace(/^\d+월 /, ''), d.score)).join('') +
    (x.extra ? `<p><b>연애</b> ${esc(x.extra.love)}</p><p><b>금전</b> ${esc(x.extra.money)}</p><p><b>일</b> ${esc(x.extra.work)}</p>` : '') +
    `</details></div>`
  );
}

export function renderWeekHTML(date     )         {
  const days = weekDays(date);
  const flow = weekFlow(date);
  const best = flow.reduce((a, x) => (x.score > a.score ? x : a));
  const worst = flow.reduce((a, x) => (x.score < a.score ? x : a));
  const range = `${dayLabel(days[0])} ~ ${dayLabel(days[6])}`;

  const flowHTML =
    `<div class="card"><h2>이번 주 흐름</h2><p>하루하루의 일진(그날의 간지)이 가진 기운을 이어 보면 한 주의 결이 보입니다. ` +
    `가장 기운이 좋은 날은 <b>${esc(best.label)}</b>(${esc(best.ganji)}), 차분히 보내야 할 날은 <b>${esc(worst.label)}</b>(${esc(worst.ganji)})입니다.</p></div>` +
    `<div class="hours">${flow
      .map(
        (f) =>
          `<div class="hour ${f.score >= 80 ? 'good' : f.score < 62 ? 'warn' : ''}"><b>${esc(f.label)}</b><small>${esc(f.ganji)}</small><span>${f.score}점</span></div>`,
      )
      .join('')}</div>` +
    `<details class="yitem"><summary><span class="yy">요일별 기운 풀이 보기</span></summary>${flow
      .map((f) => `<p><b>${esc(f.label)} ${esc(f.ganji)}</b> ${esc(f.text)}</p>`)
      .join('')}</details>`;

  return (
    `<p class="datelabel">${esc(range)}</p>` +
    flowHTML +
    `<h2>띠별 주간 운세</h2><div class="grid">${zodiacWeek(date).map(itemCard).join('')}</div>` +
    `<h2>별자리 주간 운세</h2><div class="grid">${signWeek(date).map(itemCard).join('')}</div>`
  );
}
