<h1>📍 내 주변 축제·여행지</h1>
<?php $this->load->view('partials/travel_tabs', array('active' => 'near')); ?>
<p>지금 있는 곳에서 가까운 축제, 관광지, 공연을 거리순으로 보여 드려요.</p>
<p class="note">위치는 가까운 곳을 찾는 데만 쓰고 저장하지 않아요. 약 100m 단위로 줄여서 보냅니다.</p>
<div id="near" data-url="<?= e(site_url('travel/near_list')) ?>">
  <p class="row">
    <label>거리
      <select id="near-km">
        <?php foreach ($radii as $km): ?><option value="<?= (int) $km ?>"<?= $km === 30 ? ' selected' : '' ?>><?= (int) $km ?>km 안</option><?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="button" id="near-go">📍 내 위치로 찾기</button>
  </p>
  <p id="near-msg" class="msg" role="status" hidden></p>
  <div id="near-result" aria-live="polite"></div>
</div>
<noscript><p class="msg">내 주변 찾기는 자바스크립트가 필요해요. <a href="<?= site_url('travel/list') ?>">지역별 행사 목록</a>을 이용해 주세요.</p></noscript>
<script src="<?= asset('assets/js/near.js') ?>" defer></script>
