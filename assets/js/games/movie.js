import { el } from './common.js';
import { MOVIES } from './daily-data.js';
import { todaysIndex, hintGame, normalize } from './daily-core.js';
import { decompose } from '../play/hangul.js';

const ini = (w) => [...w].map((c) => { const d = decompose(c); return d ? d[0] : c; }).join('');

export default function init(root) {
  const [title, alts, year, genre, who, plot] = MOVIES[todaysIndex('movie', MOVIES.length)];
  const ok = [title, ...alts].map(normalize);
  const display = alts.find((a) => /[가-힣]/.test(a) && a.includes(' ') && a.length >= title.length) || title; // 정답 공개용 표기
  hintGame(root, {
    game: 'movie', title: '영화 제목 맞추기', emoji: '🎬', tone: 'sky', question: '오늘의 영화는 무엇일까요?', maxTries: 6, startHints: 1,
    lead(box) { box.appendChild(el('div', 'dq-big', '🎬 ？？？')); box.appendChild(el('p', 'note', '힌트를 보고 오늘의 영화를 맞혀 보세요. 띄어쓰기는 상관없어요.')); },
    hints: [`${year} 개봉 · ${genre}`, who, `줄거리: ${plot}`, `제목 초성: ${ini(title.replace(/\s/g, '')).split('').join(' ')}`, `제목은 ${title.replace(/\s/g, '').length}글자 (공백 제외)`, `제목은 「${[...title][0]}」(으)로 시작해요`],
    isCorrect: (g) => ok.includes(normalize(g)), answerText: display, placeholder: '영화 제목 입력',
  });
}
