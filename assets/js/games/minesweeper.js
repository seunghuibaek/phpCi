import { el, store, chip, button, clear, timer, mmss } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: [9, 9, 10], medium: [16, 16, 40], hard: [30, 16, 99] }; // [가로, 세로, 지뢰]

export default function init(root, level) {
  const [W, H, M] = CFG[level] || CFG.easy, bestKey = 'mines.best.' + level;
  let mines, count, open, flag, started, over, flagMode = false, left;

  const bar = el('div', 'gx-bar');
  const cMine = chip(bar, '남은 지뢰', M), cTime = chip(bar, '시간', '00:00'), cBest = chip(bar, '최고 기록', store(bestKey) ? mmss(store(bestKey)) : '-');
  const tm = timer((s) => cTime.set(mmss(s)));
  const wrap = el('div', 'mn-wrap'); const board = el('div', 'mn'); wrap.appendChild(board);
  const btns = el('div', 'gx-btns'); const msg = el('div', 'gx-msg');
  const modeBtn = button(btns, '⛏️ 열기 모드', () => { flagMode = !flagMode; modeBtn.textContent = flagMode ? '🚩 깃발 모드' : '⛏️ 열기 모드'; modeBtn.classList.toggle('on', flagMode); });
  button(btns, '새 게임', reset);
  root.append(bar, wrap, btns, msg);

  const avail = Math.max(280, Math.min(root.clientWidth || 360, 900));
  const cs = Math.max(22, Math.min(34, Math.floor((avail - 8) / W)));
  board.style.setProperty('--cs', cs + 'px'); board.style.gridTemplateColumns = `repeat(${W}, ${cs}px)`;
  const cells = [];
  for (let i = 0; i < W * H; i++) { const b = el('button', 'c'); b.type = 'button'; b.dataset.i = i; b.setAttribute('aria-label', `칸 ${i + 1}`); board.appendChild(b); cells.push(b); }

  const nbrs = (i) => { const x = i % W, y = Math.floor(i / W), r = []; for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) { if (!dx && !dy) continue; const nx = x + dx, ny = y + dy; if (nx >= 0 && nx < W && ny >= 0 && ny < H) r.push(ny * W + nx); } return r; };

  function reset() {
    mines = new Array(W * H).fill(false); count = new Array(W * H).fill(0); open = new Array(W * H).fill(false); flag = new Array(W * H).fill(false);
    started = false; over = false; left = M; tm.reset(); cMine.set(M); msg.textContent = ''; msg.className = 'gx-msg';
    board.className = 'mn'; cells.forEach((b) => { b.className = 'c'; b.textContent = ''; b.style.animationDelay = ''; });
  }
  function plant(safe) {
    const bad = new Set([safe, ...nbrs(safe)]); // 첫 클릭 주변은 항상 안전
    const pool = []; for (let i = 0; i < W * H; i++) if (!bad.has(i)) pool.push(i);
    for (let k = 0; k < M; k++) { const j = k + Math.floor(Math.random() * (pool.length - k)); [pool[k], pool[j]] = [pool[j], pool[k]]; mines[pool[k]] = true; }
    for (let i = 0; i < W * H; i++) count[i] = nbrs(i).filter((n) => mines[n]).length;
    started = true; tm.start();
  }
  function reveal(i) {
    const stack = [i]; let n = 0;
    while (stack.length) {
      const k = stack.pop(); if (open[k] || flag[k]) continue;
      open[k] = true; paint(k); cells[k].style.animationDelay = Math.min(n++ * 14, 350) + 'ms';
      if (count[k] === 0 && !mines[k]) nbrs(k).forEach((n) => { if (!open[n]) stack.push(n); });
    }
  }
  function paint(i) {
    const b = cells[i];
    if (open[i]) { b.className = 'c o' + (count[i] ? ' n' + count[i] : ''); b.textContent = count[i] || ''; }
    else { b.className = flag[i] ? 'c f' : 'c'; b.textContent = flag[i] ? '🚩' : ''; }
  }
  function lose(hit) {
    over = true; tm.stop(); play('boom');
    board.classList.add('shake'); let d = 0;
    mines.forEach((m, i) => { if (m && !flag[i]) { cells[i].className = 'c o bomb'; cells[i].textContent = '💣'; cells[i].style.animationDelay = (120 + d++ * 40) + 'ms'; } else if (!m && flag[i]) { cells[i].textContent = '❌'; } });
    cells[hit].className = 'c o boom'; cells[hit].style.animationDelay = '0ms'; cells[hit].textContent = '💥';
    msg.className = 'gx-msg lose'; msg.textContent = '💥 지뢰를 밟았어요! 다시 도전해 보세요.';
  }
  function win() {
    over = true; tm.stop(); board.classList.add('clear'); const t = tm.sec();
    mines.forEach((m, i) => { if (m && !flag[i]) { flag[i] = true; paint(i); } }); cMine.set(0);
    const prev = store(bestKey); let extra = '';
    if (!prev || t < prev) { store(bestKey, Math.round(t)); cBest.set(mmss(t)); extra = ' 🏆 최고 기록!'; }
    msg.className = 'gx-msg win'; msg.textContent = `🎉 클리어! ${mmss(t)}${extra}`;
  }
  function checkWin() { let o = 0; for (let i = 0; i < W * H; i++) if (open[i]) o++; if (o === W * H - M) win(); }
  function toggleFlag(i) {
    if (open[i] || over) return;
    play('tap'); flag[i] = !flag[i]; left += flag[i] ? -1 : 1; cMine.set(left); paint(i);
  }
  function openCell(i) {
    if (over || flag[i]) return;
    if (open[i]) { chord(i); return; }
    if (!started) plant(i);
    if (mines[i]) { lose(i); return; }
    reveal(i); play('pop'); checkWin();
  }
  function chord(i) {
    if (!count[i] || nbrs(i).filter((n) => flag[n]).length !== count[i]) return;
    for (const n of nbrs(i)) {
      if (flag[n] || open[n]) continue;
      if (mines[n]) { lose(n); return; }
      reveal(n);
    }
    checkWin();
  }

  // 입력: 좌클릭=열기, 우클릭=깃발, 길게 누르기=깃발(모바일)
  let pressTimer = 0, longDone = false;
  board.addEventListener('contextmenu', (e) => { e.preventDefault(); const b = e.target.closest('.c'); if (b) toggleFlag(Number(b.dataset.i)); });
  board.addEventListener('pointerdown', (e) => {
    const b = e.target.closest('.c'); if (!b || e.button === 2) return;
    longDone = false; const i = Number(b.dataset.i);
    if (e.pointerType === 'touch') pressTimer = setTimeout(() => { longDone = true; toggleFlag(i); if (navigator.vibrate) navigator.vibrate(20); }, 450);
  });
  board.addEventListener('pointerup', () => clearTimeout(pressTimer));
  board.addEventListener('pointerleave', () => clearTimeout(pressTimer));
  board.addEventListener('click', (e) => {
    const b = e.target.closest('.c'); if (!b || longDone) { longDone = false; return; }
    const i = Number(b.dataset.i);
    if (flagMode && !open[i]) toggleFlag(i); else openCell(i);
  });
  reset();
}
