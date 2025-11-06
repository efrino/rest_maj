<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_transaksi_d extends BD_Model
{
    function __construct()
    {
        parent::__construct();
        $this->database ='db_inv';
        $this->table ='trn_transaksi_d';
        $this->key ='no_transaksi';
        $this->db = $this->load->database($this->database, TRUE);
    }
}
