#!/usr/bin/env python3
"""
일기 에디터 이모티콘 선택창 데이터 생성: assets/js/diary/emoji-data.json

 - 이모지 목록·한국어 이름·검색어: emojibase-data (MIT)  https://github.com/milesj/emojibase
 - 그림은 assets/fonts/twemoji.woff2 (Twemoji COLR 글꼴, Unicode 15.0 까지) 가 그리므로 15.0 이하만 담습니다.
 - 얼굴 문자(kaomoji)는 아래 목록을 그대로 담습니다.

사용:  python tools/build_emoji_data.py [캐시폴더]
  캐시폴더(기본: 임시폴더/emoji_cache)에 원본 JSON 이 없으면 curl 로 jsDelivr 에서 받습니다.
  (원본을 바꾸려면 아래 EMOJIBASE_VERSION 을 올리고 다시 실행)
"""
import io, json, os, subprocess, sys, tempfile

EMOJIBASE_VERSION = '16.0.3'
MAX_UNICODE_VERSION = 15.0          # twemoji.woff2 (twemoji-colr-font 15.0.3) 가 지원하는 최대 버전
BASE = 'https://cdn.jsdelivr.net/npm/emojibase-data@%s/' % EMOJIBASE_VERSION
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'assets', 'js', 'diary', 'emoji-data.json')

# emojibase 그룹 번호 -> (선택창 탭 이름, 탭 아이콘).  2(구성 요소: 피부색 등)는 제외
GROUPS = [(0, '표정', '😀'), (1, '사람', '🧑'), (3, '동물·자연', '🐶'), (4, '음식', '🍎'), (5, '여행·장소', '✈️'),
          (6, '활동', '⚽'), (7, '사물', '💡'), (8, '기호', '❤️'), (9, '깃발', '🚩')]

KAOMOJI = [
    ('기쁨', ['(＾▽＾)', '(≧◡≦)', '(*^▽^*)', 'o(≧▽≦)o', '＼(^o^)／', 'ヽ(´▽`)/', '٩(◕‿◕｡)۶', '(๑˃ᴗ˂)ﻭ', '(ﾉ◕ヮ◕)ﾉ*:･ﾟ✧', '(｡•̀ᴗ-)✧',
              '(´∀`)♡', '(•‿•)', '(*≧ω≦)', '♪(๑ᴖ◡ᴖ๑)♪', '☆*:.｡.o(≧▽≦)o.｡.:*☆', '(⌒‿⌒)']),
    ('슬픔', ['(T_T)', '(ㅠ_ㅠ)', '(╥﹏╥)', '(；＿；)', '(ಥ﹏ಥ)', '(｡•́︿•̀｡)', '(´；ω；`)', '( ; ω ; )', '(つД`)', '。･ﾟ･(ﾉД`)･ﾟ･。']),
    ('화남·당황', ['(╬ಠ益ಠ)', '(`皿´＃)', '(＃`Д´)', 'ヽ(`Д´)ﾉ', '(ー_ー)!!', '(눈_눈)', '(ㅡ_ㅡ)', '(-_-;)', '(；一_一)', '(・・;)', '(°o°)',
                ' (⊙_⊙)', 'Σ(°△°|||)︴', '(ﾟДﾟ)', '(°ー°〃)', '(._.)']),
    ('사랑·응원', ['(｡♥‿♥｡)', '(♡˙︶˙♡)', '(づ｡◕‿‿◕｡)づ', '(♥ω♥*)', '(ღ˘⌣˘ღ)', '(＾３＾)♡', 'ヽ(♡‿♡)ノ', '( ˘ ³˘)♥', 'ᕙ(⇀‸↼‶)ᕗ', '(ง •̀_•́)ง',
              '٩(ˊᗜˋ*)و', '( •̀ ω •́ )✧', '\\(^o^)/ 화이팅', '(*´▽`*)']),
    ('동물', ['ʕ•ᴥ•ʔ', '(=^･ω･^=)', '(^・ω・^)', 'U｡･ᴥ･｡U', '(・ᴥ・)', '(◕ᴥ◕ʋ)', '/ᐠ｡ꞈ｡ᐟ\\', '૮ ˶ᵔ ᵕ ᵔ˶ ა', '(•ө•)♡']),
    ('기타', ['¯\\_(ツ)_/¯', '(・∀・)', '(￣▽￣)', '(￣ー￣)ゞ', '( ´_ゝ`)', '(¬‿¬)', '(｀・ω・´)', '(＾ω＾)', '(´-ω-`)', '(≖‿≖)', '(⌐■_■)', '( •_•)>⌐■-■',
              'm(_ _)m', 'orz', '☆彡', '(´ー`)y-~~', '(´･ᴗ･ ` )', '( ´-`)…']),
]


def fetch(cache, name):
    path = os.path.join(cache, name.replace('/', '_'))
    if not os.path.isfile(path) or os.path.getsize(path) == 0:
        os.makedirs(cache, exist_ok=True)
        subprocess.check_call(['curl', '-sS', '-m', '90', '-o', path, BASE + name])
    return json.load(io.open(path, encoding='utf-8'))


def main():
    cache = sys.argv[1] if len(sys.argv) > 1 else os.path.join(tempfile.gettempdir(), 'emoji_cache')
    compact = fetch(cache, 'ko/compact.json')
    # versions/unicode.json: { "6": [hexcode...], "15.1": [...], "16": [...] }  (유니코드 버전별 이모지)
    too_new = {h for ver, codes in fetch(cache, 'versions/unicode.json').items() if float(ver) > MAX_UNICODE_VERSION for h in codes}

    by_group = {g[0]: [] for g in GROUPS}
    skipped_new = 0
    for e in sorted((e for e in compact if e.get('group') in by_group), key=lambda e: e.get('order', 0)):
        ch = e['unicode']
        if e['hexcode'] in too_new:
            skipped_new += 1
            continue
        if ch[-1] == '\u20e3':          # 키캡(1️⃣ 등): 숫자 글자가 본문 글꼴로 그려져 글꼴이 섞이므로 제외
            continue
        by_group[e['group']].append([ch, e['label'], ' '.join(e.get('tags', []))])

    out = {'v': 1, 'groups': [{'name': n, 'icon': ic, 'items': by_group[g]} for g, n, ic in GROUPS],
           'kaomoji': [{'name': n, 'items': [s.strip() for s in items]} for n, items in KAOMOJI]}
    with io.open(OUT, 'w', encoding='utf-8', newline='\n') as f:
        json.dump(out, f, ensure_ascii=False, separators=(',', ':'))
    total = sum(len(g['items']) for g in out['groups'])
    print('이모지 %d개 (그룹 %d, Unicode %.1f 초과 %d개 제외), 얼굴 문자 %d개 -> %s (%d KB)' % (
        total, len(GROUPS), MAX_UNICODE_VERSION, skipped_new, sum(len(k['items']) for k in out['kaomoji']), os.path.relpath(OUT, ROOT), os.path.getsize(OUT) // 1024))


if __name__ == '__main__':
    main()
