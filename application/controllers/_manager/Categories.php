<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Categories extends Manager_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('category_model');
    }

    public function index()
    {
        $this->render('_manager/categories', array('cats' => $this->category_model->all_with_counts()), '카테고리');
    }

    public function save()
    {
        if ($this->input->method() !== 'post') redirect('_manager/categories');
        $id = (int) $this->input->post('id');
        $name = trim((string) $this->input->post('name'));
        $slug = strtolower(trim((string) $this->input->post('slug')));
        if ($name === '') { $this->flash_err('이름을 입력하세요.'); redirect('_manager/categories'); }
        if (! preg_match('/^[a-z0-9][a-z0-9\-]{0,40}$/', $slug)) { $this->flash_err('주소는 영문 소문자, 숫자, 하이픈만 사용할 수 있습니다.'); redirect('_manager/categories'); }
        if ($this->category_model->slug_exists($slug, $id)) { $this->flash_err('이미 사용 중인 주소입니다.'); redirect('_manager/categories'); }
        $this->category_model->save($id, array(
            'name' => mb_substr($name, 0, 50), 'slug' => $slug, 'description' => mb_substr(trim((string) $this->input->post('description')), 0, 255),
            'sort_order' => (int) $this->input->post('sort_order'),
        ));
        $this->flash_ok('카테고리를 저장했습니다.');
        redirect('_manager/categories');
    }

    public function delete($id = 0)
    {
        if ($this->input->method() !== 'post') redirect('_manager/categories');
        if ($this->category_model->post_count($id) > 0) $this->flash_err('글이 있는 카테고리는 삭제할 수 없습니다. 글을 다른 카테고리로 옮기거나 삭제하세요.');
        else { $this->category_model->delete($id); $this->flash_ok('삭제했습니다.'); }
        redirect('_manager/categories');
    }
}
