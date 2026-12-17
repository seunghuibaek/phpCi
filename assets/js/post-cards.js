// 매거진: 사진 목록 카드의 제목 줄 앞 "· " 를 지우고, "장소:" "날씨:" 같은 앞머리를 굵게 보여 줌.
// 글 내용(DB)은 건드리지 않고 화면에서만 바꿈. 글자 노드만 다루므로 안전함.
(function () {
  document.querySelectorAll('.pg-post .prose > ul').forEach(function (ul) {
    if (!ul.querySelector('li > ul img')) return;
    ul.querySelectorAll(':scope > li').forEach(function (li) {
      var s = li.querySelector(':scope > strong');
      var t = s && s.nextSibling;
      if (t && t.nodeType === 3) t.nodeValue = t.nodeValue.replace(/^\s*·\s*/, '');
      li.querySelectorAll(':scope > ul > li').forEach(function (c) {
        var f = c.firstChild;
        if (!f || f.nodeType !== 3) return;
        var m = f.nodeValue.match(/^(장소|날씨|요약|문의|메모|특이 메모)\s*:\s*/);
        if (!m) return;
        var b = document.createElement('b');
        b.className = 'pc-lbl';
        b.textContent = m[1];
        f.nodeValue = f.nodeValue.slice(m[0].length);
        c.insertBefore(b, f);
      });
    });
  });
})();
