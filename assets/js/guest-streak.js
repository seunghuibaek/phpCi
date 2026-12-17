/* 비회원 연속 방문 기록: 이 브라우저(localStorage 'visit_streak')에만 저장, 서버로 보내지 않습니다.
   모든 화면에서 방문을 세고(한국 날짜 기준 하루 한 번), 홈의 #gstreak 자리가 있으면 보여 줍니다. 회원은 서버 기록(Daily_model)을 씀. */
(function () {
  'use strict';
  var KEY = 'visit_streak';
  function kst(offset) { return new Date(Date.now() + 9 * 3600 * 1000 + (offset || 0) * 86400000).toISOString().slice(0, 10); }
  var s = { last: '', n: 0, best: 0 };
  try { s = Object.assign(s, JSON.parse(localStorage.getItem(KEY)) || {}); } catch (e) {}
  var today = kst(0), isNew = false;
  if (s.last !== today) {
    s.n = s.last === kst(-1) ? s.n + 1 : 1;
    s.last = today; s.best = Math.max(s.best, s.n); isNew = true;
    try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {}
  }
  var box = document.getElementById('gstreak');
  if (!box) return;
  var q = function (k) { return box.querySelector('[data-gs="' + k + '"]'); };
  q('title').textContent = s.n >= 2 ? '🔥 ' + s.n + '일 연속 방문 중!' : '🔥 오늘 첫 방문을 기록했어요';
  q('sub').textContent = s.n >= 2
    ? (s.best > s.n ? '최고 ' + s.best + '일 · ' : '') + '내일도 오면 ' + (s.n + 1) + '일째예요. 가입하면 기록이 기기를 바꿔도 이어져요.'
    : '내일도 들르면 2일 연속! 가입하면 기록이 기기를 바꿔도 이어져요.';
  box.hidden = false;
})();
