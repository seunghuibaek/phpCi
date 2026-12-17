// 오늘의 운세·이번 주 운세: 브라우저용 JS(assets/js/lib/daily.js, weekly.js)와 서버용 PHP
// (application/libraries/Fortune_daily.php, Fortune_weekly.php)가 같은 날짜에 똑같은 HTML 을 만드는지 확인합니다.
// 사용: node tools/fortune_parity.mjs [시작일 YYYY-MM-DD] [일수]
import { execFileSync } from 'node:child_process';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const lib = (f) => import(pathToFileURL(path.join(root, 'assets/js/lib', f)).href);
const { renderTodayHTML } = await lib('daily.js');
const { renderWeekHTML } = await lib('weekly.js');

const start = new Date((process.argv[2] ?? '2024-01-01') + 'T00:00:00Z');
const days = Number(process.argv[3] ?? 1200);
const dates = [];
for (let i = 0; i < days; i++) {
  const d = new Date(start.getTime() + i * 86400000);
  dates.push({ year: d.getUTCFullYear(), month: d.getUTCMonth() + 1, day: d.getUTCDate() });
}

const libs = path.join(root, 'application/libraries');
const php = `define('BASEPATH', 1); require ${JSON.stringify(libs + '/Fortune_daily.php')}; require ${JSON.stringify(libs + '/Fortune_weekly.php')};
foreach (json_decode(stream_get_contents(STDIN), TRUE) as $d) { $a = array('y' => $d['year'], 'm' => $d['month'], 'd' => $d['day']);
  echo json_encode(array(Fortune_daily::render_today_html($a), Fortune_weekly::render_week_html($a)), JSON_UNESCAPED_UNICODE), "\\n"; }`;
const phpOut = execFileSync('php', ['-d', 'memory_limit=-1', '-r', php], { input: JSON.stringify(dates), maxBuffer: 1 << 30 })
  .toString().trim().split('\n').map((l) => JSON.parse(l));

let bad = 0;
const check = (kind, d, js, p) => {
  if (js === p) return;
  if (bad++ < 3) {
    let k = 0;
    while (js[k] === p[k]) k++;
    console.log(`[${kind}] 다름 ${d.year}-${d.month}-${d.day} @${k}\n JS : ${js.slice(k - 60, k + 80)}\n PHP: ${p.slice(k - 60, k + 80)}`);
  }
};
dates.forEach((d, i) => {
  check('오늘', d, renderTodayHTML(d), phpOut[i][0]);
  check('주간', d, renderWeekHTML(d), phpOut[i][1]);
});
console.log(bad ? `불일치 ${bad}건 (${dates.length}일 × 오늘·주간)` : `일치: ${dates.length}일 × 오늘·주간 모두 같음`);
process.exit(bad ? 1 : 0);
