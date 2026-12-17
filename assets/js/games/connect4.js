import { el, store, chip, button, clear } from './common.js';
import { play } from './sfx.js';

const R = 6, C = 7, DEPTH = { easy: 2, medium: 4, hard: 6 };
const ORDER = [3, 2, 4, 1, 5, 0, 6];

const lines = []; // 모든 4연속 위치
for (let y = 0; y < R; y++) for (let x = 0; x < C; x++) for (const [dx, dy] of [[1, 0], [0, 1], [1, 1], [1, -1]]) {
  const ex = x + dx * 3, ey = y + dy * 3; if (ex < 0 || ex >= C || ey < 0 || ey >= R) continue;
  lines.push([0, 1, 2, 3].map((k) => (y + dy * k) * C + x + dx * k));
}
const drop = (b, c) => { for (let y = R - 1; y >= 0; y--) if (!b[y * C + c]) return y; return -1; };
const winLine = (b) => lines.find((l) => b[l[0]] && b[l[0]] === b[l[1]] && b[l[0]] === b[l[2]] && b[l[0]] === b[l[3]]) || null;

function score(b, ai) {
  let s = 0;
  for (let y = 0; y < R; y++) if (b[y * C + 3] === ai) s += 3; else if (b[y * C + 3]) s -= 3;
  for (const l of lines) {
    let a = 0, o = 0; for (const i of l) { if (b[i] === ai) a++; else if (b[i]) o++; }
    if (a && o) continue;
    if (a === 3) s += 50; else if (a === 2) s += 6; else if (o === 3) s -= 60; else if (o === 2) s -= 6;
  }
  return s;
}
function search(b, depth, alpha, beta, turn, ai) {
  const w = winLine(b);
  if (w) return b[w[0]] === ai ? 100000 + depth : -100000 - depth;
  if (depth === 0 || b.every(Boolean)) return b.every(Boolean) ? 0 : score(b, ai);
  let best = turn === ai ? -Infinity : Infinity;
  for (const c of ORDER) {
    const y = drop(b, c); if (y < 0) continue;
    b[y * C + c] = turn;
    const v = search(b, depth - 1, alpha, beta, 3 - turn, ai);
    b[y * C + c] = 0;
    if (turn === ai) { best = Math.max(best, v); alpha = Math.max(alpha, v); } else { best = Math.min(best, v); beta = Math.min(beta, v); }
    if (beta <= alpha) break;
  }
  return best;
}

export default function init(root, level) {
  const depth = DEPTH[level] || 4, wKey = 'c4.wins.' + level;
  let b, over, thinking, win, lastIdx = -1, hover = -1, fresh = -1;
  const bar = el('div', 'gx-bar'); const cTurn = chip(bar, '차례', '나(빨강)'), cWins = chip(bar, '승리 기록', store(wKey) || 0);
  const board = el('div', 'c4'); board.style.gridTemplateColumns = `repeat(${C}, 1fr)`;
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, board, msg, btns);

  function reset() { lastIdx = -1; b = new Array(R * C).fill(0); over = false; thinking = false; win = null; msg.textContent = ''; msg.className = 'gx-msg'; cTurn.set('나(빨강)'); draw(); }
  function draw() {
    clear(board);
    for (let y = 0; y < R; y++) for (let x = 0; x < C; x++) {
      const v = b[y * C + x], cell = el('button', 'c4-c'); cell.type = 'button'; cell.setAttribute('aria-label', `${x + 1}열 ${y + 1}행`);
      const land = hover === x && !over && !thinking ? drop(b, x) : -1;
      cell.appendChild(el('i', 'c4-d' + (v === 1 ? ' r' : v === 2 ? ' y' : '') + (win && win.includes(y * C + x) ? ' w' : '') + (y * C + x === lastIdx ? ' last' : '') + (y * C + x === fresh ? ' drop' : '') + (land === y ? ' pv' : '') + (hover === x && !over ? ' col' : '')));
      cell.addEventListener('click', () => human(x)); cell.addEventListener('mouseenter', () => { if (hover !== x) { hover = x; draw(); } }); board.appendChild(cell);
    }
    fresh = -1;
  }
  function end() {
    win = winLine(b); const full = b.every(Boolean);
    if (!win && !full) return false;
    over = true; draw();
    if (win) { const me = b[win[0]] === 1; if (me) { store(wKey, (store(wKey) || 0) + 1); cWins.set(store(wKey)); } msg.className = 'gx-msg ' + (me ? 'win' : 'lose'); msg.textContent = me ? '🎉 승리! 4개를 먼저 이었어요.' : '컴퓨터가 이겼어요. 다시 도전해 보세요!'; }
    else msg.textContent = '무승부예요.';
    return true;
  }
  function human(c) {
    if (over || thinking) return; const y = drop(b, c); if (y < 0) return;
    b[y * C + c] = 1; play('place'); lastIdx = fresh = y * C + c; draw(); if (end()) return;
    thinking = true; cTurn.set('컴퓨터 생각 중…');
    setTimeout(() => {
      let best = -Infinity, bc = -1;
      for (const col of ORDER) {
        const yy = drop(b, col); if (yy < 0) continue; b[yy * C + col] = 2;
        let v = search(b, depth - 1, -Infinity, Infinity, 1, 2) + Math.random() * (level === 'easy' ? 30 : 0.5);
        b[yy * C + col] = 0; if (v > best) { best = v; bc = col; }
      }
      const ay = drop(b, bc); b[ay * C + bc] = 2; play('place'); lastIdx = fresh = ay * C + bc; thinking = false; cTurn.set('나(빨강)'); draw(); end();
    }, 200);
  }
  board.addEventListener('mouseleave', () => { hover = -1; draw(); });
  reset();
}
