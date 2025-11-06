<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_patan_schedule extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'ms_patan_schedule';
        $this->table_patan_machine = 'ms_patan_mdfo_machine';
        $this->key = 'date';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function upload_patan_schedule($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();

        foreach ($data as $item) {
            $check = $this->db->where(array($this->key => $item['date'], 'shift' => $item['shift']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->update($this->table, array(
                    'patan' => $item['patan'], 
                    'is_active' => $item['is_active'],
                    'user_update' => $this->user_data->username,
                    'update_date' => date("Y-m-d H:i:s")
            ), array($this->key => $item['date'], 'shift' => $item['shift']));
            } else {
                $this->db->insert($this->table, $item);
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

    public function get_item()
    {
        return $this->db->select('shift, patan')->where(array($this->key  => date('Ym')))->group_by('date')->get($this->table)->result();
    }

    public function check_data()
    {
        return $this->db->query("SELECT * FROM ms_patan_schedule where shift='".$this->input->post('shift')."' and date='".$this->input->post('date')."'")->num_rows();
    }

}
