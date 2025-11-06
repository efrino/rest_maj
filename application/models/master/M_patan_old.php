<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_patan extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'ms_patan_mdfo';
        $this->table_patan_machine = 'ms_patan_mdfo_machine';
        $this->key = 'period';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function upload_patan($data = null, $data_patan_machine = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();

        $res = $this->db->where(array($this->key  => $data[0]['period']))->get($this->table);
        if ($res->num_rows()) {
            $this->db->delete($this->table, array($this->key  => $data[0]['period']));
        }


        $this->db->insert_batch($this->table, $data);

        //Insert Patan Mesin
        if ($data_patan_machine != null) {
            $res = $this->db->where(array($this->key  => $data[0]['period']))->get($this->table_patan_machine);
            if ($res->num_rows() && $data_patan_machine != null) {
                $this->db->delete($this->table_patan_machine, array($this->key  => $data_patan_machine[0]['period']));
            }
            $this->db->insert_batch($this->table_patan_machine, $data_patan_machine);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            $this->update_display();
            return true;
        }
    }

    public function get_item()
    {
        return $this->db->select('job_number, part_number')->get('ms_part')->result();
    }

    public function move($data = null)
    {
        $pos_old = $data['urut'];
        $pos_new = $data['move'] == 'down' ? $pos_old++ : $pos_old--;
        $pos_tmp = 99;
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $this->db->where(array('id' => $data['id'], 'urut' => $pos_old))->update($this->table, array('urut' => $pos_tmp));
        $this->db->where(array('id' => $data['id'], 'urut' => $pos_new))->update($this->table, array('urut' => $pos_old));
        $this->db->where(array('id' => $data['id'], 'urut' => $pos_tmp))->update($this->table, array('urut' => $pos_new));
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            $this->update_display(false);
            return true;
        }
    }

    public function update_display($socket = true)
    {
        $this->db->trans_start();
        $this->db->query('CALL update_data_display(?,?)', get_current_shift());
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            if ($socket) {
                $client = new Client(new Version2X(config_item('socket_io')));
                $client->initialize();
                try {
                    $client->emit('updateAllEmit', ['app' => 'inventory-dashboard']);
                } catch (ServerConnectionFailureException $e) {
                } catch (\Exception $e) {
                }
                $client->close();
            }
            return true;
        }
    }
}
