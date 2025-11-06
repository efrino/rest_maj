<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_barcode extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_majsf';
        $this->table = 'item_dn';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function upload_order($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('order_number' => $item['order_number'],'part_number' => $item['part_number']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array($this->key => $item['order_number'], 'part_number' => $item['part_number']))
                    ->set(array(
                        'order_number'  => $item['order_number'],
                        'job_number'  => $item['job_number'],
                        'part_number' => $item['part_number'],
                        'cycle' => $item['cycle'],
                        'kbn' => $item['kbn'],
                        'scan' => 0,
                    ))->update($this->table);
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
}
