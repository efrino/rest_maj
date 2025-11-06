<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_achievement_detail extends BD_Model
{
    public $status = false;
    public $message = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'display_achievement_d';
        $this->table_alias = 'display_achievement_h ad';
        $this->key = 'line_id';
        $this->db = $this->load->database($this->database, TRUE);
        $this->master_table = (object)[
            'line' => 'majsf_master.ms_line ml',
        ];
    }

    public function insert_detail($data = null, $id = null)
    {
        if (!$data || !$id) {
            $this->status = false;
            $this->message = 'Data Empty';
            return false;
        }
        $this->db->trans_start();

        $res = $this->db->where(array($this->key  => $id))->get($this->table);
        if ($res->num_rows()) {
            $this->db->delete($this->table, array($this->key  => $id));
        }

        $this->db->insert_batch($this->table, $data);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function get_data_detail($key)
    {

        $result = $this->db->select('job_number_plan, job_number_actual, stroke_plan, stroke_actual, TIME_FORMAT(finish_plan, "%H:%i") finish_plan, TIME_FORMAT(finish_actual, "%H:%i") finish_actual, status, status2')
            ->where([$this->key => $key, 'is_active' => '1'])
            ->get($this->table);
        return $result->result();
    }
}
