<?php if (!defined('BASEPATH')) exit('No direct script allowed');


class M_maintenance extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_ps';
        $this->table = 'trn_schedule';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_item($where = null)
    {
        $this->db->select(' mj.job_desc, s.is_result, s.job_status, s.is_active, s.request_status, m.nama_mesin ');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->join('majsf_master.ms_mesin m', 'm.id_mesin = tj.mesin_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->like('s.kanban', 'SP');

        $res = $this->db->get($this->table . ' s');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_item_sc($where = null)
    {
        $this->db->select('mj.job_desc as job_desc_sc, s.is_result as is_result_sc, s.job_status as job_status_sc, s.is_active, s.request_status, m.nama_mesin as nama_mesin_sc');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->join('majsf_master.ms_mesin m', 'm.id_mesin = tj.mesin_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->like('s.kanban', 'SC');

        $res = $this->db->get($this->table . ' s');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_item_plan($where = null)
    {
        $this->db->select('count(mj.job_desc) as total_plan');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->where('s.est_start_checking', $where);

        $query = $this->db->get($this->table . ' s');
        $result = $query->row();
        return $result->total_plan;
    }

    public function get_item_act($where = null)
    {
        $this->db->select('count(mj.job_desc) as total_act');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->where('s.job_status', 'C');

        $query = $this->db->get($this->table . ' s');
        $result = $query->row();
        return $result->total_act;
    }

    public function get_total_daily($where = null)
    {
        $this->db->select('count(mj.job_desc) as total_plan');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->like('s.kanban', 'SP');

        $query = $this->db->get($this->table . ' s');
        $result = $query->row();
        return $result->total_plan;
    }

    public function get_close_daily($where = null)
    {
        $this->db->select('count(mj.job_desc) as total_act');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->where('s.job_status', 'C');
        $this->db->like('s.kanban', 'SP');

        $query = $this->db->get($this->table . ' s');
        $result = $query->row();
        return $result->total_act;
    }

    public function get_total_request($where = null)
    {
        $this->db->select('count(mj.job_desc) as total_plan');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->like('s.kanban', 'SC');

        $query = $this->db->get($this->table . ' s');
        $result = $query->row();
        return $result->total_plan;
    }

    public function get_close_request($where = null)
    {
        $this->db->select('count(mj.job_desc) as total_act');
        $this->db->join('trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf_master.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->where('s.est_start_checking', $where);
        $this->db->where('s.job_status', 'C');
        $this->db->like('s.kanban', 'SC');

        $query = $this->db->get($this->table . ' s');
        $result = $query->row();
        return $result->total_act;
    }
}
