/* ☆ 찜하기 버튼: 새로고침 없이 찜 ↔ 해제 (views/partials/save_btn.php, POST /saved/toggle).
   자바스크립트가 꺼져 있거나 fetch 가 없으면 일반 전송으로 동작합니다. */
(function () {
  'use strict';

  function paint(btn, on) {
    btn.classList.toggle('on', on);
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    btn.querySelector('.sv-i').textContent = on ? '★' : '☆';
    btn.querySelector('.sv-t').textContent = on ? btn.getAttribute('data-on') : btn.getAttribute('data-off');
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.classList || !form.classList.contains('savebtn-f') || !window.fetch || !window.FormData) return;
    e.preventDefault();
    if (form.getAttribute('data-busy')) return;
    form.setAttribute('data-busy', '1');
    var btn = form.querySelector('button'), msg = form.querySelector('.save-msg');
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json().then(function (d) { return { status: r.status, d: d }; }); })
      .then(function (res) {
        var d = res.d || {};
        if (res.status === 401 && d.login) { window.location.href = d.login; return; }
        if (d.ok) {
          paint(btn, !!d.saved);
          if (!d.saved && form.getAttribute('data-remove')) {
            var item = form.closest('.saved-item');
            if (item) { item.classList.add('gone'); setTimeout(function () { item.remove(); }, 250); }
          }
        }
        if (msg) msg.textContent = d.message || '';
      })
      .catch(function () { if (msg) msg.textContent = '잠시 후 다시 시도해 주세요.'; })
      .then(function () { form.removeAttribute('data-busy'); });
  });
})();
