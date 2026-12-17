import { el, store, chip, button, clear } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: { cols: 3, rows: 3, up: 1100, gap: 500, bomb: 0 }, medium: { cols: 4, rows: 3, up: 800, gap: 380, bomb: 0.12 }, hard: { cols: 4, rows: 4, up: 600, gap: 260, bomb: 0.2 } };
const TIME = 30;

export default function init(root, level) {
  const cfg = CFG[level] || CFG.easy, bestKey = 'mole.best.' + level;
  let score, left, running, cells, timers = [], tick = 0, spawnT = 0, hits, miss, combo = 0, bestCombo = 0;
  const bar = el('div', 'gx-bar'); const cScore = chip(bar, '점수', 0), cTime = chip(bar, '남은 시간', TIME), cBest = chip(bar, '최고 점수', store(bestKey) || 0);
  const grid = el('div', 'mo'); grid.style.gridTemplateColumns = `repeat(${cfg.cols}, 1fr)`;
  const comboEl = el('div', 'mo-combo'); const btns = el('div', 'gx-btns'); button(btns, '시작 / 다시 시작', start, 'btn'); const msg = el('div', 'gx-msg');
  root.append(bar, comboEl, grid, msg, btns);
  const note = el('p', 'note', (cfg.bomb ? '🐹 두더지는 +1점, 💣 폭탄을 누르면 −3점이에요! ' : '🐹 두더지가 나오면 재빨리 눌러요! ') + '연속으로 잡으면 5콤보부터 +1점, 10콤보부터 +2점 보너스!'); root.appendChild(note);

  cells = Array.from({ length: cfg.cols * cfg.rows }, (_, i) => {
    const c = el('button', 'mo-h'); c.type = 'button'; c.setAttribute('aria-label', `구멍 ${i + 1}`); c.appendChild(el('span', 'mo-m')); c.addEventListener('pointerdown', (e) => { e.preventDefault(); hit(i); }); grid.appendChild(c); return { node: c, kind: '' };
  });
  function show(i, kind) {
    const c = cells[i]; c.kind = kind; c.node.classList.add('up'); c.node.firstChild.textContent = kind === 'bomb' ? '💣' : '🐹';
    timers.push(setTimeout(() => { if (running && cells[i].kind === 'mole') setCombo(0); hide(i); }, cfg.up * (0.8 + Math.random() * 0.4)));
  }
  function hide(i) { cells[i].kind = ''; cells[i].node.classList.remove('up'); }
  function hit(i) {
    if (!running) return; const c = cells[i]; let gain = 1;
    if (!c.kind) { miss++; setCombo(0); play('miss'); return; }
    if (c.kind === 'bomb') { score = Math.max(0, score - 3); setCombo(0); c.node.classList.add('boom'); setTimeout(() => c.node.classList.remove('boom'), 250); } else { hits++; setCombo(combo + 1); gain = 1 + (combo >= 10 ? 2 : combo >= 5 ? 1 : 0); score += gain; c.node.classList.add('hit'); setTimeout(() => c.node.classList.remove('hit'), 200); }
    fx(c.node, c.kind === 'bomb', gain); hide(i); cScore.set(score);
  }
  function setCombo(n) {
    combo = n; if (n > bestCombo) bestCombo = n;
    if (n < 2) { comboEl.textContent = ''; comboEl.className = 'mo-combo'; return; }
    comboEl.textContent = `${n >= 10 ? '🔥🔥' : '🔥'} ${n} 콤보!${n >= 10 ? ' 보너스 +2' : n >= 5 ? ' 보너스 +1' : ''}`; comboEl.className = 'mo-combo on' + (n >= 10 ? ' big' : '');
    void comboEl.offsetWidth; comboEl.classList.add('bump');
  }
  function fx(node, bomb, gain) {
    const b = el('span', 'mo-fx ' + (bomb ? 'bad' : 'good')); b.textContent = bomb ? '💥' : '💫';
    const p = el('span', 'mo-pt ' + (bomb ? 'bad' : 'good')); p.textContent = bomb ? '−3' : '+' + gain;
    play(bomb ? 'bad' : 'hit'); node.append(b, p); setTimeout(() => { b.remove(); p.remove(); }, 600);
    if (bomb) { grid.classList.remove('shake'); void grid.offsetWidth; grid.classList.add('shake'); }
  }
  function spawn() {
    if (!running) return;
    const free = cells.map((c, i) => (c.kind ? -1 : i)).filter((i) => i >= 0);
    if (free.length) show(free[Math.floor(Math.random() * free.length)], Math.random() < cfg.bomb ? 'bomb' : 'mole');
    spawnT = setTimeout(spawn, cfg.gap * (0.7 + Math.random() * 0.6));
  }
  function start() {
    stop(); clear(msg); score = 0; hits = 0; miss = 0; setCombo(0); bestCombo = 0; left = TIME; running = true; cScore.set(0); cTime.set(TIME); msg.textContent = ''; msg.className = 'gx-msg';
    const t0 = performance.now();
    tick = setInterval(() => { left = Math.max(0, TIME - (performance.now() - t0) / 1000); cTime.set(Math.ceil(left)); if (left <= 0) finish(); }, 100);
    spawn();
  }
  function stop() { running = false; clearInterval(tick); clearTimeout(spawnT); timers.forEach(clearTimeout); timers = []; cells.forEach((c, i) => hide(i)); }
  function finish() {
    stop(); setCombo(0); const prev = store(bestKey); let extra = '';
    if (!prev || score > prev) { store(bestKey, score); cBest.set(score); extra = ' 🏆 최고 기록!'; }
    msg.className = 'gx-msg win'; msg.textContent = `⏱ 끝! ${score}점 (명중 ${hits}마리, 빈 구멍 ${miss}번, 최고 ${bestCombo}콤보)${extra}`;
  }
}
