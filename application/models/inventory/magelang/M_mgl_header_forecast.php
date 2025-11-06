<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_mgl_header_forecast extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'mgl_dn_header';
        $this->table_app = 'app_numbering';
        $this->table_mgl = 'mgl_forecast';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function insert_item($data, $check = null)
    {
        $this->db->set('numbering', 'numbering+1', FALSE)
        ->where('app', 'Subcon')
        ->update($this->table_app);

        $this->db->set('numbering', 'numbering+1', FALSE)
        ->update($this->table_mgl);

        $this->my_db = $this->load->database($this->database, TRUE);
		if ($data == null) {
			return false;
		} else {
			if ($check != null) {
				if ($this->check_exist($data, $check)) {
					return false;
				}
			}
			$this->my_db->trans_start();
			$this->my_db->insert($this->table, $data);
			$this->sql = $this->my_db->last_query();
			if ($this->my_db->trans_status() === FALSE) {
				$this->my_db->trans_rollback();
				return false;
			} else {
				$this->my_db->trans_commit();
				return true;
			}
		}
    }

    public function get_numbering()
    {
        return $this->db->select('numbering')->where('app', 'Subcon')->get($this->table_app)->result();
    }

}
