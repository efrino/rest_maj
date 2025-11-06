<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_print_barcode extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'print_barcode';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_item($value = "", $key = "", $where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($this->select) {
            $this->my_db->select($this->select);
            $this->select = null;
        }
        if ($key != "" && $value != "") {
            $this->my_db->where($key, $value);
        }

        if ($where != null) {
            foreach ($where as $key => $value) {

                if ($value == null) {
                    $this->my_db->where($key);
                } else {
                    $this->my_db->where($key, $value);
                }
            }
        }
        $res = $this->my_db->query("SELECT barcode, type, jarak FROM print_barcode ORDER BY jarak ASC");
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function check_data()
    {
        $query = $this->db->query('SELECT jarak FROM print_barcode ORDER BY create_date DESC');
        $result = $query->row();
        return $result->jarak;
    }
}
