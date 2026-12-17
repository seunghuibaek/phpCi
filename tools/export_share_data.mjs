// 심리테스트 결과(유형 이름·이모지·한 줄 요약·색)를 서버에서도 쓸 수 있게 PHP 설정으로 내보냅니다.
// 공유 주소(/test/animal?r=ENFP)의 카카오톡·SNS 미리보기 제목과 결과별 공유 이미지(tools/build_og_images.php)가 이 값을 씁니다.
// 사용: node tools/export_share_data.mjs   → application/config/quiz_share.php  (퀴즈 JS 의 유형 문구를 바꾸면 다시 실행)
import { writeFileSync } from 'node:fs';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const load = (f) => import(pathToFileURL(path.join(root, 'assets/js/play', f)).href);
const [animal, mbti, rpg] = await Promise.all([load('quiz-animal.js'), load('quiz-mbti.js'), load('quiz-rpg.js')]);

const out = {
  animal: { kicker: '나의 동물 성향 테스트', types: {} },
  mbti: { kicker: 'MBTI 스타일 성향 검사', types: {} },
  rpg: { kicker: '나의 RPG 직업 테스트', types: {} },
};
for (const [k, t] of Object.entries(animal.TYPES)) out.animal.types[k] = { name: `${t.animal} 유형`, emoji: t.emoji, summary: t.summary, colors: t.colors };
for (const [k, t] of Object.entries(mbti.TYPES)) out.mbti.types[k] = { name: t.name, emoji: t.emoji, summary: t.summary, colors: t.colors };
for (const [k, t] of Object.entries(rpg.JOBS)) out.rpg.types[k] = { name: t.name, emoji: t.emoji, summary: t.summary, colors: t.colors };

const php = (v, ind = '') => {
  if (Array.isArray(v)) return 'array(' + v.map((x) => php(x, ind)).join(', ') + ')';
  if (v && typeof v === 'object') {
    const pad = ind + '    ';
    return 'array(\n' + Object.entries(v).map(([k, x]) => `${pad}${php(k)} => ${php(x, pad)},`).join('\n') + `\n${ind})`;
  }
  return "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
};
const file = path.join(root, 'application/config/quiz_share.php');
writeFileSync(file, `<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// 자동 생성 파일 (node tools/export_share_data.mjs). 직접 고치지 말고 assets/js/play/quiz-*.js 를 고친 뒤 다시 만드세요.
$config['quiz_share'] = ${php(out)};
`);
console.log('wrote', path.relative(root, file), Object.fromEntries(Object.entries(out).map(([k, v]) => [k, Object.keys(v.types).length])));
