<?php
// 쿠팡 파트너스 배너. 설정: config/affiliate.php 의 coupang_banner
// 대가성 고지는 광고 바로 위에 항상 함께 보여야 함. 광고 차단 등으로 스크립트를 못 불러오면 칸을 통째로 감춤
$this->config->load('affiliate', TRUE);
$cp = $this->config->item('coupang_banner', 'affiliate');
if (! $cp) return;
if ($this->input->get('n') !== NULL) return;   // 공유 링크의 이름이 주소에 있으면 광고 업체로 넘어가지 않게 광고를 띄우지 않음
?>
<aside class="coupang-box" id="coupang-box" aria-label="쿠팡 파트너스 광고">
  <p class="coupang-note">이 포스팅은 쿠팡 파트너스 활동의 일환으로, 이에 따른 일정액의 수수료를 제공받습니다.</p>
  <script src="https://ads-partners.coupang.com/g.js"></script>
  <script>
  (function () {
    var box = document.getElementById('coupang-box');
    if (! window.PartnersCoupang) { box.hidden = true; return; }
    var cfg = <?= json_encode($cp, JSON_HEX_TAG) ?>;
    // 좁은 화면에서는 칸 너비에 맞춤
    cfg.width = String(Math.min(cfg.width, box.clientWidth || cfg.width));
    cfg.height = String(cfg.height);
    cfg.tsource = '';
    new PartnersCoupang.G(cfg);
  })();
  </script>
</aside>
