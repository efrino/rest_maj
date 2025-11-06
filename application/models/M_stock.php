<?php

class M_stock extends CI_Model
{
    public $table = 'Z_STOCK';
    public $working_table = 'Z_WORKING_DAYS';
    public $key = 'MATNR';
    public $sql, $count;

    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->db_majsf = $this->load->database('db_sap', TRUE);
    }
    public function update_stock($data = null, $zwd = null)
    {
        if ($data == null) {
            return false;
        } else {
            $exist_wd = $this->db_majsf->get_where($this->working_table, ['PERIOD' => date('Ym')])->row();
            $this->db_majsf->trans_start();
            if ($exist_wd) {
                $this->db_majsf->update($this->working_table, ['ZWD' => $zwd, 'UPDATED_AT' => date('Y-m-d H:i:s')]);
            } else {
                $this->db_majsf->insert($this->working_table, ['PERIOD' => date('Ym'), 'ZWD' => $zwd, 'CREATED_AT' => date('Y-m-d H:i:s'), 'UPDATED_AT' => date('Y-m-d H:i:s')]);
            }
            $this->db_majsf->truncate($this->table);
            $this->db_majsf->insert_batch($this->table, $data);
            $this->sql = $this->db_majsf->last_query();
            if ($this->db_majsf->trans_status() === FALSE) {
                $this->db_majsf->trans_rollback();
                return false;
            } else {
                $this->db_majsf->trans_commit();
                return true;
            }
        }
    }
}
