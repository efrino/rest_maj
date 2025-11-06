<?php

class M_customer extends Base_Model
{
    function __construct()
    {
        parent::__construct();
        $this->db_majsf = $this->load->database('db_majsf', TRUE);
        $this->db_sap = $this->load->database('db_sap', TRUE);
        $this->db_master = $this->load->database('db_master', TRUE);
        $this->db_wip = $this->load->database('db_wip', TRUE);

        $this->table = 'ms_customer';
    }

    public function from_alias($cs_alias)
    {
        return $this->db_master->select('customer_id AS id, customer_alias AS alias, customer_logo AS logo')->where('customer_alias', $cs_alias)->get($this->table)->row();
    }
}
