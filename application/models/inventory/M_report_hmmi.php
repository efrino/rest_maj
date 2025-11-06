<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_report_hmmi extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'tour_plan';
        $this->key =  'date';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function upload_report_hmmi($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();

        foreach ($data as $item) {
            $check = $this->db->where(array($this->key => $item['date'], 'part_number' => $item['part_number']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->update($this->table, array(
                    'part_number' => $item['part_number'], 
                    'date' => $item['date'], 
                    'rit1' => $item['rit1'], 
                    'rit2' => $item['rit2'], 
                    'rit3' => $item['rit3'], 
                    'rit4' => $item['rit4'], 
                    'rit5' => $item['rit5'], 
                    'rit6' => $item['rit6'], 
                    'rit7' => $item['rit7'], 
                    'rit8' => $item['rit8'], 
                    'rit9' => $item['rit9'], 
                    'rit10' => $item['rit10'], 
                    'rit11' => $item['rit11'],
                    'total_plan' => $item['total_plan'],
                    'update_date' => date("Y-m-d H:i:s") 
            ), array($this->key => $item['date'], 'part_number' => $item['part_number']));
            } else {
                $this->db->insert($this->table, $item);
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

    public function last_data() {
        // return $this->db->query("SELECT * FROM tour_plan WHERE WEEKOFYEAR(DATE)=WEEKOFYEAR(NOW())");
        // return $this->db->query('SELECT * FROM tour_plan WHERE  DATE_DIFF(day, my_date_column, GET_DATE()) <= 3');

        // return $this->db->query("SELECT * FROM tour_plan WHERE tgl >=  DATE_FORMAT(NOW() - INTERVAL 2 DAY, '%Y-%m-%d')")->result();
        return $this->db->query("SELECT part_hmmi.part_number, part_hmmi.part_name, part_hmmi.process, part_hmmi.qty_snp,
        SUM( IF( Day(date) = DATE_FORMAT(now(), '%d'), total_plan, 0) ) AS date_now,
        SUM( IF( Day(date) = DATE_FORMAT(NOW() - INTERVAL 1 DAY, '%d') , total_plan, 0) ) AS date_yesterday,
        SUM( IF( Day(date) = DATE_FORMAT(NOW() - INTERVAL 2 DAY, '%d') , total_plan, 0) ) AS date_yesterday1,
            SUM( IF( Day(date) = DATE_FORMAT(now(), '%d'), total_plan, 0) + 
                IF( Day(date) = DATE_FORMAT(NOW() - INTERVAL 1 DAY, '%d') , total_plan, 0) + 
                IF( Day(date) = DATE_FORMAT(NOW() - INTERVAL 2 DAY, '%d') , total_plan, 0) ) AS total_order, 
            (total_delivery - SUM(IF( Day(date) = DATE_FORMAT(now(), '%d'), total_plan, 0) +  
                IF( Day(date) = DATE_FORMAT(NOW() - INTERVAL 1 DAY, '%d') , total_plan, 0) + 
                IF( Day(date) = DATE_FORMAT(NOW() - INTERVAL 2 DAY, '%d') , total_plan, 0))) as blc_qty, 
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit1, NULL)) as rit1,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit2, NULL)) as rit2,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit3, NULL)) as rit3,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit4, NULL)) as rit4,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit5, NULL)) as rit5,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit6, NULL)) as rit6,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit7, NULL)) as rit7,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit8, NULL)) as rit8,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit9, NULL)) as rit9,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit10, NULL)) as rit10,
             MAX(IF(Day(date) = DATE_FORMAT(now(), '%d'), rit11, NULL)) as rit11
        from part_hmmi
        LEFT JOIN tour_plan 
        ON part_hmmi.part_number = tour_plan.part_number
        GROUP BY part_number")->result();

        
    }

}
