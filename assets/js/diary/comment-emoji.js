// 댓글 입력칸에 이모티콘 버튼 붙이기 (에디터와 같은 선택창 emoji-picker.js 를 씀)
// form.dc-form 안의 textarea[name=body] 아래에 "😊 이모티콘" 버튼을 넣고, 고른 이모티콘을 커서 위치에 끼워 넣습니다.
(function () {
  'use strict';
  if (!window.EmojiPicker) return;
  Array.prototype.forEach.call(document.querySelectorAll('form.dc-form[data-emoji-url]'), function (form) {
    var ta = form.querySelector('textarea[name=body]');
    if (!ta || form.querySelector('.dc-emoji-btn')) return;

    var wrap = document.createElement('div');
    wrap.className = 'dc-emoji-wrap';
    var bar = document.createElement('div');
    bar.className = 'dc-emojibar';
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'btn ghost sm dc-emoji-btn';
    btn.textContent = '😊 이모티콘'; btn.title = '이모티콘 넣기'; btn.setAttribute('aria-label', '이모티콘 넣기');
    bar.appendChild(btn);
    ta.parentNode.insertBefore(wrap, ta);
    wrap.appendChild(ta); wrap.appendChild(bar);

    var range = null;
    var picker = window.EmojiPicker({
      url: form.dataset.emojiUrl, button: btn, container: wrap,
      onOpen: function () { range = { s: ta.selectionStart, e: ta.selectionEnd }; },
      onEscape: function () { ta.focus(); },
      onPick: function (text) {
        var at = range ? range.s : ta.value.length, to = range ? range.e : at;
        var next = ta.value.slice(0, at) + text + ta.value.slice(to);
        var max = ta.maxLength > 0 ? ta.maxLength : 0;
        if (max && next.length > max) return;   // 글자 수 한도를 넘으면 넣지 않음
        ta.value = next;
        range = { s: at + text.length, e: at + text.length };
        ta.dispatchEvent(new Event('input', { bubbles: true }));
      },
    });
    btn.addEventListener('click', function () { picker.toggle(); });
  });
})();
