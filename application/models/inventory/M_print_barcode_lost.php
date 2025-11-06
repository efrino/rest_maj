<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_print_barcode_lost extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'print_barcode_lost';
        $this->db = $this->load->database($this->database, TRUE);
    }
}
