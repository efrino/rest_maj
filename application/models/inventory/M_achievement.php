<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_achievement extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'display_achievement_new';
        $this->table_machine = 'display_achievement_machine';
        $this->table_sap = 'display_achievement_sap';
        $this->table_log = 'log_print_kanban';
        $this->db = $this->load->database($this->database, TRUE);
        $this->master_table = (object)[
            'patan_schedule' => 'majsf_inventory.ms_patan_schedule as mps',
            'patan_mdfo' => 'majsf_inventory.ms_patan_mdfo_new as mpm',
            'patan_mdfo_schedule' => 'majsf_inventory.ms_patan_mdfo_schedule as mpms',
            'ms_part_sap' => 'majsf_inventory.ms_part_sap'
        ];
        $this->inventory = (object)[
            'achievement' => 'majsf_inventory.display_achievement_new as da',
            'achievement_machine' => 'majsf_inventory.display_achievement_machine as dam',
        ];
    }
    public function get_display($where = null)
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
        $this->db->where('da.is_active', '1');
        $res = $this->db->select('GROUP_CONCAT(machine SEPARATOR " ") machine, GROUP_CONCAT(process SEPARATOR " ") process,da.*')
            ->join($this->inventory->achievement_machine, 'da.DATE =dam.DATE AND da.line_id =dam.line_id AND da.shift=dam.shift AND da.urut=dam.urut', 'left')
            ->group_by('da.DATE,da.shift,da.line_id,da.urut')
            ->get($this->inventory->achievement);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    
    public function get_display_with_machine($start, $shift, $line = null)
    {
        $where_line = $line ? " AND da.line_id =  '" . $line . "'" : "";

        $res = $this->db->query("			
        SELECT da.*, pvr.job_number as job_rh, pvl.job_number as job_lh, machine_list as machine,process_list as process,dam.qty_actual qty_actual_machine, dandori_machine, tpt_machine, dam.last_status, dam.tpt_start, dam.tpt_end, msn.jumlah_mesin,
        kbn_rh.ztotkbn_rh, 
        kbn_rh.ztotqty_rh, 
        kbn_rh.zkbnfull_rh, 
        kbn_rh.zkbnwait_rh, 
        kbn_lh.ztotkbn_lh,
        kbn_lh.ztotqty_lh, kbn_rh.status zstatus, kbn_rh.qty_kanban zbehmg_rh, kbn_lh.qty_kanban zbehmg_lh, plt.qty_pallet, plt.type_pallet
        FROM display_achievement_new AS da
        LEFT JOIN (
            SELECT dam.*
            ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.dandori_end IS NULL,NOW(),dam.dandori_end), dam.dandori_start))/60,0) AS dandori_machine
            ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.tpt_end IS NULL,NOW(),max_tpt), dam.tpt_start))/60,0) AS tpt_machine
            ,ROUND(g_sarana/60,0) as g_sarana, ROUND(g_bahan/60,0) as g_bahan, ROUND(g_dies/60,0) as g_dies, ROUND(g_mesin/60,0) as g_mesin
            ,machine_list,process_list
            FROM display_achievement_machine AS dam
            RIGHT JOIN (
                SELECT *, MIN(machine_position) end_machine, GROUP_CONCAT(machine SEPARATOR ' ') machine_list, GROUP_CONCAT(process SEPARATOR ' ') process_list, MAX(tpt_end) AS max_tpt
                FROM display_achievement_machine
                    WHERE date = '" . $start . "' AND shift =  '" . $shift . "'
                    GROUP BY date,shift,line_id,urut
            ) AS mx ON dam.shift =mx.shift AND dam.line_id =mx.line_id AND dam.urut = mx.urut
            LEFT JOIN (
                SELECT *
                , SUM(if(TYPE='SARANA',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_sarana
                , SUM(if(TYPE='BAHAN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_bahan
                , SUM(if(TYPE='DIES',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_dies
                , SUM(if(TYPE='MESIN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_mesin
                FROM display_achievement_machine_gangguan AS damg WHERE damg.date = '" . $start . "' AND damg.shift =  '" . $shift . "'
                GROUP BY damg.date,damg.shift, damg.line_id, damg.urut, damg.machine_position, damg.machine
            ) AS damg ON 
            dam.shift =damg.shift AND dam.line_id =damg.line_id AND dam.urut = damg.urut AND dam.machine_position = damg.machine_position AND dam.machine=damg.machine
            WHERE dam.date = '" . $start . "' AND dam.shift =  '" . $shift . "'
            ORDER BY dam.date,dam.shift,dam.line_id,dam.urut,dam.machine_position ASC			
        )AS dam ON da.DATE =dam.DATE AND da.line_id =dam.line_id AND da.shift=dam.shift AND da.urut=dam.urut
        LEFT JOIN ms_active_mesin_press msn ON da.date = msn.date AND da.shift = msn.shift AND da.line_id = msn.line_id
        LEFT JOIN (
            SELECT part_number, status, qty_kanban,
                SUM(CASE WHEN status = '2' THEN 1 ELSE 0 END) AS ztotkbn_rh,
                SUM(CASE WHEN status = '2' THEN qty_kanban ELSE 0 END) AS ztotqty_rh, 
                SUM(CASE WHEN status = '5' THEN 1 ELSE 0 END) AS zkbnfull_rh,
                SUM(CASE WHEN status = '1' THEN 1 ELSE 0 END) AS zkbnwait_rh
                FROM (
                    SELECT * FROM kanban_circulation
                    WHERE DATE(updated_at) = '" . $start . "'
                    UNION ALL
                    SELECT * FROM kanban_circulation
                    WHERE status = '1'
                    AND part_number NOT IN (
                        SELECT DISTINCT part_number FROM kanban_circulation
                        WHERE DATE(updated_at) = '" . $start . "'
                    )
                ) AS kc
            GROUP BY part_number
        ) AS kbn_rh ON da.part_rh = kbn_rh.part_number

        LEFT JOIN (
            SELECT part_number,  status, qty_kanban,
                SUM(CASE WHEN status = '2' THEN 1 ELSE 0 END) AS ztotkbn_lh, 
                SUM(CASE WHEN status = '2' THEN qty_kanban ELSE 0 END) AS ztotqty_lh
                FROM (
                    SELECT * FROM kanban_circulation
                    WHERE DATE(updated_at) = '" . $start . "'
                    UNION ALL
                    SELECT * FROM kanban_circulation
                    WHERE status = '1'
                    AND part_number NOT IN (
                        SELECT DISTINCT part_number FROM kanban_circulation
                        WHERE DATE(updated_at) = '" . $start . "'
                    )
                ) AS kc
            WHERE (DATE(updated_at) = '" . $start . "' OR status = '1')
            GROUP BY part_number
        ) AS kbn_lh ON da.part_lh = kbn_lh.part_number
        LEFT JOIN ms_data_pallet plt ON da.part_rh = plt.part_number
        LEFT JOIN ms_part_view pvr ON da.part_rh = pvr.part_number
        LEFT JOIN ms_part_view pvl ON da.part_lh = pvl.part_number
        WHERE da.date = '" . $start . "' AND da.shift =  '" . $shift . "' $where_line
        GROUP BY da.DATE,da.shift,da.line_id,da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_length_part_lh($start, $shift, $line = null)
    {
        $where_line = $line ? " AND da.line_id =  '" . $line . "'" : "";

        $query = $this->db->query("			
        select  COUNT(NULLIF(part_lh,'')) as length
        FROM display_achievement_new da
        WHERE da.date = '" . $start . "' AND da.shift =  '" . $shift . "' $where_line AND da.status_plan IN ('WIP', 'FP')
        ");
        $result = $query->row();
        return $result->length;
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
        $res = $this->db->select('mps.date, mps.shift, mpm.line_id, mpm.patan, urut, urut_plan, part_rh, part_lh, combination, value_combination, stroke_plan, lot_rh, lot_lh, mpm.status_plan, tpt')
            ->join($this->master_table->patan_mdfo, "mps.patan = mpm.patan AND DATE_FORMAT(mps.date, '%Y%m') = mpm.period", "left")
            ->get($this->master_table->patan_schedule);
        // $this->db->query('update display_achievement_new SET tpt_actual = 0 WHERE DATE = "' . $date . '"');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_item($where)
    {
        $this->my_db = $this->load->database($this->database, TRUE);

        // Perform the query with all the necessary joins and aggregations
        $start = $where['da.date >= '];
        $end = $where['da.date <= '];
        // $ket = $where['keterangan_all'];

        $res = $this->db->query("			
        SELECT 
            da.*, 
            da.line_id as line_plan,
            da.original_line AS line_id,
            IF(is_tandem='1', 'Tandem', '-') AS is_tandem_text, 
            IF(is_trial='1', 'Trial', '-') AS is_trial_text,  
            CASE 
                WHEN additional = '1' THEN 'Additional' 
                WHEN additional = '2' THEN 'Lanjutan' 
                WHEN additional = '3' THEN 'Tarik Patan' 
                ELSE da.patan
            END AS additional_text,   
            CASE 
                WHEN da.shift = 1 AND additional = '2' THEN 0
                WHEN da.shift = 2 AND additional = '2' THEN 0
                WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                ELSE lot_lh
            END AS lot_lh,  
            CASE 
                WHEN da.shift = 1 AND additional = '2' THEN 0
                WHEN da.shift = 2 AND additional = '2' THEN 0
                WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                ELSE lot_rh
            END AS lot_rh, 
            machines_agg.qty_actual AS qty_actual_machine, 
            ((act_rh + repair_rh + reject_rh) * act_process) AS stroke_actual,
            ROUND((stroke_act / (act_process * (tpt_actual - idletime))) * 60) AS gsph,
            ROUND(TIME_TO_SEC(TIMEDIFF(IF(machines_agg.dandori_end IS NULL, NOW(), machines_agg.dandori_end), machines_agg.dandori_start)) / 60, 0) AS dandori_machine,
            (sap_rh + sap_lh) AS total_sap, 
            ((act_rh + repair_rh + reject_rh) - sap_rh) AS gap_rh, 
            ((act_lh + repair_lh + reject_lh) - sap_lh) AS gap_lh,
            ROUND(TIME_TO_SEC(TIMEDIFF(IF(machines_agg.tpt_end IS NULL, NOW(), machines_agg.tpt_end), machines_agg.tpt_start)) / 60, 0) AS tpt_machine,
            (act_rh + repair_rh + reject_rh) AS total_lotsize_rh, 
            (act_lh + repair_lh + reject_lh) AS total_lotsize_lh,
            machines_agg.machines_concat,
            machines_agg.process_concat,
            att_agg.total_standard,
            att_agg.total_present,
            att_agg.total_leave,
            att_agg.total_sick
        FROM 
            display_achievement_new AS da
        LEFT JOIN 
            (
                SELECT *,
                    GROUP_CONCAT(machine ORDER BY machine SEPARATOR ', ') AS machines_concat,
                    GROUP_CONCAT(process ORDER BY process SEPARATOR ', ') AS process_concat
                FROM
                    display_achievement_machine
                GROUP BY
                    date, line_id, shift, urut
            ) AS machines_agg 
        ON 
            da.DATE = machines_agg.date 
            AND da.line_id = machines_agg.line_id 
            AND da.shift = machines_agg.shift 
            AND da.urut = machines_agg.urut
        LEFT JOIN 
            (
                SELECT
                    date,
                    shift,
                    line_id,
                    SUM(standard) AS total_standard,
                    SUM(sick) AS total_sick,
                    SUM(`leave`) AS total_leave,
                    SUM(present) AS total_present
                FROM
                    attendance_achievement_stamping
                GROUP BY
                    date, shift, line_id
            ) AS att_agg
        ON 
            da.DATE = att_agg.date
            AND da.shift = att_agg.shift
            AND da.line_id = att_agg.line_id
        WHERE (keterangan IS NULL OR keterangan NOT IN ('Cancel Plan', 'Switch Item')) AND da.date >= '$start' and da.date <= '$end'
        GROUP BY 
            da.DATE, da.shift, da.original_line, da.urut
        ORDER BY 
            da.date, da.line_id, da.shift, da.urut;
        ");
        // Get the last query to debug if needed
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();

        $result = $res->result();

        // Process results after the query
        foreach ($result as $row) {
            // Split and assign machines and processes
            $machines = explode(', ', $row->machines_concat);
            $row->machine_1 = isset($machines[0]) ? $machines[0] : null;
            $row->machine_2 = isset($machines[1]) ? $machines[1] : null;
            $row->machine_3 = isset($machines[2]) ? $machines[2] : null;
            $row->machine_4 = isset($machines[3]) ? $machines[3] : null;

            $process = explode(', ', $row->process_concat);
            $row->process_1 = isset($process[0]) ? $process[0] : null;
            $row->process_2 = isset($process[1]) ? $process[1] : null;
            $row->process_3 = isset($process[2]) ? $process[2] : null;
            $row->process_4 = isset($process[3]) ? $process[3] : null;
        }

        // Return result if available
        return ($this->count) ? $result : false;
    }
    public function get_item_new($where)
    {
        $this->my_db = $this->load->database($this->database, TRUE);

        // Perform the query with all the necessary joins and aggregations
        $start = $where['da.date >= '];
        $end = $where['da.date <= '];
        // $ket = $where['keterangan_all'];

        $res = $this->db->query("			
        SELECT 
            da.*, 
            da.line_id as line_plan,
            da.original_line AS line_id,
            IF(is_tandem='1', 'Tandem', '-') AS is_tandem_text, 
            IF(is_trial='1', 'Trial', '-') AS is_trial_text,  
            CASE 
                WHEN additional = '1' THEN 'Additional' 
                WHEN additional = '2' THEN 'Lanjutan' 
                WHEN additional = '3' THEN 'Tarik Patan' 
                ELSE da.patan
            END AS additional_text,   
            CASE 
                WHEN da.shift = 1 AND additional = '2' THEN 0
                WHEN da.shift = 2 AND additional = '2' THEN 0
                WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                ELSE lot_lh
            END AS lot_lh,  
            CASE 
                WHEN da.shift = 1 AND additional = '2' THEN 0
                WHEN da.shift = 2 AND additional = '2' THEN 0
                WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                ELSE lot_rh
            END AS lot_rh, 
            machines_agg.qty_actual AS qty_actual_machine, 
            ((act_rh + repair_rh + reject_rh) * act_process) AS stroke_actual,
            ROUND((stroke_act / (act_process * (tpt_actual - idletime))) * 60) AS gsph,
            ROUND(TIME_TO_SEC(TIMEDIFF(IF(machines_agg.dandori_end IS NULL, NOW(), machines_agg.dandori_end), machines_agg.dandori_start)) / 60, 0) AS dandori_machine,
            (sap_rh + sap_lh) AS total_sap, 
            ((act_rh + repair_rh + reject_rh) - sap_rh) AS gap_rh, 
            ((act_lh + repair_lh + reject_lh) - sap_lh) AS gap_lh,
            ROUND(TIME_TO_SEC(TIMEDIFF(IF(machines_agg.tpt_end IS NULL, NOW(), machines_agg.tpt_end), machines_agg.tpt_start)) / 60, 0) AS tpt_machine,
            (act_rh + repair_rh + reject_rh) AS total_lotsize_rh, 
            (act_lh + repair_lh + reject_lh) AS total_lotsize_lh,
            machines_agg.machines_concat,
            machines_agg.process_concat,
            att_agg.total_standard,
            att_agg.total_present,
            att_agg.total_leave,
            att_agg.total_sick
        FROM 
            display_achievement_new AS da
        LEFT JOIN 
            (
                SELECT *,
                    GROUP_CONCAT(machine ORDER BY machine SEPARATOR ', ') AS machines_concat,
                    GROUP_CONCAT(process ORDER BY process SEPARATOR ', ') AS process_concat
                FROM
                    display_achievement_machine
                GROUP BY
                    date, line_id, shift, urut
            ) AS machines_agg 
        ON 
            da.DATE = machines_agg.date 
            AND da.line_id = machines_agg.line_id 
            AND da.shift = machines_agg.shift 
            AND da.urut = machines_agg.urut
        LEFT JOIN 
            (
                SELECT
                    date,
                    shift,
                    line_id,
                    SUM(standard) AS total_standard,
                    SUM(sick) AS total_sick,
                    SUM(`leave`) AS total_leave,
                    SUM(present) AS total_present
                FROM
                    attendance_achievement_stamping
                GROUP BY
                    date, shift, line_id
            ) AS att_agg
        ON 
            da.DATE = att_agg.date
            AND da.shift = att_agg.shift
            AND da.line_id = att_agg.line_id
        WHERE (keterangan IS NULL OR keterangan NOT IN ('Cancel Plan', 'Switch Item')) AND da.date >= '$start' and da.date <= '$end'
            AND (
                da.keterangan_all NOT LIKE '%Over%' 
                OR (da.keterangan_all LIKE '%Over%' AND da.act_rh > 0)
            ) 
            AND (
                da.keterangan_all NOT LIKE '%Kosong%' 
                OR (da.keterangan_all LIKE '%Kosong%' AND da.act_rh > 0)
            ) 
        GROUP BY 
            da.DATE, da.shift, da.original_line, da.urut
        ORDER BY 
            da.date, da.line_id, da.shift, da.urut;
        ");
        // Get the last query to debug if needed
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();

        $result = $res->result();

        // Process results after the query
        foreach ($result as $row) {
            // Split and assign machines and processes
            $machines = explode(', ', $row->machines_concat);
            $row->machine_1 = isset($machines[0]) ? $machines[0] : null;
            $row->machine_2 = isset($machines[1]) ? $machines[1] : null;
            $row->machine_3 = isset($machines[2]) ? $machines[2] : null;
            $row->machine_4 = isset($machines[3]) ? $machines[3] : null;

            $process = explode(', ', $row->process_concat);
            $row->process_1 = isset($process[0]) ? $process[0] : null;
            $row->process_2 = isset($process[1]) ? $process[1] : null;
            $row->process_3 = isset($process[2]) ? $process[2] : null;
            $row->process_4 = isset($process[3]) ? $process[3] : null;
        }

        // Return result if available
        return ($this->count) ? $result : false;
    }

    public function get_item_sap($where)
    {
        $this->my_db = $this->load->database($this->database, TRUE);

        // Perform the query with all the necessary joins and aggregations
        $start = $where['da.date >= '];
        $end = $where['da.date <= '];

        $res = $this->db->query("			
        SELECT 
            da.*, 
            da.original_line AS line_id,
            IF(is_tandem='1', 'Tandem', '-') AS is_tandem_text, 
            IF(is_trial='1', 'Trial', '-') AS is_trial_text,  
            CASE 
                WHEN additional = '1' THEN 'Additional' 
                WHEN additional = '2' THEN 'Lanjutan' 
                WHEN additional = '3' THEN 'Tarik Patan' 
                ELSE da.patan
            END AS additional_text,   
            CASE 
                WHEN da.shift = 1 AND additional = '2' THEN 0
                WHEN da.shift = 2 AND additional = '2' THEN 0
                WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                ELSE lot_lh
            END AS lot_lh,  
            CASE 
                WHEN da.shift = 1 AND additional = '2' THEN 0
                WHEN da.shift = 2 AND additional = '2' THEN 0
                WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                ELSE lot_rh
            END AS lot_rh, 
            machines_agg.qty_actual AS qty_actual_machine, 
            ((act_rh + repair_rh + reject_rh) * act_process) AS stroke_actual,
            ROUND((stroke_act / (act_process * (tpt_actual - idletime))) * 60) AS gsph,
            ROUND(TIME_TO_SEC(TIMEDIFF(IF(machines_agg.dandori_end IS NULL, NOW(), machines_agg.dandori_end), machines_agg.dandori_start)) / 60, 0) AS dandori_machine,
            (sap_rh + sap_lh) AS total_sap, 
            ((act_rh + repair_rh + reject_rh) - sap_rh) AS gap_rh, 
            ((act_lh + repair_lh + reject_lh) - sap_lh) AS gap_lh,
            ROUND(TIME_TO_SEC(TIMEDIFF(IF(machines_agg.tpt_end IS NULL, NOW(), machines_agg.tpt_end), machines_agg.tpt_start)) / 60, 0) AS tpt_machine,
            (act_rh + repair_rh + reject_rh) AS total_lotsize_rh, 
            (act_lh + repair_lh + reject_lh) AS total_lotsize_lh,
            machines_agg.machines_concat,
            machines_agg.process_concat,
            att_agg.total_standard,
            att_agg.total_present,
            att_agg.total_leave,
            att_agg.total_sick
        FROM 
            display_achievement_new AS da
        LEFT JOIN 
            (
                SELECT *,
                    GROUP_CONCAT(machine ORDER BY machine SEPARATOR ', ') AS machines_concat,
                    GROUP_CONCAT(process ORDER BY process SEPARATOR ', ') AS process_concat
                FROM
                    display_achievement_machine
                GROUP BY
                    date, line_id, shift, urut
            ) AS machines_agg 
        ON 
            da.DATE = machines_agg.date 
            AND da.line_id = machines_agg.line_id 
            AND da.shift = machines_agg.shift 
            AND da.urut = machines_agg.urut
        LEFT JOIN 
            (
                SELECT
                    date,
                    shift,
                    line_id,
                    SUM(standard) AS total_standard,
                    SUM(sick) AS total_sick,
                    SUM(`leave`) AS total_leave,
                    SUM(present) AS total_present
                FROM
                    attendance_achievement_stamping
                GROUP BY
                    date, shift, line_id
            ) AS att_agg
        ON 
            da.DATE = att_agg.date
            AND da.shift = att_agg.shift
            AND da.line_id = att_agg.line_id
        WHERE (keterangan IS NULL OR keterangan NOT IN ('Cancel Plan', 'Switch Item')) AND da.date >= '$start' and da.date <= '$end'
        AND status = 'FP'
        GROUP BY 
            da.DATE, da.shift, da.original_line, da.urut
        ORDER BY 
            da.date, da.original_line, da.shift, da.urut;
        ");
        // Get the last query to debug if needed
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();

        $result = $res->result();

        // Process results after the query
        foreach ($result as $row) {
            // Split and assign machines and processes
            $machines = explode(', ', $row->machines_concat);
            $row->machine_1 = isset($machines[0]) ? $machines[0] : null;
            $row->machine_2 = isset($machines[1]) ? $machines[1] : null;
            $row->machine_3 = isset($machines[2]) ? $machines[2] : null;
            $row->machine_4 = isset($machines[3]) ? $machines[3] : null;

            $process = explode(', ', $row->process_concat);
            $row->process_1 = isset($process[0]) ? $process[0] : null;
            $row->process_2 = isset($process[1]) ? $process[1] : null;
            $row->process_3 = isset($process[2]) ? $process[2] : null;
            $row->process_4 = isset($process[3]) ? $process[3] : null;
        }

        // Return result if available
        return ($this->count) ? $result : false;
    }


    public function get_summary($start = null, $end = null)
    {
        if ($start == null || $end == null) {
            return [];
        }
        $res = $this->db->query('CALL achievement_summary(?,?)', array($start, $end));
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_patan_now($where)
    {
        $query = $this->db->select('patan')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->patan;
    }

    public function check_data()
    {
        return $this->db->query("SELECT * FROM note where keterangan='" . $this->input->post('keterangan') . "'")->num_rows();
    }

    public function get_last_urut($line, $date, $shift)
    {
        $this->db->select('urut_plan');
        $this->db->where('line_id', $line);
        $this->db->where('date', $date);
        $this->db->where('shift', $shift);
        $this->db->order_by('urut_plan', 'DESC');
        $this->db->limit(1);

        $query = $this->db->get($this->table);
        $result = $query->row();
        return $result->urut_plan;
    }

    public function insert_data($data, $check = null)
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
            $this->my_db->insert('display_achievement_note', $data);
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

    public function update_data1($data = null, $key = null, $where = null, $check = null)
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
            $this->my_db->update('display_achievement_note', $data);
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



    public function move($data = null)
    {
        // var_dump($data);
        $pos_old = $data['urut'];
        $pos_new = $data['move'] == 'down' ? $pos_old++ : $pos_old--;
        $pos_tmp = 9999;
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        #UPDATE DATABASE DIPSLAY ACHIEVEMENT NEW
        $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_old))->update($this->table, array('urut' => $pos_tmp));
        $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_new))->update($this->table, array('urut' => $pos_old));
        $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_tmp))->update($this->table, array('urut' => $pos_new));

        #UPDATE DATABASE DISPLAY ACHIEVEMENT MACHINE
        $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_old))->update($this->table_machine, array('urut' => $pos_tmp));
        $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_new))->update($this->table_machine, array('urut' => $pos_old));
        $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_tmp))->update($this->table_machine, array('urut' => $pos_new));

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            // $this->update_display(false);
            return true;
        }
    }

    public function cek_schedule($where = null)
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
        $res = $this->db->select('patan, shift, date')->get($this->master_table->patan_mdfo_schedule);
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : [];
    }

    public function get_data_schedule($where = null)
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

        // Menambahkan JOIN dengan tabel ms_mesin_press
        $this->db->join('ms_mesin_press', 'ms_mesin_press.line_id = mpms.line_id', 'left');

        $res = $this->db->select(
            '
            mpms.additional,
            mpms.id,
            mpms.date,
            mpms.shift,
            mpms.line_id,
            mpms.patan,
            mpms.urut,
            mpms.urut_plan,
            mpms.part_rh,
            mpms.part_lh,
            mpms.combination,
            mpms.value_combination,
            mpms.stroke_plan,
            mpms.lot_rh,
            mpms.lot_lh,
            mpms.status_plan,
            mpms.tpt,
            mpms.dandori_plan,
            mpms.gsph as gsph_plan,
            mpms.time_shift,
            mpms.plan_process,
            ms_mesin_press.jumlah_mesin' // Menambahkan kolom dari tabel ms_mesin_press yang diinginkan
        )
            ->get($this->master_table->patan_mdfo_schedule);

        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function delete_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $this->db->where($data);
        $this->db->delete($this->table);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            // $this->update_display(false);
            return true;
        }
    }

    public function update_act_lh($shift, $date)
    {
        return $this->db->query("INSERT INTO report_ifp 
		SELECT 
		DATE_FORMAT($date, '%Y%m'),$date, shift, patan, line_id, part_lh, act_lh, STATUS, NOW(), 'update_qty'
		FROM display_achievement_new
		WHERE shift = $shift AND date = $date AND STATUS = 'FP'");
    }

    public function update_bl($shift, $date)
    {
        return $this->db->query("INSERT INTO report_blank 
        SELECT 
        DATE_FORMAT($date, '%Y%m'),$date, shift, patan, line_id, part_lh, act_lh, STATUS, NOW(), 'update_qty'
        FROM display_achievement_new
        WHERE shift = $shift AND date = $date AND (STATUS IN ('WIP', 'BL'))");
    }

    public function get_form($where)
    {
        $query = $this->db->select('is_open')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->is_open;
    }
    public function get_user($where)
    {
        $query = $this->db->select('user_open')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->user_open;
    }

    public function get_display_gangguan($date, $shift)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        $res = $this->db->query("			
        SELECT *
        FROM display_achievement_machine AS damg
        LEFT JOIN display_achievement_machine_gangguan AS dam ON damg.machine = dam.machine AND damg.date = dam.date AND damg.urut = dam.urut
        WHERE damg.DATE= '$date' AND damg.shift = '$shift' AND TYPE = 'MESIN'
        ");
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_gangguan_dies($date, $shift)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        $res = $this->db->query("			
        SELECT *
        FROM display_achievement_machine AS damg
        LEFT JOIN display_achievement_machine_gangguan AS dam ON damg.machine = dam.machine AND damg.date = dam.date AND damg.urut = dam.urut
        WHERE damg.DATE= '$date' AND damg.shift = '$shift' AND TYPE = 'DIES'
        ");
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_gangguan_sarana($date, $shift)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        $res = $this->db->query("			
        SELECT *
        FROM display_achievement_machine AS damg
        LEFT JOIN display_achievement_machine_gangguan AS dam ON damg.machine = dam.machine AND damg.date = dam.date AND damg.urut = dam.urut
        WHERE damg.DATE= '$date' AND damg.shift = '$shift' AND TYPE = 'SARANA'
        ");
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_machine($date, $shift, $machine)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        $res = $this->db->query("			
        SELECT *
        FROM display_achievement_machine_gangguan AS damg
        LEFT JOIN display_achievement_machine AS dam ON damg.machine = dam.machine AND damg.date = dam.date AND damg.urut = dam.urut
        WHERE damg.DATE= '$date' AND damg.shift = '$shift' and damg.machine = '$machine'
        ");
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_lot_rh($where)
    {
        $query = $this->db->select('lot_rh')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->lot_rh;
    }
    public function get_lot_lh($where)
    {
        $query = $this->db->select('lot_lh')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->lot_lh;
    }
    public function get_part_rh($where)
    {
        $query = $this->db->select('part_rh')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->part_rh;
    }
    public function get_kbn_rh($where)
    {
        $query = $this->db->select('kbn_rh')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->kbn_rh;
    }
    public function get_kbn_lh($where)
    {
        $query = $this->db->select('kbn_lh')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->kbn_lh;
    }
    public function get_job_number($part_number)
    {
        $query = $this->db->select('job_number')
            ->where('part_number', $part_number)
            ->get($this->master_table->ms_part_sap);
        $result = $query->row();
        return $result->job_number;
    }
    public function get_part_name($part_number)
    {
        $query = $this->db->select('part_name')
            ->where('part_number', $part_number)
            ->get($this->master_table->ms_part_sap);
        $result = $query->row();
        return $result->part_name;
    }
    public function get_print($date)
    {
        $query = $this->db->select('number_print')
            ->where('date', $date)
            ->limit(1)
            ->order_by('number_print', 'desc')
            ->get('print_kanban');
        $result = $query->row();
        return $result->number_print;
    }
    public function get_status($where)
    {
        $query = $this->db->select('status_plan')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->status_plan;
    }
    public function get_part_lh($where)
    {
        $query = $this->db->select('part_lh')
            ->where($where)
            ->get($this->table);
        $result = $query->row();
        return $result->part_lh;
    }

    public function update_qty($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_rh' => $item->MATNR, 'date' => date("Y-m-d", strtotime($item->ZDATE)), 'shift' => $item->ZSHIFT))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array('part_rh' => $item->MATNR, 'date' => date("Y-m-d", strtotime($item->ZDATE)), 'shift' => $item->ZSHIFT, 'status' => 'FP'))
                    ->set(array(
                        'sap_rh'  => $item->ZQTY_SAP,
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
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

    public function update_qty_lh($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_lh' => $item->MATNR, 'date' => $item->ZDATE, 'shift' => $item->ZSHIFT))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array('part_lh' => $item->MATNR, 'date' => $item->ZDATE, 'shift' => $item->ZSHIFT, 'status' => 'FP'))
                    ->set(array(
                        'sap_lh'  => $item->ZQTY_SAP,
                        'update_date'  => date("Y-m-d H:i:s"),
                    ))->update($this->table);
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


    public function get_data_sap($TAG, $PERIOD)
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'READ', 'PTAG' => $TAG, 'PPERIOD' => $PERIOD, 'PLINE' => $TAG == 'LKH-STP' ? 'STP' : 'WLD'];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function get_display_sap($start, $shift, $line = null)
    {
        $where_line = $line ? " AND da.line_id =  '" . $line . "'" : "";

        $res = $this->db->query("			
        SELECT da.*,sum(act_rh) as sum_act_rh, sum(repair_rh) as repair_rh, sum(repair_lh) as repair_lh, sum(act_rh) as act_rh, sum(act_lh) as act_lh
        FROM display_achievement_new AS da
        WHERE da.date = '" . $start . "' AND da.shift =  '" . $shift . "' $where_line AND status = 'FP'
        GROUP BY da.DATE,da.shift,da.line_id,da.part_rh
        ORDER BY da.line_id, da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_last_range($date, $shift)
    {
        $query = $this->db->select('id_label')
            ->where('shift', $shift)
            ->where('date', $date)
            ->where('status', 'STP')
            ->order_by('id_label', 'DESC')
            ->limit(1)
            ->get('log_print_tag_ok');
        $result = $query->row();
        return $result ? $result->id_label : 0;
    }

    public function get_part_welding($part_number)
    {
        $query = $this->db->select('*')
            ->where('part_number', $part_number)
            ->get('ms_part_welding');
        $result = $query->row();
        return $result;
    }

    public function get_data_kanban_stp($id_kanban)
    {
        return $this->db->query("SELECT * FROM ms_data_kanban ms
        LEFT JOIN (SELECT line_id as line, part_rh FROM display_achievement_new GROUP BY part_rh) ln ON ln.part_rh = ms.part_number
        LEFT JOIN (SELECT part_number, COUNT(part_number) AS total FROM ms_data_kanban GROUP BY part_number) jml ON jml.part_number = ms.part_number
        LEFT JOIN (SELECT part_number, status FROM ms_part_sap GROUP BY part_number) stp ON stp.part_number = ms.part_number
        WHERE id_kanban = '$id_kanban'
        ")->result();
    }
    public function get_data_kanban_eksternal($id_kanban, $id)
    {
        return $this->db->query("SELECT * FROM majsf_inventory.ms_data_kanban ms
        LEFT JOIN (SELECT line_id as line, part_rh FROM majsf_inventory.display_achievement_new GROUP BY part_rh) ln ON ln.part_rh = ms.part_number
        LEFT JOIN (SELECT part_number, COUNT(part_number) AS total FROM majsf_inventory.ms_data_kanban GROUP BY part_number) jml ON jml.part_number = ms.part_number
        LEFT JOIN (SELECT part_number, status FROM majsf_inventory.ms_part_sap GROUP BY part_number) stp ON stp.part_number = ms.part_number
        LEFT JOIN (SELECT * FROM control_prepare.adm_p5 WHERE barcode = '$id') shp ON shp.job_number = majsf_inventory.ms.job_number
        WHERE  shp.barcode = '$id' GROUP BY shp.job_number
        ")->result();
    }

    public function get_data_kanban($id_kanban)
    {
        return $this->db->query("SELECT *, wld.line FROM ms_data_kanban ms
        LEFT JOIN (SELECT line, part_number FROM ms_part_welding) wld ON wld.part_number = ms.part_number
        LEFT JOIN (SELECT part_number, COUNT(part_number) AS total FROM ms_data_kanban GROUP BY part_number) jml ON jml.part_number = ms.part_number
        WHERE id_kanban = '$id_kanban' GROUP BY id_kanban
        ")->result();
    }

    public function get_id_kanban($id_kanban)
    {
        $query = $this->db->select('id_kanban')
            ->where('id_kanban', $id_kanban)
            ->get('ms_data_kanban');
        $result = $query->row();
        return $result ? $result->id_kanban : '';
    }

    public function get_part_number($id_kanban)
    {
        $query = $this->db->select('part_number')
            ->where('id_kanban', $id_kanban)
            ->get('ms_data_kanban');
        $result = $query->row();
        return $result ? $result->part_number : '';
    }

    public function get_display_running_text($start, $shift, $line = null)
    {
        $where_line = $line ? " AND da.line_id =  '" . $line . "'" : "";

        $res = $this->db->query("			
        SELECT da.*,machine_list as machine,process_list as process,dam.qty_actual qty_actual_machine, dandori_machine, tpt_machine, dam.last_status, dam.tpt_start, dam.tpt_end
        FROM display_achievement_new AS da
        LEFT JOIN (
            SELECT dam.*
            ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.dandori_end IS NULL,NOW(),dam.dandori_end), dam.dandori_start))/60,0) AS dandori_machine
            ,ROUND(TIME_TO_SEC(TIMEDIFF(if(dam.tpt_end IS NULL,NOW(),max_tpt), dam.tpt_start))/60,0) AS tpt_machine
            ,ROUND(g_sarana/60,0) as g_sarana, ROUND(g_bahan/60,0) as g_bahan, ROUND(g_dies/60,0) as g_dies, ROUND(g_mesin/60,0) as g_mesin
            ,machine_list,process_list
            FROM display_achievement_machine AS dam
            RIGHT JOIN (
                SELECT *, MAX(machine_position) end_machine, GROUP_CONCAT(machine SEPARATOR ' ') machine_list, GROUP_CONCAT(process SEPARATOR ' ') process_list, MAX(tpt_end) AS max_tpt
                FROM display_achievement_machine
                    WHERE date = '" . $start . "' AND shift =  '" . $shift . "'
                    GROUP BY date,shift,line_id,urut
            ) AS mx ON dam.shift =mx.shift AND dam.line_id =mx.line_id AND dam.urut = mx.urut AND mx.end_machine = dam.machine_position
            LEFT JOIN (
                SELECT *
                , SUM(if(TYPE='SARANA',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_sarana
                , SUM(if(TYPE='BAHAN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_bahan
                , SUM(if(TYPE='DIES',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_dies
                , SUM(if(TYPE='MESIN',TIME_TO_SEC(TIMEDIFF(if(d_end IS NULL,NOW(),d_end), d_start)),0)) as g_mesin
                FROM display_achievement_machine_gangguan AS damg WHERE damg.date = '" . $start . "' AND damg.shift =  '" . $shift . "'
                GROUP BY damg.date,damg.shift, damg.line_id, damg.urut, damg.machine_position, damg.machine
            ) AS damg ON 
            dam.shift =damg.shift AND dam.line_id =damg.line_id AND dam.urut = damg.urut AND dam.machine_position = damg.machine_position AND dam.machine=damg.machine
            WHERE dam.date = '" . $start . "' AND dam.shift =  '" . $shift . "'
            ORDER BY dam.date,dam.shift,dam.line_id,dam.urut,dam.machine_position ASC			
        )AS dam ON da.DATE =dam.DATE AND da.line_id =dam.line_id AND da.shift=dam.shift AND da.urut=dam.urut
        WHERE da.date = '" . $start . "' AND da.shift =  '" . $shift . "' $where_line 
        GROUP BY da.DATE,da.shift,da.line_id,da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_display_with_array($start, $shift, $line = null)
    {
        $res = $this->db->query("			
        SELECT da.*,
        jn.job_number AS job, kbn.qty_kbn
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jn ON da.part_rh = jn.part_number
        LEFT JOIN ( SELECT part_number, qty_kbn FROM ms_data_kanban ) AS kbn ON da.part_rh = kbn.part_number
        WHERE da.date = '" . $start . "' AND da.shift =  '" . $shift . "' AND da.line_id IN $line
        GROUP BY da.DATE,da.shift,da.line_id,da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_display_union($start, $shift, $line = null)
    {
        $res = $this->db->query("			
        SELECT da.part_rh as part_number_fix, da.*,IF(da.is_running = 1, '', da.part_rh) job_current, jn.job_number AS job, kbn.qty_kbn,IF(tpt, tpt, tpt) AS tpt,
        IF(tpt_actual, tpt_actual, tpt_actual) AS tpt_actual
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jn ON da.part_rh = jn.part_number
        LEFT JOIN ( SELECT part_number, qty_kbn FROM ms_data_kanban ) AS kbn ON da.part_rh = kbn.part_number
        WHERE da.date = '$start' AND da.shift =  '$shift' AND da.line_id = '$line'
        
        UNION
        
        SELECT da.part_lh as part_number_fix, da.*, IF(da.is_running = 1, '', da.part_rh) job_current, jn.job_number AS job, kbn.qty_kbn,IF(tpt, 0, tpt) AS tpt,
        IF(tpt_actual, 0, tpt_actual) AS tpt_actual
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jn ON da.part_rh = jn.part_number
        LEFT JOIN ( SELECT part_number, qty_kbn FROM ms_data_kanban ) AS kbn ON da.part_rh = kbn.part_number
        WHERE da.date = '$start' AND da.shift =  '$shift' AND da.line_id = '$line' AND da.part_lh <> ''
        ORDER BY urut
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function insert_new_row($where)
    {
        $data = array(
            'date' => $where['date'],
            'shift' => $where['shift'],
            'line_id' => $where['line_id'],
            'patan' => $where['patan'],
            'urut' => $where['urut']
        );

        $this->db->insert($this->table, $data);
    }

    public function get_display_akurasi($start, $shift)
    {
        $res = $this->db->query("			
        SELECT * FROM (SELECT DATE, line_id, patan, shift, urut_plan, urut, 'P' AS plan, IF(jr.job_number IS NOT NULL, jr.job_number, da.part_rh)  as job_rh, jl.job_number as job_lh, da.stroke_plan, da.tpt AS tpt_plan, 0 AS tpt_act, act_rh, act_lh, lot_rh, lot_lh, value_combination, act_process, part_rh
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jr ON da.part_rh = jr.part_number
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jl ON da.part_lh = jl.part_number
        WHERE da.date = '$start' AND da.shift =  '$shift' GROUP BY DATE,shift,line_id,urut  ORDER BY line_id,urut_plan, plan DESC) da1
        
        UNION
        
        SELECT * FROM (SELECT DATE, line_id, patan, shift, urut, urut_plan, 'A' AS act, IF(jr.job_number IS NOT NULL, jr.job_number, da.part_rh)  as job_rh, jl.job_number as job_lh, da.stroke_act, 0, da.tpt_actual, act_rh, act_lh, lot_rh, lot_lh, value_combination, act_process, part_rh
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jr ON da.part_rh = jr.part_number
        LEFT JOIN ( SELECT part_number, job_number FROM ms_part_sap ) AS jl ON da.part_lh = jl.part_number
        WHERE da.date = '$start' AND da.shift =  '$shift' GROUP BY DATE,shift,line_id,urut  ORDER BY line_id,urut, act DESC
        ) da2
        GROUP BY DATE,shift,line_id,urut ORDER BY line_id, urut_plan, plan DESC
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_user_create($date, $shift, $line, $urut)
    {
        $query = $this->db->select('user_create')
            ->where('date', $date)
            ->where('shift', $shift)
            ->where('line_id', $line)
            ->where('urut', $urut)
            ->get($this->inventory->achievement);
        $result = $query->row();
        return $result ? $result->user_create : '';
    }

    public function get_create_date($date, $shift, $line, $urut)
    {
        $query = $this->db->select('create_date')
            ->where('date', $date)
            ->where('shift', $shift)
            ->where('line_id', $line)
            ->where('urut', $urut)
            ->get($this->inventory->achievement);
        $result = $query->row();
        return $result ? $result->create_date : '';
    }

    public function get_display_next_process($start, $shift)
    {
        $res = $this->db->query("
        SELECT da.part_rh, da.lot_rh, da.line_id, da.shift, da.patan, jn.job_number AS job, jn.pallet, jn.qty_pallet
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT * FROM ms_part_sap ) AS jn ON da.part_rh = jn.part_number
        WHERE da.date = '$start' AND da.shift =  '$shift' AND da.is_next = '1'
        GROUP BY da.DATE,da.shift,da.line_id,da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_display_running_process($start, $shift)
    {
        $res = $this->db->query("
        SELECT da.*, jn.job_number AS job, jn.pallet, jn.qty_pallet
        FROM display_achievement_new AS da
        LEFT JOIN ( SELECT * FROM ms_part_sap ) AS jn ON da.part_rh = jn.part_number
        WHERE da.date = '" . $start . "' AND da.shift =  '" . $shift . "' AND da.is_running = '1'
        GROUP BY da.DATE,da.shift,da.line_id,da.urut;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function insert_data_log($data = null, $key = null, $where = null, $check = null)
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
            $this->my_db->insert('log_urut_plan', $data);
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

    public function update_data_stroke($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'shift' => $data['shift']))->get('display_stroke_dies');

            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'shift' => $data['shift']))
                    ->set(array(
                        'current_stroke'  => $data['current_stroke'],
                        'update_date'       => date("Y-m-d H:i:s"),
                        'user_update'       =>  $this->user_data->username,
                    ))->update('display_stroke_dies');
            } else {
                $this->db->insert('display_stroke_dies', $data);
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

    public function update_data_achivement($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $data['urut']))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $data['urut']))
                    ->set(array(
                        'job_number_actual'     => $data['job_number_actual'],
                        'time_shift'            => $data['time_shift'],
                        'tpt_actual'            => $data['tpt_actual'],
                        'finish_actual'         => $data['finish_actual'],
                        'status'                => $data['status'],
                        'part_rh'               => $data['part_rh'],
                        'part_lh'               => $data['part_lh'],
                        'combination'           => $data['combination'],
                        'additional'            => $data['additional'],

                        'original_line'            => $data['original_line'],
                        'value_combination'     => $data['value_combination'],
                        'plan_process'          => $data['plan_process'],
                        'total_process'         => $data['total_process'],
                        'act_process'           => $data['act_process'],
                        'dandori_plan'          => $data['dandori_plan'],
                        'status_plan'           => $data['status_plan'],
                        'tpt'                   => $data['tpt'],
                        'stroke_plan'           => $data['stroke_plan'],
                        'lot_rh'                => $data['lot_rh'],
                        'lot_lh'                => $data['lot_lh'],
                        'stroke_act'            => $data['stroke_act'],
                        'act_rh'                => $data['act_rh'],
                        'act_lh'                => $data['act_lh'],
                        'sap_rh'                => $data['sap_rh'],
                        'sap_lh'                => $data['sap_lh'],
                        'repair_rh'             => $data['repair_rh'],
                        'repair_lh'             => $data['repair_lh'],
                        'ket_repair_rh'         => $data['ket_repair_rh'],
                        'ket_repair_lh'         => $data['ket_repair_lh'],
                        'reject_rh'             => $data['reject_rh'],
                        'reject_lh'             => $data['reject_lh'],
                        'ket_reject_rh'         => $data['ket_reject_rh'],
                        'ket_reject_lh'         => $data['ket_reject_lh'],
                        'dandori'               => $data['dandori'],
                        'dt_machines'           => $data['dt_machines'],
                        'dt_dies'               => $data['dt_dies'],
                        'dt_other'              => $data['dt_other'],
                        'dt_material'           => $data['dt_material'],
                        'dt_total'              => $data['dt_total'],
                        'ket_idletime'          => $data['ket_idletime'],
                        'ket_dt_machines'       => $data['ket_dt_machines'],
                        'ket_dt_dies'           => $data['ket_dt_dies'],
                        'ket_dt_other'          => $data['ket_dt_other'],
                        'ket_dt_material'       => $data['ket_dt_material'],
                        'urut_plan'             => $data['urut_plan'],
                        'idletime'              => $data['idletime'],
                        'gsph_plan'             => $data['gsph_plan'],
                        'keterangan'            => $data['keterangan'],
                        'keterangan_all'        => $data['keterangan_all'],
                        'information'           => $data['information'],
                        'keterangan_sap'        => $data['keterangan_sap'],
                        'status_delivery'       => $data['status_delivery'],
                        'tipe_palet'            => $data['tipe_palet'],
                        'act_palet'             => $data['act_palet'],
                        'is_tandem'             => $data['is_tandem'],
                        'is_trial'              => $data['is_trial'],
                        'is_done'               => $data['is_done'],
                        'hadir'                 => $data['hadir'],
                        'izin'                  => $data['izin'],
                        'sakit'                 => $data['sakit'],
                        'ganti_hari'            => $data['ganti_hari'],
                        'is_active'             => $data['is_active'],
                        'patan'                 => $data['patan'],
                        'user_create'           => $data['user_create'],
                        'create_date'           => $data['create_date'],
                        'user_update'           => $this->user_data->username,
                        'update_date'           => date("Y-m-d H:i:s")
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $data);
            }

            // $error = $this->db->error();
            // if ($error['code'] != 0) {
            //     $this->db->trans_rollback();
            //     return ['success' => false, 'message' => $error['message']];
            // }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function update_data_new($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $data['urut']))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $data['urut']))
                    ->set(array(
                        'job_number_actual'     => $data['job_number_actual'],
                        'time_shift'            => $data['time_shift'],
                        'tpt_actual'            => $data['tpt_actual'],
                        'finish_actual'         => $data['finish_actual'],
                        'status'                => $data['status'],
                        'part_rh'               => $data['part_rh'],
                        'part_lh'               => $data['part_lh'],
                        'combination'           => $data['combination'],
                        'additional'            => '1',
                        'value_combination'     => $data['value_combination'],
                        'plan_process'          => $data['plan_process'],
                        'total_process'         => $data['total_process'],
                        'act_process'           => $data['act_process'],
                        'dandori_plan'          => $data['dandori_plan'],
                        'status_plan'           => $data['status_plan'],
                        'tpt'                   => $data['tpt'],
                        'stroke_plan'           => $data['stroke_plan'],
                        'lot_rh'                => $data['lot_rh'],
                        'lot_lh'                => $data['lot_lh'],
                        'stroke_act'            => $data['stroke_act'],
                        'act_rh'                => $data['act_rh'],
                        'act_lh'                => $data['act_lh'],
                        'sap_rh'                => $data['sap_rh'],
                        'sap_lh'                => $data['sap_lh'],
                        'repair_rh'             => $data['repair_rh'],
                        'repair_lh'             => $data['repair_lh'],
                        'ket_repair_rh'         => $data['ket_repair_rh'],
                        'ket_repair_lh'         => $data['ket_repair_lh'],
                        'reject_rh'             => $data['reject_rh'],
                        'reject_lh'             => $data['reject_lh'],
                        'ket_reject_rh'         => $data['ket_reject_rh'],
                        'ket_reject_lh'         => $data['ket_reject_lh'],
                        'dandori'               => $data['dandori'],
                        'dt_machines'           => $data['dt_machines'],
                        'dt_dies'               => $data['dt_dies'],
                        'dt_other'              => $data['dt_other'],
                        'dt_material'           => $data['dt_material'],
                        'dt_total'              => $data['dt_total'],
                        'ket_dt_machines'       => $data['ket_dt_machines'],
                        'ket_dt_dies'           => $data['ket_dt_dies'],
                        'ket_dt_other'          => $data['ket_dt_other'],
                        'ket_dt_material'       => $data['ket_dt_material'],
                        'urut_plan'             => '1',
                        'idletime'              => $data['idletime'],
                        'gsph_plan'             => $data['gsph_plan'],
                        'keterangan'            => $data['keterangan'],
                        'keterangan_all'        => $data['keterangan_all'],
                        'information'           => $data['information'],
                        'keterangan_sap'        => $data['keterangan_sap'],
                        'status_delivery'       => $data['status_delivery'],
                        'tipe_palet'            => $data['tipe_palet'],
                        'act_palet'             => $data['act_palet'],
                        'is_tandem'             => $data['is_tandem'],
                        'is_trial'              => $data['is_trial'],
                        'is_done'               => $data['is_done'],
                        'hadir'                 => $data['hadir'],
                        'izin'                  => $data['izin'],
                        'sakit'                 => $data['sakit'],
                        'ganti_hari'            => $data['ganti_hari'],
                        'is_active'             => $data['is_active'],
                        'patan'                 => $data['patan'],
                        'user_create'           => $data['user_create'],
                        'create_date'           => $data['create_date'],
                        'user_update'           => $this->user_data->username,
                        'update_date'           => date("Y-m-d H:i:s")
                    ))->update($this->table);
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

    public function update_data_delete($data = null)
    {
        if ($data == null) {
            return false;
        }
        // var_dump($data);
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut_plan' => $data['urut_plan']))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut_plan' => $data['urut_plan']))
                    ->set(array(
                        'urut'          => $data['urut'],
                        'user_update'   => $this->user_data->username,
                        'update_date'   => date("Y-m-d H:i:s")
                    ))->update($this->table);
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

    public function update_data_jumlah_mesin($data = null, $where = null)
    {
        $table = 'ms_active_mesin_press';
        if ($data == null && $where == null) {
            return false;
        } else {
            $this->db->trans_start();
            if ($where != null) {
                foreach ($where as $k => $v) {
                    $this->db->where($k, $v);
                }
            }
            $this->db->update($table, $data);
            $this->sql = $this->db->last_query();
            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                return false;
            } else {
                $this->db->trans_commit();
                return true;
            }
        }
    }

    public function get_data_by_where($where = null)
    {
        $table = 'ms_active_mesin_press';
        $this->db->where($where);
        $query = $this->db->get($table);


        if ($query->num_rows() > 0) {
            return $query->row_array();
        } else {
            return null;
        }
    }

    public function insert_data_mesin($data)
    {
        $table = 'ms_active_mesin_press';
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            foreach ($data as $item) {
                $check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id']))->get($table);
                if ($check->num_rows()) {
                    $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id']))
                        ->set(array(
                            'jumlah_mesin'   => $data['jumlah_mesin'],
                            'user_updated'   => 'Schedule',
                            'updated_date'   => date("Y-m-d H:i:s")
                        ))->update($table);
                } else {
                    $this->db->insert($table, $data);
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

    public function get_data_running_text($start)
    {

        $res = $this->db->query("			
       SELECT da.line_id, da.patan, da.combination,
    da.part_rh, da.part_lh, da.act_rh, da.act_lh, da.status as status_part,
    machine,
    process,
    da.stroke_act AS qty_actual_machine, 
    dandori_machine, 
    dam.tpt_start AS process_start, 
    dam.tpt_end AS process_end, 
    tpt_machine AS minutes,
    CASE
    		WHEN last_status = 'tpt_start' then 'RUNNING'
    		WHEN last_status = 'dandori_start' then 'Dandori'
    		WHEN last_status = 'tpt_end' then 'STOP'
    		ELSE '-'
    END AS status
FROM 
    display_achievement_new AS da
LEFT JOIN (
    SELECT 
        dam.*,
        ROUND(TIME_TO_SEC(TIMEDIFF(IF(dam.dandori_end IS NULL, NOW(), dam.dandori_end), dam.dandori_start)) / 60, 0) AS dandori_machine,
        ROUND(TIME_TO_SEC(TIMEDIFF(IF(dam.tpt_end IS NULL, NOW(), dam.tpt_end), dam.tpt_start)) / 60, 0) AS tpt_machine
    FROM 
        display_achievement_machine AS dam
    RIGHT JOIN (
        SELECT 
            *, 
            MIN(machine_position) AS end_machine
        FROM 
            display_achievement_machine
        WHERE 
            date = '$start'
        GROUP BY 
            date, shift, line_id, urut
    ) AS mx ON dam.shift = mx.shift AND dam.line_id = mx.line_id AND dam.urut = mx.urut
    WHERE 
        dam.date = '$start'
    ORDER BY 
        dam.date, dam.shift, dam.line_id, dam.urut, dam.machine_position ASC
) AS dam ON da.date = dam.date AND da.line_id = dam.line_id AND da.shift = dam.shift AND da.urut = dam.urut
LEFT JOIN ms_active_mesin_press msn ON da.date = msn.date AND da.shift = msn.shift AND da.line_id = msn.line_id
WHERE 
    da.date = '$start' AND
    machine IS NOT NULL
GROUP BY 
    da.date, da.line_id, machine, part_rh 
ORDER BY  
    part_rh, process;

        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    function get_weekly_data($start)
    {
        $end = date('Y-m-d');
        $data = $this->db->query("
        SELECT 
            line_id,
            SUM(lot_rh) + SUM(lot_lh) AS plan,
            SUM(act_rh) + SUM(act_lh) AS actual
        FROM
            display_achievement_new
        WHERE
            date BETWEEN '$start' AND '$end' 
            AND status_plan = 'FP'
        GROUP BY
            line_id;

    ");
        return $data->result();
    }

    public function get_display_kanban_stp($start)
    {

        $res = $this->db->query("			
        SELECT 
            da.DATE, patan,
            da.line_id,
            da.part_rh,
            da.part_lh,
            MAX(CASE WHEN shift = 1 THEN patan ELSE '' END) AS patan_shift1,
            MAX(CASE WHEN shift = 2 THEN patan ELSE '' END) AS patan_shift2,
            CASE WHEN shift = 1 THEN additional ELSE '' END AS additional_shift1,
    		CASE WHEN shift = 2 THEN additional ELSE '' END AS additional_shift2,

            SUM(CASE WHEN shift = 1 THEN lot_rh ELSE 0 END) AS lotsize_rh_shift1,
            SUM(CASE WHEN shift = 2 THEN lot_rh ELSE 0 END) AS lotsize_rh_shift2,
            
            SUM(CASE WHEN shift = 1 THEN lot_lh ELSE 0 END) AS lotsize_lh_shift1,
            SUM(CASE WHEN shift = 2 THEN lot_lh ELSE 0 END) AS lotsize_lh_shift2,

            SUM(CASE WHEN shift = 1 THEN act_rh + repair_rh + reject_rh ELSE 0 END) AS total_prod_rh_shift1,
            SUM(CASE WHEN shift = 2 THEN act_rh + repair_rh + reject_rh ELSE 0 END) AS total_prod_rh_shift2,
            
            SUM(CASE WHEN shift = 1 THEN act_lh + repair_lh + reject_lh ELSE 0 END) AS total_prod_lh_shift1,
            SUM(CASE WHEN shift = 2 THEN act_lh + repair_lh + reject_lh ELSE 0 END) AS total_prod_lh_shift2,

            SUM(CASE WHEN shift = 1 THEN reject_rh ELSE 0 END) AS total_reject_rh_shift1,
            SUM(CASE WHEN shift = 2 THEN reject_rh ELSE 0 END) AS total_reject_rh_shift2,
            
            SUM(CASE WHEN shift = 1 THEN reject_lh ELSE 0 END) AS total_reject_lh_shift1,
            SUM(CASE WHEN shift = 2 THEN reject_lh ELSE 0 END) AS total_reject_lh_shift2,
            
            sap_rh_shift1.SAP_RH_SHIFT1,
            sap_rh_shift2.SAP_RH_SHIFT2,
            
            sap_lh_shift1.SAP_LH_SHIFT1,
            sap_lh_shift2.SAP_LH_SHIFT2,
            
            (
                (IFNULL(sap_rh_shift1.SAP_RH_SHIFT1, 0) + IFNULL(sap_rh_shift2.SAP_RH_SHIFT2, 0)) -
                (SUM(CASE WHEN shift = 1 THEN act_rh ELSE 0 END) + 
                SUM(CASE WHEN shift = 2 THEN act_rh ELSE 0 END) +
                SUM(CASE WHEN shift = 1 THEN repair_rh ELSE 0 END) +
                SUM(CASE WHEN shift = 2 THEN repair_rh ELSE 0 END) +
                SUM(CASE WHEN shift = 1 THEN reject_rh ELSE 0 END) +
                SUM(CASE WHEN shift = 2 THEN reject_rh ELSE 0 END))
            ) AS gap_rh,

            (
                (IFNULL(sap_lh_shift1.SAP_LH_SHIFT1, 0) + IFNULL(sap_lh_shift2.SAP_LH_SHIFT2, 0)) -
                (SUM(CASE WHEN shift = 1 THEN act_lh ELSE 0 END) +
                SUM(CASE WHEN shift = 2 THEN act_lh ELSE 0 END) +
                SUM(CASE WHEN shift = 1 THEN repair_lh ELSE 0 END) +
                SUM(CASE WHEN shift = 2 THEN repair_lh ELSE 0 END) +
                SUM(CASE WHEN shift = 1 THEN reject_lh ELSE 0 END) +
                SUM(CASE WHEN shift = 2 THEN reject_lh ELSE 0 END)) 
            ) AS gap_lh, 
            
            CASE WHEN shift = 1 THEN keterangan_sap ELSE '-' END AS keterangan_sap_shift1,
    		CASE WHEN shift = 2 THEN keterangan_sap ELSE '-' END AS keterangan_sap_shift2

        FROM
            display_achievement_new AS da

        LEFT JOIN (
            SELECT MATNR, ZDATE, SUM(IFNULL(ZQTY_SAP, 0)) AS SAP_RH_SHIFT1
            FROM achievement_kanban_stp
            WHERE ZSHIFT = 1
            GROUP BY MATNR, ZDATE
        ) AS sap_rh_shift1
        ON sap_rh_shift1.MATNR = da.part_rh
        AND sap_rh_shift1.ZDATE = da.date

        LEFT JOIN (
            SELECT MATNR, ZDATE, SUM(IFNULL(ZQTY_SAP, 0)) AS SAP_RH_SHIFT2
            FROM achievement_kanban_stp
            WHERE ZSHIFT = 2
            GROUP BY MATNR, ZDATE
        ) AS sap_rh_shift2
        ON sap_rh_shift2.MATNR = da.part_rh
        AND sap_rh_shift2.ZDATE = da.date

        LEFT JOIN (
            SELECT MATNR, ZDATE, SUM(IFNULL(ZQTY_SAP, 0)) AS SAP_LH_SHIFT1
            FROM achievement_kanban_stp
            WHERE ZSHIFT = 1
            GROUP BY MATNR, ZDATE
        ) AS sap_lh_shift1
        ON sap_lh_shift1.MATNR = da.part_lh
        AND sap_lh_shift1.ZDATE = da.date

        LEFT JOIN (
            SELECT MATNR, ZDATE, SUM(IFNULL(ZQTY_SAP, 0)) AS SAP_LH_SHIFT2
            FROM achievement_kanban_stp
            WHERE ZSHIFT = 2
            GROUP BY MATNR, ZDATE
        ) AS sap_lh_shift2
        ON sap_lh_shift2.MATNR = da.part_lh
        AND sap_lh_shift2.ZDATE = da.date

        WHERE
            da.date = '$start' 
            AND da.STATUS = 'FP'

        GROUP BY
            da.DATE,
            da.line_id,
            da.part_rh,
            da.part_lh

        ORDER BY
            da.line_id, da.urut;

        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_display_kanban_wld($start)
    {

        $res = $this->db->query("			
        SELECT ZDATE,
            MATNR,
            SUM(ZQTY_SAP) ZQTY_SAP,
            MASTER.line,
            job_number,
            model,
            SUM(CASE
                    WHEN ZSHIFT = 1 THEN ZQTY_SAP
                    ELSE 0
                END) AS ZQTY_SAP_ZSHIFT1,
            SUM(CASE
                    WHEN ZSHIFT = 2 THEN ZQTY_SAP
                    ELSE 0
                END) AS ZQTY_SAP_ZSHIFT2
        FROM achievement_kanban_wld main
        LEFT JOIN ms_part_welding MASTER ON MASTER.part_number = main.MATNR
        WHERE ZDATE = '$start'
        GROUP BY ZDATE,
                MATNR,
                LINE
        ORDER BY LINE,
                matnr
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_data_attendance($start, $shift, $line = null)
    {
        $where_line = $line ? " AND line_id =  '" . $line . "'" : "";

        $res = $this->db->query("			
        SELECT DATE, shift, line_id, roles.name_role, standard, present, att.`leave`, sick FROM attendance_achievement_stamping att
        LEFT JOIN master_roles_stamping roles ON roles.id = att.id_role_stamping
        WHERE DATE = '$start' AND shift = '$shift' $where_line
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function check_id($check)
    {
        $roles_map = [
            0 => "Foreman",
            1 => "Checkman",
            2 => "Crane",
            3 => "Operator"
        ];

        if (!isset($roles_map[$check])) {
            return null;
        }

        $role_name = $roles_map[$check]; // Ambil nama peran berdasarkan key


        $query = $this->db->select('id')
            ->where('name_role', $role_name)
            ->get('master_roles_stamping');

        $result = $query->row();

        return $result ? $result->id : null;
    }

    public function store_data_attendance($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        $check = $this->db->where(array('date' => $data['date'], 'line_id' => $data['line_id'], 'shift' => $data['shift'], 'id_role_stamping' => $data['id_role_stamping']))->get('majsf_inventory.attendance_achievement_stamping');
        if ($check->num_rows()) {
            $this->db->where(array('date' => $data['date'], 'line_id' => $data['line_id'], 'shift' => $data['shift'], 'id_role_stamping' => $data['id_role_stamping']))
                ->set(array(
                    'standard'      => $data['standard'],
                    'present'       => $data['present'],
                    'leave'         => $data['leave'],
                    'sick'          => $data['sick'],
                    'user_updated'      => $this->user_data->username,
                    'updated_at'        => date("Y-m-d H:i:s")
                ))->update('majsf_inventory.attendance_achievement_stamping');
        } else {
            $this->db->insert('majsf_inventory.attendance_achievement_stamping', $data);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function get_kanban_wait_sap($MATNR)
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'CEK_QTY', 'PMATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function insert_kanban_wait($data)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $check = $this->db->where(array('date' => $data['date'], 'line_id' => $data['line_id'], 'shift' => $data['shift'], 'part_rh' => $data['part_rh']))->get('majsf_inventory.kanban_circulation');
        if ($check->num_rows()) {
            $this->db->where(array('date' => $data['date'], 'line_id' => $data['line_id'], 'shift' => $data['shift'], 'part_rh' => $data['part_rh']))
                ->set(array(
                    'user_updated'      => $this->user_data->username,
                    'updated_at'        => date("Y-m-d H:i:s")
                ))->update('majsf_inventory.kanban_circulation');
        } else {
            $this->db->insert('majsf_inventory.kanban_circulation', $data);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function get_gsph_plan($where = null)
    {
        $this->db->where($where);
        $query = $this->db->get($this->table);

        if ($query->num_rows() > 0) {
            return $query->row_array();
        } else {
            return null;
        }
    }

    public function update_data_tag_ok($data = null, $where = null)
    {
        $table = 'ms_patan_tag_ok';
        if ($data == null && $where == null) {
            return false;
        } else {
            $this->db->trans_start();

            foreach ($where as $k => $v) {
                $this->db->where($k, $v);
            }
            $this->db->update($table, $data);
            $this->sql = $this->db->last_query();

            // Cek apakah ada perubahan data
            if ($this->db->affected_rows() == 0) {
                $this->db->trans_rollback();
                return false; // Tidak ada perubahan, dianggap gagal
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
    public function get_data_andon($where)
    {
        $this->db->select("main.*, ms.qty_kbn, ms.part_name, ms.job_number");
        $this->db->from('display_achievement_new main');
        $this->db->join(
            'majsf_inventory.ms_data_kanban ms',
            'ms.part_number = COALESCE(main.part_rh, main.part_lh)',
            'LEFT'
        );
        $this->db->where('date', $where['date']);
        $this->db->where('shift', $where['shift']);
        $this->db->group_start();
        $this->db->where('main.part_rh', $where['part_number']);
        $this->db->or_where('main.part_lh', $where['part_number']);
        $this->db->group_end();
        
        $this->db->group_by('part_number');
        $query = $this->db->get();

        return $query->result_array();
    }

    public function insert_data_tag_ok($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();

        $check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'shift' => $data['shift'], 'id_tag_ok' => $data['id_tag_ok']))->get('ms_patan_tag_ok');

        if ($check->num_rows() == 0) {
            $this->db->insert('ms_patan_tag_ok', $data);
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return false;
        } else {
            return true;
        }
    }

    public function get_qty_kanban($part_number)
    {
        $query = $this->db->select('*')
            ->where('part_number', $part_number)
            ->get('ms_data_kanban');
        $result = $query->row();
        return $result ? $result : 0;
    }
    public function get_last_range_tag_ok($date, $shift)
	{
		$query = $this->db->select('id_tag_ok')
			->where('shift', $shift)
			->where('date', $date)
			->order_by('id_tag_ok', 'DESC')
			->limit(1)
			->get('ms_patan_tag_ok');
		$result = $query->row();
		return $result ? $result->id_tag_ok : 0;
	}

    public function get_data_tag_ok_by_kanban($where)
	{
		$this->db->select("*");
		$this->db->from('majsf_inventory.log_print_tag_ok');
		$this->db->where('id_kanban', $where['id_kanban']);
		$this->db->where('status', 'STP');
		$this->db->order_by('date_print', 'DESC');
		$this->db->limit(1);
		$query = $this->db->get();

		return $query->result_array();
	}
}
