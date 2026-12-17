/** 이름 풀이: 한글 이름의 초성(발음오행)과 사주의 오행 균형을 비교 (오락용) */
import { ELEMENTS } from './saju.js';
                                                     

/** 초성 19자 -> 발음오행 (아음 목, 설음 화, 후음 토, 치음 금, 순음 수) */
const INITIAL_ELEMENT            = [
  '목', '목', // ㄱ ㄲ
  '화', // ㄴ
  '화', '화', // ㄷ ㄸ
  '화', // ㄹ
  '수', // ㅁ
  '수', '수', // ㅂ ㅃ
  '금', '금', // ㅅ ㅆ
  '토', // ㅇ
  '금', '금', '금', // ㅈ ㅉ ㅊ
  '목', // ㅋ
  '화', // ㅌ
  '수', // ㅍ
  '토', // ㅎ
];
const INITIALS = ['ㄱ', 'ㄲ', 'ㄴ', 'ㄷ', 'ㄸ', 'ㄹ', 'ㅁ', 'ㅂ', 'ㅃ', 'ㅅ', 'ㅆ', 'ㅇ', 'ㅈ', 'ㅉ', 'ㅊ', 'ㅋ', 'ㅌ', 'ㅍ', 'ㅎ'];

const EI                          = { 목: 0, 화: 1, 토: 2, 금: 3, 수: 4 };
const mod = (n        , m        ) => ((n % m) + m) % m;
const generates = (a         , b         ) => mod(EI[b] - EI[a], 5) === 1;
const controls = (a         , b         ) => mod(EI[b] - EI[a], 5) === 2;

const COLOR                          = { 목: '초록색', 화: '붉은색', 토: '노란색', 금: '흰색', 수: '검정·남색' };
const HABIT                          = {
  목: '식물을 가까이 두고 아침 산책을 하는 습관',
  화: '햇볕을 쬐고 사람들과 활기차게 어울리는 시간',
  토: '규칙적인 식사와 정돈된 생활 공간',
  금: '단정한 정리 정돈과 가벼운 근력 운동',
  수: '충분한 수면과 따뜻한 물을 자주 마시는 습관',
};

                           
             
                  
                   
 

                             
                    
                                  
                               
                  
 

/** 이름 문자열에서 한글 음절의 초성 오행을 추출 */
export function analyzeName(name        )             {
  const chars             = [];
  let skipped = 0;
  for (const ch of name.trim().replace(/\s+/g, '')) {
    const code = ch.charCodeAt(0) - 0xac00;
    if (code < 0 || code > 11171) {
      skipped++;
      continue;
    }
    const i = Math.floor(code / 588);
    chars.push({ ch, initial: INITIALS[i], element: INITIAL_ELEMENT[i] });
  }
  const counts                          = { 목: 0, 화: 0, 토: 0, 금: 0, 수: 0 };
  for (const c of chars) counts[c.element]++;
  return { chars, counts, skipped };
}

function flow(a         , b         )         {
  if (a === b) return `${a}→${b}(같은 기운이 이어져 힘이 모이는 흐름)`;
  if (generates(a, b)) return `${a}→${b}(서로 돕는 상생의 흐름)`;
  if (generates(b, a)) return `${a}→${b}(앞 글자가 뒷 글자에게 기운을 내어 주는 흐름)`;
  if (controls(a, b)) return `${a}→${b}(앞 글자가 뒷 글자를 누르는 상극의 흐름)`;
  return `${a}→${b}(뒷 글자가 앞 글자를 누르는 상극의 흐름)`;
}

/** 이름 풀이 문단들 (사주 결과가 있으면 오행 균형과 함께 풀이) */
export function nameReading(name        , saju            )                                      {
  const r = analyzeName(name);
  if (r.chars.length === 0) return [];
  const out                                      = [];
  const spelled = r.chars.map((c) => `${c.ch}(${c.initial}, ${c.element})`).join(' · ');

  let intro = `이름의 첫 소리(초성)를 오행으로 바꾸면 ${spelled}입니다.`;
  const present = ELEMENTS.filter((e) => r.counts[e] > 0);
  intro += ` 이름에는 ${present.join(', ')} 기운이 담겨 있습니다.`;
  if (r.skipped > 0) intro += ` 한글이 아닌 ${r.skipped}글자는 풀이에서 제외했습니다.`;
  out.push({ heading: '이름에 담긴 기운', body: intro });

  if (r.chars.length >= 2) {
    const flows = r.chars.slice(1).map((c, i) => flow(r.chars[i].element, c.element));
    out.push({
      heading: '이름의 흐름',
      body: `글자 사이의 흐름은 ${flows.join(', ')} 순서입니다. 상생은 부르고 쓰기에 부드러운 기운으로, 상극은 개성이 뚜렷한 기운으로 읽습니다. 어느 쪽이든 좋고 나쁨을 가르는 것이 아니라 이름의 결을 살펴보는 재미로 보세요.`,
    });
  }

  const sorted = [...ELEMENTS].sort((a, b) => saju.elementCount[a] - saju.elementCount[b]);
  const weak = sorted[0];
  const strong = sorted[sorted.length - 1];
  let balance = `내 사주에서 가장 약한 오행은 ${weak}(${saju.elementCount[weak]}글자), 가장 강한 오행은 ${strong}(${saju.elementCount[strong]}글자)입니다.`;
  if (r.counts[weak] > 0) {
    balance += ` 이름에 ${weak} 기운이 들어 있어 사주의 부족한 부분을 자연스럽게 채워 주는 구조입니다. 이름이 불릴 때마다 균형을 돕는다고 풀이할 수 있어요.`;
  } else {
    balance += ` 이름에는 ${weak} 기운이 없어, 일상에서 ${COLOR[weak]} 소품을 곁에 두거나 ${HABIT[weak]}으로 보완해 보면 좋습니다.`;
  }
  if (r.counts[strong] > 0 && saju.elementCount[strong] >= 3) {
    balance += ` 다만 이미 강한 ${strong} 기운이 이름에도 있어 그 성향이 한층 또렷해질 수 있으니, 지나치게 한쪽으로 치우치지 않게 균형을 의식해 보세요.`;
  }
  out.push({ heading: '사주와 이름의 균형', body: balance });

  out.push({
    heading: '이름 풀이 안내',
    body: '이 풀이는 이름의 첫소리(발음오행)만 활용한 가벼운 참고용입니다. 획수와 한자를 쓰는 전통 성명학과는 다르며, 이름의 좋고 나쁨을 판단하는 용도가 아닙니다. 입력한 이름은 내 브라우저에서만 처리되고 서버로 전송하거나 저장하지 않습니다.',
  });
  return out;
}
