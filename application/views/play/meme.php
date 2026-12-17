<link href="https://fonts.googleapis.com/css2?family=Black+Han+Sans&amp;family=Do+Hyeon&amp;family=Jua&amp;family=Gowun+Dodum&amp;family=Nanum+Pen+Script&amp;family=Gaegu:wght@400;700&amp;family=Nanum+Myeongjo:wght@400;700&amp;display=swap" rel="stylesheet">
<?php
// 사이트에 있는 글꼴 추가: 이야기 에디터 글꼴 중 서버 파일(assets/fonts/, config/diary_fonts.php 의 src=local) + 사이트 디자인용 CDN 글꼴.
// @font-face 만 선언하고, 실제 파일은 짤에서 그 글꼴을 고를 때만 내려받음(meme.js ensureFont). 이름은 짤 전용(mm-)으로 따로 둠.
$mm_fonts = array(); $mm_css = '';
$mm_face = function ($fam, $url, $w, $fmt = 'woff2') { return "@font-face{font-family:'" . $fam . "';src:url('" . $url . "') format('" . $fmt . "');font-weight:" . $w . ";font-style:normal;font-display:swap}\n"; };
foreach (diary_fonts() as $k => $f) {
    if ($f['src'] !== 'local') continue;
    $fam = 'mm-' . $k;
    $mm_css .= $mm_face($fam, base_url('assets/fonts/' . $f['file']), 400);
    $mm_fonts[] = array('k' => $k, 'label' => $f['label'], 'fam' => "'" . $fam . "',sans-serif", 'scale' => ! empty($f['size']) ? (float) $f['size'] : 1);
}
foreach (array(
    // 키, 이름, 보통 굵기 파일, 굵게 파일, 형식
    array('maruburi', '마루부리', 'https://hangeul.pstatic.net/hangeul_static/webfont/MaruBuri/MaruBuri-Regular.woff2', 'https://hangeul.pstatic.net/hangeul_static/webfont/MaruBuri/MaruBuri-Bold.woff2', 'woff2', 'serif'),
    array('paperlogy', '페이퍼로지', 'https://cdn.jsdelivr.net/gh/projectnoonnu/2408-3@1.0/Paperlogy-6SemiBold.woff2', 'https://cdn.jsdelivr.net/gh/projectnoonnu/2408-3@1.0/Paperlogy-8ExtraBold.woff2', 'woff2', 'sans-serif'),
    array('gowunbatang', '고운바탕', 'https://cdn.jsdelivr.net/gh/projectnoonnu/noonfonts_2108@1.1/GowunBatang-Regular.woff', '', 'woff', 'serif'),
) as $c) {
    $fam = 'mm-' . $c[0];
    $mm_css .= $mm_face($fam, $c[2], 400, $c[4]);
    if ($c[3] !== '') $mm_css .= $mm_face($fam, $c[3], 700, $c[4]);
    $mm_fonts[] = array('k' => $c[0], 'label' => $c[1], 'fam' => "'" . $fam . "'," . $c[5], 'scale' => 1);
}
?>
<style><?= $mm_css ?></style>
<script type="application/json" id="mm-fonts"><?= json_encode($mm_fonts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<p class="crumb"><a href="<?= site_url('play') ?>">놀이터</a> › <a href="<?= site_url('test') ?>">심리테스트</a></p>
<h1>🖼️ 짤 생성기</h1>
<p class="lead-p">사진을 올리거나 배경을 고르고, 글자·사진·이모지를 여러 개 얹어 나만의 짤을 만들어 보세요. <b>화면의 글자나 사진을 끌어서</b> 위치를 옮길 수 있어요. 이미지는 내 브라우저 안에서만 처리되며 서버로 업로드되지 않습니다.</p>

<div class="mm-layout">
  <div>
    <canvas id="cv" class="mm-cv" width="800" height="800" aria-label="짤 미리보기"></canvas>
    <p class="smut mm-hint">글자·사진·이모지는 끌어서 옮기고, 눌러서 선택하면 바로 아래 <b>크기 조절</b>과 오른쪽 <b>선택한 요소 편집</b>에서 고칠 수 있어요. 배경 사진도 끌어서 옮길 수 있어요.</p>
    <section class="card stack mm-quick" style="margin-top:12px">
      <h2 class="mm-h">크기 조절</h2>
      <div class="fld" id="size-quick" hidden><label for="p-size" id="p-size-label">크기</label>
        <div class="row mm-sizerow"><input type="range" id="p-size" min="10" max="300" value="76" style="flex:1;min-width:0"><input class="in" type="number" id="p-size-num" min="10" max="300" value="76" inputmode="numeric" aria-label="크기 숫자로 입력" style="width:5.5em"></div>
      </div>
      <p class="smut" id="size-hint" style="margin:0">글자·사진·이모지를 눌러 선택하면 여기서 크기를 바꿀 수 있어요.</p>
      <div class="lt-sub">
      <label class="fld">비율
        <select id="ratio">
          <option value="1">정사각 1:1</option><option value="1.25">세로 4:5</option><option value="1.7778">세로 9:16</option>
          <option value="0.75">가로 4:3</option><option value="0.5625">가로 16:9</option><option value="0.5236">가로 1.91:1 (링크 미리보기)</option>
          <option value="custom">직접 입력 (가로×세로 px)</option>
        </select>
      </label>
      <label class="fld" id="outw-row">저장 크기 (가로)
        <select id="outw"><option value="600">600px (가볍게)</option><option value="800">800px</option><option value="1080" selected>1080px (SNS 권장)</option><option value="1200">1200px</option><option value="1600">1600px</option><option value="2000">2000px (고화질)</option></select>
      </label>
      </div>
      <div class="lt-sub" id="custom-size" hidden>
        <label class="fld">가로 px <input class="in" type="number" id="cw" min="200" max="3000" step="10" value="1200" inputmode="numeric"></label>
        <label class="fld">세로 px <input class="in" type="number" id="ch" min="200" max="3000" step="10" value="630" inputmode="numeric"></label>
      </div>
      <p class="smut" id="outinfo" style="margin:0"></p>
    </section>
  </div>
  <div class="stack">
    <section class="card stack">
      <h2 class="mm-h">1. 배경</h2>
      <div>
        <div class="fld" style="margin-bottom:6px">색상</div>
        <div class="mm-bgs" id="bgs"></div>
      </div>
      <label class="fld mm-colorrow">직접 고른 색 <input type="color" id="bgcolor" value="#ffffff"></label>
      <label class="fld">배경 사진 (선택)
        <input type="file" id="file" accept="image/*">
      </label>
      <div id="bgphoto" class="stack" hidden>
        <div class="lt-sub">
          <label class="fld">사진 크기 <input type="range" id="bgzoom" min="50" max="300" value="100"></label>
          <label class="fld">사진 각도 <input type="range" id="bgrot" min="-180" max="180" value="0"></label>
        </div>
        <button class="btn ghost sm" id="bgclear" type="button">배경 사진 지우기</button>
      </div>
    </section>

    <section class="card stack">
      <h2 class="mm-h">2. 요소 추가</h2>
      <div class="row">
        <button class="btn sm" id="add-text" type="button">🔤 글자 추가</button>
        <button class="btn sm ghost" id="add-photo" type="button">🖼️ 사진 추가</button>
        <input type="file" id="addfile" accept="image/*" hidden>
      </div>
      <div class="mm-emojis" id="emojis" role="group" aria-label="이모지 추가"></div>
      <div class="row">
        <input class="in" type="text" id="emoji-in" maxlength="8" placeholder="다른 이모지 직접 입력" aria-label="다른 이모지 직접 입력" style="flex:1; min-width:0">
        <button class="btn sm ghost" id="emoji-add" type="button">이모지 추가</button>
      </div>
      <div>
        <div class="fld" style="margin-bottom:6px">넣은 요소 <small>(눌러서 선택)</small></div>
        <div class="mm-chips" id="elist"></div>
      </div>
    </section>

    <section class="card stack mm-props" id="props" hidden>
      <h2 class="mm-h">3. 선택한 요소 편집</h2>
      <label class="fld" data-for="text">글자 <small>(줄바꿈은 Enter)</small>
        <textarea id="p-text" rows="2" maxlength="120"></textarea>
      </label>
      <label class="fld" data-for="text">글꼴
        <select id="p-font"></select>
      </label>
      <label class="fld">각도 <small>(-180° ~ 180°)</small> <input type="range" id="p-rot" min="-180" max="180" value="0"></label>
      <div data-for="text" class="stack">
        <div class="lt-sub">
          <label class="fld mm-colorrow">글자색 <input type="color" id="p-color" value="#ffffff"></label>
          <label class="mm-chk"><input type="checkbox" id="p-bold" checked> 굵게</label>
        </div>
        <div class="lt-sub">
          <label class="mm-chk"><input type="checkbox" id="p-stroke" checked> 테두리</label>
          <label class="fld mm-colorrow">테두리색 <input type="color" id="p-strokecolor" value="#000000"></label>
        </div>
        <label class="mm-chk"><input type="checkbox" id="p-shadow"> 그림자</label>
        <div class="lt-sub">
          <label class="mm-chk"><input type="checkbox" id="p-bg"> 글자 배경</label>
          <label class="fld mm-colorrow">배경색 <input type="color" id="p-bgcolor" value="#000000"></label>
        </div>
        <label class="fld">글자 배경 투명도 <small>(오른쪽일수록 진해요)</small> <input type="range" id="p-bgalpha" min="5" max="100" value="60"></label>
      </div>
      <div class="row">
        <button class="btn sm ghost" id="p-front" type="button">맨 앞으로</button>
        <button class="btn sm ghost" id="p-dup" type="button">복제</button>
        <button class="btn sm ghost danger-text" id="p-del" type="button">삭제</button>
      </div>
    </section>

    <section class="card stack">
      <div class="row"><button class="btn" id="save" type="button">PNG로 저장</button><button class="btn ghost" id="sample" type="button">랜덤 문구</button></div>
      <?php $CI =& get_instance(); $CI->load->model('board_model'); if ($CI->board_model->ready() && $CI->board_model->board('play')):
        $su = 'community/play/write?share=' . rawurlencode('test:meme');
        $href = ! empty($member) ? site_url($su) : site_url('login?next=' . rawurlencode('/' . $su)); ?>
      <a class="btn ghost" id="share" href="<?= e($href) ?>">💬 놀이터 게시판에 공유하기</a>
      <small class="smut">만든 짤이 글쓰기 화면 본문에 사진으로 들어가요. 글쓰기는 로그인한 회원만 할 수 있어요.</small>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="prose">
  <h2>짤 생성기 사용법</h2>
  <ol>
    <li><b>배경</b>에서 색상을 고르거나 내 사진을 올립니다. 사진은 끌어서 위치를 옮기고, 크기와 각도도 바꿀 수 있어요.</li>
    <li><b>요소 추가</b>로 글자, 사진, 이모지를 원하는 만큼 넣습니다. 화면에서 끌어서 위치를 옮깁니다.</li>
    <li>요소를 눌러 선택하면 <b>글꼴·크기·색·굵게·테두리·그림자·글자 배경·각도</b>를 바꾸거나 복제·삭제할 수 있어요. 키보드의 Delete 키로도 지울 수 있어요.</li>
    <li><b>비율</b>과 <b>저장 크기</b>를 고르거나, <b>직접 입력</b>으로 원하는 가로×세로 픽셀을 정할 수 있어요. 크게 저장해도 다시 그려서 저장하므로 글자가 흐려지지 않아요.</li>
    <li>마음에 들면 <b>PNG로 저장</b>을 눌러 이미지를 내려받습니다. 저장된 그림에는 선택 표시가 들어가지 않아요.</li>
  </ol>
  <h2>좋은 짤을 만드는 팁</h2>
  <ul>
    <li>문구는 한 줄에 15자 안쪽으로 짧게 쓰면 훨씬 임팩트가 있어요. 길면 자동으로 줄바꿈됩니다.</li>
    <li>사진 위에서는 <b>굵은 흰 글씨 + 검은 테두리</b>가 가장 잘 보여요. 배경이 복잡하면 <b>글자 배경</b>을 켜 보세요.</li>
    <li>윗줄은 상황이나 주제, 아랫줄은 반전이나 결론을 쓰는 구성이 가장 흔한 짤 공식입니다.</li>
    <li>다른 사람의 사진이나 저작권이 있는 이미지는 허락 없이 공개적으로 공유하지 마세요.</li>
  </ul>
  <p class="note">업로드한 사진은 서버로 전송되거나 저장되지 않으며 페이지를 닫으면 사라집니다.</p>
</section>

<?php $this->load->view('partials/next_picks', array('current' => 'test/meme', 'heading' => '짤을 만들었다면 이것도 해 보세요')); ?>

<script type="module" src="<?= asset('assets/js/play/meme.js') ?>"></script>
