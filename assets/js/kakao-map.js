// 페이지 안 카카오맵: [data-kmap] 상자(views/partials/kakao_map.php)에 지도 + 위치 핀 + 장소 이름을 그립니다.
//  - 키: <body data-kakao-map-key> (관리자 > 설정의 "카카오맵 - JavaScript 키", 지도 전용).
//        비어 있으면 <body data-kakao-key> (카카오톡 공유 키)를 씀
//  - 카카오 개발자 콘솔에서 이 앱의 카카오맵 사용 설정이 켜져 있고, 플랫폼 > Web 에 사이트 도메인이 등록돼 있어야 합니다.
//  - 지도가 화면 가까이 왔을 때만 SDK 를 불러옵니다. 키가 없거나 불러오지 못하면 상자를 숨기고(아래 지도 링크는 그대로) 끝.
//  - 휴대폰 스크롤이 지도에 걸리지 않도록 처음엔 고정, 지도를 누르면 움직이기·확대가 켜집니다.
const KEY = document.body.dataset.kakaoMapKey || document.body.dataset.kakaoKey || '';
const boxes = [...document.querySelectorAll('[data-kmap]')];

let sdk = null;
function loadSdk() {
  if (sdk) return sdk;
  sdk = new Promise((resolve, reject) => {
    const s = document.createElement('script');
    s.src = 'https://dapi.kakao.com/v2/maps/sdk.js?autoload=false&appkey=' + encodeURIComponent(KEY);
    s.onload = () => (window.kakao && kakao.maps ? kakao.maps.load(() => resolve(kakao.maps)) : reject(new Error('no kakao.maps')));
    s.onerror = () => reject(new Error('카카오맵을 불러오지 못했어요'));
    document.head.appendChild(s);
  });
  return sdk;
}

function draw(box, maps) {
  const lat = parseFloat(box.dataset.lat), lng = parseFloat(box.dataset.lng);
  const name = box.dataset.name || '';
  const canvas = box.querySelector('.kmap-canvas');
  const pos = new maps.LatLng(lat, lng);
  const map = new maps.Map(canvas, { center: pos, level: 4 });
  map.setDraggable(false); map.setZoomable(false);
  new maps.Marker({ map, position: pos, title: name });
  if (name) {
    const tag = document.createElement('div'); tag.className = 'kmap-tag'; tag.textContent = name;
    new maps.CustomOverlay({ map, position: pos, content: tag, yAnchor: 2.6 });
  }
  map.addControl(new maps.ZoomControl(), maps.ControlPosition.RIGHT);
  const hint = box.querySelector('.kmap-hint');
  const unlock = () => {
    map.setDraggable(true); map.setZoomable(true);
    box.classList.add('is-live'); if (hint) hint.hidden = true;
  };
  canvas.addEventListener('click', unlock, { once: true });
  canvas.addEventListener('touchend', unlock, { once: true });
  // 상자 크기가 바뀌면(화면 회전 등) 다시 가운데로
  if ('ResizeObserver' in window) new ResizeObserver(() => { map.relayout(); map.setCenter(pos); }).observe(canvas);
}

function start(box) {
  loadSdk().then((maps) => draw(box, maps)).catch(() => { box.hidden = true; });
}

if (!KEY) boxes.forEach((b) => { b.hidden = true; });
else if ('IntersectionObserver' in window) {
  const io = new IntersectionObserver((ents) => ents.forEach((e) => { if (e.isIntersecting) { io.unobserve(e.target); start(e.target); } }), { rootMargin: '300px' });
  boxes.forEach((b) => io.observe(b));
} else boxes.forEach(start);
