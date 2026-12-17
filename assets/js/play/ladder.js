import { $, el, store, secureRandom, copyText } from './util.js';
import { bindShare, cardMeta, drawLadderCard } from './result-card.js';

// 사다리 타기: 2~8명, 결과 항목 직접 입력, 동물 캐릭터가 사다리를 타고 내려가요.
// 사다리는 버튼을 누를 때마다 암호학적 난수로 새로 만들고, 모든 이웃 줄 사이에 가로줄이 2개 이상 놓이도록 보정합니다.
// 가로줄 높이는 0~1 비율로 저장해서 화면 크기가 바뀌어도 같은 사다리가 그대로 다시 그려집니다.

const MIN = 2, MAX = 8;
const CHARS = [
  { k: 'cat', name: '고양이' }, { k: 'bear', name: '곰' }, { k: 'rabbit', name: '토끼' }, { k: 'chick', name: '병아리' },
  { k: 'frog', name: '개구리' }, { k: 'pig', name: '돼지' }, { k: 'panda', name: '판다' }, { k: 'fox', name: '여우' },
];
const CHAR_BY = Object.fromEntries(CHARS.map((c) => [c.k, c]));
const COLORS = ['#F2994A', '#2D9CDB', '#EB5757', '#27AE60', '#9B51E0', '#E2B93B', '#E86FA8', '#00A3A3'];
const PRESETS = [
  { label: '당첨·꽝', make: (n) => Array.from({ length: n }, (_, i) => (i === 0 ? '당첨 🎉' : '꽝')) },
  { label: '순서 정하기', make: (n) => Array.from({ length: n }, (_, i) => `${i + 1}번`) },
  { label: '벌칙', make: (n) => ['커피 쏘기 ☕', '통과 😎', '청소 🧹', '설거지 🍽️', '간식 사기 🍪', '노래 한 곡 🎤', '심부름 🏃', '안마 해주기 💆'].slice(0, n) },
  { label: '점심 메뉴', make: (n) => ['김치찌개', '짜장면', '돈가스', '비빔밥', '라멘', '햄버거', '쌀국수', '초밥'].slice(0, n) },
  { label: '비우기', make: (n) => Array.from({ length: n }, () => '') },
];
const WIN_RE = /당첨|1등|1번|🎉|통과/;
const NAME_MAX = 10, RES_MAX = 14;

const rnd = secureRandom;
const reduceMotion = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------------------------------------------------------------- 설정 상태 (이 브라우저에만 저장)
let setup = (() => {
  const s = store('ladder.setup');
  const ok = s && Array.isArray(s.players) && Array.isArray(s.results) && s.players.length === MAX && s.results.length === MAX;
  if (ok) {
    s.n = Math.min(MAX, Math.max(MIN, Number(s.n) || 4));
    s.players = s.players.map((p, i) => ({ name: String((p && p.name) || '').slice(0, NAME_MAX), char: CHAR_BY[p && p.char] ? p.char : CHARS[i].k }));
    s.results = s.results.map((r) => String(r || '').slice(0, RES_MAX));
    return s;
  }
  return { n: 4, players: CHARS.map((c) => ({ name: c.name, char: c.k })), results: PRESETS[0].make(MAX), hide: true, shuffle: false };
})();
const save = () => store('ladder.setup', setup);

// ---------------------------------------------------------------- 캐릭터 그리기
function circle(c, x, y, r, fill, stroke) {
  c.beginPath(); c.arc(x, y, r, 0, Math.PI * 2);
  if (fill) { c.fillStyle = fill; c.fill(); }
  if (stroke) { c.strokeStyle = stroke; c.stroke(); }
}
function ellipse(c, x, y, rx, ry, rot, fill, stroke) {
  c.beginPath(); c.ellipse(x, y, rx, ry, rot, 0, Math.PI * 2);
  if (fill) { c.fillStyle = fill; c.fill(); }
  if (stroke) { c.strokeStyle = stroke; c.stroke(); }
}
function tri(c, pts, fill, stroke) {
  c.beginPath(); c.moveTo(pts[0], pts[1]); c.lineTo(pts[2], pts[3]); c.lineTo(pts[4], pts[5]); c.closePath();
  if (fill) { c.fillStyle = fill; c.fill(); }
  if (stroke) { c.strokeStyle = stroke; c.stroke(); }
}

/** 동물 얼굴 하나 (중심 x,y, 반지름 r). happy 면 눈웃음 */
function drawChar(c, k, x, y, r, happy = false) {
  const OUT = 'rgba(60,40,30,.55)';
  c.save();
  c.lineWidth = Math.max(1.2, r * 0.07); c.lineJoin = 'round'; c.lineCap = 'round';
  const faces = { cat: '#FFD9A8', bear: '#C99A6B', rabbit: '#FFFFFF', chick: '#FFE066', frog: '#9EE07E', pig: '#FFC6D3', panda: '#FFFFFF', fox: '#FF9F57' };
  const face = faces[k] || '#FFD9A8';

  // 귀·머리 장식 (얼굴 뒤)
  if (k === 'cat') {
    tri(c, [x - r * 0.9, y - r * 0.25, x - r * 0.75, y - r * 1.05, x - r * 0.2, y - r * 0.8], face, OUT);
    tri(c, [x + r * 0.9, y - r * 0.25, x + r * 0.75, y - r * 1.05, x + r * 0.2, y - r * 0.8], face, OUT);
    tri(c, [x - r * 0.72, y - r * 0.45, x - r * 0.68, y - r * 0.85, x - r * 0.38, y - r * 0.72], '#FFA7B6');
    tri(c, [x + r * 0.72, y - r * 0.45, x + r * 0.68, y - r * 0.85, x + r * 0.38, y - r * 0.72], '#FFA7B6');
  } else if (k === 'fox') {
    tri(c, [x - r * 0.95, y - r * 0.15, x - r * 0.8, y - r * 1.15, x - r * 0.15, y - r * 0.8], face, OUT);
    tri(c, [x + r * 0.95, y - r * 0.15, x + r * 0.8, y - r * 1.15, x + r * 0.15, y - r * 0.8], face, OUT);
    tri(c, [x - r * 0.75, y - r * 0.4, x - r * 0.72, y - r * 0.92, x - r * 0.38, y - r * 0.7], '#5A3A2A');
    tri(c, [x + r * 0.75, y - r * 0.4, x + r * 0.72, y - r * 0.92, x + r * 0.38, y - r * 0.7], '#5A3A2A');
  } else if (k === 'bear' || k === 'panda') {
    const ear = k === 'panda' ? '#3A3A3A' : face;
    circle(c, x - r * 0.68, y - r * 0.7, r * 0.34, ear, OUT); circle(c, x + r * 0.68, y - r * 0.7, r * 0.34, ear, OUT);
    if (k === 'bear') { circle(c, x - r * 0.68, y - r * 0.7, r * 0.17, '#E8C39C'); circle(c, x + r * 0.68, y - r * 0.7, r * 0.17, '#E8C39C'); }
  } else if (k === 'rabbit') {
    ellipse(c, x - r * 0.38, y - r * 1.05, r * 0.24, r * 0.62, -0.15, face, OUT); ellipse(c, x + r * 0.38, y - r * 1.05, r * 0.24, r * 0.62, 0.15, face, OUT);
    ellipse(c, x - r * 0.38, y - r * 1.02, r * 0.11, r * 0.44, -0.15, '#FFC2D1'); ellipse(c, x + r * 0.38, y - r * 1.02, r * 0.11, r * 0.44, 0.15, '#FFC2D1');
  } else if (k === 'pig') {
    tri(c, [x - r * 0.85, y - r * 0.35, x - r * 0.8, y - r * 0.95, x - r * 0.3, y - r * 0.8], '#FFB0C2', OUT);
    tri(c, [x + r * 0.85, y - r * 0.35, x + r * 0.8, y - r * 0.95, x + r * 0.3, y - r * 0.8], '#FFB0C2', OUT);
  } else if (k === 'chick') {
    c.beginPath(); c.moveTo(x - r * 0.1, y - r * 0.95); c.quadraticCurveTo(x - r * 0.25, y - r * 1.35, x - r * 0.02, y - r * 1.3);
    c.moveTo(x + r * 0.05, y - r * 0.97); c.quadraticCurveTo(x + r * 0.2, y - r * 1.4, x + r * 0.3, y - r * 1.2);
    c.strokeStyle = '#E0B000'; c.stroke();
  } else if (k === 'frog') {
    circle(c, x - r * 0.48, y - r * 0.72, r * 0.36, face, OUT); circle(c, x + r * 0.48, y - r * 0.72, r * 0.36, face, OUT);
  }

  // 얼굴
  circle(c, x, y, r, face, OUT);
  if (k === 'fox') { ellipse(c, x, y + r * 0.42, r * 0.62, r * 0.45, 0, '#FFF4E8'); }
  if (k === 'panda') { ellipse(c, x - r * 0.38, y - r * 0.02, r * 0.22, r * 0.28, 0.5, '#3A3A3A'); ellipse(c, x + r * 0.38, y - r * 0.02, r * 0.22, r * 0.28, -0.5, '#3A3A3A'); }

  // 눈
  const eye = (ex, ey, er, light) => {
    if (happy) { c.beginPath(); c.arc(ex, ey + er * 0.4, er * 1.05, Math.PI * 1.15, Math.PI * 1.85); c.strokeStyle = light ? '#FFFFFF' : '#2B2320'; c.lineWidth = Math.max(1.4, r * 0.08); c.stroke(); return; }
    circle(c, ex, ey, er, light ? '#FFFFFF' : '#2B2320');
    if (!light) circle(c, ex - er * 0.35, ey - er * 0.35, er * 0.38, '#FFFFFF');
    else circle(c, ex, ey, er * 0.55, '#2B2320');
  };
  if (k === 'frog') {
    circle(c, x - r * 0.48, y - r * 0.74, r * 0.22, '#FFFFFF'); circle(c, x + r * 0.48, y - r * 0.74, r * 0.22, '#FFFFFF');
    eye(x - r * 0.48, y - r * 0.72, r * 0.12); eye(x + r * 0.48, y - r * 0.72, r * 0.12);
  } else {
    const ey = k === 'panda' ? y - r * 0.02 : y - r * 0.05, ex = k === 'chick' ? r * 0.3 : r * 0.36;
    eye(x - ex, ey, r * 0.12, k === 'panda'); eye(x + ex, ey, r * 0.12, k === 'panda');
  }

  // 볼터치
  c.globalAlpha = 0.55;
  ellipse(c, x - r * 0.6, y + r * 0.25, r * 0.17, r * 0.11, 0, '#FF8FA3'); ellipse(c, x + r * 0.6, y + r * 0.25, r * 0.17, r * 0.11, 0, '#FF8FA3');
  c.globalAlpha = 1;

  // 코·입
  c.lineWidth = Math.max(1.2, r * 0.07); c.strokeStyle = '#2B2320';
  const omega = (mx, my, w) => {
    c.beginPath(); c.arc(mx - w, my, w, 0, Math.PI); c.moveTo(mx + w * 2, my); c.arc(mx + w, my, w, 0, Math.PI); c.stroke();
  };
  if (k === 'chick') {
    tri(c, [x - r * 0.16, y + r * 0.15, x + r * 0.16, y + r * 0.15, x, y + r * 0.38], '#FF9F1C');
  } else if (k === 'pig') {
    ellipse(c, x, y + r * 0.3, r * 0.3, r * 0.21, 0, '#FFA3B8', OUT);
    circle(c, x - r * 0.1, y + r * 0.3, r * 0.05, '#C8576F'); circle(c, x + r * 0.1, y + r * 0.3, r * 0.05, '#C8576F');
  } else if (k === 'frog') {
    c.beginPath(); c.arc(x, y + r * 0.05, r * 0.42, Math.PI * 0.2, Math.PI * 0.8); c.stroke();
  } else if (k === 'bear' || k === 'panda') {
    if (k === 'bear') ellipse(c, x, y + r * 0.3, r * 0.3, r * 0.22, 0, '#E8C39C');
    ellipse(c, x, y + r * 0.2, r * 0.1, r * 0.07, 0, '#2B2320');
    omega(x, y + r * 0.3, r * 0.1);
  } else {
    ellipse(c, x, y + r * 0.17, r * 0.08, r * 0.06, 0, k === 'rabbit' ? '#FF8FA3' : '#2B2320');
    omega(x, y + r * 0.25, r * 0.1);
    if (k === 'cat') {
      c.lineWidth = Math.max(1, r * 0.04); c.strokeStyle = 'rgba(60,40,30,.5)';
      c.beginPath(); c.moveTo(x - r * 0.95, y + r * 0.08); c.lineTo(x - r * 0.62, y + r * 0.12); c.moveTo(x - r * 0.95, y + r * 0.26); c.lineTo(x - r * 0.62, y + r * 0.22);
      c.moveTo(x + r * 0.95, y + r * 0.08); c.lineTo(x + r * 0.62, y + r * 0.12); c.moveTo(x + r * 0.95, y + r * 0.26); c.lineTo(x + r * 0.62, y + r * 0.22); c.stroke();
    }
  }
  c.restore();
}

/** 작은 캔버스에 캐릭터 하나 (CSS 크기 size px) */
function avatar(k, size, color, happy = false) {
  const cv = document.createElement('canvas'), dpr = Math.min(3, window.devicePixelRatio || 1);
  cv.width = cv.height = Math.round(size * dpr); cv.style.width = cv.style.height = size + 'px';
  cv.className = 'ld-av';
  const c = cv.getContext('2d'); c.scale(dpr, dpr);
  if (color) { circle(c, size / 2, size / 2 + size * 0.06, size * 0.46, color + '33'); }
  drawChar(c, k, size / 2, size / 2 + size * 0.1, size * 0.3, happy);
  return cv;
}

// ---------------------------------------------------------------- 설정 화면
function renderSetup() {
  $('cnt').textContent = setup.n;
  $('cnt-minus').disabled = setup.n <= MIN; $('cnt-plus').disabled = setup.n >= MAX;
  $('hide').checked = setup.hide !== false; $('shuffle-res').checked = !!setup.shuffle;

  const nb = $('names'); nb.replaceChildren();
  const rb = $('results'); rb.replaceChildren();
  for (let i = 0; i < setup.n; i++) {
    const p = setup.players[i];
    const row = el('div', 'ld-row');
    const btn = el('button', 'ld-avbtn'); btn.type = 'button';
    btn.setAttribute('aria-label', `${i + 1}번 캐릭터 바꾸기 (지금: ${CHAR_BY[p.char].name})`);
    btn.appendChild(avatar(p.char, 40, COLORS[i]));
    btn.addEventListener('click', () => {
      // 다른 참가자가 쓰지 않는 다음 캐릭터로 (모두 쓰는 중이면 그냥 다음)
      const used = new Set(setup.players.slice(0, setup.n).filter((_, j) => j !== i).map((q) => q.char));
      const idx = CHARS.findIndex((c) => c.k === p.char);
      let next = CHARS[(idx + 1) % CHARS.length];
      for (let s = 1; s < CHARS.length; s++) { const c = CHARS[(idx + s) % CHARS.length]; if (!used.has(c.k)) { next = c; break; } }
      if (p.name === '' || p.name === CHAR_BY[p.char].name) p.name = next.name;   // 기본 이름이면 같이 바꿈
      p.char = next.k; save(); renderSetup();
      const b = $('names').children[i]; if (b) b.querySelector('button').focus();
    });
    const inp = el('input', 'in'); inp.type = 'text'; inp.maxLength = NAME_MAX; inp.value = p.name; inp.placeholder = `참가자 ${i + 1}`;
    inp.setAttribute('aria-label', `${i + 1}번 참가자 이름`);
    inp.addEventListener('input', () => { p.name = inp.value.slice(0, NAME_MAX); save(); });
    row.append(btn, inp); nb.appendChild(row);

    const rr = el('div', 'ld-row');
    const num = el('span', 'ld-num', String(i + 1));
    const ri = el('input', 'in'); ri.type = 'text'; ri.maxLength = RES_MAX; ri.value = setup.results[i]; ri.placeholder = `결과 ${i + 1}`;
    ri.setAttribute('aria-label', `${i + 1}번 결과`);
    ri.addEventListener('input', () => { setup.results[i] = ri.value.slice(0, RES_MAX); save(); });
    rr.append(num, ri); rb.appendChild(rr);
  }
}
$('cnt-minus').addEventListener('click', () => { if (setup.n > MIN) { setup.n--; save(); renderSetup(); } });
$('cnt-plus').addEventListener('click', () => {
  if (setup.n >= MAX) return;
  setup.n++;
  // 새로 늘어난 칸이 비어 있으면, 지금 결과가 '당첨·꽝' 구성일 때 꽝으로 채움
  const i = setup.n - 1;
  if (!setup.results[i] && setup.results.slice(0, i).some((r) => /꽝/.test(r))) setup.results[i] = '꽝';
  save(); renderSetup();
});
PRESETS.forEach((p) => {
  const b = el('button', 'btn sm ghost', p.label); b.type = 'button';
  b.addEventListener('click', () => {
    const arr = p.make(setup.n);
    for (let i = 0; i < setup.n; i++) setup.results[i] = arr[i] || '';
    save(); renderSetup();
  });
  $('presets').appendChild(b);
});
$('hide').addEventListener('change', () => { setup.hide = $('hide').checked; save(); });
$('shuffle-res').addEventListener('change', () => { setup.shuffle = $('shuffle-res').checked; save(); });

// ---------------------------------------------------------------- 사다리 만들기
let game = null;   // { n, players[], results[], rungs[{c, y}], runners[], hide }
const cv = $('cv'), ctx = cv.getContext('2d');
const PAD_T = 0.04, PAD_B = 0.04;

function makeRungs(n) {
  const R = Math.min(18, Math.max(9, n * 2 + 3));      // 가로줄이 놓일 수 있는 층 수
  const rows = Array.from({ length: R }, () => new Set());
  const free = (r, c) => !rows[r].has(c) && !rows[r].has(c - 1) && !rows[r].has(c + 1);
  for (let r = 0; r < R; r++) for (let c = 0; c < n - 1; c++) if (free(r, c) && rnd() < 0.42) rows[r].add(c);
  for (let c = 0; c < n - 1; c++) {                     // 이웃 줄 사이마다 최소 2개
    let cnt = rows.filter((s) => s.has(c)).length;
    for (let t = 0; cnt < 2 && t < 60; t++) { const r = Math.floor(rnd() * R); if (free(r, c)) { rows[r].add(c); cnt++; } }
  }
  const out = [], gap = 1 / (R + 1);
  rows.forEach((s, r) => s.forEach((c) => out.push({ c, y: gap * (r + 1) + (rnd() - 0.5) * gap * 0.5 })));
  return out;
}

/** 시작 줄에서 내려간 경로: [[줄, 높이(0~1)], ...] 와 도착 줄 */
function trace(start) {
  let col = start, y = 0;
  const pts = [[col, 0]];
  for (;;) {
    let next = null;
    for (const g of game.rungs) if ((g.c === col || g.c === col - 1) && g.y > y && (!next || g.y < next.y)) next = g;
    if (!next) break;
    pts.push([col, next.y]);
    col = next.c === col ? col + 1 : col - 1;
    pts.push([col, next.y]); y = next.y;
  }
  pts.push([col, 1]);
  return { pts, end: col };
}

let timers = [];
function stopAll() { cancelAnimationFrame(raf); raf = 0; last = 0; timers.forEach(clearTimeout); timers = []; }

function newGame() {
  stopAll();
  const n = setup.n;
  const players = setup.players.slice(0, n).map((p, i) => ({ name: p.name.trim() || `참가자 ${i + 1}`, char: p.char, color: COLORS[i] }));
  let results = setup.results.slice(0, n).map((r, i) => r.trim() || `결과 ${i + 1}`);
  if (setup.shuffle) {
    for (let i = results.length - 1; i > 0; i--) { const j = Math.floor(rnd() * (i + 1)); [results[i], results[j]] = [results[j], results[i]]; }
  }
  game = { n, players, results, rungs: [], runners: [], hide: setup.hide !== false, revealed: new Array(n).fill(-1) };
  game.rungs = makeRungs(n);
  game.runners = players.map((_, i) => Object.assign({ state: 'ready', d: 0 }, trace(i)));
  $('board').hidden = false; $('summary').hidden = true;
  $('go-all').disabled = false;
  renderEnds(); resize();
  $('board').scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
}

function renderEnds() {
  const n = game.n, cols = `repeat(${n}, minmax(0, 1fr))`;
  const tops = $('tops'), bots = $('bottoms');
  tops.style.gridTemplateColumns = cols; bots.style.gridTemplateColumns = cols;
  tops.replaceChildren(); bots.replaceChildren();
  const small = n >= 7;
  game.players.forEach((p, i) => {
    const b = el('button', 'ld-start'); b.type = 'button';
    const r = game.runners[i];
    b.disabled = r.state !== 'ready';
    b.setAttribute('aria-label', `${p.name} 출발`);
    b.appendChild(avatar(p.char, small ? 40 : 52, p.color, r.state === 'done'));
    b.appendChild(el('span', 'ld-name', p.name));
    b.style.setProperty('--pc', p.color);
    b.addEventListener('click', () => start(i));
    tops.appendChild(b);
  });
  game.results.forEach((res, j) => {
    const who = game.revealed[j];
    const shown = !game.hide || who >= 0;
    const card = el('div', 'ld-res' + (who >= 0 ? ' hit' : '') + (who >= 0 && WIN_RE.test(res) ? ' win' : ''));
    if (who >= 0) card.style.setProperty('--pc', game.players[who].color);
    card.appendChild(el('span', 'ld-restext', shown ? res : '❓'));
    if (who >= 0) card.appendChild(el('span', 'ld-who', game.players[who].name));
    bots.appendChild(card);
  });
}

// ---------------------------------------------------------------- 그리기·애니메이션
let W = 0, H = 0;
function resize() {
  if (!game) return;
  const dpr = Math.min(3, window.devicePixelRatio || 1);
  W = cv.clientWidth || 600;
  H = Math.round(Math.min(460, Math.max(280, W * 0.72)));
  cv.style.height = H + 'px';
  cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  draw();
}
const X = (col) => (col + 0.5) * W / game.n;
const Y = (f) => H * PAD_T + f * H * (1 - PAD_T - PAD_B);

function pathPx(pts) { return pts.map(([c, f]) => [X(c), Y(f)]); }
function pathLen(p) { let L = 0; for (let i = 1; i < p.length; i++) L += Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]); return L; }
/** 경로를 거리 d 까지 그리고 끝점을 돌려줌 */
function strokeTo(p, d) {
  ctx.beginPath(); ctx.moveTo(p[0][0], p[0][1]);
  let left = d, at = p[0];
  for (let i = 1; i < p.length; i++) {
    const seg = Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]);
    if (left >= seg) { ctx.lineTo(p[i][0], p[i][1]); left -= seg; at = p[i]; continue; }
    const t = seg ? left / seg : 0;
    at = [p[i - 1][0] + (p[i][0] - p[i - 1][0]) * t, p[i - 1][1] + (p[i][1] - p[i - 1][1]) * t];
    ctx.lineTo(at[0], at[1]); break;
  }
  ctx.stroke();
  return at;
}

function draw() {
  if (!game) return;
  ctx.clearRect(0, 0, W, H);
  const n = game.n, lw = Math.max(4, Math.min(7, W / n / 14));
  ctx.lineCap = 'round'; ctx.lineJoin = 'round';
  // 세로 기둥 (나무 사다리 느낌)
  ctx.strokeStyle = '#C79A6B'; ctx.lineWidth = lw + 1;
  for (let i = 0; i < n; i++) { ctx.beginPath(); ctx.moveTo(X(i), Y(0)); ctx.lineTo(X(i), Y(1)); ctx.stroke(); }
  // 가로줄
  ctx.strokeStyle = '#DDB487'; ctx.lineWidth = lw;
  for (const g of game.rungs) { ctx.beginPath(); ctx.moveTo(X(g.c), Y(g.y)); ctx.lineTo(X(g.c + 1), Y(g.y)); ctx.stroke(); }
  // 지나온 길
  const heads = [];
  game.runners.forEach((r, i) => {
    if (r.state === 'ready') return;
    const p = pathPx(r.pts), L = pathLen(p);
    ctx.strokeStyle = game.players[i].color; ctx.lineWidth = lw + 3; ctx.globalAlpha = 0.85;
    const at = strokeTo(p, r.state === 'done' ? L : r.d * L);
    ctx.globalAlpha = 1;
    heads.push([i, at, r.state === 'done']);
  });
  // 캐릭터 (달리는 중이면 길 위, 도착하면 맨 아래)
  const rad = Math.max(11, Math.min(20, W / n / 4.2));
  heads.forEach(([i, at, done]) => {
    ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.25)'; ctx.shadowBlur = 6; ctx.shadowOffsetY = 2;
    circle(ctx, at[0], at[1] - (done ? rad * 0.2 : 0), rad * 1.08, '#FFFFFF');
    ctx.restore();
    drawChar(ctx, game.players[i].char, at[0], at[1] + rad * 0.08 - (done ? rad * 0.2 : 0), rad * 0.8, done);
  });
}

let raf = 0, last = 0;
function tick(t) {
  const dt = last ? Math.min(0.05, (t - last) / 1000) : 0; last = t;
  let running = false;
  game.runners.forEach((r, i) => {
    if (r.state !== 'run') return;
    const L = pathLen(pathPx(r.pts)) || 1;
    const speed = (reduceMotion ? 1400 : Math.max(260, L / 3.2));   // 경로가 길어도 3초 안팎
    r.d = Math.min(1, r.d + speed * dt / L);
    if (r.d >= 1) arrive(i); else running = true;
  });
  draw();
  if (running) raf = requestAnimationFrame(tick); else { raf = 0; last = 0; }
}

function start(i) {
  if (!game || game.runners[i].state !== 'ready') return;
  game.runners[i].state = 'run'; game.runners[i].d = 0;
  const b = $('tops').children[i]; if (b) b.disabled = true;
  if (!raf) { last = 0; raf = requestAnimationFrame(tick); }
}

function arrive(i) {
  const r = game.runners[i];
  r.state = 'done'; r.d = 1;
  game.revealed[r.end] = i;
  renderEnds();
  if (game.runners.every((x) => x.state === 'done')) finish();
}

$('go-all').addEventListener('click', () => {
  if (!game) return;
  $('go-all').disabled = true;
  game.runners.forEach((r, i) => { if (r.state === 'ready') timers.push(setTimeout(() => start(i), reduceMotion ? 0 : i * 280)); });
});

function finish() {
  $('go-all').disabled = true;
  const ul = $('sumlist'); ul.replaceChildren();
  game.players.forEach((p, i) => {
    const res = game.results[game.runners[i].end];
    const li = el('li', WIN_RE.test(res) ? 'win' : '');
    li.style.setProperty('--pc', p.color);
    li.appendChild(avatar(p.char, 36, p.color, true));
    li.appendChild(el('b', '', p.name));
    li.appendChild(el('span', 'ld-arrow', '→'));
    li.appendChild(el('span', '', res));
    ul.appendChild(li);
  });
  $('copied').textContent = '';
  $('summary').hidden = false;
  // 놀이터 게시판 공유: 결과 카드 이미지 + "이름 → 결과" 줄
  const rows = game.players.map((p, i) => ({ name: p.name, result: game.results[game.runners[i].end], color: p.color, win: WIN_RE.test(game.results[game.runners[i].end]) }));
  const meta = cardMeta();
  bindShare($('share'), 'test:ladder', rows.map((r) => `${r.name} → ${r.result}`), () => drawLadderCard(document.createElement('canvas'), { ...meta, rows }));
}

$('copy').addEventListener('click', () => {
  if (!game) return;
  const lines = game.players.map((p, i) => `${p.name} → ${game.results[game.runners[i].end]}`);
  copyText('🪜 사다리 타기 결과\n' + lines.join('\n') + '\n' + location.origin + location.pathname)
    .then(() => { $('copied').textContent = '결과를 복사했어요.'; })
    .catch(() => { $('copied').textContent = '복사하지 못했어요.'; });
});

$('make').addEventListener('click', newGame);
$('remake').addEventListener('click', newGame);
$('edit').addEventListener('click', () => {
  stopAll();
  $('board').hidden = true; $('summary').hidden = true; game = null;
  document.querySelector('.ld-setup').scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
});

let rt = 0;
window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(resize, 120); });

renderSetup();
