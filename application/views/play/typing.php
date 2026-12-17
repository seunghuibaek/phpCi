<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › 미니게임</p>
<h1>⌨️ 타자 속도 측정기</h1>
<p class="lead-p">화면의 문장을 똑같이 따라 치고 <b>엔터</b>를 누르세요. 5문장을 마치면 분당 타수(타/분), 정확도, 문장별 기록을 알려 드립니다. 첫 글자를 입력하는 순간부터 시간이 측정돼요.</p>

<div class="row" style="margin-bottom:10px">
  <span class="pill">모드</span>
  <button class="btn ghost sm on" type="button" data-mode="ko">한글 속담·명언</button>
  <button class="btn ghost sm" type="button" data-mode="en">영문 문장</button>
</div>

<div class="gm-hud"><span>문장 <b id="hNo">1</b> / 5</span><span>현재 속도 <b id="hCpm">0</b>타</span><span>정확도 <b id="hAcc">-</b></span></div>
<div class="ty-box" id="text" aria-live="polite">시작 버튼을 눌러 주세요.</div>
<input class="in ty-in" id="inp" type="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" placeholder="여기에 입력하고 엔터" disabled>
<div class="row" style="margin-top:12px"><button class="btn" id="start" type="button">시작</button></div>

<section id="result" class="card" hidden style="margin-top:14px">
  <h2 style="margin-top:0">결과</h2>
  <div class="gm-stats">
    <div class="gm-stat"><b id="rCpm">0</b><span>분당 타수(타/분)</span></div>
    <div class="gm-stat"><b id="rAcc">0%</b><span>정확도</span></div>
    <div class="gm-stat"><b id="rTime">0</b><span>걸린 시간(초)</span></div>
    <div class="gm-stat"><b id="rBest">0</b><span>내 최고 타수</span></div>
  </div>
  <p><span class="pill" id="rGrade"></span></p>
  <p id="rText"></p>
  <ol class="ty-list" id="rList"></ol>
  <div class="row" style="margin-top:12px"><button class="btn" id="again" type="button">다시 도전</button><button class="btn ghost" id="copy" type="button">결과 복사</button></div>
  <p class="msg ok" id="copied"></p>
</section>

<?php $this->load->view('play/_story_btn', array('slug' => 'game/typing', 'name' => '타자 속도 측정기', 'icon' => '⌨️', 'kicker' => '🎮 놀이터 · 미니게임')); ?>
<?php $this->load->view('community/_share_btn', array('slug' => 'game/typing')); ?>

<section class="prose">
  <h2>타수는 어떻게 계산하나요?</h2>
  <p>한글 타자에서는 글자 수가 아니라 실제로 누른 키의 수(자판 입력 횟수)를 기준으로 '타수'를 셉니다. 예를 들어 '가'는 ㄱ+ㅏ 두 번, '값'은 ㄱ+ㅏ+ㅂ+ㅅ 네 번이며 쌍자음(ㄲ)은 Shift를 함께 누르므로 두 번으로 칩니다. 이 측정기는 같은 방식으로 타수를 계산한 뒤 걸린 시간으로 나누어 분당 타수를 구합니다.</p>
  <h2>속도 기준</h2>
  <ul>
    <li><b>200타/분 미만</b> — 입문: 자판 위치를 익히는 단계입니다.</li>
    <li><b>200~300타/분</b> — 보통: 일상적인 채팅과 문서 작성에 무리가 없어요.</li>
    <li><b>300~400타/분</b> — 빠름: 업무용으로 충분히 빠른 속도입니다.</li>
    <li><b>400~500타/분</b> — 매우 빠름: 숙련된 타자 수준이에요.</li>
    <li><b>500타/분 이상</b> — 고수: 속기·대회 수준입니다.</li>
  </ul>
  <h2>정확도를 높이는 연습법</h2>
  <ul>
    <li>처음에는 속도보다 정확도를 우선하세요. 틀린 글자를 고치는 시간이 가장 큰 손실입니다.</li>
    <li>화면과 자판을 번갈아 보지 말고 문장을 눈으로 한 덩어리씩 읽어 두세요.</li>
    <li>하루 10분씩 꾸준히 연습하면 2~3주 안에 눈에 띄게 빨라집니다.</li>
  </ul>
  <p class="note">정확도는 목표 문장과 입력한 문장을 글자 단위로 비교해 계산합니다. 기록은 내 브라우저에만 저장됩니다.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'game/typing', 'heading' => '한 판 끝났다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/typing.js') ?>"></script>
