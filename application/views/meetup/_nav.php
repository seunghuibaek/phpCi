<?php // $active: list | wish | mine | alerts ?>
<nav class="ttabs mtabs" aria-label="모임 메뉴">
  <a href="<?= site_url('community/meetup') ?>" class="<?= $active === 'list' ? 'on' : '' ?>">🎫 모임 찾기</a>
  <a href="<?= site_url('community/meetup/wish') ?>" class="<?= $active === 'wish' ? 'on' : '' ?>">🙌 모임 요청</a>
  <a href="<?= site_url($member ? 'community/meetup/mine' : 'login?next=' . rawurlencode('/community/meetup/mine')) ?>" class="<?= $active === 'mine' ? 'on' : '' ?>">📋 내 모임</a>
  <a href="<?= site_url($member ? 'community/meetup/alerts' : 'login?next=' . rawurlencode('/community/meetup/alerts')) ?>" class="<?= $active === 'alerts' ? 'on' : '' ?>">🔔 알림 설정</a>
</nav>
