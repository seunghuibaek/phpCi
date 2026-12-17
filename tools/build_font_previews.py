"""
일기 에디터 글꼴 드롭다운 미리보기용 작은 글꼴 만들기 (로컬 글꼴만)

  py -3.13 tools/build_font_previews.py      (fonttools, brotli 필요: pip install fonttools brotli)

config/diary_fonts.php 의 로컬 글꼴(src=local)마다 '드롭다운에 보이는 이름(label)' 글자만 남긴
woff2 를 assets/fonts/preview/<키>.woff2 로 만듭니다. (한 개 수 KB)
 - 글꼴을 추가하거나 label 을 바꾸면 이 스크립트를 다시 실행하세요.
 - 파일이 없는 글꼴은 드롭다운에서 이름만 보입니다 (본문 표시에는 영향 없음).
"""
import re
import sys
from pathlib import Path

from fontTools import subset

ROOT = Path(__file__).resolve().parent.parent
CONF = ROOT / "application" / "config" / "diary_fonts.php"
FONTS = ROOT / "assets" / "fonts"
OUT = FONTS / "preview"


def main():
    src = CONF.read_text(encoding="utf-8")
    OUT.mkdir(exist_ok=True)
    n = 0
    for m in re.finditer(r"'([a-z0-9-]+)'\s*=>\s*array\('label'\s*=>\s*'([^']+)'.*?'src'\s*=>\s*'local',\s*'file'\s*=>\s*'([^']+)'", src):
        key, label, file = m.groups()
        font = FONTS / file
        if not font.is_file():
            print("! 글꼴 파일 없음:", file)
            continue
        opts = subset.Options()
        opts.flavor = "woff2"
        opts.layout_features = ["*"]
        opts.notdef_outline = True
        opts.name_IDs = [1, 2]
        f = subset.load_font(str(font), opts)
        s = subset.Subsetter(opts)
        s.populate(text=label + "0123456789 ")
        s.subset(f)
        out = OUT / (key + ".woff2")
        subset.save_font(f, str(out), opts)
        print("%-20s %-14s %6.1f KB -> %6.1f KB" % (key, label, font.stat().st_size / 1024, out.stat().st_size / 1024))
        n += 1
    print("만든 파일:", n)


if __name__ == "__main__":
    sys.exit(main())
