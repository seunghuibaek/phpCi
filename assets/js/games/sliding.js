import { el, store, chip, button, clear, timer, mmss, isTyping } from './common.js';
import { play } from './sfx.js';

const SIZE = { easy: 3, medium: 4, hard: 5 };

export default function init(root, level) {
  const n = SIZE[level] || 4, bestKey = 'sliding.best.' + n;
  let tiles, moves, over, started;
  const bar = el('div', 'gx-bar'); const cMoves = chip(bar, '이동', 0), cTime = chip(bar, '시간', '00:00'), cBest = chip(bar, '최소 이동', store(bestKey) || '-');
  const tm = timer((s) => cTime.set(mmss(s)));
  const board = el('div', 'sl'); board.style.gridTemplateColumns = `repeat(${n}, 1fr)`;
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, board, msg, btns);

  const solved = () => tiles.every((v, i) => v === (i + 1) % (n * n));
  function shuffle() {
    tiles = Array.from({ length: n * n }, (_, i) => (i + 1) % (n * n)); // 마지막이 0(빈칸)
    let empty = n * n - 1, prev = -1;
    for (let k = 0; k < n * n * 40; k++) { // 무작위로 유효한 이동만 반복 → 항상 풀 수 있음
      const x = empty % n, y = Math.floor(empty / n), c = [];
      if (x > 0) c.push(empty - 1); if (x < n - 1) c.push(empty + 1); if (y > 0) c.push(empty - n); if (y < n - 1) c.push(empty + n);
      const opts = c.filter((p) => p !== prev), t = opts[Math.floor(Math.random() * opts.length)];
      tiles[empty] = tiles[t]; tiles[t] = 0; prev = empty; empty = t;
    }
    if (solved()) shuffle();
  }
  function reset() { shuffle(); moves = 0; over = false; started = false; cMoves.set(0); tm.reset(); msg.textContent = ''; msg.className = 'gx-msg'; draw(); }
  function tryMove(i) {
    if (over) return;
    const e = tiles.indexOf(0), ex = e % n, ey = Math.floor(e / n), x = i % n, y = Math.floor(i / n);
    if (x !== ex && y !== ey) return;
    if (!started) { started = true; tm.start(); }
    // 같은 줄 여러 타일 한 번에 이동
    play('tap'); const old = tiles.slice(), dx = Math.sign(ex - x), dy = Math.sign(ey - y); let p = e;
    while (p !== i) { const from = p - (dx + dy * n); tiles[p] = tiles[from]; p = from; }
    tiles[i] = 0; moves++; cMoves.set(moves); draw(new Set(tiles.map((v, k) => (v && v !== old[k] ? k : -1)).filter((k) => k >= 0)));
    if (solved()) {
      over = true; tm.stop(); const prev = store(bestKey); let extra = '';
      if (!prev || moves < prev) { store(bestKey, moves); cBest.set(moves); extra = ' 🏆 최소 기록!'; }
      msg.className = 'gx-msg win'; msg.textContent = `🎉 완성! ${moves}번 · ${mmss(tm.sec())}${extra}`;
    }
  }
  function draw(mv) {
    clear(board);
    tiles.forEach((v, i) => {
      const b = el('button', 'sl-t' + (v ? '' : ' blank') + (v && v === i + 1 ? ' ok' : '') + (mv && mv.has(i) ? ' mv' : ''), v ? String(v) : ''); b.type = 'button'; b.disabled = !v;
      b.style.fontSize = `clamp(1.1rem, ${Math.round(34 / n)}vw, ${Math.round(160 / n)}px)`;
      b.addEventListener('click', () => tryMove(i)); board.appendChild(b);
    });
  }
  document.addEventListener('keydown', (e) => {
    if (isTyping(e) || e.ctrlKey || e.metaKey) return;
    const m = { ArrowUp: [0, 1], ArrowDown: [0, -1], ArrowLeft: [1, 0], ArrowRight: [-1, 0] }[e.key]; if (!m) return;
    e.preventDefault(); const em = tiles.indexOf(0), x = em % n + m[0], y = Math.floor(em / n) + m[1];
    if (x >= 0 && x < n && y >= 0 && y < n) tryMove(y * n + x);
  });
  reset();
}
