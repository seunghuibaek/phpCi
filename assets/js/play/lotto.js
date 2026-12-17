import { LOTTO_DRAWS, LOTTO_LAST_DRAW, LOTTO_LAST_DATE } from './lotto-data.js';
import { $, el, hashSeed, seededRng, secureRandom, copyText } from './util.js';
import { decompose, syllableStroke } from './hangul.js';
import { suriReading } from './name-data.js';
import { bindShare, cardMeta, drawLottoCard } from './result-card.js';

const ALL = Array.from({ length: 45 }, (_, i) => i + 1);
const LAST = LOTTO_DRAWS[LOTTO_DRAWS.length - 1].slice(0, 6);
const PAST_FIRST = new Set(LOTTO_DRAWS.map((d) => d.slice(0, 6).sort((a, b) => a - b).join('-')));

let pickMode = 'ex';
const excluded = new Set(), fixed = new Set();
let lastResult = [];

$('dataInfo').textContent = `1~${LOTTO_LAST_DRAW}회(${LOTTO_LAST_DATE} 추첨)`;

/* ---------- 번호판 ---------- */
function ballClass(n) { return 'b' + (n <= 10 ? 1 : n <= 20 ? 2 : n <= 30 ? 3 : n <= 40 ? 4 : 5); }
function ball(n, size) { return el('span', `ball ${ballClass(n)} ${size || ''}`, String(n)); }

const numsEl = $('nums');
ALL.forEach((n) => {
  const b = el('button', '', String(n)); b.type = 'button'; b.dataset.n = n;
  b.setAttribute('aria-label', `${n}번`);
  b.addEventListener('click', () => {
    const set = pickMode === 'ex' ? excluded : fixed, other = pickMode === 'ex' ? fixed : excluded;
    if (set.has(n)) set.delete(n); else { set.add(n); other.delete(n); }
    syncPick();
  });
  numsEl.appendChild(b);
});
function syncPick() {
  numsEl.querySelectorAll('button').forEach((b) => {
    const n = Number(b.dataset.n);
    b.className = excluded.has(n) ? 'ex' : fixed.has(n) ? 'inc' : '';
  });
  $('pickInfo').textContent = `제외 ${excluded.size}개 · 고정 ${fixed.size}개` + (fixed.size > 6 ? ' (고정수는 6개까지만 사용돼요)' : '');
  $('exText').value = [...excluded].sort((a, b) => a - b).join(', ');
}
document.querySelectorAll('[data-pick]').forEach((b) => b.addEventListener('click', () => {
  pickMode = b.dataset.pick;
  document.querySelectorAll('[data-pick]').forEach((x) => x.classList.toggle('on', x === b));
}));
$('clearPick').addEventListener('click', () => { excluded.clear(); fixed.clear(); syncPick(); });
$('exText').addEventListener('change', () => {
  excluded.clear();
  $('exText').value.split(/[^0-9]+/).map(Number).filter((n) => n >= 1 && n <= 45).forEach((n) => { excluded.add(n); fixed.delete(n); });
  syncPick();
});

/* ---------- 통계 ---------- */
function windowDraws() {
  const n = Number($('range').value);
  return n > 0 ? LOTTO_DRAWS.slice(-n) : LOTTO_DRAWS;
}
function freqOf(draws) {
  const f = new Array(46).fill(0);
  draws.forEach((d) => { for (let i = 0; i < 6; i++) f[d[i]]++; });
  return f;
}
function gapOf() { // 마지막 출현 이후 지난 회차 수
  const g = new Array(46).fill(LOTTO_DRAWS.length);
  LOTTO_DRAWS.forEach((d, idx) => { for (let i = 0; i < 6; i++) g[d[i]] = LOTTO_DRAWS.length - 1 - idx; });
  return g;
}
function renderFreq() {
  const draws = windowDraws(), f = freqOf(draws);
  const max = Math.max(...f.slice(1)), sorted = ALL.slice().sort((a, b) => f[b] - f[a] || a - b);
  const hot = new Set(sorted.slice(0, 6)), cold = new Set(sorted.slice(-6));
  $('statInfo').textContent = `${draws.length}회 기준 · 빨강=많이 나온 상위 6개, 회색=적게 나온 하위 6개 (기대 평균 ${(draws.length * 6 / 45).toFixed(1)}회)`;
  const box = $('freq'); box.replaceChildren();
  ALL.forEach((n) => {
    const r = el('div', 'fr' + (hot.has(n) ? ' hot' : cold.has(n) ? ' cold' : ''));
    r.appendChild(el('span', '', String(n)));
    const bar = el('span', 'fb'), i = el('i'); i.style.width = (f[n] / max * 100) + '%'; bar.appendChild(i); r.appendChild(bar);
    r.appendChild(el('span', '', String(f[n])));
    box.appendChild(r);
  });
}
$('range').addEventListener('change', renderFreq);

/* ---------- 이름 획수 ---------- */
function nameInfo(name) {
  const chars = [...name.trim()].filter((c) => decompose(c));
  if (!chars.length) return null;
  const strokes = chars.map(syllableStroke);
  const total = strokes.reduce((a, b) => a + b, 0);
  const cand = [];
  const push = (v) => { v = ((v - 1) % 45 + 45) % 45 + 1; if (!cand.includes(v)) cand.push(v); };
  strokes.forEach((s) => push(s));
  let cum = 0; strokes.forEach((s) => { cum += s; push(cum); });
  for (let i = 0; i < strokes.length; i++) for (let j = i + 1; j < strokes.length; j++) push(strokes[i] + strokes[j]);
  push(total);
  push(total * 2);
  if (strokes.length >= 3) push(strokes[0] * strokes[1] + strokes[2]);
  return { chars, strokes, total, cand, suri: suriReading(total) };
}
function renderName() {
  const info = nameInfo($('name').value);
  const box = $('strokeBox');
  if (!info) { box.hidden = true; return null; }
  box.hidden = false; box.replaceChildren();
  const p1 = el('p'); p1.style.margin = '0 0 6px';
  p1.textContent = info.chars.map((c, i) => `${c} ${info.strokes[i]}획`).join(' + ') + ` = 총 ${info.total}획`;
  const p2 = el('p'); p2.style.margin = '0 0 6px';
  const g = el('span', 'grade ' + info.suri.grade, info.suri.label);
  p2.append(g, `${info.suri.n}수 · ${info.suri.word}. ${info.suri.tail}`);
  const p3 = el('p'); p3.style.margin = '0';
  p3.append('이름 행운수 ');
  info.cand.forEach((n) => { p3.appendChild(ball(n, 'mini')); p3.append(' '); });
  box.append(p1, p2, p3);
  return info;
}
$('name').addEventListener('input', renderName);

/* ---------- 필터 ---------- */
function opts() {
  return {
    sum: $('fSum').checked, odd: $('fOdd').checked, low: $('fLow').checked, run: $('fRun').checked, end: $('fEnd').checked,
    sec: $('fSec').checked, past: $('fPast').checked, carry: Number($('fCarry').value), mode: $('wMode').value,
  };
}
function check(nums, o) {
  const s = nums.reduce((a, b) => a + b, 0);
  if (o.sum && (s < 100 || s > 175)) return '합계';
  if (o.odd) { const od = nums.filter((n) => n % 2).length; if (od < 2 || od > 4) return '홀짝'; }
  if (o.low) { const lo = nums.filter((n) => n <= 22).length; if (lo < 2 || lo > 4) return '고저'; }
  if (o.run) { for (let i = 0; i + 2 < 6; i++) if (nums[i + 1] === nums[i] + 1 && nums[i + 2] === nums[i] + 2) return '연속'; }
  if (o.end) { const c = {}; for (const n of nums) { c[n % 10] = (c[n % 10] || 0) + 1; if (c[n % 10] >= 3) return '끝수'; } }
  if (o.sec) { const c = [0, 0, 0, 0, 0]; for (const n of nums) { const k = Math.min(4, Math.floor(n / 10)); if (++c[k] > 3) return '구간'; } }
  if (o.carry >= 0 && nums.filter((n) => LAST.includes(n)).length > o.carry) return '이월수';
  if (o.past && PAST_FIRST.has(nums.join('-'))) return '역대1등';
  return '';
}
function describe(nums) {
  const s = nums.reduce((a, b) => a + b, 0), od = nums.filter((n) => n % 2).length, lo = nums.filter((n) => n <= 22).length;
  return `합계 ${s} · 홀${od}:짝${6 - od} · 저${lo}:고${6 - lo}`;
}

function weightsFor(mode) {
  const w = new Array(46).fill(1);
  if (mode === 'hot') { const f = freqOf(windowDraws()); ALL.forEach((n) => { w[n] = f[n] + 1; }); }
  else if (mode === 'cold') { const g = gapOf(); ALL.forEach((n) => { w[n] = g[n] + 1; }); }
  return w;
}
function weightedPick(pool, w, rng) {
  let total = 0; for (const n of pool) total += w[n];
  let r = rng() * total;
  for (let i = 0; i < pool.length; i++) { r -= w[pool[i]]; if (r <= 0) return i; }
  return pool.length - 1;
}

function makeGame(gi, o, info, useName, rng, nameCnt) {
  const fixedList = [...fixed].filter((n) => !excluded.has(n)).slice(0, 6);
  const w = weightsFor(o.mode);
  const reasons = {};
  for (let attempt = 0; attempt < 6000; attempt++) {
    const chosen = new Set(fixedList);
    const notes = [];
    if (useName && info) {
      // 게임마다 이름 행운수를 돌려 가며 사용
      const cand = info.cand.filter((n) => !excluded.has(n) && !chosen.has(n));
      const take = Math.min(nameCnt, cand.length, 6 - chosen.size);
      const start = cand.length ? (gi * take + (attempt > 200 ? attempt : 0)) % cand.length : 0;
      for (let k = 0; k < take; k++) { const n = cand[(start + k) % cand.length]; chosen.add(n); notes.push(n); }
    }
    const pool = ALL.filter((n) => !excluded.has(n) && !chosen.has(n));
    if (pool.length < 6 - chosen.size) return { error: '제외한 번호가 너무 많아요. 제외수를 줄여 주세요.' };
    while (chosen.size < 6) {
      const i = weightedPick(pool, w, rng);
      chosen.add(pool[i]); pool.splice(i, 1);
    }
    const nums = [...chosen].sort((a, b) => a - b);
    const bad = check(nums, o);
    if (!bad) return { nums, nameNums: notes.filter((n) => nums.includes(n)) };
    reasons[bad] = (reasons[bad] || 0) + 1;
  }
  const top = Object.entries(reasons).sort((a, b) => b[1] - a[1])[0];
  return { error: `조건을 만족하는 조합을 찾지 못했어요${top ? ` (주로 '${top[0]}' 조건에서 걸림)` : ''}. 필터를 줄이거나 고정수·제외수를 조정해 보세요.` };
}

function generate() {
  const msg = $('msg'); msg.textContent = ''; msg.className = 'msg';
  const o = opts(), info = renderName(), useName = $('useName').checked && !!info;
  const nameCnt = Number($('nameCnt').value), games = Number($('games').value);
  if (fixed.size > 6) fixed.clear();
  const today = new Date().toISOString().slice(0, 10);
  const rng = ($('daily').checked && info) ? seededRng(hashSeed(info.chars.join('') + today)) : secureRandom;
  const out = [];
  const seen = new Set();
  for (let g = 0; g < games; g++) {
    let r, tries = 0;
    do { r = makeGame(g, o, info, useName, rng, nameCnt); tries++; } while (r.nums && seen.has(r.nums.join('-')) && tries < 50);
    if (r.error) { msg.textContent = r.error; if (!out.length) { renderResults([]); return; } break; }
    seen.add(r.nums.join('-'));
    out.push(r);
  }
  renderResults(out);
}

function renderResults(list) {
  lastResult = list.map((r) => r.nums);
  const box = $('results'); box.replaceChildren();
  if (!list.length) { box.appendChild(el('p', 'note', '조건에 맞는 번호가 없어요.')); $('copy').disabled = true; if ($('share')) $('share').hidden = true; return; }
  const labels = 'ABCDEFGHIJ';
  list.forEach((r, i) => {
    const row = el('div', 'lt-row');
    row.appendChild(el('span', 'tag', labels[i]));
    r.nums.forEach((n) => {
      const b = ball(n);
      if (fixed.has(n)) b.title = '고정수'; else if (r.nameNums.includes(n)) b.title = '이름 행운수';
      if (r.nameNums.includes(n)) b.style.outline = '3px solid var(--acc)';
      row.appendChild(b);
    });
    row.appendChild(el('span', 'why', describe(r.nums) + (r.nameNums.length ? ` · 이름 행운수 ${r.nameNums.join(', ')} 포함` : '')));
    box.appendChild(row);
  });
  $('copy').disabled = false;
  $('copied').textContent = '';
  const meta = cardMeta();   // 놀이터 게시판 공유: 번호 카드 이미지 + 번호 줄
  bindShare($('share'), 'test:lotto', lastResult.map((n, i) => 'ABCDEFGHIJ'[i] + '  ' + n.map((x) => String(x).padStart(2, '0')).join(' ')), () => drawLottoCard(document.createElement('canvas'), { ...meta, games: lastResult }));
}

$('go').addEventListener('click', generate);
$('copy').addEventListener('click', () => {
  const t = lastResult.map((n, i) => 'ABCDEFGHIJ'[i] + '  ' + n.map((x) => String(x).padStart(2, '0')).join(' ')).join('\n');
  copyText(t).then(() => { $('copied').textContent = '복사했어요!'; }, () => { $('copied').textContent = '복사에 실패했어요.'; });
});

/* ---------- 내 번호 성적 확인 ---------- */
$('chkBtn').addEventListener('click', () => {
  const out = $('chkOut'); out.replaceChildren();
  const nums = [...new Set($('chkIn').value.split(/[^0-9]+/).filter(Boolean).map(Number))];
  if (nums.length !== 6 || nums.some((n) => n < 1 || n > 45)) { out.textContent = '1~45 사이의 서로 다른 번호 6개를 입력해 주세요.'; return; }
  nums.sort((a, b) => a - b);
  const cnt = { 6: 0, '5b': 0, 5: 0, 4: 0, 3: 0 };
  let best = { m: 0, draw: 0 };
  LOTTO_DRAWS.forEach((d, i) => {
    const m = nums.filter((n) => d.slice(0, 6).includes(n)).length;
    if (m === 6) cnt[6]++; else if (m === 5) { if (nums.includes(d[6])) cnt['5b']++; else cnt[5]++; } else if (m === 4) cnt[4]++; else if (m === 3) cnt[3]++;
    if (m > best.m) best = { m, draw: i + 1 };
  });
  const p = el('p'); p.style.margin = '0 0 6px';
  nums.forEach((n) => { p.appendChild(ball(n, 'sm')); p.append(' '); });
  const t = el('p'); t.style.margin = '0';
  t.textContent = `${LOTTO_DRAWS.length}회 동안 1등 ${cnt[6]}번 · 2등 ${cnt['5b']}번 · 3등 ${cnt[5]}번 · 4등 ${cnt[4]}번 · 5등 ${cnt[3]}번 해당했을 거예요. 가장 많이 겹친 회차는 ${best.draw}회(${best.m}개)입니다.` + (cnt[6] ? ' 🎉 과거에 1등이었던 조합이에요! (이미 나온 조합이 또 나올 확률은 다른 조합과 같습니다)' : '');
  out.append(p, t);
});

syncPick();

// 운세의 "행운 숫자로 뽑기"에서 온 경우: /lotto?inc=3,8 → 고정수로 미리 선택
const preset = (new URLSearchParams(location.search).get('inc') || '').split(/[^0-9]+/).map(Number).filter((n) => n >= 1 && n <= 45).slice(0, 6);
if (preset.length) {
  preset.forEach((n) => fixed.add(n));
  syncPick();
  $('pickInfo').textContent += ` · 행운 숫자 ${preset.join(', ')}을(를) 고정수로 넣었어요`;
}
renderFreq();
