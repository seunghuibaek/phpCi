<?php
// 마이페이지 > 찜한 일정. $items: Save_model::items() (ongoing / upcoming / ended), $ready: 테이블 준비 여부
$sections = array(
    'ongoing' => array('🔥 지금 진행 중', '곧 끝나는 순서예요.'),
    'upcoming' => array('🗓️ 곧 시작해요', '시작이 가까운 순서예요.'),
    'ended' => array('지난 일정', '끝난 일정은 아래 버튼으로 한 번에 정리할 수 있어요.'),
);
$cnt = $items ? count($items['ongoing']) + count($items['upcoming']) + count($items['ended']) : 0;
?>
<p class="crumb"><a href="<?= site_url('mypage') ?>">마이페이지</a> › 찜한 일정</p>
<h1>⭐ 찜한 일정</h1>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<?php if (! $ready): ?>
  <div class="card my-empty"><p>찜한 일정 기능을 준비하고 있어요. 조금만 기다려 주세요.</p></div>
<?php elseif (! $cnt): ?>
  <div class="card my-empty">
    <p>아직 찜한 공연·축제가 없어요. 공연이나 축제 상세 화면에서 <b>☆ 찜하기</b>를 누르면 여기에 모여요.</p>
    <p><a class="btn sm" href="<?= site_url('show') ?>">🎭 공연 보러 가기</a> <a class="btn ghost sm" href="<?= site_url('travel/list') ?>">🎪 축제 보러 가기</a></p>
  </div>
<?php else: ?>
  <p class="muted">찜한 일정이 <b>끝나기 3일 전</b>, <b>마지막 날</b>, <b>시작 전날</b>에 🔔 알림으로 알려 드려요.</p>
  <?php foreach ($sections as $k => $sec): if (! $items[$k]) continue; ?>
    <div class="sec-head"><h2><?= e($sec[0]) ?> <small><?= count($items[$k]) ?></small></h2>
      <?php if ($k === 'ended'): ?>
        <form method="post" action="<?= site_url('saved/clear') ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn ghost sm" type="submit">끝난 일정 정리</button></form>
      <?php endif; ?>
    </div>
    <p class="muted"><?= e($sec[1]) ?></p>
    <div class="grid saved-grid<?= $k === 'ended' ? ' is-ended' : '' ?>">
      <?php foreach ($items[$k] as $it): $r = $it['row']; $sid = $it['type'] === 'show' ? $r['show_id'] : $r['contentid']; ?>
        <div class="saved-item">
          <?php if ($it['type'] === 'show') $this->load->view('partials/show_card', array('s' => $r, 'today' => $today));
                else $this->load->view('partials/place_card', array('p' => $r, 'kind' => 'festival', 'today' => $today, 'regions' => $regions)); ?>
          <?php $this->load->view('partials/save_btn', array('compact' => TRUE, 'remove' => TRUE, 'save' => array(
              'ready' => TRUE, 'saved' => TRUE, 'csrf' => $csrf, 'type' => $it['type'], 'id' => $sid, 'next' => '/mypage/saved', 'login' => ''))); ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<script src="<?= asset('assets/js/save-toggle.js') ?>" defer></script>
