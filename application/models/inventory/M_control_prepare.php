<?php if (!defined('BASEPATH')) exit('No direct script allowed');


class M_control_prepare extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_shipping';
        $this->table = 'cycle';
        $this->db = $this->load->database($this->database, TRUE);
    }

    // ADM Plant 1
    public function get_p5($time_from, $time_to)
    {
        $query = $this->db->query("SELECT job_number, part_number, qty, 
    sum(case is_finish when '1' then 1 ELSE 0 END) AS scanned,
    count(is_finish) AS total,
    min(is_scan = 1) AS finish
    FROM adm_p5
    WHERE eta BETWEEN '$time_from' AND '$time_to'
    AND plan = 'DN5'
    GROUP BY job_number
    ORDER BY finish ASC, job_number ASC");
        $result = $query->result_array();
        return $result;
    }

    public function get_item($cycle, $date, $plant)
    {
        if ($plant == 'DN5') {
            $customer = 'ADM PLANT 5';
        } else if ($plant == 'DN4') {
            $customer = 'ADM PLANT 4';
        }
        $query = $this->db->query("SELECT job_number, part_number, qty, sap.etd, sap.eta,
        sum(case is_finish when '1' then 1 ELSE 0 END) AS scanned,
        count(is_finish) AS total, sap.BSTNK, sap.ACT,
        CASE WHEN sap.ACT = 1 THEN 1 ELSE MIN(is_scan = 1) END AS FINISH
        FROM adm_p5 main
        LEFT JOIN majsf_inventory.cycle_delivery_sap sap 
        ON sap.CYCLE = main.cycle 
        AND STR_TO_DATE(sap.VDATU, '%Y%m%d') = main.delivery_date
        AND LEFT(main.barcode, LENGTH(sap.BSTNK)) = sap.BSTNK
        WHERE main.cycle = '$cycle'
        AND delivery_date = '$date'
        AND main.plan = '$plant'
        AND customer = '$customer'
        GROUP BY job_number
        ORDER BY finish ASC, job_number ASC");
        $result = $query->result_array();
        return $result;
    }

    public function get_p4($time_from, $time_to)
    {
        $query = $this->db->query("SELECT job_number, part_number, qty, 
    sum(case is_finish when '1' then 1 ELSE 0 END) AS scanned,
    count(is_finish) AS total,
    min(is_scan = 1) AS finish
    FROM adm_p5
    WHERE plan = 'DN4' AND eta BETWEEN '$time_from' AND '$time_to'
    GROUP BY job_number, delivery_date
    ORDER BY finish ASC, job_number ASC");
        $result = $query->result_array();
        return $result;
    }

    public function get_cycle($time)
    {
        $query = $this->db->query("SELECT cycle from cycle WHERE time_start <= '$time' AND time_end > '$time'");
        $result = $query->row();
        return $result->cycle;
    }

    public function get_cycle_p4($time)
    {
        $query = $this->db->query("SELECT cycle from cycle WHERE time_start <= '$time' AND time_end > '$time' and customer = 'p4'");
        $result = $query->row();
        return $result ? $result->cycle : 0;
    }


    public function get_time($cycle)
    {
        $this->db->select('time_end');
        $this->db->where('cycle', $cycle);
        $query = $this->db->get($this->table);
        $result = $query->row();
        return  $result ? $result->time_end : 0;
    }
    public function get_time_p4($cycle)
    {
        $this->db->select('time_end');
        $this->db->where('cycle', $cycle);
        $query = $this->db->get($this->table);
        $result = $query->row();
        return  $result ? $result->time_end : 0;
    }

    public function get_act($time_from, $time_to, $plant)
    {
        $query = $this->db->query("SELECT job_number,
    min(is_scan = 1) AS FINISH
    FROM adm_p5
    WHERE eta BETWEEN '$time_from' AND '$time_to'
    AND plan = '$plant'
    GROUP BY job_number, delivery_date
    HAVING finish");
        $result = $query->num_rows();
        return $result;
    }

    public function get_total($time_from, $time_to)
    {
        $query = $this->db->query("SELECT COUNT(Distinct part_number) as total FROM adm_p5 WHERE eta BETWEEN '$time_from' AND '$time_to' AND plan = 'DN5'");
        $result = $query->row();
        return  $result ? $result->total : 0;
    }

    public function get_total_p4($time_from, $time_to)
    {
        $query = $this->db->query("SELECT COUNT(Distinct part_number) as total FROM adm_p5 WHERE eta BETWEEN '$time_from' AND '$time_to' AND plan = 'DN4'");
        $result = $query->row();
        return  $result ? $result->total : 0;
    }

    public function check_data()
    {
        return $this->db->query("SELECT * FROM cycle where cycle='" . $this->input->post('cycle') . "' AND  customer='" . $this->input->post('customer') . "'")->num_rows();
    }

    public function get_act_kap($cycle, $date)
    {
        $query = $this->db->query("SELECT job_number,
        CASE WHEN sap.ACT = 1 THEN 1 ELSE MIN(is_scan = 1) END AS FINISH
        FROM adm_p5 main
        LEFT JOIN majsf_inventory.cycle_delivery_sap sap ON sap.CYCLE = main.cycle
        WHERE main.cycle = '$cycle'
        AND delivery_date = '$date'
        AND main.plan = 'DN5'
        GROUP BY job_number, delivery_date
        HAVING finish");
        $result = $query->num_rows();
        return $result;
    }

    public function get_total_kap($cycle, $date)
    {
        $query = $this->db->query("SELECT COUNT(Distinct part_number) as total FROM adm_p5 WHERE cycle = '$cycle' AND delivery_date = '$date' AND plan = 'DN5'");
        $result = $query->row();
        return  $result ? $result->total : 0;
    }
    public function get_total_sap($cycle, $date)
    {
        $query = $this->db->query("SELECT COUNT(Distinct part_number) as total FROM adm_p5 WHERE cycle = '$cycle' AND delivery_date = '$date' AND plan = 'DN4'");
        $result = $query->row();
        return  $result ? $result->total : 0;
    }

    public function get_act_sap($cycle, $date)
    {
        $query = $this->db->query("SELECT job_number,
    min(is_scan = 1) AS FINISH
    FROM adm_p5
    WHERE cycle = '$cycle'
    AND delivery_date = '$date'
    AND plan = 'DN4'
    GROUP BY job_number, delivery_date
    HAVING finish");
        $result = $query->num_rows();
        return $result;
    }
    public function get_act_etd($cycle, $date)
    {
        $query = $this->db->query("SELECT
        MAX(scan_time) etd_maj
    FROM
        adm_p5
    WHERE
        cycle = '$cycle'
        AND delivery_date = '$date'
        AND plan = 'DN5'");
        $result = $query->row();
        return  $result ? $result->etd_maj : 0;
    }
    public function get_act_etd_p4($time_from, $time_to)
    {
        $query = $this->db->query("SELECT
        MAX(scan_time) etd_maj
    FROM
        adm_p5
    WHERE
    eta BETWEEN '$time_from' AND '$time_to' 
        AND plan = 'DN4'");
        $result = $query->row();
        return  $result ? $result->etd_maj : 0;
    }

    public function delete($data)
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

    // Ekspor
    public function get_ekspor()
    {
        $this->database = 'db_mkt';
        $this->my_db = $this->load->database($this->database, TRUE);

        $date = date('Y-m-d');
        $month = date('m');
        $WEEK = $this->getWeekOfMonth($date);

        // $query = $this->my_db->query("
        // SELECT ckd.*,
        //         ms.BISMT,
        //         COALESCE(scan_counts.scanned, 0) AS scanned,
        //         COUNT(ckd.PARTNO) AS total
        //     FROM ckd_schedule ckd
        //     LEFT JOIN (
        //         SELECT part_number,
        //             COUNT(*) AS scanned
        //         FROM scan_e_kanban
        //         WHERE YEAR(delivery_date) = 2024
        //         AND MONTH(delivery_date) = $month
        //         GROUP BY part_number
        //     ) scan_counts ON ckd.PARTNO = scan_counts.part_number
        //     LEFT JOIN majsf_rundown.stocks_ifp ms ON ckd.PARTNO = ms.MATNR
        //     GROUP BY ckd.PARTNO, ckd.WEEK, ms.BISMT
        //     ORDER BY ckd.WEEK
        // ");

        $query = $this->my_db->query("
        SELECT ckd.*,
        ms.BISMT,
        COALESCE(scan_counts.scanned, 0) AS scanned,
        COALESCE(scan_counts.total_e_kanban, 0) AS total,
        scan_counts.total_e_kanban
        FROM ckd_schedule ckd
        LEFT JOIN majsf_rundown.stocks_ifp ms ON ckd.PARTNO = ms.MATNR
        LEFT JOIN
        (SELECT PARTNO, COUNT(PARTNO) total_e_kanban,
            SUM(CASE WHEN is_scanned = '1' THEN 1 ELSE 0 END) AS scanned, NOMODULE
        FROM content_list
        GROUP BY PARTNO, NOMODULE) scan_counts ON ckd.NOMODULE = scan_counts.NOMODULE  AND ckd.PARTNO = scan_counts.PARTNO 
        WHERE ORDERDATE LIKE '2024-10%'
        GROUP BY PARTNO, NOMODULE, WEEK
        ORDER BY WEEK
        ");

        // Fetch results
        $results = $query->result();
        $WEEK = 1;
        // Filter results in PHP
        $filteredResults = array_filter($results, function ($item) use ($WEEK) {
            return $item->WEEK == $WEEK || $item->scanned < $item->total;
        });

        return $filteredResults;
    }

    function getWeekOfMonth($date)
    {
        // Create a DateTime object from the given date
        $datetime = new DateTime($date);

        // Get the first day of the month for the given date
        $firstDayOfMonth = new DateTime($datetime->format('Y-m-01'));

        // Calculate the week number
        $weekNumber = intval($datetime->format('W')) - intval($firstDayOfMonth->format('W')) + 1;

        // Handle cases where the first week of the month is part of the previous month
        if ($weekNumber < 1) {
            $weekNumber += intval($firstDayOfMonth->modify('-1 month')->format('t')) / 7 + 1;
        }

        return $weekNumber;
    }

    public function get_total_cycle($plant)
    {
        if ($plant == 'DN5') {
            $customer = 'ADM PLANT 5';
        } else if ($plant == 'DN4') {
            $customer = 'ADM PLANT 4';
        }
        $today = date('Ymd');
        $tomorrow = date('Ymd', strtotime('+1 day'));
        $query = $this->db->query("SELECT 
            COUNT(DISTINCT cycle) AS cycle
        FROM 
            majsf_inventory.cycle_delivery_sap
        WHERE 
            vdatu BETWEEN '$today' AND '$tomorrow'
            AND customer = '$customer';
        ");
        $result = $query->row();
        return  $result ? $result->cycle : 0;
    }

    private function get_customer_by_plant($plant)
    {
        switch (strtoupper($plant)) {
            case "PLANT1":
            case "PLANT 1":
                return 'DN1';
            case "PLANT4":
            case "PLANT 4":
            case "SAP":
                return 'DN4';
            case "PLANT5":
            case "PLANT 5":
            case "KAP":
                return 'DN5';
            case "TMMIN":
                return 'TMMIN';
            case "MMKI":
                return 'MMKI';
                break;
            case "MKM":
                return 'MKM';
                break;
            case "HMMI":
                return 'HMMI';
            default:
                return '';
        }
    }

    public function get_mieruka($cycle, $date, $plant)
    {
        $customer = $this->get_customer_by_plant($plant);

        $query = $this->db->query("SELECT
            job_number,
            part_number,
            qty,
            sap.eta, SUM(
                CASE is_finish WHEN '1' THEN 1 ELSE 0 END
            ) AS scanned, COUNT(is_finish) AS total,
            sap.BSTNK,
            sap.ACT,
            CASE WHEN sap.ACT = 1 THEN 1 ELSE MIN(is_scan = 1) END AS FINISH
        FROM
            adm_p5 main
        LEFT JOIN majsf_inventory.cycle_delivery_sap sap ON sap.CYCLE = main.cycle AND STR_TO_DATE(sap.VDATU, '%Y%m%d') = main.delivery_date AND
        LEFT(
                main.barcode, LENGTH(sap.BSTNK)
            ) = sap.BSTNK
        WHERE
            main.cycle = '$cycle' AND main.delivery_date = '$date' AND main.plan = '$customer'
        GROUP BY
            job_number
        ORDER BY FINISH ASC,
            job_number ASC");
        $result = $query->result_array();
        return $result;
    }

    public function get_total_item($cycle, $date, $plant)
    {
        $customer = $this->get_customer_by_plant($plant);

        $query = $this->db->query("SELECT COUNT(Distinct part_number) as total FROM adm_p5 WHERE cycle = '$cycle' AND delivery_date = '$date' AND plan = '$customer'");
        $result = $query->row();
        return  $result ? $result->total : 0;
    }

    public function get_act_item($cycle, $date, $plant)
    {
        $customer = $this->get_customer_by_plant($plant);

        $query = $this->db->query("SELECT job_number,
            min(is_scan = 1) AS FINISH
            FROM adm_p5
            WHERE cycle = '$cycle'
            AND delivery_date = '$date'
            AND plan = '$customer'
            GROUP BY job_number, delivery_date
            HAVING finish");
        $result = $query->num_rows();
        return $result;
    }

    public function get_total_cycle_delivery($plant)
    {
        $customer = '';
        switch (strtoupper($plant)) {
            case "PLANT1":
            case "PLANT 1":
                $customer = 'ADM PLANT 1';
                break;
            case "PLANT4":
            case "PLANT 4":
            case "SAP":
                $customer = 'ADM PLANT 4';
                break;
            case "PLANT5":
            case "PLANT 5":
            case "KAP":
                $customer = 'ADM PLANT 5';
                break;
            case "TMMIN":
                $customer = 'TMMIN';
                break;
            case "MMKI":
                $customer = 'MMKI';
                break;
            case "MKM":
                $customer = 'MKM';
                break;
            case "HMMI":
                $customer = 'HMMI';
                break;
            default:
                $customer = '';
        }

        $date = date('Ymd');

        $query = $this->db->query("SELECT COUNT(distinct cycle) cycle FROM majsf_inventory.cycle_delivery_sap WHERE vdatu =$date AND customer = '$customer'");
        $result = $query->row();
        return  $result ? $result->cycle : 0;
    }

    public function get_time_delivery($cycle, $plant)
    {
        $customer = '';
        switch (strtoupper($plant)) {
            case "PLANT1":
            case "PLANT 1":
                $customer = 'ADM PLANT 1';
                break;
            case "PLANT4":
            case "PLANT 4":
            case "SAP":
                $customer = 'ADM PLANT 4';
                break;
            case "PLANT5":
            case "PLANT 5":
            case "KAP":
                $customer = 'ADM PLANT 5';
                break;
            case "TMMIN":
                $customer = 'TMMIN';
                break;
            case "MMKI":
                $customer = 'MMKI';
                break;
            case "MKM":
                $customer = 'MKM';
                break;
            case "HMMI":
                $customer = 'HMMI';
                break;
            default:
                $customer = '';
        }

        $date = date('Ymd');

        $query = $this->db->query("SELECT MAX(ETA) plan_eta, ETD plan_etd FROM majsf_inventory.cycle_delivery_sap WHERE VDATU = '$date' AND cycle = '$cycle' AND customer = '$customer'");
        $result = $query->result_array();
        return $result;
    }
    public function get_mieruka_sap($cycle, $date, $plant)
    {
        $customer = $this->get_customer_by_plant($plant);
        $formattedDate = date('Ymd', strtotime($date));
        
        $query = $this->db->query("
        SELECT *, CASE WHEN LFIMG = KWMENG THEN 1 END AS FINISH FROM majsf_inventory.mieruka_delivery
        WHERE
            CYCLE = '$cycle' 
            AND VDATU = '$formattedDate' 
            AND CUSTOMER = '$customer'
            GROUP BY MATNR
            ORDER BY FINISH
        ");
        $result = $query->result_array();
        return $result;
    }
}
