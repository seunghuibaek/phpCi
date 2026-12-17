// 결과 카드(공유용 이미지) 그리기: canvas 1080x1350
const FONT = "'Noto Sans KR', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif";

export function wrapLines(ctx, text, maxW) {
  const lines = []; let cur = '';
  for (const ch of text) {
    if (ctx.measureText(cur + ch).width > maxW && cur) { lines.push(cur); cur = ch.trim() === '' ? '' : ch; } else cur += ch;
  }
  if (cur) lines.push(cur);
  return lines;
}

function roundRect(ctx, x, y, w, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
}

export function drawResultCard(canvas, o) {
  const W = 1080, H = 1350;
  canvas.width = W; canvas.height = H;
  const ctx = canvas.getContext('2d');
  const g = ctx.createLinearGradient(0, 0, W, H);
  g.addColorStop(0, o.colors[0]); g.addColorStop(1, o.colors[1]);
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
  // 장식 원
  ctx.globalAlpha = 0.35; ctx.fillStyle = '#fff';
  ctx.beginPath(); ctx.arc(W - 120, 140, 220, 0, Math.PI * 2); ctx.fill();
  ctx.beginPath(); ctx.arc(80, H - 200, 260, 0, Math.PI * 2); ctx.fill();
  ctx.globalAlpha = 1;
  // 흰 카드
  ctx.fillStyle = 'rgba(255,255,255,.88)';
  roundRect(ctx, 70, 110, W - 140, H - 220, 56); ctx.fill();

  ctx.textAlign = 'center'; ctx.fillStyle = '#334155';
  ctx.font = `700 40px ${FONT}`; ctx.fillText(o.kicker, W / 2, 210);
  ctx.font = `200px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif`;
  ctx.fillText(o.emoji, W / 2, 450);
  if (o.code) { ctx.fillStyle = '#2563EB'; ctx.font = `900 56px ${FONT}`; ctx.fillText(o.code, W / 2, 540); }
  ctx.fillStyle = '#0F172A'; ctx.font = `900 62px ${FONT}`;
  let y = o.code ? 630 : 560;
  wrapLines(ctx, o.title, 860).forEach((l) => { ctx.fillText(l, W / 2, y); y += 80; });
  ctx.fillStyle = '#475569'; ctx.font = `500 40px ${FONT}`;
  y += 20;
  wrapLines(ctx, o.summary, 820).forEach((l) => { ctx.fillText(l, W / 2, y); y += 58; });
  // 태그
  y += 30;
  ctx.font = `700 34px ${FONT}`;
  const tags = o.tags || [];
  const widths = tags.map((t) => ctx.measureText(t).width + 56);
  let x = (W - (widths.reduce((a, b) => a + b, 0) + 20 * (tags.length - 1))) / 2;
  tags.forEach((t, i) => {
    ctx.fillStyle = '#DBEAFE'; roundRect(ctx, x, y - 44, widths[i], 66, 33); ctx.fill();
    ctx.fillStyle = '#1D4ED8'; ctx.fillText(t, x + widths[i] / 2, y);
    x += widths[i] + 20;
  });
  ctx.fillStyle = '#64748B'; ctx.font = `500 32px ${FONT}`;
  ctx.fillText(o.footer, W / 2, H - 150);
}

export function downloadCanvas(canvas, filename) {
  canvas.toBlob((blob) => {
    if (!blob) return;
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob); a.download = filename;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 2000);
  }, 'image/png');
}
