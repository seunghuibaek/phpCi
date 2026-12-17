import { el, clear } from './common.js';
import { IDIOMS } from './daily-data.js';
import { todaysIndex, loadState, saveState, resultBox, normalize } from './daily-core.js';

const MAX = 6;

/** 글자별 판정: g(자리 일치) / y(다른 자리에 있음) / x(없음) */
export function evaluate(guess, answer) {
  const a = [...answer], g = [...guess], res = new Array(g.length).fill('x'), used = new Array(a.length).fill(false);
  g.forEach((c, i) => { if (c === a[i]) { res[i] = 'g'; used[i] = true; } });
  g.forEach((c, i) => { if (res[i] === 'g') return; const k = a.findIndex((x, j) => x === c && !used[j]); if (k >= 0) { res[i] = 'y'; used[k] = true; } });
  return res;
}

export default function init(root) {
  const [answer, hanja, meaning] = IDIOMS[todaysIndex('idiom', IDIOMS.length)];
  const st = loadState('idiom');
  const wrap = el('div', 'dq'); root.appendChild(wrap);
  const clue = el('div', 'dq-clue'); wrap.appendChild(clue);
  const rows = el('div'); const form = el('form', 'dq-in'); const info = el('div', 'dq-count'); const msg = el('div', 'gx-msg lose');
  const inp = el('input', 'in'); inp.type = 'text'; inp.maxLength = 4; inp.placeholder = '네 글자 한글 입력'; inp.autocomplete = 'off'; inp.spellcheck = false;
  const go = el('button', 'btn', '확인'); go.type = 'submit'; form.append(inp, go);
  wrap.append(rows, msg, info, form);
  const showResult = resultBox(root, { game: 'idiom', title: '사자성어 맞추기', emoji: '📜', tone: 'rose', shareLine: (s) => `${s.win ? s.guesses.length : 'X'}/${MAX}`, card: (s) => ({ tiles: s.guesses.map((g) => evaluate(g, answer)), cols: 4 }), build: (s) => s.guesses.map((g) => evaluate(g, answer).map((r) => ({ g: '🟩', y: '🟨', x: '⬛' }[r])).join('')).join('\n') });

  function draw() {
    const wrong = st.guesses.filter((g) => g !== answer).length;
    clear(clue);
    clue.appendChild(el('p', 'note', '뜻풀이'));
    clue.appendChild(el('p', '', `"${meaning}"`)).style.fontWeight = '700';
    const hj = [...hanja].map((h, i) => (st.done || i < wrong ? h : '？')).join(' ');
    clue.appendChild(el('div', 'dq-big', hj));
    clue.appendChild(el('p', 'note', '틀릴 때마다 한자가 하나씩 공개돼요'));
    clear(rows);
    for (let r = 0; r < MAX; r++) {
      const row = el('div', 'wd-row'); const g = st.guesses[r]; const ev = g ? evaluate(g, answer) : null;
      for (let c = 0; c < 4; c++) row.appendChild(el('div', 'wd-c' + (g ? ' ' + ev[c] : ''), g ? [...g][c] : ''));
      rows.appendChild(row);
    }
    info.textContent = `남은 기회 ${MAX - st.guesses.length}번`;
    if (st.done) { form.hidden = true; info.hidden = true; showResult(st, `${answer} (${hanja})`); }
  }
  form.addEventListener('submit', (e) => {
    e.preventDefault(); if (st.done) return;
    const g = normalize(inp.value);
    if (!/^[가-힣]{4}$/.test(g)) { msg.textContent = '한글 네 글자를 입력해 주세요.'; return; }
    if (st.guesses.includes(g)) { msg.textContent = '이미 시도한 글자예요.'; return; }
    msg.textContent = ''; inp.value = ''; st.guesses.push(g);
    if (g === answer) { st.done = true; st.win = true; } else if (st.guesses.length >= MAX) { st.done = true; st.win = false; }
    saveState('idiom', st); draw();
  });
  draw();
}
