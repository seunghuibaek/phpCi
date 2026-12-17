<?php /* 모든 게시판 공통 안내: 성인용 콘텐츠 게시 금지. $rules_short = TRUE 면 한 줄 */ ?>
<?php if (! empty($rules_short)): ?>
<p class="note rules-note">🔞 성인용 콘텐츠(음란·선정적인 글·사진·영상·링크)는 올릴 수 없고, 발견되면 숨김·삭제돼요. <a href="<?= e(site_url('community')) ?>">공지 보기</a></p>
<?php else: ?>
<p class="note rules-note"><b>성인용 콘텐츠는 올릴 수 없어요.</b> 음란·선정적인 글, 사진, 움짤, 영상, 외부 링크는 모든 게시판에서 금지이며 예고 없이 숨김·삭제되고 이용이 제한될 수 있어요. 부적절한 글은 신고 버튼으로 알려 주세요.</p>
<?php endif; ?>
