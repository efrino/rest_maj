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
        $this->table = 'ms_patan_mdfo_new';
        $this->table_schedule = 'ms_patan_mdfo_schedule';
        $this->table_achievement = 'display_achievement_new';
        $this->table_patan_machine = 'ms_patan_mdfo_machine';
        $this->key = 'period';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function getNextUniqId($name)
    {
        $today = date('Y-m-d');

        $query = $this->db->get_where('buffer', ['name' => $name]);
        $row = $query->row();

        if ($row) {
            if ($row->date == $today) {
                $newUniqid = $row->uniqid + 1;
            } else {
                $newUniqid = 1;
            }

            $this->db->where('name', $name);
            $this->db->update('buffer', [
                'uniqid' => $newUniqid,
                'date' => $today
            ]);

        } else {
            $newUniqid = 1;
            $this->db->insert('buffer', [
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
            // $this->update_display(true, $shift, $date);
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
            $this->update_display(false, null, null);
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

    public function upload_schedule($data = null, $shift, $date, $current)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $res = $this->db->where(array($this->key  => $data[0]['period'], 'date' => $date, 'shift' => $shift))->get($this->table_schedule);
        if ($res->num_rows()) {
            $this->db->delete($this->table_schedule, array($this->key  => $data[0]['period'], 'date' => $date, 'shift' => $shift));
        }

        $this->db->insert_batch($this->table_schedule, $data);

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
        $this->my_db->order_by('urut', 'ASC');
        $res = $this->my_db->get($this->table_schedule);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_tag_ok($where = [], $limit = 0)
    {
        $this->db = $this->load->database($this->database, TRUE);

        $this->db->select("*
        ");

        $this->db->join('majsf_inventory.ms_data_kanban', 'ms_data_kanban.part_number = ms_patan_tag_ok.part_number', 'INNER');
        $this->db->join('majsf_inventory.ms_data_ifp', 'ms_data_ifp.part_number = ms_patan_tag_ok.part_number', 'INNER');

        // Menambahkan kondisi where jika ada
        if (!empty($where) && is_array($where)) {
            $this->db->where($where);
        }

        if ($limit != 0) {
            $this->db->limit($limit);
        }

        $this->db->order_by('id_tag_ok', 'DESC');
        $this->db->group_by('id_tag_ok');

        $query = $this->db->get('ms_patan_tag_ok');

        return ($query->num_rows() > 0) ? $query->result() : [];
    }

    public function get_qty_kbn($part_number)
    {
        $query = $this->db->select('qty_kbn')
            ->where('part_number', $part_number)
            ->limit(1)
            ->get('ms_data_kanban');
        $result = $query->row();
        return $result ? $result->qty_kbn : 0;
    }

    public function cek_data($shift, $date)
    {
        $query = $this->db->select('count(act_rh) as qty')
            ->where('shift', $shift)
            ->where('date', $date)
            ->where('act_rh > 1')
            ->get($this->table_achievement);
        $result = $query->row();
        return !$result ? '' : $result->qty;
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
            $this->my_db->update($this->table_schedule, $data);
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
            $this->my_db->insert($this->table_schedule, $data);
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

    public function get_urut_data_schedule($period, $line_id, $patan, $date)
    {
        $query = $this->db->select('urut')
            ->where('period', $period)
            ->where('line_id', $line_id)
            ->where('patan', $patan)
            ->where('date', $date)
            ->limit(1)
            ->order_by('urut', 'DESC')
            ->get($this->table_schedule);
        $result = $query->row();
        return $result->urut ? $result->urut : '';
    }

    public function refresh_all_client()
    {
        $client = new Client(new Version2X(config_item('socket_io')));
        $client->initialize();
        try {
            $client->emit('updateAllEmit', ['app' => 'inventory-dashboard']);
        } catch (ServerConnectionFailureException $e) {
        } catch (\Exception $e) {
        }
        $client->close();
    }

    public function cek_user()
    {
        $query = $this->db->select('user_open, date, shift')
            ->where_not_in('user_open', 'Close')
            ->get($this->table_achievement);
        $result = $query->row();
        return !$result ? '' : $result->user_open . 'Tanggal ' . $result->date . ' Shift ' . $result->shift;
    }

    public function update_schedule($socket = true, $shift, $date)
    {
        $dateShift = array(
            'date' => $date,
            'shift' => $shift
        );
        $this->db->trans_start();
        $this->db->query('CALL update_schedule_now(?,?)', $dateShift);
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

    public function data_irm_sap($part_number, $lot_size)
    {
        $this->load->model('M_sap');

        $params = ['RPT' => 'LKH', 'ACTION' => 'CEK_BOM', 'PMATNR' => $part_number, 'EMENG' => (int)$lot_size];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false, false);

        return $response;
    }

    public function data_stock_irm_sap($MATNR)
    {
        $this->database = 'db_sap';
        $this->my_db = $this->load->database($this->database, TRUE);

        $query = $this->my_db->select('ROUND((
                    SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 +
                    SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200
                ) / BQ) AS LABST')
            ->where('MATNR', $MATNR)
            ->get('Z_HARIGAMI_RUNDOWN_2');
        $result = $query->row();
        return $result->LABST ? $result->LABST : '';
    }

    public function insert_log_rm($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();

        $check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'shift' => $data['shift']))->get('material_stock_shortage');

        if ($check->num_rows() == 0) {
            $this->db->insert('material_stock_shortage', $data);
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return false;
        } else {
            return true;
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
        $key = $data['date'] . '-' . $data['shift'];

        if (!isset($deleted[$key])) {
            $this->db->where([
                'date' => $data['date'],
                'shift' => $data['shift']
            ])->delete('ms_patan_tag_ok');

            $deleted[$key] = true; // Tandai kalau sudah dihapus
        }

        // Insert data baru
        $this->db->insert('ms_patan_tag_ok', $data);

        $this->db->trans_complete();

        return $this->db->trans_status();
    }

}
