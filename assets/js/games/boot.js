// 게임 로더: <div id="game" data-game="sudoku" data-level="easy"> → ./sudoku.js 의 default(root, level) 실행
import { sfxEnabled, setSfx } from './sfx.js';

function sfxToggle(root) {
  const wrap = document.createElement('div'); wrap.className = 'gx-sfx';
  const b = document.createElement('button'); b.type = 'button'; b.className = 'btn sm ghost';
  const paint = () => { const on = sfxEnabled(); b.textContent = on ? '🔊 효과음 켜짐' : '🔇 효과음 꺼짐'; b.setAttribute('aria-pressed', on ? 'true' : 'false'); };
  b.addEventListener('click', () => { setSfx(!sfxEnabled()); paint(); });
  paint(); wrap.appendChild(b); root.insertBefore(wrap, root.firstChild);
}

const root = document.getElementById('game');
if (root) {
  import('./' + root.dataset.game + '.js')
    .then((m) => { m.default(root, root.dataset.level); sfxToggle(root); })
    .catch((e) => { root.textContent = '게임을 불러오지 못했어요. 새로고침해 주세요.'; console.error(e); });
}
