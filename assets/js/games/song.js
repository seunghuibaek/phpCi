import { el } from './common.js';
import { SONGS } from './daily-data.js';
import { todaysIndex, hintGame, normalize } from './daily-core.js';
import { decompose } from '../play/hangul.js';

const ini = (w) => [...w].map((c) => { const d = decompose(c); return d ? d[0] : c.toUpperCase(); }).join('');

export default function init(root) {
  const [title, alts, artist, year, desc] = SONGS[todaysIndex('song', SONGS.length)];
  const ok = [title, ...alts].map(normalize);
  const plain = title.replace(/\s/g, '');
  hintGame(root, {
    game: 'song', title: '노래 제목 맞추기', emoji: '🎵', tone: 'lav', question: '오늘의 노래는 무엇일까요?', maxTries: 6, startHints: 1,
    lead(box) { box.appendChild(el('div', 'dq-big', '🎵 ？？？')); box.appendChild(el('p', 'note', '힌트를 보고 오늘의 노래를 맞혀 보세요. 한글·영어 표기 모두 인정돼요.')); },
    hints: [`발매 연도: ${year}`, `분위기: ${desc}`, `가수 이름은 ${[...artist.replace(/\s/g, '')].length}글자, 초성은 ${ini(artist.replace(/\s/g, '')).split('').join(' ')}`, `가수: ${artist}`, `제목은 ${plain.length}글자 (공백 제외)`, `제목은 「${[...title][0]}」(으)로 시작해요`],
    isCorrect: (g) => ok.includes(normalize(g)), answerText: `${title} - ${artist}`, placeholder: '노래 제목 입력',
  });
}
