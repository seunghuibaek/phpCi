/* 앱 설치: 서비스 워커 등록 + 모바일 메뉴의 "앱으로 설치하기" 버튼 */
(function () {
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('/pwa-sw.js').catch(function () {}); });
  }
  var btn = document.getElementById('pwa-install'), help = document.getElementById('pwa-help');
  if (! btn || window.matchMedia('(display-mode: standalone)').matches || navigator.standalone) return;   // 이미 앱으로 열었으면 안 보임

  var prompt = null;
  // 안드로이드 크롬 등: 설치할 수 있을 때만 이 이벤트가 옴
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); prompt = e; btn.hidden = false; });
  window.addEventListener('appinstalled', function () { btn.hidden = true; help.hidden = true; });

  // 아이폰·아이패드는 설치 창을 띄울 수 없어서 방법을 안내
  var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  if (ios) btn.hidden = false;
  // 카카오톡·네이버 앱 등 앱 안 브라우저에는 '홈 화면에 추가'가 없어서 Safari 로 열도록 안내
  if (ios && /KAKAOTALK|NAVER\(inapp|DaumApps|Instagram|FBAN|FBAV|\bLine\//i.test(navigator.userAgent)) {
    help.innerHTML = '<b>Safari 로 열면</b> 홈 화면에 추가할 수 있어요. 이 앱의 메뉴에서 <b>다른 브라우저(Safari)로 열기</b>를 눌러 주세요.';
  }

  btn.addEventListener('click', function () {
    if (prompt) { prompt.prompt(); prompt = null; btn.hidden = true; return; }
    help.hidden = ! help.hidden;
  });
})();
