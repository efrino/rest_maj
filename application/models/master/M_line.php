<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_line extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database ='db_master';
        $this->table ='ms_line';
        $this->key ='line_id';
        $this->db = $this->load->database($this->database, TRUE);
    }    
}
