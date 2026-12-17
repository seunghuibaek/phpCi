<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › 미니게임</p>
<h1>🎯 에임 트레이너</h1>
<p class="lead-p">30초 동안 나타나는 표적을 클릭하세요. 표적은 시간이 지날수록 작아지고, 허공을 클릭하면 정확도가 떨어집니다. 마우스와 터치 모두 사용할 수 있어요.</p>

<div class="gm-hud"><span>⏱ <b id="hTime">30.0</b>초</span><span>점수 <b id="hScore">0</b></span><span>정확도 <b id="hAcc">-</b></span></div>
<div id="arena" class="gm-arena gm-aim">
  <div class="ov" id="ov">
    <b style="font-size:1.4rem">준비되셨나요?</b>
    <span>표적을 최대한 빠르게, 정확하게 맞혀 보세요</span>
    <div class="row" style="justify-content:center">
      <label class="chk"><input type="radio" name="size" value="big"> 큰 표적</label>
      <label class="chk"><input type="radio" name="size" value="mid" checked> 보통</label>
      <label class="chk"><input type="radio" name="size" value="small"> 작은 표적</label>
    </div>
    <button class="btn" id="start" type="button">시작</button>
  </div>
</div>

<section id="result" class="card" hidden style="margin-top:14px">
  <h2 style="margin-top:0">결과</h2>
  <div class="gm-stats">
    <div class="gm-stat"><b id="rHit">0</b><span>명중</span></div>
    <div class="gm-stat"><b id="rAcc">0%</b><span>정확도</span></div>
    <div class="gm-stat"><b id="rAvg">0</b><span>평균 명중 시간(ms)</span></div>
    <div class="gm-stat"><b id="rBest">0</b><span>내 최고 명중 수</span></div>
  </div>
  <p id="rText"></p>
  <div class="row"><button class="btn" id="again" type="button">다시 도전</button><button class="btn ghost" id="copy" type="button">결과 복사</button></div>
  <p class="msg ok" id="copied"></p>
</section>

<?php $this->load->view('play/_story_btn', array('slug' => 'game/aim', 'name' => '에임 트레이너', 'icon' => '🎯', 'kicker' => '🎮 놀이터 · 미니게임')); ?>
<?php $this->load->view('community/_share_btn', array('slug' => 'game/aim')); ?>

<section class="prose">
  <h2>에임 트레이닝이 필요한 이유</h2>
  <p>FPS 게임뿐 아니라 마우스를 쓰는 모든 작업에서 '눈으로 목표를 찾고 → 손을 움직여 → 정확히 멈추는' 능력은 중요합니다. 이 연습은 목표 포착 속도와 미세한 손목 제어를 함께 훈련하도록 만들었습니다.</p>
  <h2>점수와 지표 읽는 법</h2>
  <ul>
    <li><b>명중</b> — 30초 동안 맞힌 표적 수입니다. 표적이 사라지기 전에 맞혀야 다음 표적이 나옵니다.</li>
    <li><b>정확도</b> — 전체 클릭 중 표적을 맞힌 비율입니다. 빠르게만 누르면 정확도가 떨어지니 균형이 중요해요.</li>
    <li><b>평균 명중 시간</b> — 표적이 나타난 뒤 맞히기까지 걸린 평균 시간입니다. 낮을수록 빠릅니다.</li>
  </ul>
  <h2>연습 팁</h2>
  <ul>
    <li>손목만이 아니라 팔 전체를 사용해 큰 이동을 하고, 마지막 보정만 손목으로 하세요.</li>
    <li>표적을 보고 난 뒤 마우스를 움직이기보다, 다음 표적이 나올 위치를 예상해 시선을 먼저 보내 두세요.</li>
    <li>마우스 감도는 너무 높지 않게 설정하는 편이 정확도에 유리합니다.</li>
  </ul>
  <p class="note">기기 성능과 브라우저 지연에 따라 결과가 달라질 수 있는 재미용 연습입니다.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'game/aim', 'heading' => '한 판 끝났다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/aim.js') ?>"></script>
