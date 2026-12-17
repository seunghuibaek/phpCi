import { el, store, chip, button, isTyping } from './common.js';
import { play } from './sfx.js';

const START = { easy: 1, medium: 5, hard: 10 };
const COLS = 10, ROWS = 20, CS = 30;
const SHAPES = { // 4x4 회전 행렬은 코드로 생성
  I: [[0, 0, 0, 0], [1, 1, 1, 1], [0, 0, 0, 0], [0, 0, 0, 0]], O: [[1, 1], [1, 1]], T: [[0, 1, 0], [1, 1, 1], [0, 0, 0]],
  S: [[0, 1, 1], [1, 1, 0], [0, 0, 0]], Z: [[1, 1, 0], [0, 1, 1], [0, 0, 0]], J: [[1, 0, 0], [1, 1, 1], [0, 0, 0]], L: [[0, 0, 1], [1, 1, 1], [0, 0, 0]],
};
const COLOR = { I: '#22D3EE', O: '#FACC15', T: '#A855F7', S: '#22C55E', Z: '#EF4444', J: '#3B82F6', L: '#F97316' };
const rot = (m) => m[0].map((_, x) => m.map((r) => r[x]).reverse());

export default function init(root, level) {
  const startLv = START[level] || 1, bestKey = 'tetris.best.' + level;
  let board, piece, bag, queue, hold, canHold, score, lines, lv, over, paused, dropAt, started = false, fx = null;

  const bar = el('div', 'gx-bar'); const cScore = chip(bar, '점수', 0), cLines = chip(bar, '줄', 0), cLv = chip(bar, '레벨', startLv), cBest = chip(bar, '최고 점수', store(bestKey) || 0);
  const cv = el('canvas'); cv.width = COLS * CS + 130; cv.height = ROWS * CS; cv.style.width = 'min(100%, 430px)'; const ctx = cv.getContext('2d'); cv.tabIndex = 0;
  const btns = el('div', 'gx-btns'); button(btns, '시작 / 새 게임', start, 'btn'); button(btns, '일시정지', () => { if (started && !over) paused = !paused; });
  const msg = el('div', 'gx-msg');
  const pad = el('div', 'gx-pad');
  [['◀', () => move(-1)], ['▶', () => move(1)], ['⟳', rotate], ['▼', () => softDrop()], ['⤓', hardDrop], ['H', doHold]].forEach(([t, f]) => {
    const b = el('button', '', t); b.type = 'button'; b.addEventListener('pointerdown', (e) => { e.preventDefault(); f(); }); pad.appendChild(b);
  });
  pad.style.gridTemplateColumns = 'repeat(6, 52px)';
  root.append(bar, cv, msg, btns, pad);

  function refill() { if (bag.length < 7) { const k = Object.keys(SHAPES).sort(() => Math.random() - 0.5); bag.push(...k); } }
  function take() { refill(); return bag.shift(); }
  function spawn(type) {
    const m = SHAPES[type].map((r) => r.slice());
    piece = { t: type, m, x: Math.floor((COLS - m[0].length) / 2), y: 0 };
    if (collide(piece.m, piece.x, piece.y)) { over = true; play('lose'); msg.className = 'gx-msg lose'; msg.textContent = `게임 오버! 점수 ${score}`; }
    canHold = true;
  }
  function nextPiece() { spawn(queue.shift()); queue.push(take()); }
  function start() {
    board = Array.from({ length: ROWS }, () => new Array(COLS).fill(''));
    bag = []; queue = []; for (let i = 0; i < 4; i++) queue.push(take());
    hold = null; fx = null; score = 0; lines = 0; lv = startLv; over = false; paused = false; started = true; msg.textContent = ''; msg.className = 'gx-msg';
    cScore.set(0); cLines.set(0); cLv.set(lv); nextPiece(); dropAt = performance.now() + speed(); cv.focus({ preventScroll: true });
  }
  const speed = () => Math.max(70, 820 - (lv - 1) * 75);
  function collide(m, px, py) {
    for (let y = 0; y < m.length; y++) for (let x = 0; x < m[y].length; x++) if (m[y][x]) {
      const bx = px + x, by = py + y;
      if (bx < 0 || bx >= COLS || by >= ROWS || (by >= 0 && board[by][bx])) return true;
    }
    return false;
  }
  function ok() { return started && !over && !paused; }
  function move(dx) { if (!ok()) return; if (!collide(piece.m, piece.x + dx, piece.y)) piece.x += dx; }
  function rotate() {
    if (!ok() || piece.t === 'O') return;
    const m = rot(piece.m);
    for (const k of [0, -1, 1, -2, 2]) { if (!collide(m, piece.x + k, piece.y)) { piece.m = m; piece.x += k; return; } }
  }
  function softDrop() { if (!ok()) return; if (!collide(piece.m, piece.x, piece.y + 1)) { piece.y++; score++; dropAt = performance.now() + speed(); upd(); } else lock(); }
  function hardDrop() { if (!ok()) return; let n = 0; while (!collide(piece.m, piece.x, piece.y + 1)) { piece.y++; n++; } score += n * 2; lock(); }
  function doHold() {
    if (!ok() || !canHold) return;
    const t = piece.t; if (hold) { const h = hold; hold = t; spawn(h); } else { hold = t; nextPiece(); }
    canHold = false;
  }
  function lock() {
    piece.m.forEach((r, y) => r.forEach((v, x) => { if (v) { const by = piece.y + y; if (by >= 0) board[by][piece.x + x] = piece.t; } }));
    const full = []; board.forEach((r, y) => { if (r.every(Boolean)) full.push(y); });
    if (full.length) { fx = { rows: full, t0: performance.now(), n: full.length }; if (full.length >= 4) { cv.classList.remove('shake'); void cv.offsetWidth; cv.classList.add('shake'); } }
    play(full.length ? 'clear' : 'place');
    let cleared = 0;
    for (let y = ROWS - 1; y >= 0; y--) if (board[y].every(Boolean)) { board.splice(y, 1); board.unshift(new Array(COLS).fill('')); cleared++; y++; }
    if (cleared) { score += [0, 100, 300, 500, 800][cleared] * lv; lines += cleared; lv = startLv + Math.floor(lines / 10); }
    upd(); nextPiece(); dropAt = performance.now() + speed();
  }
  function upd() { cScore.set(score); cLines.set(lines); cLv.set(lv); if (score > (store(bestKey) || 0)) { store(bestKey, score); cBest.set(score); } }

  document.addEventListener('keydown', (e) => {
    if (isTyping(e) || e.ctrlKey || e.metaKey || e.altKey) return;
    const k = e.key;
    if (['ArrowLeft', 'ArrowRight', 'ArrowDown', 'ArrowUp', ' '].includes(k) && started) e.preventDefault();
    if (k === 'ArrowLeft') move(-1); else if (k === 'ArrowRight') move(1); else if (k === 'ArrowUp' || k === 'x') rotate();
    else if (k === 'ArrowDown') softDrop(); else if (k === ' ') hardDrop(); else if (k === 'c' || k === 'C') doHold();
    else if (k === 'p' || k === 'P') { if (started && !over) paused = !paused; }
  });

  function cell(x, y, c, a) { ctx.globalAlpha = a || 1; ctx.fillStyle = c; ctx.fillRect(x * CS + 1, y * CS + 1, CS - 2, CS - 2); ctx.globalAlpha = 1; }
  function mini(t, ox, oy) { if (!t) return; const m = SHAPES[t]; const s = 20; ctx.fillStyle = COLOR[t]; m.forEach((r, y) => r.forEach((v, x) => { if (v) ctx.fillRect(ox + x * s, oy + y * s, s - 2, s - 2); })); }
  function draw() {
    const cs = getComputedStyle(document.body);
    ctx.fillStyle = cs.getPropertyValue('--surface').trim() || '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.strokeStyle = 'rgba(148,163,184,.25)'; ctx.lineWidth = 1;
    for (let x = 0; x <= COLS; x++) { ctx.beginPath(); ctx.moveTo(x * CS, 0); ctx.lineTo(x * CS, ROWS * CS); ctx.stroke(); }
    for (let y = 0; y <= ROWS; y++) { ctx.beginPath(); ctx.moveTo(0, y * CS); ctx.lineTo(COLS * CS, y * CS); ctx.stroke(); }
    if (started) {
      board.forEach((r, y) => r.forEach((t, x) => { if (t) cell(x, y, COLOR[t]); }));
      if (!over) {
        let gy = piece.y; while (!collide(piece.m, piece.x, gy + 1)) gy++;
        piece.m.forEach((r, y) => r.forEach((v, x) => { if (v) { cell(piece.x + x, gy + y, COLOR[piece.t], 0.22); cell(piece.x + x, piece.y + y, COLOR[piece.t]); } }));
      }
    }
    const fg = cs.getPropertyValue('--fg').trim() || '#111';
    ctx.fillStyle = fg; ctx.font = '700 14px sans-serif'; ctx.textAlign = 'left';
    ctx.fillText('HOLD', COLS * CS + 14, 24); mini(hold, COLS * CS + 14, 34);
    ctx.fillStyle = fg; ctx.fillText('NEXT', COLS * CS + 14, 140);
    (queue || []).slice(0, 3).forEach((t, i) => mini(t, COLS * CS + 14, 150 + i * 62));
    if (fx) {
      const age = performance.now() - fx.t0;
      if (age > 700) fx = null; else {
        const a = Math.max(0, 1 - age / 350);
        if (a > 0) { ctx.fillStyle = `rgba(255,255,255,${(a * 0.9).toFixed(2)})`; fx.rows.forEach((y) => ctx.fillRect(0, y * CS, COLS * CS, CS)); }
        if (fx.n >= 2) {
          const k = age / 700; ctx.globalAlpha = 1 - k * k; ctx.textAlign = 'center'; ctx.font = '900 30px sans-serif';
          ctx.lineWidth = 5; ctx.strokeStyle = 'rgba(0,0,0,.55)'; ctx.fillStyle = fx.n >= 4 ? '#FACC15' : '#fff';
          const txt = ['', '', 'DOUBLE!', 'TRIPLE!', 'TETRIS!'][fx.n], ty = ROWS * CS * 0.4 - k * 30;
          ctx.strokeText(txt, COLS * CS / 2, ty); ctx.fillText(txt, COLS * CS / 2, ty); ctx.globalAlpha = 1;
        }
      }
    }
    if (!started || paused || over) {
      ctx.fillStyle = 'rgba(15,23,42,.55)'; ctx.fillRect(0, 0, COLS * CS, ROWS * CS); ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.font = '900 26px sans-serif';
      ctx.fillText(!started ? '시작을 누르세요' : over ? 'GAME OVER' : '일시정지', COLS * CS / 2, ROWS * CS / 2);
    }
  }
  function loop(t) {
    if (ok() && t >= dropAt) { if (!collide(piece.m, piece.x, piece.y + 1)) { piece.y++; dropAt = t + speed(); } else lock(); }
    draw(); requestAnimationFrame(loop);
  }
  board = Array.from({ length: ROWS }, () => new Array(COLS).fill(''));
  requestAnimationFrame(loop);
}
