<?php if (!defined('BASEPATH')) exit('No direct script allowed');
class M_guest_book extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'guest_book';
        $this->table_guest = 'guest';
        $this->table_cc = 'guest_qcc';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_name($barcode)
    {
        $query = $this->db->select('name')
            ->where('barcode', $barcode)
            ->get($this->table_cc);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->name : false;
    }
    public function get_company($barcode)
    {
        $query = $this->db->select('company')
            ->where('barcode', $barcode)
            ->get($this->table_cc);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->company : false;
    }
    public function cek_data($name)
    {
        $query = $this->db->select('name')
            ->where('name', $name)
            ->get($this->table);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->name : false;
    }

    public function get_nama()
    {
        $query = $this->db->select('name', 'id')
            ->order_by('id', 'desc')
            ->get($this->table);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->name : false;
    }
    public function get_perusahaan()
    {
        $query = $this->db->select('company', 'id')
            ->order_by('id', 'desc')
            ->get($this->table);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->company : false;
    }
    public function get_hadir()
    {
        $query = $this->db->select('COUNT(company) AS hadir')
            ->order_by('id', 'desc')
            ->get($this->table);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->hadir : false;
    }
    public function get_undangan()
    {
        $query = $this->db->select('COUNT(name) AS undangan')
            ->get($this->table_cc);
        $result = $query->row();
        $this->count = $query->num_rows();
		return ($this->count) ? $result->undangan : false;
    }
}
