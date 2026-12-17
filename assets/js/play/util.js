// 놀이터 공통 유틸: 기록 저장(localStorage), 시드 난수, 복사
export const $ = (id) => document.getElementById(id);

export function el(tag, cls, text) {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;
  return e;
}

export function store(key, value) {
  try {
    if (value === undefined) return JSON.parse(localStorage.getItem('play.' + key));
    localStorage.setItem('play.' + key, JSON.stringify(value));
    reportRecord(key, value);
    celebrate(key, value);
  } catch (e) { /* 저장소를 못 쓰는 환경 */ }
  return null;
}

// ---- 로그인 회원의 최고 기록을 서버에도 저장 ----------------------------------------------
// 게임 코드는 그대로 store('접두어.best|wins.매개변수', 숫자) 만 부르면 됩니다.
// 로그인한 회원 페이지에서만(body[data-score-url]) 동작하고, 허용되는 키·범위는 서버(config/game_records.php)가 다시 검사합니다.
const REC_KEY = /^[a-z0-9]+\.(best|wins)(\.[A-Za-z0-9_-]{1,12})?$/;
let recPending = {}, recTimer = 0;

function scoreUrl() { return (document.body && document.body.dataset.scoreUrl) || ''; }

function sendRecords(scores, done) {
  const url = scoreUrl();
  if (!url || !Object.keys(scores).length) return;
  try {
    fetch(url, {
      method: 'POST', credentials: 'same-origin', keepalive: true,
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'fetch' },
      body: JSON.stringify({ scores }),
    }).then((r) => { if (r.ok && done) done(); }).catch(() => {});
  } catch (e) { /* 전송 실패는 조용히 무시: 다음 게임·접속 때 다시 올라갑니다 */ }
}

function flushRecords() {
  clearTimeout(recTimer); recTimer = 0;
  const batch = recPending; recPending = {};
  sendRecords(batch);
}

/** 점수가 계속 오르는 게임(테트리스 등)에서 요청이 쏟아지지 않도록 마지막 값만 모아서 보냄 */
function reportRecord(key, value) {
  if (!scoreUrl() || typeof value !== 'number' || !isFinite(value) || value <= 0 || !REC_KEY.test(key)) return;
  recPending[key] = Math.round(value);
  clearTimeout(recTimer);
  recTimer = setTimeout(flushRecords, 2500);
}

// ---- 🏆 최고 기록 알림: 게임이 새 기록을 저장하면(store) 잠시 뒤 화면 아래에 "자랑하기"를 띄움 (화면당 한 번) ----------
// 자랑하기 주소는 게임 아래 "내 기록 공유" 버튼(#play-sharebar, 놀이터 게시판이 켜져 있고 기록을 저장하는 게임만)에서 가져옴.
// 점수가 계속 오르는 게임(테트리스 등)에서 연달아 뜨지 않도록 기록 전송(2.5초)보다 조금 늦게 한 번만 보여 줌
let celebTimer = 0, celebDone = false;
function celebrate(key, value) {
  if (celebDone || typeof value !== 'number' || !isFinite(value) || value <= 0 || !REC_KEY.test(key)) return;
  const bar = document.getElementById('play-sharebar');
  if (!bar) return;
  clearTimeout(celebTimer);
  celebTimer = setTimeout(() => {
    if (celebDone) return;
    celebDone = true;
    const member = bar.dataset.member === '1';
    const t = el('div', 'rec-toast'); t.setAttribute('role', 'status');
    t.appendChild(el('span', '', member ? '🏆 새 기록을 세웠어요!' : '🏆 새 기록! 로그인하면 기록이 저장되고 자랑할 수 있어요.'));
    const a = el('a', 'btn sm', member ? '놀이터에 자랑하기' : '로그인하기'); a.href = bar.dataset.shareHref;
    const x = el('button', 'rec-x', '×'); x.type = 'button'; x.setAttribute('aria-label', '닫기');
    x.addEventListener('click', () => t.remove());
    t.append(a, x);
    document.body.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 400); }, 9000);
  }, 3000);
}

/** 이 브라우저에 이미 쌓여 있던 기록을 로그인 후 한 번 올림 (탭당 1회) */
function syncLocalRecords() {
  if (!scoreUrl()) return;
  try {
    if (sessionStorage.getItem('rec.synced') === '1') return;
    const scores = {};
    for (let i = 0; i < localStorage.length; i++) {
      const k = localStorage.key(i);
      if (!k || k.indexOf('play.') !== 0) continue;
      const key = k.slice(5);
      if (!REC_KEY.test(key)) continue;
      const v = JSON.parse(localStorage.getItem(k));
      if (typeof v === 'number' && isFinite(v) && v > 0) scores[key] = Math.round(v);
    }
    sendRecords(scores, () => { try { sessionStorage.setItem('rec.synced', '1'); } catch (e) { /* noop */ } });
  } catch (e) { /* noop */ }
}

// ---- 데일리 체크리스트 (로그인 회원, body[data-daily-url]) ------------------------------------------
// reportDaily('quiz', 'wordle') : 오늘 데일리 퀴즈를 끝냄,  reportDaily('play') : 놀이터 게임을 함
// 같은 날 같은 보고는 이 브라우저에서 한 번만 보냄 (서버도 중복을 무시함)
function kstDay() { return new Date(Date.now() + 9 * 3600 * 1000).toISOString().slice(0, 10); }
export function reportDaily(what, game) {
  const url = (document.body && document.body.dataset.dailyUrl) || '';
  if (!url) return;
  const key = 'daily.rep.' + what + '.' + (game || '') + '.' + kstDay();
  try { if (localStorage.getItem(key) === '1') return; } catch (e) { /* noop */ }
  try {
    fetch(url, {
      method: 'POST', credentials: 'same-origin', keepalive: true,
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'fetch' },
      body: JSON.stringify({ what: what, game: game || '' }),
    }).then((r) => { if (r.ok) { try { localStorage.setItem(key, '1'); } catch (e) { /* noop */ } } }).catch(() => {});
  } catch (e) { /* 실패는 조용히 무시: 다음에 다시 보냄 */ }
}
// 놀이터 게임·테스트 화면(이 파일을 쓰는 화면)에서 처음 클릭·터치·키 입력을 하면 "미니게임 한 판"으로 기록
(function () {
  if (!document.body || !document.body.dataset.dailyUrl) return;
  const once = () => {
    removeEventListener('pointerdown', once, true); removeEventListener('keydown', once, true);
    reportDaily('play');
  };
  addEventListener('pointerdown', once, true);
  addEventListener('keydown', once, true);
})();

addEventListener('pagehide', flushRecords);
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flushRecords(); });
syncLocalRecords();

/** 문자열 → 32비트 시드 */
export function hashSeed(str) {
  let h = 2166136261 >>> 0;
  for (let i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 16777619) >>> 0; }
  return h >>> 0;
}

/** 시드 기반 난수 (mulberry32) */
export function seededRng(seed) {
  let a = seed >>> 0;
  return function () {
    a = (a + 0x6D2B79F5) >>> 0;
    let t = a;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

/** 암호학적 난수가 있으면 사용 (0 이상 1 미만) */
export function secureRandom() {
  try {
    const a = new Uint32Array(1);
    crypto.getRandomValues(a);
    return a[0] / 4294967296;
  } catch (e) { return Math.random(); }
}

export function copyText(text) {
  if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
  return new Promise((res, rej) => {
    const t = document.createElement('textarea');
    t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select();
    try { document.execCommand('copy') ? res() : rej(); } catch (e) { rej(e); } finally { t.remove(); }
  });
}

export function avg(a) { return a.length ? a.reduce((x, y) => x + y, 0) / a.length : 0; }
