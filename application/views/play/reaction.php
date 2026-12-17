<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › 미니게임</p>
<h1>⚡ 반응속도 테스트</h1>
<p class="lead-p">화면이 <b style="color:#E5533D">빨간색</b>일 때는 기다리고, <b style="color:#2E9E6B">초록색</b>으로 바뀌는 순간 최대한 빨리 클릭(또는 터치)하세요. 총 5번 측정해 평균을 보여 드립니다.</p>

<div id="arena" class="gm-arena gm-react idle" role="button" tabindex="0" aria-live="polite">
  <div class="big" id="big">시작하려면 클릭</div>
  <div class="sub" id="sub">스페이스바나 엔터도 사용할 수 있어요</div>
</div>

<div class="gm-stats">
  <div class="gm-stat"><b id="sRound">0 / 5</b><span>진행</span></div>
  <div class="gm-stat"><b id="sLast">-</b><span>직전 기록(ms)</span></div>
  <div class="gm-stat"><b id="sAvg">-</b><span>평균(ms)</span></div>
  <div class="gm-stat"><b id="sBest">-</b><span>내 최고 평균(ms)</span></div>
</div>
<div class="gm-chips" id="chips"></div>

<section id="result" class="card" hidden>
  <h2 style="margin-top:0">결과</h2>
  <p><span class="pill" id="rGrade"></span></p>
  <p id="rText"></p>
  <div class="row"><button class="btn" id="again" type="button">다시 도전</button><button class="btn ghost" id="copy" type="button">결과 복사</button></div>
  <p class="msg ok" id="copied"></p>
</section>

<?php $this->load->view('play/_story_btn', array('slug' => 'game/reaction', 'name' => '반응속도 테스트', 'icon' => '⚡', 'kicker' => '🎮 놀이터 · 미니게임')); ?>
<?php $this->load->view('community/_share_btn', array('slug' => 'game/reaction')); ?>

<section class="prose">
  <h2>반응속도 테스트란?</h2>
  <p>반응속도는 눈이 어떤 변화를 보고, 뇌가 판단하며, 손가락이 움직여 클릭하기까지 걸리는 시간입니다. 시각 자극에 대한 단순 반응시간은 일반적으로 200~300ms(0.2~0.3초) 범위에 분포하며, 프로게이머나 숙련된 게이머는 180ms 안팎까지 내려가기도 합니다.</p>
  <h2>등급 기준</h2>
  <ul>
    <li><b>180ms 미만</b> — 번개급: 프로 선수 수준이거나 환경(고주사율 모니터, 유선 마우스)이 매우 좋은 경우예요.</li>
    <li><b>180~230ms</b> — 상위권: 평균보다 확실히 빠릅니다.</li>
    <li><b>230~280ms</b> — 평균: 대부분의 사람이 이 구간에 있습니다.</li>
    <li><b>280~350ms</b> — 여유로운 편: 컨디션이나 기기 지연 영향일 수 있어요.</li>
    <li><b>350ms 이상</b> — 느긋함: 졸리거나 집중이 덜 된 상태일 수 있어요. 잠깐 쉬었다 다시 해 보세요.</li>
  </ul>
  <h2>더 정확하게 재는 팁</h2>
  <ul>
    <li>모니터 주사율(60Hz/144Hz)과 입력 장치(무선/유선, 터치스크린)에 따라 10~50ms 정도의 지연이 포함됩니다.</li>
    <li>컨디션이 좋은 시간에 5회 평균 기록을 여러 번 비교해 보세요. 한 번의 기록보다 평균이 더 믿을 만합니다.</li>
    <li>초록색이 나오기 전에 클릭하면 반칙 처리되어 해당 회차를 다시 측정합니다.</li>
  </ul>
  <p class="note">이 측정은 브라우저에서 동작하는 재미용 테스트이며 의학적·공식 측정이 아닙니다. 기록은 내 브라우저에만 저장됩니다.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'game/reaction', 'heading' => '한 판 끝났다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/reaction.js') ?>"></script>
