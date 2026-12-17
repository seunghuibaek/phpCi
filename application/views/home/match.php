<header class="sj-hero card">
  <h1>💞 사주 궁합</h1>
  <p class="sj-lead">두 사람의 양력 생년월일로 연인·친구·직장 동료·부모와 자녀 사이를 살펴봐요. 태어난 시간을 모르면 비워 두세요.</p>
  <p class="sj-privacy">🔒 입력한 내용은 브라우저에서만 계산해요. 서버에 보내거나 저장하지 않고, 공유 링크에도 담기지 않아요.</p>
</header>

<form id="mf" class="sj-form card">
  <span class="sj-lbl" id="kind-lbl">어떤 사이인가요</span>
  <div class="sj-pills" role="radiogroup" aria-labelledby="kind-lbl">
    <?php foreach (array('love' => '연인·부부', 'friend' => '친구', 'work' => '직장 동료', 'family' => '부모·자녀') as $kv => $kl): ?>
    <button type="button" class="sj-pill<?= $kv === 'love' ? ' active' : '' ?>" role="radio" aria-checked="<?= $kv === 'love' ? 'true' : 'false' ?>" data-kind="<?= $kv ?>"><?= e($kl) ?></button>
    <?php endforeach; ?>
  </div>
  <input type="hidden" id="kind" value="love">
  <div class="sj-persons">
    <?php foreach (array('a' => array('🙋', '첫 번째 사람 (나)', '예: 나'), 'b' => array('💁', '두 번째 사람 (상대)', '예: 상대')) as $k => $pv): ?>
    <fieldset class="sj-person">
      <legend><?= $pv[0] ?> <?= e($pv[1]) ?></legend>
      <label>이름 또는 별명 (선택) <input type="text" id="name-<?= $k ?>" maxlength="10" autocomplete="off" placeholder="<?= e($pv[2]) ?>"></label>
      <label>생년월일 <input type="date" id="date-<?= $k ?>" required min="1900-01-01" max="2100-12-31"></label>
      <label>태어난 시각 (선택) <input type="time" id="time-<?= $k ?>"></label>
    </fieldset>
    <?php endforeach; ?>
  </div>
  <button class="btn sj-submit" type="submit">궁합 보기</button>
</form>
<p id="err" role="alert"></p>

<section id="result" aria-live="polite" hidden></section>

<section class="sj-guide card">
  <h2>사주 궁합은 무엇을 보나요</h2>
  <p>먼저 각자의 <b>타고난 성향</b>을 봅니다. 태어난 날의 천간(일간)이 어떤 모습인지, 여덟 글자에서 어떤 기운이 강하고 비어 있는지를 풀어요.</p>
  <p>그다음 두 사람의 일간이 짝을 이루는지, 서로 길러 주는지, 다듬는 관계인지를 봅니다. <b>일지</b>는 함께하는 생활, <b>월지</b>는 일과 삶의 방향, <b>시지</b>는 둘만의 시간과 앞날, <b>띠</b>는 첫 느낌으로 풀이하고, 합·충·원진·형·해·파 관계를 함께 따져요. 마지막으로 한 사람에게 부족한 오행을 다른 사람이 갖고 있는지 살펴봅니다.</p>
  <p>점수는 이 관계들을 더해 재미로 보여 드리는 값이에요. 관계는 타고난 기운보다 서로를 대하는 태도에 훨씬 크게 좌우돼요.</p>
  <p class="sj-links"><a href="<?= site_url('saju') ?>">내 사주 자세히 보기</a><a href="<?= site_url('year/' . newyear_link()[0]) ?>"><?= newyear_link()[1] ?></a></p>
</section>

<?php $this->load->view('partials/share_bar', array('share_title' => '사주 궁합 - 우리 사이는 몇 점?', 'share_label' => '친구에게 궁합 보기 알려 주기')); ?>
<?php $this->load->view('partials/next_picks', array('current' => 'saju', 'mode' => 'fortune', 'heading' => '궁합을 봤다면 함께 해 보세요')); ?>

<script type="module">
import { calcSaju } from '<?= asset('assets/js/lib/saju.js') ?>';
import { matchSaju } from '<?= asset('assets/js/lib/match.js') ?>';
import { renderShare } from '<?= asset('assets/js/share.js') ?>';

const $ = (id) => document.getElementById(id);
// 관계 고르기 알약: 눌린 값을 숨은 입력(#kind)에 넣음
document.querySelectorAll('.sj-pill').forEach((b) => b.addEventListener('click', () => {
  document.querySelectorAll('.sj-pill').forEach((x) => { const on = x === b; x.classList.toggle('active', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); });
  $('kind').value = b.dataset.kind;
}));
function el(tag, cls, text) {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;   // 이름은 글자로만 넣음
  return e;
}
function person(k) {
  const [year, month, day] = $('date-' + k).value.split('-').map(Number);
  const t = $('time-' + k).value;
  return calcSaju(t ? { year, month, day, hour: Number(t.slice(0, 2)), minute: Number(t.slice(3, 5)) } : { year, month, day });
}

$('mf').addEventListener('submit', (ev) => {
  ev.preventDefault();
  $('err').textContent = '';
  const out = $('result');
  try {
    const call = (k, none) => ($('name-' + k).value.trim() ? $('name-' + k).value.trim() + '님' : none);   // 둘 다 받침으로 끝나 조사(은·이)가 맞음
    const nameA = call('a', '본인');
    const nameB = call('b', '상대분');
    const r = matchSaju(person('a'), person('b'), $('kind').value, nameA, nameB);
    const head = el('div', 'card sj-score');
    const h2 = el('h2'), num = el('span', 'sj-num', String(r.score));
    num.appendChild(el('small', undefined, '점'));
    h2.append(num, el('span', 'sj-ttl', r.title));   // 큰 점수 + 제목
    head.appendChild(h2);
    const bar = el('span', 'ebar'), fill = el('span', 'efill');
    bar.style.display = 'block';
    fill.style.width = r.score + '%'; fill.style.background = 'var(--fire)';
    bar.appendChild(fill); head.appendChild(bar);
    head.appendChild(el('p', undefined, r.summary));
    for (const p of r.people) head.appendChild(el('p', 'note', p));
    // 점수 근거: 기본 65점에 항목별 가감
    const why = el('details'), table = el('table', 'm-why');
    why.appendChild(el('summary', undefined, '점수가 이렇게 나온 이유'));
    for (const p of [{ label: '기본', name: '', point: 65 }, ...r.parts]) {
      const tr = el('tr');
      tr.append(el('td', undefined, p.label), el('td', undefined, p.name), el('td', undefined, p.label === '기본' ? '65' : (p.point > 0 ? '+' : '') + p.point));
      table.appendChild(tr);
    }
    why.append(table, el('p', 'note', '합계는 35~98점 사이로 맞춰 보여 드려요.'));
    head.appendChild(why);
    const nodes = [head];
    for (const s of r.sections) {
      const sec = el('div', 'card story');
      sec.appendChild(el('h3', undefined, s.heading));
      for (const line of s.body.split('\n')) sec.appendChild(el('p', undefined, line));
      nodes.push(sec);
    }
    // 결과 공유: 이름·생년월일은 담지 않고 점수와 제목만 (받은 사람은 이 페이지에서 직접 궁합을 봄)
    const sb = el('div');
    renderShare(sb, { url: '<?= site_url('saju/match') ?>', title: `우리 사주 궁합은 ${r.score}점 · ${r.title}`, text: '너랑 나는 몇 점일까?', label: '결과 공유하고 친구와 궁합 겨뤄 보기' });
    nodes.push(sb);
    out.replaceChildren(...nodes);
    out.hidden = false;
    out.scrollIntoView({ behavior: 'smooth', block: 'start' });
  } catch (e) {
    $('err').textContent = e instanceof Error ? e.message : '입력을 확인해 주세요.';
    out.hidden = true;
  }
});
</script>
