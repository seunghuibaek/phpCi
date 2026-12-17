/* 게시글·댓글 공감해요/아쉬워요: 누르는 즉시 숫자가 바뀌고(낙관적 갱신), 서버 응답으로 확정합니다.
   실패하면 이전 값으로 되돌립니다. 자바스크립트가 꺼져 있어도 일반 전송으로 동작합니다. */
(function () {
  'use strict';

  function num(el) { return parseInt(el.querySelector('.vn').textContent, 10) || 0; }

  function paint(form, like, dislike, mine) {
    var up = form.querySelector('.vup'), down = form.querySelector('.vdown');
    up.querySelector('.vn').textContent = like;
    down.querySelector('.vn').textContent = dislike;
    up.classList.toggle('on', mine === 1);
    down.classList.toggle('on', mine === -1);
    up.setAttribute('aria-pressed', mine === 1 ? 'true' : 'false');
    down.setAttribute('aria-pressed', mine === -1 ? 'true' : 'false');
  }

  function pop(btn) {
    btn.classList.remove('pop');
    void btn.offsetWidth;   // 애니메이션 다시 시작
    btn.classList.add('pop');
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.classList || !form.classList.contains('vote') || !window.fetch) return;
    var btn = e.submitter;
    if (!btn || !btn.name) return;
    e.preventDefault();
    if (form.getAttribute('data-login')) { window.location.href = form.getAttribute('data-login'); return; }
    if (form.getAttribute('data-busy')) return;
    form.setAttribute('data-busy', '1');

    var up = form.querySelector('.vup'), down = form.querySelector('.vdown');
    var before = { like: num(up), dislike: num(down), mine: up.classList.contains('on') ? 1 : (down.classList.contains('on') ? -1 : 0) };
    var want = btn.value === 'up' ? 1 : -1;
    var next = { like: before.like, dislike: before.dislike, mine: want === before.mine ? 0 : want };
    if (before.mine === 1) next.like--;
    if (before.mine === -1) next.dislike--;
    if (next.mine === 1) next.like++;
    if (next.mine === -1) next.dislike++;
    paint(form, next.like, next.dislike, next.mine);
    if (next.mine !== 0) pop(btn);

    var fd = new FormData(form);
    fd.append(btn.name, btn.value);
    var msg = form.querySelector('.vmsg');
    if (msg) msg.textContent = '';
    fetch(form.action, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': fd.get('csrf_token') || '' }
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, message: '잠시 뒤에 다시 시도해 주세요.' }; });
    }).then(function (d) {
      if (d.ok) {
        paint(form, d.like, d.dislike, d.mine);
      } else {
        paint(form, before.like, before.dislike, before.mine);
        if (d.login) window.location.href = '/login?next=' + encodeURIComponent(window.location.pathname + window.location.search);
        else if (msg) msg.textContent = d.message || '잠시 뒤에 다시 시도해 주세요.';
      }
    }).catch(function () {
      paint(form, before.like, before.dislike, before.mine);
      if (msg) msg.textContent = '네트워크 오류예요. 잠시 뒤에 다시 시도해 주세요.';
    }).then(function () { form.removeAttribute('data-busy'); });
  });
})();
