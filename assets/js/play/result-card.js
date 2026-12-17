// 로또·사다리 타기 결과 카드 + "놀이터 게시판에 공유" 연결
// 카드를 그려 sessionStorage 에 넣어 두면(share-image.js) 글쓰기 화면의 에디터가 본문 맨 위에 사진으로 올립니다.
import { stashShareImage } from './share-image.js';

const FONT = "'Pretendard Variable', Pretendard, 'Noto Sans KR', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif";
const EMOJI = '"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
const W = 1080, PAD = 64, INK = '#1F2430', MUTED = '#6B7280';
const TONES = { peach: ['#FFD3B8', '#FF9FB0'], butter: ['#FFE9A8', '#FFB4A2'], sky: ['#BFE3FF', '#C9B8FF'] };

function rr(ctx, x, y, w, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
}
function fit(ctx, text, weight, max, maxW) {
  let s = max;
  do { ctx.font = `${weight} ${s}px ${FONT}`; s -= 2; } while (ctx.measureText(text).width > maxW && s > 18);
}
const ballColor = (n) => (n <= 10 ? '#F2B705' : n <= 20 ? '#4FA8E0' : n <= 30 ? '#E8605A' : n <= 40 ? '#8E96A3' : '#58B368');

/** 공통 틀(배경·흰 카드·제목)을 그리고 본문을 시작할 y 를 돌려줌 */
function frame(canvas, o, bodyH) {
  const H = 70 + 250 + bodyH + 190 + 70;
  canvas.width = W; canvas.height = H;
  const ctx = canvas.getContext('2d');
  const [c1, c2] = TONES[o.tone] || TONES.peach;
  const g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, c1); g.addColorStop(1, c2);
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
  ctx.globalAlpha = 0.25; ctx.fillStyle = '#fff';
  ctx.beginPath(); ctx.arc(W - 40, 80, 220, 0, Math.PI * 2); ctx.fill();
  ctx.beginPath(); ctx.arc(30, H - 60, 260, 0, Math.PI * 2); ctx.fill();
  ctx.globalAlpha = 1;
  const cx = PAD, cy = 70, cw = W - PAD * 2, ch = H - 140;
  ctx.save(); ctx.shadowColor = 'rgba(31,36,48,.16)'; ctx.shadowBlur = 40; ctx.shadowOffsetY = 14;
  ctx.fillStyle = '#fff'; rr(ctx, cx, cy, cw, ch, 48); ctx.fill(); ctx.restore();
  const mid = W / 2; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
  let y = cy + 120;
  ctx.fillStyle = INK; fit(ctx, o.title, 800, 58, cw - 220); ctx.fillText(o.title, mid + 30, y);
  const tw = ctx.measureText(o.title).width;
  ctx.font = `400 58px ${EMOJI}`; ctx.fillText(o.emoji, mid + 30 - tw / 2 - 52, y);
  y += 56; ctx.fillStyle = MUTED; ctx.font = `500 32px ${FONT}`; ctx.fillText(o.date, mid, y);
  const fy = cy + ch - 118;
  ctx.fillStyle = '#EEF1F6'; ctx.fillRect(cx + 56, fy - 40, cw - 112, 2);
  ctx.fillStyle = INK; ctx.font = `700 34px ${FONT}`; ctx.fillText(o.foot, mid, fy + 14);
  ctx.fillStyle = MUTED; ctx.font = `500 28px ${FONT}`; ctx.fillText(`${o.site} · ${o.url}`, mid, fy + 62);
  return { ctx, mid, y: y + 70, cx, cw };
}

/** 로또: o.games = number[][] */
export function drawLottoCard(canvas, o) {
  const n = o.games.length, d = 88, gap = 12, rowH = d + 30;
  const f = frame(canvas, { ...o, title: '로또 번호 조합기', emoji: '🎱', foot: '재미로 뽑은 번호예요 · 당첨 확률은 모든 조합이 같아요' }, n * rowH);
  const { ctx } = f, rowW = 64 + 20 + 6 * d + 5 * gap, x0 = f.mid - rowW / 2;
  o.games.forEach((nums, i) => {
    const y = f.y + i * rowH;
    ctx.fillStyle = '#EEF1F6'; ctx.beginPath(); ctx.arc(x0 + 32, y + d / 2, 32, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = INK; ctx.font = `800 34px ${FONT}`; ctx.fillText('ABCDEFGHIJ'[i], x0 + 32, y + d / 2 + 12);
    nums.forEach((v, k) => {
      const x = x0 + 84 + k * (d + gap) + d / 2;
      ctx.fillStyle = ballColor(v); ctx.beginPath(); ctx.arc(x, y + d / 2, d / 2, 0, Math.PI * 2); ctx.fill();
      ctx.fillStyle = '#fff'; ctx.font = `800 40px ${FONT}`; ctx.fillText(String(v), x, y + d / 2 + 14);
    });
  });
  return canvas;
}

/** 사다리: o.rows = [{ name, result, color, win }] */
export function drawLadderCard(canvas, o) {
  const n = o.rows.length, rowH = 112;
  const f = frame(canvas, { ...o, title: '사다리 타기 결과', emoji: '🪜', foot: '나도 사다리 타 보기' }, n * rowH);
  const { ctx } = f, inner = f.cw - 112, x0 = f.cx + 56;
  o.rows.forEach((r, i) => {
    const y = f.y + i * rowH;
    ctx.fillStyle = r.win ? '#FFF3D6' : '#F4F6FA'; rr(ctx, x0, y, inner, rowH - 16, 28); ctx.fill();
    ctx.fillStyle = r.color || '#8E96A3'; ctx.beginPath(); ctx.arc(x0 + 52, y + (rowH - 16) / 2, 34, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = '#fff'; ctx.font = `800 34px ${FONT}`; ctx.textAlign = 'center'; ctx.fillText([...r.name][0] || '?', x0 + 52, y + (rowH - 16) / 2 + 12);
    ctx.textAlign = 'left'; ctx.fillStyle = INK; fit(ctx, r.name, 700, 38, 250); ctx.fillText(r.name, x0 + 106, y + (rowH - 16) / 2 + 13);
    ctx.fillStyle = MUTED; ctx.font = `700 36px ${FONT}`; ctx.fillText('→', x0 + 380, y + (rowH - 16) / 2 + 13);
    ctx.fillStyle = r.win ? '#B26A00' : INK; fit(ctx, r.result, 800, 40, inner - 460); ctx.fillText(r.result, x0 + 440, y + (rowH - 16) / 2 + 14);
    ctx.textAlign = 'center';
  });
  return canvas;
}

/**
 * 공유 링크 설정: a 는 views 가 그린 <a id="share" data-base data-member data-login hidden>.
 * share: 'test:lotto' 등, d: 본문에 넣을 줄들(서버가 다시 걸러 씀), draw: () => canvas
 */
export function bindShare(a, share, lines, draw) {
  if (!a) return;
  const qs = new URLSearchParams({ share, d: lines.join('\n') });
  const u = new URL(a.dataset.base + '?' + qs.toString(), location.origin);
  a.href = a.dataset.member === '1' ? u.href : (a.dataset.login || '/login') + '?next=' + encodeURIComponent(u.pathname + u.search);
  a.onclick = () => { try { const cv = draw(); if (cv) stashShareImage(cv, share); } catch (e) { /* 글만 공유 */ } };
  a.hidden = false;
}

export const cardMeta = () => {
  const t = new Date(), p = (n) => String(n).padStart(2, '0');
  return { date: `${t.getFullYear()}-${p(t.getMonth() + 1)}-${p(t.getDate())}`, site: document.title.split('|').pop().trim() || location.host, url: location.host + location.pathname, tone: 'peach' };
};
