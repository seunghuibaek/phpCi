<form method="post" action="<?= mgr_url('site_settings/save') ?>" class="panel stack">
  <?= csrf_input($csrf) ?>
  <h2>사이트</h2>
  <label class="fld">사이트 이름<input type="text" name="site_name" value="<?= e($site_name) ?>" maxlength="60"></label>
  <label class="fld">헤더 삽입 코드 <small>애드센스·애널리틱스 스니펫. &lt;head&gt; 안에 그대로 들어갑니다 (신뢰할 수 있는 코드만 붙이세요)</small>
    <textarea name="adsense_head" rows="4" class="mono"><?= e($adsense) ?></textarea></label>
  <label class="fld">인피드 광고 코드 <small>애드센스 '인피드' 광고 단위 코드(&lt;ins&gt;…&lt;/ins&gt; + push 스크립트). 메인 화면 카드 목록 사이에 카드처럼 들어갑니다. 비워 두면 표시하지 않아요.</small>
    <textarea name="ad_infeed" rows="4" class="mono"><?= e($ad_infeed) ?></textarea></label>
  <label class="fld">본문 광고 코드 <small>애드센스 '디스플레이'(반응형) 광고 단위 코드. 이야기·커뮤니티 글 본문의 첫 소제목(H2) 위에 들어갑니다. 비워 두면 표시하지 않아요.</small>
    <textarea name="ad_article" rows="4" class="mono"><?= e($ad_article) ?></textarea></label>
  <label class="fld">제휴 대표 링크 (마이리얼트립) <small>링크프라이스의 마이리얼트립 대표 링크(https). 주소에서 검색어를 뽑지 못한 곳에서 이 링크로 대신 연결해요.</small>
    <input type="url" name="affiliate_act_url" value="<?= e($affiliate_act_url) ?>" maxlength="500" placeholder="https://..."></label>
  <label class="fld">robots.txt 추가 줄 <small>다음(Daum) 웹마스터도구에서 받은 <code>#DaumWebMasterTool:…</code> 인증 줄 등을 그대로 붙여 넣으세요. <a href="<?= e(site_url('robots.txt')) ?>" target="_blank" rel="noopener">robots.txt</a> 맨 위에 들어갑니다. # 으로 시작하는 줄과 User-agent·Allow·Disallow·Sitemap 줄만 저장돼요.</small>
    <textarea name="robots_extra" rows="3" class="mono" placeholder="#DaumWebMasterTool:..."><?= e($robots_extra) ?></textarea></label>
  <label class="fld">사이트 색감 (계절) <small>자동은 3~5월 봄, 6~8월 여름, 9~11월 가을, 12~2월 겨울로 바뀝니다. 이벤트 기간 등에는 하나로 고정할 수 있어요.</small>
    <select name="season_mode">
      <option value="auto"<?= $season_mode === 'auto' ? ' selected' : '' ?>>자동 (지금: <?= e(season_list()[current_season()]) ?>)</option>
      <?php foreach (season_list() as $k => $nm): ?><option value="<?= $k ?>"<?= $season_mode === $k ? ' selected' : '' ?>><?= e($nm) ?> 고정</option><?php endforeach; ?>
    </select></label>
  <label class="fld">방문 기록 보관 기간 (일, 30~730)<input type="number" name="retention" value="<?= (int) $retention ?>" min="30" max="730"></label>

  <h2>API 키</h2>
  <p class="muted">키는 DB에 저장되며 화면에는 끝 4자리만 표시합니다. 비워 두면 기존 값을 유지합니다. 방문자에게는 노출되지 않습니다.</p>
  <?php foreach ($keys as $k => $info): if (strpos($k, 'OAUTH_') === 0) continue; ?>
    <label class="fld"><?= e($info['label']) ?> <span class="pill <?= $info['set'] ? 'ok' : 'draft' ?>"><?= $info['set'] ? '설정됨 ' . e($info['hint']) : '미설정' ?></span>
      <input type="password" name="key_<?= $k ?>" autocomplete="new-password" placeholder="<?= $info['set'] ? '변경하려면 새 키 입력' : '키 입력' ?>">
    </label>
    <?php if ($info['set']): ?><label class="check sm"><input type="checkbox" name="clear_<?= $k ?>" value="1"> 이 키 삭제</label><?php endif; ?>
  <?php endforeach; ?>

  <h2>SNS 로그인 (네이버 · 카카오 · Google)</h2>
  <p class="muted">각 개발자센터에서 앱을 만들고 아래 <b>Redirect URI(Callback URL)</b>를 그대로 등록한 뒤, Client ID 와 Secret 을 둘 다 넣으면 로그인·가입 화면에 버튼이 나타납니다. 비워 두면 그 SNS 는 꺼져 있습니다.
    <?php if (! $https): ?><br><b>※ 지금 접속은 http 입니다.</b> 운영 서버에서는 https 주소로 등록해야 합니다 (Google·카카오·네이버 모두 운영에는 https 권장/필수).<?php endif; ?></p>
  <?php foreach ($sns as $k => $info): ?>
    <div class="sns-admin">
      <h3><?= e($info['label']) ?> <span class="pill <?= $info['on'] ? 'ok' : 'draft' ?>"><?= $info['on'] ? '사용 중' : '꺼짐' ?></span> <a class="muted" href="<?= e($info['console']) ?>" target="_blank" rel="noopener">개발자센터 ↗</a></h3>
      <p class="muted">Redirect URI: <code><?= e($info['redirect']) ?></code></p>
      <?php foreach (array('ID', 'SECRET') as $part): $kk = 'OAUTH_' . strtoupper($k) . '_' . $part; $info2 = $keys[$kk]; ?>
        <label class="fld"><?= e($info2['label']) ?> <span class="pill <?= $info2['set'] ? 'ok' : 'draft' ?>"><?= $info2['set'] ? '설정됨 ' . e($info2['hint']) : '미설정' ?></span>
          <input type="password" name="key_<?= $kk ?>" autocomplete="new-password" placeholder="<?= $info2['set'] ? '변경하려면 새 값 입력' : '값 입력' ?>">
        </label>
        <?php if ($info2['set']): ?><label class="check sm"><input type="checkbox" name="clear_<?= $kk ?>" value="1"> 이 값 삭제</label><?php endif; ?>
      <?php endforeach; ?>
      <?php if (! empty($info['webhook'])): ?>
        <p class="muted"><b>연결 해제 웹훅</b> (카카오에서 사용자가 연결을 끊거나 카카오계정을 탈퇴하면 알려 주는 주소): <code><?= e($info['webhook']) ?></code><br>
          카카오 디벨로퍼스 &gt; 앱 &gt; <b>웹훅</b> &gt; 연결 해제 웹훅에 등록하고, 아래 <b>대표 어드민 키</b>를 넣어야 동작합니다. 키가 없으면 웹훅 요청을 모두 거부합니다.</p>
        <?php foreach (array('OAUTH_KAKAO_ADMIN_KEY', 'OAUTH_KAKAO_APP_ID') as $kk): $info2 = $keys[$kk]; ?>
          <label class="fld"><?= e($info2['label']) ?> <span class="pill <?= $info2['set'] ? 'ok' : 'draft' ?>"><?= $info2['set'] ? '설정됨 ' . e($info2['hint']) : '미설정' ?></span>
            <input type="password" name="key_<?= $kk ?>" autocomplete="new-password" placeholder="<?= $info2['set'] ? '변경하려면 새 값 입력' : '값 입력' ?>">
          </label>
          <?php if ($info2['set']): ?><label class="check sm"><input type="checkbox" name="clear_<?= $kk ?>" value="1"> 이 값 삭제</label><?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <p class="muted"><b>네이버</b>: 사용 API=네이버 로그인, 제공 정보에서 <b>이메일 주소·별명</b> 선택. <b>카카오</b>: 카카오 로그인 활성화, 동의 항목에 <b>닉네임·이메일</b> 설정(이메일은 비즈 앱이어야 받을 수 있고, 못 받아도 가입은 됩니다). <b>Google</b>: OAuth 클라이언트 유형=웹 애플리케이션, 범위 openid·email·profile.</p>
  <div class="btn-row"><button class="btn" type="submit">저장</button></div>
</form>

<form method="post" action="<?= mgr_url('site_settings/password') ?>" class="panel stack">
  <?= csrf_input($csrf) ?>
  <h2>비밀번호 변경</h2>
  <label class="fld">현재 비밀번호<input type="password" name="current" required autocomplete="current-password"></label>
  <label class="fld">새 비밀번호 <small>10자 이상, 영문+숫자</small><input type="password" name="new" required autocomplete="new-password"></label>
  <label class="fld">새 비밀번호 확인<input type="password" name="new2" required autocomplete="new-password"></label>
  <div class="btn-row"><button class="btn" type="submit">변경</button></div>
</form>
