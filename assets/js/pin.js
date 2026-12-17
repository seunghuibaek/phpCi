/* 📌 관심 지역·장르 기본값 (views/partials/pin_bar.php).
   이 브라우저에 쿠키 pin_{scope} 로 1년 저장하고, 서버(Show::index, Travel::lists)가 아무 조건 없이 들어온 목록에 적용합니다.
   로그인과 무관하게 기기(브라우저)마다 따로 저장됩니다. */
(function () {
  'use strict';

  function setPin(scope, val) {
    var c = 'pin_' + scope + '=' + (val === null ? '' : encodeURIComponent(val)) + '; path=/; samesite=lax; max-age=' + (val === null ? 0 : 31536000);
    if (location.protocol === 'https:') c += '; secure';
    document.cookie = c;
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-pin-save],[data-pin-clear]') : null;
    var bar = b ? b.closest('.pinbar') : null;
    if (!bar) return;
    e.preventDefault();
    var scope = bar.getAttribute('data-pin-scope');
    if (!/^[a-z]+$/.test(scope || '')) return;
    setPin(scope, b.hasAttribute('data-pin-save') ? bar.getAttribute('data-pin-val') : null);
    window.location.href = b.getAttribute('data-go') || window.location.href;
  });
})();
