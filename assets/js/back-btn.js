// 상세 페이지의 "← 이전으로" 버튼: 같은 사이트에서 왔으면 브라우저 뒤로가기, 아니면 버튼의 기본 주소(목록)로 이동
(function () {
  var sameSite = false;
  try { sameSite = document.referrer !== '' && new URL(document.referrer).origin === location.origin; } catch (e) { /* noop */ }
  document.querySelectorAll('a[data-back]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
      if (sameSite && history.length > 1) { e.preventDefault(); history.back(); }
    });
  });
})();
