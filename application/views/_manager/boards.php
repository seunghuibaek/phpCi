<?php if (! $ready): ?>
<div class="alert warn">게시판 테이블이 아직 없습니다. 데이터베이스에서 <code>sql/migrate_board.sql</code> 을 실행하세요. (여러 번 실행해도 안전합니다)</div>
<?php else: ?>
<?php $this->load->view('_manager/_boards_tabs', array('tab' => 'settings')); ?>
<p class="muted">커뮤니티 메뉴에 보일 게시판을 정합니다. <b>노출</b>을 끄면 상단 메뉴·커뮤니티 화면에서 사라지고 주소로도 열리지 않으며, 글은 지워지지 않고 그대로 보관됩니다. 회원 글의 신고·숨김은 <a href="<?= mgr_url('moderation') ?>">신고·필터</a>에서 처리합니다.</p>

<form method="post" action="<?= mgr_url('boards/save') ?>">
<?= csrf_input($csrf) ?>
<div class="panel flush"><table class="tbl wide">
  <thead><tr><th>노출</th><th>순서</th><th>아이콘</th><th>이름</th><th>설명</th><th>말머리 <small class="muted">(쉼표)</small></th><th>별점</th><th class="num">글</th></tr></thead>
  <tbody>
  <?php foreach ($boards as $k => $b): ?>
    <tr>
      <td><label><input type="checkbox" name="enabled[<?= e($k) ?>]" value="1" <?= (int) $b['enabled'] ? 'checked' : '' ?>> <?= (int) $b['enabled'] ? '노출' : '<span class="muted">숨김</span>' ?></label></td>
      <td class="num"><input type="number" name="sort[<?= e($k) ?>]" value="<?= (int) $b['sort_order'] ?>" class="w60"></td>
      <td><input type="text" name="icon[<?= e($k) ?>]" value="<?= e($b['icon']) ?>" maxlength="4" style="width:56px"></td>
      <td><input type="text" name="name[<?= e($k) ?>]" value="<?= e($b['name']) ?>" maxlength="30" required style="width:150px">
        <br><small class="muted"><?= $b['kind'] === 'diary' ? '/diary (오늘이야기)' : '/community/' . e($k) ?><?= $b['kind'] === 'short' ? ' · 한 줄 글' : '' ?></small></td>
      <td><input type="text" name="description[<?= e($k) ?>]" value="<?= e($b['description']) ?>" maxlength="120" style="width:100%;min-width:220px"></td>
      <td><?php if ($b['kind'] === 'diary'): ?><span class="muted">-</span><?php else: ?><input type="text" name="tags[<?= e($k) ?>]" value="<?= e($b['tags']) ?>" maxlength="80" style="width:160px" placeholder="없음"><?php endif; ?></td>
      <td><?php if ($b['kind'] === 'post'): ?><label><input type="checkbox" name="rating[<?= e($k) ?>]" value="1" <?= (int) $b['use_rating'] ? 'checked' : '' ?>> 사용</label><?php else: ?><span class="muted">-</span><?php endif; ?></td>
      <td class="num"><?= $b['kind'] === 'diary' ? '-' : (int) (isset($counts[$k]) ? $counts[$k] : 0) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<p class="muted">말머리를 넣으면 글쓰기 때 반드시 하나를 골라야 합니다. <b>공지</b> 말머리는 운영자만 쓸 수 있습니다. <b>별점</b>을 켜면 글쓰기에 1~5점 선택이 생기고, 공연·영화·여행지·축제 상세의 후기 구역에 평균 별점이 보입니다(끄면 이미 남긴 별점은 글에 그대로 표시됩니다). 모두 숨기면 상단의 '커뮤니티' 메뉴도 사라집니다.</p>
<div><button class="btn">저장</button></div>
</form>

<div class="panel">
  <h3>📌 운영자 공지 쓰기</h3>
  <form method="post" action="<?= mgr_url('boards/notice') ?>" class="stack">
    <?= csrf_input($csrf) ?>
    <label class="fld">게시판
      <select name="board" required>
        <option value="notice" selected>📢 전체 게시판 (모든 게시판 목록 맨 위)</option>
        <?php foreach ($boards as $k => $b): if ($b['kind'] !== 'post' || $k === 'notice') continue; ?><option value="<?= e($k) ?>"><?= e($b['name']) ?>에만</option><?php endforeach; ?>
      </select></label>
    <label class="fld">제목<input type="text" name="title" maxlength="80" required style="width:100%"></label>
    <label class="fld">내용<textarea name="body" rows="6" maxlength="10000" required style="width:100%"></textarea></label>
    <div><button class="btn">공지 올리기</button> <small class="muted">운영자 이름으로 올라갑니다. "전체 게시판"을 고르면 모든 게시판·동행·오늘이야기 목록 맨 위에 최근 3개까지 보이고, 고정을 풀면 내려갑니다.</small></div>
  </form>
</div>

<div class="panel">
  <h3>📝 글·댓글 관리</h3>
  <p class="muted">모든 게시판의 글을 검색하고, 여러 글을 한 번에 숨김·고정·삭제하거나 글별 댓글을 관리합니다.</p>
  <a class="btn" href="<?= mgr_url('boards/posts') ?>">글·댓글 관리로 이동</a>
</div>
<?php endif; ?>
