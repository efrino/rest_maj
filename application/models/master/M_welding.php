<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_welding extends CI_Model
{
    public $data = [];
    public $count = 0;
    public $select = null;

    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_weld';
        $this->db = $this->load->database($this->database, TRUE);
        $this->table = (object)[
            'plan'      =>  'master_plan_information',
            'actual'    =>  'master_actual_information',
            'part'      =>  'master_part_number',
        ];
    }

    public function get_data($value = "", $key = "", $where = null, $table)
    {
        switch ($table) {
            case "plan":
                $table = $this->table->plan;
                break;
            case "actual":
                $table = $this->table->actual;
                break;
            case "part":
                $table = $this->table->part;
                break;
            default:
                $table = null;
        }

        if ($this->select) {
            $this->db->select($this->select);
            $this->select = null;
        }
        if ($key != "" && $value != "") {
            $this->db->where($key, $value);
        }

        if ($where != null) {
            foreach ($where as $key => $value) {

                if ($value == null) {
                    $this->db->where($key);
                } else {
                    $this->db->where($key, $value);
                }
            }
        }
        $res = $this->db->get($table);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function insert_data($data = null, $table = null)
    {
        switch ($table) {
            case "plan":
                $table = $this->table->plan;
                break;
            case "act":
                $table = $this->table->actual;
                break;
            case "part":
                $table = $this->table->part;
                break;
            default:
                $table = null;
        }
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();

            $this->db->insert($table, $data);
            $this->sql = $this->db->last_query();
            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                return false;
            } else {
                $this->db->trans_commit();
                return true;
            }
        }
    }

    public function update_data($data = null, $where = null, $table = null)
    {
        switch ($table) {
            case "plan":
                $table = $this->table->plan;
                break;
            case "act":
                $table = $this->table->actual;
                break;
            case "part":
                $table = $this->table->part;
                break;
            default:
                $table = null;
        }
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            if ($where != null) {
                foreach ($where as $k => $v) {
                    $this->db->where($k, $v);
                }
            }

            $this->db->update($table, $data);
            $this->sql = $this->db->last_query();
            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                return false;
            } else {
                $this->db->trans_commit();
                return true;
            }
        }
    }

    public function get_qty_kanban($part_number)
    {
        $this->my_db = $this->load->database('db_inv', TRUE);

        // Cek di tabel ms_data_ifp dulu
        $query = $this->my_db->select('qty_kbn')
            ->where('part_number', $part_number)
            ->limit(1)
            ->get('majsf_inventory.ms_data_ifp');

        $result = $query->row();

        // Kalau nggak ada, cek di ms_data_kanban
        if (!$result) {
            $query = $this->my_db->select('qty_kbn')
                ->where('part_number', $part_number)
                ->limit(1)
                ->get('majsf_inventory.ms_data_kanban');

            $result = $query->row();
        }

        return $result ? $result->qty_kbn : 0;
    }


    public function get_data_ifp()
    {
        $this->my_db = $this->load->database('db_inv', TRUE);

        $query = $this->my_db->select('*')
            ->get('majsf_inventory.ms_data_ifp');
        $result = $query->result_array();
        return $result ? $result : 0;
    }
}
