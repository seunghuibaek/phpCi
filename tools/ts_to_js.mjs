// 기존 Astro 프로젝트의 사주·운세 엔진(TypeScript)을 브라우저용 JS 로 변환합니다. (Node 22.6+)
// 사용법:  node tools/ts_to_js.mjs "C:/works/100.기타/PythonProject/102.contents/site/src/lib"
// 결과:    assets/js/lib/*.js  (import './x.ts' -> './x.js' 로 바꿈)
// 변환 후 해당 화면(views/home/*.php)에서 새 모듈을 import 하도록 연결하세요.
import { stripTypeScriptTypes } from 'node:module';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const src = process.argv[2];
if (!src) { console.error('원본 lib 폴더 경로를 인자로 주세요.'); process.exit(1); }
const out = path.join(path.dirname(fileURLToPath(import.meta.url)), '..', 'assets', 'js', 'lib');
// 브라우저에서 쓰는 엔진 파일만 (kobis/movies/travel/blog/posts 등은 PHP 로 이식했으므로 제외)
const FILES = ['saju', 'story', 'daily', 'daily-extra', 'name', 'sign', 'weekly'];

fs.mkdirSync(out, { recursive: true });
for (const f of FILES) {
  const p = path.join(src, f + '.ts');
  if (!fs.existsSync(p)) { console.log('건너뜀(없음):', f); continue; }
  const js = stripTypeScriptTypes(fs.readFileSync(p, 'utf8'), { mode: 'strip' }).replace(/from '(\.\/[\w-]+)\.ts'/g, "from '$1.js'");
  fs.writeFileSync(path.join(out, f + '.js'), js);
  console.log('변환:', f);
}
