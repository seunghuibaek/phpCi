<?php
// ☆ 찜하기 버튼 (공연·축제 상세, 찜한 일정 목록). $save: Public_Controller::save_state() 결과
// 비회원은 로그인 화면으로, 회원은 POST /saved/toggle (assets/js/save-toggle.js 가 새로고침 없이 처리)
// $compact: 목록용 작은 버튼, $remove: 해제하면 목록에서 카드(.saved-item)를 지움
if (! empty($save['ready'])):
    $on = ! empty($save['saved']);
?>
<?php if ($save['csrf'] === ''): ?>
  <a class="btn ghost sm savebtn" href="<?= e($save['login']) ?>"><span class="sv-i">☆</span> <span class="sv-t">찜하기</span></a>
<?php else: ?>
  <form class="savebtn-f" method="post" action="<?= site_url('saved/toggle') ?>"<?= ! empty($remove) ? ' data-remove="1"' : '' ?>>
    <input type="hidden" name="csrf_token" value="<?= e($save['csrf']) ?>">
    <input type="hidden" name="type" value="<?= e($save['type']) ?>">
    <input type="hidden" name="id" value="<?= e($save['id']) ?>">
    <input type="hidden" name="next" value="<?= e($save['next']) ?>">
    <?php $t_on = ! empty($compact) ? '찜 해제' : '찜했어요'; ?>
    <button type="submit" class="btn ghost sm savebtn<?= $on ? ' on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" data-on="<?= e($t_on) ?>" data-off="찜하기"><span class="sv-i"><?= $on ? '★' : '☆' ?></span> <span class="sv-t"><?= $on ? e($t_on) : '찜하기' ?></span></button>
    <small class="save-msg" role="status" aria-live="polite"></small>
  </form>
<?php endif; ?>
<?php endif; ?>
