// 데일리 퀴즈 공통: 오늘의 문제 선택(한국 시간 자정 기준), 진행 저장, 공유, 다음 문제까지 카운트다운
import { el, store, seededRng, hashSeed, copyText, kstToday, dayNumber, msToMidnightKst, button, clear, confetti } from './common.js';
import { reportDaily } from '../play/util.js';
import { stashShareImage } from '../play/share-image.js';
import { drawDailyCard } from './daily-card.js';

/** 게임별 고정된 순서로 섞은 뒤 날짜 번호로 선택 → 문제 은행 한 바퀴 돌 때까지 중복 없음 */
export function todaysIndex(game, n) {
  const rng = seededRng(hashSeed('daily:' + game));
  const order = Array.from({ length: n }, (_, i) => i);
  for (let i = n - 1; i > 0; i--) { const j = Math.floor(rng() * (i + 1)); [order[i], order[j]] = [order[j], order[i]]; }
  return order[dayNumber() % n];
}
export const puzzleNo = () => dayNumber() - 20000; // 표시용 회차 번호

const stateKey = (game) => `daily.${game}.${kstToday()}`;
// 오늘 문제를 끝내면(맞히거나 기회를 다 쓰면) 데일리 체크리스트에 보고 (로그인 회원만, 하루 한 번). 로그인 전에 끝낸 문제는 다음에 열 때 보고
export const loadState = (game) => { const s = store(stateKey(game)) || { guesses: [], done: false, win: false }; if (s.done) reportDaily('quiz', game); return s; };
export const saveState = (game, s) => { store(stateKey(game), s); if (s.done) reportDaily('quiz', game); };

export const normalize = (s) => String(s).toLowerCase().replace(/[\s\-_.,!?'":;·ㆍ()[\]]/g, '');

const DAILY_ALL = [['choseong', '초성 퀴즈', '🔤'], ['idiom', '사자성어', '📜'], ['movie', '영화 제목', '🎬'], ['song', '노래 제목', '🎵'], ['wordle', '워들', '🟩']];

/** 결과·공유·카운트다운 영역 */
export function resultBox(root, { game, title, emoji, build, card, shareLine, tone }) {
  const box = el('div', 'dq');
  const render = (s, answerText) => {
    clear(box);
    const msg = el('div', 'gx-msg ' + (s.win ? 'win' : 'lose'), s.win ? `🎉 정답! ${s.guesses.length}번째 시도에 맞혔어요.` : `아쉬워요! 정답은 「${answerText}」였어요.`);
    const share = `${emoji} ${title} #${puzzleNo()} (${kstToday()})\n${build(s)}\n${location.origin}${location.pathname}`;
    const pre = el('div', 'dq-share', share);
    const row = el('div', 'gx-btns'); const note = el('span', 'msg ok');
    // 결과 카드 이미지 (정답 없이 색 칸·표시만). card 가 없으면 만들지 않음
    const makeCard = () => {
      if (!card) return null;
      const c = card(s);
      const url = location.origin.replace(/^https?:\/\//, '') + location.pathname;
      return drawDailyCard(document.createElement('canvas'), { emoji, title, no: puzzleNo(), date: kstToday(), win: s.win, tone,
        headline: s.win ? `${s.guesses.length}번 만에 성공!` : '아쉽게 실패했어요', site: document.title.split('|').pop().trim() || location.host, url, ...c });
    };
    button(row, '결과 복사', () => copyText(share).then(() => { note.textContent = '복사했어요!'; }, () => { note.textContent = '복사에 실패했어요.'; }), 'btn');
    if (card) button(row, '🖼 이미지 저장', () => {
      const cv = makeCard(); if (!cv) return;
      cv.toBlob((b) => { if (!b) return; const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = `${game}-${kstToday()}.png`; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 2000); }, 'image/png');
    }, 'btn ghost');
    // 놀이터 게시판에 인증 (정답 없는 결과 칸만 미리 채움). 게시판이 꺼져 있으면 #game 에 주소가 없어 버튼을 그리지 않음
    const gEl = document.getElementById('game');
    const cw = gEl && gEl.dataset.communityWrite;
    if (cw) {
      const qs = new URLSearchParams({ share: 'daily:' + game, n: s.win ? 'w' + s.guesses.length : 'x', d: `${emoji} ${title} #${puzzleNo()} (${kstToday()})\n${shareLine ? shareLine(s) : build(s)}` });
      const u = new URL(cw + '?' + qs.toString(), location.origin);
      const a = el('a', 'btn ghost', '💬 놀이터에 인증하기');
      a.href = gEl.dataset.member === '1' ? u.href : (gEl.dataset.loginUrl || '/login') + '?next=' + encodeURIComponent(u.pathname + u.search);
      // 이미지를 만들어 이 탭에 잠깐 넣어 둠 → 글쓰기 에디터가 본문 맨 위에 사진으로 올림
      a.addEventListener('click', () => { try { const cv = makeCard(); if (cv) stashShareImage(cv, 'daily:' + game); } catch (e) { /* 글만 공유 */ } });
      row.appendChild(a);
    }
    const cd = el('div', 'dq-count');
    const tick = () => { const ms = msToMidnightKst(), h = Math.floor(ms / 3600000), m = Math.floor(ms / 60000) % 60, sc = Math.floor(ms / 1000) % 60; cd.textContent = `다음 문제까지 ${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(sc).padStart(2, '0')}`; };
    tick(); setInterval(tick, 1000);
    box.append(msg, pre, row, note, cd);
    // 오늘 아직 안 푼 다른 데일리 퀴즈로 이어 주기 (이 브라우저에 저장된 진행 기록 기준)
    const left = DAILY_ALL.filter((q) => q[0] !== game && !(store(`daily.${q[0]}.${kstToday()}`) || {}).done);
    const more = el('div', 'dq-more');
    if (left.length) {
      more.appendChild(el('b', '', `오늘 남은 퀴즈 ${left.length}개`));
      left.forEach((q) => { const a = el('a', 'btn ghost sm', `${q[2]} ${q[1]}`); a.href = `/daily/${q[0]}`; more.appendChild(a); });
    } else more.appendChild(el('b', '', '🎉 오늘의 데일리 퀴즈를 모두 풀었어요! 내일 새 문제로 만나요.'));
    box.appendChild(more);
  };
  root.appendChild(box);
  return render;
}

/**
 * 힌트 공개형 게임 (초성·영화·노래)
 * cfg: { game, title, emoji, maxTries, lead(el) , hints: string[], startHints, isCorrect(guess), answerText, placeholder }
 */
export function hintGame(root, cfg) {
  const st = loadState(cfg.game);
  const wrap = el('div', 'dq'); root.appendChild(wrap);
  const clue = el('div', 'dq-clue'); cfg.lead(clue); wrap.appendChild(clue);
  const hintsBox = el('div', 'dq-hints'), guessBox = el('div', 'dq-guess'), form = el('form', 'dq-in');
  const tries = el('div', 'dq-count');
  const inp = el('input', 'in'); inp.type = 'text'; inp.placeholder = cfg.placeholder || '정답 입력'; inp.autocomplete = 'off'; inp.autocapitalize = 'off'; inp.spellcheck = false;
  const go = el('button', 'btn', '확인'); go.type = 'submit'; form.append(inp, go);
  wrap.append(hintsBox, guessBox, tries, form);
  const showResult = resultBox(root, { game: cfg.game, title: cfg.title, emoji: cfg.emoji, tone: cfg.tone, card: (s) => ({ marks: s.guesses.map((g, i) => s.win && i === s.guesses.length - 1), total: cfg.maxTries, big: cfg.big, question: cfg.question }), build: (s) => s.guesses.map((g, i) => (s.win && i === s.guesses.length - 1 ? '✅' : '❌')).join('') + (s.win ? '' : '') + ` ${s.win ? s.guesses.length : 'X'}/${cfg.maxTries}` });

  function draw() {
    const vis = Math.min(cfg.hints.length, cfg.startHints + st.guesses.length);
    clear(hintsBox);
    cfg.hints.forEach((h, i) => hintsBox.appendChild(el('div', 'dq-hint' + (i < vis ? '' : ' lock'), i < vis ? `💡 ${h}` : `🔒 힌트 ${i + 1} — ${i - vis + 1}번 더 틀리면 공개`)));
    clear(guessBox); st.guesses.forEach((g, i) => guessBox.appendChild(el('div', 'dq-g', `${st.win && i === st.guesses.length - 1 ? '✅' : '❌'} ${g}`)));
    tries.textContent = `남은 기회 ${cfg.maxTries - st.guesses.length}번`;
    if (st.done) { form.hidden = true; tries.hidden = true; showResult(st, cfg.answerText); }
  }
  form.addEventListener('submit', (e) => {
    e.preventDefault(); if (st.done) return;
    const g = inp.value.trim(); if (!g) return;
    inp.value = '';
    if (cfg.isCorrect(g)) { st.guesses.push(g); st.done = true; st.win = true; } else { st.guesses.push(g); if (st.guesses.length >= cfg.maxTries) { st.done = true; st.win = false; } }
    saveState(cfg.game, st); if (st.win) confetti(guessBox);
    // 마지막 오답 표시는 ❌ 로
    draw();
  });
  draw();
}
