<?php
// 상세 화면에 붙는 후기 구역. $ref_type: show|movie (review 게시판) / place|festival (travel 게시판), $ref_id, $ref_title
// $board: 후기를 모으는 게시판 키 (생략하면 review = 공연·영화 후기)
// 그 게시판이 꺼져 있거나 DB 가 준비되지 않았으면 아무것도 그리지 않음
$CI =& get_instance();
$CI->load->model('board_model');
$rbk = isset($board) ? (string) $board : 'review';
$rb = $CI->board_model->ready() ? $CI->board_model->board($rbk) : NULL;
if ($rb):
    $star = (int) $rb['use_rating'] === 1;   // 별점을 쓰는 게시판일 때만 평균 별점 표시
    $rv = $CI->board_model->reviews_for($ref_type, $ref_id, 5, $rbk);
    $wpath = 'community/' . $rbk . '/write?ref=' . $ref_type . ':' . rawurlencode($ref_id);
    $wurl = ! empty($member) ? site_url($wpath) : site_url('login?next=' . rawurlencode('/' . $wpath));
?>
<section class="reviews">
  <div class="csec-h"><h2>후기 <?= $rv['count'] ? '<small>' . (int) $rv['count'] . '건' . ($star && $rv['avg'] !== NULL ? ' · 평균 ★ ' . e($rv['avg']) : '') . '</small>' : '' ?></h2><a class="btn sm" href="<?= e($wurl) ?>">후기 쓰기</a></div>
  <?php if ($rv['rows']): ?>
  <ul class="clist">
    <?php foreach ($rv['rows'] as $r): ?>
    <li><a href="<?= e(site_url('community/' . $rbk . '/' . $r['id'])) ?>"><b><?= $r['rating'] ? '<span class="stars">' . str_repeat('★', (int) $r['rating']) . '</span> ' : '' ?><?= e($r['title']) ?></b></a>
      <small><?= member_icon_img($r['icon_path'] ?? '') ?><?= e($r['nickname']) ?> · <?= e(substr($r['created_at'], 0, 10)) ?></small></li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?><p class="empty">아직 후기가 없어요. 첫 후기를 남겨 보세요.</p><?php endif; ?>
</section>
<?php endif; ?>
