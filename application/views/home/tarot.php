<header class="sj-hero card">
  <h1>🃏 원카드 타로</h1>
  <p class="sj-lead">궁금한 주제를 고르고, 마음속으로 질문을 떠올리며 카드 한 장을 골라 보세요.</p>
  <p class="sj-privacy">🔒 같은 주제는 하루에 한 장이에요. 뽑은 카드는 이 기기에만 기억해요.</p>
</header>

<section class="ft-pick card">
<span class="sj-lbl">어떤 것이 궁금한가요</span>

<div class="tabs" id="topics" role="group" aria-label="타로 주제">
  <?php foreach (array('total' => '🌤️ 오늘의 운', 'love' => '💞 연애·관계', 'money' => '💰 재물', 'work' => '💼 일·학업') as $key => $label): ?>
  <button type="button" class="btn<?= $key === 'total' ? '' : ' ghost' ?>" data-topic="<?= $key ?>" aria-pressed="<?= $key === 'total' ? 'true' : 'false' ?>"><?= $label ?></button>
  <?php endforeach; ?>
</div>

<div id="deck" class="tarot-deck"></div>
</section>
<section id="result" aria-live="polite" hidden></section>
<noscript><p class="card">카드 뽑기는 자바스크립트를 켜야 해요. 아래에서 카드 뜻은 바로 읽을 수 있어요.</p></noscript>
<p class="note">재미로 즐기는 콘텐츠이니 중요한 결정은 충분히 알아보고 하세요.</p>

<?php $this->load->view('partials/share_bar', array('share_title' => '원카드 타로 - 오늘의 카드 한 장', 'share_label' => '친구에게 타로 알려 주기')); ?>

<section class="sj-guide card">
<h2>타로 카드 22장의 뜻</h2>
<div class="tarot-list">
  <?php foreach ($cards as $c): ?><a href="<?= site_url('tarot/' . $c['slug']) ?>"><img src="<?= e($c['img']) ?>" width="480" height="716" alt="" loading="lazy"><span><?= e($c['name']) ?></span></a>
  <?php endforeach; ?>
</div>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'saju', 'mode' => 'fortune', 'heading' => '타로를 봤다면')); ?>

<script>
(function () {
  var CARDS = <?= json_encode($cards, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var DAY = '<?= date('Y-m-d') ?>', BASE = '<?= site_url('tarot') ?>/', BACK = '<?= asset('assets/tarot/back.webp') ?>';
  var NAMES = { total: '오늘의 운', love: '연애·관계', money: '재물', work: '일·학업' };
  var deck = document.getElementById('deck'), out = document.getElementById('result'), topic = 'total';

  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  }
  function rand(n) { var a = new Uint32Array(1); crypto.getRandomValues(a); return a[0] % n; }
  // 저장소를 못 쓰는 환경(비공개 모드 등)에서도 뽑기는 되게
  function load(t) {
    try {
      var v = JSON.parse(localStorage.getItem('tarot:' + t));
      return v && v.d === DAY && CARDS[v.i] ? v : null;
    } catch (e) { return null; }
  }
  function save(t, v) { try { localStorage.setItem('tarot:' + t, JSON.stringify(v)); } catch (e) {} }

  function show(v) {
    var c = CARDS[v.i], side = v.r ? c.rev : c.up;
    var face = el('figure', 'tarot-face' + (v.r ? ' is-rev' : ''));
    var img = el('img');
    img.src = c.img; img.width = 480; img.height = 716;
    img.alt = c.name + ' 카드' + (v.r ? ' (거꾸로)' : '');
    face.appendChild(img);
    face.appendChild(el('figcaption', undefined, c.num + ' · ' + c.name));
    var card = el('div', 'card story');
    card.appendChild(el('h2', undefined, c.name + ' (' + (v.r ? '역방향' : '정방향') + ')'));
    card.appendChild(el('p', 'note', c.en + ' · ' + c.keys));
    card.appendChild(el('h3', undefined, NAMES[topic]));
    card.appendChild(el('p', undefined, side[topic]));
    card.appendChild(el('h3', undefined, '카드가 건네는 말'));
    card.appendChild(el('p', undefined, c.advice));
    card.appendChild(el('p', 'note', c.about));
    var more = el('a', 'btn ghost', c.name + ' 카드 뜻 모두 보기');
    more.href = BASE + c.slug;
    card.appendChild(more);
    var sb = el('div');
    card.appendChild(sb);
    out.replaceChildren(face, card);
    out.hidden = false;
    // 뽑은 카드 공유: 카드 한 장 주소(미리보기에 카드 이름)로 보내고, 받은 사람은 거기서 '나도 뽑아보기'로 이어짐
    import('<?= asset('assets/js/share.js') ?>').then(function (m) {
      m.renderShare(sb, { url: BASE + c.slug, title: '나의 ' + NAMES[topic] + ' 타로 카드는 ' + c.name + (v.r ? '(역방향)' : '') + '!', text: '너도 한 장 뽑아봐', label: '내가 뽑은 카드 공유하기' });
    }).catch(function () {});
  }

  function render() {
    var v = load(topic);
    deck.replaceChildren();
    out.hidden = true;
    if (v) { show(v); return; }
    for (var k = 0; k < 7; k++) {
      var b = el('button', 'tarot-back');
      var back = el('img');
      back.src = BACK; back.alt = '';
      b.appendChild(back);
      b.type = 'button';
      b.setAttribute('aria-label', (k + 1) + '번째 카드 고르기');
      b.addEventListener('click', pick);
      deck.appendChild(b);
    }
  }
  function pick() {
    var v = { d: DAY, i: rand(CARDS.length), r: rand(2) };
    save(topic, v);
    deck.replaceChildren();
    show(v);
    out.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  document.getElementById('topics').addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-topic]');
    if (!b) return;
    topic = b.dataset.topic;
    this.querySelectorAll('button').forEach(function (x) {
      x.classList.toggle('ghost', x !== b);
      x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
    });
    render();
  });
  render();
})();
</script>
