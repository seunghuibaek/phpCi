/* 웹 푸시 알림 켜기/끄기: [data-push] 버튼. 켜면 내 띠(localStorage my_sign)와 함께 구독을 서버에 저장합니다.
   푸시를 지원하지 않는 브라우저(예: 설치 전 아이폰 Safari)에서는 버튼을 숨깁니다. */
(function () {
  'use strict';
  var btns = document.querySelectorAll('[data-push]');
  if (!btns.length) return;
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;

  function sign() { try { return localStorage.getItem('my_sign') || ''; } catch (e) { return ''; } }
  function post(path, body) {
    return fetch('/push/' + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(function (r) { return r.json(); });
  }
  function b64uToBytes(s) {
    var p = '='.repeat((4 - s.length % 4) % 4), b = atob((s + p).replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(b.length);
    for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i);
    return a;
  }
  function paint(on, denied) {
    btns.forEach(function (b) {
      b.hidden = false;
      b.textContent = denied ? '🔕 브라우저에서 알림이 차단돼 있어요' : (on ? '🔔 아침 운세 알림 켜짐 (누르면 끄기)' : '🔔 매일 아침 운세 알림 받기');
      b.disabled = !!denied;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }
  function current() { return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription().then(function (s) { return { reg: reg, sub: s }; }); }); }

  // 서버가 푸시를 쓸 수 있을 때(키가 있을 때)만 보여 줌
  fetch('/push/key', { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (k) {
    if (!k || !k.ok) return;
    current().then(function (c) { paint(!!c.sub, Notification.permission === 'denied'); });

    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        current().then(function (c) {
          if (c.sub) {   // 끄기
            var ep = c.sub.endpoint;
            return c.sub.unsubscribe().then(function () { return post('unsubscribe', { endpoint: ep }); }).then(function () { paint(false, false); });
          }
          return Notification.requestPermission().then(function (perm) {
            if (perm !== 'granted') { paint(false, perm === 'denied'); return; }
            return c.reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uToBytes(k.key) }).then(function (s) {
              return post('subscribe', { endpoint: s.endpoint, sign: sign() });
            }).then(function (r) { paint(!!(r && r.ok), false); });
          });
        }).catch(function () { b.textContent = '알림을 켜지 못했어요. 잠시 뒤 다시 눌러 주세요.'; });
      });
    });

    // 내 띠를 바꾸면 구독에도 반영
    document.addEventListener('mysign:change', function () {
      current().then(function (c) { if (c.sub) post('subscribe', { endpoint: c.sub.endpoint, sign: sign() }); });
    });
  }).catch(function () {});
})();
