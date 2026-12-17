<?php
// 여행지·축제·공연 상세의 '같이 갈 사람 찾기' 카드 + 모집 중인 모임. $meetup_on, $meetups, $p(장소 행), $what('이곳'/'이 축제'/'이 공연')
// 공연처럼 주소·문구가 다르면 $write_url, $label('에 같이 갈 사람 찾기' 대신 쓸 말)을 넘김
if (empty($meetup_on)) return;
?>
<div class="card placemeet">
  <div>
    <b>🤝 <?= e($what) ?><?= isset($label) ? e($label) : '에 같이 갈 사람 찾기' ?></b>
    <p>혼자 가기 아쉽다면 동행·모임 게시판에 모임을 열어 보세요. 제목·지역·장소는 미리 채워 드려요.</p>
  </div>
  <a class="btn" href="<?= e(isset($write_url) ? $write_url : site_url('community/meetup/write?place=' . rawurlencode($p['contentid']))) ?>">모임 만들기</a>
</div>
<?php if (! empty($meetups)): ?>
  <h2><?= e($what) ?>에서 모집 중인 모임</h2>
  <ul class="mlist"><?php foreach ($meetups as $r) $this->load->view('meetup/_row', array('r' => $r)); ?></ul>
<?php endif; ?>
