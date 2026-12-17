<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › 로또</p>
<h1>🎱 로또 번호 조합기</h1>
<p class="lead-p">단순 랜덤이 아니라 <b>제외수</b>, <b>역대 당첨 번호 통계 필터</b>, <b>이름 획수 풀이</b>를 조합해 나만의 번호를 뽑아 보세요. 데이터는 <span id="dataInfo">역대 전 회차</span> 기준이며, 모든 계산은 내 브라우저에서만 이뤄집니다.</p>

<div class="lt-layout">
  <div class="stack">
    <section class="card">
      <h3>① 이름 획수 풀이 <small style="font-weight:400;color:var(--mut)">(선택)</small></h3>
      <label class="fld">이름 (한글)
        <input type="text" id="name" maxlength="10" autocomplete="off" placeholder="예: 김하늘">
      </label>
      <div id="strokeBox" class="stroke-box" hidden></div>
      <label class="chk" style="margin-top:10px"><input type="checkbox" id="useName" checked> 이름에서 나온 행운수를 각 게임에 포함</label>
      <div class="lt-sub" style="margin-top:8px">
        <label class="fld">게임당 포함 개수
          <select id="nameCnt"><option value="1">1개</option><option value="2" selected>2개</option><option value="3">3개</option></select>
        </label>
        <label class="chk" style="align-self:end"><input type="checkbox" id="daily"> 이름+오늘 날짜로 고정 (같은 날엔 같은 번호)</label>
      </div>
    </section>

    <section class="card">
      <h3>② 제외수 · 고정수</h3>
      <div class="row" style="margin-bottom:10px">
        <button class="btn ghost sm on" type="button" data-pick="ex">제외할 번호 고르기</button>
        <button class="btn ghost sm" type="button" data-pick="inc">꼭 넣을 번호 고르기</button>
        <button class="btn ghost sm" type="button" id="clearPick">초기화</button>
      </div>
      <div class="nums" id="nums"></div>
      <p class="note" id="pickInfo" style="margin:8px 0 0">제외 0개 · 고정 0개</p>
      <label class="fld" style="margin-top:8px">직접 입력 (쉼표로 구분)
        <input type="text" id="exText" placeholder="제외수 예: 4, 13, 44">
      </label>
    </section>

    <section class="card">
      <h3>③ 통계 필터 · 가중치</h3>
      <div class="stack">
        <label class="chk"><input type="checkbox" id="fSum" checked> 번호 합계 100~175 (역대 당첨 조합의 약 78%가 속하는 범위)</label>
        <label class="chk"><input type="checkbox" id="fOdd" checked> 홀짝 비율 2:4 ~ 4:2 (한쪽으로 쏠린 조합 제외)</label>
        <label class="chk"><input type="checkbox" id="fLow" checked> 저(1~22)·고(23~45) 비율 2:4 ~ 4:2</label>
        <label class="chk"><input type="checkbox" id="fRun"> 연속 번호 3개 이상 금지 (예: 7-8-9)</label>
        <label class="chk"><input type="checkbox" id="fEnd"> 끝자리 같은 번호 3개 이상 금지 (예: 3-13-23)</label>
        <label class="chk"><input type="checkbox" id="fSec"> 구간(1~9, 10~19, 20~29, 30~39, 40~45)당 최대 3개</label>
        <label class="chk"><input type="checkbox" id="fPast" checked> 역대 1등 번호와 똑같은 조합 제외</label>
        <div class="lt-sub">
          <label class="fld">직전 회차 번호(이월수) 포함
            <select id="fCarry"><option value="-1">제한 없음</option><option value="0">0개 (모두 제외)</option><option value="1">최대 1개</option><option value="2" selected>최대 2개</option></select>
          </label>
          <label class="fld">번호 선택 가중치
            <select id="wMode"><option value="uniform">균등 (완전 무작위)</option><option value="hot">핫넘버 선호 (최근 많이 나온 수)</option><option value="cold">콜드넘버 선호 (오래 안 나온 수)</option></select>
          </label>
        </div>
        <label class="fld">통계 기준 기간
          <select id="range"><option value="20">최근 20회</option><option value="50">최근 50회</option><option value="100" selected>최근 100회</option><option value="300">최근 300회</option><option value="0">전체 회차</option></select>
        </label>
      </div>
    </section>

    <section class="card">
      <div class="lt-sub three">
        <label class="fld">게임 수
          <select id="games"><option>1</option><option>2</option><option>3</option><option>4</option><option selected>5</option><option>10</option></select>
        </label>
      </div>
      <div class="row" style="margin-top:12px"><button class="btn" id="go" type="button">번호 뽑기</button></div>
      <p class="msg" id="msg" role="alert"></p>
    </section>
  </div>

  <div class="stack">
    <section class="card" id="resCard">
      <h3>뽑은 번호</h3>
      <div id="results"><p class="note">왼쪽에서 조건을 고른 뒤 <b>번호 뽑기</b>를 눌러 보세요.</p></div>
      <div class="row" style="margin-top:12px"><button class="btn ghost sm" id="copy" type="button" disabled>번호 복사</button> <?php $this->load->view('play/_share_link'); ?><span class="msg ok" id="copied"></span></div>
    </section>

    <section class="card">
      <h3>내 번호 과거 성적 확인</h3>
      <p class="note" style="margin-top:0">6개 번호를 넣으면 역대 모든 회차에서 몇 개나 겹쳤는지 확인해요.</p>
      <label class="fld"><input type="text" id="chkIn" placeholder="예: 3, 11, 17, 25, 32, 41"></label>
      <div class="row" style="margin-top:8px"><button class="btn ghost sm" id="chkBtn" type="button">확인</button></div>
      <div id="chkOut" class="note" style="margin-top:8px"></div>
    </section>

    <section class="card">
      <h3>번호별 출현 통계</h3>
      <p class="note" style="margin-top:0" id="statInfo"></p>
      <div class="freq" id="freq"></div>
    </section>
  </div>
</div>

<section class="prose">
  <h2>로또 번호 조합기 사용법</h2>
  <p>이 조합기는 번호를 고르는 과정을 조금 더 재미있고 체계적으로 만들어 주는 도구입니다. 아래 세 가지 조건을 자유롭게 섞어 쓸 수 있습니다.</p>
  <h3>1. 이름 획수 풀이</h3>
  <p>이름의 글자를 자음·모음으로 나눠 획수를 더하고, 총 획수를 전통 성명학의 81수리 풀이에 대응해 보여 드립니다. 각 글자의 획수, 글자 사이의 합, 총 획수에서 1~45 범위의 행운수를 뽑아 각 게임에 일부 포함시킵니다. 이름과 오늘 날짜로 번호를 고정하면 같은 날에는 언제 눌러도 같은 번호가 나옵니다.</p>
  <h3>2. 제외수와 고정수</h3>
  <p>숫자판에서 번호를 눌러 빼거나 꼭 넣을 수 있습니다. 개인적으로 꺼리는 숫자(예: 4)나 최근 다른 조합에서 이미 쓴 번호를 제외하고, 기념일처럼 의미 있는 숫자는 고정수로 넣어 보세요.</p>
  <h3>3. 과거 당첨 번호 통계 필터</h3>
  <p>1회부터 최신 회차까지의 당첨 번호를 바탕으로 합계 범위, 홀짝·고저 비율, 연속 번호, 끝자리 중복, 구간 분포, 직전 회차 이월수를 조건으로 걸 수 있고, 최근 많이 나온 번호(핫넘버)나 오래 나오지 않은 번호(콜드넘버)에 가중치를 줄 수도 있습니다. 역대 1등과 똑같은 조합은 다시 나오지 않도록 걸러내는 옵션도 있습니다.</p>
  <h2>꼭 알아 두세요</h2>
  <ul>
    <li>로또 추첨은 매 회차 독립적인 무작위 추첨입니다. 어떤 통계 필터를 쓰더라도 <b>당첨 확률은 높아지지 않으며</b>, 45개 숫자 중 6개를 맞힐 확률은 모든 조합이 약 814만 분의 1로 동일합니다.</li>
    <li>필터는 "특이하게 쏠린 조합을 피하고 싶다"는 취향을 반영하는 용도입니다. 예컨대 1-2-3-4-5-6 같은 조합도 당첨 확률은 같지만, 많은 사람이 피하는 조합이라 필터가 걸러내도록 만들었습니다.</li>
    <li>이름 풀이와 핫·콜드넘버는 재미를 위한 기능입니다. 복권은 건전한 여가 범위에서만 즐기고, 지나친 구매는 삼가세요.</li>
    <li>미성년자는 복권을 구매할 수 없습니다. 도박 중독 상담은 한국도박문제예방치유원(1336)에서 도움받을 수 있습니다.</li>
  </ul>
  <p class="note">이 사이트는 복권 판매·대행 서비스가 아니며 동행복권과 무관합니다. 당첨 번호 데이터는 공개 자료를 정리한 것으로 최신 회차 반영이 늦거나 오류가 있을 수 있으니 공식 결과는 동행복권 사이트에서 확인하세요.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'lotto', 'heading' => '번호를 뽑았다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/lotto.js') ?>"></script>
