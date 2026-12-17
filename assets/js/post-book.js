// 매거진 책 글(도서관 대출 순위): 소제목마다 카드로 묶고, 책 정보는 항목 줄·키워드 칩으로,
// 월별 표에는 막대 그래프를, 함께 빌린 책은 "책 이름 ··· 지은이" 줄로 보여 줌.
// 글 내용(DB)은 건드리지 않고 화면에서만 바꿈. 책 글이 아니면(표지 없음) 아무것도 안 함.
(function () {
  var art = document.querySelector('.pg-post article.post');
  var prose = art && art.querySelector('.prose');
  if (!prose || !art.querySelector('.cover-book')) return;
  art.classList.add('bk');

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  // 1) 소제목(h2)부터 다음 소제목·구분선 앞까지를 카드 하나로 묶음. 구분선 뒤(자료 출처)는 따로 박스
  var kids = Array.prototype.slice.call(prose.children);
  var sec = null, src = null;
  kids.forEach(function (n) {
    if (n.tagName === 'H2') {
      sec = el('section', 'bk-sec');
      prose.insertBefore(sec, n);
      sec.appendChild(n);
      src = null;
    } else if (n.tagName === 'HR') {
      n.remove();
      sec = null;
      src = el('div', 'bk-src');
      prose.appendChild(src);
    } else if (src) {
      src.appendChild(n);
    } else if (sec) {
      sec.appendChild(n);
    }
  });

  prose.querySelectorAll('.bk-sec').forEach(function (s) {
    var h = s.querySelector('h2');
    var title = h ? h.textContent : '';

    // 2) 책 정보: "지은이: 김애란" → 라벨/값 줄, 키워드 → 칩
    s.querySelectorAll(':scope > ul').forEach(function (ul) {
      var lis = ul.querySelectorAll(':scope > li');
      var specs = [], chips = null;
      for (var i = 0; i < lis.length; i++) {
        var st = lis[i].querySelector(':scope > strong');
        var m = st && lis[i].textContent.match(/^\s*([^:]{1,10}):\s*([\s\S]*)$/);
        if (!m) { specs = null; break; }
        if (m[1].trim() === '키워드') chips = m[2];
        else specs.push([m[1].trim(), m[2].trim()]);
      }
      if (specs && specs.length && lis.length === specs.length + (chips !== null ? 1 : 0)) {
        var box = el('div', 'bk-info');
        var dl = el('ul', 'bk-spec');
        specs.forEach(function (p) {
          var li = el('li');
          li.appendChild(el('span', 'bk-lbl', p[0]));
          li.appendChild(el('span', 'bk-val', p[1]));
          dl.appendChild(li);
        });
        box.appendChild(dl);
        if (chips) {
          var w = el('div', 'bk-chips');
          chips.split(/\s*·\s*/).forEach(function (c) {
            if (c) w.appendChild(el('span', 'bk-chip', c));
          });
          box.appendChild(w);
        }
        ul.replaceWith(box);
        return;
      }
      // 3) 함께 빌린 책: "『책』 · 지은이" → 양쪽 정렬 줄
      if (/함께 빌린|같이 빌린/.test(title)) {
        ul.classList.add('bk-rel');
        lis.forEach(function (li) {
          var t = li.textContent, k = t.lastIndexOf(' · ');
          if (k < 0) return;
          li.textContent = '';
          li.appendChild(el('span', 'bk-book', t.slice(0, k)));
          li.appendChild(el('strong', 'bk-by', t.slice(k + 3)));
        });
      }
    });

    // 4) 표: 첫 줄(가장 많이 빌린 쪽) 강조, 월별 표에는 막대 그래프 칸 추가
    s.querySelectorAll(':scope > table').forEach(function (tb) {
      var rows = tb.querySelectorAll('tbody tr');
      var heads = tb.querySelectorAll('thead th');
      if (heads.length === 2 && /^달|월/.test(heads[0].textContent.trim()) && rows.length) {
        var vals = [], max = 0;
        rows.forEach(function (r) {
          var v = parseInt((r.cells[1].textContent || '').replace(/[^\d]/g, ''), 10) || 0;
          vals.push(v);
          if (v > max) max = v;
        });
        var th = el('th', null, '추이');
        th.style.width = '40%';
        tb.querySelector('thead tr').appendChild(th);
        rows.forEach(function (r, i) {
          var td = el('td');
          var tr = el('div', 'bk-bar'), f = el('i');
          f.style.width = (max ? Math.round(vals[i] / max * 1000) / 10 : 0) + '%';
          if (vals[i] === max) { f.className = 'peak'; r.classList.add('top-row'); }
          tr.appendChild(f);
          td.appendChild(tr);
          r.appendChild(td);
        });
      } else if (heads.length === 3 && heads[0].textContent.trim() === '순위' && rows.length) {
        // 순위 열은 "그 연령·성별 안에서의 순위"라 줄 순서와 달라 헷갈림 → 연령·성별 칸에 작게 붙이고 열은 뺌
        tb.querySelectorAll('tr').forEach(function (r) {
          var rk = r.cells[0];
          if (r.parentNode.tagName === 'TBODY') {
            var n = parseInt(rk.textContent, 10);
            if (n) r.cells[1].appendChild(el('small', 'bk-rk', '그룹 내 ' + n + '위'));
          }
          r.removeChild(rk);
        });
        rows[0].classList.add('top-row');
      } else if (rows.length) {
        rows[0].classList.add('top-row');
      }
    });
  });
})();
