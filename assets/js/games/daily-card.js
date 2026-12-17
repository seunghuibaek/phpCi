// 데일리 퀴즈 결과 카드 (가로 1080px, 세로는 내용에 맞춰 늘어남)
// "💬 놀이터에 인증하기"를 누르면 이 카드를 그려 sessionStorage 에 넣고(play/share-image.js), 글쓰기 화면의 에디터가 본문 맨 위에 사진으로 올립니다.
// 정답은 그리지 않아요: 워들·사자성어는 글자 없이 색 칸만, 힌트형은 ✓/✕ 표시와 시도 횟수만 보여 줍니다.
const FONT = "'Pretendard Variable', Pretendard, 'Noto Sans KR', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif";
const EMOJI = '"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
const W = 1080, PAD = 64;
const TONES = { butter: ['#FFE9A8', '#FFB4A2'], sky: ['#BFE3FF', '#C9B8FF'], mint: ['#BDF2DA', '#9ED8FF'], peach: ['#FFD3B8', '#FF9FB0'], lav: ['#D9CCFF', '#9FC2FF'], rose: ['#FFC2D1', '#FFB38A'] };
const TILE = { g: '#4DAA73', y: '#E9B93C', x: '#B4BBC7' };
const INK = '#1F2430', MUTED = '#6B7280';

function rr(ctx, x, y, w, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
}
function fit(ctx, text, weight, max, maxW) {
  let s = max;
  do { ctx.font = `${weight} ${s}px ${FONT}`; s -= 2; } while (ctx.measureText(text).width > maxW && s > 20);
}

/**
 * o: { emoji, title, no, date, win, headline, tone, site, url,
 *      tiles?: ['g'|'y'|'x'][][] + cols (칸 수), marks?: boolean[] + total (힌트형), big?: 문자열(초성), question?: 문구 }
 */
export function drawDailyCard(canvas, o) {
  const inner = W - PAD * 2 - 80;          // 흰 카드 안쪽 폭
  // ---- 본문 높이 계산
  let bodyH = 0, tile = 0, gap = 16;
  if (o.tiles && o.tiles.length) {
    tile = Math.min(132, Math.floor((inner - gap * (o.cols - 1)) / o.cols));
    bodyH = o.tiles.length * tile + (o.tiles.length - 1) * gap;
  } else {
    bodyH = (o.big ? 190 : 0) + (o.question && !o.big ? 90 : 0) + 120;
  }
  const H = 150 + 330 + bodyH + 250;
  canvas.width = W; canvas.height = H;
  const ctx = canvas.getContext('2d');
  const [c1, c2] = TONES[o.tone] || TONES.mint;
  const g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, c1); g.addColorStop(1, c2);
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
  ctx.globalAlpha = 0.25; ctx.fillStyle = '#fff';
  ctx.beginPath(); ctx.arc(W - 40, 80, 220, 0, Math.PI * 2); ctx.fill();
  ctx.beginPath(); ctx.arc(30, H - 60, 260, 0, Math.PI * 2); ctx.fill();
  ctx.globalAlpha = 1;
  // 흰 카드
  const cx = PAD, cy = 70, cw = W - PAD * 2, ch = H - 140;
  ctx.save(); ctx.shadowColor = 'rgba(31,36,48,.16)'; ctx.shadowBlur = 40; ctx.shadowOffsetY = 14;
  ctx.fillStyle = '#fff'; rr(ctx, cx, cy, cw, ch, 48); ctx.fill(); ctx.restore();

  const mid = W / 2; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
  let y = cy + 120;
  // 제목
  ctx.fillStyle = INK; fit(ctx, o.title, 800, 58, inner - 90); ctx.fillText(o.title, mid + 30, y);
  const tw = ctx.measureText(o.title).width;
  ctx.font = `400 58px ${EMOJI}`; ctx.fillText(o.emoji, mid + 30 - tw / 2 - 52, y);
  y += 56;
  ctx.fillStyle = MUTED; ctx.font = `500 32px ${FONT}`; ctx.fillText(`#${o.no} · ${o.date}`, mid, y);
  // 결과 문구
  y += 112;
  ctx.fillStyle = o.win ? '#2F8F5B' : '#D9534F'; fit(ctx, o.headline, 800, 76, inner); ctx.fillText(o.headline, mid, y);
  y += 56;

  // 본문
  if (o.tiles && o.tiles.length) {
    const rowW = o.cols * tile + (o.cols - 1) * gap, x0 = mid - rowW / 2;
    o.tiles.forEach((row, r) => row.forEach((k, c) => {
      ctx.fillStyle = TILE[k] || TILE.x; rr(ctx, x0 + c * (tile + gap), y + r * (tile + gap), tile, tile, 22); ctx.fill();
    }));
    y += bodyH;
  } else {
    if (o.big) {
      ctx.fillStyle = '#F4F6FA'; rr(ctx, cx + 56, y, cw - 112, 150, 28); ctx.fill();
      ctx.fillStyle = INK; fit(ctx, o.big, 800, 84, cw - 190); ctx.fillText(o.big, mid, y + 104);
      y += 190;
    } else if (o.question) {
      ctx.fillStyle = MUTED; ctx.font = `600 36px ${FONT}`; ctx.fillText(o.question, mid, y + 54); y += 90;
    }
    const n = o.total, d = Math.min(96, Math.floor((inner - 18 * (n - 1)) / n)), rowW = n * d + (n - 1) * 18, x0 = mid - rowW / 2, my = y + 30;
    for (let i = 0; i < n; i++) {
      const used = i < o.marks.length, ok = used && o.marks[i], x = x0 + i * (d + 18);
      ctx.fillStyle = !used ? '#E9ECF1' : ok ? TILE.g : '#E5675F';
      ctx.beginPath(); ctx.arc(x + d / 2, my + d / 2, d / 2, 0, Math.PI * 2); ctx.fill();
      if (used) { ctx.fillStyle = '#fff'; ctx.font = `800 ${Math.round(d * 0.5)}px ${FONT}`; ctx.fillText(ok ? '✓' : '✕', x + d / 2, my + d / 2 + d * 0.18); }
    }
    y += 120;
  }
  // 아래쪽: 안내 + 주소
  const fy = cy + ch - 118;
  ctx.fillStyle = '#EEF1F6'; ctx.fillRect(cx + 56, fy - 40, cw - 112, 2);
  ctx.fillStyle = INK; ctx.font = `700 34px ${FONT}`; ctx.fillText('정답은 숨겨 뒀어요. 오늘 문제 나도 풀어 보기', mid, fy + 14);
  ctx.fillStyle = MUTED; ctx.font = `500 28px ${FONT}`; ctx.fillText(`${o.site} · ${o.url}`, mid, fy + 62);
  return canvas;
}
