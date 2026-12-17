import { el, store, chip, button } from './common.js';
import { play } from './sfx.js';

// 기물: 양수 = 초(아래, 사용자), 음수 = 한(위, 컴퓨터). 1 궁 2 사 3 상 4 마 5 차 6 포 7 졸/병
const W = 9, H = 10;
const VAL = { 1: 0, 2: 3, 3: 3, 4: 5, 5: 13, 6: 7, 7: 2 };
const GLYPH = { 0: { 1: '楚', 2: '士', 3: '象', 4: '馬', 5: '車', 6: '包', 7: '卒' }, 1: { 1: '漢', 2: '士', 3: '象', 4: '馬', 5: '車', 6: '包', 7: '兵' } };
const ORTH = [[1, 0], [-1, 0], [0, 1], [0, -1]];
const DEPTH = { easy: 1, medium: 3, hard: 4 };
const side = (p) => (p > 0 ? 0 : 1);
const type = (p) => Math.abs(p);

export function initialBoard() {
  const b = new Int8Array(W * H);
  const back = [5, 3, 4, 2, 0, 2, 3, 4, 5]; // 차 상 마 사 _ 사 상 마 차
  back.forEach((t, x) => { if (t) { b[9 * W + x] = t; b[0 * W + x] = -t; } });
  b[8 * W + 4] = 1; b[1 * W + 4] = -1;
  [1, 7].forEach((x) => { b[7 * W + x] = 6; b[2 * W + x] = -6; });
  [0, 2, 4, 6, 8].forEach((x) => { b[6 * W + x] = 7; b[3 * W + x] = -7; });
  return b;
}
const onBoard = (x, y) => x >= 0 && x < W && y >= 0 && y < H;
const palaceTop = (x, y) => (x < 3 || x > 5 ? -1 : y <= 2 ? 0 : y >= 7 ? 7 : -1);
const diagNode = (x, y, top) => top >= 0 && ((x === 4 && y === top + 1) || ((x === 3 || x === 5) && (y === top || y === top + 2)));
const inOwnPalace = (x, y, s) => x >= 3 && x <= 5 && (s === 0 ? y >= 7 && y <= 9 : y >= 0 && y <= 2);

/** 의사 합법 수(자기 궁의 안전은 따지지 않음) */
export function gen(b, s) {
  const moves = [];
  const add = (x, y, nx, ny) => { const t = b[ny * W + nx]; if (!t || side(t) !== s) moves.push([y * W + x, ny * W + nx]); };
  for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
    const p = b[y * W + x]; if (!p || side(p) !== s) continue;
    const t = type(p), top = palaceTop(x, y), dn = diagNode(x, y, top);
    if (t === 1 || t === 2) {
      for (const [dx, dy] of ORTH) { const nx = x + dx, ny = y + dy; if (inOwnPalace(nx, ny, s)) add(x, y, nx, ny); }
      if (dn) for (const dx of [-1, 1]) for (const dy of [-1, 1]) { const nx = x + dx, ny = y + dy; if (inOwnPalace(nx, ny, s) && diagNode(nx, ny, top)) add(x, y, nx, ny); }
    } else if (t === 5) {
      for (const [dx, dy] of ORTH) { let nx = x + dx, ny = y + dy; while (onBoard(nx, ny)) { const q = b[ny * W + nx]; if (!q) add(x, y, nx, ny); else { if (side(q) !== s) add(x, y, nx, ny); break; } nx += dx; ny += dy; } }
      if (dn) for (const dx of [-1, 1]) for (const dy of [-1, 1]) { let nx = x + dx, ny = y + dy; while (onBoard(nx, ny) && diagNode(nx, ny, top)) { const q = b[ny * W + nx]; if (!q) add(x, y, nx, ny); else { if (side(q) !== s) add(x, y, nx, ny); break; } nx += dx; ny += dy; } }
    } else if (t === 6) {
      for (const [dx, dy] of ORTH) {
        let nx = x + dx, ny = y + dy;
        while (onBoard(nx, ny) && !b[ny * W + nx]) { nx += dx; ny += dy; }
        if (!onBoard(nx, ny) || type(b[ny * W + nx]) === 6) continue; // 포는 포를 넘지 못함
        nx += dx; ny += dy;
        while (onBoard(nx, ny)) { const q = b[ny * W + nx]; if (!q) add(x, y, nx, ny); else { if (side(q) !== s && type(q) !== 6) add(x, y, nx, ny); break; } nx += dx; ny += dy; }
      }
      if (dn && !(x === 4)) for (const dx of [-1, 1]) for (const dy of [-1, 1]) { // 궁성 모서리에서 중앙을 넘어 반대 모서리로
        const mx = x + dx, my = y + dy, lx = x + 2 * dx, ly = y + 2 * dy;
        if (onBoard(lx, ly) && diagNode(mx, my, top) && diagNode(lx, ly, top)) { const m = b[my * W + mx]; if (m && type(m) !== 6) { const q = b[ly * W + lx]; if (!q || (side(q) !== s && type(q) !== 6)) add(x, y, lx, ly); } }
      }
    } else if (t === 4) {
      for (const [dx, dy] of ORTH) {
        const fx = x + dx, fy = y + dy; if (!onBoard(fx, fy) || b[fy * W + fx]) continue;
        for (const sg of [-1, 1]) { const nx = x + 2 * dx + Math.abs(dy) * sg, ny = y + 2 * dy + Math.abs(dx) * sg; if (onBoard(nx, ny)) add(x, y, nx, ny); }
      }
    } else if (t === 3) {
      for (const [dx, dy] of ORTH) {
        const fx = x + dx, fy = y + dy; if (!onBoard(fx, fy) || b[fy * W + fx]) continue;
        for (const sg of [-1, 1]) {
          const vx = dx !== 0 ? dx : sg, vy = dy !== 0 ? dy : sg, mx = fx + vx, my = fy + vy, nx = fx + 2 * vx, ny = fy + 2 * vy;
          if (onBoard(nx, ny) && !b[my * W + mx]) add(x, y, nx, ny);
        }
      }
    } else if (t === 7) {
      const f = s === 0 ? -1 : 1;
      [[0, f], [-1, 0], [1, 0]].forEach(([dx, dy]) => { const nx = x + dx, ny = y + dy; if (onBoard(nx, ny)) add(x, y, nx, ny); });
      if (dn && palaceTop(x, y) === (s === 0 ? 0 : 7)) for (const dx of [-1, 1]) { const nx = x + dx, ny = y + f; if (onBoard(nx, ny) && diagNode(nx, ny, top)) add(x, y, nx, ny); }
    }
  }
  return moves;
}

function kingPos(b, s) { const k = s === 0 ? 1 : -1; return b.indexOf(k); }
function facing(b) {
  const a = kingPos(b, 0), c = kingPos(b, 1); if (a < 0 || c < 0 || a % W !== c % W) return false;
  for (let y = Math.floor(c / W) + 1; y < Math.floor(a / W); y++) if (b[y * W + (a % W)]) return false;
  return true;
}
export function inCheck(b, s) { const k = kingPos(b, s); return k >= 0 && gen(b, 1 - s).some((m) => m[1] === k); }
export function legal(b, s) {
  const out = [];
  for (const m of gen(b, s)) {
    const cap = b[m[1]]; b[m[1]] = b[m[0]]; b[m[0]] = 0;
    if (!inCheck(b, s) && !facing(b)) out.push(m);
    b[m[0]] = b[m[1]]; b[m[1]] = cap;
  }
  return out;
}

function evaluate(b) { // 초(0) 관점 점수
  let s = 0;
  for (let i = 0; i < b.length; i++) {
    const p = b[i]; if (!p) continue; const t = type(p), x = i % W, y = Math.floor(i / W), sg = p > 0 ? 1 : -1;
    let v = VAL[t] * 10;
    if (t === 7) v += (sg > 0 ? 6 - y : y - 3) * 2;
    else if (t !== 1) v += 3 - Math.abs(x - 4) * 0.6;
    s += sg * v;
  }
  return s;
}
function search(b, depth, alpha, beta, s) { // negamax: s 관점 점수
  if (depth === 0) return (s === 0 ? 1 : -1) * evaluate(b);
  const ms = gen(b, s).sort((m, n) => (Math.abs(b[n[1]]) - Math.abs(b[m[1]])));
  let best = -Infinity;
  for (const m of ms) {
    const cap = b[m[1]];
    if (cap && type(cap) === 1) return 100000 + depth;
    b[m[1]] = b[m[0]]; b[m[0]] = 0;
    const v = -search(b, depth - 1, -beta, -alpha, 1 - s);
    b[m[0]] = b[m[1]]; b[m[1]] = cap;
    if (v > best) best = v; if (best > alpha) alpha = best; if (alpha >= beta) break;
  }
  return best === -Infinity ? -100000 : best;
}
export function bestMove(b, s, depth, noise) {
  const ms = legal(b, s); if (!ms.length) return null;
  let best = null, bv = -Infinity;
  ms.sort((m, n) => (Math.abs(b[n[1]]) - Math.abs(b[m[1]])));
  for (const m of ms) {
    const cap = b[m[1]]; b[m[1]] = b[m[0]]; b[m[0]] = 0;
    const v = -search(b, depth - 1, -Infinity, Infinity, 1 - s) + Math.random() * noise;
    b[m[0]] = b[m[1]]; b[m[1]] = cap;
    if (v > bv) { bv = v; best = m; }
  }
  return best;
}

export default function init(root, level) {
  let fx = null, raf = 0;
  const depth = DEPTH[level] || 2, wKey = 'janggi.wins.' + level;
  const CS = 56, M = 36, CW = M * 2 + CS * (W - 1), CH = M * 2 + CS * (H - 1);
  let b, turn, sel, targets, over, last, hist, thinking;
  const bar = el('div', 'gx-bar'); const cTurn = chip(bar, '차례', '초(나)'), cLost = chip(bar, '잡은 기물', 0), cWins = chip(bar, '승리 기록', store(wKey) || 0);
  const cv = el('canvas'); cv.width = CW; cv.height = CH; cv.style.width = `min(100%, ${CW}px)`; const ctx = cv.getContext('2d');
  const btns = el('div', 'gx-btns'); button(btns, '무르기', undo); button(btns, '새 게임', reset); const msg = el('div', 'gx-msg');
  root.append(bar, cv, msg, btns);

  const px = (x) => M + x * CS, py = (y) => M + y * CS;
  function reset() { b = initialBoard(); turn = 0; sel = -1; targets = []; over = false; last = null; hist = []; thinking = false; msg.textContent = '초(초록)가 먼저 둡니다. 기물을 선택하세요.'; msg.className = 'gx-msg'; cTurn.set('초(나)'); cLost.set(0); draw(); }
  function status() {
    const ms = legal(b, turn);
    const chk = inCheck(b, turn);
    if (!ms.length) { over = true; const me = turn === 1; if (me) { store(wKey, (store(wKey) || 0) + 1); cWins.set(store(wKey)); } msg.className = 'gx-msg ' + (me ? 'win' : 'lose'); msg.textContent = me ? '🎉 장군! 컴퓨터가 더 둘 수 없어요. 승리!' : '컴퓨터의 승리예요. 다시 도전해 보세요!'; return; }
    msg.className = 'gx-msg' + (chk ? ' lose' : ''); msg.textContent = chk ? (turn === 0 ? '장군! 궁을 지키세요.' : '장군을 불렀어요!') : '';
  }
  function count() { let n = 0; for (const p of b) if (p < 0) n++; cLost.set(16 - n); }
  function doMove(m) {
    fx = { i: m[1], cap: !!b[m[1]], t0: performance.now() }; play(fx.cap ? 'hit' : 'place'); kick();
    hist.push([Int8Array.from(b), last]); b[m[1]] = b[m[0]]; b[m[0]] = 0; last = m; turn = 1 - turn; sel = -1; targets = []; count(); draw(); status();
  }
  cv.addEventListener('click', (e) => {
    if (over || thinking || turn !== 0) return;
    const r = cv.getBoundingClientRect(), k = CW / r.width;
    const x = Math.round(((e.clientX - r.left) * k - M) / CS), y = Math.round(((e.clientY - r.top) * k - M) / CS);
    if (!onBoard(x, y)) return; const i = y * W + x;
    const mv = targets.find((m) => m[1] === i);
    if (mv) { doMove(mv); if (!over) ai(); return; }
    if (b[i] > 0) { sel = i; targets = legal(b, 0).filter((m) => m[0] === i); } else { sel = -1; targets = []; }
    draw();
  });
  function ai() {
    thinking = true; cTurn.set('한 생각 중…');
    setTimeout(() => {
      const m = bestMove(b, 1, depth, level === 'easy' ? 25 : level === 'medium' ? 2 : 0.4);
      thinking = false; cTurn.set('초(나)');
      if (m) doMove(m);
    }, 60);
  }
  function undo() {
    if (thinking || !hist.length) return;
    const n = Math.min(turn === 0 ? 2 : 1, hist.length);
    for (let i = 0; i < n; i++) { const [bb, l] = hist.pop(); b = bb; last = l; }
    turn = 0; over = false; sel = -1; targets = []; count(); msg.textContent = ''; msg.className = 'gx-msg'; draw(); status();
  }
  function draw() {
    ctx.fillStyle = '#E8C98B'; ctx.fillRect(0, 0, CW, CH);
    ctx.strokeStyle = '#6B4A1A'; ctx.lineWidth = 1.2;
    for (let y = 0; y < H; y++) { ctx.beginPath(); ctx.moveTo(px(0), py(y)); ctx.lineTo(px(8), py(y)); ctx.stroke(); }
    for (let x = 0; x < W; x++) { ctx.beginPath(); ctx.moveTo(px(x), py(0)); ctx.lineTo(px(x), py(4)); ctx.moveTo(px(x), py(5)); ctx.lineTo(px(x), py(9)); ctx.stroke(); }
    ctx.beginPath(); ctx.moveTo(px(0), py(4)); ctx.lineTo(px(0), py(5)); ctx.moveTo(px(8), py(4)); ctx.lineTo(px(8), py(5)); ctx.stroke();
    [[3, 0, 5, 2], [5, 0, 3, 2], [3, 7, 5, 9], [5, 7, 3, 9]].forEach(([a, c, d, e]) => { ctx.beginPath(); ctx.moveTo(px(a), py(c)); ctx.lineTo(px(d), py(e)); ctx.stroke(); });
    ctx.fillStyle = 'rgba(107,74,26,.55)'; ctx.font = '700 22px serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('楚  河          漢  界', CW / 2, py(4.5));
    if (last) { [last[0], last[1]].forEach((i) => { ctx.strokeStyle = '#EF4444'; ctx.lineWidth = 2; ctx.strokeRect(px(i % W) - CS / 2 + 4, py(Math.floor(i / W)) - CS / 2 + 4, CS - 8, CS - 8); }); }
    for (let i = 0; i < b.length; i++) {
      const p = b[i]; if (!p) continue; const x = i % W, y = Math.floor(i / W), s = side(p), t = type(p), r0 = t === 1 ? 26 : t === 7 || t === 2 ? 19 : 23, r = fx && i === fx.i ? r0 * (1 + 0.3 * Math.max(0, 1 - (performance.now() - fx.t0) / 220)) : r0;
      ctx.beginPath(); ctx.arc(px(x), py(y), r, 0, 7); ctx.fillStyle = '#F6E7C1'; ctx.fill(); ctx.lineWidth = i === sel ? 4 : 2; ctx.strokeStyle = i === sel ? '#2563EB' : s === 0 ? '#15803D' : '#B91C1C'; ctx.stroke();
      ctx.fillStyle = s === 0 ? '#15803D' : '#B91C1C'; ctx.font = `900 ${t === 1 ? 30 : 26}px "Noto Serif KR","Batang",serif`; ctx.fillText(GLYPH[s][t], px(x), py(y) + 1);
    }
    targets.forEach((m) => { const x = m[1] % W, y = Math.floor(m[1] / W); ctx.beginPath(); ctx.arc(px(x), py(y), b[m[1]] ? 27 : 8, 0, 7); if (b[m[1]]) { ctx.strokeStyle = '#EF4444'; ctx.lineWidth = 3; ctx.stroke(); } else { ctx.fillStyle = 'rgba(37,99,235,.65)'; ctx.fill(); } });
    if (fx && fx.cap) { const k = (performance.now() - fx.t0) / 450; if (k < 1) { ctx.globalAlpha = 1 - k; ctx.strokeStyle = '#EF4444'; ctx.lineWidth = 5 * (1 - k) + 1; ctx.beginPath(); ctx.arc(px(fx.i % W), py(Math.floor(fx.i / W)), 24 + k * 40, 0, 7); ctx.stroke(); ctx.globalAlpha = 1; } }
  }
  function tick() { raf = 0; draw(); if (fx && performance.now() - fx.t0 < 460) kick(); }
  function kick() { if (!raf) raf = requestAnimationFrame(tick); }
  reset();
}
