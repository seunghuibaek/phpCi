<nav class="ttabs" aria-label="여행·축제 보기 방식">
  <a href="<?= site_url('travel/list') ?>" class="<?= $active === 'list' ? 'on' : '' ?>"<?= $active === 'list' ? ' aria-current="page"' : '' ?>>📋 행사 목록</a>
  <a href="<?= site_url('travel/weekend') ?>" class="<?= $active === 'weekend' ? 'on' : '' ?>"<?= $active === 'weekend' ? ' aria-current="page"' : '' ?>>🎒 이번 주말</a>
  <a href="<?= site_url('travel/near') ?>" class="<?= $active === 'near' ? 'on' : '' ?>"<?= $active === 'near' ? ' aria-current="page"' : '' ?>>📍 내 주변</a>
  <a href="<?= site_url('travel/calendar') ?>" class="<?= $active === 'calendar' ? 'on' : '' ?>"<?= $active === 'calendar' ? ' aria-current="page"' : '' ?>>🗓️ 캘린더</a>
  <a href="<?= site_url('travel/guide') ?>" class="<?= $active === 'guide' ? 'on' : '' ?>"<?= $active === 'guide' ? ' aria-current="page"' : '' ?>>🧭 여행 정보</a>
  <a href="<?= site_url('travel/wellness') ?>" class="<?= $active === 'wellness' ? 'on' : '' ?>"<?= $active === 'wellness' ? ' aria-current="page"' : '' ?>>🧘 웰니스</a>
</nav>
