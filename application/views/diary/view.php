<?= diary_fonts_head($body) ?>
<?php $ym = 'y=' . (int) substr($d['diary_date'], 0, 4) . '&m=' . (int) substr($d['diary_date'], 5, 2); $list = $owner ? 'diary/mine' : 'diary'; ?>
<div class="dlayout"><div class="dmain">
<p class="crumb"><a href="<?= e(site_url('diary')) ?>">오늘 이야기</a><?= $owner ? ' › <a href="' . e(site_url('diary/mine')) . '">내 이야기</a>' : '' ?></p>
<?php $this->load->view('member/_flash', array('flash_ok' => $flash_ok, 'flash_err' => $flash_err, 'error' => '')); ?>
<?php if ($is_hidden): ?>
  <p class="msg" role="alert">이 이야기는 신고가 접수되었거나 운영 정책에 따라 <b>숨김 처리</b>되어 다른 회원에게는 보이지 않아요. 작성자인 나에게만 보입니다. 내용을 고쳐도 운영자가 확인하기 전까지는 계속 숨겨져요.</p>
<?php endif; ?>
<article class="diary">
  <header>
    <h1><?= e($d['title']) ?></h1>
    <p class="dmeta">
      <a href="<?= e(site_url($list . '?' . $ym)) ?>" title="이 달의 이야기 보기"><?= e(str_replace('-', '.', $d['diary_date'])) ?></a>
      <span><?= member_icon_img($d['icon_path'] ?? '') ?><?= e($d['nickname']) ?></span>
      <span class="pill"><?= $d['visibility'] === 'public' ? '🌐 공개' : '🔒 나만 보기' ?></span>
      <?php if (! empty($d['category_name']) && ! empty($d['category_id'])): ?><a class="pill dcatlink" href="<?= e(site_url($list . '?c=' . (int) $d['category_id'])) ?>" title="이 카테고리의 이야기 보기">📁 <?= e($d['category_name']) ?></a><?php endif; ?>
      <?php if (! empty($d['mood'])): ?><span class="pill mood" title="이날의 기분"><?= e(Diary_context::mood_label($d['mood'])) ?></span><?php endif; ?>
      <?php foreach ($topics as $tn): ?><a class="dtag" href="<?= e(site_url($list . '?t=' . rawurlencode($tn))) ?>" title="같은 주제의 이야기 보기">#<?= e($tn) ?></a><?php endforeach; ?>
    </p>
  </header>
  <div class="prose diary-body"><?= ad_before_first_h2(img_alt_fill($body, $d['title'])) /* Html_sanitizer + Content_filter 로 정리된 HTML (+ 첫 소제목 위 본문 광고) */ ?></div>
  <?php if ($owner): ?>
  <div class="row dactions">
    <a class="btn ghost sm" href="<?= e(site_url('diary/edit/' . $d['id'])) ?>">수정</a>
    <form method="post" action="<?= e(site_url('diary/delete/' . $d['id'])) ?>" data-confirm="이 이야기를 삭제할까요? 올린 사진과 댓글도 함께 삭제되며 되돌릴 수 없어요.">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <button class="btn ghost sm danger-text" type="submit">삭제</button>
    </form>
  </div>
  <?php elseif ($show_comments && $me_id): ?>
  <div class="dactions-report"><?php $this->load->view('diary/_report', array('type' => 'diary', 'tid' => $d['id'], 'csrf' => $csrf, 'reasons' => $reasons)); ?></div>
  <?php endif; ?>
</article>

<?php if ($show_comments): ?>
<section class="dcomments" id="comments" aria-label="댓글">
  <h2>댓글 <span class="dcount"><?= count($comments) ?></span></h2>
  <?php if (! $comments): ?><p class="dc-empty">아직 댓글이 없어요. 첫 댓글을 남겨 보세요.</p><?php endif; ?>
  <ul class="dc-list">
    <?php foreach ($comments as $c): $mine = $me_id && (int) $c['member_id'] === $me_id; ?>
      <li class="dc-item" id="c<?= (int) $c['id'] ?>">
        <div class="dc-head">
          <b><?= member_icon_img($c['icon_path'] ?? '') ?><?= e($c['nickname']) ?></b><?= (int) $c['member_id'] === (int) $d['member_id'] ? ' <span class="pill">글쓴이</span>' : '' ?>
          <time><?= e(substr($c['created_at'], 0, 16)) ?></time>
        </div>
        <p class="dc-body"><?= nl2br(e($c['body'])) ?></p>
        <?php if ($me_id): ?>
        <div class="dc-actions">
          <?php if ($mine || $owner): ?>
          <form method="post" action="<?= e(site_url('diary/comment/delete/' . $c['id'])) ?>" data-confirm="이 댓글을 삭제할까요?">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <button type="submit" class="linkbtn">삭제</button>
          </form>
          <?php endif; ?>
          <?php if (! $mine): $this->load->view('diary/_report', array('type' => 'comment', 'tid' => $c['id'], 'csrf' => $csrf, 'reasons' => $reasons)); endif; ?>
        </div>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($me_id): ?>
  <form class="dc-form card" method="post" action="<?= e(site_url('diary/comment/' . $d['id'])) ?>" data-emoji-url="<?= e(asset('assets/js/diary/emoji-data.json')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <label class="fld">댓글 쓰기
      <textarea name="body" rows="3" maxlength="500" required placeholder="따뜻한 한마디를 남겨 주세요 (500자 이내)"><?= e($draft) ?></textarea>
      <small>욕설과 광고 링크·연락처는 *로 바뀌어 등록돼요.</small>
    </label>
    <button class="btn sm" type="submit">댓글 등록</button>
  </form>
  <script src="<?= asset('assets/js/diary/emoji-picker.js') ?>"></script>
  <script src="<?= asset('assets/js/diary/comment-emoji.js') ?>"></script>
  <?php else: ?>
  <p class="dc-login card">댓글은 회원만 쓸 수 있어요. <a href="<?= e(site_url('login?next=' . rawurlencode('/diary/' . $d['id']))) ?>">로그인</a> 또는 <a href="<?= e(site_url('join')) ?>">회원가입</a></p>
  <?php endif; ?>
</section>
<?php endif; ?>

</div><!-- /dmain -->
<?php $this->load->view('diary/_sidebar', array('s' => $side)); ?>
</div><!-- /dlayout -->

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
