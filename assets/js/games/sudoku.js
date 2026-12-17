import { el, store, chip, button, clear, timer, mmss, isTyping } from './common.js';
import { play } from './sfx.js';

const CLUES = { easy: 40, medium: 32, hard: 25 };
const peers = Array.from({ length: 81 }, (_, i) => {
  const r = Math.floor(i / 9), c = i % 9, s = new Set();
  for (let k = 0; k < 9; k++) { s.add(r * 9 + k); s.add(k * 9 + c); }
  const br = r - (r % 3), bc = c - (c % 3);
  for (let y = 0; y < 3; y++) for (let x = 0; x < 3; x++) s.add((br + y) * 9 + bc + x);
  s.delete(i); return [...s];
});

function shuffle(a) { for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }

/** 해의 개수를 limit 까지 센다 (grid 는 변경 후 복원) */
function countSolutions(g, limit, randomize) {
  let count = 0, sol = null;
  function cands(i) { let m = 0x3FE; for (const p of peers[i]) if (g[p]) m &= ~(1 << g[p]); return m; }
  function rec() {
    let best = -1, bm = 0, bc = 10;
    for (let i = 0; i < 81; i++) if (!g[i]) {
      const m = cands(i); let c = 0; for (let v = m; v; v &= v - 1) c++;
      if (c < bc) { bc = c; best = i; bm = m; if (c <= 1) break; }
    }
    if (best < 0) { count++; if (!sol) sol = g.slice(); return count >= limit; }
    if (bc === 0) return false;
    let vals = []; for (let v = 1; v <= 9; v++) if (bm & (1 << v)) vals.push(v);
    if (randomize) shuffle(vals);
    for (const v of vals) { g[best] = v; if (rec()) { g[best] = 0; return true; } }
    g[best] = 0; return false;
  }
  rec(); return { count, sol };
}

function generate(clues) {
  const full = new Array(81).fill(0);
  const { sol } = countSolutions(full, 1, true);
  const puzzle = sol.slice();
  let left = 81;
  for (const i of shuffle(Array.from({ length: 81 }, (_, k) => k))) {
    if (left <= clues) break;
    const keep = puzzle[i]; puzzle[i] = 0;
    if (countSolutions(puzzle.slice(), 2, false).count !== 1) puzzle[i] = keep; else left--;
  }
  return { puzzle, sol };
}

export default function init(root, level) {
  const clues = CLUES[level] || 32, bestKey = 'sudoku.best.' + level;
  let puzzle, sol, cur, notes, sel = -1, noteMode = false, hints = 0, mistakes = 0, done = false;

  const bar = el('div', 'gx-bar');
  const cTime = chip(bar, '시간', '00:00'), cMis = chip(bar, '실수', 0), cBest = chip(bar, '최고 기록', store(bestKey) ? mmss(store(bestKey)) : '-');
  const tm = timer((s) => cTime.set(mmss(s)));
  const board = el('div', 'sdk'); board.setAttribute('role', 'grid');
  const pad = el('div', 'sdk-pad');
  const btns = el('div', 'gx-btns');
  const msg = el('div', 'gx-msg');
  root.append(bar, board, pad, btns, msg);

  const cells = [];
  for (let i = 0; i < 81; i++) {
    const b = el('button', 'c'); b.type = 'button'; b.dataset.i = i; b.setAttribute('aria-label', `${Math.floor(i / 9) + 1}행 ${i % 9 + 1}열`);
    b.addEventListener('click', () => { sel = i; draw(); });
    board.appendChild(b); cells.push(b);
  }
  for (let v = 1; v <= 9; v++) {
    const b = el('button', '', String(v)); b.type = 'button'; b.dataset.v = v; b.addEventListener('click', () => input(v)); pad.appendChild(b);
  }
  const noteBtn = button(btns, '✏️ 메모: 끔', () => { noteMode = !noteMode; noteBtn.textContent = '✏️ 메모: ' + (noteMode ? '켬' : '끔'); noteBtn.classList.toggle('on', noteMode); });
  button(btns, '지우기', () => input(0));
  button(btns, '💡 힌트', hint);
  button(btns, '새 게임', newGame, 'ghost');

  function newGame() {
    msg.textContent = '문제를 만드는 중…'; msg.className = 'gx-msg';
    setTimeout(() => {
      const g = generate(clues); puzzle = g.puzzle; sol = g.sol; cur = puzzle.slice(); notes = Array.from({ length: 81 }, () => new Set());
      sel = -1; hints = 0; mistakes = 0; done = false; cMis.set(0); tm.reset(); msg.textContent = ''; draw();
    }, 20);
  }
  function conflict(i) { const v = cur[i]; return v && peers[i].some((p) => cur[p] === v); }
  function input(v) {
    if (done || sel < 0 || puzzle[sel]) return;
    tm.start();
    if (v === 0) { cur[sel] = 0; notes[sel].clear(); draw(); return; }
    if (noteMode) { cur[sel] = 0; if (notes[sel].has(v)) notes[sel].delete(v); else notes[sel].add(v); draw(); return; }
    if (cur[sel] === v) { cur[sel] = 0; draw(); return; }
    cur[sel] = v; notes[sel].clear();
    peers[sel].forEach((p) => notes[p].delete(v));
    if (v !== sol[sel]) { mistakes++; cMis.set(mistakes); }
    draw(fxFor(sel)); checkWin();
  }
  function hint() {
    if (done || sel < 0 || puzzle[sel]) { msg.textContent = '빈칸을 먼저 선택해 주세요.'; return; }
    tm.start(); cur[sel] = sol[sel]; notes[sel].clear(); hints++; draw(fxFor(sel)); checkWin();
  }
  function checkWin() {
    if (cur.every((v, i) => v === sol[i])) {
      done = true; tm.stop(); const t = tm.sec();
      const prev = store(bestKey);
      let extra = '';
      if (hints === 0 && (!prev || t < prev)) { store(bestKey, Math.round(t)); cBest.set(mmss(t)); extra = ' 🏆 최고 기록!'; }
      msg.className = 'gx-msg win'; msg.textContent = `🎉 완성! ${mmss(t)} · 실수 ${mistakes}회 · 힌트 ${hints}회${extra}`;
    }
  }
  function fxFor(i) {
    const wave = new Map(), bad = cur[i] !== sol[i];
    if (!bad) {
      const r = Math.floor(i / 9), c = i % 9, br = r - (r % 3), bc = c - (c % 3), seq = (f) => Array.from({ length: 9 }, (_, k) => f(k));
      const units = [seq((k) => r * 9 + k), seq((k) => k * 9 + c), seq((k) => (br + Math.floor(k / 3)) * 9 + bc + (k % 3))];
      units.forEach((u) => { if (u.every((k) => cur[k] === sol[k])) u.forEach((k, n) => wave.set(k, n * 40)); });
      if (cur.every((v, k) => v === sol[k])) { wave.clear(); cur.forEach((_, k) => wave.set(k, (Math.floor(k / 9) + (k % 9)) * 40)); }
    }
    play(bad ? 'bad' : wave.size ? 'clear' : 'pop');
    return { pop: i, bad, wave };
  }
  function draw(fx) {
    const sv = sel >= 0 ? cur[sel] : 0;
    cells.forEach((b, i) => {
      const v = cur[i], given = !!puzzle[i];
      let cls = 'c' + (given ? ' g' : '');
      if (sel >= 0) { if (i === sel) cls += ' sel'; else if (peers[sel].includes(i)) cls += ' rel'; if (sv && v === sv && i !== sel) cls += ' same'; }
      if (!given && v && conflict(i)) cls += ' err';
      b.className = cls + (fx && fx.pop === i ? (fx.bad ? ' shk' : ' pp') : '') + (fx && fx.wave.has(i) ? ' wv' : ''); b.style.animationDelay = fx && fx.wave.has(i) ? fx.wave.get(i) + 'ms' : ''; clear(b);
      if (v) b.textContent = String(v);
      else if (notes[i].size) { const n = el('span', 'notes'); for (let k = 1; k <= 9; k++) n.appendChild(el('i', '', notes[i].has(k) ? String(k) : '')); b.appendChild(n); }
    });
    for (let v = 1; v <= 9; v++) pad.children[v - 1].classList.toggle('done', cur.filter((x) => x === v).length >= 9);
  }
  document.addEventListener('keydown', (e) => {
    if (isTyping(e) || e.ctrlKey || e.metaKey) return;
    if (/^[1-9]$/.test(e.key)) { input(Number(e.key)); return; }
    if (e.key === 'Backspace' || e.key === 'Delete' || e.key === '0') { input(0); return; }
    const mv = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -9, ArrowDown: 9 }[e.key];
    if (mv && sel >= 0) { e.preventDefault(); const nx = sel + mv; if (nx >= 0 && nx < 81 && !(mv === 1 && sel % 9 === 8) && !(mv === -1 && sel % 9 === 0)) { sel = nx; draw(); } }
  });
  newGame();
}
