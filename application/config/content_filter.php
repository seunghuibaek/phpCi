<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 글·댓글 필터 기본 사전. (운영 중 추가·허용 도메인 수정은 관리자 > 신고·필터 화면에서 하며 DB 설정에 저장됩니다)
 * 한국어는 띄어쓰기가 없어 '단어의 일부'로도 걸리므로, 일상어와 겹치는 말(예: 자지·보지·걸레)은 일부러 넣지 않았습니다.
 */

// 가릴 비속어 (한글은 글자 사이에 공백·기호를 끼워도 잡음: 시.발, 시 발)
$config['filter_words'] = array(
    '시발', '씨발', '씨팔', '시팔', '쉬발', '병신', '븅신', '개새끼', '개새키', '씹새끼', '좆', '지랄', '염병', '썅', '쌍년', '쌍놈',
    '미친놈', '미친년', '느금마', '니미', '니애미', '창녀', '엿먹어', '꺼지라', '뒤져라', '죽어라',
    'ㅅㅂ', 'ㅆㅂ', 'ㅂㅅ', 'ㅈㄹ', 'ㅁㅊ',
    'fuck', 'shit', 'bitch', 'asshole', 'bastard', 'cunt',
    // 광고·스팸에 자주 쓰이는 말
    '토토사이트', '먹튀', '먹튀검증', '바카라', '카지노사이트', '불법대출', '수익보장', '고수익알바',
    // 성인용 콘텐츠 (게시 금지 공지와 짝: 음란물·성인 사이트·성매매 연결)
    '야동', '야설', '포르노', '섹스', '섹파', '자위', '성인사이트', '성인채팅', '성인방송', '성인만화', '조건만남', '성매매', '출장안마', '원나잇', 'av배우',
    'porn', 'porno', 'pornography', 'pornhub', 'hentai', 'xvideos',
);

// 위 단어를 포함하지만 정상적인 말: 이 말 안에서는 가리지 않음
$config['filter_exceptions'] = array('시발점', '시발역', '시발택시', '병신년', '병신해', '지랄염병초', '자위대', '자위권', '자위적', '자위책', '에섹스', '웨섹스', '섹스턴트');

// 링크로 남겨 둘 수 있는 도메인 (하위 도메인 포함, 이 사이트 주소는 항상 허용)
$config['filter_allow_domains'] = array('naver.com', 'youtube.com', 'youtu.be', 'google.com', 'wikipedia.org', 'namu.wiki');

// 맨 도메인(http:// 없이 쓴 주소)으로 판단할 최상위 도메인
$config['filter_tlds'] = array(
    'co.kr', 'or.kr', 'go.kr', 'ne.kr', 're.kr', 'pe.kr', 'com', 'net', 'org', 'kr', 'io', 'me', 'xyz', 'shop', 'site', 'top', 'info', 'biz',
    'cc', 'tv', 'ly', 'gl', 'to', 'link', 'club', 'online', 'store', 'app', 'dev', 'vip', 'bet', 'win', 'asia', 'pw', 'ws', 'us', 'jp', 'cn', 'in', 'ai',
);
