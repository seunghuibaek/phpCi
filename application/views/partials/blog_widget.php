<?php
// 네이버·다음 블로그 검색 결과(제목·짧은 요약·링크)를 카드 띠로 보여 주는 위젯. 키가 없거나 결과가 없으면 아무것도 그리지 않음
// 뷰 안의 $this 는 컨트롤러가 아니라 로더라서, 방금 불러온 라이브러리는 get_instance() 로 꺼냄.
// 위젯 때문에 페이지 전체가 죽지 않도록 어떤 오류든 삼키고 위젯만 숨김
$bw = array('items' => array());
try {
    $CI =& get_instance();
    $CI->load->library('blog_widget');
    $bw = $CI->blog_widget->get();
} catch (Throwable $e) {
    log_message('error', 'Blog_widget view: ' . $e->getMessage());
}
if (! empty($bw['items'])):
    list($bw_icon, $bw_title, $bw_intro, $bw_tone) = Blog_widget::meta($bw['topic']);
?>
<section class="bw bw-<?= e($bw_tone) ?>" data-nosnippet aria-label="<?= e($bw_title) ?>">
  <header class="bw-head">
    <span class="bw-ic" aria-hidden="true"><?= $bw_icon ?></span>
    <div><h2><?= e($bw_title) ?></h2><?php if ($bw_intro !== ''): ?><p><?= e($bw_intro) ?></p><?php endif; ?></div>
  </header>
  <ul class="bw-strip">
    <?php foreach ($bw['items'] as $it): ?>
    <li><a href="<?= e($it['url']) ?>" target="_blank" rel="noopener nofollow ugc">
      <span class="bw-img"><span class="bw-ph" aria-hidden="true"><?= $bw_icon ?></span><?php if (! empty($it['img'])): ?><img src="<?= e($it['img']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()"><?php endif; ?><i class="bw-src <?= $it['src'] === '네이버' ? 'n' : 'd' ?>"><?= e($it['src']) ?></i></span>
      <b><?= e($it['title']) ?></b>
      <?php if ($it['snippet'] !== ''): ?><span class="bw-sn"><?= e($it['snippet']) ?></span><?php endif; ?>
      <span class="bw-meta"><?= $it['blog'] !== '' ? e($it['blog']) : '블로그' ?><?= $it['date'] !== '' ? ' · ' . e($it['date']) : '' ?> ↗</span>
    </a></li>
    <?php endforeach; ?>
  </ul>
  <p class="note">네이버·다음 블로그 검색 결과예요. 카드를 누르면 해당 블로그에서 열리며, 글과 이미지의 저작권은 각 블로거에게 있습니다.</p>
</section>
<?php endif; ?>
