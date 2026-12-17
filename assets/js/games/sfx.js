// 게임 효과음: assets/audio/sfx/<이름>.wav 파일을 재생합니다. 기본은 꺼짐.
// 켜면 이 브라우저에 기억됩니다(localStorage 'play.sfx'). 소리 파일을 바꾸려면 같은 이름의 파일로 덮어쓰면 됩니다.
const KEY = 'play.sfx';
const NAMES = ['tap', 'pop', 'hit', 'miss', 'place', 'flip', 'clear', 'bad', 'boom', 'win', 'lose'];
const VOL = { tap: 0.55, pop: 0.7, hit: 0.8, miss: 0.6, place: 0.7, flip: 0.55, clear: 0.7, bad: 0.8, boom: 0.9, win: 0.85, lose: 0.8 };
let ctx = null, lastName = '', lastAt = 0, decoding = false;
const raw = {}, bufs = {};

const url = (n) => new URL('../../audio/sfx/' + n + '.wav', import.meta.url).href;
function prefetch() { NAMES.forEach((n) => { if (!raw[n]) raw[n] = fetch(url(n)).then((r) => (r.ok ? r.arrayBuffer() : null)).catch(() => null); }); }

export function sfxEnabled() { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
export function setSfx(on) {
  try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) { /* 저장소를 못 쓰는 환경 */ }
  if (on) { ensure(); setTimeout(() => play('pop'), 120); }
}
function ensure() {
  if (!ctx) { const A = window.AudioContext || window.webkitAudioContext; if (!A) return null; try { ctx = new A(); } catch (e) { return null; } }
  if (ctx.state === 'suspended') ctx.resume().catch(() => {});
  prefetch();
  if (!decoding) {
    decoding = true;
    NAMES.forEach((n) => raw[n].then((ab) => (ab ? ctx.decodeAudioData(ab) : null)).then((b) => { if (b) bufs[n] = b; }).catch(() => {}));
  }
  return ctx;
}
if (sfxEnabled()) prefetch(); // 이전에 켜 둔 경우 파일을 미리 받아 둠

export function play(name) {
  if (!sfxEnabled()) return;
  const now = performance.now();
  if (name === lastName && now - lastAt < 45) return; // 같은 소리가 겹쳐 시끄러워지지 않게
  lastName = name; lastAt = now;
  const c = ensure(); const b = bufs[name]; if (!c || !b) return;
  const src = c.createBufferSource(), g = c.createGain();
  src.buffer = b; g.gain.value = VOL[name] || 0.7;
  src.connect(g); g.connect(c.destination); src.start();
}
