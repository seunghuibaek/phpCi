// 공유 버튼: [data-share-bar] 요소(views/partials/share_bar.php)나 renderShare() 로 만든 상자에
// 카카오톡 · 기기 공유(모바일) · 링크 복사 · X · 페이스북 버튼을 그립니다.
//  - 카카오톡: 관리자 > 설정의 "카카오톡 공유 - JavaScript 키"가 있을 때만(<body data-kakao-key>).
//    Kakao.Share.sendScrap 은 공유할 주소의 og 태그(제목·설명·이미지)를 카카오가 직접 읽어 미리보기를 만듭니다.
//  - SDK 는 버튼을 누를 때 처음 한 번만 불러옵니다. 버전은 카카오 개발자 문서(JavaScript SDK 다운로드)에서 확인해 바꾸세요.
const KAKAO_SDK = 'https://t1.kakaocdn.net/kakao_js_sdk/2.7.4/kakao.min.js';
const KAKAO_KEY = document.body.dataset.kakaoKey || '';

let kakaoReady = null;
function loadKakao() {
  if (kakaoReady) return kakaoReady;
  kakaoReady = new Promise((resolve, reject) => {
    if (window.Kakao) return resolve(window.Kakao);
    const s = document.createElement('script');
    s.src = KAKAO_SDK; s.crossOrigin = 'anonymous';
    s.onload = () => (window.Kakao ? resolve(window.Kakao) : reject(new Error('no Kakao')));
    s.onerror = () => { kakaoReady = null; reject(new Error('카카오 SDK를 불러오지 못했어요')); };
    document.head.appendChild(s);
  }).then((K) => { if (!K.isInitialized()) K.init(KAKAO_KEY); return K; });
  return kakaoReady;
}

async function copy(text) {
  if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
  const t = document.createElement('textarea');
  t.value = text; t.setAttribute('readonly', ''); t.style.cssText = 'position:fixed;opacity:0';
  document.body.appendChild(t); t.select();
  try { document.execCommand('copy'); } finally { t.remove(); }
}

// 버튼 아이콘 (고정 SVG 문자열이라 innerHTML 로 넣어도 안전)
const ICONS = {
  kakao: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3C6.477 3 2 6.477 2 10.75c0 2.748 1.825 5.162 4.573 6.53-.146.535-.942 3.443-.974 3.665 0 0-.02.164.087.227.107.063.233.014.233.014.308-.043 3.568-2.333 4.132-2.732.617.087 1.253.133 1.916.133 5.523 0 10-3.477 10-7.75S17.523 3 12 3z"/></svg>',
  native: '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/><circle cx="18" cy="5" r="3.2" fill="currentColor"/><circle cx="6" cy="12" r="3.2" fill="currentColor"/><circle cx="18" cy="19" r="3.2" fill="currentColor"/></svg>',
  copy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
  x: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
  fb: '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>',
};

function btn(label, cls, onClick, title) {
  const b = document.createElement('button');
  b.type = 'button'; b.className = 'share-btn ' + cls;
  const ico = document.createElement('span');
  ico.className = 'share-ico'; ico.innerHTML = ICONS[cls] || '';
  const txt = document.createElement('span');
  txt.className = 'share-txt'; txt.textContent = label;
  b.append(ico, txt);
  if (title) { b.title = title; b.setAttribute('aria-label', title); }
  b.addEventListener('click', onClick);
  return b;
}

function flash(b, msg) {
  const t = b.querySelector('.share-txt');
  const old = t.textContent;
  t.textContent = msg; b.disabled = true;
  setTimeout(() => { t.textContent = old; b.disabled = false; }, 1800);
}

/** box 에 공유 버튼을 그림. opts: { url, title, text, label } */
export function renderShare(box, opts = {}) {
  const url = new URL(opts.url || location.href, location.href).href;
  const title = opts.title || document.title;
  const text = opts.text || '';
  box.classList.add('share-bar');
  box.textContent = '';
  if (opts.label !== '') {
    const h = document.createElement('span');
    h.className = 'share-label'; h.textContent = opts.label || '친구에게 공유하기';
    box.appendChild(h);
  }
  const row = document.createElement('div');
  row.className = 'share-row';
  if (KAKAO_KEY) {
    row.appendChild(btn('카카오톡', 'kakao', async (e) => {
      const b = e.currentTarget;
      try { (await loadKakao()).Share.sendScrap({ requestUrl: url }); }
      catch (err) { await copy(url).catch(() => {}); flash(b, '링크를 복사했어요'); }
    }, '카카오톡으로 공유'));
  }
  if (navigator.share) {
    row.appendChild(btn('공유하기', 'native', async () => {
      try { await navigator.share({ title, text, url }); } catch (_) { /* 사용자가 닫음 */ }
    }));
  }
  row.appendChild(btn('링크 복사', 'copy', async (e) => {
    const b = e.currentTarget;
    try { await copy(url); flash(b, '복사했어요!'); } catch (_) { prompt('아래 주소를 복사하세요', url); }
  }));
  const open = (href) => window.open(href, '_blank', 'noopener,width=600,height=520');
  row.appendChild(btn('X', 'x', () => open('https://twitter.com/intent/tweet?' + new URLSearchParams({ text: text ? `${title} - ${text}` : title, url })), 'X(트위터)에 공유'));
  row.appendChild(btn('페이스북', 'fb', () => open('https://www.facebook.com/sharer/sharer.php?' + new URLSearchParams({ u: url })), '페이스북에 공유'));
  box.appendChild(row);
  return box;
}

document.querySelectorAll('[data-share-bar]').forEach((el) => {
  renderShare(el, { url: el.dataset.url, title: el.dataset.title, text: el.dataset.text, label: el.dataset.label });
});
