<?php
// 🧭 주말 나들이 코스 만들기 (축제·관광지 상세). $course: Course_builder::candidates() 결과 (NULL 이면 그리지 않음)
// 고른 곳은 GET /course?s[]=…&s[]=…&t=… 로 이어짐 (자바스크립트 없이 동작). 기준 장소는 항상 첫 번째.
if (! empty($course)):
?>
<section class="card course-build" id="course">
  <h2>🧭 주말 나들이 코스 만들기</h2>
  <p class="muted"><b><?= e($course['base_title']) ?></b>에서 출발해 함께 들를 곳을 골라 보세요. <b><?= e($course['weekend']) ?></b> 주말 기준이고, 만든 코스는 링크로 공유할 수 있어요. (최대 <?= Course_builder::MAX_STOPS - 1 ?>곳)</p>
  <form method="get" action="<?= site_url('course') ?>">
    <input type="hidden" name="s[]" value="<?= e($course['base']) ?>">
    <input type="hidden" name="d" value="<?= e($course['sat']) ?>">
    <div class="cb-groups">
      <?php foreach ($course['groups'] as $g): ?>
        <fieldset class="cb-group">
          <legend><?= $g['icon'] ?> <?= e($g['title']) ?></legend>
          <?php foreach ($g['items'] as $it): ?>
            <label class="cb-item"><input type="checkbox" name="s[]" value="<?= e($it['key']) ?>"<?= $it['checked'] ? ' checked' : '' ?>> <span><?= e($it['title']) ?> <small><?= e($it['sub']) ?></small></span></label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
    </div>
    <div class="cb-go">
      <input type="text" name="t" maxlength="30" placeholder="코스 이름 (선택, 예: 엄마랑 주말 나들이)" aria-label="코스 이름">
      <button class="btn" type="submit">코스 만들기</button>
    </div>
  </form>
</section>
<?php endif; ?>
