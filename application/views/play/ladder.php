<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › 미니게임</p>
<h1>🪜 사다리 타기</h1>
<p class="lead-p">참가 인원과 결과를 정하고 캐릭터를 누르면 사다리를 타고 내려가요. 점심 메뉴, 커피 내기, 청소 당번, 순서 정하기까지 공정하게 정해 보세요.</p>

<section class="card stack ld-setup">
  <div class="ld-setrow">
    <div class="fld">참가 인원
      <div class="ld-count" role="group" aria-label="참가 인원">
        <button class="btn sm ghost" id="cnt-minus" type="button" aria-label="한 명 줄이기">−</button>
        <b id="cnt" aria-live="polite">4</b><span>명</span>
        <button class="btn sm ghost" id="cnt-plus" type="button" aria-label="한 명 늘리기">+</button>
      </div>
    </div>
    <div class="fld">결과 빨리 채우기
      <div class="ld-presets" id="presets"></div>
    </div>
  </div>
  <div class="ld-cols">
    <div>
      <div class="fld ld-cap">참가자 <small>(캐릭터를 누르면 바뀌어요)</small></div>
      <div class="ld-list" id="names"></div>
    </div>
    <div>
      <div class="fld ld-cap">결과 항목</div>
      <div class="ld-list" id="results"></div>
    </div>
  </div>
  <div class="row ld-opts">
    <label class="mm-chk"><input type="checkbox" id="hide" checked> 도착할 때까지 결과 가리기</label>
    <label class="mm-chk"><input type="checkbox" id="shuffle-res"> 결과 순서 섞기</label>
  </div>
  <div class="row">
    <button class="btn" id="make" type="button">🪜 사다리 만들기</button>
  </div>
</section>

<section class="card ld-board" id="board" hidden>
  <div class="ld-top" id="tops"></div>
  <canvas id="cv" class="ld-cv" aria-label="사다리"></canvas>
  <div class="ld-bottom" id="bottoms"></div>
  <p class="smut ld-hint" id="hint">위의 캐릭터를 눌러 한 명씩 출발하거나, 아래 버튼으로 모두 한 번에 출발시켜요.</p>
  <div class="row ld-actions">
    <button class="btn" id="go-all" type="button">모두 출발!</button>
    <button class="btn ghost" id="remake" type="button">사다리 새로 만들기</button>
    <button class="btn ghost" id="edit" type="button">설정 바꾸기</button>
  </div>
</section>

<section class="card" id="summary" hidden>
  <h2 style="margin-top:0">🎉 사다리 결과</h2>
  <ul class="ld-sum" id="sumlist"></ul>
  <div class="row"><button class="btn ghost" id="copy" type="button">결과 복사</button> <?php $this->load->view('play/_share_link'); ?></div>
  <p class="msg ok" id="copied"></p>
</section>

<section class="prose">
  <h2>사다리 타기 하는 법</h2>
  <ol>
    <li><b>참가 인원</b>을 2~8명 중에서 정하고 참가자 이름을 적어요. 캐릭터를 누르면 다른 동물 친구로 바뀌어요.</li>
    <li><b>결과 항목</b>을 적거나 <b>결과 빨리 채우기</b> 버튼으로 당첨·꽝, 순서, 벌칙을 한 번에 채워요.</li>
    <li><b>사다리 만들기</b>를 누르면 가로줄이 무작위로 놓인 새 사다리가 생겨요.</li>
    <li>위쪽 캐릭터를 누르면 그 친구가 사다리를 타고 내려가 결과에 도착해요. <b>모두 출발!</b>을 누르면 차례로 전부 내려가요.</li>
  </ol>
  <h2>공정하게 하려면</h2>
  <ul>
    <li>사다리는 버튼을 누를 때마다 브라우저의 암호학적 난수로 새로 만들어지고, 모든 참가자 사이에 가로줄이 하나 이상 놓여요.</li>
    <li>사다리 타기는 참가자와 결과가 항상 1:1로 이어져요. 두 사람이 같은 칸에 도착하는 일은 없어요.</li>
    <li>결과를 먼저 보이지 않게 <b>결과 가리기</b>를 켜 두면 도착하는 순간에 결과가 공개돼요.</li>
  </ul>
  <p class="note">입력한 이름과 결과는 이 브라우저에만 저장되며 서버로 전송되지 않습니다.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'game/ladder', 'heading' => '한 판 끝났다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/ladder.js') ?>"></script>
