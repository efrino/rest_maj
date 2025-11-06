<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_part extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'ms_part_new';
        $this->table_patan_machine = 'ms_patan_mdfo_machine';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function upload_patan($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $item['part_number']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item['part_number']))
                    ->set(array(
                        'part_number' => $item['part_number'],
                        'job_number'  => $item['job_number'],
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

    public function get_item()
    {
        return $this->db->select('job_number, part_number')->get('ms_part')->result();
    }
}
