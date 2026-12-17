<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 영화 박스오피스 수집 (update_movies.py 이식)
 *   KOBIS : 가장 최근에 집계된 날의 일별 박스오피스 + 영화 상세  (KOBIS_KEY)
 *   KMDb  : 포스터, 줄거리, 스틸컷                                 (KMDB_KEY, 선택)
 *
 * 결과는 movie_rank(날짜별 순위)와 movies(영화 상세)에 저장합니다.
 * 이미 부가 정보를 받은 영화는 7일 동안 KMDb 를 다시 호출하지 않아 API 호출을 아낍니다($force 로 무시).
 */
class Movie_api
{
    const KOBIS = 'https://kobis.or.kr/kobisopenapi/webservice/rest';
    const KMDB = 'http://api.koreafilm.or.kr/openapi-data2/wisenut/search_api/search_json2.jsp';
    const EXT_TTL_DAYS = 7;

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library(array('http_client', 'settings'));
    }

    private function to_int($v) { return (int) str_replace(',', '', (string) $v); }

    // ------------------------------------------------------------ KOBIS

    private function kobis_daily($key, $target)
    {
        list($c, $d) = $this->CI->http_client->get_json(self::KOBIS . '/boxoffice/searchDailyBoxOfficeList.json', array('key' => $key, 'targetDt' => $target));
        if (isset($d['faultInfo'])) throw new RuntimeException('KOBIS 오류: ' . (isset($d['faultInfo']['message']) ? $d['faultInfo']['message'] : '인증 실패'));
        $iso = substr($target, 0, 4) . '-' . substr($target, 4, 2) . '-' . substr($target, 6, 2);
        $list = isset($d['boxOfficeResult']['dailyBoxOfficeList']) ? $d['boxOfficeResult']['dailyBoxOfficeList'] : array();
        $rows = array();
        foreach ($list as $r) {
            $rows[] = array(
                'target_date' => $iso, 'rank_no' => $this->to_int($r['rank']), 'movie_cd' => $r['movieCd'], 'name' => $r['movieNm'],
                'rank_inten' => $this->to_int($r['rankInten']), 'is_new' => (isset($r['rankOldAndNew']) && $r['rankOldAndNew'] === 'NEW') ? 1 : 0,
                'open_dt' => isset($r['openDt']) ? $r['openDt'] : '',
                'audi_cnt' => $this->to_int($r['audiCnt']), 'audi_acc' => $this->to_int($r['audiAcc']),
                'sales_amt' => $this->to_int($r['salesAmt']), 'sales_acc' => $this->to_int($r['salesAcc']),
                'scrn_cnt' => $this->to_int($r['scrnCnt']), 'show_cnt' => $this->to_int($r['showCnt']),
            );
        }
        return $rows;
    }

    private function kobis_info($key, $code)
    {
        list($c, $d) = $this->CI->http_client->get_json(self::KOBIS . '/movie/searchMovieInfo.json', array('key' => $key, 'movieCd' => $code));
        if (isset($d['faultInfo'])) throw new RuntimeException('KOBIS 오류: ' . (isset($d['faultInfo']['message']) ? $d['faultInfo']['message'] : ''));
        $m = isset($d['movieInfoResult']['movieInfo']) ? $d['movieInfoResult']['movieInfo'] : array();
        $col = function ($arr, $k, $limit = 0) {
            $out = array();
            foreach ((array) $arr as $x) if (! empty($x[$k])) $out[] = $x[$k];
            return $limit ? array_slice($out, 0, $limit) : $out;
        };
        return array(
            'name_en' => isset($m['movieNmEn']) ? $m['movieNmEn'] : '',
            'show_tm' => $this->to_int(isset($m['showTm']) ? $m['showTm'] : 0),
            'genres' => $col(isset($m['genres']) ? $m['genres'] : array(), 'genreNm'),
            'nations' => $col(isset($m['nations']) ? $m['nations'] : array(), 'nationNm'),
            'directors' => $col(isset($m['directors']) ? $m['directors'] : array(), 'peopleNm'),
            'actors' => $col(isset($m['actors']) ? $m['actors'] : array(), 'peopleNm', 8),
            'watch_grade' => ! empty($m['audits'][0]['watchGradeNm']) ? $m['audits'][0]['watchGradeNm'] : '',
        );
    }

    // ------------------------------------------------------------ KMDb

    private function https($u) { return strpos($u, 'http://') === 0 ? 'https://' . substr($u, 7) : $u; }

    private function clean_title($s) { return trim(preg_replace('/\s*!H[SE]\s*/u', '', (string) $s)); }

    private function kmdb_search($key, $params)
    {
        $q = array_merge(array('collection' => 'kmdb_new2', 'ServiceKey' => $key, 'detail' => 'Y', 'listCount' => 5), $params);
        list($code, $body) = $this->CI->http_client->get(self::KMDB, $q, 20);
        $d = json_decode($body, TRUE);
        if ($d === NULL) {
            // 인증 오류 등은 JSON 이 아닌 텍스트로 옴
            throw new DomainException('KMDb 인증 실패 (KMDB_KEY/발급 상태 확인): ' . mb_substr(trim($body), 0, 60));
        }
        return isset($d['Data'][0]['Result']) && is_array($d['Data'][0]['Result']) ? $d['Data'][0]['Result'] : array();
    }

    private function kmdb_lookup($key, $name, $openDt)
    {
        $results = array();
        if ($openDt) {
            $o = str_replace('-', '', $openDt);
            $results = $this->kmdb_search($key, array('title' => $name, 'releaseDts' => $o, 'releaseDte' => $o));
        }
        if (! $results) $results = $this->kmdb_search($key, array('title' => $name));
        $norm = function ($s) { return str_replace(' ', '', $s); };
        $hit = NULL;
        foreach ($results as $r) {
            if ($norm($this->clean_title(isset($r['title']) ? $r['title'] : '')) === $norm($name)) { $hit = $r; break; }
        }
        if (! $hit) return array();
        $plots = isset($hit['plots']['plot']) ? $hit['plots']['plot'] : array();
        $plot = $plots ? trim(isset($plots[0]['plotText']) ? $plots[0]['plotText'] : '') : '';
        $posters = array_values(array_filter(explode('|', isset($hit['posters']) ? $hit['posters'] : '')));
        $stills = array_slice(array_map(array($this, 'https'), array_values(array_filter(explode('|', isset($hit['stlls']) ? $hit['stlls'] : '')))), 0, 4);
        $out = array('poster' => $posters ? $this->https($posters[0]) : '', 'plot' => $plot, 'stills' => $stills);
        return array_filter($out, function ($v) { return $v !== '' && $v !== array(); });
    }

    // ------------------------------------------------------------ 저장

    private function save_movie($code, $info, $extChecked)
    {
        $j = function ($v) { return json_encode(array_values((array) $v), JSON_UNESCAPED_UNICODE); };
        $str = function ($k, $max = 0) use ($info) { $v = isset($info[$k]) ? (string) $info[$k] : ''; return $max ? mb_substr($v, 0, $max) : $v; };
        $this->CI->db->query(
            'INSERT INTO movies (movie_cd, name_en, show_tm, genres, nations, directors, actors, watch_grade, plot, poster, stills, ext_checked_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE name_en=VALUES(name_en), show_tm=VALUES(show_tm), genres=VALUES(genres), nations=VALUES(nations), directors=VALUES(directors),
               actors=VALUES(actors), watch_grade=VALUES(watch_grade), plot=VALUES(plot), poster=VALUES(poster), stills=VALUES(stills),
               ext_checked_at=VALUES(ext_checked_at), updated_at=VALUES(updated_at)',
            array(
                $code, $str('name_en', 255), (int) (isset($info['show_tm']) ? $info['show_tm'] : 0),
                $j(isset($info['genres']) ? $info['genres'] : array()), $j(isset($info['nations']) ? $info['nations'] : array()),
                $j(isset($info['directors']) ? $info['directors'] : array()), $j(isset($info['actors']) ? $info['actors'] : array()),
                $str('watch_grade', 50), $str('plot'), $str('poster', 500),
                json_encode(array_values(isset($info['stills']) ? (array) $info['stills'] : array()), JSON_UNESCAPED_SLASHES),
                $extChecked, date('Y-m-d H:i:s'),
            )
        );
    }

    private function existing($code)
    {
        $r = $this->CI->db->get_where('movies', array('movie_cd' => $code))->row_array();
        if (! $r) return NULL;
        foreach (array('genres', 'nations', 'directors', 'actors', 'stills') as $k) $r[$k] = json_decode($r[$k], TRUE) ?: array();
        return $r;
    }

    // ------------------------------------------------------------ 실행

    const BACKFILL_DAYS = 120;     // 이 기간 안에서 빠진 날짜의 순위를 채움 (영화 상세 "박스오피스 흐름"용)
    const BACKFILL_PER_RUN = 20;   // 한 번 실행에 채우는 날 수 (KOBIS 하루 호출 한도 3,000회에 비해 충분히 작음)

    /**
     * 지난 날짜 중 순위 기록이 없는 날을 최근 날부터 채움 (순위만 저장, 영화 상세 조회는 하지 않음).
     * 매일 실행되므로 BACKFILL_DAYS 일치가 며칠에 걸쳐 차례로 채워집니다. 실패해도 오늘 수집은 그대로 성공 처리.
     */
    private function backfill($key, $latest)
    {
        $this->CI->load->model('movie_model');
        $db = $this->CI->db;
        $n = 0;
        foreach (array_slice($this->CI->movie_model->missing_dates(self::BACKFILL_DAYS, $latest), 0, self::BACKFILL_PER_RUN) as $d) {
            try { $rows = $this->kobis_daily($key, str_replace('-', '', $d)); }
            catch (Exception $e) { break; }   // 한도 초과·인증 오류 등은 다음 실행 때 다시
            if (! $rows) continue;
            $db->delete('movie_rank', array('target_date' => $d));
            $db->insert_batch('movie_rank', $rows);
            $n++;
            usleep(150000);
        }
        return $n;
    }

    /**
     * @param bool $force true 이면 7일 이내에 받은 영화도 KMDb 를 다시 호출
     * @return array items, message
     */
    public function run($force = FALSE)
    {
        $s = $this->CI->settings;
        $key = $s->api_key('KOBIS_KEY');
        if ($key === '') throw new RuntimeException('KOBIS_KEY(영화진흥위원회 인증키)가 설정되지 않았습니다. 관리자 > 설정에서 입력하세요.');
        $kmdbKey = $s->api_key('KMDB_KEY');

        $rows = array(); $errors = array();
        for ($back = 1; $back <= 3; $back++) {   // 어제 데이터가 아직 없으면 최대 3일 전까지
            $target = date('Ymd', strtotime("-{$back} days"));
            try { $rows = $this->kobis_daily($key, $target); } catch (RuntimeException $e) { $errors[] = "{$target}: " . $e->getMessage(); if (stripos($e->getMessage(), 'KOBIS 오류') !== FALSE) break; continue; }
            if ($rows) break;
        }
        if (! $rows) throw new RuntimeException('박스오피스를 가져오지 못했습니다. 기존 데이터를 유지합니다.' . ($errors ? ' (' . implode(' / ', array_slice($errors, 0, 2)) . ')' : ''));

        $kmdbOff = $kmdbKey === '';
        $warn = array(); $details = 0; $skipped = 0;
        foreach ($rows as $r) {
            $old = $this->existing($r['movie_cd']);
            $fresh = $old && $old['ext_checked_at'] && strtotime($old['ext_checked_at']) > strtotime('-' . self::EXT_TTL_DAYS . ' days');
            if ($fresh && ! $force) { $skipped++; continue; }

            $info = $old ? $old : array();   // 외부 조회가 실패해도 기존 정보는 지우지 않음
            try { $info = array_merge($info, $this->kobis_info($key, $r['movie_cd'])); usleep(200000); }
            catch (Exception $e) { $warn[] = "상세 실패 {$r['name']}: " . $e->getMessage(); }

            if (! $kmdbOff) {
                try { $info = array_merge($info, $this->kmdb_lookup($kmdbKey, $r['name'], $r['open_dt'])); usleep(200000); }
                catch (DomainException $e) { $warn[] = $e->getMessage() . ' -> KMDb 생략'; $kmdbOff = TRUE; }
                catch (Exception $e) { $warn[] = "KMDb 실패 {$r['name']}"; }
            }
            $this->save_movie($r['movie_cd'], $info, date('Y-m-d H:i:s'));
            $details++;
        }

        // 순위: 같은 날짜가 있으면 통째로 교체
        $db = $this->CI->db;
        $db->trans_start();
        $db->delete('movie_rank', array('target_date' => $rows[0]['target_date']));
        $db->insert_batch('movie_rank', $rows);
        $db->trans_complete();
        if (! $db->trans_status()) throw new RuntimeException('순위 저장에 실패했습니다.');

        // 오래된 순위(1년 이상) 정리
        $db->query('DELETE FROM movie_rank WHERE target_date < ?', array(date('Y-m-d', strtotime('-365 days'))));

        $filled = $this->backfill($key, $rows[0]['target_date']);

        $msg = "{$rows[0]['target_date']} 박스오피스 " . count($rows) . "편 갱신 (상세 {$details}편 조회" . ($skipped ? ", {$skipped}편은 최근 조회분 재사용" : '') . ')';
        if ($filled) $msg .= " · 지난 기록 {$filled}일 채움";
        if (! $kmdbKey) $msg .= ' · KMDB_KEY 없음(포스터/줄거리 생략)';
        if ($warn) $msg .= ' / 경고 ' . count($warn) . '건: ' . implode('; ', array_slice($warn, 0, 3));
        return array('items' => count($rows), 'message' => $msg);
    }
}
