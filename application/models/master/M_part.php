<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_part extends BD_Model
{
	public function __construct()
	{
		parent::__construct();
		$this->database = 'db_inv';
		$this->table = 'ms_part_sap';
		$this->table_wip = 'ms_part_wip';
		$this->db = $this->load->database($this->database, TRUE);
	}

	public function upload_part($data = null)
	{
		if ($data == null) {
			return false;
		}

		$this->db->trans_start();

		// $res = $this->db->where(array($this->key  => $data[0]['period']))->get($this->table);
		// if ($res->num_rows()) {
		//     $this->db->delete($this->table, array($this->key  => $data[0]['period']));
		// }


		$this->db->insert_batch($this->table, $data);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			return true;
		}
	}

	public function get_item()
	{
		return $this->db->select('job_number, part_number')->get('ms_part')->result();
	}
	public function get_data_sto()
	{
		return $this->db->select('job_number, part_number')->get('ms_part_sto')->result();
	}

	public function get_data_wip()
	{
        return $this->db->query("SELECT part_number, job_number FROM ms_part_wip
				UNION  
				SELECT part_number, job_number FROM ms_part_welding
				UNION
				SELECT part_number, job_number FROM ms_part_sap
				WHERE is_active = '1'
				GROUP BY part_number
        ")->result();

	}

	public function get_data_blank($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get('ms_blank');
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

	public function insert_blank($data, $check = null)
	{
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
			$this->my_db->insert('ms_blank', $data);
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

	public function update_data_blank($data = null, $key = null, $where = null, $check = null)
	{
		$this->my_db = $this->load->database($this->database, TRUE);
		if ($data == null && $key == null && $where == null) {
			return false;
		} else {
			if ($check != null) {
				if ($this->check_exist($data, $check, $key)) {
					return false;
				}
			}
			$this->my_db->trans_start();
			if ($key != null) {
				$this->my_db->where($this->key, $key);
			}
			if ($where != null) {
				foreach ($where as $k => $v) {
					$this->my_db->where($k, $v);
				}
			}
			$this->my_db->update('ms_blank', $data);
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

	public function upload_bl($data = null)
	{
		if ($data == null) {
			return false;
		}

		$this->db->trans_start();

		// $res = $this->db->where(array($this->key  => $data[0]['period']))->get($this->table);
		// if ($res->num_rows()) {
		//     $this->db->delete($this->table, array($this->key  => $data[0]['period']));
		// }


		$this->db->insert_batch('ms_blank', $data);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			return true;
		}
	}

	public function get_data_stp($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get('ms_pic');
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

	public function get_data_wld($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get('ms_pic_welding');
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

	public function get_data_kanban()
	{
		$this->db->select('ms_part_wip.*, ms_data_kanban.*');
		$this->db->from('ms_part_wip');
		$this->db->join('ms_data_kanban', 'ms_part_wip.part_number = ms_data_kanban.part_number', 'inner');
		$this->db->group_by('ms_part_wip.part_number');

		$query = $this->db->get();
		return $query->result();
	}
}
