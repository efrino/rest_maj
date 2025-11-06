<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_welding_schedule extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_weld';
        $this->inv_database = 'db_inv';
        $this->table = 'welding_schedule';
        $this->key = 'period';
        $this->db = $this->load->database($this->database, TRUE);
        $this->dbinv = $this->load->database($this->inv_database, TRUE);
    }

    public function getNextUniqId($name)
    {
        $today = date('Y-m-d');

        $query = $this->dbinv->get_where('buffer', ['name' => $name]);
        $row = $query->row();

        if ($row) {
            if ($row->date == $today) {
                $newUniqid = $row->uniqid + 1;
            } else {
                $newUniqid = 1;
            }

            $this->dbinv->where('name', $name);
            $this->dbinv->update('buffer', [
                'uniqid' => $newUniqid,
                'date' => $today
            ]);

        } else {
            $newUniqid = 1;
            $this->dbinv->insert('buffer', [
                'name' => $name,
                'uniqid' => $newUniqid,
                'date' => $today
            ]);
        }

        return $newUniqid;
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
            return true;
        }
    }

    public function get_urut_data_schedule($line_id, $patan, $date)
    {
        $query = $this->db->select('urut')
            ->where('line_id', $line_id)
            ->where('patan', $patan)
            ->where('date', $date)
            ->limit(1)
            ->order_by('urut', 'DESC')
            ->get($this->table);
        $result = $query->row();
        return $result? $result->urut : 0;
    }

    public function upload_schedule($data = null, $shift, $date, $current)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $res = $this->db->where(array($this->key  => $data[0]['period'], 'date' => $date, 'shift' => $shift))->get($this->table);
        if ($res->num_rows()) {
            $this->db->delete($this->table, array($this->key  => $data[0]['period'], 'date' => $date, 'shift' => $shift));
        }

        $this->db->insert_batch($this->table, $data);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            if ($current['date'] == $date && $current['shift'] == $shift) {
                $this->update_schedule(true, $shift, $date);
            }
            return true;
        }
    }

    public function update_schedule($socket = true, $shift, $date)
    {
        $dateShift = array(
            'date' => $date,
            'shift' => $shift
        );
        $this->db->trans_start();
        $this->db->query('CALL update_schedule_welding(?,?)', $dateShift);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            if ($socket) {
                $client = new Client(new Version2X(config_item('socket_io')));
                $client->initialize();
                try {
                    $client->emit('updateAllEmit', ['app' => 'inventory-dashboard-sjafsj']);
                } catch (ServerConnectionFailureException $e) {
                } catch (\Exception $e) {
                }
                $client->close();
            }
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
        return !$result ? '' : $result->period;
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
        $res = $this->my_db->get($this->table);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function cek_data($shift, $date)
    {
        $query = $this->db->select('count(qty_actual) as qty')
            ->where('shift', $shift)
            ->where('date', $date)
            ->where('qty_actual > 1')
            ->get($this->table_achievement);
        $result = $query->row();
        return !$result ? '' : $result->qty;
    }
    public function cek_user()
    {
        $query = $this->db->select('user_open, date, shift')
            ->where_not_in('user_open', 'Close')
            ->get($this->table_achievement);
        $result = $query->row();
        return !$result ? '' : $result->user_open . 'Tanggal ' . $result->date . ' Shift ' . $result->shift;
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

    public function insert_data_tag_ok($data = null)
    {
        if ($data == null || !is_array($data) || empty($data)) {
            return false;
        }

        $this->db->trans_start();

        // Hapus semua data dengan date & shift yang sama (cuma sekali)
        static $deleted = [];
        $key = $data['date'] . '-' . $data['shift'] . '-' . $data['line_id'];

        if (!isset($deleted[$key])) {
            $this->db->where([
                'date' => $data['date'],
                'shift' => $data['shift'],
                'line_id' => $data['line_id']
            ])->delete('welding_production_tag_ok');

            $deleted[$key] = true; // Tandai kalau sudah dihapus
        }

        // Insert data baru
        $this->db->insert('welding_production_tag_ok', $data);

        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function get_tag_ok($where = [], $limit = 0)
    {
        $this->db = $this->load->database($this->database, TRUE);
    
        $this->db->select("*
        ");
    
        $this->db->join('majsf_inventory.ms_data_kanban', 'ms_data_kanban.part_number = welding_production_tag_ok.part_number', 'LEFT');
        $this->db->join('majsf_inventory.ms_data_ifp', 'ms_data_ifp.part_number = welding_production_tag_ok.part_number', 'INNER');
    
        // Menambahkan kondisi where jika ada
        if (!empty($where) && is_array($where)) {
            $this->db->where($where);
        }

        if ($limit != 0) {
            $this->db->limit($limit);
        }
    
        $this->db->order_by('id_tag_ok', 'DESC');
        $this->db->group_by('id_tag_ok');
    
        $query = $this->db->get('welding_production_tag_ok');
    
        return ($query->num_rows() > 0) ? $query->result() : [];
    }

    public function get_last_range($date, $shift)
    {
        $query = $this->db->select('id_tag_ok')
            ->where('shift', $shift)
            ->where('date', $date)
            ->order_by('id_tag_ok', 'DESC')
            ->limit(1)
            ->get('welding_production_tag_ok');
        $result = $query->row();
        return $result ? $result->id_tag_ok : 0;
    }

    public function get_line_list()
	{
        try {
            //code...
            $query = $this->db->query("SELECT 
            CASE
                WHEN line_id LIKE 'WSS MITSUBISHI%' THEN 'WSS MITSUBISHI'
                WHEN line_id LIKE 'S/A ADM - CO2 ROBOT%' THEN 'S/A ADM - CO2 ROBOT'
                WHEN line_id LIKE 'S/A ADM - ROBOT%' THEN 'S/A ADM - ROBOT'
                WHEN line_id LIKE 'S/A ADM - MANUAL' THEN 'S/A ADM - MANUAL'
                WHEN line_id LIKE 'S/A HMMI' THEN 'S/A HMMI'
                WHEN line_id LIKE 'WSS ADM%' THEN line_id  -- tampilkan apa adanya
                ELSE line_id  -- default: tampilkan nama aslinya
            END AS line
            FROM welding_achievement
            WHERE line_id != 'WSS ADM' AND line_id != 'WSS ADM -' AND line_id != 'WSS ADM-A'
            GROUP BY line");
            // $query = $this->db->select('TRIM(SUBSTRING_INDEX(line_id, "-", 1)) AS line',false)->group_by('line')->get('welding_achievement');
            $result = $query->result();
            return $result ? $result : 0;
        } catch (\Throwable $th) {
            var_dump($th);
        }
	}

}
