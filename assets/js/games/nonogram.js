import { el, store, chip, button, clear, timer, mmss } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: [5, 0.6, 44], medium: [10, 0.55, 30], hard: [15, 0.52, 24] }; // [크기, 칠 비율, 칸 크기]

function runs(line) { const r = []; let c = 0; for (const v of line) { if (v === 1) c++; else if (c) { r.push(c); c = 0; } } if (c) r.push(c); return r.length ? r : [0]; }
const same = (a, b) => a.length === b.length && a.every((v, i) => v === b[i]);

export default function init(root, level) {
  const [N, density, csBase] = CFG[level] || CFG.easy, bestKey = 'nono.best.' + level;
  let sol, rowC, colC, st, tool = 1, over, paintVal = null;

  const bar = el('div', 'gx-bar');
  const cTime = chip(bar, '시간', '00:00'), cBest = chip(bar, '최고 기록', store(bestKey) ? mmss(store(bestKey)) : '-');
  const tm = timer((s) => cTime.set(mmss(s)));
  const wrap = el('div', 'mn-wrap'); const board = el('div', 'ng'); wrap.appendChild(board);
  const btns = el('div', 'gx-btns'); const msg = el('div', 'gx-msg');
  const toolBtn = button(btns, '■ 칠하기 모드', () => { tool = tool === 1 ? 2 : 1; toolBtn.textContent = tool === 1 ? '■ 칠하기 모드' : '✕ X 표시 모드'; toolBtn.classList.toggle('on', tool === 2); });
  button(btns, '다시 칠하기', () => { st = Array.from({ length: N }, () => new Array(N).fill(0)); over = false; msg.textContent = ''; msg.className = 'gx-msg'; draw(); });
  button(btns, '새 문제', newGame);
  root.append(bar, wrap, btns, msg);

  const avail = Math.max(280, root.clientWidth || 360);
  const cs = Math.min(csBase, Math.floor((avail - 90) / N));
  board.style.setProperty('--cs', cs + 'px');

  function newGame() {
    do {
      sol = Array.from({ length: N }, () => Array.from({ length: N }, () => (Math.random() < density ? 1 : 0)));
    } while (sol.some((r) => !r.includes(1)) || sol[0].map((_, x) => sol.map((r) => r[x])).some((c) => !c.includes(1)));
    rowC = sol.map(runs); colC = sol[0].map((_, x) => runs(sol.map((r) => r[x])));
    st = Array.from({ length: N }, () => new Array(N).fill(0)); over = false; msg.textContent = ''; msg.className = 'gx-msg'; tm.reset(); build(); draw();
  }
  const cellEls = [], rowEls = [], colEls = [];
  function build() {
    clear(board); cellEls.length = 0; rowEls.length = 0; colEls.length = 0;
    const maxTop = Math.max(...colC.map((c) => c.length)), maxLeft = Math.max(...rowC.map((c) => c.length));
    board.style.gridTemplateColumns = `auto repeat(${N}, ${cs}px)`;
    board.appendChild(el('div', 'cl'));
    colC.forEach((c, x) => {
      const d = el('div', 'cl top'); d.style.minHeight = (maxTop * 14 + 4) + 'px'; d.style.width = cs + 'px';
      c.forEach((v) => d.appendChild(el('span', '', String(v)))); board.appendChild(d); colEls.push(d);
    });
    for (let y = 0; y < N; y++) {
      const d = el('div', 'cl left'); d.style.minWidth = (maxLeft * 14 + 6) + 'px';
      rowC[y].forEach((v) => d.appendChild(el('span', '', String(v)))); board.appendChild(d); rowEls.push(d);
      for (let x = 0; x < N; x++) {
        const c = el('div', 'c' + ((x + 1) % 5 === 0 && x < N - 1 && N > 5 ? ' thick-r' : '') + ((y + 1) % 5 === 0 && y < N - 1 && N > 5 ? ' thick-b' : '')); c.dataset.x = x; c.dataset.y = y;
        board.appendChild(c); cellEls.push(c);
      }
    }
  }
  function draw() {
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
      const c = cellEls[y * N + x], v = st[y][x];
      c.classList.remove('wv'); c.style.animationDelay = ''; c.classList.toggle('f', v === 1); c.textContent = v === 2 ? '✕' : '';
    }
    for (let y = 0; y < N; y++) rowEls[y].classList.toggle('ok', same(runs(st[y]), rowC[y]));
    for (let x = 0; x < N; x++) colEls[x].classList.toggle('ok', same(runs(st.map((r) => r[x])), colC[x]));
  }
  function checkWin() {
    for (let y = 0; y < N; y++) if (!same(runs(st[y]), rowC[y])) return;
    for (let x = 0; x < N; x++) if (!same(runs(st.map((r) => r[x])), colC[x])) return;
    over = true; tm.stop(); const t = tm.sec(), prev = store(bestKey); let extra = '';
    if (!prev || t < prev) { store(bestKey, Math.round(t)); cBest.set(mmss(t)); extra = ' 🏆 최고 기록!'; }
    cellEls.forEach((c, k) => { c.style.animationDelay = ((k % N) + Math.floor(k / N)) * 35 + 'ms'; c.classList.add('wv'); });
    msg.className = 'gx-msg win'; msg.textContent = `🎉 완성! ${mmss(t)}${extra}`;
  }
  function apply(c) {
    if (!c || !c.classList.contains('c') || over) return;
    const x = Number(c.dataset.x), y = Number(c.dataset.y);
    if (paintVal === null) paintVal = st[y][x] === tool ? 0 : tool;
    if (st[y][x] === paintVal) return;
    tm.start(); play('tap'); st[y][x] = paintVal; draw(); checkWin();
  }
  board.addEventListener('pointerdown', (e) => { if (e.button === 2) return; e.preventDefault(); paintVal = null; board.setPointerCapture && board.setPointerCapture(e.pointerId); apply(e.target); });
  board.addEventListener('pointermove', (e) => { if (paintVal === null) return; apply(document.elementFromPoint(e.clientX, e.clientY)); });
  const end = () => { paintVal = null; };
  board.addEventListener('pointerup', end); board.addEventListener('pointercancel', end);
  board.addEventListener('contextmenu', (e) => e.preventDefault());
  newGame();
}
