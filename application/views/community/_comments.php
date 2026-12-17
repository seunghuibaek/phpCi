<?php
// 댓글 구역. $p(글), $comments, $owner, $me_id, $reasons, $draft, $csrf(로그인 시), $key(게시판 키)
// 게시판이 아닌 곳(매거진)은 $cm 으로 주소를 바꿔 씀: add, del(뒤에 댓글 번호), report, type(신고 대상), back(글 주소), draft(임시 저장 키)
$cm = isset($cm) ? $cm : array('add' => 'community/comment/' . $p['id'], 'del' => 'community/comment/delete/', 'report' => 'community/report',
    'type' => 'bcomment', 'back' => 'community/' . $key . '/' . $p['id'], 'draft' => 'cmt.' . (int) $p['id']);
?>
<section class="dcomments" id="comments" aria-label="댓글">
  <h2>댓글 <span class="dcount"><?= count($comments) ?></span></h2>
  <?php if (! $comments): ?><p class="dc-empty">아직 댓글이 없어요. 첫 댓글을 남겨 보세요.</p><?php endif; ?>
  <ul class="dc-list">
    <?php foreach ($comments as $c): $mine = $me_id && (int) $c['member_id'] === $me_id; ?>
      <li class="dc-item" id="c<?= (int) $c['id'] ?>">
        <div class="dc-head">
          <b><?= member_icon_img($c['icon_path'] ?? '') ?><?= e($c['nickname']) ?></b><?= (int) $c['member_id'] === (int) $p['member_id'] ? ' <span class="pill">글쓴이</span>' : '' ?><?= msg_link($c['member_id'], $me_id) ?>
          <time><?= e(substr($c['created_at'], 0, 16)) ?></time>
        </div>
        <p class="dc-body"><?= nl2br(e($c['body'])) ?></p>
        <div class="dc-actions">
          <?php if (! empty($votes['ready']) && isset($votes['comments'][(int) $c['id']])) $this->load->view('community/_vote', array('type' => 'comment', 'id' => $c['id'], 'info' => $votes['comments'][(int) $c['id']], 'csrf' => $csrf, 'me_id' => $me_id, 'next' => 'community/' . $key . '/' . $p['id'], 'compact' => TRUE)); ?>
          <?php if ($me_id): ?>
          <?php if ($mine || $owner): ?>
          <form method="post" action="<?= e(site_url($cm['del'] . $c['id'])) ?>" data-confirm="이 댓글을 삭제할까요?">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <button type="submit" class="linkbtn">삭제</button>
          </form>
          <?php endif; ?>
          <?php if (! $mine): $this->load->view('diary/_report', array('type' => $cm['type'], 'tid' => $c['id'], 'csrf' => $csrf, 'reasons' => $reasons, 'action' => $cm['report'])); endif; ?>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($me_id): ?>
  <form class="dc-form card" method="post" action="<?= e(site_url($cm['add'])) ?>" data-emoji-url="<?= e(asset('assets/js/diary/emoji-data.json')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <label class="fld">댓글 쓰기
      <textarea name="body" rows="3" maxlength="500" required placeholder="따뜻한 한마디를 남겨 주세요 (500자 이내)" data-draft-key="<?= e($cm['draft']) ?>"><?= e($draft) ?></textarea>
      <small>욕설과 광고 링크·연락처는 *로 바뀌어 등록돼요.</small>
    </label>
    <button class="btn sm" type="submit">댓글 등록</button>
  </form>
  <script src="<?= asset('assets/js/diary/emoji-picker.js') ?>"></script>
  <script src="<?= asset('assets/js/diary/comment-emoji.js') ?>"></script>
  <?php else: ?>
  <?php
    $back = '/' . $cm['back'];
    $CI =& get_instance(); $CI->load->library('oauth_client'); $sns = $CI->oauth_client->enabled_list();
  ?>
  <div class="dc-guest card" id="dc-guest">
    <label class="fld">댓글 쓰기
      <textarea rows="3" maxlength="500" placeholder="먼저 써 두고 로그인해도 돼요. 쓴 내용은 로그인 뒤 그대로 남아 있어요." data-draft-key="<?= e($cm['draft']) ?>"></textarea>
    </label>
    <p class="dc-guest-go"><b>3초 로그인하고 댓글 등록</b>
      <?php foreach ($sns as $sk => $sl): ?><a class="sns-btn sns-<?= e($sk) ?> sm" href="<?= e(site_url('oauth/' . $sk) . '?next=' . rawurlencode($back . '#comments')) ?>"><?= e($sl) ?></a><?php endforeach; ?>
      <a class="btn ghost sm" href="<?= e(site_url('login?next=' . rawurlencode($back . '#comments'))) ?>">이메일 로그인</a>
      <a class="muted" href="<?= e(site_url('join')) ?>">회원가입</a>
    </p>
  </div>
  <?php endif; ?>
  <script>
  /* 댓글 임시 저장: 비회원이 써 둔 댓글을 이 브라우저에 잠깐(1시간) 두었다가 로그인 뒤 댓글 칸에 다시 채움. 등록하면 지움 */
  (function () {
    var ta = document.querySelector('textarea[data-draft-key]'); if (!ta) return;
    var key = 'draft.' + ta.getAttribute('data-draft-key');
    try {
      var raw = localStorage.getItem(key), o = raw ? JSON.parse(raw) : null;
      if (o && Date.now() - o.t < 3600000 && !ta.value) ta.value = o.v; else if (o && Date.now() - o.t >= 3600000) localStorage.removeItem(key);
    } catch (e) { /* noop */ }
    var save = function () { try { if (ta.value.trim()) localStorage.setItem(key, JSON.stringify({ v: ta.value.slice(0, 500), t: Date.now() })); else localStorage.removeItem(key); } catch (e) { /* noop */ } };
    ta.addEventListener('input', save);
    if (ta.form) ta.form.addEventListener('submit', function () { try { localStorage.removeItem(key); } catch (e) { /* noop */ } });
  })();
  </script>
</section>
