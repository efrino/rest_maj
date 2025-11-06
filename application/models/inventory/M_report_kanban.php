<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_report_kanban extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'report_blank_sum';
        $this->table_ifp = 'report_ifp_sum';
        $this->key = 'date';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_data_kanban_stp($start, $end)
    {
        return $this->db->query("SELECT
            date,
            shift,
            da.line_id,
            part_rh MATNR,
            SUM(act_rh) + SUM(repair_rh) + SUM(reject_rh) AS ZQTY_LKH,
            ZQTY_SAP ZQTY_SAP,
            IFNULL(ZQTY_SAP, 0) - (SUM(act_rh) + SUM(repair_rh) + SUM(reject_rh)) AS GAP,
            CASE 
                WHEN ZQTY_SAP = 0 THEN 0 
                ELSE (SUM(ZQTY_SAP) / SUM(act_rh) + SUM(repair_rh) + SUM(reject_rh)) * 100 
            END AS PERCENTAGE,
            (SELECT SUM(ZQTY_SAP)
                FROM achievement_kanban_stp AS total
                WHERE total.MATNR = da.part_rh
                AND total.ZDATE BETWEEN DATE_FORMAT('$start', '%Y-%m-01') AND '$end' GROUP BY total.MATNR) AS total_sap
        FROM
            display_achievement_new da
        LEFT JOIN 
            (
                SELECT SUM(ZQTY_SAP) ZQTY_SAP, MATNR
                FROM  
                    achievement_kanban_stp 
                WHERE 
                    ZDATE BETWEEN '$start' AND '$end'
                GROUP BY 
                    MATNR
            ) kbn 
        ON 
            da.part_rh = kbn.MATNR
        WHERE
            da.date BETWEEN '$start' AND '$end' AND status = 'FP'
        GROUP BY
            da.part_rh

        UNION

        SELECT
            date,
            shift,
            da.line_id,
            part_lh MATNR, 
            SUM(act_lh) + SUM(repair_lh) + SUM(reject_lh) AS ZQTY_LKH,
            ZQTY_SAP ZQTY_SAP,
            IFNULL(ZQTY_SAP, 0) - (SUM(act_lh) + SUM(repair_lh) + SUM(reject_lh)),
            CASE 
                WHEN ZQTY_SAP = 0 THEN 0 
                ELSE (SUM(ZQTY_SAP) / (SUM(act_lh) + SUM(repair_lh) + SUM(reject_lh))) * 100 
            END AS PERCENTAGE,
            (SELECT SUM(ZQTY_SAP)
                FROM achievement_kanban_stp AS total
                WHERE total.MATNR = da.part_lh
                AND total.ZDATE BETWEEN DATE_FORMAT('$start', '%Y-%m-01') AND '$end' GROUP BY total.MATNR) AS total_sap
        FROM
            display_achievement_new da
        LEFT JOIN 
            (
                SELECT SUM(ZQTY_SAP) ZQTY_SAP, MATNR
                FROM  
                    achievement_kanban_stp 
                WHERE 
                    ZDATE BETWEEN '$start' AND '$end'
                GROUP BY 
                    MATNR
            ) kbn 
        ON 
            da.part_lh = kbn.MATNR
        WHERE
            da.date BETWEEN '$start' AND '$end' AND status = 'FP' AND da.part_lh <> ''
        GROUP BY
            da.part_lh

        ORDER BY line_id, MATNR;
        ")->result();
    }

    public function get_data_dashboard()
    {
        $start = date('Y-m-d');
        return $this->db->query("SELECT 
            'mdi-calendar' as icon,
            'Daily' AS type,
            SUM(act_rh) + SUM(act_lh) AS act_lkh,
            SUM(sap_rh) + SUM(sap_lh) AS act_sap,
            CASE 
                WHEN (SUM(act_rh) + SUM(act_lh)) = 0 THEN 0
                ELSE (SUM(sap_rh) + SUM(sap_lh)) / (SUM(act_rh) + SUM(act_lh)) * 100
            END AS percentage
        FROM display_achievement_new
        WHERE DATE = '$start'
        AND STATUS = 'FP'

        UNION ALL

        SELECT
            'mdi-chart-bar' as icon,
            'Weekly' AS type,
            SUM(act_rh) + SUM(act_lh) AS act_lkh,
            SUM(sap_rh) + SUM(sap_lh) AS act_sap,
            CASE 
                WHEN (SUM(act_rh) + SUM(act_lh)) = 0 THEN 0
                ELSE (SUM(sap_rh) + SUM(sap_lh)) / (SUM(act_rh) + SUM(act_lh)) * 100
            END AS percentage
        FROM display_achievement_new
        WHERE DATE BETWEEN DATE_SUB('$start', INTERVAL (WEEKDAY('$start')) DAY) AND '$start'
        AND STATUS = 'FP'

        UNION ALL

        SELECT
            'mdi-chart-line' as icon, 
            'Monthly' AS type,
            SUM(act_rh) + SUM(act_lh) AS act_lkh,
            SUM(sap_rh) + SUM(sap_lh) AS act_sap,
            CASE 
                WHEN (SUM(act_rh) + SUM(act_lh)) = 0 THEN 0
                ELSE (SUM(sap_rh) + SUM(sap_lh)) / (SUM(act_rh) + SUM(act_lh)) * 100
            END AS percentage
        FROM display_achievement_new
        WHERE DATE BETWEEN DATE_FORMAT('$start', '%Y-%m-01') AND '$start'
        AND STATUS = 'FP'

        ORDER BY FIELD(type, 'Daily', 'Weekly', 'Monthly');
        ")->result();
    }

    public function get_data_chart($start, $end)
    {
        $range_date = $start == $end ? "= '$start'" : "BETWEEN DATE_SUB('$start', INTERVAL (WEEKDAY('$start')) DAY) AND '$end'";
        return $this->db->query("
        SELECT
            SUM(act_rh) + SUM(act_lh) AS act_lkh,
            SUM(sap_rh) + SUM(sap_lh) AS act_sap,
            CASE 
                WHEN (SUM(act_rh) + SUM(act_lh)) = 0 THEN 0
                ELSE (SUM(sap_rh) + SUM(sap_lh)) / (SUM(act_rh) + SUM(act_lh)) * 100
            END AS percentage
        FROM display_achievement_new
        WHERE DATE $range_date
        AND STATUS = 'FP'

        ")->result();
    }

    public function get_data_kanban_incomplete($start, $end)
    {
        return $this->db->query("SELECT
            date,
            shift,
            da.line_id,
            part_rh part_number,
            SUM(act_rh) + SUM(repair_rh) + SUM(reject_rh) AS act_lkh,
            IFNULL(ZQTY_SAP, 0) act_sap,
            IFNULL(ZQTY_SAP, 0) - (SUM(act_rh) + SUM(repair_rh) + SUM(reject_rh)) AS gap,
            CASE 
                WHEN ZQTY_SAP = 0 THEN 0 
                ELSE (SUM(ZQTY_SAP) / SUM(act_rh) + SUM(repair_rh) + SUM(reject_rh)) * 100 
            END AS PERCENTAGE,
            (SELECT SUM(ZQTY_SAP)
                FROM achievement_kanban_stp AS total
                WHERE total.MATNR = da.part_rh
                AND total.ZDATE BETWEEN DATE_FORMAT('$start', '%Y-%m-01') AND '$end' GROUP BY total.MATNR) AS total_sap
        FROM
            display_achievement_new da
        LEFT JOIN 
            (
                SELECT SUM(ZQTY_SAP) ZQTY_SAP, MATNR
                FROM  
                    achievement_kanban_stp 
                WHERE 
                    ZDATE BETWEEN '$start' AND '$end'
                GROUP BY 
                    MATNR
            ) kbn 
        ON 
            da.part_rh = kbn.MATNR
        WHERE
            da.date BETWEEN '$start' AND '$end' AND status = 'FP'
        GROUP BY
            da.part_rh 
             HAVING gap < 0

        UNION

        SELECT
            date,
            shift,
            da.line_id,
            part_lh part_number,
            SUM(act_lh) + SUM(repair_lh) + SUM(reject_lh) AS act_lkh,
            IFNULL(ZQTY_SAP, 0) act_sap,
            IFNULL(ZQTY_SAP, 0) - (SUM(act_lh) + SUM(repair_lh) + SUM(reject_lh)) AS gap,
            CASE 
                WHEN ZQTY_SAP = 0 THEN 0 
                ELSE (SUM(ZQTY_SAP) / SUM(act_lh) + SUM(repair_lh) + SUM(reject_lh)) * 100 
            END AS PERCENTAGE,
            (SELECT SUM(ZQTY_SAP)
                FROM achievement_kanban_stp AS total
                WHERE total.MATNR = da.part_lh
                AND total.ZDATE BETWEEN DATE_FORMAT('2024-11-01', '%Y-%m-01') AND '2024-11-13' GROUP BY total.MATNR) AS total_sap
        FROM
            display_achievement_new da
        LEFT JOIN 
            (
                SELECT SUM(ZQTY_SAP) ZQTY_SAP, MATNR
                FROM  
                    achievement_kanban_stp 
                WHERE 
                    ZDATE BETWEEN '2024-11-01' AND '2024-11-13'
                GROUP BY 
                    MATNR
            ) kbn 
        ON 
            da.part_lh = kbn.MATNR
        WHERE
            da.date BETWEEN '2024-11-01' AND '2024-11-13' AND status = 'FP' AND part_lh <> ''
        GROUP BY
            da.part_lh 
             HAVING gap < 0
       
			
        ORDER BY gap ASC,line_id, part_number, gap
		LIMIT 5;
        ")->result();
    }

    public function get_kanban_detail($start, $end, $part_number)
    {
        $this->db->select('part_rh');
        $this->db->where('part_rh', $part_number);
        $this->db->where('date >=', $start);
        $this->db->where('date <=', $end);
        $this->db->group_by('part_rh');
        $part_rh = $this->db->get('display_achievement_new')->result_array();

        if (!$part_rh) {
            $where = "(date BETWEEN '$start' AND '$end' AND part_lh = '$part_number' AND status = 'FP')";
            $select = "da.date, da.line_id, da.part_lh AS part_number,
            CASE 
                WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN SUM(da.act_lh + da.repair_lh + da.reject_lh)
                ELSE da.act_lh + da.repair_lh + da.reject_lh
            END AS lkh,
            CASE 
                WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN MAX(IFNULL(sap.ZQTY_SAP, 0))
                ELSE SUM(IFNULL(sap.ZQTY_SAP, 0))
            END AS sap,
            CASE 
                WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN MAX(IFNULL(sap.ZQTY_SAP, 0)) - SUM(da.act_lh + da.repair_lh + da.reject_lh)
                ELSE SUM(IFNULL(sap.ZQTY_SAP, 0)) - (da.act_lh + da.repair_lh + da.reject_lh)
            END AS gap,
            MAX(keterangan_sap) AS keterangan_sap,
            CASE 
                WHEN SUM(da.act_lh + da.repair_lh + da.reject_lh) = 0 THEN 0 
                ELSE (
                    CASE 
                        WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN MAX(sap.ZQTY_SAP) / SUM(da.act_lh + da.repair_lh + da.reject_lh)
                        ELSE SUM(sap.ZQTY_SAP) / (da.act_lh + da.repair_lh + da.reject_lh)
                    END
                ) * 100 
            END AS percentage";
        } else {
            $where = "(date BETWEEN '$start' AND '$end' AND part_rh = '$part_number' AND status = 'FP')";
            $select = "da.date, da.line_id, da.part_rh AS part_number,
            CASE 
                WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN SUM(da.act_rh + da.repair_rh + da.reject_rh)
                ELSE da.act_rh + da.repair_rh + da.reject_rh
            END AS lkh,
            CASE 
                WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN MAX(IFNULL(sap.ZQTY_SAP, 0))
                ELSE SUM(IFNULL(sap.ZQTY_SAP, 0))
            END AS sap,
            CASE 
                WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN MAX(IFNULL(sap.ZQTY_SAP, 0)) - SUM(da.act_rh + da.repair_rh + da.reject_rh)
                ELSE SUM(IFNULL(sap.ZQTY_SAP, 0)) - (da.act_rh + da.repair_rh + da.reject_rh)
            END AS gap,
            MAX(keterangan_sap) AS keterangan_sap,
            CASE 
                WHEN SUM(da.act_rh + da.repair_rh + da.reject_rh) = 0 THEN 0 
                ELSE (
                    CASE 
                        WHEN COUNT(DISTINCT da.shift) > COUNT(DISTINCT sap.ZSHIFT) THEN MAX(sap.ZQTY_SAP) / SUM(da.act_rh + da.repair_rh + da.reject_rh)
                        ELSE SUM(sap.ZQTY_SAP) / (da.act_rh + da.repair_rh + da.reject_rh)
                    END
                ) * 100 
            END AS percentage";
        }

        return $this->db->query("SELECT $select FROM display_achievement_new da
                                    LEFT JOIN achievement_kanban_stp sap ON sap.MATNR = da.part_rh AND sap.ZDATE = da.date
                                    WHERE $where 
                                    GROUP BY date, line_id;")->result();
    }

    public function insert_data_kanban($data)
    {
        $table = 'achievement_kanban_stp';

        if ($data == null) {
            return false;
        }

        $this->db->trans_start();

        $today = new DateTime();
        $three_days_ago = (clone $today)->modify('-3 days');

        // Set timezone jika diperlukan, misalnya Asia/Jakarta
        $three_days_ago = $three_days_ago->format('Y-m-d');
        $today = $today->format('Y-m-d');

        // Cek format tanggal valid dulu
        $item_date = $data['ZDATE'];
        if (!$item_date) {
            $this->db->trans_rollback();
            return false;
        }

        // Kalau tanggal di luar range 3 hari ke belakang sampai hari ini, skip insert/update
        if ($item_date < $three_days_ago || $item_date > $today) {
            $this->db->trans_rollback();
            return false;
        }

        // Cek keberadaan data di display_achievement_new (RH)
        $check_rh = $this->db->where([
            'part_rh' => $data['MATNR'],
            'date'    => $item_date,
            'status'  => 'FP'
        ])->get('display_achievement_new');

        // Cek keberadaan data di display_achievement_new (LH)
        $check_lh = $this->db->where([
            'part_lh' => $data['MATNR'],
            'date'    => $item_date,
            'status'  => 'FP'
        ])->get('display_achievement_new');
        
        if ($check_rh->num_rows() || $check_lh->num_rows()) {
            // Cek apakah data sudah ada di table kanban
            $check_table = $this->db->where([
                'MATNR'   => $data['MATNR'],
                'ZDATE'   => $item_date,
                'ZSHIFT'  => $data['ZSHIFT']
                ])->get($table);
                
            if ($check_table->num_rows()) {
                // Update existing data
                $this->db->where([
                    'MATNR'   => $data['MATNR'],
                    'ZDATE'   => $item_date,
                    'ZSHIFT'  => $data['ZSHIFT']
                ])->set([
                    'ZQTY_SAP'    => $data['ZQTY_SAP'],
                    'update_date' => date("Y-m-d H:i:s")
                ])->update($table);
            } else {
                // Insert new data
                $insert_data = [
                    'MATNR'       => $data['MATNR'],
                    'ZDATE'       => $item_date,
                    'ZSHIFT'      => $data['ZSHIFT'],
                    'ZQTY_SAP'    => $data['ZQTY_SAP'],
                    'create_date' => date("Y-m-d H:i:s")
                ];
                
                $this->db->insert($table, $insert_data);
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

    public function insert_data_kanban_wld($data)
    {
        $table = 'achievement_kanban_wld';
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            $check = $this->db->where(array('part_number' => $data['MATNR']))->get('ms_part_welding');

            if ($check->num_rows()) {
                $check_table = $this->db->where(array('MATNR' => $data['MATNR'], 'ZDATE' => date("Y-m-d", strtotime($data['ZDATE'])), 'ZSHIFT' =>  $data['ZSHIFT']))->get($table);
                if ($check_table->num_rows()) {
                    $this->db->where(array('MATNR' => $data['MATNR'], 'ZDATE' => date("Y-m-d", strtotime($data['ZDATE'])), 'ZSHIFT' => $data['ZSHIFT']))
                        ->set(array(
                            'ZQTY_SAP'  => $data['ZQTY_SAP'],
                            'update_date'       => date("Y-m-d H:i:s"),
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
}
