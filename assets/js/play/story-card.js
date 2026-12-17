// 게임 결과 이미지 (인스타그램 스토리 9:16, 1080x1920)
// views/play/_story_btn.php 가 만든 [data-story] 상자에 "📸 결과 이미지 만들기" 버튼을 그립니다.
// 이 브라우저에 저장된 최고 기록(localStorage 'play.{접두어}.{best|wins}.{매개변수}', util.js store())을 읽어 카드로 그리고,
// 휴대폰은 공유 창(인스타그램 스토리 등)으로, PC 는 PNG 파일로 저장합니다. 서버로는 아무것도 보내지 않아요.
const FONT = "'Pretendard Variable', Pretendard, 'Noto Sans KR', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif";
const EMOJI = '"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
const W = 1080, H = 1920;
// 인스타 스토리는 위쪽 약 250px(프로필·진행 막대), 아래쪽 약 300px(답장 칸)이 가려지므로 핵심 내용은 그 사이에

const TONES = {
  butter: ['#FFE9A8', '#FFB4A2'], sky: ['#BFE3FF', '#C9B8FF'], mint: ['#BDF2DA', '#9ED8FF'], peach: ['#FFD3B8', '#FF9FB0'],
  lav: ['#D9CCFF', '#9FC2FF'], rose: ['#FFC2D1', '#FFB38A'], default: ['#FFB199', '#F2684B'],
};

function roundRect(ctx, x, y, w, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
}

function fitFont(ctx, text, weight, max, maxW) {
  let s = max;
  do { ctx.font = `${weight} ${s}px ${FONT}`; s -= 4; } while (ctx.measureText(text).width > maxW && s > 40);
}

const pad2 = (n) => String(n).padStart(2, '0');

/** 단위별 표시: time 초 → mm:ss, ms, score 등 (서버 Game_records::format_value 와 같은 규칙) */
export function formatValue(unit, v) {
  v = Math.round(v);
  switch (unit) {
    case 'time': return v >= 3600 ? `${Math.floor(v / 3600)}:${pad2(Math.floor(v / 60) % 60)}:${pad2(v % 60)}` : `${pad2(Math.floor(v / 60))}:${pad2(v % 60)}`;
    case 'ms': return `${v.toLocaleString()}ms`;
    case 'score': return `${v.toLocaleString()}점`;
    case 'moves': return `${v.toLocaleString()}번 이동`;
    case 'tries': return `${v.toLocaleString()}번 만에`;
    case 'wins': return `${v.toLocaleString()}승`;
    case 'hits': return `${v.toLocaleString()}개 명중`;
    case 'cpm': return `${v.toLocaleString()}타`;
    default: return v.toLocaleString();
  }
}

/** 카드 그리기. o: { kicker, emoji, game, param, label, value, hint, date, site, url, tone } */
export function drawStoryCard(canvas, o) {
  canvas.width = W; canvas.height = H;
  const ctx = canvas.getContext('2d');
  const [c1, c2] = TONES[o.tone] || TONES.default;
  const g = ctx.createLinearGradient(0, 0, W, H);
  g.addColorStop(0, c1); g.addColorStop(1, c2);
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
  // 장식 원
  ctx.globalAlpha = 0.28; ctx.fillStyle = '#fff';
  ctx.beginPath(); ctx.arc(W - 90, 330, 300, 0, Math.PI * 2); ctx.fill();
  ctx.beginPath(); ctx.arc(70, H - 420, 340, 0, Math.PI * 2); ctx.fill();
  ctx.globalAlpha = 1;

  // 가운데 흰 카드 (스토리 UI 에 가리지 않는 영역)
  const cx = 80, cy = 330, cw = W - 160, ch = 1180;
  ctx.fillStyle = 'rgba(255,255,255,.92)';
  roundRect(ctx, cx, cy, cw, ch, 64); ctx.fill();
  ctx.textAlign = 'center';

  ctx.fillStyle = '#475569'; ctx.font = `700 42px ${FONT}`;
  ctx.fillText(o.kicker, W / 2, cy + 110);
  ctx.font = `190px ${EMOJI}`; ctx.fillText(o.emoji || '🎮', W / 2, cy + 340);
  ctx.fillStyle = '#0F172A'; fitFont(ctx, o.game, 900, 88, cw - 120); ctx.fillText(o.game, W / 2, cy + 480);
  if (o.param) {
    ctx.font = `700 44px ${FONT}`;
    const pw = ctx.measureText(o.param).width + 64;
    ctx.fillStyle = '#0F172A'; roundRect(ctx, W / 2 - pw / 2, cy + 520, pw, 76, 38); ctx.fill();
    ctx.fillStyle = '#fff'; ctx.fillText(o.param, W / 2, cy + 572);
  }
  ctx.fillStyle = '#64748B'; ctx.font = `700 44px ${FONT}`;
  ctx.fillText(o.label, W / 2, cy + 720);
  ctx.fillStyle = '#E11D48'; fitFont(ctx, o.value, 900, 170, cw - 100); ctx.fillText(o.value, W / 2, cy + 900);
  if (o.hint) { ctx.fillStyle = '#64748B'; ctx.font = `500 38px ${FONT}`; ctx.fillText(o.hint, W / 2, cy + 990); }
  ctx.fillStyle = '#94A3B8'; ctx.font = `500 36px ${FONT}`;
  ctx.fillText(o.date, W / 2, cy + 1090);

  // 아래: 도전 문구 + 주소 (답장 칸 위)
  ctx.fillStyle = '#0F172A'; ctx.font = `800 54px ${FONT}`;
  ctx.fillText('나도 도전해 보기 👉', W / 2, 1610);
  ctx.font = `700 44px ${FONT}`; ctx.fillStyle = 'rgba(15,23,42,.85)';
  fitFont(ctx, o.url, 700, 44, W - 160); ctx.fillText(o.url, W / 2, 1676);
  ctx.font = `600 34px ${FONT}`; ctx.fillStyle = 'rgba(15,23,42,.6)';
  ctx.fillText(o.site, W / 2, 1730);
  return canvas;
}

function kstDate() {
  const d = new Date(Date.now() + 9 * 3600 * 1000);
  return `${d.getUTCFullYear()}.${pad2(d.getUTCMonth() + 1)}.${pad2(d.getUTCDate())}`;
}

/** 이 게임의 저장된 기록들: [{ key, def, param, value }] */
function readRecords(cfg) {
  const out = [];
  try {
    for (let i = 0; i < localStorage.length; i++) {
      const k = localStorage.key(i);
      if (!k || k.indexOf('play.') !== 0) continue;
      const key = k.slice(5);
      for (const def of cfg.defs) {
        if (key !== def.prefix && key.indexOf(def.prefix + '.') !== 0) continue;
        const v = JSON.parse(localStorage.getItem(k));
        if (typeof v !== 'number' || !isFinite(v) || v <= 0) continue;
        out.push({ key, def, param: key === def.prefix ? '' : key.slice(def.prefix.length + 1), value: v });
      }
    }
  } catch (e) { /* 저장소를 못 쓰는 환경 */ }
  return out;
}

function paramLabel(cfg, def, p) {
  if (!p) return '';
  if (def.param === 'size') return `${p}×${p} 판`;
  if (def.param === 'disks') return `원판 ${p}개`;
  if (def.param === 'range') return `1~${p}`;
  const map = cfg.labels[def.param] || {};
  return map[p] || p;
}

function blobOf(canvas) { return new Promise((res) => canvas.toBlob(res, 'image/png')); }

/** 게시판 공유 글쓰기 화면(editor.js)이 같은 모양으로 그리도록 이 게임의 꾸밈 값을 이 탭에 기억 */
export const CARD_STYLE_KEY = 'play.cardStyle';
function rememberStyle(slug, cfg) {
  try { sessionStorage.setItem(CARD_STYLE_KEY, JSON.stringify({ slug, emoji: cfg.emoji, kicker: cfg.kicker, tone: cfg.tone })); } catch (e) { /* noop */ }
}

/** 글쓰기 화면용: 서버가 준 기록(card) + 기억해 둔 꾸밈으로 카드를 그린 canvas */
export function cardForShare(card) {
  let st = null;
  try { st = JSON.parse(sessionStorage.getItem(CARD_STYLE_KEY) || 'null'); } catch (e) { st = null; }
  if (!st || st.slug !== card.slug) st = {};
  return drawStoryCard(document.createElement('canvas'), {
    kicker: st.kicker || '🎮 놀이터', emoji: st.emoji || '🎮', game: card.game, param: card.param || '',
    label: card.label, value: card.value, hint: card.hint || '', date: kstDate(), site: card.site, url: card.url, tone: st.tone || '',
  });
}

function setup(box) {
  const cfg = JSON.parse(box.dataset.story);
  rememberStyle(cfg.slug, cfg);
  const btn = document.createElement('button');
  btn.type = 'button'; btn.className = 'btn ghost sm'; btn.textContent = '📸 결과 이미지 만들기 (인스타 스토리)';
  const panel = document.createElement('div'); panel.className = 'story-panel'; panel.hidden = true;
  box.append(btn, panel);

  btn.addEventListener('click', () => {
    panel.replaceChildren();
    const recs = readRecords(cfg);
    if (!recs.length) {
      const p = document.createElement('p'); p.className = 'note';
      p.textContent = '아직 이 브라우저에 저장된 기록이 없어요. 게임을 한 판 끝내면 최고 기록으로 이미지를 만들 수 있어요.';
      panel.append(p); panel.hidden = false; return;
    }
    // 지금 보고 있는 난이도와 같은 기록을 먼저
    const lv = cfg.level || '';
    recs.sort((a, b) => (b.param === lv) - (a.param === lv) || a.param.localeCompare(b.param, 'ko', { numeric: true }));
    const sel = document.createElement('select'); sel.className = 'story-sel';
    recs.forEach((r, i) => {
      const o = document.createElement('option'); o.value = String(i);
      o.textContent = `${paramLabel(cfg, r.def, r.param) || '기록'} · ${formatValue(r.def.unit, r.value)}`;
      sel.append(o);
    });
    const canvas = document.createElement('canvas'); canvas.className = 'story-canvas';
    const row = document.createElement('div'); row.className = 'story-row';
    const save = document.createElement('button'); save.type = 'button'; save.className = 'btn sm'; save.textContent = '이미지 저장';
    const share = document.createElement('button'); share.type = 'button'; share.className = 'btn sm ghost'; share.textContent = '인스타그램 등으로 공유';
    const msg = document.createElement('p'); msg.className = 'note story-msg';
    const draw = () => {
      const r = recs[+sel.value];
      drawStoryCard(canvas, {
        kicker: cfg.kicker, emoji: cfg.emoji, game: cfg.name, param: paramLabel(cfg, r.def, r.param),
        label: r.def.type === 'wins' ? '컴퓨터를 이긴 횟수' : '나의 최고 기록', value: formatValue(r.def.unit, r.value),
        hint: r.def.type === 'wins' ? '' : (r.def.dir === 'min' ? '작을수록 잘한 기록이에요' : ''), date: kstDate(), site: cfg.site, url: cfg.url, tone: cfg.tone,
      });
    };
    sel.addEventListener('change', draw);
    const fname = () => `${cfg.file}-${recs[+sel.value].param || 'record'}.png`;
    save.addEventListener('click', async () => {
      const b = await blobOf(canvas); if (!b) return;
      const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = fname();
      document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
      msg.textContent = '이미지를 저장했어요. 인스타그램 스토리에서 사진으로 올려 보세요.';
    });
    share.addEventListener('click', async () => {
      const b = await blobOf(canvas); if (!b) return;
      const file = new File([b], fname(), { type: 'image/png' });
      try { await navigator.share({ files: [file], title: cfg.name, text: `${cfg.name} 내 기록! ${cfg.url}` }); }
      catch (e) { if (e && e.name !== 'AbortError') msg.textContent = '공유하지 못했어요. "이미지 저장"으로 저장한 뒤 올려 주세요.'; }
    });
    const canFiles = (() => { try { return !!(navigator.canShare && navigator.canShare({ files: [new File([new Blob(['x'])], 'x.png', { type: 'image/png' })] })); } catch (e) { return false; } })();
    row.append(sel, save);
    if (canFiles) row.append(share);
    panel.append(row, canvas, msg);
    panel.hidden = false;
    const go = () => { draw(); canvas.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); };
    (document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(go, go);
  });
}

document.querySelectorAll('[data-story]').forEach(setup);
