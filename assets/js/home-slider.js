/* 메인 상단 롤링 배너: 자동 넘김(관리자 설정, 기본 6초), 마우스·포커스 중엔 멈춤, 이전/다음/점/일시정지 버튼, 터치 스와이프, 움직임 줄이기 설정이면 자동 넘김 없음 */
(function () {
  'use strict';
  var root = document.getElementById('hslider');
  if (!root) return;
  var slides = [].slice.call(root.querySelectorAll('.hslide'));
  if (slides.length < 2) return;
  var dots = [].slice.call(root.querySelectorAll('.hs-dot'));
  var playBtn = root.querySelector('[data-hs="play"]');
  var delay = parseInt(root.getAttribute('data-interval'), 10); if (!(delay >= 3000 && delay <= 30000)) delay = 6000;   // 관리자 > 메인 배너에서 정한 간격(기본 6초)
  var cur = 0, timer = null, userPaused = false, hover = false;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) userPaused = true;

  function show(i) {
    cur = (i + slides.length) % slides.length;
    slides.forEach(function (s, k) {
      var on = k === cur;
      s.classList.toggle('is-on', on);
      s.setAttribute('aria-hidden', on ? 'false' : 'true');
    });
    dots.forEach(function (d, k) { d.classList.toggle('is-on', k === cur); });
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  function start() {
    stop();
    if (userPaused || hover) return;
    timer = setInterval(function () { show(cur + 1); }, delay);
  }
  function syncPlay() {
    if (!playBtn) return;
    playBtn.textContent = userPaused ? '▶' : '⏸';
    playBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
    playBtn.setAttribute('aria-label', userPaused ? '자동 넘김 시작' : '자동 넘김 멈춤');
  }

  root.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-hs], .hs-dot') : null;
    if (!b || !root.contains(b)) return;
    if (b.classList.contains('hs-dot')) show(parseInt(b.getAttribute('data-i'), 10) || 0);
    else if (b.getAttribute('data-hs') === 'prev') show(cur - 1);
    else if (b.getAttribute('data-hs') === 'next') show(cur + 1);
    else if (b.getAttribute('data-hs') === 'play') { userPaused = !userPaused; syncPlay(); }
    start();
  });
  root.addEventListener('mouseenter', function () { hover = true; stop(); });
  root.addEventListener('mouseleave', function () { hover = false; start(); });
  root.addEventListener('focusin', function () { hover = true; stop(); });
  root.addEventListener('focusout', function () { hover = false; start(); });
  document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });

  var x0 = null;
  root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  root.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0; x0 = null;
    if (Math.abs(dx) > 50) { show(cur + (dx < 0 ? 1 : -1)); start(); }
  }, { passive: true });

  show(0); syncPlay(); start();
})();
