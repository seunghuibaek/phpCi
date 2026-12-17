import { el, store, chip, button, clear, timer, mmss } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: [4, 3], medium: [4, 4], hard: [6, 6] }; // [가로, 세로]
const EMOJI = ['🐶', '🐱', '🦊', '🐻', '🐼', '🐸', '🐵', '🦁', '🐯', '🐰', '🐨', '🐷', '🐔', '🦄', '🐙', '🦋', '🍎', '🍉', '🍓', '🍒', '🍋', '🍇'];

export default function init(root, level) {
  const [W, H] = CFG[level] || CFG.easy, pairs = (W * H) / 2, bestKey = 'memory.best.' + level;
  let cards, first, lock, moves, matched;
  const bar = el('div', 'gx-bar'); const cMoves = chip(bar, '시도', 0), cTime = chip(bar, '시간', '00:00'), cBest = chip(bar, '최소 시도', store(bestKey) || '-');
  const tm = timer((s) => cTime.set(mmss(s)));
  const grid = el('div', 'mm-grid'); grid.style.gridTemplateColumns = `repeat(${W}, 1fr)`;
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, grid, msg, btns);

  function reset() {
    const pool = EMOJI.slice().sort(() => Math.random() - 0.5).slice(0, pairs);
    cards = pool.concat(pool).sort(() => Math.random() - 0.5);
    first = -1; lock = false; moves = 0; matched = 0; cMoves.set(0); tm.reset(); msg.textContent = ''; msg.className = 'gx-msg'; clear(grid);
    cards.forEach((e, i) => {
      const b = el('button', 'mm-card'); b.type = 'button'; b.setAttribute('aria-label', `카드 ${i + 1}`);
      const inn = el('div', 'in'); inn.append(el('div', 'b', '?'), el('div', 'f', e)); b.appendChild(inn);
      b.addEventListener('click', () => flip(i, b)); grid.appendChild(b);
    });
  }
  function flip(i, b) {
    if (lock || b.classList.contains('flip') || b.classList.contains('done')) return;
    tm.start(); b.classList.add('flip'); play('flip');
    if (first < 0) { first = i; return; }
    moves++; cMoves.set(moves); const a = first, ab = grid.children[a]; first = -1;
    if (cards[a] === cards[i]) {
      ab.classList.replace('flip', 'done'); b.classList.replace('flip', 'done'); matched++; play('hit');
      if (matched === pairs) {
        tm.stop(); const prev = store(bestKey); let extra = '';
        if (!prev || moves < prev) { store(bestKey, moves); cBest.set(moves); extra = ' 🏆 최소 기록!'; }
        msg.className = 'gx-msg win'; msg.textContent = `🎉 모두 찾았어요! ${moves}번 · ${mmss(tm.sec())}${extra}`;
      }
    } else { lock = true; play('miss'); ab.classList.add('bad'); b.classList.add('bad'); setTimeout(() => { ab.classList.remove('flip', 'bad'); b.classList.remove('flip', 'bad'); lock = false; }, 800); }
  }
  reset();
}
