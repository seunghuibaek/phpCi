import { el, store, chip, button, clear } from './common.js';
import { play } from './sfx.js';

const SIZE = { easy: 3, medium: 5, hard: 7 };

export default function init(root, level) {
  const n = SIZE[level] || 5, bestKey = 'lights.best.' + n;
  let g, moves, over, scramble;
  const bar = el('div', 'gx-bar'); const cMoves = chip(bar, '누른 횟수', 0), cLeft = chip(bar, '켜진 불', 0), cBest = chip(bar, '최소 횟수', store(bestKey) || '-');
  const board = el('div', 'lo'); board.style.gridTemplateColumns = `repeat(${n}, 1fr)`;
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); button(btns, '처음 상태로', () => { g = scramble.slice(); moves = 0; over = false; msg.textContent = ''; msg.className = 'gx-msg'; draw(); }); const msg = el('div', 'gx-msg');
  root.append(bar, board, msg, btns);

  function press(i, arr) {
    const x = i % n, y = Math.floor(i / n);
    [[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1]].forEach(([dx, dy]) => { const nx = x + dx, ny = y + dy; if (nx >= 0 && nx < n && ny >= 0 && ny < n) arr[ny * n + nx] ^= 1; });
  }
  function reset() {
    do { g = new Array(n * n).fill(0); const k = n * n; for (let t = 0; t < k; t++) if (Math.random() < 0.5) press(t, g); } while (!g.some(Boolean)); // 끈 상태에서 눌러 만들었으니 항상 풀 수 있음
    scramble = g.slice(); moves = 0; over = false; msg.textContent = ''; msg.className = 'gx-msg'; draw();
  }
  function draw(chg) {
    cMoves.set(moves); cLeft.set(g.filter(Boolean).length); clear(board);
    g.forEach((v, i) => { const b = el('button', 'lo-c' + (v ? ' on' : '') + (chg && chg.has(i) ? ' tg' : '')); b.type = 'button'; b.setAttribute('aria-label', `${Math.floor(i / n) + 1}행 ${i % n + 1}열 ${v ? '켜짐' : '꺼짐'}`); b.addEventListener('click', () => click(i)); board.appendChild(b); });
  }
  function click(i) {
    if (over) return; const old = g.slice(); play('tap'); press(i, g); moves++; draw(new Set(g.map((v, k) => (v !== old[k] ? k : -1)).filter((k) => k >= 0)));
    if (!g.some(Boolean)) {
      over = true; const prev = store(bestKey); let extra = '';
      if (!prev || moves < prev) { store(bestKey, moves); cBest.set(moves); extra = ' 🏆 최소 기록!'; }
      msg.className = 'gx-msg win'; msg.textContent = `🎉 모든 불을 껐어요! ${moves}번${extra}`;
    }
  }
  reset();
}
