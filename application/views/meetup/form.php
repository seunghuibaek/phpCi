<?php
$action = $p ? 'community/meetup/edit/' . $p['id'] : 'community/meetup/write';
$cancel = $p ? 'community/meetup/' . $p['id'] : 'community/meetup';
?>
<p class="crumb"><a href="<?= e(site_url('community')) ?>">커뮤니티</a> › <a href="<?= e(site_url('community/meetup')) ?>"><?= e($b['name']) ?></a> › <?= $p ? '모임 수정' : '모임 만들기' ?></p>
<h1><?= $p ? '모임 수정' : '모임 만들기' ?></h1>
<?php $this->load->view('community/_rules'); ?>
<?php $this->load->view('member/_flash', array('flash_ok' => '', 'flash_err' => '', 'error' => $error)); ?>
<?php if ($wish): ?><p class="refbox">🙌 모임 요청 「<?= e($wish['wish_text']) ?>」(<?= e($wish['sido']) ?>)으로 모임을 열어요. 올리면 요청한 분들께 알림이 가요.</p><?php endif; ?>
<?php if ($pref): $pf = $pref['type'] === 'festival'; $ps = $pref['type'] === 'show'; $pw = $ps ? '공연' : ($pf ? '축제' : '여행지'); ?><p class="refbox"><?= $ps ? '🎭 공연' : ($pf ? '🎪 축제' : '📍 여행지') ?> <b><?= e($pref['row']['title']) ?></b> 에 같이 <?= $ps ? '볼' : '갈' ?> 사람을 찾는 모임이에요. 모임 글에 이 <?= $pw ?> 링크가 붙어요.</p><?php endif; ?>
<form method="post" action="<?= e(site_url($action)) ?>" class="stack mform wcard"<?= $editor ? board_editor_attrs($ectx, $csrf, 5000, '어떤 모임인지, 진행 방식과 준비물 등을 적어 주세요', $error !== '') : '' ?>>
  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
  <?php if ($wish): ?><input type="hidden" name="wish" value="<?= (int) $wish['id'] ?>"><?php endif; ?>
  <?php if ($pref): ?><input type="hidden" name="<?= $pref['type'] === 'show' ? 'show_ref' : 'place_ref' ?>" value="<?= e($pref['row']['contentid']) ?>"><?php endif; ?>

  <fieldset class="dvis"><legend>모임 정보 (필수)</legend>
    <div class="drow">
      <label class="fld">종류
        <select name="tag" required>
          <option value="">선택하세요</option>
          <?php foreach ($tags as $t): ?><option value="<?= e($t) ?>" <?= $v['tag'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld">제목
        <input type="text" name="title" value="<?= e($v['title']) ?>" maxlength="80" required placeholder="예) 토요일 홍대 보드게임 같이 하실 분"></label>
    </div>
    <div class="drow">
      <label class="fld">지역 (시·도)
        <select name="sido" required>
          <option value="">선택하세요</option>
          <?php foreach ($sidos as $s): ?><option value="<?= e($s) ?>" <?= $v['sido'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld"><span class="fld-t">시·구 <small>(온라인이면 비워도 돼요)</small></span>
        <input type="text" name="gu" value="<?= e($v['gu']) ?>" maxlength="20" placeholder="예) 마포구, 수원시"></label>
    </div>
    <label class="fld"><span class="fld-t">대략적인 장소 <small>(선택, 정확한 주소는 참여가 정해진 뒤 댓글·오픈채팅으로)</small></span>
      <input type="text" name="place" value="<?= e($v['place']) ?>" maxlength="60" placeholder="예) 홍대입구역 근처"></label>
    <div class="drow">
      <label class="fld">모임 날짜
        <input type="date" name="meet_date" value="<?= e($v['date']) ?>" required></label>
      <label class="fld">모임 시간
        <input type="time" name="meet_time" value="<?= e($v['time']) ?>" required></label>
    </div>
    <div class="drow">
      <label class="fld"><span class="fld-t">모집 인원 <small>(방장 제외, 1~<?= (int) Meetup_model::MAX_CAPACITY ?>명<?= $p && $joined ? ' · 현재 확정 ' . (int) $joined . '명' : '' ?>)</small></span>
        <input type="number" name="capacity" value="<?= (int) $v['capacity'] ?>" min="<?= max(1, (int) $joined) ?>" max="<?= (int) Meetup_model::MAX_CAPACITY ?>" required></label>
      <label class="fld"><span class="fld-t">예상 회비 <small>(원, 무료면 0)</small></span>
        <input type="number" name="fee" value="<?= (int) $v['fee'] ?>" min="0" max="1000000" step="500" required></label>
    </div>
    <?php if ($editor): $this->load->view('community/_editor', array('html' => $v['body'], 'upload_ok' => $ectx['upload_ok'])); else: ?>
    <label class="fld">모임 소개
      <textarea name="body" rows="8" maxlength="5000" required placeholder="어떤 모임인지, 진행 방식과 준비물 등을 적어 주세요"><?= e($v['body']) ?></textarea>
      <small>욕설과 광고 링크·연락처는 *로 바뀌어 저장돼요.</small></label>
    <?php endif; ?>
  </fieldset>

  <fieldset class="dvis"><legend>모집 대상 (안내용)</legend>
    <div class="drow">
      <label class="fld">성별
        <select name="gender"><?php foreach ($genders as $k => $n): ?><option value="<?= e($k) ?>" <?= $v['gender'] === $k ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></label>
      <div class="fld"><span class="fld-t">연령대 <small>(고르지 않으면 무관)</small></span>
        <div class="chkrow"><?php foreach ($age_opts as $k => $n): ?><label class="chk"><input type="checkbox" name="ages[]" value="<?= e($k) ?>" <?= in_array($k, (array) $v['ages'], TRUE) ? 'checked' : '' ?>> <?= e($n) ?></label><?php endforeach; ?></div></div>
    </div>
    <p class="note">회원 정보에는 성별·나이가 없어서 신청을 막지는 않아요. 신청 화면에 대상이 안내됩니다.</p>
  </fieldset>

  <fieldset class="dvis"><legend>참여 방식</legend>
    <label class="chk"><input type="radio" name="join_mode" value="instant" <?= $v['join_mode'] === 'instant' ? 'checked' : '' ?>> <b>선착순 바로 참여</b> — 신청하면 바로 확정, 정원이 차면 자동 마감</label>
    <label class="chk"><input type="radio" name="join_mode" value="approval" <?= $v['join_mode'] === 'approval' ? 'checked' : '' ?>> <b>방장 승인 후 참여</b> — 신청자는 승인 대기, 방장이 수락/거절</label>
    <label class="fld"><span class="fld-t">신청할 때 묻고 싶은 질문 <small>(선택, 100자. 적으면 신청자가 꼭 답해야 해요)</small></span>
      <input type="text" name="question" value="<?= e($v['question']) ?>" maxlength="100" placeholder="예) 사는 지역과 나이대를 알려 주세요"></label>
  </fieldset>

  <fieldset class="dvis"><legend>오픈채팅·연락처 (선택)</legend>
    <label class="fld">오픈채팅 링크 또는 연락 방법
      <input type="text" name="contact" value="<?= e($v['contact']) ?>" maxlength="150" placeholder="https://open.kakao.com/o/..."></label>
    <p class="note">입력한 내용은 <b>방장과 참여가 확정된 회원에게만</b> 보여요. 다른 방문자에게는 가려집니다. 링크는 카카오톡·밴드·디스코드·텔레그램·왓츠앱·라인 주소만 쓸 수 있어요.</p>
  </fieldset>

  <div class="row">
    <button class="btn" type="submit"><?= $p ? '수정하기' : '모임 올리기' ?></button>
    <a class="btn ghost" href="<?= e(site_url($cancel)) ?>">취소</a>
  </div>
</form>
