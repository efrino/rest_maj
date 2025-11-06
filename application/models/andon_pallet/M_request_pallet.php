<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_request_pallet extends CI_Model
{
    private $table = "trn_request_pallet trp";
    private $id = "request_id";

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->db = $this->load->database('db_andon_pallet', TRUE);
    }
    public function get_data_request()
    {
        $this->db->select("trp.*,mpnp.part_number, concat('PALLET ',mp.pallet_type) pallet_type, REPLACE(ml.line_desc, 'PRODUCTION ', '') as line, mp.document_location")
            ->join('majsf_master.ms_line ml', 'trp.line_id = ml.line_id', 'left')
            ->join('majsf_master.ms_part_number_pallet mpnp', 'trp.part_number_pallet_id = mpnp.id', 'left')
            ->join('majsf_master.ms_pallet mp', 'mpnp.pallet_id = mp.pallet_id', 'left')
            ->where('trp.create_date >=', shift_range()->start)
            ->where('trp.create_date <=', shift_range()->end)
            ->order_by("FIELD(status,'R','O','C','V')", null, false)
            ->order_by('_order', 'ASC');
        $res = $this->db->get("trn_request_pallet trp");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_data_pallet($where = null)
    {
        $this->db = $this->load->database('db_master', TRUE);
        $this->db->order_by('is_active', 'DESC')
            ->order_by('create_date', 'DESC');
        if ($where != null) {
            foreach ($where as $key => $value) {
                $this->db->where($key, $value);
            }
        }
        $res = $this->db->get("ms_pallet");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function update_status_pallet($pallet_id)
    {
        $this->db = $this->load->database('db_master', TRUE);
        $res = $this->db->query("UPDATE majsf_master.ms_pallet SET is_active= !is_active WHERE pallet_id = '$pallet_id'");
        $this->sql = $this->db->last_query();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function get_data_part_number_pallet($where = null)
    {
        $this->db = $this->load->database('db_master', TRUE);
        $this->db->select("mpnp.*, mp.pallet_type, mp.document_location")
            ->join('majsf_master.ms_pallet mp', 'mpnp.pallet_id = mp.pallet_id', 'left')
            ->order_by('mpnp.is_active', 'DESC')
            ->order_by('mpnp.create_date', 'DESC');
        if ($where != null) {
            foreach ($where as $key => $value) {
                $this->db->where($key, $value);
            }
        }
        $res = $this->db->get("ms_part_number_pallet mpnp");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function update_status_part_number_pallet($id)
    {
        $this->db = $this->load->database('db_master', TRUE);
        $res = $this->db->query("UPDATE majsf_master.ms_part_number_pallet SET is_active= !is_active WHERE id = '$id'");
        $this->sql = $this->db->last_query();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function get_data_part_number_pallet_active()
    {
        $this->db = $this->load->database('db_master', TRUE);
        $this->db->select("mpnp.*, mp.pallet_type, mp.document_location")
            ->join('majsf_master.ms_pallet mp', 'mpnp.pallet_id = mp.pallet_id', 'left')
            ->where('mpnp.is_active', '1')
            ->order_by('mpnp.is_active', 'DESC')
            ->order_by('mpnp.create_date', 'DESC')
            ->group_by('mpnp.part_number', 'DESC');
        $res = $this->db->get("ms_part_number_pallet mpnp");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function pallet_active_by_part_number($part_number)
    {
        $this->db = $this->load->database('db_master', TRUE);
        $this->db->select("mpnp.id, concat('PALLET ',mp.pallet_type) pallet_type, mp.document_location, mpnp.part_number")
            ->join('majsf_master.ms_pallet mp', 'mpnp.pallet_id = mp.pallet_id', 'left')
            ->where('mpnp.is_active', '1')
            ->where('mpnp.part_number', $part_number)
            ->order_by('mpnp.is_active', 'DESC')
            ->order_by('mpnp.create_date', 'DESC');
        $res = $this->db->get("ms_part_number_pallet mpnp");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function pallet_active_by_id($id)
    {
        $this->db = $this->load->database('db_master', TRUE);
        $this->db->select("mpnp.id, concat('PALLET ',mp.pallet_type) pallet_type, mp.document_location, mpnp.part_number")
            ->join('majsf_master.ms_pallet mp', 'mpnp.pallet_id = mp.pallet_id', 'left')
            ->where('mpnp.is_active', '1')
            ->where('mpnp.id', $id)
            ->order_by('mpnp.is_active', 'DESC')
            ->order_by('mpnp.create_date', 'DESC');
        $res = $this->db->get("ms_part_number_pallet mpnp");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : null;
    }
    public function move_up($id = null)
    {
        if ($id == null || $id == "") {
            return false;
        }
        $this->db->trans_start();

        $this->db->where($this->id, $id);
        $data_1 = $this->db->get($this->table)->row();

        $this->db->where('_order <', $data_1->_order);
        $this->db->where('status', 'R');
        $this->db->order_by('_order', 'desc');
        $data_2 = $this->db->get($this->table)->row();

        $key = $this->id;
        $this->db->set('_order', $data_2->_order);
        $this->db->where($this->id, $data_1->$key);
        $this->db->update($this->table);

        $this->db->set('_order', $data_1->_order);
        $this->db->where($this->id, $data_2->$key);
        $this->db->update($this->table);

        $this->sql = $this->db->last_query();
        if ($this->db->trans_status() === FALSE) {
            return false;
            $this->db->trans_rollback();
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function move_down($id = null)
    {
        if ($id == null || $id == "") {
            return false;
        }
        $this->db->trans_start();

        $this->db->where($this->id, $id);
        $data_1 = $this->db->get($this->table)->row();

        $this->db->where('_order >', $data_1->_order);
        $this->db->where('status', 'R');
        $this->db->order_by('_order', 'asc');
        $data_2 = $this->db->get($this->table)->row();

        $key = $this->id;
        $this->db->set('_order', $data_2->_order);
        $this->db->where($this->id, $data_1->$key);
        $this->db->update($this->table);

        $this->db->set('_order', $data_1->_order);
        $this->db->where($this->id, $data_2->$key);
        $this->db->update($this->table);

        $this->sql = $this->db->last_query();
        if ($this->db->trans_status() === FALSE) {
            return false;
            $this->db->trans_rollback();
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
}
