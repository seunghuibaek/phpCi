/* 세로 포스터나 칸보다 작은 사진은 자르지 않고 가운데에 놓고, 빈 곳은 같은 사진을 흐리게 채운다 */
(function () {
  var img = document.querySelector('.fest-hero .hero');
  if (!img) return;
  function fit() {
    var box = img.parentNode, w = img.naturalWidth, h = img.naturalHeight;
    if (!w || (w > h * 1.2 && w >= box.clientWidth)) return;
    var bg = document.createElement('img');
    bg.className = 'fest-hero-bg';
    bg.alt = '';
    bg.referrerPolicy = 'no-referrer';
    bg.src = img.currentSrc || img.src;
    box.insertBefore(bg, img);
    box.classList.add('is-fit');
  }
  if (img.complete) fit();
  else img.addEventListener('load', fit);
})();
