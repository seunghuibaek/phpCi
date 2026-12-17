"""기존 Astro 프로젝트의 데이터(data/travel.db, movies.json)를 MariaDB 시드 SQL(sql/seed_data.sql)로 변환합니다.

사용법:  python tools/export_seed.py <기존프로젝트 폴더>
   예)   python tools/export_seed.py "C:/works/100.기타/PythonProject/102.contents"
생성된 sql/seed_data.sql 을 schema.sql 다음에 phpMyAdmin 으로 가져오면, 첫 API 갱신 전에도 사이트에 데이터가 보입니다.
"""
import json
import sqlite3
import sys
from pathlib import Path

SHORT = {"11": "서울", "12": "전남광주", "26": "부산", "27": "대구", "28": "인천", "30": "대전", "31": "울산",
         "41": "경기", "43": "충북", "44": "충남", "47": "경북", "48": "경남", "50": "제주", "51": "강원",
         "52": "전북", "36110": "세종"}


def q(v):
    if v is None:
        return "NULL"
    if isinstance(v, (int, float)):
        return repr(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"


def main() -> None:
    src = Path(sys.argv[1])
    out = ["SET NAMES utf8mb4;", ""]
    con = sqlite3.connect(src / "data" / "travel.db")
    for code, name in con.execute("SELECT code, name FROM regions"):
        out.append(f"INSERT IGNORE INTO regions (code, name, short_name) VALUES ({q(code)},{q(name)},{q(SHORT.get(code, name))});")
    cols = "contentid,kind,title,addr,region,sigungu,image,copyright,mapx,mapy,tel,start_dt,end_dt,overview,homepage,modified,fetched_at"
    for r in con.execute(f"SELECT {cols} FROM places"):
        out.append(f"INSERT IGNORE INTO places ({cols}) VALUES ({','.join(q(v) for v in r)});")

    mv = src / "site" / "public" / "data" / "movies.json"
    if mv.exists():
        d = json.loads(mv.read_text(encoding="utf-8"))
        for r in d["rows"]:
            out.append(
                "INSERT IGNORE INTO movie_rank (target_date,rank_no,movie_cd,name,rank_inten,is_new,open_dt,audi_cnt,audi_acc,sales_amt,sales_acc,scrn_cnt,show_cnt) VALUES "
                f"({q(r['date'])},{r['rank']},{q(r['code'])},{q(r['name'])},{r['rankInten']},{int(r['isNew'])},{q(r['openDt'])},{r['audiCnt']},{r['audiAcc']},{r['salesAmt']},{r['salesAcc']},{r['scrnCnt']},{r['showCnt']});")
        for code, m in d["movies"].items():
            j = lambda k: q(json.dumps(m.get(k, []), ensure_ascii=False))
            out.append(
                "INSERT IGNORE INTO movies (movie_cd,name_en,show_tm,genres,nations,directors,actors,watch_grade,plot,poster,backdrop,stills,tagline,rating,rating_votes,rating_source,ext_checked_at,updated_at) VALUES "
                f"({q(code)},{q(m.get('nameEn',''))},{int(m.get('showTm',0))},{j('genres')},{j('nations')},{j('directors')},{j('actors')},{q(m.get('watchGrade',''))},"
                f"{q(m.get('plot',''))},{q(m.get('poster',''))},{q(m.get('backdrop',''))},{j('stills')},{q(m.get('tagline',''))},{q(m.get('rating'))},"
                f"{int(m.get('ratingVotes',0))},{q(m.get('ratingSource',''))},NOW(),NOW());")
    dst = Path(__file__).resolve().parent.parent / "sql" / "seed_data.sql"
    dst.write_text("\n".join(out) + "\n", encoding="utf-8")
    print(f"wrote {dst} ({len(out)} lines)")


if __name__ == "__main__":
    main()
