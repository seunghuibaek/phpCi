<?php
// SNS 로그인 버튼. $sns: 제공자 키 => 이름 (설정이 끝난 것만), $next: 로그인 후 이동할 주소(없으면 '')
if (empty($sns)) return;
$mark = array('naver' => 'N', 'kakao' => 'K', 'google' => 'G', 'mock' => 'M');
?>
<div class="sns-box">
  <p class="sns-or"><span>또는 SNS 계정으로</span></p>
  <div class="sns-btns">
    <?php foreach ($sns as $k => $lab): ?>
      <a class="sns-btn sns-<?= e($k) ?>" data-sns="1" href="<?= e(site_url('oauth/' . $k) . ($next !== '' ? '?next=' . rawurlencode($next) : '')) ?>"><span class="sns-ic" aria-hidden="true"><?= e(isset($mark[$k]) ? $mark[$k] : '•') ?></span><?= e($lab) ?>로 계속하기</a>
    <?php endforeach; ?>
  </div>
  <p class="note sns-note">처음이라면 닉네임을 확인하고 가입이 끝나요. 비밀번호는 저장하지 않아요.</p>
</div>
