<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_shipping extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
        $this->database = 'db_shipping';
        $this->table = 'adm_p5';
        $this->table_part = 'part_adm_p5';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_label($ORDERDATE = '')
    {
        $params = ['RPT' => 'VIEW_UPLOAD', 'DELDATE' => $ORDERDATE];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }
    

    public function get_label_ckd($ORDERDATE = '')
    {
        $params = ['RPT' => 'VIEW_UPLOAD_CKD', 'ORDERDATE' => $ORDERDATE];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function insert_data($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        $check = $this->db->where(array('job_number' => $data['job_number'], 'part_number' => $data['part_number'], 'barcode' => $data['barcode']))->get($this->table);
        if (!$check->num_rows()) {
            $this->db->insert($this->table, $data);
        } 

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function insert_data_ckd($data = null)
    {
        $this->database = 'db_mkt';
        $this->table = 'ckd_schedule';
        $this->db = $this->load->database($this->database, TRUE);
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('PARTNO' => $data['PARTNO'], 'ORDERNO' => $data['ORDERNO'], 'NOMODULE' => $data['NOMODULE']))->get($this->table);
            if (!$check->num_rows()) {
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

    public function insert_content_list($data = null)
    {
        $this->database = 'db_mkt';
        $this->table = 'content_list';
        $this->db = $this->load->database($this->database, TRUE);
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('PARTNO' => $data['PARTNO'], 'NOMODULE' => $data['NOMODULE'], 'BOXNO' => $data['BOXNO']))->get($this->table);
            if (!$check->num_rows()) {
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
}
