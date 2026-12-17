/* 홈 "상황별로 골라 보기": 칩을 누르면 해당 상황의 카드만 보여 줌 (JS 가 없으면 모든 상황이 차례로 보임) */
(function () {
  'use strict';
  var root = document.getElementById('moods');
  if (!root) return;
  var chips = [].slice.call(root.querySelectorAll('.mood-chip'));
  var panels = [].slice.call(root.querySelectorAll('.mood-panel'));
  function show(key) {
    chips.forEach(function (c) { var on = c.getAttribute('data-mood') === key; c.classList.toggle('on', on); c.setAttribute('aria-selected', on ? 'true' : 'false'); });
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== key; });
  }
  chips.forEach(function (c) { c.addEventListener('click', function () { show(c.getAttribute('data-mood')); }); });
  if (chips.length) show(chips[0].getAttribute('data-mood'));
})();
