<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_achievement_old extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'display_achievement';
        $this->db = $this->load->database($this->database, TRUE);
        $this->master_table = (object)[
            'patan_schedule' => 'majsf_inventory.ms_patan_schedule as mps',
            'patan_mdfo' => 'majsf_inventory.ms_patan_mdfo as mpm',
        ];
        $this->inventory = (object)[
            'achievement' => 'majsf_inventory.display_achievement as da',
            'achievement_machine' => 'majsf_inventory.display_achievement_machine as dam',
        ];
    }
    public function get_display($where=null)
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
        $this->db->where('da.is_active','1');
        $res = $this->db->select('GROUP_CONCAT(machine SEPARATOR " ") machine, GROUP_CONCAT(process SEPARATOR " ") process,da.*')
        ->join($this->inventory->achievement_machine, 'da.DATE =dam.DATE AND da.line_id =dam.line_id AND da.shift=dam.shift AND da.urut=dam.urut', 'left')
        ->group_by('da.DATE,da.shift,da.line_id,da.urut')
        ->get($this->inventory->achievement);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];

    }    
    public function get_display_with_machine($start,$shift,$line =null)
    {
        $where_line = $line?" AND da.line_id =  '".$line."'":"";
        $res = $this->db->query("			
                SELECT da.*,machine_list as machine,process_list as process,dam.qty_actual qty_actual_machine, dandori_machine, tpt_machine
                FROM display_achievement AS da
                LEFT JOIN (
                    SELECT dam.*
                    ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.dandori_end IS NULL,NOW(),dam.dandori_end), dam.dandori_start))/60,0) AS dandori_machine
                    ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.tpt_end IS NULL,NOW(),dam.tpt_end), dam.tpt_start))/60,0) AS tpt_machine
                    ,ROUND(g_sarana/60,0) as g_sarana, ROUND(g_bahan/60,0) as g_bahan, ROUND(g_dies/60,0) as g_dies, ROUND(g_mesin/60,0) as g_mesin
                    ,machine_list,process_list
                    FROM display_achievement_machine AS dam
                    RIGHT JOIN (
                        SELECT *, MAX(machine_position) end_machine, GROUP_CONCAT(machine SEPARATOR ' ') machine_list, GROUP_CONCAT(process SEPARATOR ' ') process_list
                        FROM display_achievement_machine
                            WHERE date = '".$start."' AND shift =  '".$shift."'
                            GROUP BY date,shift,line_id,urut
                    ) AS mx ON dam.shift =mx.shift AND dam.line_id =mx.line_id AND dam.urut = mx.urut AND dam.machine_position = mx.end_machine
                    LEFT JOIN (
                        SELECT *
                        , SUM(if(TYPE='SARANA',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_sarana
                        , SUM(if(TYPE='BAHAN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_bahan
                        , SUM(if(TYPE='DIES',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_dies
                        , SUM(if(TYPE='MESIN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_mesin
                        FROM display_achievement_machine_gangguan AS damg WHERE damg.date = '".$start."' AND damg.shift =  '".$shift."'
                        GROUP BY damg.date,damg.shift, damg.line_id, damg.urut, damg.machine_position, damg.machine
                    ) AS damg ON 
                    dam.shift =damg.shift AND dam.line_id =damg.line_id AND dam.urut = damg.urut AND dam.machine_position = damg.machine_position AND dam.machine=damg.machine
                    WHERE dam.date = '".$start."' AND dam.shift =  '".$shift."'
                    ORDER BY dam.date,dam.shift,dam.line_id,dam.urut,dam.machine_position ASC			
                )AS dam ON da.DATE =dam.DATE AND da.line_id =dam.line_id AND da.shift=dam.shift AND da.urut=dam.urut
                WHERE da.date = '".$start."' AND da.shift =  '".$shift."' $where_line
                GROUP BY da.DATE,da.shift,da.line_id,da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];

    }
    public function get_schedule($where = null)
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
        $res = $this->db->select('patan, shift, date')->get($this->master_table->patan_schedule);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : [];
    }
    
    public function get_data_patan($where = null)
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
        $res = $this->db->select('mps.date, mps.shift, mpm.line_id, mpm.patan, urut, job_number, part_number, tpt, lotsize, gsph, mpm.status_plan, cycletime')
        ->join($this->master_table->patan_mdfo ,"mps.patan = mpm.patan AND DATE_FORMAT(mps.date, '%Y%m') = mpm.period", "left")
        ->get($this->master_table->patan_schedule);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_item($value = "", $key = "", $where = null)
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
		$res = $this->my_db->select("da.*,dam.qty_actual qty_actual_machine
        ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.dandori_end IS NULL,NOW(),dam.dandori_end), dam.dandori_start))/60,0) AS dandori_machine
        ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.tpt_end IS NULL,NOW(),dam.tpt_end), dam.tpt_start))/60,0) AS tpt_machine")
        ->join($this->inventory->achievement_machine, "AS dam ON da.DATE =dam.DATE AND da.line_id =dam.line_id AND da.shift=dam.shift AND da.urut=dam.urut", "left")
        ->get($this->inventory->achievement);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}
    public function get_summary($start =null,$end=null)
    {   
        if ($start ==null||$end==null) {
            return [];
        }
        $res = $this->db->query('CALL achievement_summary(?,?)', array($start,$end));
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_note()
    {
        return $this->db->select('keterangan')->get('note')->result();
    }
}
