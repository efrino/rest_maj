<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_print_kanban extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'log_cek_kanban';
        $this->table_print = 'print_kanban1';
        $this->db = $this->load->database($this->database, TRUE);
        $this->load->model('M_sap');

        $this->kanban = (object)[
            'master' => 'majsf_inventory.ms_data_kanban',
        ];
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
        $query = $this->db->query('SELECT jarak FROM print_barcode ORDER BY jarak DESC');
        $result = $query->row();
        return $result->jarak;
    }

    public function get_data_now($MATNR)
    {
        $params = ['RPT' => 'PRINT_KBN', 'MATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_GET_KBN', $params, [], false);
        $this->db->truncate($this->table);
        $this->db->truncate($this->table_print);
        return $response;
    }

    public function truncate_table()
    {
        $this->db->truncate($this->table_print);
    }

    public function truncate_table_log()
    {
        $this->db->truncate($this->table);
    }

    public function insert_data($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $data['part_number'], 'id_kanban' => $data['id_kanban']))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $data['part_number'], 'id_kanban' => $data['id_kanban']))
                    ->set(array(
                        'range'        => $data['range'],
                        'part_number'  => $data['part_number'],
                        'job_number'   => $data['job_number'],
                        'part_name'    => $data['part_name'],
                        'id_kanban'    => $data['id_kanban'],
                        'qty_kbn'      => $data['qty_kbn'],
                        'qty_pallet'   => $data['qty_pallet'],
                        'type_pallet'  => $data['type_pallet'],
                        'storage'      => $data['storage'],
                        'car'          => $data['car'],
                        'customer'     => $data['customer'],
                        'line'         => $data['line'],
                        'line2'        => $data['line2'],
                        'check_date'   => date("Y-m-d H:i:s")
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $data);
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function get_log($from, $to)
    {
        $this->db->truncate($this->table_print);
        $query = $this->db->query("SELECT * FROM log_cek_kanban as a WHERE a.range BETWEEN $from AND $to");
        $result = $query->result_array();
        return $result;
    }

    public function print_data($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $data['part_number'], 'id_kanban' => $data['id_kanban']))->get($this->table_print);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $data['part_number'], 'id_kanban' => $data['id_kanban']))
                    ->set(array(
                        'range'        => $data['range'],
                        'part_number'  => $data['part_number'],
                        'job_number'   => $data['job_number'],
                        'part_name'    => $data['part_name'],
                        'id_kanban'    => $data['id_kanban'],
                        'qty_kbn'      => $data['qty_kbn'],
                        'qty_pallet'   => $data['qty_pallet'],
                        'type_pallet'  => $data['type_pallet'],
                        'storage'      => $data['storage'],
                        'car'          => $data['car'],
                        'customer'     => $data['customer'],
                        'line'         => $data['line'],
                        'line2'        => $data['line2'],
                    ))->update($this->table_print);
            } else {
                $this->db->insert($this->table_print, $data);
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function get_data_print($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get($this->table_print);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

    public function clear_table()
    {
        $this->db->truncate('print_tag_ok');
    }

    public function get_data_tag($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get('print_tag_ok');
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

    
    public function get_part($part_number)
    {
        $query = $this->db->select('*')
            ->where('part_number', $part_number)
            ->get('ms_data_kanban');
        $result = $query->row();
        return $result ? $result : [];
    }
    public function get_part_wip($part_number)
    {
        $query = $this->db->select('*')
            ->where('part_number', $part_number)
            ->get('ms_part_wip');
        $result = $query->row();
        return $result ? $result : [];
    }

    public function get_last_range($date, $shift)
    {
        $query = $this->db->select('range')
            ->where('shift', $shift)
            ->where('date', $date)
            ->order_by('range', 'DESC')
            ->limit(1)
            ->get('log_kanban_wip');
        $result = $query->row();
        return $result ? $result->range : 0;
    }

    public function empty() {
        $this->db->truncate('temp_kanban_wip');
    }
    public function insert_wip($data, $check = null)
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
			$this->my_db->insert('log_kanban_wip', $data);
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
    public function insert_data_temp($data, $check = null)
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
			$this->my_db->insert('temp_kanban_wip', $data);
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

    public function get_data_wip($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get('temp_kanban_wip');
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

    public function get_master_data()
    {
        $params = ['RPT' => 'SYNC'];
        $response =  $this->M_sap->getFunction('Z_RFC_RSYNC', $params, [], false);
        return $response;
    }

    public function insert_master_data($data = null)
    {
        if ($data == null) {
            return false;
        }
    
        $this->db->trans_start();
    
        foreach ($data as $item) {
            $check = $this->db->where(array('id_kanban' => $data['id_kanban']))->get($this->kanban->master);
    
            if ($check->num_rows()) {
                // Update existing record
                $this->db->where(array('id_kanban' => $data['id_kanban']))
                    ->set(array(
                        'job_number'    => $data['job_number'],
                        'part_name'     => $data['part_name'],
                        'qty_kbn'       => $data['qty_kbn'],
                        'updated_at'    => date("Y-m-d H:i:s")
                    ))
                    ->update($this->kanban->master);
            } else {
                // Insert new record
                $data['created_at'] = date("Y-m-d H:i:s"); // Set created_at only for new records
                $this->db->insert($this->kanban->master, $data);
            }
        }
    
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function update_master_data($data = null)
    {
        if ($data == null) {
            return false;
        }
    
        $this->db->trans_start();
    
        foreach ($data as $item) {
            $check = $this->db->where(array('id_kanban' => $data['id_kanban']))->get($this->kanban->master);
    
            if ($check->num_rows()) {
                // Update existing record
                $this->db->where(array('id_kanban' => $data['id_kanban']))
                    ->set(array(
                        'no_kanban'    => $data['no_kanban'],
                        'updated_at'   => date("Y-m-d H:i:s")
                    ))
                    ->update($this->kanban->master);
            }
        }
    
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    
    public function get_no_kanban($id_kanban)
    {
        $query = $this->db->select('no_kanban, identity')
            ->where('id_kanban', $id_kanban)
            ->order_by('no_kanban', 'DESC')
            ->limit(1)
            ->get($this->kanban->master);
        
        $result = $query->row();
    
        return $result ? (array) $result : 0; // Mengembalikan array jika data ditemukan
    }    

    public function get_master_data_kanban($value = "", $key = "", $where = null)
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
		$res = $this->my_db->get($this->kanban->master);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

    public function get_status_part($MATNR)
    {
        $params = ['RPT' => 'GET_STATUS_PART', 'PMATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }
}
