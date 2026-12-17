<?php
// 신고 버튼(펼침 상자). $type: diary|comment, $tid: 대상 번호, $csrf, $reasons: Report_model::reasons()
?>
<details class="dreport">
  <summary>🚩 신고</summary>
  <form method="post" action="<?= e(site_url(isset($action) ? $action : 'diary/report')) ?>" class="dreport-form">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="target_type" value="<?= e($type) ?>">
    <input type="hidden" name="target_id" value="<?= (int) $tid ?>">
    <label class="fld">사유
      <select name="reason" required>
        <option value="">선택하세요</option>
        <?php foreach ($reasons as $rk => $rn): ?><option value="<?= e($rk) ?>"><?= e($rn) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="fld">자세한 내용 <small>(선택, 200자)</small>
      <input type="text" name="detail" maxlength="200" placeholder="어떤 점이 문제인가요?">
    </label>
    <button class="btn sm" type="submit">신고하기</button>
    <small class="note">허위·반복 신고는 제한될 수 있어요.</small>
  </form>
</details>
