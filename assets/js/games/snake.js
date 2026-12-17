import { el, store, chip, button, isTyping } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: { ms: 170, wall: false }, medium: { ms: 115, wall: false }, hard: { ms: 80, wall: true } };
const N = 20, CS = 24;

export default function init(root, level) {
  const cfg = CFG[level] || CFG.medium, bestKey = 'snake.best.' + level;
  let snake, dir, queue, food, score, over, running, lastStep, fxs = [], dieAt = 0;
  const bar = el('div', 'gx-bar'); const cScore = chip(bar, '점수', 0), cBest = chip(bar, '최고 점수', store(bestKey) || 0), cLen = chip(bar, '길이', 3);
  const cv = el('canvas'); cv.width = N * CS; cv.height = N * CS; cv.style.width = 'min(100%, 480px)'; const ctx = cv.getContext('2d');
  const btns = el('div', 'gx-btns'); button(btns, '시작 / 새 게임', reset, 'btn'); const msg = el('div', 'gx-msg');
  const pad = el('div', 'gx-pad'); pad.style.gridTemplateColumns = 'repeat(4, 56px)';
  [['◀', [-1, 0]], ['▲', [0, -1]], ['▼', [0, 1]], ['▶', [1, 0]]].forEach(([t, d]) => { const b = el('button', '', t); b.type = 'button'; b.addEventListener('pointerdown', (e) => { e.preventDefault(); turn(d); }); pad.appendChild(b); });
  root.append(bar, cv, msg, btns, pad);

  function place() { do { food = [Math.floor(Math.random() * N), Math.floor(Math.random() * N)]; } while (snake.some((s) => s[0] === food[0] && s[1] === food[1])); }
  function reset() {
    fxs = []; dieAt = 0; snake = [[10, 10], [9, 10], [8, 10]]; dir = [1, 0]; queue = []; score = 0; over = false; running = true; lastStep = performance.now(); cScore.set(0); cLen.set(3); msg.textContent = ''; msg.className = 'gx-msg'; place();
  }
  function turn(d) {
    if (!running) return;
    const ref = queue.length ? queue[queue.length - 1] : dir;
    if (d[0] === -ref[0] && d[1] === -ref[1]) return;
    if (d[0] === ref[0] && d[1] === ref[1]) return;
    if (queue.length < 3) queue.push(d);
  }
  const MAP = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1], a: [-1, 0], d: [1, 0], w: [0, -1], s: [0, 1] };
  document.addEventListener('keydown', (e) => { if (isTyping(e) || e.ctrlKey || e.metaKey) return; if (e.key in MAP) { e.preventDefault(); turn(MAP[e.key]); } });
  let sx = 0, sy = 0;
  cv.addEventListener('pointerdown', (e) => { sx = e.clientX; sy = e.clientY; });
  cv.addEventListener('pointerup', (e) => { const dx = e.clientX - sx, dy = e.clientY - sy; if (Math.max(Math.abs(dx), Math.abs(dy)) < 20) return; turn(Math.abs(dx) > Math.abs(dy) ? [dx < 0 ? -1 : 1, 0] : [0, dy < 0 ? -1 : 1]); });

  function step() {
    if (queue.length) dir = queue.shift();
    let hx = snake[0][0] + dir[0], hy = snake[0][1] + dir[1];
    if (cfg.wall) { if (hx < 0 || hy < 0 || hx >= N || hy >= N) return die(); } else { hx = (hx + N) % N; hy = (hy + N) % N; }
    const eat = hx === food[0] && hy === food[1];
    const body = eat ? snake : snake.slice(0, -1);
    if (body.some((s) => s[0] === hx && s[1] === hy)) return die();
    snake.unshift([hx, hy]); if (!eat) snake.pop();
    else { play('pop'); fxs.push({ x: hx, y: hy, t0: performance.now() }); score += 10; cScore.set(score); cLen.set(snake.length); if (score > (store(bestKey) || 0)) { store(bestKey, score); cBest.set(score); } place(); }
  }
  function die() { play('lose'); over = true; running = false; dieAt = performance.now(); cv.classList.remove('shake'); void cv.offsetWidth; cv.classList.add('shake'); msg.className = 'gx-msg lose'; msg.textContent = `게임 오버! 점수 ${score}`; }
  function draw() {
    const cs = getComputedStyle(document.body);
    ctx.fillStyle = cs.getPropertyValue('--surface').trim() || '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.fillStyle = 'rgba(148,163,184,.12)'; for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) if ((x + y) % 2) ctx.fillRect(x * CS, y * CS, CS, CS);
    if (cfg.wall) { ctx.strokeStyle = '#E5533D'; ctx.lineWidth = 4; ctx.strokeRect(2, 2, cv.width - 4, cv.height - 4); }
    if (food) { ctx.font = `${CS - 4}px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = '#000'; ctx.fillText('🍎', food[0] * CS + CS / 2, food[1] * CS + CS / 2 + 1); }
    (snake || []).forEach((s, i) => { ctx.fillStyle = i === 0 ? '#15803D' : '#22C55E'; ctx.beginPath(); ctx.roundRect ? ctx.roundRect(s[0] * CS + 1, s[1] * CS + 1, CS - 2, CS - 2, 6) : ctx.rect(s[0] * CS + 1, s[1] * CS + 1, CS - 2, CS - 2); ctx.fill(); });
    const now = performance.now(); fxs = fxs.filter((f) => now - f.t0 < 500);
    fxs.forEach((f) => {
      const k = (now - f.t0) / 500, cx = f.x * CS + CS / 2, cy = f.y * CS + CS / 2;
      ctx.globalAlpha = 1 - k; ctx.strokeStyle = '#F59E0B'; ctx.lineWidth = 4 * (1 - k) + 1; ctx.beginPath(); ctx.arc(cx, cy, CS * (0.5 + k * 1.4), 0, Math.PI * 2); ctx.stroke();
      ctx.font = '900 16px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(255,255,255,.9)'; ctx.fillStyle = '#B45309';
      ctx.strokeText('+10', cx, cy - 14 - k * 22); ctx.fillText('+10', cx, cy - 14 - k * 22); ctx.globalAlpha = 1;
    });
    if (dieAt && now - dieAt < 450) { ctx.fillStyle = `rgba(239,68,68,${(0.45 * (1 - (now - dieAt) / 450)).toFixed(2)})`; ctx.fillRect(0, 0, cv.width, cv.height); }
    if (!snake) { ctx.fillStyle = 'rgba(15,23,42,.5)'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.fillStyle = '#fff'; ctx.font = '900 24px sans-serif'; ctx.textAlign = 'center'; ctx.fillText('시작을 누르세요', cv.width / 2, cv.height / 2); }
  }
  function loop(t) { if (running && t - lastStep >= cfg.ms) { lastStep = t; step(); } draw(); requestAnimationFrame(loop); }
  requestAnimationFrame(loop);
}
