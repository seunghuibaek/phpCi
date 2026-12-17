import { el, store, chip, button, clear } from './common.js';
import { play } from './sfx.js';

const N = 8, DEPTH = { easy: 1, medium: 3, hard: 5 };
const DIRS = [[1, 0], [-1, 0], [0, 1], [0, -1], [1, 1], [1, -1], [-1, 1], [-1, -1]];
const WT = [ // 위치 가중치
  [120, -20, 20, 5, 5, 20, -20, 120], [-20, -40, -5, -5, -5, -5, -40, -20], [20, -5, 15, 3, 3, 15, -5, 20], [5, -5, 3, 3, 3, 3, -5, 5],
  [5, -5, 3, 3, 3, 3, -5, 5], [20, -5, 15, 3, 3, 15, -5, 20], [-20, -40, -5, -5, -5, -5, -40, -20], [120, -20, 20, 5, 5, 20, -20, 120],
];

export function flips(b, x, y, p) {
  if (b[y * N + x]) return [];
  const out = [];
  for (const [dx, dy] of DIRS) {
    const line = []; let nx = x + dx, ny = y + dy;
    while (nx >= 0 && nx < N && ny >= 0 && ny < N && b[ny * N + nx] === -p) { line.push(ny * N + nx); nx += dx; ny += dy; }
    if (line.length && nx >= 0 && nx < N && ny >= 0 && ny < N && b[ny * N + nx] === p) out.push(...line);
  }
  return out;
}
export function moves(b, p) { const r = []; for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) { const f = flips(b, x, y, p); if (f.length) r.push([x, y, f]); } return r; }
function apply(b, m, p) { const nb = b.slice(); nb[m[1] * N + m[0]] = p; m[2].forEach((i) => { nb[i] = p; }); return nb; }
function evalB(b, p) {
  let s = 0, cnt = 0; for (let i = 0; i < 64; i++) if (b[i]) { s += b[i] * p * WT[Math.floor(i / N)][i % N]; cnt++; }
  const mob = moves(b, p).length - moves(b, -p).length;
  return s + mob * 6 + (cnt > 56 ? 0 : 0);
}
function search(b, d, alpha, beta, p, me) { // me 관점 minimax
  const ms = moves(b, p);
  if (d === 0) return evalB(b, me);
  if (!ms.length) {
    if (!moves(b, -p).length) { const diff = b.reduce((a, v) => a + v * me, 0); return diff * 1000; }
    return search(b, d - 1, alpha, beta, -p, me);
  }
  if (p === me) { let v = -Infinity; for (const m of ms) { v = Math.max(v, search(apply(b, m, p), d - 1, alpha, beta, -p, me)); alpha = Math.max(alpha, v); if (alpha >= beta) break; } return v; }
  let v = Infinity; for (const m of ms) { v = Math.min(v, search(apply(b, m, p), d - 1, alpha, beta, -p, me)); beta = Math.min(beta, v); if (alpha >= beta) break; } return v;
}
export function pickMove(b, p, depth, level) {
  const ms = moves(b, p); if (!ms.length) return null;
  if (level === 'easy') { const best = ms.slice().sort((a, c) => c[2].length - a[2].length); return Math.random() < 0.5 ? best[0] : ms[Math.floor(Math.random() * ms.length)]; }
  let best = null, bv = -Infinity;
  for (const m of ms) { const v = search(apply(b, m, p), depth - 1, -Infinity, Infinity, -p, p) + Math.random(); if (v > bv) { bv = v; best = m; } }
  return best;
}

export default function init(root, level) {
  const depth = DEPTH[level] || 3, wKey = 'othello.wins.' + level;
  let b, turn, over, busy, lastIdx, fl = null;
  const bar = el('div', 'gx-bar'); const cMe = chip(bar, '흑(나)', 2), cCom = chip(bar, '백(컴퓨터)', 2), cWins = chip(bar, '승리 기록', store(wKey) || 0);
  const board = el('div', 'ot');
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, board, msg, btns);

  function reset() { b = new Int8Array(64); b[27] = -1; b[36] = -1; b[28] = 1; b[35] = 1; turn = 1; over = false; busy = false; lastIdx = -1; msg.textContent = ''; msg.className = 'gx-msg'; draw(); }
  function draw() {
    clear(board); const hints = turn === 1 && !over ? new Set(moves(b, 1).map((m) => m[1] * N + m[0])) : new Set();
    for (let i = 0; i < 64; i++) {
      const c = el('button', 'ot-c'); c.type = 'button'; c.setAttribute('aria-label', `${Math.floor(i / N) + 1}행 ${i % N + 1}열`);
      if (b[i]) c.appendChild(el('i', 'ot-d ' + (b[i] === 1 ? 'k' : 'w') + (i === lastIdx ? ' last' : '') + (fl && fl.has(i) ? ' flp' : '') + (fl && i === lastIdx ? ' put' : ''))); else if (hints.has(i)) c.appendChild(el('i', 'ot-h'));
      c.addEventListener('click', () => human(i)); board.appendChild(c);
    }
    fl = null; cMe.set(b.filter((v) => v === 1).length); cCom.set(b.filter((v) => v === -1).length);
  }
  function human(i) {
    if (over || busy || turn !== 1) return;
    const x = i % N, y = Math.floor(i / N), f = flips(b, x, y, 1); if (!f.length) return;
    b = apply(b, [x, y, f], 1); fl = new Set(f); play('flip'); lastIdx = i; turn = -1; draw(); next();
  }
  function next() {
    const mine = moves(b, turn).length, other = moves(b, -turn).length;
    if (!mine && !other) { finish(); return; }
    if (!mine) { msg.textContent = turn === 1 ? '둘 곳이 없어 차례를 넘겨요.' : '컴퓨터가 둘 곳이 없어 차례가 넘어와요.'; turn = -turn; draw(); if (turn === -1) setTimeout(com, 400); return; }
    msg.textContent = ''; if (turn === -1) { busy = true; setTimeout(com, 350); }
  }
  function com() {
    busy = false; const m = pickMove(b, -1, depth, level); if (!m) { next(); return; }
    b = apply(b, m, -1); fl = new Set(m[2]); play('place'); lastIdx = m[1] * N + m[0]; turn = 1; draw(); next();
  }
  function finish() {
    over = true; draw(); const me = b.filter((v) => v === 1).length, cm = b.filter((v) => v === -1).length;
    if (me > cm) { store(wKey, (store(wKey) || 0) + 1); cWins.set(store(wKey)); msg.className = 'gx-msg win'; msg.textContent = `🎉 승리! ${me} : ${cm}`; }
    else if (me < cm) { play('lose'); msg.className = 'gx-msg lose'; msg.textContent = `졌어요. ${me} : ${cm} — 다시 도전해 보세요!`; } else msg.textContent = `무승부예요. ${me} : ${cm}`;
  }
  reset();
}
