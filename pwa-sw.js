/* 서비스 워커 (앱 설치용). 페이지는 저장하지 않고 항상 서버에서 받음: 회원 화면이 기기에 남거나 옛 화면이 보이지 않게.
   인터넷이 끊겨 페이지를 못 받을 때만 offline.html 을 보여 줌.
   offline.html 이나 아이콘을 바꾸면 아래 CACHE 의 숫자를 올릴 것. */
var CACHE = 'offline-v1';
var FILES = ['/offline.html', '/assets/icon-192.png'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(CACHE).then(function (c) {
    return c.addAll(FILES.map(function (f) { return new Request(f, { cache: 'reload' }); }));
  }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

// 웹 푸시: 푸시에는 본문이 없어서(libraries/Web_push.php) 구독 주소로 서버에서 알림 내용을 받아 띄움. 실패해도 알림은 반드시 하나 띄움(안 띄우면 브라우저가 대신 띄움)
self.addEventListener('push', function (e) {
  e.waitUntil((async function () {
    var data = { title: '오늘의 운세가 도착했어요', body: '내 띠 운세를 확인해 보세요.', url: '/today' };
    try {
      var sub = await self.registration.pushManager.getSubscription();
      if (sub) {
        var r = await fetch('/push/message', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ endpoint: sub.endpoint }), cache: 'no-store' });
        var j = await r.json();
        if (j && j.ok) data = j;
      }
    } catch (err) { /* 일반 문구 사용 */ }
    await self.registration.showNotification(data.title, { body: data.body, icon: '/assets/icon-192.png', badge: '/assets/icon-192.png', tag: 'daily-fortune', data: { url: data.url || '/today' } });
  })());
});

self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var url = (e.notification.data && e.notification.data.url) || '/today';
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
    for (var i = 0; i < list.length; i++) { if ('focus' in list[i]) { list[i].navigate(url); return list[i].focus(); } }
    return self.clients.openWindow(url);
  }));
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(function () { return caches.match('/offline.html'); }));
  } else if (FILES.indexOf(new URL(req.url).pathname) > -1) {
    e.respondWith(fetch(req).catch(function () { return caches.match(req, { ignoreSearch: true }); }));
  }
});
