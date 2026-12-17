/* 내 주변 (/travel/near): 브라우저 위치를 약 100m 단위로 줄여 POST 로 보내고 결과 조각을 그림. 주소(URL)에는 위치를 남기지 않음 */
(function () {
  var box = document.getElementById('near');
  if (!box) return;
  var btn = document.getElementById('near-go'), km = document.getElementById('near-km'),
      msg = document.getElementById('near-msg'), out = document.getElementById('near-result'), pos = null;

  function say(text) { msg.textContent = text; msg.hidden = !text; }

  function load() {
    var body = new URLSearchParams({ lat: pos.lat, lng: pos.lng, km: km.value });
    say('가까운 곳을 찾는 중…');
    btn.disabled = true;
    fetch(box.getAttribute('data-url'), { method: 'POST', body: body, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.text().then(function (t) { return { ok: r.ok, text: t }; }); })
      .then(function (r) {
        if (!r.ok) { out.innerHTML = ''; say(r.text.length < 200 ? r.text : '불러오지 못했어요. 잠시 뒤 다시 시도해 주세요.'); return; }
        say('');
        out.innerHTML = r.text;
      })
      .catch(function () { say('불러오지 못했어요. 인터넷 연결을 확인해 주세요.'); })
      .then(function () { btn.disabled = false; });
  }

  function locate() {
    if (!navigator.geolocation) { say('이 브라우저는 위치 확인을 지원하지 않아요.'); return; }
    say('위치를 확인하는 중…');
    btn.disabled = true;
    navigator.geolocation.getCurrentPosition(function (p) {
      pos = { lat: p.coords.latitude.toFixed(3), lng: p.coords.longitude.toFixed(3) };
      load();
    }, function (err) {
      btn.disabled = false;
      say(err.code === 1 ? '위치 권한이 꺼져 있어요. 브라우저 주소창의 위치 설정에서 허용해 주세요.' : '위치를 확인하지 못했어요. 잠시 뒤 다시 시도해 주세요.');
    }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 });
  }

  btn.addEventListener('click', locate);
  km.addEventListener('change', function () { if (pos) load(); });
})();
