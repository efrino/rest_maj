<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_master_transaksi extends BD_Model
{
    function __construct()
    {
        parent::__construct();
        $this->database ='db_master';
        $this->table ='ms_transaksi';
        $this->key ='kd_transaksi';
        $this->db = $this->load->database($this->database, TRUE);
    }

}
