import { el, store, chip, button, isTyping, confetti } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: { rows: 4, speed: 330, lives: 5, pw: 100 }, medium: { rows: 6, speed: 420, lives: 3, pw: 86 }, hard: { rows: 8, speed: 520, lives: 2, pw: 70 } };
const W = 480, H = 640, COLS = 10, BW = W / COLS, BH = 26, TOP = 60, R = 8;
const ROWCOL = ['#EF4444', '#F97316', '#FACC15', '#22C55E', '#06B6D4', '#3B82F6', '#8B5CF6', '#EC4899'];

export default function init(root, level) {
  const cfg = CFG[level] || CFG.medium, bestKey = 'breakout.best.' + level;
  let parts = [], hitAt = 0, bricks, ball, px, lives, score, stage, state = 'ready'; // ready | play | over
  const bar = el('div', 'gx-bar'); const cScore = chip(bar, '점수', 0), cLives = chip(bar, '목숨', cfg.lives), cStage = chip(bar, '스테이지', 1), cBest = chip(bar, '최고 점수', store(bestKey) || 0);
  const cv = el('canvas'); cv.width = W; cv.height = H; cv.style.width = 'min(100%, 480px)'; const ctx = cv.getContext('2d');
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, cv, msg, btns);

  function layout() {
    bricks = []; for (let r = 0; r < Math.min(8, cfg.rows + stage - 1); r++) for (let c = 0; c < COLS; c++) bricks.push({ x: c * BW, y: TOP + r * BH, c: ROWCOL[r % 8], alive: true, pts: (8 - r) * 5 });
  }
  function serve() { state = 'ready'; ball = { x: px, y: H - 48 - R, vx: 0, vy: 0 }; }
  function reset() { parts = []; px = W / 2; lives = cfg.lives; score = 0; stage = 1; layout(); serve(); cScore.set(0); cLives.set(lives); cStage.set(1); msg.textContent = '클릭(터치)하면 공이 발사돼요'; msg.className = 'gx-msg'; }
  function launch() {
    if (state === 'ready') { const sp = cfg.speed * (1 + (stage - 1) * 0.08); const a = (-Math.PI / 2) + (Math.random() - 0.5) * 0.8; ball.vx = Math.cos(a) * sp; ball.vy = Math.sin(a) * sp; state = 'play'; msg.textContent = ''; }
    else if (state === 'over') reset();
  }
  function setX(e) { const r = cv.getBoundingClientRect(); px = Math.max(cfg.pw / 2, Math.min(W - cfg.pw / 2, (e.clientX - r.left) * (W / r.width))); }
  cv.addEventListener('pointermove', setX); cv.addEventListener('pointerdown', (e) => { setX(e); launch(); });
  const held = {};
  document.addEventListener('keydown', (e) => { if (isTyping(e)) return; if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); held[e.key] = true; } if (e.key === ' ') { e.preventDefault(); launch(); } });
  document.addEventListener('keyup', (e) => { held[e.key] = false; });

  function burst(b) {
    play('hit');
    for (let i = 0; i < 9; i++) { const a = Math.random() * Math.PI * 2, v = 80 + Math.random() * 180; parts.push({ x: b.x + BW / 2, y: b.y + BH / 2, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 60, life: 0.55, c: b.c }); }
  }
  function step(dt) {
    parts.forEach((p) => { p.life -= dt; p.x += p.vx * dt; p.y += p.vy * dt; p.vy += 520 * dt; }); parts = parts.filter((p) => p.life > 0);
    if (held.ArrowLeft) px = Math.max(cfg.pw / 2, px - 520 * dt);
    if (held.ArrowRight) px = Math.min(W - cfg.pw / 2, px + 520 * dt);
    if (state === 'ready') { ball.x = px; return; }
    if (state !== 'play') return;
    ball.x += ball.vx * dt; ball.y += ball.vy * dt;
    if (ball.x < R) { ball.x = R; ball.vx = Math.abs(ball.vx); } else if (ball.x > W - R) { ball.x = W - R; ball.vx = -Math.abs(ball.vx); }
    if (ball.y < R) { ball.y = R; ball.vy = Math.abs(ball.vy); }
    const py = H - 48;
    if (ball.vy > 0 && ball.y + R >= py && ball.y + R <= py + 16 && ball.x >= px - cfg.pw / 2 - R && ball.x <= px + cfg.pw / 2 + R) {
      const off = Math.max(-1, Math.min(1, (ball.x - px) / (cfg.pw / 2))), sp = Math.hypot(ball.vx, ball.vy), a = off * (Math.PI / 3);
      ball.vx = Math.sin(a) * sp; ball.vy = -Math.cos(a) * sp; ball.y = py - R; hitAt = performance.now(); play('tap');
    }
    for (const b of bricks) {
      if (!b.alive) continue;
      const cx = Math.max(b.x, Math.min(ball.x, b.x + BW)), cy = Math.max(b.y, Math.min(ball.y, b.y + BH)), dx = ball.x - cx, dy = ball.y - cy;
      if (dx * dx + dy * dy < R * R) {
        b.alive = false; burst(b); score += b.pts; cScore.set(score);
        if (Math.abs(dx) > Math.abs(dy)) ball.vx = dx > 0 ? Math.abs(ball.vx) : -Math.abs(ball.vx); else ball.vy = dy > 0 ? Math.abs(ball.vy) : -Math.abs(ball.vy);
        const sp = Math.hypot(ball.vx, ball.vy) * 1.012; const k = sp / Math.hypot(ball.vx, ball.vy); ball.vx *= k; ball.vy *= k;
        if (score > (store(bestKey) || 0)) { store(bestKey, score); cBest.set(score); }
        break;
      }
    }
    if (!bricks.some((b) => b.alive)) { stage++; cStage.set(stage); confetti(cv, 30); play('win'); layout(); serve(); msg.textContent = `스테이지 ${stage}! 클릭하면 발사`; return; }
    if (ball.y > H + R) {
      lives--; play('bad'); cLives.set(lives); cv.classList.remove('shake'); void cv.offsetWidth; cv.classList.add('shake');
      if (lives <= 0) { state = 'over'; msg.className = 'gx-msg lose'; msg.textContent = `게임 오버! 점수 ${score} · 클릭하면 다시 시작`; } else { serve(); msg.textContent = '클릭하면 다시 발사'; }
    }
  }
  function draw() {
    const cs = getComputedStyle(document.body);
    ctx.fillStyle = cs.getPropertyValue('--surface').trim() || '#fff'; ctx.fillRect(0, 0, W, H);
    bricks.forEach((b) => { if (b.alive) { ctx.fillStyle = b.c; ctx.fillRect(b.x + 1, b.y + 1, BW - 2, BH - 2); } });
    const hk = Math.max(0, 1 - (performance.now() - hitAt) / 160), pw = cfg.pw * (1 + 0.12 * hk);
    ctx.fillStyle = hk > 0 ? '#60A5FA' : '#3B82F6'; ctx.beginPath(); ctx.roundRect ? ctx.roundRect(px - pw / 2, H - 48, pw, 12, 6) : ctx.rect(px - pw / 2, H - 48, pw, 12); ctx.fill();
    parts.forEach((p) => { ctx.globalAlpha = Math.max(0, p.life / 0.55); ctx.fillStyle = p.c; ctx.fillRect(p.x - 3, p.y - 3, 6, 6); }); ctx.globalAlpha = 1;
    ctx.fillStyle = cs.getPropertyValue('--fg').trim() || '#111'; ctx.beginPath(); ctx.arc(ball.x, ball.y, R, 0, Math.PI * 2); ctx.fill();
  }
  let last = 0;
  function loop(t) { const dt = Math.min(0.03, (t - last) / 1000 || 0); last = t; step(dt); draw(); requestAnimationFrame(loop); }
  reset(); requestAnimationFrame(loop);
}
