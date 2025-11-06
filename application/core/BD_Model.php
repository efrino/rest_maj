<?php defined('BASEPATH') or exit('No direct script access allowed');

class BD_Model extends CI_Model
{
	public $data = [];
	public $count = 0;
	public $select = null;

	public function __construct()
	{
        parent::__construct();
        $this->users_table = (object)[
            'users'        => 'majsf_auth.users',
            'groups'       => 'majsf_auth.groups',
            'users_groups' => 'majsf_auth.users_groups',
            'permissions'  => 'majsf_auth.permissions'
        ];

		$this->wip_table = (object)[
            'material' => 'majsf_wip.materials'
        ];

        $this->master_table = (object)[
            'line' => 'majsf_master.ms_line',
            'transaction' => 'majsf_master.ms_transaksi',
            'storage' => 'majsf_master.ms_storage_location',
        ];

        $this->sap_table = (object)[
            'stock' => 'majsf_sap.Z_STOCK',
            'harigami' => 'majsf_sap.Z_HARIGAMI',
            'vendor' => 'majsf_sap.Z_VENDOR'
        ];

        $this->inventory_table = (object)[
            'mutation' => 'majsf_inventory.inventory_stock',
            'transaction_head' => 'majsf_inventory.trn_transaksi_h',
            'transaction_detail' => 'majsf_inventory.trn_transaksi_d'
        ];
    }

	public function set_params($database='majsf_auth',$table='customer',$key='customer_id')
    {
        $this->database =$database;
        $this->table =$table;
        $this->key =$key;
    }

	public function get_running_id($key, $running_id, $where = null)
	{
		$this->my_db = $this->load->database($this->database, TRUE);
		$this->my_db->like($key, $running_id, 'after');
		$this->my_db->order_by('create_date', 'desc');
		$this->my_db->order_by($key, 'desc');
		if ($where != null) {
			foreach ($where as $k => $v) {
				$this->my_db->where($k, $v);
			}
		}

		$res = $this->my_db->get($this->table);
		$this->sql = $this->my_db->last_query();
		if (!$res->num_rows()) {
			return $running_id . "0001";
		} else {
			$data = $res->row();
			$new_id = (int)substr($data->$key, strlen($running_id)) + 1;
			$len = strlen($new_id);
			for ($i = 4; $i > $len; $i--) {
				$new_id = '0' . $new_id;
			}
			return $running_id . $new_id;
		}
	}
	public function check_exist($data = null, $check = [],$id = null)
	{
		if (!count($check)) {
			return false;
		}
		foreach ($check as $key) {
			$this->my_db->where($key, $data[$key]);
		}
		if ($id != null) {
			$this->my_db->where($this->key." !=", $id);
		}

		$dt               = $this->my_db->get($this->table);
		$this->data_exist = $dt->row();
		$this->exist      = $dt->num_rows();

		$this->sql = $this->my_db->last_query();
		if ($this->exist) {
			return true;
		}
		return false;
	}
	public function insert($data, $check = null)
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
	public function insert_batch($data)
	{
		$this->my_db = $this->load->database($this->database, TRUE);
		if ($data == null) {
			return false;
		} else {
			$this->my_db->trans_start();
			$this->my_db->insert_batch($this->table, $data);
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

	public function update_data($data = null, $key = null, $where = null, $check = null)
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
			$this->my_db->update($this->table, $data);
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

	public function get_data($value = "", $key = "", $where = null)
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
				if (stripos($key, ' LIKE') !== false) {
					$column = trim(str_ireplace('LIKE', '', $key));
					$this->my_db->like($column, $value, 'after');
				}	
				elseif ($value == null) {
					$this->my_db->where($key);
				} else {
					$this->my_db->where($key, $value);
				}
			}
		}
		$res = $this->my_db->get($this->table);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

	public function search_data($value = "", $fields = null, $where = null)
	{
		$this->my_db = $this->load->database($this->database, TRUE);

		if ($fields != null && $value != "") {
			$this->my_db->group_start();
			foreach ($fields as $fields) {
				$this->my_db->or_like($fields, $value, 'both');
			}
			$this->my_db->group_end();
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
		$res         = $this->my_db->get($this->table);
		$this->sql   = $this->my_db->last_query();
		$this->count = $res->num_rows();
		$result      = $res->result();
		return ($this->count) ? $result : false;
	}

	public function get_data_row($where = null)
	{
		$this->my_db = $this->load->database($this->database, TRUE);
		if ($where != null) {
			foreach ($where as $key => $value) {
				if ($value == null) {
					$this->my_db->where($key);
				} else {
					$this->my_db->where($key, $value);
				}
			}
		} else {
			$this->count = 0;
			return false;
		}

		$res = $this->my_db->get($this->table);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->row() : false;
	}

	// Update Data dengan nama table dalam parameter
	public function update_record($table, $data = null, $key = null, $where = null, $check = null)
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
			$this->my_db->update($table, $data);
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

	// insert Data dengan nama table dalam parameter
	public function insert_record($table, $data, $check = null)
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
			$this->my_db->insert($table, $data);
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

	// Get Data dengan nama table dalam parameter
	public function get_data_record($table, $value = "", $key = "", $where = null)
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
		$res = $this->my_db->get($table);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}
}
