<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_gsph extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'ms_glc';
        $this->key = 'period';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function upload_patan($data = null, $data_patan_machine = null, $shift = null, $date)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        $res = $this->db->where(array($this->key  => $data[0]['period']))->get($this->table);
        if ($res->num_rows()) {
            $this->db->delete($this->table, array($this->key  => $data[0]['period']));
            // var_dump($this->table, array($this->key  => $data[0]['period']));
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
            $this->update_display(true, $shift, $date);
            return true;
        }
    }

    public function get_item()
    {
        return $this->db->select('job_number, part_number')->get('ms_part')->result();
    }

    public function move($data = null)
    {
        var_dump($data);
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
            $this->update_display(false, null, null);
            return true;
        }
    }

    public function upload_schedule($data = null, $period, $line)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $res = $this->db->where(array($this->key  => $data[0]['period'], 'period' => $period, 'line_id' => $line))->get($this->table);
        if ($res->num_rows()) {
            $this->db->delete($this->table, array($this->key  => $data[0]['period'], 'period' => $period, 'line_id' => $line));
        }


        $this->db->insert_batch($this->table, $data);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function update_display($socket = true, $shift, $date)
    {
        $dateShift = array(
            'date' => $date,
            'shift' => $shift
        );
        $this->db->trans_start();
        $this->db->query('CALL update_data_display(?,?)', $dateShift);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            // if ($socket) {
            //     $client = new Client(new Version2X(config_item('socket_io')));
            //     $client->initialize();
            //     try {
            //         $client->emit('updateAllEmit', ['app' => 'inventory-dashboard']);
            //     } catch (ServerConnectionFailureException $e) {
            //     } catch (\Exception $e) {
            //     }
            //     $client->close();
            // }
            return true;
        }
    }


    public function cek_period($period)
    {
        $query = $this->db->select('period')
            ->where('period', $period)
            ->limit(1)
            ->get($this->table);
        $result = $query->row();
        return $result->period ? $result->period : '';
    }

    public function get_schedule($value = "", $key = "", $where = null)
	{
		$this->my_db = $this->load->database($this->database, TRUE);
		if ($this->select) {
			$this->my_db->select($this->select);
			$this->select = null;
		}
		if ($key != "" && $value != "") {
			$this->my_db->where($key, $value);
		}

		if ($where != null) {
			foreach ($where as $key => $value) {

				if ($value == null) {
					$this->my_db->where($key);
				} else {
					$this->my_db->where($key, $value);
				}
			}
		}
		$res = $this->my_db->get($this->table_schedule);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

    public function update_data_schedule($data = null, $key = null, $where = null, $check = null)
	{
		$this->my_db = $this->load->database($this->database, TRUE);
		if ($data == null && $key == null && $where == null) {
			return false;
		} else {
			if ($check != null) {
				if ($this->check_exist($data, $check, $key)) {
					return false;
				}
			}			
			$this->my_db->trans_start();
			if ($key != null) {
				$this->my_db->where($this->key, $key);
			}
			if ($where != null) {
				foreach ($where as $k => $v) {
					$this->my_db->where($k, $v);
				}
			}
			$this->my_db->update($this->table, $data);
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

    public function insert_data_schedule($data, $check = null)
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
			$this->my_db->insert($this->table, $data);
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

    public function get_urut_data_schedule($period, $line_id, $patan)
	{
		$query = $this->db->select('urut')
            ->where('period', $period)
            ->where('line_id', $line_id)
            ->where('patan', $patan)
            ->limit(1)
            ->order_by('urut', 'DESC')
            ->get($this->table);
            $result = $query->row();
        return $result->urut ? $result->urut : '';
	}

    public function get_last_urut($line, $patan)
    {
        $this->db->select('urut');
        $this->db->where('line_id', $line);
        $this->db->where('patan', $patan);
        $this->db->order_by('urut', 'DESC');
        $this->db->limit(1);

        $query = $this->db->get($this->table);
        $result = $query->row();
        return $result->urut;
    }
}
