<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_countdown extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'job_schedule_countdown';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_job_data($status)
    {
        $this->db->select('*')
        ->join('majsf_auth.users user', 'user.id = main.user_id')
        ->join('majsf_auth.groups_sto as sto', 'sto.sto_group_id = user.group_sto_id', 'left');

        if ($status !== 'all') {
            $this->db->where('is_finished', 'N');
            $this->db->limit(5);
        }
        
        $this->db->order_by('main.due_date');
    $res = $this->db->get($this->table.' as main');
    $this->sql = $this->db->last_query();
    $this->count = $res->num_rows();
    return ($this->count) ? $res->result_array() : [];
    }

    public function check_data($where)
    {
        foreach ($where as $k => $v) {
            $this->db->where($k, $v);
        }
        $query = $this->db->get($this->table);

        return $query->num_rows();
    }
}
