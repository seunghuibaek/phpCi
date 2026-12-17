import { $, el, store, copyText } from './util.js';
import { keystrokes } from './hangul.js';

const KO = [
  '가는 말이 고와야 오는 말이 곱다.', '낮말은 새가 듣고 밤말은 쥐가 듣는다.', '세 살 버릇 여든까지 간다.', '백지장도 맞들면 낫다.',
  '티끌 모아 태산이다.', '호랑이도 제 말 하면 온다.', '천 리 길도 한 걸음부터 시작된다.', '아는 길도 물어 가라.',
  '소 잃고 외양간 고친다.', '원숭이도 나무에서 떨어진다.', '꿩 먹고 알 먹고 도랑 치고 가재 잡는다.', '될성부른 나무는 떡잎부터 알아본다.',
  '오늘 할 일을 내일로 미루지 말자.', '실패는 성공으로 가는 가장 빠른 길이다.', '작은 습관이 모여 큰 변화를 만든다.',
  '지금 이 순간이 내 인생에서 가장 젊은 날이다.', '천천히 가도 멈추지만 않으면 된다.', '행복은 멀리 있지 않고 오늘 하루 속에 있다.',
  '좋은 아침입니다. 오늘도 힘차게 시작해 봐요.', '비 오는 날에는 따뜻한 차 한 잔이 생각난다.', '주말에는 가까운 공원에서 산책을 하고 싶다.',
  '책 한 권을 읽으면 생각의 폭이 한 뼘 넓어진다.', '친구와 함께 먹는 라면은 언제나 맛있다.', '가을 하늘은 높고 바람은 시원하게 분다.',
];
const EN = [
  'The quick brown fox jumps over the lazy dog.', 'Practice makes perfect, so keep typing every day.', 'A journey of a thousand miles begins with a single step.',
  'Good things come to those who wait and work hard.', 'Time flies like an arrow, fruit flies like a banana.', 'Where there is a will, there is always a way.',
  'Small steps every day lead to big results over time.', 'Coffee in the morning makes the whole day brighter.', 'Never put off until tomorrow what you can do today.',
  'Reading a good book is like taking a trip to somewhere new.', 'Typing fast is useful, but typing accurately is even better.', 'The best way to predict the future is to create it.',
];

const COUNT = 5;
let mode = 'ko', list = [], idx = 0, running = false, startAt = 0, results = [];
const inp = $('inp'), box = $('text');
let best = store('typing.best.' + mode) || 0;

function pick() {
  const src = (mode === 'ko' ? KO : EN).slice();
  for (let i = src.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [src[i], src[j]] = [src[j], src[i]]; }
  return src.slice(0, COUNT);
}

function showTarget(typed) {
  const target = list[idx];
  box.replaceChildren();
  const chars = [...target], t = [...(typed || '')];
  chars.forEach((c, i) => {
    const s = el('span', i < t.length ? (t[i] === c ? 'ok' : 'bad') : '', c);
    box.appendChild(s);
  });
}

function similarity(a, b) {
  const x = [...a], y = [...b];
  let ok = 0;
  for (let i = 0; i < x.length; i++) if (y[i] === x[i]) ok++;
  return { ok, total: Math.max(x.length, y.length) };
}

function liveHud() {
  if (!running) return;
  const sec = (performance.now() - startAt) / 1000;
  const doneKeys = results.reduce((s, r) => s + r.keys, 0);
  $('hCpm').textContent = sec > 0.5 ? Math.round((doneKeys / sec) * 60) : 0;
  const tot = results.reduce((s, r) => s + r.total, 0), ok = results.reduce((s, r) => s + r.ok, 0);
  $('hAcc').textContent = tot ? Math.round((ok / tot) * 100) + '%' : '-';
}

function start() {
  list = pick(); idx = 0; results = []; running = false;
  best = store('typing.best.' + mode) || 0;
  $('result').hidden = true;
  inp.disabled = false; inp.value = ''; inp.focus();
  $('hNo').textContent = 1; $('hCpm').textContent = 0; $('hAcc').textContent = '-';
  showTarget('');
  $('start').textContent = '다시 시작';
}

function grade(cpm) {
  if (mode === 'en') cpm = cpm * 1.0;
  if (cpm < 200) return ['입문 🌱', '자판 위치를 익히는 단계예요. 천천히 정확하게 치는 연습부터 해 보세요.'];
  if (cpm < 300) return ['보통 🙂', '채팅과 문서 작성에 무리가 없는 속도입니다.'];
  if (cpm < 400) return ['빠름 🚀', '업무용으로 충분히 빠른 속도예요.'];
  if (cpm < 500) return ['매우 빠름 ⚡', '숙련된 타자 수준입니다. 대단해요!'];
  return ['고수 👑', '속기·대회 수준의 속도예요.'];
}

function finish() {
  running = false; inp.disabled = true;
  const sec = (performance.now() - startAt) / 1000;
  const keys = results.reduce((s, r) => s + r.keys, 0);
  const cpm = Math.round((keys / sec) * 60);
  const tot = results.reduce((s, r) => s + r.total, 0), ok = results.reduce((s, r) => s + r.ok, 0);
  const acc = tot ? Math.round((ok / tot) * 100) : 0;
  const isBest = cpm > best && acc >= 80;
  if (isBest) { best = cpm; store('typing.best.' + mode, best); }
  const [g, t] = grade(cpm);
  $('rCpm').textContent = cpm; $('rAcc').textContent = acc + '%'; $('rTime').textContent = sec.toFixed(1); $('rBest').textContent = best || '-';
  $('rGrade').textContent = g;
  $('rText').textContent = t + (acc < 90 ? ' 정확도가 90% 미만이에요. 속도보다 정확도를 먼저 올려 보세요.' : ' 정확도도 안정적입니다.') + (isBest ? ' 🎉 내 최고 기록!' : (acc < 80 ? ' (정확도 80% 미만은 최고 기록에 반영하지 않아요)' : ''));
  const ol = $('rList'); ol.replaceChildren();
  results.forEach((r) => ol.appendChild(el('li', '', `${r.target}  —  ${Math.round(r.acc)}% / ${r.sec.toFixed(1)}초`)));
  $('result').hidden = false;
  window._tyLast = { cpm, acc };
}

inp.addEventListener('input', () => {
  if (!running && inp.value.length) { running = true; startAt = performance.now(); lastAt = startAt; }
  showTarget(inp.value);
});
let lastAt = 0;
inp.addEventListener('keydown', (e) => {
  if (e.key !== 'Enter' || e.isComposing) return;
  e.preventDefault();
  if (!running) return;
  const target = list[idx], typed = inp.value.trim();
  const s = similarity(target, typed);
  const now = performance.now();
  // 타수는 정확히 친 글자 비율만큼 인정
  results.push({ target, keys: Math.round(keystrokes(target) * (s.ok / s.total)), ok: s.ok, total: s.total, acc: (s.ok / s.total) * 100, sec: (now - lastAt) / 1000 });
  lastAt = now;
  idx++;
  inp.value = '';
  if (idx >= COUNT) { finish(); return; }
  $('hNo').textContent = idx + 1;
  showTarget('');
});
setInterval(liveHud, 300);

$('start').addEventListener('click', start);
$('again').addEventListener('click', () => { start(); window.scrollTo({ top: box.offsetTop - 100, behavior: 'smooth' }); });
document.querySelectorAll('[data-mode]').forEach((b) => b.addEventListener('click', () => {
  mode = b.dataset.mode;
  document.querySelectorAll('[data-mode]').forEach((x) => x.classList.toggle('on', x === b));
  inp.disabled = true; running = false; box.textContent = '시작 버튼을 눌러 주세요.'; $('result').hidden = true;
}));
$('copy').addEventListener('click', () => {
  const r = window._tyLast || { cpm: 0, acc: 0 };
  copyText(`⌨️ 타자 속도 ${r.cpm}타/분, 정확도 ${r.acc}% - ${location.href}`).then(() => { $('copied').textContent = '복사했어요!'; }, () => { $('copied').textContent = '복사에 실패했어요.'; });
});
