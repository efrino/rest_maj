<?php if (!defined('BASEPATH')) exit('No direct script allowed');
use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;
class M_achievement_machine extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'display_achievement_machine';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_display($where = null, $process = 1, $is_dislpay = true)
    {
        if ($where != null) {
            foreach ($where as $key => $value) {
                if ($value == null) {
                    $this->db->where($key);
                } else {
                    $this->db->where($key, $value);
                }
            }
        }
        $this->db->select($is_dislpay?'urut,date,shift,line_id,patan,machine,process,lotsize,job_number,part_number,job_number_actual,part_number_actual, qty_actual':"*");
        $res = $this->db->get($this->table, 1, $process);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : [];
    }
    public function update_qty($where)
    {
        $this->db->trans_off();
        $this->db->trans_start(TRUE);
        $this->db->query('CALL update_qty_achievement_machine(?,?,?,?,?)', $where);
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            $client = new Client(new Version2X(config_item('socket_io')));
            $client->initialize();
            try {
                $where['app'] = 'inventory-dashboard';
                $client->emit('machineDataEmit', $where);
            } catch (ServerConnectionFailureException $e) {
            } catch (\Exception $e) {
            }
            $client->close();
            return true;
        }
    }
    public function update_dandori($where)
    {
        $this->db->trans_off();
        $this->db->trans_start(TRUE);
        $res = $this->db->query('CALL update_dandori(?,?,?,?,?)', $where);
        $this->sql = $this->db->last_query();
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return [];
        } else {
            $this->db->trans_commit();
            $this->count = $res->num_rows();
            return ($this->count) ? $res->row() : [];
        }
    }
    public function delete($where = null)
    {
        $this->db->trans_off();
        $this->db->trans_start(TRUE);
        if ($where != null) {
            foreach ($where as $key => $value) {
                if ($value == null) {
                    $this->db->where($key);
                } else {
                    $this->db->where($key, $value);
                }
            }
        }
        $this->db->delete("display_achievement_machine");
        $this->sql = $this->db->last_query();
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function update_gangguan($where)
    {
        $this->db->trans_off();
        $this->db->trans_start(TRUE);
        $this->db->query('CALL update_gangguan(?,?,?,?,?,?)', $where);
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function update_machine_achievement($where)
    {
        $this->db->trans_off();
        $this->db->trans_start(TRUE);
        $res = $this->db->query('CALL update_machine_achievement(?,?,?,?,?,?)', $where);
        $this->sql = $this->db->last_query();
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return [];
        } else {
            $this->db->trans_commit();
            $this->count = $res->num_rows();
            $client = new Client(new Version2X(config_item('socket_io')));
            $client->initialize();
            try {
                $where['app'] = 'inventory-dashboard';
                $client->emit('machineDataEmit', $where);
            } catch (ServerConnectionFailureException $e) {
            } catch (\Exception $e) {
            }
            $client->close();
            return ($this->count) ? $res->row() : [];
        }
    }
    public function summary($start, $end = null, $shift = null, $machine = null)
    {
        $end = $end ? $end : $start;
        $res = $this->db->query("SELECT dam.*
        ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dandori_end IS NULL,NOW(),dandori_end), dandori_start))/60,0) AS dandori
        ,ROUND(TIME_TO_SEC(TIMEDIFF(if(tpt_end IS NULL,NOW(),tpt_end), tpt_start))/60,0) AS tpt
        ,ROUND(g_sarana/60,0) as g_sarana, ROUND(g_bahan/60,0) as g_bahan, ROUND(g_dies/60,0) as g_dies, ROUND(g_mesin/60,0) as g_mesin  
        FROM display_achievement_machine AS dam
        LEFT JOIN (
            SELECT *
            , SUM(if(TYPE='SARANA',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_sarana
            , SUM(if(TYPE='BAHAN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_bahan
            , SUM(if(TYPE='DIES',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_dies
            , SUM(if(TYPE='MESIN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_mesin
            FROM display_achievement_machine_gangguan AS damg WHERE damg.date >= '" . $start . "' AND damg.date <= '" . $end . "' " . ($shift ? "AND damg.shift='$shift' " : "") . ($machine ? "AND damg.machine='$machine' " : "") . "
            GROUP BY damg.shift, damg.line_id, damg.urut, damg.machine_position, damg.machine
        ) AS damg ON 
        dam.shift =damg.shift AND dam.line_id =damg.line_id AND dam.urut = damg.urut AND dam.machine_position = damg.machine_position AND dam.machine=damg.machine
        WHERE dam.date >= '" . $start . "' AND dam.date <= '" . $end . "' " . ($shift ? "AND dam.shift='$shift' " : "") . ($machine ? "AND dam.machine='$machine' " : "") . "
        ORDER BY dam.shift,dam.line_id,dam.urut,dam.machine_position ASC");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function summary_last($start, $end = null, $shift = null, $machine = null)
    {
        $end = $end ? $end : $start;
        $res = $this->db->query("SELECT * from display_achievement_machine_raspi
        WHERE date = '$start'
        ORDER BY id DESC Limit 2");
        return $res->result_array();
    }

    public function summary_running_text($start, $end, $shift)
    {
        $res = $this->db->query("SELECT dam.*
        ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dandori_end IS NULL,NOW(),dandori_end), dandori_start))/60,0) AS dandori
        ,ROUND(TIME_TO_SEC(TIMEDIFF(if(tpt_end IS NULL,NOW(),tpt_end), tpt_start))/60,0) AS tpt
        ,ROUND(g_sarana/60,0) as g_sarana, ROUND(g_bahan/60,0) as g_bahan, ROUND(g_dies/60,0) as g_dies, ROUND(g_mesin/60,0) as g_mesin  
        FROM display_achievement_machine AS dam
        LEFT JOIN (
            SELECT *
            , SUM(if(TYPE='SARANA',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_sarana
            , SUM(if(TYPE='BAHAN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_bahan
            , SUM(if(TYPE='DIES',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_dies
            , SUM(if(TYPE='MESIN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_mesin
            FROM display_achievement_machine_gangguan AS damg WHERE damg.date >= '$start' AND damg.date <= '$end' AND damg.shift = '$shift' 
            GROUP BY damg.shift, damg.line_id, damg.urut, damg.machine_position, damg.machine
        ) AS damg ON 
        dam.shift =damg.shift AND dam.line_id =damg.line_id AND dam.urut = damg.urut AND dam.machine_position = damg.machine_position AND dam.machine=damg.machine
        WHERE dam.date >= '$start' AND dam.date <= '$end' AND dam.shift = '$shift' AND is_finish = '0'
        GROUP BY dam.machine
        ORDER BY dam.machine ASC");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
}
