<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_achievement_header extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'display_achievement_h';
        $this->table_alias = 'display_achievement_h ah';
        $this->key = 'line_id';
        $this->db = $this->load->database($this->database, TRUE);
        $this->master_table = (object)[
            'line' => 'majsf_master.ms_line ml',
        ];
    }

    public function get_data_header($where = null)
    {
        if ($where != null) {
            foreach ($where as $key => $value) {

                if ($value == null) {
                    $this->db->where($key);
                } else {
                    $this->db->where($key, $value);
                }
            }
        }
        $res = $this->db->select('line_desc, ah.line_id, gsph_plan, gsph_actual, downtime_plan, downtime_actual, idletime_plan, idletime_actual, stroke_plan, stroke_actual, cycle_time_plan, cycle_time_actual, total_part_plan, total_part_actual, good_plan, good_actual, repair_plan, repair_actual, reject_plan, reject_actual')
        ->join($this->master_table->line ,"ah.line_id = ml.line_id","left")
        ->get($this->table_alias);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_data_header_by_id($where = null)
    {
        if ($where != null) {
            foreach ($where as $key => $value) {

                if ($value == null) {
                    $this->db->where($key);
                } else {
                    $this->db->where($key, $value);
                }
            }
        }
        $res = $this->db->select('line_desc, ah.line_id, gsph_plan, gsph_actual, downtime_plan, downtime_actual, idletime_plan, idletime_actual, stroke_plan, stroke_actual, cycle_time_plan, cycle_time_actual, total_part_plan, total_part_actual, good_plan, good_actual, repair_plan, repair_actual, reject_plan, reject_actual')
        ->join($this->master_table->line ,"ah.line_id = ml.line_id","left")
        ->get($this->table_alias);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : [];
    }
}
