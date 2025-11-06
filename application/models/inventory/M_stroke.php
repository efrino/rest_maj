<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_stroke extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->db = $this->load->database($this->database, TRUE);
        $this->table = 'display_stroke_dies';
    }

    public function get_data_stroke()
    {
        $res = $this->db->query("
        SELECT
            DATE,
            t1.part_number, ms.limit_stroke, ms.total_dies,
            COALESCE((SELECT current_stroke FROM display_stroke_dies t2 WHERE shift = '2' AND t2.part_number = t1.part_number ORDER BY DATE DESC LIMIT 1), 
                (SELECT current_stroke FROM display_stroke_dies t2 WHERE shift = '1' AND t2.part_number = t1.part_number ORDER BY DATE DESC LIMIT 1))  AS current_stroke,
            (SELECT SUM(current_stroke) FROM display_stroke_dies t2 WHERE t2.part_number = t1.part_number) AS accumulation_stroke
                FROM display_stroke_dies t1
            LEFT JOIN (SELECT part_number, limit_stroke, total_dies FROM ms_part_sap) AS ms ON ms.part_number = t1.part_number
                WHERE ( date ) IN (
                    SELECT MAX(date) AS latest_date
                    FROM display_stroke_dies
                    GROUP BY part_number)
        GROUP BY t1.part_number
        ORDER BY t1.part_number ASC, date DESC;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function getPivotData($start_date, $end_date) {
        $query = $this->db->query("
            SELECT
                part_number,
                " . $this->generateDateColumns($start_date, $end_date) . ",
                SUM(current_stroke) AS accumulation_stroke
            FROM
            display_stroke_dies
            WHERE
                date BETWEEN '$start_date' AND '$end_date'
            GROUP BY
                part_number
            ORDER BY
                part_number
        ");

        return $query->result_array();
    }

    private function generateDateColumns($start_date, $end_date) {
        $date_columns = "";
        $current_date = $start_date;

        while (strtotime($current_date) <= strtotime($end_date)) {
            $formatted_date = date('Y-m-d', strtotime($current_date));
            $date = 'date_'.date('d', strtotime($current_date));
            $date_columns .= "COALESCE((SUM(CASE WHEN date = '$formatted_date' THEN current_stroke END)), 0)  AS {$date}, ";
            $current_date = date('Y-m-d', strtotime($current_date . ' + 1 day'));
        }

        return rtrim($date_columns, ', ');
    }

    public function get_data_running_text($start)
    {

        $res = $this->db->query("			
       SELECT da.line_id, da.patan, da.combination,
            da.part_rh, da.part_lh, da.act_rh, da.act_lh, da.status as status_part, da.gsph_plan,
            machine,
            process,
            da.stroke_act AS qty_actual_machine, 
            dandori_machine, 
            dam.*,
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

    public function get_cycle_time_press($from = '2025-01-01', $to = null)
    {
        if ($to === null) {
            $to = date('Y-m-d');
        }

        $res = $this->db->query("SELECT 
            `date`,
            shift,
            line_id,
            part_rh,
            part_lh,
            dandori,
            status_plan as status_process,
            total_process,
            dt_total as downtime,
            ROUND(AVG((tpt_actual * 60) / (act_lh + act_rh)),2) AS cycle_time
        FROM display_achievement_new
        WHERE `date` BETWEEN '$from' AND '$to'
        GROUP BY `date`, shift, line_id, part_rh
        ORDER BY `date` DESC, shift;");
        
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }


    public function get_data_mdfo() {
        $this->db->select('MATNR as part_number, MTART as status_part, MDFO, MDFO_OTHER_P');
        $this->db->from('majsf_sap.Z_HARIGAMI_RUNDOWN_2');
        $this->db->group_by('MATNR');
        
        $query = $this->db->get();
        return $query->result_array(); // Mengembalikan data sebagai array
    }

    public function get_daily_mdfo_sap($ZSPMON, $MATNR)
    {
        $params = ['RPT' => 'GET_DAILY_MDFO', 'ZSPMON' => $ZSPMON, 'MATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_GET_STOCK', $params, [], false);
        return $response;
    }

}
