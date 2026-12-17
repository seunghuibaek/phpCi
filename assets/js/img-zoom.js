(function () {
  var targets = document.querySelectorAll('.pg-show .sdetail .poster, .pg-show .intro-imgs img, .pg-place .dcard .hero, .pg-place .fest-intro .hero, .pg-exhibit .exd-img img, .pg-post .cover img');
  if (!targets.length) return;
  var box = null, big = null, last = null;
  function build() {
    box = document.createElement('div');
    box.className = 'imgzoom';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.hidden = true;
    box.innerHTML = '<button type="button" class="imgzoom-x" aria-label="닫기">&times;</button><div class="imgzoom-body"><img alt="" referrerpolicy="no-referrer"></div>';
    big = box.querySelector('img');
    box.addEventListener('click', function (e) { if (e.target !== big) close(); });
    document.body.appendChild(box);
  }
  function open(img) {
    if (!box) build();
    last = img;
    big.src = img.currentSrc || img.src;
    big.alt = img.alt || '';
    box.hidden = false;
    document.documentElement.classList.add('imgzoom-open');
    box.querySelector('.imgzoom-x').focus();
  }
  function close() {
    if (!box || box.hidden) return;
    box.hidden = true;
    big.removeAttribute('src');
    document.documentElement.classList.remove('imgzoom-open');
    if (last) last.focus();
  }
  Array.prototype.forEach.call(targets, function (img) {
    img.classList.add('zoomable');
    img.tabIndex = 0;
    img.setAttribute('role', 'button');
    img.title = '클릭하면 원본 크기로 볼 수 있어요';
    img.addEventListener('click', function () { open(img); });
    img.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(img); }
    });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
