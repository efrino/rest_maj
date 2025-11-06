<?php if (!defined('BASEPATH')) exit('No direct script allowed');
class M_kanban extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'print_kanban';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_data_print($where, $print)
    {
        $this->db->select('*');
        $this->db->like('create_date', $where);
        $this->db->where('number_print', $print);
        $res = $this->db->get($this->table);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function insert_tag($data, $check = null)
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
			$this->my_db->insert('print_tag_ok', $data);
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

    public function insert_log($data)
    {
        if (empty($data)) {
            return false;
        }

        $this->db->trans_start();

        // Cek apakah data sudah ada di database
        $check = $this->db->where([
            'id_kanban' => $data['id_kanban'],
            'date'     => $data['date'],
            'shift'     => $data['shift'],
        ])->get('log_print_tag_ok')->row();
        if (!$check) {
            $this->db->insert('log_print_tag_ok', $data);
        }

        $this->db->trans_complete();

        return $this->db->trans_status(); // True jika sukses, False jika gagal
    }

    public function insert_log_tag_ok($data, $check = null)
	{
        if ($data == null) {
            return false;
        }
        
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('job_number' => $data['job_number'], 'part_number' => $data['part_number'], 'id_label' => $data['id_label']))->get('log_print_tag_ok');
            if ($check->num_rows()) {
                $this->db->where(array('job_number' => $data['job_number'], 'part_number' => $data['part_number'], 'id_label' => $data['id_label']))
                    ->set(array(
                        'range'        => $data['range'],
                        'qty'        => $data['qty'],
                        'update_date'        => date("Y-m-d H:i:s")
                    ))->update('log_print_tag_ok');
            } else {
                $this->db->insert('log_print_tag_ok', $data);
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
}
