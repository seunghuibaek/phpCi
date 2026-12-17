import { el, store, chip, button, clear } from './common.js';
import { play } from './sfx.js';

const CFG = { easy: [3, 10], medium: [4, 10], hard: [5, 12] }; // [자릿수, 기회]

export default function init(root, level) {
  const [L, MAX] = CFG[level] || CFG.easy, bestKey = 'baseball.best.' + level;
  let secret, tries, over;
  const bar = el('div', 'gx-bar'); const cTry = chip(bar, '남은 기회', MAX), cBest = chip(bar, '최소 시도', store(bestKey) || '-');
  const log = el('div', 'bb-log');
  const form = el('form', 'bb-in'); const inp = el('input', 'in'); inp.type = 'text'; inp.inputMode = 'numeric'; inp.maxLength = L; inp.placeholder = `서로 다른 숫자 ${L}개`; inp.autocomplete = 'off';
  const go = el('button', 'btn', '확인'); go.type = 'submit'; form.append(inp, go);
  const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset);
  const msg = el('div', 'gx-msg');
  root.append(bar, form, msg, log, btns);

  function reset() {
    const d = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9]; for (let i = d.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [d[i], d[j]] = [d[j], d[i]]; }
    secret = d.slice(0, L).join(''); tries = []; over = false; cTry.set(MAX); clear(log); msg.textContent = ''; msg.className = 'gx-msg'; inp.value = ''; inp.disabled = false; go.disabled = false; inp.focus();
  }
  form.addEventListener('submit', (e) => {
    e.preventDefault(); if (over) return;
    const g = inp.value.trim();
    if (!new RegExp(`^\\d{${L}}$`).test(g)) { msg.className = 'gx-msg lose'; msg.textContent = `숫자 ${L}개를 입력해 주세요.`; return; }
    if (new Set(g).size !== L) { msg.className = 'gx-msg lose'; msg.textContent = '서로 다른 숫자만 사용할 수 있어요.'; return; }
    if (tries.includes(g)) { msg.className = 'gx-msg lose'; msg.textContent = '이미 시도한 숫자예요.'; return; }
    let s = 0, b = 0; for (let i = 0; i < L; i++) { if (g[i] === secret[i]) s++; else if (secret.includes(g[i])) b++; }
    tries.push(g); play(s + b ? 'pop' : 'miss'); cTry.set(MAX - tries.length); msg.textContent = ''; msg.className = 'gx-msg';
    const row = el('div', 'bb-row'); row.appendChild(el('span', '', `${tries.length}. ${g}`));
    const r = el('span', 'r'); if (!s && !b) r.appendChild(el('span', 'o', 'OUT')); else { r.appendChild(el('span', 's', `${s}S `)); r.appendChild(el('span', 'bl', `${b}B`)); }
    row.appendChild(r); log.insertBefore(row, log.firstChild); inp.value = ''; if (s === L) row.classList.add('hit');
    if (s === L) {
      over = true; inp.disabled = true; go.disabled = true; msg.className = 'gx-msg win'; msg.textContent = `🎉 정답! ${tries.length}번 만에 맞혔어요.`;
      const prev = store(bestKey); if (!prev || tries.length < prev) { store(bestKey, tries.length); cBest.set(tries.length); msg.textContent += ' 🏆 최소 기록!'; }
    } else if (tries.length >= MAX) { over = true; inp.disabled = true; go.disabled = true; msg.className = 'gx-msg lose'; msg.textContent = `실패! 정답은 ${secret}였어요.`; }
  });
  reset();
}
