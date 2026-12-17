<?php
/** 이야기 오른쪽 사이드바. $s 는 Diary::sidebar_data() 가 만든 배열 */
$cur_c = (int) $s['cur_c'];
$cur_t = (string) $s['cur_t'];
$v = $s['visitors'];
?>
<aside class="dside" aria-label="이야기 사이드바">

  <section class="sbox">
    <h2>📁 <?= $s['cat_me'] ? '내 카테고리' : ($s['cat_owner_name'] !== '' ? e($s['cat_owner_name']) . '님의 카테고리' : '카테고리') ?><?php if ($s['cat_me']): ?> <a class="smanage" href="<?= e(site_url('diary/categories')) ?>">관리</a><?php endif; ?></h2>
    <?php if ($s['cat_owner'] > 0): ?>
      <ul class="scat">
        <li><a class="<?= $cur_c === 0 ? 'on' : '' ?>" href="<?= e(site_url($s['cat_base'])) ?>">전체 <span class="n">(<?= (int) $s['cat_total'] ?>)</span></a></li>
        <?php foreach ($s['cats'] as $ct): ?>
          <li><a class="<?= $cur_c === (int) $ct['id'] ? 'on' : '' ?>" href="<?= e(site_url($s['cat_base'] . '?c=' . (int) $ct['id'])) ?>"><?= e($ct['name']) ?> <span class="n">(<?= (int) $ct['cnt'] ?>)</span></a></li>
        <?php endforeach; ?>
      </ul>
      <?php if (! $s['cats']): ?><p class="smut"><?= $s['cat_me'] ? '아직 카테고리가 없어요. 이야기를 쓸 때 만들 수 있어요.' : '아직 공개된 카테고리가 없어요.' ?></p><?php endif; ?>
    <?php else: ?>
      <p class="smut">이야기를 열면 그 글쓴이의 카테고리를 볼 수 있어요. 로그인하면 내 카테고리가 여기에 보여요.</p>
    <?php endif; ?>
  </section>

  <?php if ($s['stats'] !== NULL): ?>
  <section class="sbox">
    <h2>📊 내 활동</h2>
    <dl class="sstat">
      <div><dt>쓴 이야기</dt><dd><?= (int) $s['stats']['total'] ?>편</dd></div>
      <div><dt>공개한 이야기</dt><dd><?= (int) $s['stats']['public'] ?>편</dd></div>
      <div><dt>이번 달</dt><dd><?= (int) $s['stats']['month'] ?>편</dd></div>
      <div><dt>쓴 댓글</dt><dd><?= (int) $s['stats']['comments'] ?>개</dd></div>
    </dl>
  </section>
  <?php endif; ?>

  <?php if ($s['topics']): ?>
  <section class="sbox">
    <h2>🏷️ <?= $s['is_me'] ? '내 글의 주제' : '주제 모아 보기' ?></h2>
    <div class="stags">
      <?php foreach ($s['topics'] as $tn => $cnt): ?>
        <a class="stag <?= $cur_t === $tn ? 'on' : '' ?>" href="<?= e(site_url($s['tag_base'] . '?t=' . rawurlencode($tn))) ?>"><?= e(Diary_context::topic_icon($tn) . ' ' . $tn) ?> <span class="n"><?= (int) $cnt ?></span></a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="sbox">
    <h2>🕘 <?= $s['recent_owner_name'] !== '' ? e($s['recent_owner_name']) . '님의 최근 글' : '최근 글' ?></h2>
    <?php if ($s['recent']): ?>
      <ul class="slist">
        <?php foreach ($s['recent'] as $r): ?>
          <li><a href="<?= e(site_url('diary/' . $r['id'])) ?>"><?= $r['visibility'] === 'private' ? '🔒 ' : '' ?><?= e($r['title']) ?></a>
            <span class="sm"><?= e(str_replace('-', '.', $r['diary_date'])) ?><?= ($s['owner'] > 0) ? '' : ' · ' . e($r['nickname']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="smut">아직 글이 없어요.</p><?php endif; ?>
  </section>

  <section class="sbox">
    <h2>💬 최근 댓글</h2>
    <?php if ($s['comments']): ?>
      <ul class="slist">
        <?php foreach ($s['comments'] as $cm): ?>
          <li><a href="<?= e(site_url('diary/' . $cm['diary_id'])) ?>"><?= e(mb_strlen($cm['body']) > 36 ? mb_substr($cm['body'], 0, 36) . '…' : $cm['body']) ?></a>
            <span class="sm"><?= e($cm['nickname']) ?> · <?= e(mb_strlen($cm['title']) > 14 ? mb_substr($cm['title'], 0, 14) . '…' : $cm['title']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="smut">아직 댓글이 없어요.</p><?php endif; ?>
  </section>

  <?php if ($v !== NULL): ?>
  <section class="sbox">
    <h2>👣 방문자</h2>
    <dl class="sstat">
      <div><dt>오늘</dt><dd><?= number_format((int) $v['today']) ?></dd></div>
      <div><dt>어제</dt><dd><?= number_format((int) $v['yesterday']) ?></dd></div>
      <div><dt>누적</dt><dd><?= number_format((int) $v['total']) ?></dd></div>
    </dl>
    <p class="smut">사이트 전체 순 방문자예요. 누적은 최근 <?= (int) $v['days'] ?>일 방문 기록의 합계입니다.</p>
  </section>
  <?php elseif ($s['my_reads'] !== NULL): $mr = $s['my_reads']; ?>
  <section class="sbox">
    <h2>👀 내 이야기를 읽은 사람</h2>
    <dl class="sstat">
      <div><dt>오늘</dt><dd><?= number_format($mr['today']) ?></dd></div>
      <div><dt>어제</dt><dd><?= number_format($mr['yesterday']) ?></dd></div>
      <div><dt>누적</dt><dd><?= number_format($mr['total']) ?></dd></div>
    </dl>
    <p class="smut">공개한 이야기 <?= number_format($mr['posts']) ?>편을 읽은 사람이에요. 여러 편을 읽어도 한 명으로 세고, 나 자신과 나만 보기 이야기는 빼요. 오늘·어제는 그날 처음 읽은 사람이에요.</p>
  </section>
  <?php elseif ($s['reads'] !== NULL): ?>
  <section class="sbox">
    <h2>👀 이 이야기를 읽은 사람</h2>
    <dl class="sstat">
      <div><dt>읽은 사람</dt><dd><?= number_format((int) $s['reads']) ?>명</dd></div>
    </dl>
    <p class="smut">같은 사람이 여러 번 읽어도 한 명으로 세고, 글쓴이 본인은 빼요.</p>
  </section>
  <?php endif; ?>

</aside>
