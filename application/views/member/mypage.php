<?php
// 마이페이지: 상단 프로필 배너(핵심 숫자) + 탭(미션 · 찜·코스 · 게임 기록 · 내 이야기 · 계정·설정). 탭은 mypage-tabs.js 가 켬 (JS 가 없으면 모든 구역이 세로로 이어져 보임).
$has_saves = isset($saves) && $saves !== NULL;
$has_courses = isset($courses) && $courses !== NULL;
$n_saves = $has_saves ? (int) $saves['live'] : 0;
$n_courses = $has_courses ? (int) $courses['total'] : 0;
$n_games = count($records);
$streak = ! empty($daily) ? (int) $daily['visit_streak'] : 0;
$tabs = array();
if (! empty($daily)) $tabs['mission'] = array('🎯 오늘의 미션', ' ' . (int) $daily['done'] . '/' . (int) $daily['total']);
if ($has_saves || $has_courses) $tabs['plans'] = array('⭐ 찜·코스', $n_saves + $n_courses > 0 ? ' ' . ($n_saves + $n_courses) : '');
$tabs['games'] = array('🎮 게임 기록', $n_games > 0 ? ' ' . $n_games : '');
$tabs['stories'] = array('✍️ 내 이야기', (int) $diary_total > 0 ? ' ' . (int) $diary_total : '');
$tabs['settings'] = array('⚙️ 계정·설정', '');
// D-day 뱃지: 진행 중이면 끝까지 남은 일수, 시작 전이면 시작까지 (3일 이하는 강조색)
$dday = function ($r, $tday) {
    if ($r['start_dt'] > $tday) { $n = days_between($tday, $r['start_dt']); return array('시작 D-' . $n, $n <= 3 ? 'soon' : 'wait'); }
    $n = days_between($tday, $r['end_dt']);
    return array($n === 0 ? 'D-Day' : 'D-' . $n, $n <= 3 ? 'hot' : 'live');
};
?>
<h1 class="sr-only">마이페이지</h1>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>

<div class="mp" id="mp">
<section class="mp-hero" aria-label="내 프로필">
  <div class="mp-who">
    <div class="mp-av">
      <?php if (! empty($member['icon_path'])): ?><img class="my-avatar my-avatar-img" src="<?= e(base_url($member['icon_path'])) ?>" alt="내 아이콘" width="56" height="56"><?php else: ?><div class="my-avatar" aria-hidden="true"><?= e(mb_substr($member['nickname'], 0, 1)) ?></div><?php endif; ?>
      <a class="mp-av-edit" href="#icon" title="내 아이콘 바꾸기" aria-label="내 아이콘 바꾸기">✏️</a>
    </div>
    <div class="mp-id">
      <b class="mp-nick"><?= e($member['nickname']) ?></b>
      <span class="mp-sub"><?= Member_auth::is_placeholder_email($member['email']) ? 'SNS 계정으로 가입' : e($member['email']) ?> · 가입일 <?= e(substr($member['created_at'], 0, 10)) ?></span>
    </div>
  </div>
  <dl class="mp-stats">
    <?php if (! empty($daily)): ?><div class="s-green"><dt>연속 출석</dt><dd><b><?= $streak ?></b>일</dd></div><?php endif; ?>
    <?php if ($has_saves): ?><div class="s-coral"><dt>찜한 일정</dt><dd><b><?= $n_saves ?></b>개</dd></div><?php endif; ?>
    <div class="s-indigo"><dt>게임 기록</dt><dd><b><?= $n_games ?></b>종</dd></div>
  </dl>
  <div class="mp-actions">
    <a class="btn sm" href="<?= site_url('mypage/activity') ?>">📋 내 활동</a>
    <?php if (msg_unread($member) !== NULL): ?><a class="btn ghost sm" href="<?= site_url('messages') ?>">✉️ 쪽지<?= msg_unread($member) ? ' ' . (int) msg_unread($member) : '' ?></a><?php endif; ?>
    <a class="btn ghost sm" href="<?= site_url('mypage/profile') ?>">내 정보 수정</a>
    <form method="post" action="<?= site_url('logout') ?>"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><button class="btn ghost sm" type="submit">로그아웃</button></form>
  </div>
</section>

<nav class="mp-tabs" role="tablist" aria-label="마이페이지 메뉴">
  <?php foreach ($tabs as $tid => $t): ?><a role="tab" id="tabbtn-<?= $tid ?>" data-mp-tab="<?= $tid ?>" href="#panel-<?= $tid ?>" aria-controls="panel-<?= $tid ?>"><?= $t[0] ?><small><?= e($t[1]) ?></small></a><?php endforeach; ?>
</nav>

<?php if (isset($tabs['mission'])): ?>
<div class="mp-panel" id="panel-mission" role="tabpanel" aria-labelledby="tabbtn-mission" data-mp-panel="mission">
<?php $this->load->view('partials/daily_check', array('daily' => $daily)); ?>
</div>
<?php endif; ?>

<?php if (isset($tabs['plans'])): $tday = today_ymd(); ?>
<div class="mp-panel" id="panel-plans" role="tabpanel" aria-labelledby="tabbtn-plans" data-mp-panel="plans">
<?php if ($has_saves): ?>
<div class="sec-head"><h2>⭐ 찜한 일정</h2><a href="<?= site_url('mypage/saved') ?>">모두 보기 →</a></div>
<?php if (! $saves['rows']): ?>
<div class="card my-empty"><p>공연·축제 상세에서 <b>☆ 찜하기</b>를 누르면 여기에 모여요. 끝나기 3일 전과 마지막 날에 알림도 보내 드려요.<?= $saves['ended'] ? ' (지난 일정 ' . (int) $saves['ended'] . '개)' : '' ?></p></div>
<?php else: ?>
<ul class="mp-list">
  <?php foreach ($saves['rows'] as $it): $r = $it['row']; $isShow = $it['type'] === 'show'; list($dtxt, $dcls) = $dday($r, $tday); ?>
  <li><a href="<?= e(site_url($isShow ? 'show/' . $r['show_id'] : 'travel/festival/' . $r['contentid'])) ?>">
    <span class="mp-dd d-<?= $dcls ?>"><?= e($dtxt) ?></span>
    <span class="mp-main"><span class="mp-tag"><?= $isShow ? '#공연' : '#축제' ?></span><b><?= e($r['title']) ?></b></span>
    <span class="mp-go" aria-hidden="true">›</span></a></li>
  <?php endforeach; ?>
</ul>
<?php if ($saves['live'] > count($saves['rows'])): ?><p class="note">외 <?= (int) ($saves['live'] - count($saves['rows'])) ?>개 일정이 더 있어요.</p><?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<?php if ($has_courses): ?>
<div class="sec-head"><h2>🧭 내 나들이 코스</h2><a href="<?= site_url('mypage/courses') ?>">모두 보기 →</a></div>
<?php if (! $courses['rows']): ?>
<div class="card my-empty"><p>축제·여행지 상세의 <b>🧭 주말 나들이 코스 만들기</b>로 만든 코스를 저장하면 여기에 모여요.</p></div>
<?php else: ?>
<ul class="mp-list">
  <?php foreach ($courses['rows'] as $r): ?>
  <li><a href="<?= e(Course_model::url($r)) ?>">
    <span class="mp-dd d-course" aria-hidden="true">🧭</span>
    <span class="mp-main"><b><?= e($r['title']) ?></b><small><?= e(mb_strimwidth($r['names'], 0, 46, '…')) ?></small></span>
    <span class="mp-go" aria-hidden="true">›</span></a></li>
  <?php endforeach; ?>
</ul>
<?php if ($courses['total'] > count($courses['rows'])): ?><p class="note">외 <?= (int) ($courses['total'] - count($courses['rows'])) ?>개 코스가 더 있어요.</p><?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</div>
<?php endif; ?>

<div class="mp-panel" id="panel-games" role="tabpanel" aria-labelledby="tabbtn-games" data-mp-panel="games">
<div class="sec-head"><h2>내 게임 기록</h2><a href="<?= site_url('play') ?>">놀이터 가기 →</a></div>
<?php if (! $records): ?>
<div class="card my-empty"><p>아직 기록이 없어요. 퍼즐·아케이드·미니게임을 하면 최고 기록이 자동으로 모여요.</p><p><a class="btn sm" href="<?= site_url('play') ?>">놀이터 가기</a></p></div>
<?php else: ?>
<div class="rec-grid">
  <?php foreach ($records as $g): ?>
  <section class="card rec-card">
    <h3><span class="rec-ic t-<?= e($g['tone']) ?>" aria-hidden="true"><?= $g['icon'] ?></span><a href="<?= site_url($g['url']) ?>"><?= e($g['name']) ?></a></h3>
    <ul class="rec-list">
      <?php foreach ($g['rows'] as $r): ?>
      <li><span class="rec-lv"><?= e($r['label']) ?></span><b class="rec-val"><?= e($r['text']) ?></b><small class="rec-dt"><?= e($r['date']) ?></small></li>
      <?php endforeach; ?>
    </ul>
    <a class="rec-again" href="<?= site_url($g['url']) ?>">다시 도전하기 →</a>
  </section>
  <?php endforeach; ?>
</div>
<p class="note">게임을 할 때마다 더 좋은 기록만 자동으로 저장돼요. 이 브라우저에 있던 예전 기록도 로그인하고 게임 페이지를 열면 함께 올라가요.</p>
<?php endif; ?>
</div>

<div class="mp-panel" id="panel-stories" role="tabpanel" aria-labelledby="tabbtn-stories" data-mp-panel="stories">
<div class="sec-head"><h2>오늘 이야기</h2><a class="btn sm" href="<?= site_url('diary/write') ?>">+ 새 글 쓰기</a></div>
<?php if (! empty($pending_draft)): ?>
<p class="draft-note">✏️ 임시저장된 이야기가 있어요<?= $pending_draft['title'] !== '' ? ' · ' . e(mb_substr($pending_draft['title'], 0, 30)) : '' ?> <a class="btn sm" href="<?= e(site_url('diary/write')) ?>">이어서 쓰기</a></p>
<?php endif; ?>
<?php $this->load->view('diary/_summary', array('summary' => $summary)); ?>
<?php if (! $diaries): ?>
<div class="card my-empty"><p>아직 쓴 이야기가 없어요. 오늘 하루를 기록해 보세요.</p><p><a class="btn sm" href="<?= site_url('diary/write') ?>">✍️ 첫 이야기 쓰기</a></p></div>
<?php else: ?>
<div class="grid dgrid">
  <?php foreach ($diaries as $r): ?>
    <a class="bcard" href="<?= site_url('diary/' . $r['id']) ?>">
      <div class="bimg">
        <?php if (! empty($r['cover'])): ?><img src="<?= e(base_url($r['cover'])) ?>" alt="<?= e($r['title']) ?> 대표 사진" loading="lazy"><?php else: ?><div class="bph" aria-hidden="true">📔</div><?php endif; ?>
        <span class="bcat"><?= $r['visibility'] === 'public' ? '🌐 공개' : '🔒 나만 보기' ?></span>
      </div>
      <div class="bbody"><h3><?= e($r['title']) ?></h3><p><?= e($r['excerpt']) ?></p><div class="bmeta"><?= e(str_replace('-', '.', $r['diary_date'])) ?></div></div>
    </a>
  <?php endforeach; ?>
</div>
<p class="mydiary-links"><a class="btn sm" href="<?= site_url('diary/write') ?>">✍️ 이야기 쓰기</a> <a class="btn ghost sm" href="<?= site_url('diary/mine') ?>">내 이야기 전체 보기 (<?= (int) $diary_total ?>)</a> <a class="btn ghost sm" href="<?= site_url('diary') ?>">공개 이야기 보기</a></p>
<?php endif; ?>
</div>

<div class="mp-panel" id="panel-settings" role="tabpanel" aria-labelledby="tabbtn-settings" data-mp-panel="settings">
<div class="mp-set">
<?php if (! empty($landing_groups)): ?>
<section class="card landing-box" id="landing">
  <div class="landing-text">
    <h2>로그인 후 첫 화면</h2>
    <p class="note">로그인하면 이 화면으로 이동해요. (보던 페이지가 있으면 그곳으로 돌아가요)</p>
  </div>
  <?php if (empty($landing_ready)): ?>
    <p class="note">아직 이 기능을 쓸 수 없어요. 곧 열릴 예정이에요.</p>
  <?php else: ?>
  <form method="post" action="<?= site_url('mypage/landing') ?>" class="landing-form">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <label class="landing-sel"><span class="sr-only">첫 화면</span>
      <select name="landing">
        <option value=""<?= $landing_cur === '' ? ' selected' : '' ?>>메인 화면 (기본)</option>
        <?php foreach ($landing_groups as $gname => $items): ?>
        <optgroup label="<?= e($gname) ?>">
          <?php foreach ($items as $path => $label): ?><option value="<?= e($path) ?>"<?= $landing_cur === $path ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </optgroup>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn sm" type="submit">저장</button>
  </form>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if (! empty($icon_ready)): ?>
<section class="card icon-box" id="icon">
  <h2>내 아이콘</h2>
  <p class="icon-help">글과 댓글의 닉네임 앞에 나오는 작은 사진이에요. 올리면 <b>운영자가 확인한 뒤</b> 적용되고, <?= (int) Member_icon::AUTO_HOURS ?>시간 안에 처리되지 않으면 자동으로 적용돼요. 성인물·폭력적인 이미지, 타인의 사진, 광고는 허용되지 않아요.</p>
  <div class="icon-row">
    <div class="icon-cur">
      <?php if (! empty($member['icon_path'])): ?><img class="icon-big" src="<?= e(base_url($member['icon_path'])) ?>" alt="내 프로필 아이콘" width="80" height="80"><?php else: ?><span class="icon-big icon-none" aria-hidden="true"><?= e(mb_substr($member['nickname'], 0, 1)) ?></span><?php endif; ?>
      <small><?= ! empty($member['icon_path']) ? '지금 쓰는 아이콘' : '아직 없어요' ?></small>
    </div>
    <?php if (! empty($icon_pending)): $left = Member_icon::seconds_left($icon_pending['created_at']); ?>
    <div class="icon-cur">
      <img class="icon-big" src="<?= e(base_url($icon_pending['path'])) ?>" alt="승인 대기 중인 프로필 아이콘" width="80" height="80">
      <small>확인 중 · <?= $left > 3600 ? '약 ' . (int) ceil($left / 3600) . '시간 안에' : '곧' ?> 적용돼요</small>
    </div>
    <?php endif; ?>
  </div>
  <?php if (! empty($icon_latest) && $icon_latest['status'] === 'rejected'): ?>
  <p class="icon-rej">최근에 올린 아이콘이 허용되지 않았어요<?= ! empty($icon_latest['reason']) ? ' (사유: ' . e($icon_latest['reason']) . ')' : '' ?>. 다른 사진으로 다시 올려 주세요.</p>
  <?php endif; ?>
  <form class="icon-form" method="post" action="<?= site_url('mypage/icon') ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="file" name="icon" accept="image/jpeg,image/png,image/gif,image/webp" required>
    <button class="btn sm" type="submit"><?= ! empty($member['icon_path']) || ! empty($icon_pending) ? '새 아이콘 신청' : '아이콘 신청' ?></button>
  </form>
  <small class="icon-note">JPG·PNG·GIF·WEBP, 5MB 이하. 가운데를 정사각형으로 잘라 작게 줄여서 써요. 하루 5번까지 신청할 수 있어요.</small>
  <?php if (! empty($icon_pending) || ! empty($member['icon_path'])): ?>
  <form class="icon-acts" method="post" action="<?= site_url('mypage/icon/delete') ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <?php if (! empty($icon_pending)): ?><button class="btn ghost sm" type="submit" name="do" value="cancel">신청 취소</button><?php endif; ?>
    <?php if (! empty($member['icon_path'])): ?><button class="btn ghost sm" type="submit" name="do" value="remove">아이콘 내리기</button><?php endif; ?>
  </form>
  <?php endif; ?>
</section>
<script src="<?= asset('assets/js/icon-upload.js') ?>" defer></script>
<?php endif; ?>
</div>
</div>
</div>
<script src="<?= asset('assets/js/mypage-tabs.js') ?>" defer></script>
