import { el } from './common.js';
import { CHOSEONG } from './daily-data.js';
import { todaysIndex, hintGame, normalize } from './daily-core.js';
import { decompose } from '../play/hangul.js';

export const initials = (w) => [...w].map((c) => { const d = decompose(c); return d ? d[0] : c; }).join('');

export default function init(root) {
  const [answer, cat, desc] = CHOSEONG[todaysIndex('choseong', CHOSEONG.length)];
  const chars = [...answer];
  const batchim = chars.filter((c) => { const d = decompose(c); return d && d[2]; }).length;
  hintGame(root, {
    game: 'choseong', title: '초성 퀴즈', emoji: '🔤', tone: 'butter', big: initials(answer).split('').join(' '), maxTries: 5, startHints: 0,
    lead(box) { box.appendChild(el('div', 'dq-big', initials(answer).split('').join(' '))); box.appendChild(el('p', 'note', `분야: ${cat} · ${chars.length}글자`)); },
    hints: [desc, `첫 글자는 「${chars[0]}」`, `마지막 글자는 「${chars[chars.length - 1]}」`, `받침이 있는 글자는 ${batchim}개`],
    isCorrect: (g) => normalize(g) === normalize(answer), answerText: answer, placeholder: `${chars.length}글자 정답 입력`,
  });
}
