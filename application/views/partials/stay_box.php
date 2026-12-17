<?php
// 제휴 링크 박스 (숙소 찾기). 링크 만드는 규칙은 config/affiliate.php · helper affiliate_links()
// $region: 지역 짧은 이름. 검색어가 있는 지역은 그 지역 숙소 검색으로, 없으면 관리자 설정의 대표 링크로 연결
$links = affiliate_links(isset($region) ? (string) $region : '', isset($addr) ? (string) $addr : '');
if (! $links) return;
?>
<aside class="card staybox" aria-label="숙소 찾기 제휴 안내">
  <div>
    <b>🛏 <?= ! empty($region) ? e($region) . ' 여행, ' : '' ?>숙소와 즐길 거리는 정하셨나요?</b>
    <p class="staybox-note">제휴 링크 안내: 아래 링크를 통해 예약하시면 운영자가 소정의 수수료를 받을 수 있으며, 이용자가 내는 금액은 달라지지 않아요.</p>
  </div>
  <div class="staybox-btns">
    <?php foreach ($links as $label => $u): ?><a class="btn ghost sm" href="<?= e($u) ?>" target="_blank" rel="sponsored nofollow noopener"><?= e($label) ?></a><?php endforeach; ?>
  </div>
</aside>
