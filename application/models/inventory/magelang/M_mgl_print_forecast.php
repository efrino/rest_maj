<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_mgl_print_forecast extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'mgl_detail_forecast';
        $this->table_app = 'app_numbering';
        $this->key =  'delivery_number';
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
        ->where("date_24 >= 1")
        ->get($this->table);
		return $query->row();
	}

    public function check_data()
    {
        return $this->db->query("SELECT * FROM mgl_detail_forecast order by delivery_number DESC")->num_rows();
    }

    public function insert_item() 
    {
        return $this->db->query("INSERT INTO mgl_detail_forecast (delivery_number, part_number, part_name, job_number, qty, driver_name, number_plate, delivery_date)
        SELECT MIN(mh.delivery_number) as delivery_number, mf.part_number, mf.part_name, mf.job_number, mf.date_04, 
        Max(mh.driver_name) as driver_name, 
        Max(mh.number_plate) as number_plate, 
        Max(mh.delivery_date) as delivery_date
        FROM mgl_forecast AS mf
        left JOIN mgl_dn_header AS mh on mf.period = mh.period            
        GROUP BY mf.job_number")->result();
    }
    public function update_item() 
    {
        return $this->db->query("INSERT INTO tmp_mgl_detail_forecast (delivery_number, part_number, part_name, job_number, qty, driver_name, number_plate, delivery_date)
        SELECT MAX(mh.delivery_number), mf.part_number, mf.part_name, mf.job_number, mf.date_4, MAX(mh.driver_name), MAX(mh.number_plate),
        MAX(mh.delivery_date) AS delivery_date 
        FROM mgl_forecast AS mf
        left JOIN mgl_dn_header AS mh on mf.period = mh.period          
        GROUP BY mf.job_number")->result();
    }
}
