/* 프로필 아이콘: 올리기 전에 브라우저에서 가운데 정사각형으로 잘라 320px 로 줄여 보냅니다.
   서버의 업로드 한도(upload_max_filesize)가 작아도 큰 사진을 올릴 수 있고, 올리는 용량도 줄어듭니다.
   변환에 실패하면 원본 그대로 보내고, 서버가 한 번 더 검사해 160px 로 만듭니다. */
(function () {
  var form = document.querySelector('.icon-form');
  if (!form) return;
  var input = form.querySelector('input[type=file]');
  var btn = form.querySelector('button[type=submit]');
  var SIZE = 320;
  var busy = false;

  function say(msg) {
    var n = form.querySelector('.icon-msg');
    if (!n) { n = document.createElement('small'); n.className = 'icon-msg icon-note'; form.appendChild(n); }
    n.textContent = msg;
  }

  form.addEventListener('submit', function (e) {
    if (busy) { e.preventDefault(); return; }
    var f = input.files && input.files[0];
    if (!f || !window.DataTransfer || !window.URL || !HTMLCanvasElement.prototype.toBlob) return;   // 지원하지 않으면 그대로 전송
    if (f.type === 'image/png' || f.type === 'image/jpeg' || f.type === 'image/gif' || f.type === 'image/webp') {
      e.preventDefault();
      busy = true; btn.disabled = true; say('사진을 줄이는 중이에요…');
      var url = URL.createObjectURL(f);
      var img = new Image();
      img.onload = function () {
        try {
          var w = img.naturalWidth, h = img.naturalHeight, s = Math.min(w, h);
          if (!w || !h) throw new Error('size');
          var c = document.createElement('canvas');
          c.width = SIZE; c.height = SIZE;
          var g = c.getContext('2d');
          g.fillStyle = '#fff'; g.fillRect(0, 0, SIZE, SIZE);   // 투명 배경은 흰색으로 (JPEG 는 투명을 못 씀)
          g.drawImage(img, Math.floor((w - s) / 2), Math.floor((h - s) / 2), s, s, 0, 0, SIZE, SIZE);
          c.toBlob(function (blob) {
            URL.revokeObjectURL(url);
            if (blob) {
              var dt = new DataTransfer();
              dt.items.add(new File([blob], 'icon.jpg', { type: 'image/jpeg' }));
              input.files = dt.files;
            }
            form.submit();
          }, 'image/jpeg', 0.9);
        } catch (err) { URL.revokeObjectURL(url); form.submit(); }
      };
      img.onerror = function () { URL.revokeObjectURL(url); form.submit(); };   // 읽지 못하면 서버가 판단
      img.src = url;
    }
  });
})();
