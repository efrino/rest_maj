<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_logistic_dashboard extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'ms_pallet';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function check_data()
    {
        return $this->db->query("SELECT * FROM ms_pallet where id='".$this->input->post('id')."'")->num_rows();
    }

}
