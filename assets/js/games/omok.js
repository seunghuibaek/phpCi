import { el, store, chip, button } from './common.js';
import { play } from './sfx.js';

const N = 15, M = 22, CELL = 34, SIZE = M * 2 + CELL * (N - 1);
const CFG = { easy: { a: 1, d: 0.45, noise: 450, miss: 0.35 }, medium: { a: 1, d: 0.9, noise: 40, miss: 0 }, hard: { a: 1.15, d: 1.0, noise: 4, miss: 0 } };
const DIRS = [[1, 0], [0, 1], [1, 1], [1, -1]];

/** 한 칸에 player 가 두었을 때의 패턴 점수 */
function evalCell(b, x, y, p) {
  let total = 0;
  for (const [dx, dy] of DIRS) {
    let c = 1, open = 0;
    for (const s of [1, -1]) {
      let nx = x + dx * s, ny = y + dy * s;
      while (nx >= 0 && nx < N && ny >= 0 && ny < N && b[ny * N + nx] === p) { c++; nx += dx * s; ny += dy * s; }
      if (nx >= 0 && nx < N && ny >= 0 && ny < N && b[ny * N + nx] === 0) open++;
    }
    if (c >= 5) return 1e6;
    const t = { 4: [0, 1200, 12000], 3: [0, 90, 1100], 2: [0, 8, 90], 1: [0, 1, 6] }[c];
    total += t[open];
  }
  return total;
}
function winner(b, x, y) {
  const p = b[y * N + x];
  for (const [dx, dy] of DIRS) {
    const line = [[x, y]];
    for (const s of [1, -1]) { let nx = x + dx * s, ny = y + dy * s; while (nx >= 0 && nx < N && ny >= 0 && ny < N && b[ny * N + nx] === p) { line.push([nx, ny]); nx += dx * s; ny += dy * s; } }
    if (line.length >= 5) return line;
  }
  return null;
}

export default function init(root, level) {
  const cfg = CFG[level] || CFG.medium, wKey = 'omok.wins.' + level;
  let b, history, over, line, thinking, drop = null, raf = 0;
  const bar = el('div', 'gx-bar'); const cTurn = chip(bar, '차례', '흑(나)'), cMoves = chip(bar, '수', 0), cWins = chip(bar, '승리 기록', store(wKey) || 0);
  const cv = el('canvas'); cv.width = SIZE; cv.height = SIZE; cv.style.width = `min(100%, ${SIZE}px)`; const ctx = cv.getContext('2d');
  const btns = el('div', 'gx-btns'); button(btns, '무르기', undo); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, cv, msg, btns);

  function reset() { b = new Int8Array(N * N); history = []; drop = null; over = false; line = null; thinking = false; msg.textContent = ''; msg.className = 'gx-msg'; cTurn.set('흑(나)'); cMoves.set(0); draw(); }
  function place(x, y, p) { b[y * N + x] = p; history.push([x, y]); cMoves.set(history.length); play('place'); drop = { x, y, t0: performance.now() }; kick(); }
  function finish(x, y, p) {
    const w = winner(b, x, y);
    if (w) {
      over = true; line = w; draw(); kick();
      if (p === 1) { store(wKey, (store(wKey) || 0) + 1); cWins.set(store(wKey)); msg.className = 'gx-msg win'; msg.textContent = '🎉 승리! 오목을 완성했어요.'; } else { play('lose'); msg.className = 'gx-msg lose'; msg.textContent = '컴퓨터가 이겼어요. 다시 도전해 보세요!'; }
      return true;
    }
    if (history.length === N * N) { over = true; msg.textContent = '무승부예요.'; return true; }
    return false;
  }
  function aiMove() {
    const near = [];
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
      if (b[y * N + x]) continue; let ok = false;
      for (let dy = -2; dy <= 2 && !ok; dy++) for (let dx = -2; dx <= 2; dx++) { const nx = x + dx, ny = y + dy; if (nx >= 0 && nx < N && ny >= 0 && ny < N && b[ny * N + nx]) { ok = true; break; } }
      if (ok) near.push([x, y]);
    }
    if (!near.length) return [7, 7];
    const scored = near.map(([x, y]) => {
      const att = evalCell(b, x, y, 2), def = evalCell(b, x, y, 1);
      let s = att * cfg.a + def * cfg.d + Math.random() * cfg.noise;
      if (att >= 1e6) s = 1e9;                                   // 내가 이기는 수는 항상 둔다
      else if (def >= 1e6 && Math.random() >= cfg.miss) s = 5e8; // 상대의 5목은 막는다 (쉬움은 가끔 놓침)
      return [x, y, s];
    }).sort((p, q) => q[2] - p[2]);
    const pick = level === 'easy' ? scored[Math.floor(Math.random() * Math.min(4, scored.length))] : scored[0];
    return [pick[0], pick[1]];
  }
  cv.addEventListener('click', (e) => {
    if (over || thinking) return;
    const r = cv.getBoundingClientRect(), k = SIZE / r.width;
    const x = Math.round(((e.clientX - r.left) * k - M) / CELL), y = Math.round(((e.clientY - r.top) * k - M) / CELL);
    if (x < 0 || x >= N || y < 0 || y >= N || b[y * N + x]) return;
    place(x, y, 1); draw(); if (finish(x, y, 1)) return;
    thinking = true; cTurn.set('백(컴퓨터)');
    setTimeout(() => { const [ax, ay] = aiMove(); place(ax, ay, 2); thinking = false; cTurn.set('흑(나)'); draw(); finish(ax, ay, 2); }, 280);
  });
  function undo() {
    if (thinking || !history.length) return;
    const n = history.length % 2 === 0 ? 2 : 1;               // 컴퓨터가 둔 뒤라면 한 쌍을 되돌림
    for (let i = 0; i < n && history.length; i++) { const [x, y] = history.pop(); b[y * N + x] = 0; }
    over = false; line = null; cMoves.set(history.length); msg.textContent = ''; msg.className = 'gx-msg'; cTurn.set('흑(나)'); draw();
  }
  function draw() {
    ctx.fillStyle = '#E8C98B'; ctx.fillRect(0, 0, SIZE, SIZE);
    ctx.strokeStyle = '#7A5A25'; ctx.lineWidth = 1;
    for (let i = 0; i < N; i++) { ctx.beginPath(); ctx.moveTo(M, M + i * CELL); ctx.lineTo(M + (N - 1) * CELL, M + i * CELL); ctx.stroke(); ctx.beginPath(); ctx.moveTo(M + i * CELL, M); ctx.lineTo(M + i * CELL, M + (N - 1) * CELL); ctx.stroke(); }
    ctx.fillStyle = '#7A5A25'; [3, 7, 11].forEach((a) => [3, 7, 11].forEach((c) => { ctx.beginPath(); ctx.arc(M + a * CELL, M + c * CELL, 4, 0, 7); ctx.fill(); }));
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
      const p = b[y * N + x]; if (!p) continue;
      const cx = M + x * CELL, cy = M + y * CELL, g = ctx.createRadialGradient(cx - 5, cy - 5, 2, cx, cy, 15);
      if (p === 1) { g.addColorStop(0, '#666'); g.addColorStop(1, '#000'); } else { g.addColorStop(0, '#fff'); g.addColorStop(1, '#CFCFCF'); }
      const dk = drop && drop.x === x && drop.y === y ? Math.min(1, (performance.now() - drop.t0) / 200) : 1, sc = 1 + 0.5 * (1 - dk);
      ctx.save(); ctx.globalAlpha = 0.3 + 0.7 * dk; ctx.translate(cx, cy); ctx.scale(sc, sc); ctx.translate(-cx, -cy);
      ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, 15, 0, 7); ctx.fill(); ctx.strokeStyle = 'rgba(0,0,0,.35)'; ctx.stroke(); ctx.restore();
    }
    const last = history[history.length - 1];
    if (last) { ctx.strokeStyle = '#EF4444'; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc(M + last[0] * CELL, M + last[1] * CELL, 6, 0, 7); ctx.stroke(); }
    if (line) { ctx.strokeStyle = '#EF4444'; ctx.lineWidth = 4; line.forEach(([x, y]) => { ctx.beginPath(); ctx.arc(M + x * CELL, M + y * CELL, 18 + 2.5 * Math.sin(performance.now() / 110), 0, 7); ctx.stroke(); }); }
  }
  // 놓는 애니메이션과 승리 줄 깜빡임을 위한 짧은 재그리기 루프
  function tick() { raf = 0; draw(); if (line || (drop && performance.now() - drop.t0 < 220)) kick(); }
  function kick() { if (!raf) raf = requestAnimationFrame(tick); }
  reset();
}
