<?php $T = Updater::TASKS + array('push' => '웹 푸시 발송'); ?>
<div class="cols">
  <section class="panel">
    <h2>🎬 영화 박스오피스</h2>
    <p class="muted">KOBIS 일별 박스오피스 + 상세, KMDb(포스터·줄거리)를 가져와 DB에 저장합니다.</p>
    <p>기준일 <b><?= $movie['latest'] ? e($movie['latest']) : '-' ?></b> · 영화 <?= (int) $movie['movies'] ?>편 · 마지막 성공 <b><?= $last_ok['movies'] ? e(substr($last_ok['movies'], 0, 16)) : '-' ?></b></p>
    <p class="keys"><span class="pill <?= $has_key['movies'] ? 'ok' : 'fail' ?>">KOBIS <?= $has_key['movies'] ? '키 있음' : '키 없음(필수)' ?></span> <span class="pill <?= $has_key['kmdb'] ? 'ok' : 'draft' ?>">KMDb <?= $has_key['kmdb'] ? '있음' : '없음' ?></span></p>
    <div class="btn-row">
      <button class="btn js-run" data-task="movies">영화 순위 갱신</button>
      <button class="btn ghost js-run" data-task="movies" data-force="1" title="최근 7일 안에 받은 영화도 포스터·줄거리를 다시 조회합니다">강제 전체 갱신</button>
    </div>
  </section>
  <section class="panel">
    <h2>🎪 축제 · 관광지</h2>
    <p class="muted">한국관광공사 TourAPI에서 진행·예정 행사와 지역별 대표 관광지를 가져옵니다.</p>
    <p>진행 중 <b><?= (int) $place['ongoing'] ?></b> · 예정 <b><?= (int) $place['upcoming'] ?></b> · 관광지 <b><?= (int) $place['spots'] ?></b> · 설명 미수집 <b><?= (int) $place['no_overview'] ?></b>건 · 마지막 성공 <b><?= $last_ok['travel'] ? e(substr($last_ok['travel'], 0, 16)) : '-' ?></b></p>
    <p class="keys"><span class="pill <?= $has_key['travel'] ? 'ok' : 'fail' ?>">공공데이터포털 <?= $has_key['travel'] ? '키 있음' : '키 없음(필수)' ?></span></p>
    <div class="btn-row">
      <button class="btn js-run" data-task="travel">축제 정보 갱신</button>
      <button class="btn ghost js-run" data-task="details" data-details="100" title="설명(overview)이 비어 있는 항목을 100건 채웁니다">상세 설명 100건 채우기</button>
      <button class="btn ghost js-run" data-task="wellness" title="한국관광공사 웰니스관광정보로 웰니스 장소를 받습니다 (자동은 7일마다, 공공데이터포털 활용신청 필요)">웰니스 장소 갱신</button>
    </div>
    <p class="muted">‘축제 정보 갱신’은 목록을 받고 상세 설명을 <?= (int) $details_per_run ?>건 채웁니다. 설명이 많이 비어 있으면 ‘상세 설명 채우기’를 여러 번 눌러 주세요. (호스팅 실행 시간 제한 때문에 나누어 실행합니다)</p>
    <h3>🌤️ 축제 날씨 (기상청)</h3>
    <p class="muted">앞으로 10일 안에 열리는 축제 위치의 단기·중기예보를 받아 축제 페이지에 보여 줍니다. 같은 공공데이터포털 키를 쓰지만, 포털에서 <b>기상청_단기예보 조회서비스</b>와 <b>기상청_중기예보 조회서비스</b>를 따로 활용신청해야 합니다. 미세먼지를 보이려면 <b>한국환경공단_에어코리아_대기오염정보</b>도 신청하세요(지금 날씨·미세먼지는 페이지를 열 때 1시간 단위로 받음).</p>
    <?php if (empty($weather_ready)): ?><p><span class="pill fail">weather_cache 테이블 없음</span> phpMyAdmin 에서 <code>sql/migrate_weather.sql</code> 을 실행하세요.</p><?php endif; ?>
    <p>마지막 성공 <b><?= ! empty($last_ok['weather']) ? e(substr($last_ok['weather'], 0, 16)) : '-' ?></b> (매일 축제 갱신 40분 뒤 자동 실행)</p>
    <div class="btn-row"><button class="btn ghost js-run" data-task="weather"<?= empty($weather_ready) ? ' disabled' : '' ?>>축제 날씨 갱신</button></div>
  </section>
  <section class="panel">
    <h2>🖼️ 전시 (문화포털)</h2>
    <p class="muted">한국문화정보원 문화포털 전시 정보를 받아 /exhibit(공연·영화 &gt; 전시)에 보여 줍니다. 공공데이터포털 키(DATA_GO_KR_KEY)로 <b>한국문화정보원_한눈에보는문화정보조회서비스</b> 활용신청이 되어 있어야 해요. 자동 갱신은 매일 06:35, 상세는 초당 요청 제한 때문에 천천히, 한 번에 40건씩 이어 받습니다.</p>
    <?php if (empty($exhibit_ready)): ?><p><span class="pill fail">exhibits 테이블 없음</span> phpMyAdmin 에서 <code>sql/migrate_exhibits.sql</code> 을 실행하세요.</p><?php endif; ?>
    <p>보이는 전시 <b><?= (int) $exhibit['live'] ?></b> · 무료 <b><?= (int) $exhibit['free'] ?></b> · 소개글 있는 전시 <b><?= (int) $exhibit['with_text'] ?></b> · 상세 미수집 <b><?= (int) $exhibit['no_detail'] ?></b> · 마지막 성공 <b><?= $exhibit_ok ? e(substr($exhibit_ok, 0, 16)) : '-' ?></b></p>
    <p class="keys"><span class="pill <?= $has_key['travel'] ? 'ok' : 'fail' ?>">공공데이터포털 <?= $has_key['travel'] ? '키 있음' : '키 없음(필수)' ?></span></p>
    <div class="btn-row"><button class="btn js-run" data-task="exhibits"<?= empty($exhibit_ready) ? ' disabled' : '' ?>>전시 갱신</button></div>
  </section>
  <section class="panel">
    <h2>🎭 공연 (KOPIS)</h2>
    <p class="muted">공연예술통합전산망 오픈 API에서 오늘부터 약 2개월 안에 진행·예정인 전국 공연과 상세(출연진·줄거리·예매처)를 가져옵니다.</p>
    <p>공연 중 <b><?= (int) $show['ongoing'] ?></b> · 예정 <b><?= (int) $show['upcoming'] ?></b> · 상세 미수집 <b><?= (int) $show['no_detail'] ?></b>건 · 예매 순위 <b><?= (int) $show['rank'] ?></b>건 (마지막 성공 <?= $last_ok['show_rank'] ? e(substr($last_ok['show_rank'], 0, 16)) : '-' ?>) · 목록 마지막 성공 <b><?= $last_ok['shows'] ? e(substr($last_ok['shows'], 0, 16)) : '-' ?></b></p>
    <p class="keys"><span class="pill <?= $has_key['shows'] ? 'ok' : 'fail' ?>">KOPIS <?= $has_key['shows'] ? '키 있음' : '키 없음(필수)' ?></span></p>
    <div class="btn-row">
      <button class="btn js-run" data-task="shows">공연 정보 갱신</button>
      <button class="btn ghost js-run" data-task="show_rank" title="장르별 최근 7일 예매 순위 TOP 50을 갱신합니다">예매 순위 갱신</button>
      <button class="btn ghost js-run" data-task="show_details" data-details="100" title="상세가 비어 있는 공연을 100건 채웁니다">공연 상세 100건 채우기</button>
    </div>
    <p class="muted">‘공연 정보 갱신’은 목록을 받고 상세를 <?= (int) $shows_details_per_run ?>건 채웁니다. 그 뒤에도 자동 갱신이 4시간마다 상세를 <?= (int) $shows_details_per_run ?>건씩 이어 받아요. 급하면 ‘공연 상세 채우기’를 눌러 주세요.</p>
  </section>
  <section class="panel">
    <h2>📝 매거진 자동 글</h2>
    <p class="muted"><b>정기 글</b>(손대지 않아도 자동 발행): 목~토 주말 축제 · 월~수 지난주 박스오피스 · 매월 1~3일 띠별 운세 · 매월 3~7일 도서관 인기 대출 책 · 화·금 책 한 권 소개(도서관 정보나루 키가 있을 때). 이 사이트의 축제·날씨·박스오피스·운세 데이터로 만들고, 때가 된 글만 매일 06:55쯤 확인해 만듭니다.</p>
    <p class="muted"><b>읽을거리</b>: 국가유산청 유산 소개(하루 <?= (int) $feed['heritage_count'] ?>편)에 가까운 축제·관광지·지도를 붙여 바로 발행합니다. 주변에 함께 둘러볼 곳이 없으면 원문뿐이라 초안으로만 둡니다. YouTube 영상 수집은 중단했습니다.</p>
    <p>남은 초안 <b><?= (int) $feed['drafts'] ?></b>건 · 읽을거리 마지막 성공 <b><?= $feed['last_ok'] ? e(substr($feed['last_ok'], 0, 16)) : '-' ?></b> · 읽을거리 자동 수집 <b><?= $feed['auto'] ? '켜짐' : '꺼짐' ?></b></p>
    <p class="keys"><span class="pill ok">키 불필요</span></p>
    <div class="btn-row">
      <button class="btn js-run" data-task="digest">정기 글 지금 확인</button>
      <button class="btn ghost js-run" data-task="feed">읽을거리 지금 수집</button>
    </div>
  </section>
  <section class="panel">
    <h2>🔔 웹 푸시 알림</h2>
    <p class="muted">알림을 켠 브라우저에 하루 한 번 알림 신호를 보냅니다. 외부 cron 이 <code>/cron/run/push</code> 를 부르면 <b>오늘 아직 못 받은 구독에만</b> 바로 보내므로 여러 번 불러도 중복 발송되지 않습니다. 다른 <code>/cron/run/…</code> 작업 뒤에도 08시 이후 하루 한 번 자동으로 보냅니다.</p>
    <?php if (! $push['ready']): ?><p><span class="pill fail">push_subs 테이블 없음</span> phpMyAdmin 에서 <code>sql/migrate_push.sql</code> 을 실행하세요.</p><?php endif; ?>
    <p>구독 <b><?= (int) $push['subs'] ?></b>건 · 마지막 발송 처리 <b><?= $push['last_ok'] ? e(substr($push['last_ok'], 0, 16)) : '-' ?></b></p>
    <p class="muted">cron-job.org 등에 <b>매일 08:00(한국 시간)</b> 작업으로 등록하세요. 호출하면 곧바로 발송되며, 결과는 아래 갱신 기록에 남습니다.</p>
    <code class="copy"><?= e($push_url) ?></code>
  </section>
</div>

<div id="run-result" class="run-result" hidden></div>

<section class="panel">
  <h2>⏱ 자동 갱신</h2>
  <form method="post" action="<?= mgr_url('api/save_auto') ?>" class="auto-form">
    <?= csrf_input($csrf) ?>
    <label class="check"><input type="checkbox" name="auto_update" value="1" <?= $auto ? 'checked' : '' ?>> 자동 갱신 사용</label>
    <label class="fld sm">영화 갱신 시각<select name="movies_hour"><?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= $movies_hour === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option><?php endfor; ?></select></label>
    <label class="fld sm">축제 갱신 시각<select name="travel_hour"><?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= $travel_hour === $h ? 'selected' : '' ?>><?= sprintf('%02d:10', $h) ?></option><?php endfor; ?></select></label>
    <label class="fld sm">공연 갱신 시각<select name="shows_hour"><?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= $shows_hour === $h ? 'selected' : '' ?>><?= sprintf('%02d:20', $h) ?></option><?php endfor; ?></select></label>
    <label class="fld sm">공연 1회 상세 채우기<input type="number" name="shows_details_per_run" min="0" max="200" value="<?= (int) $shows_details_per_run ?>"></label>
    <label class="fld sm">1회 상세 설명 채우기<input type="number" name="details_per_run" min="0" max="200" value="<?= (int) $details_per_run ?>"></label>
    <label class="check"><input type="checkbox" name="feed_auto" value="1" <?= $feed['auto'] ? 'checked' : '' ?>> 매거진 읽을거리 매일 수집</label>
    <label class="fld sm">읽을거리 수집 시각<select name="feed_hour"><?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= $feed['hour'] === $h ? 'selected' : '' ?>><?= sprintf('%02d:40', $h) ?></option><?php endfor; ?></select></label>
    <label class="fld sm">1회 국가유산 글 수<input type="number" name="feed_heritage_count" min="0" max="5" value="<?= (int) $feed['heritage_count'] ?>"></label>
    <label class="fld">주간 영상 모음 분야 <small>(한 줄에 "분야: 검색어, 검색어". 금~일 발행, YOUTUBE_KEY 필요<?= $has_key['youtube'] ? '' : ' — 지금 키 없음' ?>)</small><textarea name="yt_topics" rows="4"><?= e($feed['yt_topics']) ?></textarea></label>
    <label class="check"><input type="checkbox" name="regen_token" value="1"> cron 주소 토큰 새로 만들기</label>
    <button class="btn" type="submit">저장</button>
  </form>
  <div class="howto">
    <h3>자동 갱신이 동작하는 방식</h3>
    <ol>
      <li><b>방문자 기반 (설정 없이 동작)</b> — 정해진 시각이 지난 뒤 첫 방문자가 사이트를 열면, 페이지가 다 뜬 다음 브라우저가 뒤에서 갱신을 요청합니다. 방문자 화면은 느려지지 않습니다. 방문이 하나도 없는 날은 갱신되지 않습니다.</li>
      <li><b>외부 호출 (정확한 시각 권장)</b> — 호스팅에 cron 이 있으면 아래 주소를 호출하게 하거나, cron-job.org 같은 무료 서비스에 등록하세요.
        <code class="copy"><?= e($cron_url) ?></code>
        <small>작업별: <code>/cron/run/movies</code>, <code>/cron/run/travel</code>, <code>/cron/run/details</code>, <code>/cron/run/shows</code>, <code>/cron/run/show_details</code>, <code>/cron/run/show_rank</code>, <code>/cron/run/feed</code>, <code>/cron/run/digest</code>, <code>/cron/run/weather</code>, <code>/cron/run/push</code>(웹 푸시 발송), <code>/cron/run/force</code> (뒤에 <code>?token=…</code>). 토큰은 비밀번호처럼 다루세요.</small></li>
    </ol>
    <?php if ($lock !== '' && strtotime($lock) > time()): ?>
      <p class="alert warn">현재 갱신 작업이 실행 중입니다 (잠금 만료 <?= e(substr($lock, 11, 5)) ?>). 비정상 종료로 멈춘 경우에만 해제하세요.
        <form method="post" action="<?= mgr_url('api/unlock') ?>" class="inline"><?= csrf_input($csrf) ?><button class="btn sm ghost">잠금 해제</button></form></p>
    <?php endif; ?>
  </div>
</section>

<section class="panel flush">
  <h2 class="pad">갱신 기록</h2>
  <?php if (! $logs): ?><p class="muted pad">아직 기록이 없습니다.</p><?php else: ?>
  <table class="tbl wide"><thead><tr><th>시작</th><th>작업</th><th>방식</th><th>결과</th><th class="num">건수</th><th class="num">소요</th><th>내용</th></tr></thead><tbody>
  <?php foreach ($logs as $l): ?>
    <tr><td><?= e(substr($l['started_at'], 0, 16)) ?></td><td><?= e(isset($T[$l['task']]) ? $T[$l['task']] : $l['task']) ?></td>
      <td><?= e(array('manual' => '수동', 'auto' => '자동(방문)', 'cron' => 'cron')[$l['trigger_type']] ?? $l['trigger_type']) ?></td>
      <td><span class="pill <?= $l['status'] === 'ok' ? 'ok' : 'fail' ?>"><?= $l['status'] === 'ok' ? '성공' : '실패' ?></span></td>
      <td class="num"><?= (int) $l['items'] ?></td><td class="num"><?= round($l['duration_ms'] / 1000, 1) ?>초</td><td class="msg"><?= e($l['message']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>
