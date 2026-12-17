/** 별자리(서양 점성술) 오늘의 운세: 날짜와 별자리로 결정되는 오락용 콘텐츠 */

               
               
                
              
 

                       
               
                 
                                     
                         
                 
                                  
                
 

export const SIGNS         = [
  { name: '염소자리', symbol: '♑', from: [12, 22], period: '12.22~1.19', element: '흙', trait: '책임감이 강하고 목표를 향해 묵묵히 걸어가는 성실한 별자리입니다.' },
  { name: '물병자리', symbol: '♒', from: [1, 20], period: '1.20~2.18', element: '공기', trait: '독창적이고 자유로우며 남다른 시선으로 세상을 보는 별자리입니다.' },
  { name: '물고기자리', symbol: '♓', from: [2, 19], period: '2.19~3.20', element: '물', trait: '감수성이 풍부하고 상상력이 깊어 사람의 마음을 잘 헤아리는 별자리입니다.' },
  { name: '양자리', symbol: '♈', from: [3, 21], period: '3.21~4.19', element: '불', trait: '시작하는 용기와 추진력이 으뜸이며 솔직하고 에너지가 넘치는 별자리입니다.' },
  { name: '황소자리', symbol: '♉', from: [4, 20], period: '4.20~5.20', element: '흙', trait: '차분하고 끈기 있으며 안정과 즐거움을 소중히 여기는 별자리입니다.' },
  { name: '쌍둥이자리', symbol: '♊', from: [5, 21], period: '5.21~6.20', element: '공기', trait: '호기심이 많고 말솜씨가 뛰어나며 변화에 빠르게 적응하는 별자리입니다.' },
  { name: '게자리', symbol: '♋', from: [6, 21], period: '6.21~7.22', element: '물', trait: '가족과 동료를 아끼는 따뜻한 마음과 섬세한 보살핌이 돋보이는 별자리입니다.' },
  { name: '사자자리', symbol: '♌', from: [7, 23], period: '7.23~8.22', element: '불', trait: '당당하고 관대하며 주변을 환하게 만드는 존재감을 가진 별자리입니다.' },
  { name: '처녀자리', symbol: '♍', from: [8, 23], period: '8.23~9.22', element: '흙', trait: '분석력이 좋고 꼼꼼하며 맡은 일을 정확하게 해내는 별자리입니다.' },
  { name: '천칭자리', symbol: '♎', from: [9, 23], period: '9.23~10.22', element: '공기', trait: '균형 감각과 센스가 뛰어나 사람 사이를 부드럽게 잇는 별자리입니다.' },
  { name: '전갈자리', symbol: '♏', from: [10, 23], period: '10.23~11.21', element: '물', trait: '집중력과 통찰력이 깊고 한번 마음먹으면 끝까지 가는 별자리입니다.' },
  { name: '사수자리', symbol: '♐', from: [11, 22], period: '11.22~12.21', element: '불', trait: '낙천적이고 모험을 즐기며 넓은 세상을 향해 나아가는 별자리입니다.' },
];

/** 양력 월/일로 별자리 찾기 */
export function signOf(month        , day        )       {
  const v = month * 100 + day;
  // 12.22~1.19는 해를 넘기는 염소자리 (목록 첫 항목)
  if (v >= 1222 || v < 120) return SIGNS[0];
  let found = SIGNS[1];
  for (const s of SIGNS.slice(1)) {
    if (v >= s.from[0] * 100 + s.from[1]) found = s;
  }
  return found;
}

const esc = (s        ) =>
  s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] );
const mod = (n        , m        ) => ((n % m) + m) % m;

/** 결정적 해시 (같은 날, 같은 별자리, 같은 항목이면 항상 같은 값) */
export function hash(...n          )         {
  let h = 2166136261;
  for (const x of n) {
    h ^= x + 0x9e3779b9;
    h = Math.imul(h, 16777619);
    h ^= h >>> 13;
  }
  return h >>> 0;
}

const POOL = {
  total: [
    '마음먹은 대로 흐름이 풀리는 날입니다. 자신감을 갖고 하나씩 해 나가세요.',
    '큰 변화는 없지만 편안하게 흘러가는 하루입니다. 평소 하던 일을 차분히 이어 가세요.',
    '작은 행운이 슬쩍 찾아옵니다. 열린 마음으로 제안을 받아들여 보세요.',
    '생각이 많아지기 쉬운 날입니다. 고민은 종이에 적어 두면 훨씬 가벼워집니다.',
    '주변의 도움이 힘이 되는 날입니다. 혼자 해결하려 하지 말고 도움을 청해 보세요.',
    '에너지가 다소 떨어질 수 있습니다. 무리한 일정은 줄이고 쉬는 시간을 챙기세요.',
    '새로운 아이디어가 번뜩이는 날입니다. 떠오른 생각은 바로 메모해 두세요.',
    '하루의 끝에 뿌듯함이 남는 날입니다. 해야 할 일의 우선순위만 잘 정하면 충분합니다.',
  ],
  love: [
    '다정한 말 한마디가 관계를 부드럽게 합니다. 오늘은 먼저 안부를 건네 보세요.',
    '솔직한 표현이 오해를 풀어 줍니다. 돌려 말하기보다 담백하게 전하세요.',
    '새로운 사람과의 만남에서 좋은 느낌을 받을 수 있습니다. 모임에 가볍게 참석해 보세요.',
    '연인이나 가까운 사람과 소소한 시간을 보내기 좋은 날입니다. 함께 걷거나 식사해 보세요.',
    '감정이 예민해지기 쉽습니다. 서운한 일은 하루 쉬었다가 이야기하는 편이 좋습니다.',
    '상대의 이야기를 끝까지 들어 주면 마음의 거리가 가까워집니다.',
    '혼자만의 시간이 오히려 마음을 단단하게 해 주는 날입니다.',
    '고마운 마음을 표현하면 뜻밖의 따뜻한 반응이 돌아옵니다.',
  ],
  money: [
    '지출을 점검하기 좋은 날입니다. 구독과 고정비를 한 번 정리해 보세요.',
    '작은 수입이나 환급 소식이 있을 수 있습니다. 놓친 혜택이 없는지 확인해 보세요.',
    '충동구매 유혹이 있는 날입니다. 장바구니에 담고 하루 뒤에 결정하세요.',
    '큰 결정보다 계획을 세우는 데 적합합니다. 이번 달 목표 금액을 정해 보세요.',
    '사람들과 함께 쓰는 돈이 늘 수 있으니 한도를 미리 정해 두세요.',
    '꾸준한 저축 습관이 빛을 발하는 날입니다. 소액이라도 자동이체를 점검하세요.',
    '남의 말만 믿고 하는 투자는 피하세요. 직접 확인한 정보가 기준입니다.',
    '필요한 곳에 아끼지 않고 쓰면 오히려 만족도가 큽니다.',
  ],
  work: [
    '집중이 잘 되는 날입니다. 가장 어려운 일을 오전에 먼저 처리해 보세요.',
    '협업이 잘 풀립니다. 의견을 나누고 역할을 분명히 하면 속도가 붙습니다.',
    '작은 실수에 주의가 필요한 날입니다. 제출 전에 한 번 더 확인하세요.',
    '새로운 제안이나 기획을 꺼내기에 좋습니다. 근거 자료를 함께 준비하세요.',
    '일정이 갑자기 바뀔 수 있으니 여유 시간을 남겨 두세요.',
    '배움이 성과로 이어지는 날입니다. 모르는 것은 바로 물어보세요.',
    '인정받을 기회가 있습니다. 결과물을 보기 좋게 정리해 공유해 보세요.',
    '중요한 결정은 내일로 미루고 오늘은 자료 정리에 집중하세요.',
  ],
};

const COLORS = ['하늘색', '연두색', '분홍색', '노란색', '흰색', '남색', '주황색', '보라색', '민트색', '베이지'];
const ITEMS = ['따뜻한 차 한 잔', '좋아하는 노래', '작은 수첩', '편한 운동화', '손수건', '향긋한 핸드크림', '물병', '이어폰', '책 한 권', '작은 간식'];

                            
             
                
                
               
                
               
                
                 
               
 

export function signDaily(date     )              {
  const dn = Math.floor(Date.UTC(date.year, date.month - 1, date.day) / 86400000);
  return SIGNS.map((sign, i) => {
    const pick = (k        , pool          ) => pool[hash(dn, i, k) % pool.length];
    return {
      sign,
      score: 55 + (hash(dn, i, 99) % 41), // 55~95
      total: pick(1, POOL.total),
      love: pick(2, POOL.love),
      money: pick(3, POOL.money),
      work: pick(4, POOL.work),
      color: COLORS[hash(dn, i, 5) % COLORS.length],
      number: 1 + mod(hash(dn, i, 6), 45),
      item: ITEMS[hash(dn, i, 7) % ITEMS.length],
    };
  });
}

export function renderSignHTML(date     )         {
  const list = signDaily(date);
  const cards = list
    .map(
      (x) =>
        `<div class="card zcard"><h3>${x.sign.symbol} ${esc(x.sign.name)} <small>${esc(x.sign.period)} · ${esc(x.sign.element)}</small></h3>` +
        `<div class="srow"><span class="sname">오늘의 운</span><span class="sbar"><span class="sfill" style="width:${x.score}%"></span></span><span class="snum">${x.score}</span></div>` +
        `<p>${esc(x.total)}</p>` +
        `<details class="yitem"><summary><span class="yy">분야별 운세와 행운 보기</span></summary>` +
        `<p><b>연애</b> ${esc(x.love)}</p><p><b>금전</b> ${esc(x.money)}</p><p><b>일</b> ${esc(x.work)}</p>` +
        `<p>행운의 색 <b>${esc(x.color)}</b> · 행운의 숫자 <b>${x.number}</b> · 행운 아이템 <b>${esc(x.item)}</b></p>` +
        `<p class="trait">${esc(x.sign.trait)}</p></details></div>`,
    )
    .join('');
  return (
    `<h2>별자리 오늘의 운세</h2><p>양력 생일로 정해지는 12별자리 기준의 오늘의 운세입니다. 내 별자리는 카드에 적힌 기간으로 찾을 수 있어요.</p>` +
    `<div class="grid">${cards}</div>`
  );
}
