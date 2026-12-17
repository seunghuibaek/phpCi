<?php if (! $ready): ?>
<div class="alert warn">배너 테이블이 아직 없습니다. 데이터베이스에서 <code>sql/migrate_banners.sql</code> 을 실행하세요. (여러 번 실행해도 안전합니다)</div>
<?php else: $e = $edit ?: array('id' => 0, 'eyebrow' => '', 'title' => '', 'body' => '', 'image' => '', 'link' => '', 'btn_text' => '', 'tone' => 'sky', 'starts_on' => '', 'ends_on' => '', 'sort_order' => 0, 'enabled' => 1); ?>
<p class="muted">메인의 알림 배너 자리에서 돌아가는 배너입니다. <b>신년운세 배너</b>는 11월~2월에 자동으로 맨 앞에 나오고, 여기서 만든 배너가 그 뒤로 이어집니다.</p>

<div class="panel">
  <h3>자동 넘김 간격</h3>
  <form method="post" action="<?= mgr_url('banners/interval') ?>" class="btn-row">
    <?= csrf_input($csrf) ?>
    <label class="fld sm" style="margin:0">몇 초마다 넘길까요? <small class="muted">(3~30초, 지금 <?= (int) $interval ?>초)</small>
      <input type="number" name="interval" value="<?= (int) $interval ?>" min="3" max="30"></label>
    <button class="btn sm">저장</button>
  </form>
  <p class="muted">모든 배너(기본·여행·공연·영화·직접 만든 배너)에 똑같이 적용됩니다. 방문자가 마우스를 올려 두면 멈춥니다.</p>
</div>

<div class="panel">
  <h3><?= $edit ? '배너 수정' : '새 배너 만들기' ?></h3>
  <form method="post" action="<?= mgr_url('banners/save') ?>" enctype="multipart/form-data" class="stack">
    <?= csrf_input($csrf) ?>
    <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
    <div class="btn-row" style="align-items:flex-start">
      <label class="fld grow">작은 글씨 <small class="muted">(제목 위, 선택)</small><input type="text" name="eyebrow" value="<?= e($e['eyebrow']) ?>" maxlength="60" placeholder="예) 🎄 연말 특집"></label>
      <label class="fld grow">제목 <small class="muted">(필수, 80자)</small><input type="text" name="title" value="<?= e($e['title']) ?>" maxlength="80" required placeholder="예) 12월 겨울 축제 모아보기"></label>
    </div>
    <label class="fld">설명 <small class="muted">(선택, 200자)</small><textarea name="body" rows="2" maxlength="200"><?= e($e['body']) ?></textarea></label>
    <div class="btn-row" style="align-items:flex-start">
      <label class="fld grow">연결 주소 <small class="muted">(선택) 사이트 안은 /travel/guide 처럼, 밖은 https:// 로</small><input type="text" name="link" value="<?= e($e['link']) ?>" maxlength="300" placeholder="/travel/month"></label>
      <label class="fld sm">버튼 글자 <small class="muted">(비우면 "자세히 보기")</small><input type="text" name="btn_text" value="<?= e($e['btn_text']) ?>" maxlength="20"></label>
    </div>
    <div class="btn-row" style="align-items:flex-start">
      <label class="fld grow">이미지 올리기 <small class="muted">(JPG·PNG·GIF·WEBP, 3MB 이하. 가로로 긴 사진이 잘 어울려요)</small><input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
      <label class="fld grow">또는 이미지 주소 <small class="muted">(https://)</small><input type="text" name="image_url" value="<?= e(preg_match('#^https://#', $e['image']) ? $e['image'] : '') ?>" maxlength="500"></label>
    </div>
    <?php if ($e['image'] !== ''): ?>
      <p class="muted"><img src="<?= e(Banner_model::image_url($e['image'])) ?>" alt="지금 배너 이미지" style="height:64px;border-radius:8px;vertical-align:middle"> 지금 이미지
        <label style="margin-left:10px"><input type="checkbox" name="remove_image" value="1"> 이미지 지우기</label></p>
      <?php if (! preg_match('#^https://#', $e['image'])): ?><input type="hidden" name="image_url" value="<?= e($e['image']) ?>"><?php endif; ?>
    <?php endif; ?>
    <div class="btn-row" style="align-items:flex-start">
      <label class="fld sm">배경색 <small class="muted">(이미지가 없을 때)</small>
        <select name="tone"><?php foreach (Banner_model::TONES as $k => $n): ?><option value="<?= e($k) ?>" <?= $e['tone'] === $k ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></label>
      <label class="fld sm">노출 시작일 <small class="muted">(선택)</small><input type="date" name="starts_on" value="<?= e((string) $e['starts_on']) ?>"></label>
      <label class="fld sm">노출 종료일 <small class="muted">(선택)</small><input type="date" name="ends_on" value="<?= e((string) $e['ends_on']) ?>"></label>
      <label class="fld sm">순서 <small class="muted">(작을수록 앞)</small><input type="number" name="sort_order" value="<?= (int) $e['sort_order'] ?>"></label>
    </div>
    <label><input type="checkbox" name="enabled" value="1" <?= (int) $e['enabled'] ? 'checked' : '' ?>> 노출</label>
    <div class="btn-row"><button class="btn"><?= $edit ? '수정 저장' : '배너 만들기' ?></button><?php if ($edit): ?><a class="btn ghost" href="<?= mgr_url('banners') ?>">취소</a><?php endif; ?></div>
  </form>
</div>

<section class="panel flush">
  <h3 style="padding:14px 14px 0">만든 배너 <small class="muted">(<?= count($banners) ?>개 · 동시에 최대 <?= Banner_model::MAX ?>개까지 돕니다)</small></h3>
  <?php if (! $banners): ?><p class="muted" style="padding:0 14px 14px">아직 만든 배너가 없습니다.</p><?php else: ?>
  <table class="tbl wide">
    <thead><tr><th>순서</th><th>배너</th><th>기간</th><th>상태</th><th>처리</th></tr></thead>
    <tbody>
    <?php $today = date('Y-m-d'); foreach ($banners as $b):
        $live = (int) $b['enabled'] && ($b['starts_on'] === NULL || $b['starts_on'] <= $today) && ($b['ends_on'] === NULL || $b['ends_on'] >= $today); ?>
      <tr class="<?= $live ? '' : 'dim' ?>">
        <td class="num"><?= (int) $b['sort_order'] ?></td>
        <td><?php if ($b['image'] !== ''): ?><img src="<?= e(Banner_model::image_url($b['image'])) ?>" alt="<?= e($b['title']) ?> 배너 이미지" style="height:40px;border-radius:6px;vertical-align:middle;margin-right:8px"><?php endif; ?>
          <b><?= e($b['title']) ?></b><?php if ($b['link'] !== ''): ?><br><small class="muted"><?= e($b['link']) ?></small><?php endif; ?></td>
        <td><?= $b['starts_on'] || $b['ends_on'] ? e(($b['starts_on'] ?: '') . ' ~ ' . ($b['ends_on'] ?: '')) : '<span class="muted">상시</span>' ?></td>
        <td><?php if (! (int) $b['enabled']): ?>숨김<?php elseif ($live): ?>노출 중<?php else: ?><span class="muted">기간 밖</span><?php endif; ?></td>
        <td class="row-actions">
          <a class="btn sm ghost" href="<?= mgr_url('banners?edit=' . (int) $b['id']) ?>">수정</a>
          <form class="inline" method="post" action="<?= mgr_url('banners/toggle/' . (int) $b['id']) ?>"><?= csrf_input($csrf) ?><button class="btn sm ghost"><?= (int) $b['enabled'] ? '숨기기' : '노출' ?></button></form>
          <form class="inline" method="post" action="<?= mgr_url('banners/delete/' . (int) $b['id']) ?>" onsubmit="return confirm('이 배너를 삭제할까요? 되돌릴 수 없어요.')"><?= csrf_input($csrf) ?><button class="btn sm ghost">삭제</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php endif; ?>
