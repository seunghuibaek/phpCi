// 마이페이지 탭: 주소의 #tab-이름 (또는 #daily · #landing · #icon 같은 구역 안 앵커)에 맞는 탭을 열고, 탭을 누르면 해당 구역만 보여 줌.
// 이 파일이 없거나 JS 가 꺼져 있으면 모든 구역이 세로로 이어져 보이고, 탭 링크는 그 구역으로 이동하는 링크로 동작함.
(function () {
  var root = document.getElementById('mp');
  if (!root) return;
  var tabs = [].slice.call(root.querySelectorAll('[data-mp-tab]'));
  var panels = [].slice.call(root.querySelectorAll('[data-mp-panel]'));
  if (!tabs.length || !panels.length) return;

  function show(id) {
    var found = false;
    panels.forEach(function (p) { if (p.getAttribute('data-mp-panel') === id) found = true; });
    if (!found) id = panels[0].getAttribute('data-mp-panel');
    panels.forEach(function (p) {
      var on = p.getAttribute('data-mp-panel') === id;
      if (on) p.removeAttribute('hidden'); else p.setAttribute('hidden', '');
    });
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-mp-tab') === id;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.setAttribute('tabindex', on ? '0' : '-1');
      t.classList.toggle('on', on);
    });
    return id;
  }

  // 주소의 # 가 탭 이름이면 그 탭, 구역 안의 요소(#icon 등)면 그 구역의 탭을 열고 그 요소로 이동
  function fromHash() {
    var h = decodeURIComponent((location.hash || '').replace(/^#/, ''));
    // #tab-이름 은 같은 id 의 요소가 없어서 브라우저가 스크롤하지 않음 (배너·탭이 화면 위에 그대로 있음)
    if (h.indexOf('tab-') === 0) { show(h.slice(4)); return; }
    var target = h ? document.getElementById(h) : null;
    var panel = target ? target.closest('[data-mp-panel]') : null;
    var id = panel ? panel.getAttribute('data-mp-panel') : tabs[0].getAttribute('data-mp-tab');
    show(id);
    if (target && target !== panel) target.scrollIntoView();
  }

  tabs.forEach(function (t, i) {
    t.addEventListener('click', function (e) {
      e.preventDefault();
      var id = show(t.getAttribute('data-mp-tab'));
      if (history.replaceState) history.replaceState(null, '', '#tab-' + id);
    });
    t.addEventListener('keydown', function (e) {
      var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (!d) return;
      var n = tabs[(i + d + tabs.length) % tabs.length];
      n.focus(); n.click(); e.preventDefault();
    });
  });
  window.addEventListener('hashchange', fromHash);
  root.classList.add('mp-js');
  fromHash();
})();
