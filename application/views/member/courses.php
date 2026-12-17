<?php
// 마이페이지 > 내 나들이 코스. $rows: Course_model::list_of(), $ready: 테이블 준비 여부
?>
<p class="crumb"><a href="<?= site_url('mypage') ?>">마이페이지</a> › 내 나들이 코스</p>
<h1>🧭 내 나들이 코스</h1>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<?php if (! $ready): ?>
  <div class="card my-empty"><p>내 나들이 코스 기능을 준비하고 있어요. 조금만 기다려 주세요.</p></div>
<?php elseif (! $rows): ?>
  <div class="card my-empty">
    <p>아직 저장한 코스가 없어요. 축제나 여행지 상세 화면의 <b>🧭 주말 나들이 코스 만들기</b>로 코스를 만든 뒤 <b>⭐ 내 코스로 저장</b>을 누르면 여기에 모여요.</p>
    <p><a class="btn sm" href="<?= site_url('travel/list') ?>">🎪 진행 중인 축제 보기</a></p>
  </div>
<?php else: ?>
  <p class="muted">코스는 <b><?= (int) Course_model::MAX_PER_MEMBER ?>개</b>까지 저장할 수 있어요. 코스를 열면 장소의 최신 일정과 날씨 기준으로 다시 보여 드려요.</p>
  <ul class="card my-courses">
    <?php foreach ($rows as $r): ?>
    <li>
      <div class="mc-main">
        <a class="mc-title" href="<?= e(Course_model::url($r)) ?>"><?= e($r['title']) ?></a>
        <small class="mc-names"><?= e($r['names']) ?></small>
        <small class="muted"><?= e(substr($r['created_at'], 0, 10)) ?> 저장</small>
      </div>
      <form method="post" action="<?= site_url('course/delete/' . (int) $r['id']) ?>" onsubmit="return confirm('이 코스를 지울까요?');">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <button class="btn ghost sm" type="submit">삭제</button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
