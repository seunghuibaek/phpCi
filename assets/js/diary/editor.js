// 오늘 이야기·게시판 글쓰기 에디터 (같은 파일을 씀: 폼 id 가 diaryForm 이면 이야기, boardForm 이면 게시판. Quill 2.0.3, 서버에 포함된 assets/js/lib/quill/quill.js 사용)
// - 서식은 상단 도구 모음, 사진은 버튼·붙여넣기·끌어다 놓기로 올림, 글꼴 선택, 이모티콘 선택창
// - 사진은 브라우저에서 먼저 1600px 이하로 줄여 올리고(전송량·서버 한도 절약), 서버가 최종 1200px WebP 로 다시 변환
// - 저장 시 getSemanticHTML() 결과를 body 에 넣어 보내며, 서버가 허용 목록만 남기고 다시 정리합니다.
// - 임시저장: 쓰는 동안 이 기기(localStorage)에 바로, 서버에는 잠시 멈추면 자동 저장. 다시 열면 '불러오기'를 물어 봄
// - 세션 유지: 열어 둔 동안 10분마다 /diary/ping 으로 로그인·보안 토큰을 갱신 (로그인 유지 기기는 만료돼도 자동 복원)
(function () {
  'use strict';
  var form = document.getElementById('diaryForm') || document.getElementById('boardForm');
  var editorEl = document.getElementById('editor');
  var bodyField = document.getElementById('bodyField');
  var msg = document.getElementById('editMsg');
  if (!form || !editorEl || typeof Quill === 'undefined') {
    if (editorEl && form && form.id === 'boardForm' && bodyField) {   // 게시판: 에디터를 못 불러와도 글은 쓸 수 있게 일반 입력칸으로 (서버는 일반 글자도 받음)
      editorEl.hidden = true;
      var tb0 = document.getElementById('toolbar'); if (tb0) tb0.hidden = true;
      bodyField.hidden = false; bodyField.rows = 12; bodyField.style.width = '100%';
      bodyField.value = bodyField.value.replace(/<\/p>/g, '\n').replace(/<br\s*\/?>/g, '\n').replace(/<[^>]+>/g, '');
      return;
    }
    if (editorEl) editorEl.textContent = '에디터를 불러오지 못했어요. 새로고침해 주세요.';
    return;
  }

  var uploadEnabled = form.dataset.upload === '1';
  var uploadUrl = form.dataset.uploadUrl;
  var csrf = form.dataset.csrf;
  var submitting = false, busy = 0;

  function say(text, ok) {
    if (!msg) return;
    msg.hidden = !text;
    msg.textContent = text || '';
    msg.className = 'msg' + (ok ? ' ok' : '');
  }

  // ---------------------------------------------------------------- 글꼴 (목록은 config/diary_fonts.php 에서 화면으로 전달)
  var Font = Quill.import('formats/font');
  var fontKeys = [];
  try { fontKeys = JSON.parse(form.dataset.fonts || '[]'); } catch (e) { fontKeys = []; }
  Font.whitelist = fontKeys;
  Quill.register(Font, true);

  // ---------------------------------------------------------------- 유튜브 영상 (주소·퍼가기 코드를 붙여 넣으면 바로 플레이어로)
  // 편집 화면에서는 iframe.ql-ytvideo 로 보이고, 서버(Html_sanitizer)가 영상 번호만 뽑아 안전한 주소로 다시 만들어 저장합니다.
  var BlockEmbed = Quill.import('blots/block/embed');
  class YTVideo extends BlockEmbed {
    static create(value) {
      var node = super.create();
      node.setAttribute('src', 'https://www.youtube-nocookie.com/embed/' + value.id);
      node.setAttribute('frameborder', '0');
      node.setAttribute('allowfullscreen', 'true');
      node.setAttribute('title', '동영상');
      if (value.vertical) node.classList.add('ql-ytvideo-v');
      return node;
    }
    static value(node) {
      var m = /\/embed\/([A-Za-z0-9_-]{11})/.exec(node.getAttribute('src') || '');
      return { id: m ? m[1] : '', vertical: node.classList.contains('ql-ytvideo-v') };
    }
  }
  YTVideo.blotName = 'ytvideo';
  YTVideo.tagName = 'iframe';
  YTVideo.className = 'ql-ytvideo';
  Quill.register(YTVideo, true);

  var MAX_VIDEOS = 5;
  /** 유튜브 주소(watch · shorts · youtu.be · embed)나 퍼가기 <iframe> 코드 하나 -> {id, vertical}. 아니면 null */
  function ytParse(text) {
    text = (text || '').trim();
    if (!text || text.length > 2000) return null;
    var src = text;
    var im = /^<iframe\b[^>]*?\bsrc\s*=\s*["']([^"']+)["'][^>]*>\s*(?:<\/iframe>)?$/i.exec(text);
    if (im) src = im[1];
    else if (/\s/.test(text)) return null;   // 주소 하나만 (글이 섞여 있으면 일반 붙여넣기)
    var m = /^(?:https?:\/\/|\/\/)?(?:www\.|m\.|music\.)?(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|embed\/|live\/|v\/)|youtu\.be\/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])/i.exec(src);
    return m ? { id: m[1], vertical: /\/shorts\//i.test(src) } : null;
  }
  function insertVideo(v) {
    if (quill.root.querySelectorAll('iframe.ql-ytvideo').length >= MAX_VIDEOS) { say('영상은 글 하나에 ' + MAX_VIDEOS + '개까지 넣을 수 있어요.'); return false; }
    var range = quill.getSelection(true) || { index: Math.max(0, quill.getLength() - 1), length: 0 };
    if (range.length) quill.deleteText(range.index, range.length, 'user');
    quill.insertEmbed(range.index, 'ytvideo', v, 'user');
    quill.setSelection(range.index + 1, 0, 'silent');
    say('', true);
    markChanged();
    return true;
  }
  function askVideo() {
    var t = window.prompt('유튜브 주소나 퍼가기(<iframe …>) 코드를 붙여 넣으세요.', '');
    if (t === null) return;
    var v = ytParse(t);
    if (!v) { say('유튜브 주소나 퍼가기 코드가 아니에요. 예) https://youtu.be/영상번호'); return; }
    insertVideo(v);
  }

  var Delta = Quill.import('delta');
  var quill = new Quill(editorEl, {
    theme: 'snow',
    placeholder: form.dataset.placeholder || '오늘 하루는 어땠나요?',
    modules: {
      toolbar: { container: '#toolbar', handlers: { image: function () { pickImage(); }, emoji: function () { toggleEmoji(); }, ytvideo: function () { askVideo(); } } },
      history: { delay: 800, maxStack: 200 },
    },
  });

  // Quill 2 는 엔터를 치면 새 줄에서 글꼴·색·굵게 같은 글자 서식이 풀립니다(순정 Quill 도 동일).
  // 워드프로세서처럼 이어지게: 엔터 직전의 글자 서식(커서 서식 포함)을 기억했다가 새 줄 커서에 다시 적용합니다.
  // 빈 줄을 만들려고 엔터를 연달아 쳐도 이어지고, 다른 곳을 눌러 커서를 옮기면 자연스럽게 사라집니다.
  (function () {
    var KEEP = ['bold', 'italic', 'underline', 'strike', 'color', 'background', 'font', 'size', 'script'];
    var bindings = quill.keyboard.bindings.Enter;
    if (!bindings) return;
    quill.keyboard.addBinding({ key: 'Enter' }, function () {
      var cur = quill.getFormat(), keep = {};
      KEEP.forEach(function (n) { if (cur[n] != null && !Array.isArray(cur[n])) keep[n] = cur[n]; });
      if (Object.keys(keep).length) {
        setTimeout(function () {
          var r = quill.getSelection();
          if (r && r.length === 0) {
            Object.keys(keep).forEach(function (n) { quill.format(n, keep[n], 'user'); });
            // 커서 서식만 바꾸면 도구 모음(글꼴·색 표시)이 자동으로 갱신되지 않으므로 직접 갱신
            var tb = quill.getModule('toolbar');
            if (tb && typeof tb.update === 'function') tb.update(r);
            // 글꼴·색 같은 드롭다운은 값을 바꾼 뒤 자기 표시를 따로 갱신해야 화면에 반영됨
            if (quill.theme && quill.theme.pickers) quill.theme.pickers.forEach(function (p) { if (p && typeof p.update === 'function') p.update(); });
          }
        }, 0);
      }
      return true;   // 기본 엔터 처리(줄바꿈, 목록 이어가기 등)는 그대로 진행
    });
    bindings.unshift(bindings.pop());   // 기본 처리보다 먼저 실행되도록 맨 앞으로
  })();

  // 유튜브 주소나 퍼가기 코드만 붙여 넣으면 Quill 기본 처리보다 먼저 가로채 영상으로 바꿈 (다른 글과 섞인 붙여넣기는 그대로)
  quill.root.addEventListener('paste', function (e) {
    var t = e.clipboardData && e.clipboardData.getData('text/plain');
    var v = ytParse(t);
    if (!v) return;
    e.preventDefault(); e.stopImmediatePropagation();
    insertVideo(v);
  }, true);

  // 붙여넣은 HTML 속 base64 그림은 버림 (서버도 거부함). 파일 붙여넣기는 아래 paste 이벤트에서 업로드로 처리
  quill.clipboard.addMatcher('IMG', function (node, delta) {
    var src = node.getAttribute('src') || '';
    return /^data:/i.test(src) ? new Delta() : delta;
  });

  // 기존 글 불러오기
  var initial = bodyField.value;
  if (initial.trim() !== '') {
    quill.setContents(quill.clipboard.convert({ html: initial }), 'silent');
  }
  quill.on('text-change', function (d, o, source) { if (source === 'user') markChanged(); });

  // 글자 수 표시·제한 (data-max 가 있는 폼만: 게시판)
  var maxLen = parseInt(form.dataset.max || '0', 10), counter = document.getElementById('editCount');
  function textLen() { return Math.max(0, quill.getLength() - 1); }
  function updateCount() {
    if (!counter) return;
    counter.textContent = textLen().toLocaleString() + (maxLen ? ' / ' + maxLen.toLocaleString() : '') + '자';
    counter.className = 'ecount' + (maxLen && textLen() > maxLen ? ' over' : '');
  }
  quill.on('text-change', updateCount);
  updateCount();

  // ---------------------------------------------------------------- 이모티콘 (선택창은 emoji-picker.js, 댓글 입력칸과 같이 씀)
  var emojiBtn = document.querySelector('#toolbar .ql-emoji');
  var emojiRange = null;
  var picker = window.EmojiPicker ? window.EmojiPicker({
    url: form.dataset.emojiUrl, button: emojiBtn, container: document.getElementById('toolbar'),
    onOpen: function () { emojiRange = quill.getSelection(); },
    onPick: function (text) { pickEmoji(text); },
    onEscape: function () { quill.focus(); },
  }) : null;
  function toggleEmoji() { if (picker) picker.toggle(); }

  /** 커서 위치(또는 선택 영역)에 글자를 넣음. 선택창은 열어 둔 채 연달아 고를 수 있게 포커스는 옮기지 않음 */
  function pickEmoji(text) {
    var at = emojiRange ? emojiRange.index : Math.max(0, quill.getLength() - 1);
    var del = emojiRange ? emojiRange.length : 0;
    if (del) quill.deleteText(at, del, 'user');
    quill.insertText(at, text, 'user');
    emojiRange = { index: at + text.length, length: 0 };
    markChanged();
  }

  // ---------------------------------------------------------------- 사진
  function pickImage() {
    if (!uploadEnabled) return;
    var inp = document.createElement('input');
    inp.type = 'file';
    inp.accept = 'image/jpeg,image/png,image/gif,image/webp';
    inp.multiple = true;
    inp.addEventListener('change', function () { Array.prototype.forEach.call(inp.files, addImage); });
    inp.click();
  }

  /** 큰 사진은 올리기 전에 줄임: 가로 1600px 초과 또는 1.5MB 초과일 때만 (GIF 는 움직임이 사라질 수 있어 그대로) */
  function shrink(file) {
    if (file.type === 'image/gif' || !window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
      var MAX = 1600;
      if (bmp.width <= MAX && file.size <= 1500000) { bmp.close && bmp.close(); return file; }
      var scale = Math.min(1, MAX / bmp.width);
      var w = Math.round(bmp.width * scale), h = Math.round(bmp.height * scale);
      var cv = document.createElement('canvas');
      cv.width = w; cv.height = h;
      cv.getContext('2d').drawImage(bmp, 0, 0, w, h);
      bmp.close && bmp.close();
      return new Promise(function (res) {
        cv.toBlob(function (b) {
          if (b && b.type === 'image/webp') return res(new File([b], 'photo.webp', { type: 'image/webp' }));
          cv.toBlob(function (j) { res(j ? new File([j], 'photo.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.88);
        }, 'image/webp', 0.85);
      });
    }).catch(function () { return file; });
  }

  function addImage(file) { insertImage(file, null); }

  /** 사진 하나 올려서 넣기. at 이 숫자면 그 위치(0 = 맨 위), 아니면 커서 위치 */
  function insertImage(file, at) {
    if (!uploadEnabled || !file || !/^image\//.test(file.type)) return;
    var range = typeof at === 'number' ? { index: at } : (quill.getSelection(true) || { index: quill.getLength() });
    busy++;
    say('사진 올리는 중… (' + busy + '장)');
    shrink(file).then(function (f) {
      var fd = new FormData();
      fd.append('image', f, f.name || 'photo');
      fd.append('csrf_token', csrf);
      return fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf } });
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, message: '서버 응답을 읽지 못했어요. (' + r.status + ')' }; });
    }).then(function (j) {
      if (!j.ok) throw new Error(j.message || '업로드에 실패했어요.');
      quill.insertEmbed(range.index, 'image', j.url, 'user');
      quill.setSelection(range.index + 1, 0, 'silent');
      markChanged();
      say(--busy > 0 ? '사진 올리는 중… (' + busy + '장)' : '', true);
    }).catch(function (e) {
      busy = Math.max(0, busy - 1);
      say('사진을 올리지 못했어요: ' + e.message);
    });
  }

  quill.root.addEventListener('paste', function (e) {
    var files = e.clipboardData && e.clipboardData.files;
    if (files && files.length && Array.prototype.some.call(files, function (f) { return /^image\//.test(f.type); })) {
      e.preventDefault();
      Array.prototype.forEach.call(files, addImage);
    }
  });
  quill.root.addEventListener('drop', function (e) {
    var files = e.dataTransfer && e.dataTransfer.files;
    if (files && files.length && Array.prototype.some.call(files, function (f) { return /^image\//.test(f.type); })) {
      e.preventDefault();
      Array.prototype.forEach.call(files, addImage);
    }
  });

  // ---------------------------------------------------------------- 놀이터 결과 이미지 (심리테스트 카드·짤)
  // 놀이터에서 '게시판에 공유하기'를 누르면 assets/js/play/share-image.js 가 이미지를 sessionStorage 에 넣어 둠.
  // 주소의 share 값이 같고 30분 안이면 본문 맨 위에 사진으로 올리고 지움
  (function () {
    var share = '', raw = null, o = null;
    try { share = new URLSearchParams(location.search).get('share') || ''; raw = sessionStorage.getItem('play.shareImage'); } catch (e) { return; }
    if (!share) return;
    if (!raw) { gameCard(); return; }
    try { o = JSON.parse(raw); } catch (e) { o = null; }
    if (!o || o.share !== share || typeof o.url !== 'string' || o.url.indexOf('data:image/') !== 0) return;
    try { sessionStorage.removeItem('play.shareImage'); } catch (e) { /* noop */ }
    if (Date.now() - (o.at || 0) > 30 * 60 * 1000) return;
    if (!uploadEnabled) { say('결과 이미지는 사진 올리기를 쓸 수 없어 넣지 못했어요. 글만 공유돼요.'); return; }
    fetch(o.url).then(function (r) { return r.blob(); }).then(function (b) {
      var ext = b.type === 'image/webp' ? 'webp' : (b.type === 'image/png' ? 'png' : 'jpg');
      insertImage(new File([b], 'result.' + ext, { type: b.type }), 0);
    }).catch(function () { say('결과 이미지를 넣지 못했어요. 글만 공유돼요.'); });
  })();

  // 게임 기록 공유(share=game:…): 서버가 준 기록(#shareCard)으로 게임 화면의 "결과 이미지"와 같은 카드를 그려 맨 위에 올림
  function gameCard() {
    var el = document.getElementById('shareCard'), card = null;
    if (!el) return;
    try { card = JSON.parse(el.textContent); } catch (e) { return; }
    if (!card || !card.js) return;
    if (!uploadEnabled) { say('기록 이미지는 사진 올리기를 쓸 수 없어 넣지 못했어요. 글만 공유돼요.'); return; }
    var fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    Promise.all([import(card.js), fontsReady]).then(function (r) {
      var canvas = r[0].cardForShare(card);
      return new Promise(function (res) { canvas.toBlob(res, 'image/png'); });
    }).then(function (b) {
      if (!b) throw new Error('no blob');
      insertImage(new File([b], 'record.png', { type: 'image/png' }), 0);
    }).catch(function () { say('기록 이미지를 만들지 못했어요. 글만 공유돼요.'); });
  }

  // ---------------------------------------------------------------- 임시저장 · 세션 유지
  var slot = form.dataset.slot || 'new', mid = form.dataset.mid || '0';
  var draftUrl = form.dataset.draftUrl, draftDeleteUrl = form.dataset.draftDeleteUrl, pingUrl = form.dataset.pingUrl, loginUrl = form.dataset.loginUrl || '/login';
  var kp = form.dataset.keyPrefix || 'diary';
  var localKey = kp + '.draft.' + mid + '.' + slot, submittedKey = kp + '.submitted.' + mid + '.' + slot;
  var titleEl = form.querySelector('input[name=title]'), dateEl = form.querySelector('input[name=diary_date]');
  var statusEl = document.getElementById('draftStatus'), barEl = document.getElementById('draftBar');
  var changedSinceServer = false, serverFailed = false, sessionLost = false, lostShown = false, pending = false;
  var lastServerSave = 0, lastPing = Date.now(), localTimer = 0, serverTimer = 0;

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function hhmm(d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  function setStatus(t) { if (statusEl) statusEl.textContent = t || ''; }
  function checked(name, dflt) { var r = form.querySelector('input[name=' + name + ']:checked'); return r ? r.value : dflt; }
  function snapshot() { return { title: titleEl.value, body: quill.getSemanticHTML(), mood: checked('mood', ''), visibility: checked('visibility', 'private'), date: dateEl ? dateEl.value : '' }; }
  function plainOf(html) { return new DOMParser().parseFromString(html || '', 'text/html').body.textContent.replace(/\s+/g, ' ').trim(); }
  function imgCount(html) { return ((html || '').match(/<img\b/g) || []).length; }
  function meaningful(o) { return !!o && (((o.title || '').trim() !== '') || plainOf(o.body) !== '' || imgCount(o.body) > 0); }
  function currentHasContent() { return titleEl.value.trim() !== '' || quill.getText().trim() !== '' || !!quill.root.querySelector('img, iframe'); }

  /** 이 기기에 바로 저장 (네트워크가 끊기거나 로그인이 만료돼도 글이 남도록) */
  function saveLocal() {
    if (submitting || pending) return;
    try {
      if (!currentHasContent()) { localStorage.removeItem(localKey); return; }
      var s = snapshot(); s.ts = Date.now();
      localStorage.setItem(localKey, JSON.stringify(s));
    } catch (e) { /* 저장소를 못 쓰는 환경 */ }
  }

  function scheduleServer() {
    clearTimeout(serverTimer);
    // 멈춘 뒤 5초, 그리고 연속 저장은 20초에 한 번까지만
    var wait = Math.max(5000, 20000 - (Date.now() - lastServerSave));
    serverTimer = setTimeout(function () { saveServer(false); }, wait);
  }

  function markChanged() {
    changedSinceServer = true;
    clearTimeout(localTimer);
    localTimer = setTimeout(saveLocal, 800);
    if (pending) { setStatus('임시저장 일시 중지 · 위 안내에서 불러오기/버리기를 먼저 골라 주세요'); return; }
    if (!sessionLost) { scheduleServer(); setStatus('작성 중…'); }
  }

  function saveServer(keepalive) {
    clearTimeout(serverTimer);
    if (submitting || pending || sessionLost || !changedSinceServer || !draftUrl) return Promise.resolve(false);
    var s = snapshot();
    changedSinceServer = false;
    setStatus('임시저장 중…');
    var fd = new FormData();
    fd.append('slot', slot); fd.append('title', s.title); fd.append('body', s.body); fd.append('mood', s.mood);
    fd.append('visibility', s.visibility); fd.append('diary_date', s.date); fd.append('csrf_token', csrf);
    return fetch(draftUrl, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: !!keepalive && s.body.length < 40000, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf } })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }).then(function (j) { j.status = r.status; return j; }); })
      .then(function (j) {
        if (j.ok) { serverFailed = false; lastServerSave = Date.now(); setStatus(j.saved ? '임시저장됨 ' + hhmm(new Date()) : ''); return true; }
        changedSinceServer = true; serverFailed = true;
        if (j.status === 413) { setStatus('글이 너무 길어 서버에는 저장되지 않아요 · 이 기기에는 저장됨'); return false; }
        setStatus('임시저장 실패 · 이 기기에는 저장됨');
        if (j.status === 401 || j.status === 403) ping(); else serverTimer = setTimeout(function () { saveServer(false); }, 30000);
        return false;
      })
      .catch(function () {
        changedSinceServer = true; serverFailed = true;
        setStatus('임시저장 실패 (연결 확인) · 이 기기에는 저장됨');
        serverTimer = setTimeout(function () { saveServer(false); }, 30000);
        return false;
      });
  }

  function setCsrf(t) {
    csrf = t; form.dataset.csrf = t;
    var h = form.querySelector('input[name=csrf_token]'); if (h) h.value = t;
  }
  function showLost() {
    if (!msg) return;
    msg.hidden = false; msg.className = 'msg'; msg.textContent = '로그인이 만료되었어요. 쓰던 글은 이 기기에 임시저장되어 있어요. 새 창에서 ';
    var a = document.createElement('a'); a.href = loginUrl; a.target = '_blank'; a.rel = 'noopener'; a.textContent = '다시 로그인';
    msg.appendChild(a); msg.appendChild(document.createTextNode('한 뒤 이 화면으로 돌아오면 이어서 저장할 수 있어요.'));
    lostShown = true;
  }
  function hideLost() { if (lostShown) { lostShown = false; say('', true); } }

  /** 세션 확인·갱신. true=로그인 중, false=로그인 만료, null=네트워크 오류 */
  function ping() {
    if (!pingUrl) return Promise.resolve(null);
    return fetch(pingUrl, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        lastPing = Date.now();
        if (j && j.member) {
          if (j.csrf) setCsrf(j.csrf);
          if (sessionLost) { sessionLost = false; hideLost(); }
          if (changedSinceServer && !pending) scheduleServer();
          return true;
        }
        sessionLost = true; showLost(); saveLocal();
        return false;
      })
      .catch(function () { return null; });
  }

  // ---- 불러오기 안내
  function applyDraft(o) {
    titleEl.value = o.title || '';
    if (o.date && dateEl && /^\d{4}-\d{2}-\d{2}$/.test(o.date) && (!dateEl.max || o.date <= dateEl.max)) dateEl.value = o.date;
    var m = form.querySelector('input[name=mood][value="' + (o.mood || '') + '"]'); if (m) m.checked = true;
    var v = form.querySelector('input[name=visibility][value="' + (o.visibility === 'public' ? 'public' : 'private') + '"]'); if (v) v.checked = true;
    quill.setContents(quill.clipboard.convert({ html: o.body || '' }), 'user');
  }

  function offerRestore() {
    if (!barEl) return;
    var server = null, local = null;
    try { server = JSON.parse(form.dataset.draft || 'null'); } catch (e) { server = null; }
    try { local = JSON.parse(localStorage.getItem(localKey) || 'null'); } catch (e) { local = null; }
    var floor = parseInt(form.dataset.diaryUpdated || '0', 10);   // 수정 화면: 글을 마지막으로 고친 시각보다 오래된 임시저장은 무시
    var cands = [];
    if (server && server.ts > floor) { server.src = '서버'; cands.push(server); }
    if (local && local.ts > floor) { local.src = '이 기기'; cands.push(local); }
    cands = cands.filter(meaningful).sort(function (a, b) { return b.ts - a.ts; });
    if (!cands.length) return;
    var pick = cands[0];
    var same = (pick.title || '').trim() === titleEl.value.trim() && plainOf(pick.body) === plainOf(quill.getSemanticHTML()) && imgCount(pick.body) === imgCount(quill.getSemanticHTML());
    if (same) return;   // 지금 화면과 같으면 물어볼 필요 없음

    var when = new Date(pick.ts);
    barEl.textContent = '';
    var t = document.createElement('span');
    t.textContent = '임시저장된 글이 있어요 · ' + when.getFullYear() + '.' + pad(when.getMonth() + 1) + '.' + pad(when.getDate()) + ' ' + hhmm(when) + ' (' + pick.src + ')';
    var b1 = document.createElement('button'); b1.type = 'button'; b1.className = 'btn sm'; b1.textContent = '불러오기';
    var b2 = document.createElement('button'); b2.type = 'button'; b2.className = 'btn sm ghost'; b2.textContent = '버리기';
    barEl.appendChild(t); barEl.appendChild(b1); barEl.appendChild(b2);
    barEl.hidden = false; pending = true;
    setStatus('임시저장 일시 중지 · 위 안내에서 불러오기/버리기를 먼저 골라 주세요');
    b1.addEventListener('click', function () {
      pending = false; barEl.hidden = true; applyDraft(pick); markChanged(); say('임시저장한 글을 불러왔어요.', true);
    });
    b2.addEventListener('click', function () {
      pending = false; barEl.hidden = true; setStatus('');
      try { localStorage.removeItem(localKey); } catch (e) { /* noop */ }
      if (server && draftDeleteUrl) {
        var fd = new FormData(); fd.append('slot', slot); fd.append('csrf_token', csrf);
        fetch(draftDeleteUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf } }).catch(function () { /* 다음에 다시 안내됨 */ });
      }
      if (changedSinceServer) scheduleServer();
    });
  }

  // 방금 저장을 마치고 온 화면이면, 이 기기에 남은 이전 임시저장 사본을 정리 (오류로 다시 열린 화면이면 그대로 둠)
  try { if (localStorage.getItem(submittedKey) === '1' && !form.dataset.error) { localStorage.removeItem(localKey); localStorage.removeItem(submittedKey); } } catch (e) { /* noop */ }
  offerRestore();

  titleEl.addEventListener('input', markChanged);
  form.addEventListener('change', function (e) { if (e.target && (e.target.name === 'mood' || e.target.name === 'visibility' || e.target.name === 'diary_date')) markChanged(); });
  setInterval(ping, 10 * 60 * 1000);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') { saveLocal(); saveServer(true); }
    else if (sessionLost || Date.now() - lastPing > 2 * 60 * 1000) ping();
  });
  window.addEventListener('pagehide', function () { saveLocal(); saveServer(true); });
  document.addEventListener('diary-ping', ping);   // 시험·점검용: 즉시 세션 확인

  // ---------------------------------------------------------------- 저장
  form.addEventListener('submit', function (e) {
    if (busy > 0) { e.preventDefault(); say('사진을 올리는 중이에요. 잠시만 기다려 주세요.'); return; }
    var empty = quill.getText().trim() === '' && !quill.root.querySelector('img, iframe');
    if (empty) { e.preventDefault(); say('내용을 입력하세요.'); quill.focus(); return; }
    if (maxLen && textLen() > maxLen) { e.preventDefault(); say('글이 너무 깁니다. (최대 ' + maxLen.toLocaleString() + '자)'); return; }
    // 오래 열어 둔 화면이면 먼저 세션·보안 토큰을 확인해, 만료됐다면 글이 날아가지 않게 막고 안내
    if (sessionLost || Date.now() - lastPing > 5 * 60 * 1000) {
      e.preventDefault();
      ping().then(function (ok) {
        if (ok === null) lastPing = Date.now();   // 네트워크 오류면 그냥 보내 봄
        if (ok !== false) form.requestSubmit();
      });
      return;
    }
    bodyField.value = quill.getSemanticHTML();
    submitting = true;
    clearTimeout(serverTimer); clearTimeout(localTimer);
    try { localStorage.setItem(submittedKey, '1'); } catch (err) { /* noop */ }
  });
  // ---- 카테고리 바로 추가: 이름을 적고 [등록] -> 서버에 만들고 목록에 넣은 뒤 선택
  (function () {
    var box = form.querySelector('.dcat'), sel = document.getElementById('catSelect'), inp = document.getElementById('catNew'), btn = document.getElementById('catAddBtn'), msg = document.getElementById('catMsg');
    if (!box || !sel || !inp || !btn) return;
    var url = box.dataset.url, busy = false, hint = msg ? msg.innerHTML : '';
    function say(text, bad) { if (!msg) return; msg.textContent = text; msg.className = 'cat-msg' + (bad ? ' bad' : ' ok'); }
    function add() {
      if (busy) return;
      var name = inp.value.replace(/\s+/g, ' ').trim();
      if (!name) { say('추가할 카테고리 이름을 입력하세요.', true); inp.focus(); return; }
      busy = true; btn.disabled = true;
      var fd = new FormData(); fd.append('name', name); fd.append('csrf_token', csrf);
      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf } })
        .then(function (r) { return r.json().catch(function () { return { ok: false, message: '응답을 읽지 못했어요. 다시 시도해 주세요.' }; }).then(function (j) { j._status = r.status; return j; }); })
        .then(function (j) {
          if (j && j.ok) {
            var opt = null, i;
            for (i = 0; i < sel.options.length; i++) if (sel.options[i].value === String(j.id)) { opt = sel.options[i]; break; }
            if (!opt) { opt = document.createElement('option'); opt.value = String(j.id); opt.textContent = j.name; sel.appendChild(opt); }
            sel.value = String(j.id);
            inp.value = '';
            say('"' + j.name + '" 카테고리를 추가하고 선택했어요. (' + j.count + '/' + j.max + ')', false);
          } else if (j && j.login) {
            say('로그인이 풀렸어요. 쓰던 글은 임시저장됩니다. 로그인 후 다시 시도해 주세요.', true);
          } else {
            say((j && j.message) || '추가하지 못했어요. 다시 시도해 주세요.', true);
          }
        })
        .catch(function () { say('네트워크 오류로 추가하지 못했어요. 다시 시도해 주세요.', true); })
        .then(function () { busy = false; btn.disabled = false; });
    }
    btn.addEventListener('click', add);
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); add(); } });   // 엔터는 글 저장이 아니라 카테고리 등록
    inp.addEventListener('input', function () { if (msg && msg.classList.contains('bad')) { msg.className = 'cat-msg'; msg.innerHTML = hint; } });
  })();

  window.addEventListener('beforeunload', function (e) {
    if (!submitting && (changedSinceServer || serverFailed)) { e.preventDefault(); e.returnValue = ''; }
  });
})();
