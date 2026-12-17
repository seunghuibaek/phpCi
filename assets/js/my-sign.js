/* 내 띠 기억하기: 홈에 '내 띠 오늘의 운세' 카드, 운세 띠 페이지에 '내 띠로 저장' 버튼.
   저장 위치는 이 브라우저의 localStorage(my_sign) 뿐이며 서버로 보내지 않습니다. */
(function () {
  'use strict';
  var KEY = 'my_sign';
  var SLUGS = ['rat', 'ox', 'tiger', 'rabbit', 'dragon', 'snake', 'horse', 'sheep', 'monkey', 'rooster', 'dog', 'pig'];
  function load() { try { return localStorage.getItem(KEY) || ''; } catch (e) { return ''; } }
  function save(v) { try { if (v) localStorage.setItem(KEY, v); else localStorage.removeItem(KEY); } catch (e) {} document.dispatchEvent(new CustomEvent('mysign:change', { detail: v })); }   // push.js 가 구독의 띠를 갱신

  // 운세 띠 페이지: 저장 버튼
  var btn = document.getElementById('save-my-sign');
  if (btn) {
    var name = btn.getAttribute('data-name'), slug = btn.getAttribute('data-slug');
    var paint = function () {
      var on = load() === slug;
      btn.textContent = on ? '✅ ' + name + '가 내 띠로 저장돼 있어요 (누르면 해제)' : '📌 ' + name + '를 내 띠로 저장 (홈에서 바로 보기)';
    };
    btn.addEventListener('click', function () { save(load() === slug ? '' : slug); paint(); });
    paint();
  }

  // 홈: 카드
  var box = document.getElementById('mysign');
  if (!box) return;
  var signs;
  try { signs = JSON.parse(box.getAttribute('data-signs')); } catch (e) { return; }
  var base = box.getAttribute('data-base');
  var q = function (k) { return box.querySelector('[data-ms="' + k + '"]'); };
  function render() {
    var slug = load(), z = signs[slug];
    box.hidden = false;
    q('set').hidden = !!z; q('card').hidden = !z; q('change').hidden = !z;
    if (!z) return;
    q('card').href = base + '/' + slug;
    q('eyebrow').textContent = '오늘의 ' + z.name + ' 운세';
    q('score').textContent = z.score;
    q('text').textContent = z.text;
  }
  box.addEventListener('click', function (e) {
    var chip = e.target.closest('.ms-chip');
    if (chip) { save(chip.getAttribute('data-slug')); render(); }
    else if (e.target.closest('[data-ms="change"]')) { save(''); render(); }
  });
  q('year').addEventListener('change', function () {
    var y = parseInt(this.value, 10);
    if (y >= 1900 && y <= 2100) { save(SLUGS[((y - 4) % 12 + 12) % 12]); render(); }
  });
  render();
})();
