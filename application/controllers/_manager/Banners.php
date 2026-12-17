<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 메인 상단 롤링 배너 관리
 *  - 기본 소개 배너와 '이달의 여행지' 배너는 자동으로 돌고, 여기서는 운영자가 만드는 배너(공지·이벤트·특집 등)를 관리합니다.
 *  - 노출 켜기/끄기, 노출 기간(선택), 순서, 이미지(올리기 또는 https 주소), 연결 주소
 */
class Banners extends Manager_Controller
{
    const MAX_IMG = 3145728;   // 3MB

    public function __construct()
    {
        parent::__construct();
        $this->load->model('banner_model');
    }

    public function index()
    {
        $edit = NULL;
        $eid = (int) $this->input->get('edit');
        if ($eid > 0) $edit = $this->banner_model->find($eid);
        $this->render('_manager/banners', array(
            'ready' => $this->banner_model->ready(), 'interval' => Banner_model::interval_sec($this->settings->get('banner_interval', '6')), 'banners' => $this->banner_model->all(), 'edit' => $edit,
        ), '메인 배너');
    }

    /** POST: 만들기·수정 (id 가 있으면 수정). 이미지는 multipart 로 함께 받음 */
    public function save()
    {
        if ($this->input->method() !== 'post' || ! $this->banner_model->ready()) redirect('_manager/banners');
        $in = $this->input;
        $id = (int) $in->post('id');
        $old = $id > 0 ? $this->banner_model->find($id) : NULL;
        if ($id > 0 && ! $old) { $this->flash_err('수정할 배너를 찾을 수 없습니다.'); redirect('_manager/banners'); }
        $back = '_manager/banners' . ($old ? '?edit=' . $id : '');

        $one = function ($k, $max) use ($in) { return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $in->post($k))), 0, $max); };
        $title = $one('title', 80);
        $link = trim((string) $in->post('link'));
        $starts = trim((string) $in->post('starts_on')); $ends = trim((string) $in->post('ends_on'));
        $tone = (string) $in->post('tone');
        $image = trim((string) $in->post('image_url'));
        $err = '';
        if ($title === '') $err = '제목을 입력하세요.';
        elseif ($link !== '' && Banner_model::link_url($link) === '') $err = '연결 주소는 /로 시작하는 사이트 안 주소(예: /travel/guide)이거나 https:// 주소여야 합니다.';
        elseif ($image !== '' && ! preg_match('#^(https://\S+|uploads/banners/[a-f0-9]{16}\.(jpg|png|gif|webp))$#', $image)) $err = '이미지 주소는 https:// 로 시작해야 합니다.';
        elseif (($starts !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $starts)) || ($ends !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $ends))) $err = '노출 기간 날짜 형식이 올바르지 않습니다.';
        elseif ($starts !== '' && $ends !== '' && $ends < $starts) $err = '종료일이 시작일보다 앞서 있습니다.';
        elseif (! $old && $this->banner_model->count_all() >= 50) $err = '배너는 50개까지 만들 수 있습니다. 쓰지 않는 배너를 지워 주세요.';
        if ($err !== '') { $this->flash_err($err); redirect($back); }

        // 이미지 파일을 올렸으면 그것을 우선 사용
        if (! empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['image'];
            $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : FALSE;
            $ext = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
            if ($f['error'] !== UPLOAD_ERR_OK) $err = '이미지를 받지 못했습니다. (용량 제한을 확인하세요)';
            elseif ($f['size'] > self::MAX_IMG) $err = '이미지는 3MB 이하만 올릴 수 있습니다.';
            elseif (! $info || ! isset($ext[$info[2]])) $err = 'JPG, PNG, GIF, WEBP 이미지만 올릴 수 있습니다.';
            else {
                $dir = FCPATH . 'uploads/banners';
                if (! is_dir($dir) && ! @mkdir($dir, 0755, TRUE)) $err = 'uploads 폴더에 쓸 수 없습니다. 권한(755/777)을 확인하세요.';
                else {
                    $name = bin2hex(random_bytes(8)) . '.' . $ext[$info[2]];
                    if (! move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) $err = '이미지 저장에 실패했습니다.';
                    else $image = 'uploads/banners/' . $name;
                }
            }
            if ($err !== '') { $this->flash_err($err); redirect($back); }
        }
        if ($in->post('remove_image')) $image = '';
        if ($old && $old['image'] !== $image) Banner_model::remove_file($old['image']);   // 바뀌거나 지워진 옛 파일 정리

        $this->banner_model->save($id, array(
            'eyebrow' => $one('eyebrow', 60), 'title' => $title, 'body' => $one('body', 200), 'image' => $image, 'link' => $link,
            'btn_text' => $one('btn_text', 20), 'tone' => isset(Banner_model::TONES[$tone]) ? $tone : 'sky',
            'starts_on' => $starts !== '' ? $starts : NULL, 'ends_on' => $ends !== '' ? $ends : NULL,
            'sort_order' => (int) $in->post('sort_order'), 'enabled' => $in->post('enabled') ? 1 : 0,
        ));
        $this->flash_ok($old ? '배너를 수정했습니다.' : '배너를 만들었습니다.');
        redirect('_manager/banners');
    }

    /** POST: 자동 넘김 간격(초). 3~30초, 기본 6초 */
    public function interval()
    {
        if ($this->input->method() !== 'post') redirect('_manager/banners');
        $sec = max(3, min(30, (int) $this->input->post('interval')));
        $this->settings->set('banner_interval', (string) $sec);
        $this->flash_ok('자동 넘김 간격을 ' . $sec . '초로 저장했습니다.');
        redirect('_manager/banners');
    }

    /** POST: 노출 켜기/끄기 */
    public function toggle($id = 0)
    {
        if ($this->input->method() !== 'post' || ! $this->banner_model->ready()) redirect('_manager/banners');
        $b = $this->banner_model->find($id);
        if ($b) { $this->banner_model->set_enabled($b['id'], ! (int) $b['enabled']); $this->flash_ok('배너를 ' . ((int) $b['enabled'] ? '숨겼습니다.' : '노출합니다.')); }
        redirect('_manager/banners');
    }

    /** POST: 삭제 (올린 이미지 파일도 함께) */
    public function delete($id = 0)
    {
        if ($this->input->method() !== 'post' || ! $this->banner_model->ready()) redirect('_manager/banners');
        $b = $this->banner_model->find($id);
        if ($b) { Banner_model::remove_file($b['image']); $this->banner_model->delete($b['id']); $this->flash_ok('배너를 삭제했습니다.'); }
        redirect('_manager/banners');
    }
}
