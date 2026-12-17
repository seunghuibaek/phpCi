import { $, el, copyText } from './util.js';
import * as ANIMAL from './quiz-animal.js';
import * as MBTI from './quiz-mbti.js';
import * as RPG from './quiz-rpg.js';
import { drawResultCard, downloadCanvas } from './card.js';
import { stashShareImage } from './share-image.js';
import { renderShare } from '../share.js';

const root = $('quiz');
const test = root.dataset.test;
const M = test === 'animal' ? ANIMAL : (test === 'mbti' ? MBTI : null);   // 4축 16유형 테스트(동물·MBTI)는 같은 화면을 씀
const QS = M ? M.QUESTIONS : RPG.QUESTIONS;
const nm = (t) => t.name || t.animal;
// 내 결과 주소: 친구 링크(?r=친구결과)로 들어왔어도 내 결과 코드로 바꿔서 공유·복사
const resultUrl = (code) => location.origin + location.pathname + '?r=' + encodeURIComponent(code);
// 친구 결과로 들어왔을 때(?r=친구결과[&n=보낸 사람]): 서버가 확인한 값만 data-friend / data-from 으로 받음
const FRIEND = root.dataset.friend || '';
const FROM = root.dataset.from || '';
const NICK_KEY = 'play.quiz.nick';
// 비교 문구의 호칭: 이름이 있으면 '민지님'(받침 → 은·과), 없으면 '친구'(받침 없음 → 는·와)
const WHO = FROM ? FROM + '님' : '친구';
const WHO_TOPIC = WHO + (FROM ? '은' : '는');
const WHO_WITH = WHO + (FROM ? '과' : '와');
let idx = 0, answers = [];

const intro = $('intro'), play = $('play'), res = $('res');

function show(which) { intro.hidden = which !== 'intro'; play.hidden = which !== 'play'; res.hidden = which !== 'res'; window.scrollTo({ top: root.offsetTop - 80, behavior: 'smooth' }); }

function renderQ() {
  const q = QS[idx];
  $('qNo').textContent = `${idx + 1} / ${QS.length}`;
  $('qBar').style.width = (idx / QS.length * 100) + '%';
  $('qText').textContent = q.q;
  const box = $('qOpts'); box.replaceChildren();
  const opts = M ? [q.a, q.b] : q.o;
  opts.forEach(([text, val]) => {
    const b = el('button', 'qz-opt', text); b.type = 'button';
    b.addEventListener('click', () => { answers.push(val); next(); });
    box.appendChild(b);
  });
  box.firstChild.focus({ preventScroll: true });
}
function next() {
  idx++;
  if (idx >= QS.length) { $('qBar').style.width = '100%'; showResult(); } else renderQ();
}
function start() { idx = 0; answers = []; show('play'); renderQ(); }

function section(parent, title, text) {
  const c = el('div', 'card qz-sec'); c.appendChild(el('h3', '', title));
  if (Array.isArray(text)) { const ul = el('ul', 'dl'); text.forEach((t) => ul.appendChild(el('li', '', t))); c.appendChild(ul); } else c.appendChild(el('p', '', text));
  parent.appendChild(c); return c;
}
function head(emoji, title, code, summary, colors) {
  const h = el('div', 'qz-res-head');
  h.style.background = `linear-gradient(135deg, ${colors[0]}, ${colors[1]})`;
  h.appendChild(el('div', 'em', emoji));
  if (code) h.appendChild(el('div', 'code', code));
  h.appendChild(el('h2', '', title));
  h.appendChild(el('p', '', summary));
  return h;
}

// 결과 공유: ① 카카오톡·SNS 로 결과 주소(/test/{slug}?r={code}) 보내기 — 받은 사람에게는 결과별 미리보기 이미지와 "친구의 결과"가 보임
//           ② 놀이터 게시판 글쓰기(미리 채움). 게시판이 꺼져 있으면 data-share-url 이 없어 ②는 그려지지 않음
function shareBlock(parent, slug, code, name, summary, canvas) {
  const shareUrl = resultUrl(code);
  const sns = el('div', 'qz-sec');
  renderShare(sns, { url: shareUrl, title: `나는 ${slug === 'mbti' ? code + ' ' + name : slug === 'animal' ? name + ' 유형' : name}!`, text: summary, label: '📣 내 결과 친구에게 공유하기' });
  parent.appendChild(sns);
  const base = root.dataset.shareUrl;
  if (!base) return;
  const qs = new URLSearchParams({ share: `test:${slug}:${code}`, n: String(name).slice(0, 40), d: String(summary || '').slice(0, 100) });
  const path = base + '?' + qs.toString();
  const wrap = el('div', 'card qz-sec');
  wrap.appendChild(el('h3', '', '💬 결과를 놀이터 게시판에 공유'));
  wrap.appendChild(el('p', 'note', '글쓰기 화면에 결과와 위의 결과 카드 이미지가 미리 채워져요. 올리기 전에 내용을 확인하고 고칠 수 있어요. 글쓰기는 로그인한 회원만 할 수 있어요.'));
  const a = el('a', 'btn', '게시판에 공유하기'); a.href = path;
  // 결과 카드 이미지를 이 탭에 잠깐 넣어 둠 → 글쓰기 에디터가 본문 맨 위에 사진으로 올림
  a.addEventListener('click', () => { if (canvas) stashShareImage(canvas, `test:${slug}:${code}`); });
  if (root.dataset.member !== '1') a.href = (root.dataset.loginUrl || '/login') + '?next=' + encodeURIComponent(new URL(path, location.origin).pathname + new URL(path, location.origin).search);
  const row = el('div', 'row'); row.style.justifyContent = 'center'; row.appendChild(a);
  wrap.appendChild(row);
  parent.appendChild(wrap);
}

// ⚔️ 친구에게 도전장: 내 결과 주소에 내 이름(&n=)을 붙여 보냄 → 받은 친구가 테스트를 끝내면 둘의 궁합(compareBlock)이 보임
function challengeBlock(parent, code, label) {
  const wrap = el('div', 'card qz-sec qz-challenge');
  wrap.appendChild(el('h3', '', FRIEND ? '⚔️ 나도 도전장 보내기' : '⚔️ 친구에게 도전장 보내기'));
  wrap.appendChild(el('p', 'note', '친구가 이 링크로 테스트를 끝내면 두 사람의 궁합과 닮은 점·다른 점을 알려 줘요. 이름은 선택이에요.'));
  const inp = el('input', 'in'); inp.type = 'text'; inp.maxLength = 12; inp.placeholder = '내 이름 또는 별명 (예: 민지)'; inp.setAttribute('aria-label', '도전장에 표시할 내 이름');
  try { inp.value = localStorage.getItem(NICK_KEY) || ''; } catch (e) { /* noop */ }
  const bar = el('div', 'qz-sec');
  const draw = () => {
    const nick = inp.value.replace(/[^\p{L}\p{N} ._-]/gu, '').trim().slice(0, 12);
    try { localStorage.setItem(NICK_KEY, nick); } catch (e) { /* noop */ }
    const url = resultUrl(code) + (nick ? '&n=' + encodeURIComponent(nick) : '');
    renderShare(bar, { url, title: `⚔️ ${nick || '친구'}의 도전장: 나는 ${label}! 너는 뭐가 나올까?`, text: '테스트하고 우리 궁합 확인해 봐!', label: '도전장 보내기' });
  };
  let t = 0;
  inp.addEventListener('input', () => { clearTimeout(t); t = setTimeout(draw, 250); });
  wrap.append(inp, bar);
  parent.appendChild(wrap);
  draw();
}

// 🆚 친구 결과와 비교 (4축 16유형: 같은 축 수·잘 맞는/조율 유형, RPG: 같은 직업·최고의 동료)
function verdictBox(score, title, lines, friendLine, meLine) {
  const c = el('div', 'card qz-sec qz-vs');
  c.appendChild(el('h3', '', `🆚 ${WHO_WITH} 나의 궁합`));
  const pair = el('div', 'qz-vs-pair');
  pair.append(el('div', 'qz-vs-p', friendLine), el('b', 'qz-vs-x', 'VS'), el('div', 'qz-vs-p', meLine));
  const sc = el('div', 'qz-vs-score'); sc.append(el('b', '', String(score)), el('span', '', '점'));
  c.append(pair, sc, el('p', 'qz-vs-title', title));
  if (lines.length) { const ul = el('ul', 'dl'); lines.forEach((l) => ul.appendChild(el('li', '', l))); c.appendChild(ul); }
  c.appendChild(el('p', 'note', '재미로 보는 궁합이에요. 결과는 그날 기분에 따라 달라질 수 있어요.'));
  return c;
}
function compareM(fc, mc, t) {
  const f = M.TYPES[fc];
  if (!f) return null;
  let same = 0; const lines = [];
  M.AXES.forEach(([a, b, na, nb], i) => {
    const nameOf = (x) => (x === a ? na : nb);
    if (fc[i] === mc[i]) { same++; lines.push(`${na}·${nb}: 둘 다 ${nameOf(mc[i])}(${mc[i]}) 성향이라 이 부분은 말하지 않아도 통해요.`); }
    else lines.push(`${na}·${nb}: ${WHO_TOPIC} ${nameOf(fc[i])}(${fc[i]}), 나는 ${nameOf(mc[i])}(${mc[i]}) — 서로 다른 시각을 빌려줄 수 있어요.`);
  });
  const base = [55, 66, 76, 86, 93][same];
  const titles = ['🌗 정반대라서 더 끌리는 사이', '🧩 서로의 빈칸을 채워 주는 사이', '⚖️ 닮은 듯 다른 균형 잡힌 사이', '🤝 척하면 척, 잘 통하는 사이', '🪞 거울을 보는 듯한 같은 유형!'];
  let score = base, title = titles[same];
  if (fc === t.fit) { score = 97; title = '💞 최고의 궁합! 서로 잘 맞는 유형이에요'; }
  else if (fc === t.clash) { score = Math.min(score, 58); title = '🌧️ 속도가 달라 조율이 필요한 사이 — 그래서 배울 게 많아요'; }
  return verdictBox(score, title, lines, `${f.emoji} ${WHO}: ${test === 'mbti' ? fc + ' ' : ''}${nm(f)}`, `${t.emoji} 나: ${test === 'mbti' ? mc + ' ' : ''}${nm(t)}`);
}
function compareRpg(fk, mk) {
  const f = RPG.JOBS[fk], me = RPG.JOBS[mk];
  if (!f) return null;
  let score = 72, title = `⚔️ ${f.name}·${me.name} 파티 — 역할을 나눠 맡는 든든한 동료`;
  if (fk === mk) { score = 82; title = `🪞 ${me.name} 둘! 서로의 전투 방식을 누구보다 잘 아는 사이`; }
  if (me.partner === fk || f.partner === mk) { score = 96; title = '💞 최고의 파티 동료! 서로의 약점을 장점으로 바꿔 줘요'; }
  const lines = [`${f.emoji} ${f.name}: ${f.summary}`, `${me.emoji} ${me.name}: ${me.summary}`];
  return verdictBox(score, title, lines, `${f.emoji} ${WHO}: ${f.name}`, `${me.emoji} 나: ${me.name}`);
}

function cardBlock(parent, o, fname) {
  const wrap = el('div', 'card qz-sec');
  wrap.appendChild(el('h3', '', '결과 카드 이미지'));
  const cv = el('canvas', 'qz-card-cv');
  wrap.appendChild(cv);
  const row = el('div', 'row'); row.style.cssText = 'justify-content:center;margin-top:12px';
  const dl = el('button', 'btn', '이미지로 저장'); dl.type = 'button';
  const cp = el('button', 'btn ghost', '결과 링크 복사'); cp.type = 'button';
  const msg = el('p', 'msg ok'); msg.style.textAlign = 'center';
  dl.addEventListener('click', () => downloadCanvas(cv, fname));
  cp.addEventListener('click', () => copyText(`${o.title} - ${o.url || location.href}`).then(() => { msg.textContent = '복사했어요!'; }, () => { msg.textContent = '복사에 실패했어요.'; }));
  row.append(dl, cp); wrap.append(row, msg);
  parent.appendChild(wrap);
  const draw = () => drawResultCard(cv, o);
  draw();
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(draw);
  return cv;
}

function showResult() {
  const box = $('resBody'); box.replaceChildren();
  if (M) {
    const r = M.resultFor(answers), t = r.type;
    box.appendChild(head(t.emoji, `나는 ${nm(t)} 유형!`, r.code, t.title, t.colors));
    const tags = el('div', 'qz-tags'); t.strengths.forEach((s) => tags.appendChild(el('span', 'pill', '#' + s))); box.lastChild.appendChild(tags);
    if (FRIEND) { const vs = compareM(FRIEND, r.code, t); if (vs) box.appendChild(vs); }
    const ax = el('div', 'card qz-sec'); ax.appendChild(el('h3', '', '나의 성향 비율'));
    const axBox = el('div', 'qz-axis');
    M.AXES.forEach(([a, b, na, nb]) => {
      const tot = r.score[a] + r.score[b], pa = r.score[a] / tot * 100;
      const row = el('div', 'ax'); row.appendChild(el('b', '', a));
      const bar = el('div', 'ab'), fill = el('i'); fill.style.width = pa + '%'; bar.appendChild(fill); row.appendChild(bar);
      row.appendChild(el('b', '', b)); axBox.appendChild(row);
      const cap = el('div', 'note'); cap.style.cssText = 'margin:-4px 0 4px;text-align:center'; cap.textContent = `${na} ${r.score[a]} : ${r.score[b]} ${nb}`; axBox.appendChild(cap);
    });
    ax.appendChild(axBox); box.appendChild(ax);
    section(box, `🧭 ${nm(t)} 유형은 이런 사람이에요`, t.body);
    section(box, '💘 연애 스타일', t.love);
    section(box, '💼 일하는 방식', t.work);
    const sw = el('div', 'qz-fit qz-sec');
    const c1 = el('div', 'card'); c1.appendChild(el('h3', '', '👍 강점')); const u1 = el('ul', 'dl'); t.strengths.forEach((s) => u1.appendChild(el('li', '', s))); c1.appendChild(u1);
    const c2 = el('div', 'card'); c2.appendChild(el('h3', '', '⚠️ 보완할 점')); const u2 = el('ul', 'dl'); t.weaknesses.forEach((s) => u2.appendChild(el('li', '', s))); c2.appendChild(u2);
    sw.append(c1, c2); box.appendChild(sw);
    const f = M.TYPES[t.fit], c = M.TYPES[t.clash];
    const fit = el('div', 'qz-fit qz-sec');
    const f1 = el('div', 'card'); f1.appendChild(el('h3', '', `💞 잘 맞는 유형: ${f.emoji} ${nm(f)} (${t.fit})`)); f1.appendChild(el('p', '', `${f.summary}. 서로 다른 장점이 부족한 부분을 채워 주는 조합이에요.`));
    const f2 = el('div', 'card'); f2.appendChild(el('h3', '', `🌧️ 조율이 필요한 유형: ${c.emoji} ${nm(c)} (${t.clash})`)); f2.appendChild(el('p', '', `${c.summary}. 속도와 방식이 달라 오해가 생기기 쉬우니 먼저 이유를 물어보면 좋아요.`));
    fit.append(f1, f2); box.appendChild(fit);
    section(box, '🌱 오늘의 한마디', t.advice);
    const cardCv = cardBlock(box, { emoji: t.emoji, kicker: test === 'mbti' ? 'MBTI 스타일 성향 검사' : '나의 동물 성향 테스트', code: r.code, title: test === 'mbti' ? nm(t) : `${nm(t)} 유형`, summary: t.summary, tags: t.strengths.slice(0, 3).map((s) => '#' + (test === 'mbti' ? s.split(' ').pop() : s.split(' ')[0])), colors: t.colors, footer: SITE, url: resultUrl(r.code) }, `${test}-${r.code}.png`);
    challengeBlock(box, r.code, test === 'mbti' ? `${r.code} ${nm(t)}` : `${nm(t)} 유형`);
    shareBlock(box, test, r.code, nm(t), t.summary, cardCv);
    const all = el('div', 'card qz-sec'); all.appendChild(el('h3', '', '16가지 유형 한눈에 보기'));
    const g = el('div', 'qz-all');
    Object.entries(M.TYPES).forEach(([k, v]) => { const d = el('div'); d.appendChild(el('b', '', `${v.emoji} ${nm(v)}`)); d.append(k + (k === r.code ? ' · 나' : '')); if (k === r.code) d.style.borderColor = 'var(--acc)'; g.appendChild(d); });
    all.appendChild(g); box.appendChild(all);
  } else {
    const r = RPG.resultFor(answers), j = r.job, p = RPG.JOBS[j.partner];
    box.appendChild(head(j.emoji, `나는 ${j.name}!`, '', j.title, j.colors));
    if (FRIEND) { const vs = compareRpg(FRIEND, r.key); if (vs) box.appendChild(vs); }
    section(box, `🧭 ${j.name} 유형은 이런 사람이에요`, j.body);
    section(box, '🛡️ 파티에서의 역할', j.role);
    const sw = el('div', 'qz-fit qz-sec');
    const c1 = el('div', 'card'); c1.appendChild(el('h3', '', '👍 강점')); const u1 = el('ul', 'dl'); j.strengths.forEach((s) => u1.appendChild(el('li', '', s))); c1.appendChild(u1);
    const c2 = el('div', 'card'); c2.appendChild(el('h3', '', '⚠️ 보완할 점')); const u2 = el('ul', 'dl'); j.weaknesses.forEach((s) => u2.appendChild(el('li', '', s))); c2.appendChild(u2);
    sw.append(c1, c2); box.appendChild(sw);
    section(box, `💞 최고의 파티 동료: ${p.emoji} ${p.name}`, `${p.summary}. ${j.name}의 부족한 부분을 가장 잘 채워 주는 직업이에요. 함께하면 서로의 약점이 장점으로 바뀝니다.`);
    section(box, '🌱 오늘의 한마디', j.advice);
    const sc = el('div', 'card qz-sec'); sc.appendChild(el('h3', '', '직업별 점수'));
    const bars = el('div', 'qz-axis');
    Object.entries(RPG.JOBS).forEach(([k, v]) => {
      const row = el('div', 'ax'); row.style.gridTemplateColumns = '4.2rem 1fr 1.6rem';
      row.appendChild(el('span', '', `${v.emoji} ${v.name}`));
      const bar = el('div', 'ab'), fill = el('i'); fill.style.width = (r.score[k] / QS.length * 100 * 2) + '%'; bar.appendChild(fill); row.appendChild(bar);
      row.appendChild(el('b', '', String(r.score[k]))); bars.appendChild(row);
    });
    sc.appendChild(bars); box.appendChild(sc);
    const cardCv = cardBlock(box, { emoji: j.emoji, kicker: '나의 RPG 직업 테스트', code: '', title: `나는 ${j.name}`, summary: j.summary, tags: j.strengths.slice(0, 3).map((s) => '#' + s.split(' ')[0]), colors: j.colors, footer: SITE, url: resultUrl(r.key) }, `rpg-${r.key}.png`);
    challengeBlock(box, r.key, j.name);
    shareBlock(box, 'rpg', r.key, j.name, j.summary, cardCv);
  }
  show('res');
}

$('startBtn').addEventListener('click', start);
$('retry').addEventListener('click', () => { show('intro'); });
