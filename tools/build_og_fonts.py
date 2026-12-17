"""
공유 이미지(og:image)용 글꼴 준비: Noto Sans KR 가변 글꼴(SIL OFL)에서 굵기 800·500 고정 글꼴을 만듭니다.
PHP GD 는 가변 글꼴의 굵기를 고를 수 없어서 미리 고정 굵기로 뽑아 둡니다. (결과 파일은 git 에 올리지 않음)

  py -3.13 tools/build_og_fonts.py [NotoSansKR-VF.ttf 경로]     (fonttools 필요: pip install fonttools)

기본 경로는 Windows 에 설치된 C:/Windows/Fonts/NotoSansKR-VF.ttf.
없으면 https://fonts.google.com/noto/specimen/Noto+Sans+KR 에서 받아 경로를 넘기세요.
결과: tools/.og-fonts/NotoSansKR-Heavy.ttf, NotoSansKR-Medium.ttf
"""
import sys
from pathlib import Path

from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

SRC = Path(sys.argv[1] if len(sys.argv) > 1 else "C:/Windows/Fonts/NotoSansKR-VF.ttf")
OUT = Path(__file__).resolve().parent / ".og-fonts"


def main():
    if not SRC.is_file():
        sys.exit(f"글꼴이 없습니다: {SRC}")
    OUT.mkdir(exist_ok=True)
    for name, wght in (("Heavy", 800), ("Medium", 500)):
        font = instancer.instantiateVariableFont(TTFont(SRC), {"wght": wght})
        dst = OUT / f"NotoSansKR-{name}.ttf"
        font.save(dst)
        print("wrote", dst, dst.stat().st_size // 1024, "KB")


if __name__ == "__main__":
    main()
