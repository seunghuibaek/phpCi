// 게임 공통 도구
import { el, store, seededRng, hashSeed, copyText } from '../play/util.js';
import { play } from './sfx.js';
export { el, store, seededRng, hashSeed, copyText };

export function clear(node) { node.replaceChildren(); return node; }

/** 상단 점수 칩: chip(parent, '점수', 0) → { set(v), get(), node } */
export function chip(parent, label, init) {
  const n = el('div', 'gx-chip'); const v = el('b', '', String(init ?? 0)); const s = el('small', '', label);
  n.append(v, s); parent.appendChild(n);
  return { node: n, set(x) { v.textContent = String(x); }, get() { return v.textContent; } };
}
export function button(parent, text, onClick, cls) {
  const b = el('button', 'btn sm ' + (cls || 'ghost'), text); b.type = 'button'; b.addEventListener('click', onClick); parent.appendChild(b); return b;
}
export function mmss(sec) { sec = Math.floor(sec); return String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0'); }

/** 타이머: start/stop/reset, onTick(sec) */
export function timer(onTick) {
  let t0 = 0, id = 0, acc = 0;
  const api = {
    start() { if (id) return; t0 = performance.now(); id = setInterval(() => onTick(api.sec()), 250); },
    stop() { if (!id) return; acc += (performance.now() - t0) / 1000; clearInterval(id); id = 0; onTick(acc); },
    reset() { clearInterval(id); id = 0; acc = 0; onTick(0); },
    sec() { return acc + (id ? (performance.now() - t0) / 1000 : 0); },
    running() { return !!id; },
  };
  return api;
}

/** 화면에 보이는 동안만 방향키 스크롤 방지 */
export function isTyping(e) { const t = e.target; return t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable); }

/** 한국 시간 기준 오늘 (YYYY-MM-DD) 과 일 번호 */
export function kstToday() {
  const d = new Date(Date.now() + 9 * 3600 * 1000);
  return d.toISOString().slice(0, 10);
}
export function dayNumber() { return Math.floor((Date.now() + 9 * 3600 * 1000) / 86400000); }
export function msToMidnightKst() { const n = Date.now() + 9 * 3600 * 1000; return 86400000 - (n % 86400000); }

/** 색종이 터뜨리기: node 중심에서 사방으로. 움직임 줄이기 설정이면 생략 */
export function confetti(node, count = 36) {
  if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const r = (node || document.body).getBoundingClientRect(), colors = ['#F43F5E', '#FACC15', '#22C55E', '#3B82F6', '#A855F7', '#F97316'];
  const box = el('div', 'gx-confetti'); box.style.left = (r.left + r.width / 2) + 'px'; box.style.top = Math.max(60, r.top) + 'px';
  for (let i = 0; i < count; i++) {
    const p = el('i'), a = Math.random() * Math.PI * 2, d = 90 + Math.random() * 170;
    p.style.setProperty('--dx', Math.cos(a) * d + 'px'); p.style.setProperty('--dy', Math.sin(a) * d - 60 + 'px'); p.style.setProperty('--rot', (Math.random() * 720 - 360) + 'deg');
    p.style.background = colors[i % colors.length]; p.style.animationDelay = Math.random() * 0.12 + 's'; box.appendChild(p);
  }
  document.body.appendChild(box); setTimeout(() => box.remove(), 1700);
}
// 어느 게임이든 결과 메시지가 'win'이 되면 자동으로 색종이, 🏆 신기록이면 강조
if (typeof MutationObserver !== 'undefined') {
  new MutationObserver((list) => {
    for (const m of list) {
      const t = m.target;
      if (!t.classList || !t.classList.contains('gx-msg')) continue;
      const was = (m.oldValue || '').split(' ').includes('win');
      if (t.classList.contains('win') && !was) { confetti(t); play('win'); if (t.textContent.includes('🏆')) t.classList.add('gx-record'); }
    }
  }).observe(document.body, { attributes: true, attributeFilter: ['class'], attributeOldValue: true, subtree: true });
}
