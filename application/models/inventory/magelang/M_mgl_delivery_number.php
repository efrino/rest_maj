<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_mgl_delivery_number extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'mgl_detail_forecast';
        $this->key =  'period';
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
		$query = $this->my_db->select("*")
        ->where("qty >= 1")
        ->get($this->table);
		$this->sql = $this->my_db->last_query();
		$this->count = $query->num_rows();
		return ($this->count) ? $query->result() : false;
	}
}
