import { el, clear, isTyping, confetti } from './common.js';
import { play } from './sfx.js';
import { WORDS } from './daily-data.js';
import { todaysIndex, loadState, saveState, resultBox } from './daily-core.js';
import { evaluate } from './idiom.js';

const MAX = 6, LIST = [...new Set(WORDS)];
const ROWS = ['qwertyuiop', 'asdfghjkl', '⏎zxcvbnm⌫'];

export default function init(root) {
  const answer = LIST[todaysIndex('wordle', LIST.length)];
  const st = loadState('wordle'); let cur = '';
  const wrap = el('div', 'dq'); root.appendChild(wrap);
  const rows = el('div'); const msg = el('div', 'gx-msg lose'); const kb = el('div', 'wd-kb');
  wrap.append(rows, msg, kb);
  const showResult = resultBox(root, { game: 'wordle', title: 'Wordle', emoji: '🟩', tone: 'mint', shareLine: (s) => `${s.win ? s.guesses.length : 'X'}/${MAX}`, card: (s) => ({ tiles: s.guesses.map((g) => evaluate(g, answer)), cols: 5 }), build: (s) => s.guesses.map((g) => evaluate(g, answer).map((r) => ({ g: '🟩', y: '🟨', x: '⬛' }[r])).join('')).join('\n') });
  const keys = {};
  ROWS.forEach((r) => {
    const row = el('div', 'wd-kr');
    [...r].forEach((k) => {
      const b = el('button', 'wd-k' + (k === '⏎' || k === '⌫' ? ' wide' : ''), k === '⏎' ? 'Enter' : k); b.type = 'button'; b.dataset.k = k;
      b.addEventListener('click', () => press(k)); row.appendChild(b); keys[k] = b;
    });
    kb.appendChild(row);
  });
  const rank = { x: 1, y: 2, g: 3 };
  function paintKeys() {
    const best = {};
    st.guesses.forEach((g) => evaluate(g, answer).forEach((r, i) => { const c = g[i]; if (!best[c] || rank[r] > rank[best[c]]) best[c] = r; }));
    Object.entries(keys).forEach(([k, b]) => { b.classList.remove('g', 'y', 'x'); if (best[k]) b.classList.add(best[k]); });
  }
  function draw(fx) {
    clear(rows);
    for (let r = 0; r < MAX; r++) {
      const row = el('div', 'wd-row'); const g = st.guesses[r]; const ev = g ? evaluate(g, answer) : null;
      for (let c = 0; c < 5; c++) {
        let ch = '', cls = 'wd-c';
        if (g) { ch = g[c]; cls += ' ' + ev[c] + (fx && fx.rev === r ? ' rev' : ''); } else if (r === st.guesses.length && !st.done && cur[c]) { ch = cur[c]; cls += ' fill' + (fx && fx.pop === c ? ' pp' : ''); }
        const cell = el('div', cls, ch); if (fx && fx.rev === r) cell.style.animationDelay = c * 0.22 + 's'; row.appendChild(cell);
      }
      rows.appendChild(row);
    }
    paintKeys();
    if (st.done) { kb.hidden = true; showResult(st, answer.toUpperCase()); }
  }
  function press(k) {
    if (st.done) return;
    msg.textContent = ''; let fx = null;
    if (k === '⌫') cur = cur.slice(0, -1);
    else if (k === '⏎') {
      if (cur.length < 5) { msg.textContent = '5글자를 입력해 주세요.'; play('miss'); const rw = rows.children[st.guesses.length]; if (rw) { rw.classList.remove('shk'); void rw.offsetWidth; rw.classList.add('shk'); } return; }
      st.guesses.push(cur); const g = cur; cur = ''; fx = { rev: st.guesses.length - 1 }; play('flip');
      if (g === answer) { st.done = true; st.win = true; setTimeout(() => confetti(rows), 1300); } else if (st.guesses.length >= MAX) { st.done = true; st.win = false; }
      saveState('wordle', st);
    } else if (/^[a-z]$/.test(k) && cur.length < 5) { cur += k; fx = { pop: cur.length - 1 }; play('tap'); }
    draw(fx);
  }
  document.addEventListener('keydown', (e) => {
    if (isTyping(e) || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === 'Enter') press('⏎'); else if (e.key === 'Backspace') press('⌫'); else if (/^[a-zA-Z]$/.test(e.key)) press(e.key.toLowerCase());
  });
  draw();
}
