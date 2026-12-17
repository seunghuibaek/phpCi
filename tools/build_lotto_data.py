#!/usr/bin/env python3
"""역대 로또 6/45 당첨번호를 내려받아 assets/js/play/lotto-data.js 로 저장합니다.
새 회차가 나온 뒤 한 번씩 실행하고 changed 파일을 다시 올리면 됩니다.
  python tools/build_lotto_data.py
"""
import json, os, urllib.request

URL = 'https://smok95.github.io/lotto/results/all.json'
OUT = os.path.join(os.path.dirname(__file__), '..', 'assets', 'js', 'play', 'lotto-data.js')

with urllib.request.urlopen(URL, timeout=30) as r:
    rows = json.load(r)
rows.sort(key=lambda x: x['draw_no'])
for i, x in enumerate(rows):
    assert x['draw_no'] == i + 1 and len(x['numbers']) == 6
last = rows[-1]
body = ',\n'.join(json.dumps(x['numbers'] + [x['bonus_no']], separators=(',', ':')) for x in rows)
js = ('// 자동 생성: tools/build_lotto_data.py  (회차 순서, [번호6개..., 보너스])\n'
      'export const LOTTO_LAST_DRAW = %d;\nexport const LOTTO_LAST_DATE = "%s";\n'
      'export const LOTTO_DRAWS = [\n%s\n];\n') % (last['draw_no'], last['date'][:10], body)
with open(OUT, 'w', encoding='utf-8', newline='\n') as f:
    f.write(js)
print('saved', len(rows), 'draws, last', last['draw_no'], last['date'][:10])
