import { $, el, store, avg, copyText } from './util.js';

const ROUNDS = 5;
const arena = $('arena');
let state = 'idle'; // idle | wait | go | early | between
let timer = 0, startAt = 0, times = [];
let best = store('reaction.best');

function grade(ms) {
  if (ms < 180) return ['번개급 ⚡', '프로 선수에 가까운 반응속도예요. 환경(고주사율 모니터·유선 마우스)도 한몫했을 가능성이 커요.'];
  if (ms < 230) return ['상위권 🚀', '평균보다 확실히 빠릅니다. 집중력이 아주 좋은 상태예요.'];
  if (ms < 280) return ['평균 🙂', '대부분의 사람이 속하는 구간입니다. 안정적인 반응속도예요.'];
  if (ms < 350) return ['여유로운 편 🐢', '컨디션이나 기기 지연의 영향이 있을 수 있어요. 잠깐 쉬고 다시 도전해 보세요.'];
  return ['느긋함 😴', '졸음이나 집중 부족일 수 있어요. 스트레칭 후 다시 해 보면 훨씬 빨라질 거예요.'];
}

function set(cls, big, sub) {
  arena.className = 'gm-arena gm-react ' + cls;
  $('big').textContent = big;
  $('sub').textContent = sub || '';
}

function renderStats() {
  $('sRound').textContent = `${times.length} / ${ROUNDS}`;
  $('sLast').textContent = times.length ? Math.round(times[times.length - 1]) : '-';
  $('sAvg').textContent = times.length ? Math.round(avg(times)) : '-';
  $('sBest').textContent = best ? best : '-';
  const chips = $('chips'); chips.replaceChildren();
  times.forEach((t, i) => chips.appendChild(el('span', '', `${i + 1}회 ${Math.round(t)}ms`)));
}

function begin() {
  state = 'wait';
  set('wait', '기다리세요…', '초록색이 되면 클릭!');
  timer = setTimeout(() => {
    state = 'go';
    startAt = performance.now();
    set('go', '지금 클릭!', '');
  }, 1500 + Math.random() * 3500);
}

function finish() {
  state = 'idle';
  const a = Math.round(avg(times));
  const [g, t] = grade(a);
  if (!best || a < best) { best = a; store('reaction.best', best); }
  set('idle', `평균 ${a}ms`, '아래 결과를 확인하세요');
  $('rGrade').textContent = g;
  $('rText').textContent = `5회 평균 ${a}ms (최고 ${Math.round(Math.min(...times))}ms / 최저 ${Math.round(Math.max(...times))}ms). ${t}` + (a === best ? ' 🎉 내 최고 기록이에요!' : '');
  $('result').hidden = false;
  renderStats();
}

function press() {
  if (state === 'idle' || state === 'early') {
    if (state === 'idle' && times.length >= ROUNDS) times = [];
    $('result').hidden = true;
    begin();
  } else if (state === 'wait') {
    clearTimeout(timer);
    state = 'early';
    set('early', '너무 빨라요!', '클릭하면 다시 시작합니다');
  } else if (state === 'go') {
    const ms = performance.now() - startAt;
    times.push(ms);
    renderStats();
    if (times.length >= ROUNDS) { finish(); return; }
    state = 'between';
    set('idle', `${Math.round(ms)}ms`, '클릭하면 다음 라운드');
    setTimeout(() => { if (state === 'between') state = 'idle'; }, 250);
  } else if (state === 'between') {
    /* 너무 빠른 연속 클릭 방지 */
  }
}

arena.addEventListener('pointerdown', (e) => { e.preventDefault(); press(); });
arena.addEventListener('keydown', (e) => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); press(); } });
$('again').addEventListener('click', () => { times = []; renderStats(); $('result').hidden = true; set('idle', '시작하려면 클릭', ''); window.scrollTo({ top: arena.offsetTop - 80, behavior: 'smooth' }); });
$('copy').addEventListener('click', () => {
  const a = Math.round(avg(times));
  copyText(`⚡ 반응속도 테스트 평균 ${a}ms (${grade(a)[0]}) - ${location.href}`).then(() => { $('copied').textContent = '복사했어요!'; }, () => { $('copied').textContent = '복사에 실패했어요.'; });
});
renderStats();
