// 이모티콘 선택창 (오늘 이야기·게시판 에디터와 댓글 입력칸이 함께 씀)
// 이모지 1,858개(한국어 이름·검색어)와 얼굴 문자 83개는 emoji-data.json 에 있고, 선택창을 처음 열 때 한 번만 내려받습니다.
// 그림은 Twemoji 글꼴(assets/fonts/twemoji.woff2)이 그려 어느 기기에서나 같은 모양입니다. (Twemoji, CC-BY 4.0)
//
// 사용: var picker = EmojiPicker({ url, button, container, onOpen(), onPick(text, isKaomoji), onEscape() });  picker.toggle(); picker.close();
//  - button    : 선택창이 아래에 뜰 기준 버튼
//  - container : 선택창을 붙일 요소 (position:relative 가 자동으로 적용됨)
(function () {
  'use strict';
  var RECENT_KEY = 'diary.emoji.recent2';

  function mk(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }

  /** 최근 사용: [{t: 글자, k: 1(얼굴 문자)|0}] */
  function recentList() {
    try {
      var r = JSON.parse(localStorage.getItem(RECENT_KEY) || 'null');
      if (!Array.isArray(r)) {   // 예전 형식(문자열 배열)이면 옮겨 옴
        var old = JSON.parse(localStorage.getItem('diary.emoji.recent') || '[]');
        r = Array.isArray(old) ? old.map(function (t) { return { t: String(t), k: 0 }; }) : [];
      }
      return r.filter(function (x) { return x && typeof x.t === 'string'; }).slice(0, 24);
    } catch (e) { return []; }
  }
  function rememberEmoji(t, k) {
    try {
      var r = recentList().filter(function (x) { return x.t !== t; });
      r.unshift({ t: t, k: k ? 1 : 0 });
      localStorage.setItem(RECENT_KEY, JSON.stringify(r.slice(0, 24)));
    } catch (e) { /* 저장소를 못 쓰는 환경 */ }
  }

  var emojiData = null, emojiLoading = null;
  function loadEmojiData(url) {
    if (emojiData) return Promise.resolve(emojiData);
    if (!emojiLoading) {
      emojiLoading = fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function (d) { emojiData = d; return d; })
        .catch(function (e) { emojiLoading = null; throw e; });
    }
    return emojiLoading;
  }

  window.EmojiPicker = function (o) {
    var pop = null;

    function buildPop(data) {
      var el = mk('div', 'emoji-pop');
      el.setAttribute('role', 'dialog'); el.setAttribute('aria-label', '이모티콘 선택');
      var search = mk('input', 'emoji-search'); search.type = 'search'; search.placeholder = '이모티콘 검색 (예: 웃음, 하트, 고양이, 커피)'; search.setAttribute('aria-label', '이모티콘 검색'); search.autocomplete = 'off';
      var tabs = mk('div', 'emoji-tabs'); tabs.setAttribute('role', 'tablist');
      var grid = mk('div', 'emoji-grid');
      var foot = mk('div', 'emoji-foot');
      foot.appendChild(document.createTextNode('이모지 그림 · '));
      var a1 = mk('a', '', 'Twemoji'); a1.href = 'https://github.com/jdecked/twemoji'; a1.target = '_blank'; a1.rel = 'noopener';
      var a2 = mk('a', '', 'CC-BY 4.0'); a2.href = 'https://creativecommons.org/licenses/by/4.0/'; a2.target = '_blank'; a2.rel = 'noopener';
      foot.appendChild(a1); foot.appendChild(document.createTextNode(' (')); foot.appendChild(a2); foot.appendChild(document.createTextNode(')'));
      el.appendChild(search); el.appendChild(tabs); el.appendChild(grid); el.appendChild(foot);

      function btn(text, title, kao) {
        var b = mk('button', kao ? 'kaob' : '', text); b.type = 'button'; b.title = title || text; b.setAttribute('aria-label', title || text);
        b.addEventListener('click', function () { rememberEmoji(text, kao); o.onPick(text, kao); });
        return b;
      }
      function empty(msg) { grid.className = 'emoji-grid'; grid.textContent = ''; grid.appendChild(mk('p', 'emoji-none', msg)); }
      function setActive(tab) { Array.prototype.forEach.call(tabs.children, function (c) { c.classList.toggle('on', c === tab); }); }

      function showRecent() {
        var r = recentList();
        if (!r.length) return empty('아직 최근에 쓴 이모티콘이 없어요. 아래 분류에서 골라 보세요.');
        grid.className = 'emoji-grid'; grid.textContent = '';
        r.forEach(function (x) { grid.appendChild(btn(x.t, x.t, !!x.k)); });
      }
      function showGroup(g) {
        grid.className = 'emoji-grid'; grid.textContent = '';
        var frag = document.createDocumentFragment();
        g.items.forEach(function (it) { frag.appendChild(btn(it[0], it[1], false)); });
        grid.appendChild(frag);
      }
      function showKao() {
        grid.className = 'emoji-grid kao'; grid.textContent = '';
        data.kaomoji.forEach(function (c) {
          grid.appendChild(mk('div', 'emoji-cat', c.name));
          c.items.forEach(function (t) { grid.appendChild(btn(t, t, true)); });
        });
      }
      function showSearch(q) {
        q = q.toLowerCase();
        var out = [], i, j;
        for (i = 0; i < data.groups.length && out.length < 240; i++) {
          for (j = 0; j < data.groups[i].items.length && out.length < 240; j++) {
            var it = data.groups[i].items[j];
            if ((it[1] + ' ' + it[2]).toLowerCase().indexOf(q) >= 0) out.push(it);
          }
        }
        var kao = [];
        data.kaomoji.forEach(function (c) { if (c.name.toLowerCase().indexOf(q) >= 0) kao = kao.concat(c.items); });
        if (!out.length && !kao.length) return empty('“' + q + '” 검색 결과가 없어요. 다른 말로 찾아 보세요. (예: 웃음, 하트, 강아지)');
        grid.className = 'emoji-grid'; grid.textContent = '';
        out.forEach(function (it) { grid.appendChild(btn(it[0], it[1], false)); });
        kao.forEach(function (t) { grid.appendChild(btn(t, t, true)); });
      }

      function addTab(label, title, fn) {
        var t = mk('button', 'emoji-tab', label); t.type = 'button'; t.title = title; t.setAttribute('role', 'tab'); t.setAttribute('aria-label', title);
        t.addEventListener('click', function () { search.value = ''; setActive(t); fn(); grid.scrollTop = 0; });
        tabs.appendChild(t);
        return t;
      }
      var tRecent = addTab('🕘', '최근 사용', showRecent);
      var tFirst = null;
      data.groups.forEach(function (g, i) { var t = addTab(g.icon, g.name, function () { showGroup(g); }); if (i === 0) tFirst = t; });
      addTab('^_^', '얼굴 문자 (텍스트 이모티콘)', showKao).classList.add('emoji-tab-text');

      var timer = 0;
      search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
          var q = search.value.trim();
          if (q === '') { var on = el.querySelector('.emoji-tab.on'); if (on) on.click(); else (recentList().length ? tRecent : tFirst).click(); return; }
          setActive(null); showSearch(q); grid.scrollTop = 0;
        }, 120);
      });
      // 선택창을 눌러도 입력칸의 커서가 사라지지 않게 (검색 입력칸만 포커스를 받음)
      el.addEventListener('mousedown', function (e) { if (e.target !== search) e.preventDefault(); });
      (recentList().length ? tRecent : tFirst).click();
      el._search = search;
      return el;
    }

    function close() {
      if (pop) { pop.remove(); pop = null; }
      document.removeEventListener('mousedown', outside, true);
      document.removeEventListener('keydown', esc, true);
    }
    function outside(e) { if (pop && !pop.contains(e.target) && !(o.button && o.button.contains(e.target))) close(); }
    function esc(e) { if (e.key === 'Escape') { close(); if (o.onEscape) o.onEscape(); } }

    function place(p) {
      var c = o.container, b = o.button;
      var cr = c.getBoundingClientRect(), br = b ? b.getBoundingClientRect() : cr;
      var left = br.left - cr.left, top = br.bottom - cr.top + 6;
      var maxLeft = Math.max(0, c.clientWidth - p.offsetWidth - 4);
      p.style.left = Math.max(0, Math.min(left, maxLeft)) + 'px';
      p.style.top = top + 'px';
    }

    function toggle() {
      if (pop) { close(); return; }
      if (o.onOpen) o.onOpen();
      var c = o.container;
      if (getComputedStyle(c).position === 'static') c.style.position = 'relative';
      // 데이터가 오기 전에도 바로 열어서 '불러오는 중'을 보여 줌
      var loading = mk('div', 'emoji-pop'); loading.appendChild(mk('p', 'emoji-none', '이모티콘을 불러오는 중…'));
      pop = loading; c.appendChild(loading); place(loading);
      document.addEventListener('mousedown', outside, true);
      document.addEventListener('keydown', esc, true);
      loadEmojiData(o.url).then(function (data) {
        if (pop !== loading) return;   // 그 사이에 닫혔다면 그대로 둠
        var el = buildPop(data);
        c.replaceChild(el, loading); pop = el; place(el);
        if (window.matchMedia && window.matchMedia('(pointer: fine)').matches) el._search.focus();   // 터치 기기에서는 키보드가 튀어나오지 않게
      }).catch(function () {
        if (pop === loading) { loading.textContent = ''; loading.appendChild(mk('p', 'emoji-none', '이모티콘을 불러오지 못했어요. 새로고침한 뒤 다시 시도해 주세요.')); }
      });
    }

    return { toggle: toggle, close: close, isOpen: function () { return !!pop; } };
  };
})();
