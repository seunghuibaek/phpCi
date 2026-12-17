import { $, el } from './util.js';
import { wrapLines, downloadCanvas } from './card.js';
import { stashShareImage } from './share-image.js';

// 짤 생성기: 글자·사진·이모지를 여러 개 얹고, 캔버스에서 끌어 옮기고, 글꼴·색·테두리·그림자·글자 배경·각도를 조절합니다.
// 위치는 캔버스 가로·세로에 대한 비율(0~1)로 저장해서 비율(1:1 → 9:16 등)을 바꿔도 배치가 유지됩니다.
const cv = $('cv');
let ctx = cv.getContext('2d');   // 저장할 때는 잠시 다른 캔버스로 바꿔 같은 그리기 코드를 씀
const W = 800;                 // 편집 기준 가로(논리 단위). 저장할 때 고른 크기로 늘려 다시 그림
const OUT_MIN = 200, OUT_MAX = 3000;
const EMOJI_FONT = '"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
const FONTS = [
  { k: 'basic', label: '고딕 (기본)', fam: "'Noto Sans KR','Malgun Gothic','Apple SD Gothic Neo',sans-serif" },
  { k: 'blackhan', label: '검은고딕', fam: "'Black Han Sans',sans-serif" },
  { k: 'dohyeon', label: '도현체', fam: "'Do Hyeon',sans-serif" },
  { k: 'jua', label: '주아체', fam: "'Jua',sans-serif" },
  { k: 'gowun', label: '고운돋움', fam: "'Gowun Dodum',sans-serif" },
  { k: 'pen', label: '손글씨 펜', fam: "'Nanum Pen Script',cursive", scale: 1.3 },
  { k: 'gaegu', label: '개구', fam: "'Gaegu',cursive", scale: 1.1 },
  { k: 'myeongjo', label: '나눔명조', fam: "'Nanum Myeongjo',serif" },
  { k: 'gungsuh', label: '궁서체', fam: "Gungsuh,'Nanum Myeongjo',serif" },
  { k: 'batang', label: '바탕체', fam: "Batang,'Nanum Myeongjo',serif" },
];
// 사이트에 있는 글꼴(views/play/meme.php 가 #mm-fonts 로 넘김: 서버 파일 글꼴 + 마루부리·페이퍼로지·고운바탕)
try {
  const extra = JSON.parse((document.getElementById('mm-fonts') || {}).textContent || '[]');
  extra.forEach((f) => { if (f && f.k && f.fam && !FONTS.some((x) => x.k === f.k)) FONTS.push({ k: f.k, label: f.label, fam: f.fam, scale: f.scale && f.scale !== 1 ? f.scale : undefined }); });
} catch (e) { /* 목록을 못 읽으면 기본 글꼴만 */ }
const FONT_BY = Object.fromEntries(FONTS.map((f) => [f.k, f]));
const BGS = [
  ['#FF9A9E', '#FAD0C4'], ['#A1C4FD', '#C2E9FB'], ['#84FAB0', '#8FD3F4'], ['#FDDB92', '#D1FDFF'],
  ['#E0C3FC', '#8EC5FC'], ['#FA709A', '#FEE140'], ['#667EEA', '#764BA2'], ['#232526', '#414345'],
];
const SAMPLES = [
  ['월요일 아침의 나', '이불 밖은 위험해'], ['야식 먹기 전의 나', '야식 먹은 후의 나'], ['계획: 오늘은 일찍 잔다', '현실: 새벽 3시'],
  ['다이어트는 내일부터', '내일도 내일부터'], ['월급 들어오기 전', '월급 들어온 지 3분 뒤'], ['친구: 한잔만 할래?', '나: 한잔만 (3차)'],
  ['퇴근 5분 전', '갑자기 들어온 업무'], ['분명 5분만 누웠는데', '벌써 저녁이야'],
];
const EMOJIS = ['😎', '😂', '🤣', '😭', '🥹', '😡', '🤔', '😴', '🥳', '🤯', '👍', '👏', '🙏', '💪', '🔥', '✨', '💖', '💀', '🍕', '🍺', '☕', '🐶', '🐱', '🐸'];
const MAX_ELEMENTS = 20;

let els = [], sel = null, nextId = 1;
const bg = { mode: 'grad', idx: 0, color: '#ffffff', img: null, zoom: 100, rot: 0, ox: 0, oy: 0 };

// ---------------------------------------------------------------- 요소 만들기
function addEl(o) {
  if (els.length >= MAX_ELEMENTS) { alert(`요소는 ${MAX_ELEMENTS}개까지 넣을 수 있어요.`); return null; }
  const e = Object.assign({ id: nextId++, x: 0.5, y: 0.5, rot: 0, hw: 0, hh: 0 }, o);
  els.push(e); sel = e.id; return e;
}
function newText(o) {
  return addEl(Object.assign({ type: 'text', text: '글자를 입력하세요', font: 'basic', size: 76, bold: true, color: '#ffffff',
    stroke: true, strokeColor: '#000000', shadow: false, bgOn: false, bgColor: '#000000', bgAlpha: 60 }, o));
}
const getSel = () => els.find((e) => e.id === sel) || null;

// ---------------------------------------------------------------- 그리기
function hexA(hex, a) {
  const n = parseInt(hex.slice(1), 16);
  return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
}

function drawBg(H) {
  if (bg.mode === 'solid') { ctx.fillStyle = bg.color; ctx.fillRect(0, 0, W, H); }
  else {
    const g = ctx.createLinearGradient(0, 0, W, H);
    g.addColorStop(0, BGS[bg.idx][0]); g.addColorStop(1, BGS[bg.idx][1]);
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
  }
  if (!bg.img) return;
  const s = Math.max(W / bg.img.width, H / bg.img.height) * (bg.zoom / 100);
  ctx.save();
  ctx.translate(W / 2 + bg.ox * W, H / 2 + bg.oy * H); ctx.rotate(bg.rot * Math.PI / 180);
  ctx.drawImage(bg.img, -bg.img.width * s / 2, -bg.img.height * s / 2, bg.img.width * s, bg.img.height * s);
  ctx.restore();
}

function drawText(e) {
  const f = FONT_BY[e.font] || FONTS[0];
  const size = e.size * (f.scale || 1);
  ctx.font = `${e.bold ? 700 : 400} ${size}px ${f.fam}`;
  ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
  const lines = [];
  String(e.text).split('\n').forEach((l) => { if (l.trim() === '') lines.push(''); else lines.push(...wrapLines(ctx, l.trim(), W - 60)); });
  const lh = size * 1.18, h = lines.length * lh;
  const w = Math.max(size * 0.5, ...lines.map((l) => ctx.measureText(l).width));
  const pad = e.bgOn ? size * 0.22 : 0;
  e.hw = w + pad * 2; e.hh = h + pad * 2;
  if (e.bgOn) { ctx.fillStyle = hexA(e.bgColor, e.bgAlpha / 100); ctx.fillRect(-e.hw / 2, -e.hh / 2, e.hw, e.hh); }
  lines.forEach((l, i) => {
    const y = -h / 2 + lh * (i + 0.5);
    ctx.lineJoin = 'round';
    if (e.shadow) { ctx.shadowColor = 'rgba(0,0,0,.65)'; ctx.shadowBlur = size / 8; ctx.shadowOffsetX = size / 18; ctx.shadowOffsetY = size / 18; }
    if (e.stroke) {
      ctx.lineWidth = Math.max(5, size / 7); ctx.strokeStyle = e.strokeColor; ctx.strokeText(l, 0, y);
      ctx.shadowColor = 'transparent';
    }
    ctx.fillStyle = e.color; ctx.fillText(l, 0, y);
    ctx.shadowColor = 'transparent';
  });
}

function drawEmoji(e) {
  ctx.font = `${e.size}px ${EMOJI_FONT}`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
  e.hw = Math.max(e.size, ctx.measureText(e.text).width); e.hh = e.size * 1.15;
  ctx.fillText(e.text, 0, 0);
}

function drawImg(e) {
  const w = W * e.size / 100, h = w * e.img.height / e.img.width;
  e.hw = w; e.hh = h;
  ctx.drawImage(e.img, -w / 2, -h / 2, w, h);
}

// ---------------------------------------------------------------- 크기·비율
const clampPx = (v, d) => { const n = Math.round(Number(v)); return Number.isFinite(n) && n > 0 ? Math.min(OUT_MAX, Math.max(OUT_MIN, n)) : d; };
const isCustom = () => $('ratio').value === 'custom';
/** 세로/가로 비율 (0.25 ~ 4) */
function ratio() {
  const r = isCustom() ? clampPx($('ch').value, 630) / clampPx($('cw').value, 1200) : Number($('ratio').value);
  return Math.min(4, Math.max(0.25, r || 1));
}
/** 저장할 그림 크기(px) */
function outSize() {
  const w = isCustom() ? clampPx($('cw').value, 1200) : clampPx($('outw').value, 1080);
  return { w, h: Math.round(w * ratio()) };
}
function syncSize() {
  $('custom-size').hidden = !isCustom();
  $('outw-row').hidden = isCustom();
  const o = outSize();
  $('outinfo').textContent = `저장될 크기: ${o.w} × ${o.h} px`;
}

function draw(showSel = true) {
  const H = Math.round(W * ratio());
  cv.width = W; cv.height = H;
  paint(H);
  const s = showSel ? getSel() : null;
  if (s) {
    ctx.save();
    ctx.translate(s.x * W, s.y * H); ctx.rotate(s.rot * Math.PI / 180);
    ctx.lineWidth = 3; ctx.setLineDash([10, 7]); ctx.strokeStyle = '#ffffff'; ctx.strokeRect(-s.hw / 2 - 4, -s.hh / 2 - 4, s.hw + 8, s.hh + 8);
    ctx.lineDashOffset = 8; ctx.strokeStyle = '#3b6cff'; ctx.strokeRect(-s.hw / 2 - 4, -s.hh / 2 - 4, s.hw + 8, s.hh + 8);
    ctx.restore();
  }
}

/** 고른 저장 크기의 새 캔버스에 처음부터 다시 그림 (늘려서 흐려지지 않게) */
function renderOut() {
  const o = outSize(), H = Math.round(W * ratio());
  const off = document.createElement('canvas');
  off.width = o.w; off.height = o.h;
  const keep = ctx;
  ctx = off.getContext('2d');
  ctx.imageSmoothingQuality = 'high';
  ctx.scale(o.w / W, o.h / H);
  try { paint(H); } finally { ctx = keep; }
  return off;
}

function paint(H) {
  drawBg(H);
  for (const e of els) {
    ctx.save();
    ctx.translate(e.x * W, e.y * H); ctx.rotate(e.rot * Math.PI / 180);
    if (e.type === 'text') drawText(e); else if (e.type === 'emoji') drawEmoji(e); else drawImg(e);
    ctx.restore();
  }
}

// ---------------------------------------------------------------- 패널 (선택한 요소 편집)
const P = {
  text: $('p-text'), font: $('p-font'), size: $('p-size'), bold: $('p-bold'), color: $('p-color'),
  stroke: $('p-stroke'), strokeColor: $('p-strokecolor'), shadow: $('p-shadow'),
  sizeNum: $('p-size-num'), bgOn: $('p-bg'), bgColor: $('p-bgcolor'), bgAlpha: $('p-bgalpha'), rot: $('p-rot'),
};
const SIZE_RANGE = { text: [10, 300], emoji: [40, 600], img: [5, 150] };

function label(e) {
  if (e.type === 'text') { const t = String(e.text).replace(/\s+/g, ' ').trim(); return '🔤 ' + (t ? (t.length > 10 ? t.slice(0, 10) + '…' : t) : '(빈 글자)'); }
  return e.type === 'emoji' ? e.text + ' 이모지' : '🖼️ 사진';
}

function renderList() {
  const box = $('elist'); box.textContent = '';
  els.forEach((e) => {
    const b = el('button', 'mm-chip' + (e.id === sel ? ' on' : ''), label(e)); b.type = 'button';
    b.addEventListener('click', () => { sel = e.id; renderList(); syncPanel(); draw(); });
    box.appendChild(b);
  });
  if (!els.length) box.appendChild(el('span', 'smut', '아직 요소가 없어요. 위 버튼으로 글자·사진·이모지를 추가해 보세요.'));
}

function syncPanel() {
  const e = getSel();
  $('props').hidden = !e;
  $('size-quick').hidden = !e; $('size-hint').hidden = !!e;   // 크기 조절은 미리보기 바로 아래에 있음
  if (!e) return;
  document.querySelectorAll('#props [data-for]').forEach((n) => { n.hidden = !n.dataset.for.split(' ').includes(e.type); });
  const [mn, mx] = SIZE_RANGE[e.type];
  P.size.min = mn; P.size.max = mx; P.size.value = e.size;
  P.sizeNum.min = mn; P.sizeNum.max = mx; P.sizeNum.value = e.size;
  P.rot.value = e.rot;
  if (e.type === 'text') {
    P.text.value = e.text; P.font.value = e.font; P.bold.checked = e.bold; P.color.value = e.color;
    P.stroke.checked = e.stroke; P.strokeColor.value = e.strokeColor; P.shadow.checked = e.shadow;
    P.bgOn.checked = e.bgOn; P.bgColor.value = e.bgColor; P.bgAlpha.value = e.bgAlpha;
  }
  $('p-size-label').textContent = e.type === 'img' ? '사진 크기 (%)' : e.type === 'text' ? '글자 크기' : '크기';
}

function bind(input, key, parse = (v) => v, onChange) {
  input.addEventListener('input', () => {
    const e = getSel(); if (!e) return;
    e[key] = parse(input.type === 'checkbox' ? input.checked : input.value);
    if (onChange) onChange(e);
    draw();
  });
}
bind(P.text, 'text', (v) => v, () => renderList());
bind(P.size, 'size', Number, () => { P.sizeNum.value = P.size.value; }); bind(P.rot, 'rot', Number);
// 숫자 칸: 입력 중에는 범위 안일 때만 반영하고, 칸을 벗어나면 범위로 맞춤
P.sizeNum.addEventListener('input', () => {
  const e = getSel(), n = Number(P.sizeNum.value); if (!e) return;
  const [mn, mx] = SIZE_RANGE[e.type];
  if (Number.isFinite(n) && n >= mn && n <= mx) { e.size = n; P.size.value = n; draw(); }
});
P.sizeNum.addEventListener('change', () => {
  const e = getSel(); if (!e) return;
  const [mn, mx] = SIZE_RANGE[e.type], n = Number(P.sizeNum.value);
  e.size = Number.isFinite(n) && P.sizeNum.value !== '' ? Math.min(mx, Math.max(mn, Math.round(n))) : e.size;
  P.sizeNum.value = e.size; P.size.value = e.size; draw();
});
bind(P.bold, 'bold'); bind(P.color, 'color'); bind(P.stroke, 'stroke'); bind(P.strokeColor, 'strokeColor');
bind(P.shadow, 'shadow'); bind(P.bgOn, 'bgOn'); bind(P.bgColor, 'bgColor'); bind(P.bgAlpha, 'bgAlpha', Number);
bind(P.font, 'font', (v) => v, (e) => ensureFont(e));

function ensureFont(e) {
  const f = FONT_BY[e.font];
  if (!f || e.font === 'basic' || !document.fonts || !document.fonts.load) return;
  document.fonts.load(`${e.bold ? 700 : 400} 40px ${f.fam}`, String(e.text) + '가나다라마바사').then(() => draw()).catch(() => {});
}

$('p-del').addEventListener('click', removeSel);
$('p-front').addEventListener('click', () => {
  const i = els.findIndex((e) => e.id === sel); if (i < 0) return;
  els.push(els.splice(i, 1)[0]); renderList(); draw();
});
$('p-dup').addEventListener('click', () => {
  const e = getSel(); if (!e) return;
  const copy = Object.assign({}, e, { x: Math.min(0.95, e.x + 0.05), y: Math.min(0.95, e.y + 0.05) });
  delete copy.id;
  if (addEl(copy)) { renderList(); syncPanel(); draw(); }
});
function removeSel() {
  els = els.filter((e) => e.id !== sel); sel = null; renderList(); syncPanel(); draw();
}
document.addEventListener('keydown', (ev) => {
  if ((ev.key === 'Delete' || ev.key === 'Backspace') && sel && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement && document.activeElement.tagName)) {
    ev.preventDefault(); removeSel();
  }
});

// ---------------------------------------------------------------- 요소 추가
FONTS.forEach((f) => { const o = el('option', '', f.label); o.value = f.k; P.font.appendChild(o); });
$('add-text').addEventListener('click', () => { if (newText({ y: 0.5 })) { renderList(); syncPanel(); draw(); P.text.focus(); P.text.select(); } });
EMOJIS.forEach((ch) => {
  const b = el('button', '', ch); b.type = 'button'; b.setAttribute('aria-label', ch + ' 추가');
  b.addEventListener('click', () => addEmoji(ch));
  $('emojis').appendChild(b);
});
function addEmoji(ch) { if (addEl({ type: 'emoji', text: ch, size: 260 })) { renderList(); syncPanel(); draw(); } }
$('emoji-add').addEventListener('click', () => {
  const v = $('emoji-in').value.trim();
  if (!v) return;
  addEmoji(Array.from(v).slice(0, 4).join('')); $('emoji-in').value = '';
});

function loadImage(file, done) {
  if (!file) return;
  if (!/^image\//.test(file.type)) { alert('이미지 파일만 올릴 수 있어요.'); return; }
  const url = URL.createObjectURL(file), im = new Image();
  im.onload = () => { URL.revokeObjectURL(url); done(im); };
  im.onerror = () => { URL.revokeObjectURL(url); alert('이미지를 열지 못했어요.'); };
  im.src = url;
}
$('add-photo').addEventListener('click', () => $('addfile').click());
$('addfile').addEventListener('change', (ev) => {
  loadImage(ev.target.files && ev.target.files[0], (im) => { if (addEl({ type: 'img', img: im, size: 50 })) { renderList(); syncPanel(); draw(); } });
  ev.target.value = '';
});

// ---------------------------------------------------------------- 배경
BGS.forEach((c, i) => {
  const b = el('button', i === 0 ? 'on' : ''); b.type = 'button';
  b.style.background = `linear-gradient(135deg, ${c[0]}, ${c[1]})`; b.setAttribute('aria-label', `배경 ${i + 1}`);
  b.addEventListener('click', () => { bg.mode = 'grad'; bg.idx = i; markBg(i); draw(); });
  $('bgs').appendChild(b);
});
function markBg(i) { document.querySelectorAll('#bgs button').forEach((x, j) => x.classList.toggle('on', j === i)); }
$('bgcolor').addEventListener('input', () => { bg.mode = 'solid'; bg.color = $('bgcolor').value; markBg(-1); draw(); });
$('file').addEventListener('change', (ev) => {
  loadImage(ev.target.files && ev.target.files[0], (im) => { bg.img = im; bg.zoom = 100; bg.rot = 0; bg.ox = 0; bg.oy = 0; syncBg(); draw(); });
});
$('bgclear').addEventListener('click', () => { bg.img = null; $('file').value = ''; syncBg(); draw(); });
$('bgzoom').addEventListener('input', () => { bg.zoom = Number($('bgzoom').value); draw(); });
$('bgrot').addEventListener('input', () => { bg.rot = Number($('bgrot').value); draw(); });
function syncBg() {
  $('bgphoto').hidden = !bg.img;
  $('bgzoom').value = bg.zoom; $('bgrot').value = bg.rot;
}

// ---------------------------------------------------------------- 캔버스에서 끌기
let drag = null;
function pt(ev) {
  const r = cv.getBoundingClientRect();
  return { x: (ev.clientX - r.left) * cv.width / r.width, y: (ev.clientY - r.top) * cv.height / r.height };
}
function hit(p) {
  const H = cv.height;
  for (let i = els.length - 1; i >= 0; i--) {
    const e = els[i], a = e.rot * Math.PI / 180, dx = p.x - e.x * W, dy = p.y - e.y * H;
    const lx = dx * Math.cos(a) + dy * Math.sin(a), ly = -dx * Math.sin(a) + dy * Math.cos(a);
    if (Math.abs(lx) <= e.hw / 2 + 6 && Math.abs(ly) <= e.hh / 2 + 6) return e;
  }
  return null;
}
cv.addEventListener('pointerdown', (ev) => {
  const p = pt(ev), e = hit(p);
  if (e) { sel = e.id; drag = { kind: 'el', e, dx: e.x * W - p.x, dy: e.y * cv.height - p.y }; }
  else if (bg.img) { sel = null; drag = { kind: 'bg', px: p.x, py: p.y, ox: bg.ox, oy: bg.oy }; }
  else sel = null;
  renderList(); syncPanel(); draw();
  if (drag) { cv.setPointerCapture(ev.pointerId); cv.classList.add('drag'); }
});
cv.addEventListener('pointermove', (ev) => {
  if (!drag) return;
  const p = pt(ev), H = cv.height;
  if (drag.kind === 'el') {
    drag.e.x = Math.min(1, Math.max(0, (p.x + drag.dx) / W));
    drag.e.y = Math.min(1, Math.max(0, (p.y + drag.dy) / H));
  } else {
    bg.ox = drag.ox + (p.x - drag.px) / W; bg.oy = drag.oy + (p.y - drag.py) / H;
  }
  draw();
});
const endDrag = () => { drag = null; cv.classList.remove('drag'); };
cv.addEventListener('pointerup', endDrag);
cv.addEventListener('pointercancel', endDrag);

// ---------------------------------------------------------------- 기타
$('ratio').addEventListener('input', () => { syncSize(); draw(); });
$('outw').addEventListener('input', () => { syncSize(); });
['cw', 'ch'].forEach((id) => {
  $(id).addEventListener('input', () => { syncSize(); draw(); });
  $(id).addEventListener('change', () => { $(id).value = clampPx($(id).value, id === 'cw' ? 1200 : 630); syncSize(); draw(); });
});
$('sample').addEventListener('click', () => {
  const s = SAMPLES[Math.floor(Math.random() * SAMPLES.length)], texts = els.filter((e) => e.type === 'text');
  if (texts[0]) texts[0].text = s[0]; else newText({ text: s[0], y: 0.12 });
  if (texts[1]) texts[1].text = s[1]; else newText({ text: s[1], y: 0.88 });
  renderList(); syncPanel(); draw();
});
// 놀이터 게시판에 공유: 저장할 크기로 그린 그림을 이 탭에 잠깐 넣어 두고 글쓰기 화면으로 (에디터가 본문 맨 위에 올림)
if ($('share')) $('share').addEventListener('click', () => { stashShareImage(renderOut(), 'test:meme'); });
$('save').addEventListener('click', () => {
  const o = outSize();
  downloadCanvas(renderOut(), `meme-${o.w}x${o.h}.png`);
});

// 처음 화면: 위·아래 글자와 가운데 이모지 (예전 짤 생성기와 같은 구성)
newText({ text: '오늘의 나는', y: 0.11 });
newText({ text: '월요일이 두렵지 않은 사람', y: 0.89 });
addEl({ type: 'emoji', text: '😎', size: 300 });
sel = null;
renderList(); syncPanel(); syncBg(); syncSize(); draw();
if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => draw());
