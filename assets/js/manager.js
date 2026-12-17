/* 관리자 화면 공통 스크립트 (의존성 없음) */
(function () {
  'use strict';
  var M = window.MGR || {};
  function $(s, r) { return (r || document).querySelector(s); }
  function $all(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

  // 삭제 등 확인이 필요한 폼
  $all('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  // ---- API 수동 호출 버튼 ----
  var box = $('#run-result');
  $all('.js-run').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var label = btn.textContent;
      var all = $all('.js-run');
      all.forEach(function (b) { b.disabled = true; });
      btn.textContent = '실행 중… (최대 1~2분)';
      if (box) { box.hidden = false; box.className = 'run-result'; box.textContent = '외부 API를 호출하는 중입니다. 창을 닫지 마세요.'; }
      var fd = new FormData();
      fd.append('csrf_token', M.csrf);
      fd.append('task', btn.getAttribute('data-task'));
      if (btn.getAttribute('data-force')) fd.append('force', '1');
      if (btn.getAttribute('data-details')) fd.append('details', btn.getAttribute('data-details'));
      fetch(M.base + '/api/run', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': M.csrf }, credentials: 'same-origin' })
        .then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { return { ok: false, message: '서버 응답을 해석하지 못했습니다. (실행 시간 제한일 수 있습니다. 갱신 기록에서 결과를 확인하세요.)' }; } }); })
        .then(function (j) {
          if (box) { box.className = 'run-result ' + (j.ok ? 'ok' : 'fail'); box.textContent = (j.ok ? '✅ 성공: ' : '❌ 실패: ') + j.message; }
        })
        .catch(function () { if (box) { box.className = 'run-result fail'; box.textContent = '❌ 요청에 실패했습니다. 네트워크 또는 실행 시간 제한을 확인하세요.'; } })
        .then(function () {
          all.forEach(function (b) { b.disabled = false; }); btn.textContent = label;
          if (box) { var n = document.createElement('a'); n.href = location.href; n.textContent = ' 새로고침으로 기록 보기'; n.style.marginLeft = '8px'; box.appendChild(n); }
        });
    });
  });

  // ---- 글 편집기 ----
  var ta = $('#f-content');
  if (!ta) return;
  var msg = $('#upload-msg');

  function wrap(before, after, placeholder) {
    var s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e) || placeholder || '';
    ta.setRangeText(before + sel + after, s, e, 'select'); ta.focus();
  }
  function linePrefix(prefix) {
    var s = ta.selectionStart, start = ta.value.lastIndexOf('\n', s - 1) + 1;
    ta.setRangeText(prefix, start, start, 'end'); ta.focus();
  }
  function insert(text) {
    var s = ta.selectionStart; ta.setRangeText(text, s, ta.selectionEnd, 'end'); ta.focus();
  }
  var actions = {
    h2: function () { linePrefix('## '); }, h3: function () { linePrefix('### '); },
    bold: function () { wrap('**', '**', '굵은 글씨'); }, quote: function () { linePrefix('> '); }, ul: function () { linePrefix('- '); },
    hr: function () { insert('\n\n---\n\n'); },
    link: function () { var u = window.prompt('링크 주소 (https://...)'); if (u) wrap('[', '](' + u + ')', '링크 글자'); },
    table: function () { insert('\n\n| 구분 | 내용 | 비고 |\n|---|---|---|\n| 위치 | 주소 | 주차 가능 |\n| 시간 | 09:00~18:00 | 월요일 휴무 |\n\n'); }
  };
  $all('[data-md]').forEach(function (b) { b.addEventListener('click', function () { actions[b.getAttribute('data-md')](); }); });

  function upload(file, cb) {
    if (msg) msg.textContent = '이미지 올리는 중…';
    var fd = new FormData(); fd.append('file', file); fd.append('csrf_token', M.csrf);
    fetch(M.base + '/posts/upload', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': M.csrf }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.ok) { if (msg) msg.textContent = '업로드 완료: ' + j.path; cb(j); } else if (msg) msg.textContent = '⚠ ' + j.message; })
      .catch(function () { if (msg) msg.textContent = '⚠ 업로드에 실패했습니다.'; });
  }
  $('#btn-img').addEventListener('click', function () { $('#img-file').click(); });
  $('#img-file').addEventListener('change', function (e) {
    var f = e.target.files[0]; if (!f) return;
    upload(f, function (j) { insert('\n\n<figure>\n  <img src="/' + j.path + '" alt="사진 설명" loading="lazy">\n  <figcaption>사진 설명 · © 출처</figcaption>\n</figure>\n\n'); });
    e.target.value = '';
  });
  // 붙여넣기/끌어놓기로도 이미지 추가
  ta.addEventListener('paste', function (e) {
    var items = (e.clipboardData || {}).items || [];
    for (var i = 0; i < items.length; i++) if (items[i].type.indexOf('image/') === 0) {
      e.preventDefault(); upload(items[i].getAsFile(), function (j) { insert('\n![사진 설명](/' + j.path + ')\n'); }); return;
    }
  });
  ta.addEventListener('dragover', function (e) { e.preventDefault(); });
  ta.addEventListener('drop', function (e) {
    var f = e.dataTransfer && e.dataTransfer.files[0];
    if (f && f.type.indexOf('image/') === 0) { e.preventDefault(); upload(f, function (j) { insert('\n![사진 설명](/' + j.path + ')\n'); }); }
  });

  // 대표 이미지
  var cover = $('#f-cover'), prev = $('#cover-prev');
  $('#btn-cover').addEventListener('click', function () { $('#cover-file').click(); });
  $('#cover-file').addEventListener('change', function (e) {
    var f = e.target.files[0]; if (!f) return;
    upload(f, function (j) { cover.value = j.path; prev.innerHTML = ''; var im = document.createElement('img'); im.src = j.url; im.alt = '대표 이미지 미리보기'; prev.appendChild(im); });
    e.target.value = '';
  });
  $('#btn-cover-clear').addEventListener('click', function () { cover.value = ''; prev.innerHTML = ''; });

  // 작성/미리보기 전환
  var pv = $('#md-preview');
  $all('.tabs button').forEach(function (b) {
    b.addEventListener('click', function () {
      $all('.tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
      var preview = b.getAttribute('data-tab') === 'preview';
      ta.hidden = preview; pv.hidden = !preview; $('#md-bar').style.display = preview ? 'none' : '';
      if (!preview) return;
      pv.textContent = '불러오는 중…';
      var fd = new FormData(); fd.append('content', ta.value); fd.append('csrf_token', M.csrf);
      fetch(M.base + '/posts/preview', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': M.csrf }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); }).then(function (j) { pv.innerHTML = j.html; });
    });
  });

  // 저장 전 이탈 방지
  var dirty = false, form = $('#post-form');
  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
