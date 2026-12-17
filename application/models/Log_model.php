<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Log_model extends CI_Model
{
    public function recent($limit = 20, $task = NULL)
    {
        if ($task) $this->db->where('task', $task);
        return $this->db->order_by('id', 'DESC')->limit($limit)->get('api_logs')->result_array();
    }

    /** 작업별 마지막 기록 */
    public function last_of($task)
    {
        return $this->db->order_by('id', 'DESC')->limit(1)->get_where('api_logs', array('task' => $task))->row_array();
    }

    public function last_success($task)
    {
        return $this->db->order_by('id', 'DESC')->limit(1)->get_where('api_logs', array('task' => $task, 'status' => 'ok'))->row_array();
    }
}
