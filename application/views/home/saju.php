<header class="sj-hero card">
  <p class="sj-lead">양력 생년월일을 입력하세요. 태어난 시간을 모르면 비워 두어도 됩니다. 이름을 함께 입력하면 이름의 기운도 풀이해 드려요. 두 사람 사이가 궁금하면 <a href="<?= site_url('saju/match') ?>">💞 사주 궁합</a>을 보세요.</p>
  <p class="sj-privacy">🔒 입력한 내용은 브라우저에서만 처리됩니다.</p>
</header>

<form id="f" class="sj-form card">
  <div class="sj-fields">
    <label>이름 (선택) <input type="text" id="name" maxlength="10" autocomplete="off" placeholder="예: 김하늘"></label>
    <label>생년월일 <input type="date" id="date" required min="1900-01-01" max="2100-12-31"></label>
    <label>태어난 시각 <input type="time" id="time"></label>
    <label>성별 (선택)
      <select id="gender"><option value="">선택 안 함</option><option value="m">남성</option><option value="f">여성</option></select>
    </label>
  </div>
  <button class="btn sj-submit" type="submit">풀이 보기</button>
</form>
<p id="err" role="alert"></p>

<section id="result" hidden>
  <h2 id="pillarsTitle">사주 여덟 글자</h2>
  <div id="pillars" class="pillars"></div>
  <h2>오늘의 운세</h2>
  <div id="daily"></div>
  <h2>오행 분포</h2>
  <div id="elements"></div>
  <div id="nameSec" hidden>
    <h2>이름과 별자리</h2>
    <div id="nameStory"></div>
  </div>
  <h2>나의 사주 이야기</h2>
  <div id="story"></div>
  <p><a class="btn" id="ny-link" href="<?= site_url('year/' . newyear_link()[0]) ?>">내 일간으로 <?= newyear_link()[0] ?> 신년운세 보기</a> <a class="btn ghost" href="<?= site_url('saju/match') ?>">💞 사주 궁합 보기</a></p>
  <p class="note">※ 한국 표준시 기준 양력 입력, 절기는 천문 계산으로 산출하여 절기 경계 ±15분 이내 출생은 오차가 있을 수 있습니다. 재미로 즐기는 콘텐츠입니다.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'saju', 'mode' => 'fortune', 'heading' => '운세를 봤다면 기분 전환도')); ?>

<script type="module">
import { calcSaju, ELEMENTS } from '<?= asset('assets/js/lib/saju.js') ?>';
import { generateStory } from '<?= asset('assets/js/lib/story.js') ?>';
import { kstToday, renderPersonalHTML } from '<?= asset('assets/js/lib/daily.js') ?>';
import { nameReading } from '<?= asset('assets/js/lib/name.js') ?>';
import { signOf } from '<?= asset('assets/js/lib/sign.js') ?>';

const $ = (id) => document.getElementById(id);
const COLOR = { 목: 'var(--wood)', 화: 'var(--fire)', 토: 'var(--earth)', 금: 'var(--metal)', 수: 'var(--water)' };

function el(tag, cls, text) {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;
  return e;
}
function pillarCard(label, p) {
  const c = el('div', 'pcard');
  c.appendChild(el('div', 'plabel', label));
  c.appendChild(el('div', 'phanja', p ? p.hanja : '？？'));
  c.appendChild(el('div', 'pname', p ? p.name : '시각 미입력'));
  return c;
}

$('f').addEventListener('submit', (ev) => {
  ev.preventDefault();
  $('err').textContent = '';
  try {
    const [y, m, d] = $('date').value.split('-').map(Number);
    const t = $('time').value;
    const input = t ? { year: y, month: m, day: d, hour: Number(t.slice(0, 2)), minute: Number(t.slice(3, 5)) } : { year: y, month: m, day: d };
    const r = calcSaju(input);
    const g = $('gender').value;
    const gender = g === 'm' || g === 'f' ? g : undefined;
    const name = $('name').value.trim();
    $('pillarsTitle').textContent = name ? `${name}님의 사주 여덟 글자` : '사주 여덟 글자';
    $('daily').innerHTML = renderPersonalHTML(r, kstToday(), gender);

    $('pillars').replaceChildren(pillarCard('시주', r.hour), pillarCard('일주', r.day), pillarCard('월주', r.month), pillarCard('년주', r.year));

    const total = Object.values(r.elementCount).reduce((a, b) => a + b, 0);
    const es = $('elements'); es.replaceChildren();
    for (const e of ELEMENTS) {
      const n = r.elementCount[e];
      const row = el('div', 'erow');
      row.appendChild(el('span', 'ename', `${e} ${n}`));
      const bar = el('span', 'ebar'), fill = el('span', 'efill');
      fill.style.width = `${(n / total) * 100}%`; fill.style.background = COLOR[e];
      bar.appendChild(fill); row.appendChild(bar); es.appendChild(row);
    }

    const st = $('story'); st.replaceChildren();
    for (const s of generateStory(r, gender)) {
      const sec = el('div', 'card story');
      sec.appendChild(el('h3', undefined, s.heading));
      sec.appendChild(el('p', undefined, s.body));
      st.appendChild(sec);
    }
    const sign = signOf(m, d);
    const ns = $('nameStory'); ns.replaceChildren();
    const sec0 = el('div', 'card story');
    sec0.appendChild(el('h3', undefined, `태어난 별자리: ${sign.symbol} ${sign.name}`));
    sec0.appendChild(el('p', undefined, `양력 생일 기준 ${sign.name}(${sign.period})입니다. ${sign.trait} 오늘의 별자리 운세는 오늘의 운세 페이지에서 볼 수 있어요.`));
    ns.appendChild(sec0);
    for (const s of (name ? nameReading(name, r) : [])) {
      const sec = el('div', 'card story');
      sec.appendChild(el('h3', undefined, s.heading));
      sec.appendChild(el('p', undefined, s.body));
      ns.appendChild(sec);
    }
    $('nameSec').hidden = false;
    $('ny-link').href = '<?= site_url('year/' . newyear_link()[0] . '/day') ?>/' + ['gap', 'eul', 'byeong', 'jeong', 'mu', 'gi', 'gyeong', 'sin', 'im', 'gye'][r.day.stem];
    $('result').hidden = false;
  } catch (e) {
    $('err').textContent = e instanceof Error ? e.message : '입력을 확인해 주세요.';
    $('result').hidden = true;
  }
});
</script>
