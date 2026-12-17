<?php
$isAnimal = ($test === 'animal');
$isMbti = ($test === 'mbti');
?>
<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › <a href="<?= site_url('test') ?>">심리테스트</a></p>
<div class="qz-wrap" id="quiz" data-test="<?= e($test) ?>" data-site="<?= e($site) ?>"<?= ! empty($shared) ? ' data-friend="' . e($shared['code']) . '" data-from="' . e($from) . '"' : '' ?><?php $CI =& get_instance(); $CI->load->model('board_model'); if ($CI->board_model->ready() && $CI->board_model->board('play')) echo ' data-share-url="' . e(site_url('community/play/write')) . '" data-login-url="' . e(site_url('login')) . '" data-member="' . (! empty($member) ? '1' : '0') . '"'; ?>>

  <?php if (! empty($shared)): ?>
    <?php $fr = $shared['emoji'] . ' ' . ($test === 'mbti' ? $shared['code'] . ' ' : '') . $shared['name']; ?>
    <?php if ($from !== ''): ?>
    <p class="card qz-shared qz-duel">⚔️ <b><?= e($from) ?></b>님이 도전장을 보냈어요! <?= e($from) ?>님의 결과는 <b><?= e($fr) ?></b>. <span class="muted"><?= e($shared['summary']) ?></span><br>테스트를 끝내면 두 사람의 <b>궁합</b>을 바로 알려 드려요.</p>
    <?php else: ?>
    <p class="card qz-shared">친구의 결과는 <b><?= e($fr) ?></b>이에요. <span class="muted"><?= e($shared['summary']) ?></span><br>나는 어떤 유형일까요? 테스트를 끝내면 친구와의 궁합도 알려 드려요!</p>
    <?php endif; ?>
  <?php endif; ?>
  <section id="intro" class="card qz-intro">
    <?php if ($isMbti): ?>
      <div class="big">🧩</div>
      <h1>MBTI 성향 검사 (24문항)</h1>
      <p>24개의 질문에 직감대로 답해 보세요. 외향·내향, 현실·직관, 사고·감정, 계획·즉흥 네 가지 축에서 나의 성향을 재고, 16가지 유형 중 나와 가까운 유형과 공유용 결과 카드 이미지를 만들어 드려요.</p>
    <?php elseif ($isAnimal): ?>
      <div class="big">🐾</div>
      <h1>나의 동물 성향 테스트</h1>
      <p>12개의 질문에 직감대로 답해 보세요. 외향·내향, 현실·직관, 사고·감정, 계획·즉흥 네 가지 축으로 16가지 동물 중 나와 닮은 유형을 찾아 드립니다.</p>
    <?php else: ?>
      <div class="big">⚔️</div>
      <h1>나의 RPG 직업 테스트</h1>
      <p>판타지 모험 속 8가지 상황에서 나는 어떻게 행동할까요? 선택에 따라 전사·마법사·궁수·성직자·도적·음유시인 중 나의 직업을 알려 드립니다.</p>
    <?php endif; ?>
    <p class="note">약 <?= $isMbti ? '3' : '1' ?>분 소요 · 로그인 없이 무료 · 답변은 서버로 전송되지 않습니다</p>
    <button class="btn" id="startBtn" type="button">테스트 시작하기</button>
  </section>

  <section id="play" hidden>
    <div class="row" style="justify-content:space-between"><span class="pill" id="qNo"></span></div>
    <div class="qz-bar"><i id="qBar"></i></div>
    <h2 class="qz-q" id="qText"></h2>
    <div class="qz-opts" id="qOpts"></div>
  </section>

  <section id="res" hidden>
    <div id="resBody"></div>
    <div class="row" style="justify-content:center;margin-top:18px"><button class="btn ghost" id="retry" type="button">다시 테스트하기</button><a class="btn ghost" href="<?= site_url('test') ?>">다른 테스트 보기</a></div>
  </section>
</div>

<section class="prose">
  <?php if ($isMbti): ?>
    <h2>MBTI 성향 검사 소개</h2>
    <p>이 검사는 널리 알려진 16가지 성격 유형 이론의 네 가지 선호 축을 바탕으로 만든 무료 재미용 성향 검사입니다. 24개 질문은 에너지를 얻는 방향(외향 E / 내향 I), 정보를 받아들이는 방식(현실 S / 직관 N), 판단하는 기준(사고 T / 감정 F), 생활 방식(계획 J / 즉흥 P)을 축마다 6문항씩 가볍게 묻습니다. 질문 순서는 축이 섞여 있어 답을 맞춰 가기 어렵게 구성했어요.</p>
    <h2>결과를 읽는 방법</h2>
    <ul>
      <li><b>유형 코드</b> — 각 축에서 점수가 높은 글자 네 개를 이어 붙인 코드입니다. 6문항 중 3:3으로 같으면 앞 글자(E·S·T·J)로 정해져요.</li>
      <li><b>성향 비율</b> — 축마다 어느 쪽으로 얼마나 기울었는지 보여 줍니다. 4:2, 3:3처럼 차이가 작다면 두 성향을 모두 가진 사람이라는 뜻이에요.</li>
      <li><b>결과 카드</b> — 결과 아래에서 공유용 이미지를 PNG로 저장할 수 있어요. 이미지는 내 브라우저에서 만들어지며 서버로 전송되지 않습니다.</li>
    </ul>
    <p class="note">공식 MBTI® 검사와는 무관하며 의학적·심리학적 진단이 아닙니다. 유형 이름과 설명은 이 사이트에서 직접 쓴 것이고, 결과는 기분과 상황에 따라 달라질 수 있으니 재미로 즐겨 주세요.</p>
  <?php elseif ($isAnimal): ?>
    <h2>동물 성향 테스트 소개</h2>
    <p>이 테스트는 널리 알려진 16가지 성격 유형 이론(MBTI)의 4가지 선호 축에서 아이디어를 얻어 만든 재미용 성향 테스트입니다. 질문 12개는 에너지를 얻는 방향(외향/내향), 정보를 받아들이는 방식(현실/직관), 판단하는 기준(사고/감정), 생활 방식(계획/즉흥)을 가볍게 묻습니다. 결과는 16가지 동물로 표현되며 각 유형마다 성격, 연애 스타일, 일하는 방식, 강점과 보완점, 잘 맞는 유형과 조율이 필요한 유형을 정리해 두었습니다.</p>
    <h2>결과를 읽는 방법</h2>
    <ul>
      <li><b>유형 코드</b> — E/I, S/N, T/F, J/P 중 점수가 높은 글자를 이어 붙인 네 글자입니다.</li>
      <li><b>성향 비율</b> — 각 축에서 어느 쪽으로 얼마나 기울었는지 보여 줍니다. 2:1처럼 근소한 차이라면 두 성향을 모두 가진 사람이라는 뜻이에요.</li>
      <li><b>궁합</b> — 정답이 아니라 '서로 다른 장점이 보완되는 조합'과 '오해가 생기기 쉬운 조합'을 가볍게 안내하는 참고용 정보입니다.</li>
    </ul>
    <p class="note">공식 MBTI 검사와는 무관하며 의학적·심리학적 진단이 아닙니다. 결과는 기분과 상황에 따라 달라질 수 있으니 재미로 즐겨 주세요.</p>
  <?php else: ?>
    <h2>RPG 직업 테스트 소개</h2>
    <p>던전 탐험, 보스 전투, 야영, 갈림길 같은 모험 상황에서 내가 가장 자연스럽게 고르는 행동을 바탕으로 6가지 직업 중 어울리는 직업을 찾아 줍니다. 전사는 용기와 의리, 마법사는 분석과 전략, 궁수는 침착함과 정확성, 성직자는 공감과 치유, 도적은 재치와 임기응변, 음유시인은 소통과 분위기가 핵심 키워드입니다.</p>
    <h2>결과 점수 계산 방식</h2>
    <p>각 보기는 하나의 직업에 1점을 줍니다. 8개 문항이 끝난 뒤 가장 점수가 높은 직업이 결과가 되며, 동점이면 가장 마지막에 선택한 직업이 우선합니다. 결과 화면 아래의 직업별 점수 막대로 내 안의 다른 면도 확인해 보세요.</p>
    <p class="note">재미로 즐기는 가벼운 성향 테스트이며 실제 심리 검사가 아닙니다.</p>
  <?php endif; ?>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'test/' . $test, 'heading' => '결과를 봤다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/quiz.js') ?>"></script>
