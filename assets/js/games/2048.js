import { el, store, chip, button, clear, isTyping } from './common.js';
import { play } from './sfx.js';

const SIZE = { easy: 5, medium: 4, hard: 3 };

export default function init(root, level) {
  const n = SIZE[level] || 4, key = 'g2048.best.' + n;
  let grid, score, won, over, keepGoing;
  const bar = el('div', 'gx-bar'); const cScore = chip(bar, '점수', 0), cBest = chip(bar, '최고 점수', store(key) || 0);
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset, 'ghost');
  bar.appendChild(btns);
  const board = el('div', 'g2048'); board.tabIndex = 0;
  const msg = el('div', 'gx-msg');
  root.append(bar, board, msg);

  function empty() { return Array.from({ length: n }, () => new Array(n).fill(0)); }
  function addTile() {
    const cells = []; grid.forEach((r, y) => r.forEach((v, x) => { if (!v) cells.push([y, x]); }));
    if (!cells.length) return null;
    const [y, x] = cells[Math.floor(Math.random() * cells.length)];
    grid[y][x] = Math.random() < 0.9 ? 2 : 4; return [y, x];
  }
  function reset() { grid = empty(); score = 0; won = false; over = false; keepGoing = false; addTile(); addTile(); msg.textContent = ''; msg.className = 'gx-msg'; draw(); }

  function slideLine(line) { // 왼쪽으로 밀기
    const a = line.filter(Boolean), out = [], mg = []; let gain = 0;
    for (let i = 0; i < a.length; i++) {
      if (a[i] === a[i + 1]) { mg.push(out.length); out.push(a[i] * 2); gain += a[i] * 2; i++; } else out.push(a[i]);
    }
    while (out.length < n) out.push(0);
    return { out, gain, mg };
  }
  function move(dir) { // 0 left, 1 up, 2 right, 3 down
    if (over) return;
    let moved = false, gain = 0; const merged = new Set();
    for (let i = 0; i < n; i++) {
      const idx = Array.from({ length: n }, (_, k) => (dir === 0 ? [i, k] : dir === 2 ? [i, n - 1 - k] : dir === 1 ? [k, i] : [n - 1 - k, i]));
      const line = idx.map(([y, x]) => grid[y][x]);
      const r = slideLine(line);
      r.out.forEach((v, k) => { const [y, x] = idx[k]; if (grid[y][x] !== v) moved = true; grid[y][x] = v; });
      gain += r.gain; r.mg.forEach((k) => merged.add(idx[k][0] * n + idx[k][1]));
    }
    if (!moved) return;
    score += gain;
    const nt = addTile();
    if (score > (store(key) || 0)) store(key, score);
    play(merged.size ? 'pop' : 'tap'); draw(nt, merged);
    check();
  }
  function canMove() {
    for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
      if (!grid[y][x]) return true;
      if (x + 1 < n && grid[y][x] === grid[y][x + 1]) return true;
      if (y + 1 < n && grid[y][x] === grid[y + 1][x]) return true;
    }
    return false;
  }
  function check() {
    const max = Math.max(...grid.flat());
    const target = n === 3 ? 256 : 2048; // 3×3 판은 256이 최종 목표
    if (!won && max >= target) { won = true; msg.className = 'gx-msg win'; msg.textContent = `🎉 ${target} 타일 완성! 계속 도전해 보세요.`; return; }
    if (!canMove()) { over = true; play('lose'); msg.className = 'gx-msg lose'; msg.textContent = `게임 오버! 점수 ${score}`; }
  }
  function draw(newPos, merged) {
    cScore.set(score); cBest.set(store(key) || 0);
    clear(board);
    const gr = el('div', 'gr'); gr.style.gridTemplateColumns = `repeat(${n}, 1fr)`; gr.style.gridTemplateRows = `repeat(${n}, 1fr)`;
    grid.forEach((r, y) => r.forEach((v, x) => {
      const t = el('div', 't' + (v ? ' v' + (v <= 2048 ? v : 'big') : '') + (newPos && newPos[0] === y && newPos[1] === x ? ' pop' : '') + (merged && merged.has(y * n + x) ? (v >= 512 ? ' mg big' : ' mg') : ''), v ? String(v) : '');
      gr.appendChild(t);
    }));
    board.appendChild(gr);
  }

  const keys = { ArrowLeft: 0, ArrowUp: 1, ArrowRight: 2, ArrowDown: 3, a: 0, w: 1, d: 2, s: 3 };
  document.addEventListener('keydown', (e) => {
    if (isTyping(e) || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key in keys) { e.preventDefault(); move(keys[e.key]); }
  });
  let sx = 0, sy = 0, tracking = false;
  board.addEventListener('pointerdown', (e) => { sx = e.clientX; sy = e.clientY; tracking = true; });
  board.addEventListener('pointerup', (e) => {
    if (!tracking) return; tracking = false;
    const dx = e.clientX - sx, dy = e.clientY - sy;
    if (Math.max(Math.abs(dx), Math.abs(dy)) < 24) return;
    move(Math.abs(dx) > Math.abs(dy) ? (dx < 0 ? 0 : 2) : (dy < 0 ? 1 : 3));
  });
  reset();
}
