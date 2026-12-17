<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Posts extends Manager_Controller
{
    const PER_PAGE = 20;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('post_model', 'category_model'));
    }

    public function index()
    {
        $filter = array(
            'category' => (int) $this->input->get('category'), 'status' => in_array($this->input->get('status'), array('draft', 'published'), TRUE) ? $this->input->get('status') : '',
            'q' => trim((string) $this->input->get('q')),
        );
        $page = max(1, (int) $this->input->get('page'));
        $total = $this->post_model->admin_count($filter);
        $this->render('_manager/posts_list', array(
            'posts' => $this->post_model->admin_list($filter, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'cats' => $this->category_model->all(), 'filter' => $filter, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)), 'total' => $total,
        ), '글 관리');
    }

    public function create() { $this->form(0); }
    public function edit($id = 0) { $this->form((int) $id); }

    private function form($id)
    {
        $post = $id ? $this->post_model->find($id) : NULL;
        if ($id && ! $post) show_404();
        $cats = $this->category_model->all();
        if (! $cats) { $this->flash_err('먼저 카테고리를 만드세요.'); redirect('_manager/categories'); }

        $errors = array();
        $row = $post ?: array(
            'category_id' => (int) $this->input->get('category') ?: $cats[0]['id'], 'title' => '', 'slug' => '', 'description' => '', 'content' => '', 'tags' => '',
            'cover' => '', 'cover_alt' => '', 'image_credit' => '', 'status' => 'draft', 'published_at' => date('Y-m-d H:i:s'),
        );

        if ($this->input->method() === 'post') {
            $i = $this->input;
            $title = trim((string) $i->post('title'));
            $slug = strtolower(trim((string) $i->post('slug')));
            $catId = (int) $i->post('category_id');
            $status = $i->post('status') === 'published' ? 'published' : 'draft';
            $pub = trim((string) $i->post('published_at'));
            $pubTs = $pub !== '' ? strtotime(str_replace('T', ' ', $pub)) : time();

            if ($title === '') $errors[] = '제목을 입력하세요.';
            if (! $this->category_model->find($catId)) $errors[] = '카테고리를 선택하세요.';
            if ($slug === '') $slug = 'post-' . date('ymd-His');
            if (! preg_match('/^[a-z0-9][a-z0-9\-]{0,100}$/', $slug)) $errors[] = '주소(슬러그)는 영문 소문자, 숫자, 하이픈만 사용할 수 있습니다.';
            elseif (in_array($slug, array('category', 'page'), TRUE)) $errors[] = '사용할 수 없는 주소입니다.';
            elseif ($this->post_model->slug_exists($slug, $id)) $errors[] = '이미 사용 중인 주소입니다.';
            if (! $pubTs) $errors[] = '공개 일시 형식이 올바르지 않습니다.';

            $cover = trim((string) $i->post('cover'));
            if ($cover !== '' && ! preg_match('#^(https://|/?uploads/)#', $cover)) $errors[] = '대표 이미지는 업로드한 파일이거나 https:// 주소여야 합니다.';

            $row = array_merge($row, array(
                'category_id' => $catId, 'title' => $title, 'slug' => $slug, 'description' => mb_substr(trim((string) $i->post('description')), 0, 300),
                'content' => (string) $i->post('content'), 'tags' => mb_substr(trim((string) $i->post('tags')), 0, 255),
                'cover' => $cover, 'cover_alt' => mb_substr(trim((string) $i->post('cover_alt')), 0, 200),
                'image_credit' => mb_substr(trim((string) $i->post('image_credit')), 0, 200), 'status' => $status,
                'published_at' => date('Y-m-d H:i:s', $pubTs ?: time()),
            ));
            if (! $errors) {
                $newId = $this->post_model->save($id, array_diff_key($row, array('id' => 1, 'views' => 1, 'created_at' => 1, 'updated_at' => 1)));
                $this->flash_ok($status === 'published' ? '글을 저장하고 공개했습니다.' : '임시 저장했습니다.');
                redirect('_manager/posts/edit/' . $newId);
            }
        }
        $this->render('_manager/post_form', array('post' => $row, 'id' => $id, 'cats' => $cats, 'errors' => $errors), $id ? '글 수정' : '새 글 쓰기');
    }

    public function delete($id = 0)
    {
        if ($this->input->method() !== 'post') redirect('_manager/posts');
        $this->post_model->delete((int) $id);
        $this->load->model('post_comment_model');
        $this->post_comment_model->delete_for_post((int) $id);
        $this->flash_ok('글을 삭제했습니다.');
        redirect('_manager/posts');
    }

    /** 공개/임시 전환 */
    public function toggle($id = 0)
    {
        if ($this->input->method() !== 'post') redirect('_manager/posts');
        $p = $this->post_model->find((int) $id);
        if ($p) $this->post_model->save($p['id'], array('status' => $p['status'] === 'published' ? 'draft' : 'published'));
        redirect($this->input->server('HTTP_REFERER') ? $this->input->server('HTTP_REFERER') : '_manager/posts');
    }

    /** 마크다운 미리보기 (Ajax) */
    public function preview()
    {
        $this->load->library('md');
        $r = $this->md->render((string) $this->input->post('content'));
        $this->json(array('ok' => TRUE, 'html' => $r['html']));
    }

    /** 이미지 업로드 (Ajax) */
    public function upload()
    {
        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) $this->json(array('ok' => FALSE, 'message' => '파일을 받지 못했습니다. (용량 제한을 확인하세요)'), 400);
        $f = $_FILES['file'];
        if ($f['size'] > 5 * 1024 * 1024) $this->json(array('ok' => FALSE, 'message' => '5MB 이하 이미지만 올릴 수 있습니다.'), 400);
        $info = @getimagesize($f['tmp_name']);
        $ext = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
        if (! $info || ! isset($ext[$info[2]])) $this->json(array('ok' => FALSE, 'message' => 'JPG, PNG, GIF, WEBP 이미지만 올릴 수 있습니다.'), 400);
        $dir = FCPATH . 'uploads/' . date('Y/m');
        if (! is_dir($dir) && ! @mkdir($dir, 0755, TRUE)) $this->json(array('ok' => FALSE, 'message' => 'uploads 폴더에 쓸 수 없습니다. 권한(755/777)을 확인하세요.'), 500);
        $name = bin2hex(random_bytes(8)) . '.' . $ext[$info[2]];
        if (! move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) $this->json(array('ok' => FALSE, 'message' => '저장에 실패했습니다.'), 500);
        $rel = 'uploads/' . date('Y/m') . '/' . $name;
        $this->json(array('ok' => TRUE, 'path' => $rel, 'url' => base_url($rel)));
    }
}
