/* 1일 1투표 (views/community/_poll.php): 버튼·이유 폼을 새로고침 없이 보내고, 서버가 돌려준 새 투표 칸으로 바꿔 그림.
   자바스크립트가 없으면 일반 폼 전송(회원만)으로 동작합니다. */
(function () {
  'use strict';
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var box = form && form.closest ? form.closest('#poll') : null;
    if (!box || !window.fetch || !window.FormData) return;
    e.preventDefault();
    if (box.getAttribute('data-busy')) return;
    box.setAttribute('data-busy', '1');
    var fd = new FormData(form);
    if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
    var msg = box.querySelector('.poll-msg');
    fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.ok && d.html) {
          var wrap = document.createElement('div');
          wrap.innerHTML = d.html;
          var fresh = wrap.querySelector('#poll');
          if (fresh) {
            box.replaceWith(fresh);
            var m = fresh.querySelector('.poll-msg'); if (m) m.textContent = d.message || '';
            return;
          }
        }
        if (msg) msg.textContent = (d && d.message) || '잠시 후 다시 시도해 주세요.';
      })
      .catch(function () { if (msg) msg.textContent = '잠시 후 다시 시도해 주세요.'; })
      .then(function () { box.removeAttribute('data-busy'); });
  });
})();
