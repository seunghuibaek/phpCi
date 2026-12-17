import { el, store, chip, button, clear, timer, mmss } from './common.js';
import { play } from './sfx.js';

const DISKS = { easy: 3, medium: 5, hard: 7 };
const COLORS = ['#EF4444', '#F97316', '#FACC15', '#22C55E', '#06B6D4', '#3B82F6', '#8B5CF6'];

export default function init(root, level) {
  const n = DISKS[level] || 5, min = 2 ** n - 1, bestKey = 'hanoi.best.' + n;
  let pegs, sel, moves, over;
  const bar = el('div', 'gx-bar'); const cMoves = chip(bar, '이동', 0), cMin = chip(bar, '최소 이동', min), cTime = chip(bar, '시간', '00:00'), cBest = chip(bar, '내 최소', store(bestKey) || '-');
  const tm = timer((s) => cTime.set(mmss(s)));
  const board = el('div', 'hn');
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, board, msg, btns);

  function reset() { pegs = [Array.from({ length: n }, (_, i) => n - i), [], []]; sel = -1; moves = 0; over = false; cMoves.set(0); tm.reset(); msg.textContent = '옮길 원판이 있는 기둥을 먼저 선택하세요.'; msg.className = 'gx-msg'; draw(); }
  function draw(dp, bad) {
    clear(board);
    pegs.forEach((p, i) => {
      const col = el('button', 'hn-peg' + (sel === i ? ' sel' : '') + (bad === i ? ' no' : '')); col.type = 'button'; col.setAttribute('aria-label', `${i + 1}번 기둥`);
      col.appendChild(el('div', 'hn-rod'));
      const stack = el('div', 'hn-stack');
      p.forEach((d, k) => { const disk = el('div', 'hn-disk' + (dp === i && k === p.length - 1 ? ' drop' : '')); disk.style.width = (24 + (d / n) * 70) + '%'; disk.style.background = COLORS[(d - 1) % 7]; stack.appendChild(disk); });
      col.appendChild(stack); col.addEventListener('click', () => pick(i)); board.appendChild(col);
    });
  }
  function pick(i) {
    if (over) return;
    if (sel < 0) { if (!pegs[i].length) { msg.textContent = '원판이 없는 기둥이에요.'; return; } sel = i; msg.textContent = '도착할 기둥을 선택하세요.'; draw(); return; }
    if (sel === i) { sel = -1; msg.textContent = ''; draw(); return; }
    const d = pegs[sel][pegs[sel].length - 1], top = pegs[i][pegs[i].length - 1];
    if (top && top < d) { msg.className = 'gx-msg lose'; msg.textContent = '작은 원판 위에 큰 원판을 올릴 수 없어요.'; sel = -1; play('miss'); draw(-1, i); return; }
    if (!moves) tm.start();
    pegs[sel].pop(); pegs[i].push(d); sel = -1; moves++; cMoves.set(moves); msg.className = 'gx-msg'; msg.textContent = ''; play('place'); draw(i);
    if (pegs[2].length === n) {
      over = true; tm.stop(); const prev = store(bestKey); let extra = '';
      if (!prev || moves < prev) { store(bestKey, moves); cBest.set(moves); extra = ' 🏆 최소 기록!'; }
      msg.className = 'gx-msg win'; msg.textContent = (moves === min ? '🌟 최단 경로 완성! ' : '🎉 완성! ') + `${moves}번 (최소 ${min}번) · ${mmss(tm.sec())}${extra}`;
    }
  }
  reset();
}
