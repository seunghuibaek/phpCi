import { $, el, store, avg, copyText } from './util.js';

const DURATION = 30000;
const arena = $('arena');
const SIZES = { big: 74, mid: 56, small: 40 };
let running = false, endAt = 0, hits = 0, clicks = 0, target = null, shownAt = 0, hitTimes = [], raf = 0, sizeKey = 'mid', expire = 0;
let best = store('aim.best.' + sizeKey) || 0;

function hud() {
  const left = Math.max(0, endAt - performance.now());
  $('hTime').textContent = (left / 1000).toFixed(1);
  $('hScore').textContent = hits;
  $('hAcc').textContent = clicks ? Math.round((hits / clicks) * 100) + '%' : '-';
}

function tick() {
  if (!running) return;
  hud();
  if (performance.now() >= endAt) { finish(); return; }
  raf = requestAnimationFrame(tick);
}

function spawn() {
  if (target) target.remove();
  clearTimeout(expire);
  const elapsed = (performance.now() - (endAt - DURATION)) / DURATION; // 0~1
  const base = SIZES[sizeKey];
  const size = Math.round(base * (1 - 0.35 * elapsed)); // 시간이 갈수록 작아짐
  const r = arena.getBoundingClientRect();
  const x = size / 2 + Math.random() * (r.width - size);
  const y = size / 2 + Math.random() * (r.height - size);
  target = el('div', 'tg');
  target.style.cssText = `width:${size}px;height:${size}px;left:${x}px;top:${y}px`;
  arena.appendChild(target);
  shownAt = performance.now();
  // 일정 시간 안에 못 맞히면 다음 표적(미스로 계산하지 않고 위치만 바꿈)
  expire = setTimeout(() => { if (running) spawn(); }, 1400);
}

arena.addEventListener('pointerdown', (e) => {
  if (!running) return;
  if (e.target.closest && e.target.closest('.ov')) return;
  e.preventDefault();
  clicks++;
  if (e.target === target) {
    hits++;
    hitTimes.push(performance.now() - shownAt);
    spawn();
  }
  hud();
});

function start() {
  sizeKey = (document.querySelector('input[name=size]:checked') || {}).value || 'mid';
  best = store('aim.best.' + sizeKey) || 0;
  hits = 0; clicks = 0; hitTimes = [];
  $('ov').hidden = true; $('result').hidden = true;
  running = true;
  endAt = performance.now() + DURATION;
  spawn();
  raf = requestAnimationFrame(tick);
}

function summary() {
  const acc = clicks ? Math.round((hits / clicks) * 100) : 0;
  return { acc, ms: Math.round(avg(hitTimes)) };
}

function finish() {
  running = false;
  cancelAnimationFrame(raf); clearTimeout(expire);
  if (target) { target.remove(); target = null; }
  hud();
  const { acc, ms } = summary();
  const isBest = hits > best;
  if (isBest) { best = hits; store('aim.best.' + sizeKey, best); }
  $('rHit').textContent = hits; $('rAcc').textContent = acc + '%'; $('rAvg').textContent = hits ? ms : '-'; $('rBest').textContent = best;
  let t;
  if (hits >= 45 && acc >= 85) t = '에임이 아주 날카로워요! 프로 연습생 수준의 집중력입니다.';
  else if (hits >= 32) t = '상당히 좋은 기록이에요. 정확도를 조금만 더 올리면 훨씬 안정적일 거예요.';
  else if (hits >= 20) t = '평균적인 기록입니다. 팔 전체로 큰 이동을 하고 손목으로 보정하는 연습을 해 보세요.';
  else t = '이제 막 몸이 풀리는 중이에요. 한두 번 더 하면 눈에 띄게 늘어요!';
  $('rText').textContent = `${hits}개 명중, 정확도 ${acc}%` + (hits ? `, 평균 ${ms}ms.` : '.') + ' ' + t + (isBest && hits > 0 ? ' 🎉 이 크기에서의 최고 기록!' : '');
  $('result').hidden = false;
  $('ov').hidden = false;
  $('start').textContent = '다시 시작';
}

$('start').addEventListener('click', start);
$('again').addEventListener('click', () => { window.scrollTo({ top: arena.offsetTop - 80, behavior: 'smooth' }); start(); });
$('copy').addEventListener('click', () => {
  const { acc, ms } = summary();
  copyText(`🎯 에임 트레이너 30초: ${hits}개 명중 / 정확도 ${acc}% / 평균 ${ms}ms - ${location.href}`).then(() => { $('copied').textContent = '복사했어요!'; }, () => { $('copied').textContent = '복사에 실패했어요.'; });
});
