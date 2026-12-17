import { el, store, chip, button } from './common.js';
import { play } from './sfx.js';

const FRUITS = [ // [반지름, 색, 이모지]
  [15, '#E5484D', '🍒'], [21, '#F26B8A', '🍓'], [28, '#8E4EC6', '🍇'], [35, '#F5A524', '🍊'], [43, '#F97316', '🥭'], [52, '#EF4444', '🍎'],
  [62, '#D9E36A', '🍐'], [73, '#FDBA9A', '🍑'], [85, '#FACC15', '🍍'], [98, '#A3D977', '🍈'], [113, '#22A45D', '🍉'],
];
const WIDTH = { easy: 420, medium: 360, hard: 300 };
const H = 600, LINE = 110, G = 1500;

export default function init(root, level) {
  const W = WIDTH[level] || 360, bestKey = 'melon.best.' + level;
  let fxs = [], balls, score, next, cur, curX, cool, over, danger, id = 0;
  const bar = el('div', 'gx-bar'); const cScore = chip(bar, '점수', 0), cBest = chip(bar, '최고 점수', store(bestKey) || 0), cNext = chip(bar, '다음 과일', '');
  const cv = el('canvas'); cv.width = W; cv.height = H; cv.style.width = `min(100%, ${W}px)`; const ctx = cv.getContext('2d');
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, cv, msg, btns);

  const rnd = () => Math.floor(Math.random() * 4);
  function reset() {
    balls = []; fxs = []; score = 0; over = false; danger = 0; cool = 0; cur = rnd(); next = rnd(); curX = W / 2; cScore.set(0); cNext.set(FRUITS[next][2]); msg.textContent = ''; msg.className = 'gx-msg';
  }
  function drop() {
    if (over || cool > 0) return;
    const r = FRUITS[cur][0]; curX = Math.max(r + 2, Math.min(W - r - 2, curX));
    play('tap'); balls.push({ x: curX, y: LINE - r - 4, vx: 0, vy: 0, l: cur, age: 0, id: ++id });
    cur = next; next = rnd(); cNext.set(FRUITS[next][2]); cool = 0.55;
  }
  function setX(e) { const r = cv.getBoundingClientRect(); curX = (e.clientX - r.left) * (W / r.width); }
  cv.addEventListener('pointermove', setX);
  cv.addEventListener('pointerdown', (e) => { setX(e); });
  cv.addEventListener('pointerup', (e) => { setX(e); drop(); });

  function step(dt) {
    cool = Math.max(0, cool - dt); fxs.forEach((f) => { f.age += dt; }); fxs = fxs.filter((f) => f.age < 0.6);
    balls.forEach((b) => { b.vy += G * dt; b.x += b.vx * dt; b.y += b.vy * dt; b.vx *= 0.995; b.age += dt; });
    const merges = [];
    for (let it = 0; it < 4; it++) {
      for (const b of balls) {
        const r = FRUITS[b.l][0];
        if (b.x < r) { b.x = r; b.vx = Math.abs(b.vx) * 0.2; } else if (b.x > W - r) { b.x = W - r; b.vx = -Math.abs(b.vx) * 0.2; }
        if (b.y > H - r) { b.y = H - r; if (b.vy > 0) b.vy = -b.vy * 0.1; b.vx *= 0.98; }
      }
      for (let i = 0; i < balls.length; i++) for (let j = i + 1; j < balls.length; j++) {
        const a = balls[i], b = balls[j]; if (a.dead || b.dead) continue;
        const ra = FRUITS[a.l][0], rb = FRUITS[b.l][0], dx = b.x - a.x, dy = b.y - a.y, d2 = dx * dx + dy * dy, min = ra + rb;
        if (d2 >= min * min) continue;
        const d = Math.sqrt(d2) || 0.001, nx = dx / d, ny = dy / d, ov = min - d;
        if (a.l === b.l) { a.dead = b.dead = true; merges.push([a, b]); continue; }
        const ma = ra * ra, mb = rb * rb, t = ma + mb;
        a.x -= nx * ov * (mb / t); a.y -= ny * ov * (mb / t); b.x += nx * ov * (ma / t); b.y += ny * ov * (ma / t);
        const rv = (b.vx - a.vx) * nx + (b.vy - a.vy) * ny;
        if (rv < 0) { const imp = -rv * 1.1 / (1 / ma + 1 / mb); a.vx -= imp * nx / ma; a.vy -= imp * ny / ma; b.vx += imp * nx / mb; b.vy += imp * ny / mb; }
      }
    }
    if (merges.length) {
      balls = balls.filter((b) => !b.dead);
      merges.forEach(([a, b]) => {
        const l = a.l;
        score += (l + 1) * 2; play('pop');
        fxs.push({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, r: FRUITS[l][0], c: FRUITS[l][1], pts: (l + 1) * 2 + (l >= FRUITS.length - 1 ? 500 : 0), age: 0 });
        if (l < FRUITS.length - 1) balls.push({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, vx: 0, vy: 0, l: l + 1, age: 1, id: ++id });
        else score += 500; // 수박 두 개 → 보너스로 사라짐
      });
      cScore.set(score); if (score > (store(bestKey) || 0)) { store(bestKey, score); cBest.set(score); }
    }
    // 게임 오버: 선 위로 올라가 머무름
    const topY = Math.min(Infinity, ...balls.filter((b) => b.age > 1.2).map((b) => b.y - FRUITS[b.l][0]));
    danger = topY < LINE ? danger + dt : 0;
    if (danger > 1.8) { over = true; play('lose'); msg.className = 'gx-msg lose'; msg.textContent = `게임 오버! 점수 ${score}`; }
  }

  function draw() {
    ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = getComputedStyle(document.body).getPropertyValue('--surface') || '#fff'; ctx.fillRect(0, 0, W, H);
    ctx.strokeStyle = danger > 0 ? '#E5533D' : 'rgba(229,83,61,.45)'; ctx.setLineDash([8, 6]); ctx.beginPath(); ctx.moveTo(0, LINE); ctx.lineTo(W, LINE); ctx.stroke(); ctx.setLineDash([]);
    const drawBall = (x, y, l, alpha) => {
      const [r, c, e] = FRUITS[l]; ctx.globalAlpha = alpha;
      ctx.fillStyle = c; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
      ctx.strokeStyle = 'rgba(0,0,0,.18)'; ctx.lineWidth = 2; ctx.stroke();
      ctx.font = `${Math.round(r * 1.25)}px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = '#000'; ctx.fillText(e, x, y + r * 0.06);
      ctx.globalAlpha = 1;
    };
    balls.forEach((b) => drawBall(b.x, b.y, b.l, 1));
    fxs.forEach((f) => {
      const k = f.age / 0.6; ctx.globalAlpha = 1 - k; ctx.strokeStyle = f.c; ctx.lineWidth = 6 * (1 - k) + 1;
      ctx.beginPath(); ctx.arc(f.x, f.y, f.r * (1 + k * 1.1), 0, Math.PI * 2); ctx.stroke();
      ctx.font = '900 20px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.lineWidth = 4; ctx.strokeStyle = 'rgba(255,255,255,.9)'; ctx.fillStyle = '#B45309';
      ctx.strokeText('+' + f.pts, f.x, f.y - f.r - k * 36); ctx.fillText('+' + f.pts, f.x, f.y - f.r - k * 36); ctx.globalAlpha = 1;
    });
    if (!over) {
      const r = FRUITS[cur][0], x = Math.max(r + 2, Math.min(W - r - 2, curX));
      ctx.strokeStyle = 'rgba(100,116,139,.35)'; ctx.setLineDash([4, 6]); ctx.beginPath(); ctx.moveTo(x, LINE - 4); ctx.lineTo(x, H); ctx.stroke(); ctx.setLineDash([]);
      drawBall(x, LINE - r - 4 - 0, cur, cool > 0 ? 0.35 : 1);
    }
  }

  let last = 0, acc = 0;
  function loop(t) {
    const dt = Math.min(0.05, (t - last) / 1000 || 0); last = t; acc += dt;
    if (!over) while (acc >= 1 / 120) { step(1 / 120); acc -= 1 / 120; } else acc = 0;
    draw(); requestAnimationFrame(loop);
  }
  reset(); requestAnimationFrame(loop);
}
