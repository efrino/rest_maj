<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_scan_kanban extends BD_Model
{
    function __construct()
    {
        parent::__construct();
        $this->database ='db_inv';
        $this->table ='trn_scan_kanban';
        $this->key ='kanban';
        $this->db = $this->load->database($this->database, TRUE);
    }
}
