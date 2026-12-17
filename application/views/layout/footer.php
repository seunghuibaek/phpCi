<?php if (! empty($play_ad)) $this->load->view('partials/coupang_box'); ?>
</main>

<footer class="site-footer">
  <div class="ft-in">
    <div class="ft-cols">
      <div class="ft-brand">
        <a href="<?= site_url() ?>" class="logo"><img class="logo-mark" src="<?= asset('assets/logo.png') ?>" alt="<?= e($site_name) ?> 로고" width="28" height="28"><span class="logo-text"><?= e($site_name) ?></span></a>
        <p class="ft-tagline"><?= e($site_name) ?> — 매일의 일상과 문화, 소소한 즐거움을 기록하는 공간</p>
        <p>영화·공연·여행 이야기와 사람들의 하루, 그리고 잠깐 쉬어 가는 놀이터를 한곳에 모았어요.</p>
      </div>
      <div class="ft-map">
        <h4>사이트맵</h4>
        <div class="ft-map-grid">
          <div>
            <b>이야기</b>
            <a href="<?= site_url('stories') ?>">매거진</a><a href="<?= site_url('movies') ?>">박스오피스</a><a href="<?= site_url('show') ?>">공연 정보</a><a href="<?= site_url('travel') ?>">여행·축제</a><a href="<?= site_url('travel/calendar') ?>">축제 캘린더</a><a href="<?= site_url('travel/guide') ?>">여행 정보</a>
          </div>
          <div>
            <b>커뮤니티</b>
            <a href="<?= site_url('community') ?>">커뮤니티 홈</a><a href="<?= site_url('diary') ?>">오늘이야기</a><a href="<?= site_url('community/meetup') ?>">동행·모임</a>
          </div>
          <div>
            <b>놀이터</b>
            <a href="<?= site_url('play') ?>">놀이터 홈</a><a href="<?= site_url('today') ?>">오늘의 운세</a><a href="<?= site_url('saju') ?>">나의 사주</a><a href="<?= site_url('tarot') ?>">원카드 타로</a><a href="<?= site_url('test/mbti') ?>">심리테스트</a><a href="<?= site_url('lotto') ?>">로또 번호 조합기</a><a href="<?= site_url('puzzle') ?>">퍼즐·아케이드</a><a href="<?= site_url('daily') ?>">데일리 퀴즈</a>
          </div>
        </div>
      </div>
      <div class="ft-contact">
        <h4>안내·문의</h4>
        <a href="<?= site_url('about') ?>">사이트 소개</a><a href="<?= site_url('contact') ?>">문의 안내</a><a href="<?= site_url('privacy') ?>">개인정보처리방침</a>
        <p>사이트 이용 문의와 건의는 커뮤니티의 <a href="<?= site_url('community/qna') ?>">질문·답변</a> 게시판에 남겨 주세요. 운영자의 안내는 <a href="<?= site_url('community') ?>">커뮤니티</a>와 각 게시판 맨 위 공지에서 확인할 수 있어요.</p>
      </div>
    </div>
    <nav class="ft-legal" aria-label="사이트 안내"><a href="<?= site_url('about') ?>">사이트 소개</a><a href="<?= site_url('contact') ?>">문의 안내</a><a href="<?= site_url('privacy') ?>"><b>개인정보처리방침</b></a><a href="<?= site_url('community') ?>">공지</a><a href="<?= site_url('sitemap.xml') ?>">사이트맵(XML)</a></nav>
    <div class="ft-note">
      <p>이 사이트에는 숙소·투어 예약을 돕는 제휴 링크(링크프라이스·마이리얼트립)와 쿠팡 파트너스 광고가 있으며, 링크를 통해 예약하거나 구매하면 운영자가 소정의 수수료를 받을 수 있습니다. 이용자가 내는 금액은 달라지지 않고, 제휴사는 쿠키를 사용할 수 있어요. 자세한 내용은 <a href="<?= site_url('privacy') ?>">개인정보처리방침</a>에서 확인할 수 있어요.</p>
      <p>사주·운세와 심리테스트는 재미로 보는 오락 콘텐츠이며, 의사결정의 근거가 될 수 없습니다. 로또 번호 조합기는 당첨 확률을 높여 주지 않으며 복권 판매·대행과 무관합니다. 사주·로또·심리테스트에 입력한 정보는 브라우저 안에서만 처리되며 서버로 전송·저장되지 않습니다. 게임 기록은 브라우저에 저장되고, 회원으로 로그인한 경우에 한해 게임 최고 기록이 마이페이지용으로 서버에 저장됩니다.</p>
      <p>데이터 출처: 한국관광공사, 영화진흥위원회, 공공데이터포털. 이야기 이모지 그림: <a href="https://github.com/jdecked/twemoji" target="_blank" rel="noopener">Twemoji</a> © Twitter, Inc. and other contributors (<a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC-BY 4.0</a>). © <?= e($site_name) ?></p>
    </div>
  </div>
</footer>

<?php
// 모바일 하단 탭바 (880px 이하에서만 보임, assets/css/modern.css '하단 탭바'). 게임 화면은 조작을 가리지 않게 CSS 로 숨김.
$path = '/' . trim($this->uri->uri_string(), '/');
$tabs = array(
    array('🏠', '홈', '', '#^/$#'),
    array('🎪', '여행·축제', 'travel', '#^/(travel|show|movies|exhibit)#'),
    array('🔮', '운세', 'today', '#^/(today|week|year|saju|tarot)#'),
    array('🎮', '놀이터', 'play', '#^/(play|test|lotto|game|puzzle|arcade|board|daily)#'),
);
?>
<nav class="tabbar" id="tabbar" aria-label="하단 메뉴">
  <?php foreach ($tabs as $tb): ?><a href="<?= site_url($tb[2]) ?>"<?= preg_match($tb[3], $path) ? ' class="on" aria-current="page"' : '' ?>><span class="tb-i" aria-hidden="true"><?= $tb[0] ?></span><span class="tb-t"><?= e($tb[1]) ?></span></a><?php endforeach; ?>
  <button type="button" id="tabbar-menu" aria-controls="drawer"><span class="tb-i" aria-hidden="true">☰</span><span class="tb-t">전체</span></button>
</nav>
<a href="#top" class="to-top" id="toTop" aria-label="맨 위로" hidden>↑</a>
<script type="module" src="<?= asset('assets/js/share.js') ?>"></script><!-- 공유 버튼 (data-share-bar) -->
<?php if (empty($member)): ?><script src="<?= asset('assets/js/guest-streak.js') ?>" defer></script><!-- 비회원 연속 방문 기록 --><?php endif; ?>
<script src="<?= asset('assets/js/pwa.js') ?>" defer></script><!-- 앱 설치 (서비스 워커 pwa-sw.js) -->
<?php if (! empty($seen)): ?>
<script>
// 방문 통계: 화면이 실제로 보인 방문만 셈 (스크립트를 돌리지 않는 수집기와 자동화 브라우저는 빠짐)
(function () {
  var sent = false;
  function seen() {
    if (sent || navigator.webdriver || document.visibilityState !== 'visible' || ! navigator.sendBeacon) return;
    sent = navigator.sendBeacon('<?= site_url('seen') ?>', new URLSearchParams({ t: '<?= e($seen) ?>' }));
  }
  seen();
  document.addEventListener('visibilitychange', seen);
})();
</script>
<?php endif; ?>

<script>
(function () {
  var burger = document.getElementById('burger'), drawer = document.getElementById('drawer');
  // 메뉴가 열려 있는 동안 뒤 화면은 고정하고, 메뉴는 남은 화면 높이 안에서만 스크롤
  function fitDrawer() { drawer.style.maxHeight = (window.innerHeight - drawer.getBoundingClientRect().top) + 'px'; }
  function setDrawer(open) {
    if (open) drawer.removeAttribute('hidden'); else drawer.setAttribute('hidden', '');
    document.documentElement.classList.toggle('menu-open', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? '메뉴 닫기' : '메뉴 열기');
    if (open) { drawer.scrollTop = 0; fitDrawer(); }
  }
  burger.addEventListener('click', function () { setDrawer(drawer.hasAttribute('hidden')); });
  window.addEventListener('resize', function () {
    if (drawer.hasAttribute('hidden')) return;
    if (getComputedStyle(burger).display === 'none') setDrawer(false); else fitDrawer();   // 넓은 화면으로 바뀌면 닫기
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) setDrawer(false); });   // 뒤로 가기로 돌아왔을 때
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ! drawer.hasAttribute('hidden')) { setDrawer(false); burger.focus(); } });
  // 헤더 검색: 아이콘을 누르면 검색 줄이 열리고, 고른 곳(전체=통합 검색 /search, 축제·공연)으로 검색어를 보냄
  var sb = document.getElementById('hd-search'), sp = document.getElementById('search-panel');
  if (sb && sp) {
    var sf = document.getElementById('sp-form'), sw = document.getElementById('sp-where'), sq = document.getElementById('sp-q');
    var hints = ['축제·공연·영화·게임·글 (예: 크리스마스)', '축제 이름이나 지역 (예: 불꽃, 부산)', '공연명이나 공연장 (예: 레미제라블)'];
    sb.addEventListener('click', function () {
      var open = sp.hasAttribute('hidden');
      if (open) { sp.removeAttribute('hidden'); sq.focus(); } else sp.setAttribute('hidden', '');
      sb.setAttribute('aria-expanded', String(open));
    });
    sw.addEventListener('change', function () { sf.action = sw.value; sq.placeholder = hints[sw.selectedIndex] || ''; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ! sp.hasAttribute('hidden')) { sp.setAttribute('hidden', ''); sb.setAttribute('aria-expanded', 'false'); sb.focus(); } });
  }
  // 하단 탭바: '전체' 는 햄버거와 같은 메뉴를 열고, 입력칸에 글자를 쓰는 동안(화면 키보드)에는 숨김
  var tm = document.getElementById('tabbar-menu'), tbar = document.getElementById('tabbar');
  if (tm) tm.addEventListener('click', function () { window.scrollTo(0, 0); setDrawer(drawer.hasAttribute('hidden')); });
  if (tbar) {
    var typing = function (t) { return t && /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) && ! /^(checkbox|radio|button|submit|range|file)$/.test(t.type || ''); };
    document.addEventListener('focusin', function (e) { if (typing(e.target)) tbar.classList.add('is-off'); });
    document.addEventListener('focusout', function () { tbar.classList.remove('is-off'); });
  }
  var toTop = document.getElementById('toTop');
  window.addEventListener('scroll', function () { toTop.hidden = window.scrollY < 480; }, { passive: true });
  toTop.addEventListener('click', function (e) { e.preventDefault(); window.scrollTo({ top: 0, behavior: 'smooth' }); });
<?php if (! empty($tick)): ?>
  // 자동 갱신: 예정 시각이 지났다면 방문자 화면과 별개로 서버가 데이터를 갱신합니다.
  window.addEventListener('load', function () { setTimeout(function () { try { fetch('<?= site_url('cron/tick') ?>', { method: 'POST', cache: 'no-store', keepalive: true }); } catch (e) {} }, 1500); });
<?php endif; ?>
})();
</script>
</body>
</html>
