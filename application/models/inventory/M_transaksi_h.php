<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_transaksi_h extends BD_Model
{
    function __construct()
    {
        parent::__construct();
        $this->database ='db_inv';
        $this->table ='trn_transaksi_h';
        $this->key ='no_transaksi';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function insert_header($data = null, $check = null)
    {
        if ($data == null) {
            return false;
        } else {
            if ($check != null) {
                if ($this->check_exist($data, $check)) {
                    return false;
                }
            }
            $this->db->trans_start();
            $this->db->insert($this->table, $data);
            $this->sql = $this->db->last_query();
            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                return false;
            } else {
                $this->db->trans_commit();
                $key = $this->key;
                $this->id  = $this->get_data_row($data)->$key;
                return true;
            }
        }
    }

    public function checkBeforeVoid($no_transaksi)
    {
        $sql = $this->db->select('*')
        ->from($this->inventory_table->transaction_head . ' AS h')
        ->join($this->master_table->transaction . ' mt', 'mt.kd_transaksi =h.kd_transaksi', 'left')
        ->where('no_transaksi',$no_transaksi)->get();
        $result = $sql->row();
        return $result;
    }
}
