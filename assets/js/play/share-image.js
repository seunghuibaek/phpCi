// 놀이터 → 게시판 공유 때 결과 이미지(심리테스트 카드·짤)를 함께 보내기
// 캔버스를 가로 1200px 이하 WebP(안 되면 JPEG)로 줄여 이 탭의 sessionStorage 에 잠깐 넣어 두면,
// 글쓰기 화면의 에디터(assets/js/diary/editor.js)가 같은 share 값일 때 사진 올리기로 본문 맨 위에 넣고 지웁니다.
// 로그인 화면을 거쳐도 같은 탭이면 남아 있고, 30분이 지나면 쓰지 않습니다. 서버에는 글쓰기에서 업로드할 때만 전송됩니다.
export const SHARE_IMAGE_KEY = 'play.shareImage';
const MAX_W = 1200;

/** @return {boolean} 저장했는지 */
export function stashShareImage(canvas, share) {
  try {
    if (!canvas || !canvas.width || !canvas.height) return false;
    let c = canvas;
    if (canvas.width > MAX_W) {
      c = document.createElement('canvas');
      c.width = MAX_W; c.height = Math.round(canvas.height * MAX_W / canvas.width);
      const x = c.getContext('2d');
      x.imageSmoothingQuality = 'high';
      x.drawImage(canvas, 0, 0, c.width, c.height);
    }
    let url = c.toDataURL('image/webp', 0.92);
    if (url.indexOf('data:image/webp') !== 0) url = c.toDataURL('image/jpeg', 0.92);
    sessionStorage.setItem(SHARE_IMAGE_KEY, JSON.stringify({ share, url, at: Date.now() }));
    return true;
  } catch (e) {
    return false;   // 저장 공간이 꽉 찼거나 막힌 환경: 글만 공유됨
  }
}
