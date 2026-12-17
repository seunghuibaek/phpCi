import { el, store, chip, button, clear } from './common.js';
import { play } from './sfx.js';
import { secureRandom as sr } from '../play/util.js';

const CFG = { easy: [100, 10], medium: [1000, 12], hard: [10000, 15] }; // [최대 숫자, 기회]

export default function init(root, level) {
  const [MAX, TRIES] = CFG[level] || CFG.easy, bestKey = 'updown.best.' + MAX, par = Math.ceil(Math.log2(MAX));
  let secret, guesses, over, lo, hi;
  const bar = el('div', 'gx-bar'); const cLeft = chip(bar, '남은 기회', TRIES), cRange = chip(bar, '범위', `1~${MAX}`), cBest = chip(bar, '최소 시도', store(bestKey) || '-');
  const form = el('form', 'bb-in'); const inp = el('input', 'in'); inp.type = 'number'; inp.min = 1; inp.max = MAX; inp.inputMode = 'numeric'; inp.placeholder = `1 ~ ${MAX}`; inp.autocomplete = 'off';
  const go = el('button', 'btn', '확인'); go.type = 'submit'; form.append(inp, go);
  const msg = el('div', 'gx-msg'); const log = el('div', 'bb-log'); const btns = el('div', 'gx-btns'); button(btns, '새 게임', reset);
  root.append(bar, form, msg, log, btns);
  const note = el('p', 'note', `이진 탐색(가운데 값부터 확인)을 쓰면 최대 ${par}번 안에 반드시 맞힐 수 있어요.`); root.appendChild(note);

  function reset() { secret = 1 + Math.floor(sr() * MAX); guesses = []; over = false; lo = 1; hi = MAX; cLeft.set(TRIES); cRange.set(`1~${MAX}`); clear(log); msg.textContent = ''; msg.className = 'gx-msg'; inp.value = ''; inp.disabled = false; go.disabled = false; inp.focus(); }
  form.addEventListener('submit', (e) => {
    e.preventDefault(); if (over) return;
    const g = Number(inp.value);
    if (!Number.isInteger(g) || g < 1 || g > MAX) { msg.className = 'gx-msg lose'; msg.textContent = `1부터 ${MAX} 사이의 정수를 입력해 주세요.`; return; }
    if (guesses.includes(g)) { msg.className = 'gx-msg lose'; msg.textContent = '이미 입력한 숫자예요.'; return; }
    guesses.push(g); play('tap'); inp.value = ''; msg.textContent = ''; msg.className = 'gx-msg'; cLeft.set(TRIES - guesses.length);
    const row = el('div', 'bb-row'); row.appendChild(el('span', '', `${guesses.length}. ${g}`));
    if (g === secret) {
      row.classList.add('hit'); row.appendChild(el('span', 's', '🎯 정답!')); log.insertBefore(row, log.firstChild); over = true; inp.disabled = true; go.disabled = true;
      const prev = store(bestKey); let extra = ''; if (!prev || guesses.length < prev) { store(bestKey, guesses.length); cBest.set(guesses.length); extra = ' 🏆 최소 기록!'; }
      msg.className = 'gx-msg win'; msg.textContent = `🎉 ${guesses.length}번 만에 맞혔어요!${guesses.length <= par ? ' (이진 탐색 수준!)' : ''}${extra}`; return;
    }
    if (g < secret) { lo = Math.max(lo, g + 1); row.appendChild(el('span', 's', '⬆️ UP')); } else { hi = Math.min(hi, g - 1); row.appendChild(el('span', 'bl', '⬇️ DOWN')); }
    cRange.set(`${lo}~${hi}`); log.insertBefore(row, log.firstChild);
    if (guesses.length >= TRIES) { over = true; inp.disabled = true; go.disabled = true; msg.className = 'gx-msg lose'; msg.textContent = `실패! 정답은 ${secret}였어요.`; }
  });
  reset();
}
