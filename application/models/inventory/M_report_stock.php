<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_report_stock extends BD_Model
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

    public function get_data_period($where)
    {
        return $this->db->query("SELECT  part_number, stock_awal, date,
        SUM( IF( DAY(DATE) = 01, in_qty, 0) ) AS in_01,
        SUM( IF( DAY(DATE) = 01, out_qty, 0) ) AS out_01,  
        SUM( IF( DAY(DATE) = 01, out_qty_lh, 0) ) AS out_lh_01,  
        SUM( IF( DAY(DATE) = 01, out_qty_lh_2, 0) ) AS out_2_01,  
        SUM( IF( DAY(DATE) = 01, stock_akhir, 0) ) AS stock_akhir_01,  
        SUM( IF( DAY(DATE) = 02, in_qty, 0) ) AS in_02,
        SUM( IF( DAY(DATE) = 02, out_qty, 0) ) AS out_02,  
        SUM( IF( DAY(DATE) = 02, stock_akhir, 0) ) AS stock_akhir_02,
        SUM( IF( DAY(DATE) = 02, out_qty_lh, 0) ) AS out_lh_02,  
        SUM( IF( DAY(DATE) = 02, out_qty_lh_2, 0) ) AS out_2_02,    
        SUM( IF( DAY(DATE) = 03, in_qty, 0) ) AS in_03,
        SUM( IF( DAY(DATE) = 03, out_qty, 0) ) AS out_03,  
        SUM( IF( DAY(DATE) = 03, out_qty_lh, 0) ) AS out_lh_03,  
        SUM( IF( DAY(DATE) = 03, out_qty_lh_2, 0) ) AS out_2_03,  
        SUM( IF( DAY(DATE) = 03, stock_akhir, 0) ) AS stock_akhir_03,  
        SUM( IF( DAY(DATE) = 04, in_qty, 0) ) AS in_04,
        SUM( IF( DAY(DATE) = 04, out_qty, 0) ) AS out_04,  
        SUM( IF( DAY(DATE) = 04, out_qty_lh, 0) ) AS out_lh_04,  
        SUM( IF( DAY(DATE) = 04, out_qty_lh_2, 0) ) AS out_2_04,  
        SUM( IF( DAY(DATE) = 04, stock_akhir, 0) ) AS stock_akhir_04,  
        SUM( IF( DAY(DATE) = 05, in_qty, 0) ) AS in_05,
        SUM( IF( DAY(DATE) = 05, out_qty, 0) ) AS out_05,  
        SUM( IF( DAY(DATE) = 05, out_qty_lh, 0) ) AS out_lh_05,  
        SUM( IF( DAY(DATE) = 05, out_qty_lh_2, 0) ) AS out_2_05,  
        SUM( IF( DAY(DATE) = 05, stock_akhir, 0) ) AS stock_akhir_05,  
        SUM( IF( DAY(DATE) = 06, in_qty, 0) ) AS in_06,
        SUM( IF( DAY(DATE) = 06, out_qty, 0) ) AS out_06,  
        SUM( IF( DAY(DATE) = 06, out_qty_lh, 0) ) AS out_lh_06,  
        SUM( IF( DAY(DATE) = 06, out_qty_lh_2, 0) ) AS out_2_06,  
        SUM( IF( DAY(DATE) = 06, stock_akhir, 0) ) AS stock_akhir_06,   
        SUM( IF( DAY(DATE) = 07, in_qty, 0) ) AS in_07,
        SUM( IF( DAY(DATE) = 07, out_qty, 0) ) AS out_07,  
        SUM( IF( DAY(DATE) = 07, out_qty_lh, 0) ) AS out_lh_07,  
        SUM( IF( DAY(DATE) = 07, out_qty_lh_2, 0) ) AS out_2_07,  
        SUM( IF( DAY(DATE) = 07, stock_akhir, 0) ) AS stock_akhir_07,  
        SUM( IF( DAY(DATE) = 08, in_qty, 0) ) AS in_08,
        SUM( IF( DAY(DATE) = 08, out_qty, 0) ) AS out_08,  
        SUM( IF( DAY(DATE) = 08, out_qty_lh, 0) ) AS out_lh_08,  
        SUM( IF( DAY(DATE) = 08, out_qty_lh_2, 0) ) AS out_2_08,  
        SUM( IF( DAY(DATE) = 08, stock_akhir, 0) ) AS stock_akhir_08,  
        SUM( IF( DAY(DATE) = 09, in_qty, 0) ) AS in_09,
        SUM( IF( DAY(DATE) = 09, out_qty, 0) ) AS out_09,  
        SUM( IF( DAY(DATE) = 09, out_qty_lh, 0) ) AS out_lh_09,  
        SUM( IF( DAY(DATE) = 09, out_qty_lh_2, 0) ) AS out_2_09,  
        SUM( IF( DAY(DATE) = 09, stock_akhir, 0) ) AS stock_akhir_09,    
        SUM( IF( DAY(DATE) = 10, in_qty, 0) ) AS in_10,
        SUM( IF( DAY(DATE) = 10, out_qty, 0) ) AS out_10,  
        SUM( IF( DAY(DATE) = 10, out_qty_lh, 0) ) AS out_lh_10,  
        SUM( IF( DAY(DATE) = 10, out_qty_lh_2, 0) ) AS out_2_10,  
        SUM( IF( DAY(DATE) = 10, stock_akhir, 0) ) AS stock_akhir_10,  
        SUM( IF( DAY(DATE) = 11, in_qty, 0) ) AS in_11,
        SUM( IF( DAY(DATE) = 11, out_qty, 0) ) AS out_11,  
        SUM( IF( DAY(DATE) = 11, out_qty_lh, 0) ) AS out_lh_11,  
        SUM( IF( DAY(DATE) = 11, out_qty_lh_2, 0) ) AS out_2_11,  
        SUM( IF( DAY(DATE) = 11, stock_akhir, 0) ) AS stock_akhir_11,   
        SUM( IF( DAY(DATE) = 12, in_qty, 0) ) AS in_12,
        SUM( IF( DAY(DATE) = 12, out_qty, 0) ) AS out_12,
        SUM( IF( DAY(DATE) = 12, out_qty_lh, 0) ) AS out_lh_12,  
        SUM( IF( DAY(DATE) = 12, out_qty_lh_2, 0) ) AS out_2_12,    
        SUM( IF( DAY(DATE) = 12, stock_akhir, 0) ) AS stock_akhir_12,  
        SUM( IF( DAY(DATE) = 13, in_qty, 0) ) AS in_13,
        SUM( IF( DAY(DATE) = 13, out_qty, 0) ) AS out_13,
        SUM( IF( DAY(DATE) = 13, out_qty_lh, 0) ) AS out_lh_13,  
        SUM( IF( DAY(DATE) = 13, out_qty_lh_2, 0) ) AS out_2_13,    
        SUM( IF( DAY(DATE) = 13, stock_akhir, 0) ) AS stock_akhir_13,  
        SUM( IF( DAY(DATE) = 14, in_qty, 0) ) AS in_14,
        SUM( IF( DAY(DATE) = 14, out_qty, 0) ) AS out_14, 
        SUM( IF( DAY(DATE) = 14, out_qty_lh, 0) ) AS out_lh_14,  
        SUM( IF( DAY(DATE) = 14, out_qty_lh_2, 0) ) AS out_2_14,   
        SUM( IF( DAY(DATE) = 14, stock_akhir, 0) ) AS stock_akhir_14,    
        SUM( IF( DAY(DATE) = 15, in_qty, 0) ) AS in_15,
        SUM( IF( DAY(DATE) = 15, out_qty, 0) ) AS out_15, 
        SUM( IF( DAY(DATE) = 15, out_qty_lh, 0) ) AS out_lh_15,  
        SUM( IF( DAY(DATE) = 15, out_qty_lh_2, 0) ) AS out_2_15,   
        SUM( IF( DAY(DATE) = 15, stock_akhir, 0) ) AS stock_akhir_15,  
        SUM( IF( DAY(DATE) = 16, in_qty, 0) ) AS in_16,
        SUM( IF( DAY(DATE) = 16, out_qty, 0) ) AS out_16, 
        SUM( IF( DAY(DATE) = 16, out_qty_lh, 0) ) AS out_lh_16,  
        SUM( IF( DAY(DATE) = 16, out_qty_lh_2, 0) ) AS out_2_16,   
        SUM( IF( DAY(DATE) = 16, stock_akhir, 0) ) AS stock_akhir_16,  
        SUM( IF( DAY(DATE) = 17, in_qty, 0) ) AS in_17,
        SUM( IF( DAY(DATE) = 17, out_qty, 0) ) AS out_17, 
        SUM( IF( DAY(DATE) = 17, out_qty_lh, 0) ) AS out_lh_17,  
        SUM( IF( DAY(DATE) = 17, out_qty_lh_2, 0) ) AS out_2_17,   
        SUM( IF( DAY(DATE) = 17, stock_akhir, 0) ) AS stock_akhir_17,  
        SUM( IF( DAY(DATE) = 18, in_qty, 0) ) AS in_18,
        SUM( IF( DAY(DATE) = 18, out_qty, 0) ) AS out_18,
        SUM( IF( DAY(DATE) = 18, out_qty_lh, 0) ) AS out_lh_18,  
        SUM( IF( DAY(DATE) = 18, out_qty_lh_2, 0) ) AS out_2_18,    
        SUM( IF( DAY(DATE) = 18, stock_akhir, 0) ) AS stock_akhir_18,  
        SUM( IF( DAY(DATE) = 19, in_qty, 0) ) AS in_19,
        SUM( IF( DAY(DATE) = 19, out_qty, 0) ) AS out_19,
        SUM( IF( DAY(DATE) = 19, out_qty_lh, 0) ) AS out_lh_19,  
        SUM( IF( DAY(DATE) = 19, out_qty_lh_2, 0) ) AS out_2_19,    
        SUM( IF( DAY(DATE) = 19, stock_akhir, 0) ) AS stock_akhir_19,  
        SUM( IF( DAY(DATE) = 20, in_qty, 0) ) AS in_20,
        SUM( IF( DAY(DATE) = 20, out_qty, 0) ) AS out_20, 
        SUM( IF( DAY(DATE) = 20, out_qty_lh, 0) ) AS out_lh_20,  
        SUM( IF( DAY(DATE) = 20, out_qty_lh_2, 0) ) AS out_2_20,   
        SUM( IF( DAY(DATE) = 20, stock_akhir, 0) ) AS stock_akhir_20,    
        SUM( IF( DAY(DATE) = 21, in_qty, 0) ) AS in_21,
        SUM( IF( DAY(DATE) = 21, out_qty, 0) ) AS out_21,
        SUM( IF( DAY(DATE) = 21, out_qty_lh, 0) ) AS out_lh_21,  
        SUM( IF( DAY(DATE) = 21, out_qty_lh_2, 0) ) AS out_2_21,    
        SUM( IF( DAY(DATE) = 21, stock_akhir, 0) ) AS stock_akhir_21,  
        SUM( IF( DAY(DATE) = 22, in_qty, 0) ) AS in_22,
        SUM( IF( DAY(DATE) = 22, out_qty, 0) ) AS out_22,
        SUM( IF( DAY(DATE) = 22, out_qty_lh, 0) ) AS out_lh_22,  
        SUM( IF( DAY(DATE) = 22, out_qty_lh_2, 0) ) AS out_2_22,    
        SUM( IF( DAY(DATE) = 22, stock_akhir, 0) ) AS stock_akhir_22,  
        SUM( IF( DAY(DATE) = 23, in_qty, 0) ) AS in_23,
        SUM( IF( DAY(DATE) = 23, out_qty, 0) ) AS out_23,  
        SUM( IF( DAY(DATE) = 23, out_qty_lh, 0) ) AS out_lh_23,  
        SUM( IF( DAY(DATE) = 23, out_qty_lh_2, 0) ) AS out_2_23,  
        SUM( IF( DAY(DATE) = 23, stock_akhir, 0) ) AS stock_akhir_23,  
        SUM( IF( DAY(DATE) = 24, in_qty, 0) ) AS in_24,
        SUM( IF( DAY(DATE) = 24, out_qty, 0) ) AS out_24, 
        SUM( IF( DAY(DATE) = 24, out_qty_lh, 0) ) AS out_lh_24,  
        SUM( IF( DAY(DATE) = 24, out_qty_lh_2, 0) ) AS out_2_24,   
        SUM( IF( DAY(DATE) = 24, stock_akhir, 0) ) AS stock_akhir_24,  
        SUM( IF( DAY(DATE) = 25, in_qty, 0) ) AS in_25,
        SUM( IF( DAY(DATE) = 25, out_qty, 0) ) AS out_25,
        SUM( IF( DAY(DATE) = 25, out_qty_lh, 0) ) AS out_lh_25,  
        SUM( IF( DAY(DATE) = 25, out_qty_lh_2, 0) ) AS out_2_25,    
        SUM( IF( DAY(DATE) = 25, stock_akhir, 0) ) AS stock_akhir_25,  
        SUM( IF( DAY(DATE) = 26, in_qty, 0) ) AS in_26,
        SUM( IF( DAY(DATE) = 26, out_qty, 0) ) AS out_26, 
        SUM( IF( DAY(DATE) = 26, out_qty_lh, 0) ) AS out_lh_26,  
        SUM( IF( DAY(DATE) = 26, out_qty_lh_2, 0) ) AS out_2_26,   
        SUM( IF( DAY(DATE) = 26, stock_akhir, 0) ) AS stock_akhir_26,   
        SUM( IF( DAY(DATE) = 27, in_qty, 0) ) AS in_27,
        SUM( IF( DAY(DATE) = 27, out_qty, 0) ) AS out_27, 
        SUM( IF( DAY(DATE) = 27, out_qty_lh, 0) ) AS out_lh_27,  
        SUM( IF( DAY(DATE) = 27, out_qty_lh_2, 0) ) AS out_2_27,   
        SUM( IF( DAY(DATE) = 27, stock_akhir, 0) ) AS stock_akhir_27,  
        SUM( IF( DAY(DATE) = 28, in_qty, 0) ) AS in_28,
        SUM( IF( DAY(DATE) = 28, out_qty, 0) ) AS out_28,
        SUM( IF( DAY(DATE) = 28, out_qty_lh, 0) ) AS out_lh_28,  
        SUM( IF( DAY(DATE) = 28, out_qty_lh_2, 0) ) AS out_2_28,    
        SUM( IF( DAY(DATE) = 28, stock_akhir, 0) ) AS stock_akhir_28,  
        SUM( IF( DAY(DATE) = 29, in_qty, 0) ) AS in_29,
        SUM( IF( DAY(DATE) = 29, out_qty, 0) ) AS out_29,
        SUM( IF( DAY(DATE) = 29, out_qty_lh, 0) ) AS out_lh_29,  
        SUM( IF( DAY(DATE) = 29, out_qty_lh_2, 0) ) AS out_2_29,    
        SUM( IF( DAY(DATE) = 29, stock_akhir, 0) ) AS stock_akhir_29,   
        SUM( IF( DAY(DATE) = 30, in_qty, 0) ) AS in_30,
        SUM( IF( DAY(DATE) = 30, out_qty, 0) ) AS out_30,
        SUM( IF( DAY(DATE) = 30, out_qty_lh, 0) ) AS out_lh_30,  
        SUM( IF( DAY(DATE) = 30, out_qty_lh_2, 0) ) AS out_2_30,    
        SUM( IF( DAY(DATE) = 30, stock_akhir, 0) ) AS stock_akhir_30,  
        SUM( IF( DAY(DATE) = 31, in_qty, 0) ) AS in_31,
        SUM( IF( DAY(DATE) = 31, out_qty, 0) ) AS out_31, 
        SUM( IF( DAY(DATE) = 31, out_qty_lh, 0) ) AS out_lh_31,  
        SUM( IF( DAY(DATE) = 31, out_qty_lh_2, 0) ) AS out_2_31,   
        SUM( IF( DAY(DATE) = 31, stock_akhir, 0) ) AS stock_akhir_31  
        FROM report_blank_sum
        WHERE period = '$where'
        GROUP BY part_number")->result();
    }

    public function get_in_blank_rh($period)
    {
        return $this->db->query("SELECT SUM(act_rh) as in_qty,
        part_rh as part_number, date
        FROM  display_achievement_new
        WHERE STATUS = 'BL' AND date LIKE '$period'
        GROUP BY part_rh, date")->result();
    }

    public function get_in_blank_lh($period)
    {
        return $this->db->query("SELECT SUM(act_lh) as in_qty,
        part_lh as part_number, date
        FROM  display_achievement_new
        WHERE STATUS = 'BL' AND date LIKE '$period' AND part_lh <> ''
        GROUP BY part_lh, date")->result();
    }

    public function get_in_ifp_rh($period)
    {
        return $this->db->query("SELECT SUM(act_rh) as in_qty,
        part_rh as part_number, date
        FROM  display_achievement_new
        WHERE STATUS = 'FP' AND date LIKE '$period'
        GROUP BY part_rh, date")->result();
    }

    public function get_in_ifp_lh($period)
    {
        return $this->db->query("SELECT SUM(act_lh) as in_qty,
        part_lh as part_number, date
        FROM  display_achievement_new
        WHERE STATUS = 'FP' AND date LIKE '$period' AND part_lh <> ''
        GROUP BY part_lh, date")->result();
    }

    public function get_out_rh($period)
    {
        return $this->db->query("SELECT SUM(act_rh) as out_qty,
        part_rh as part_number, date
        FROM  display_achievement_new
        WHERE STATUS = 'FP' AND date LIKE '$period'
        GROUP BY   part_rh, date")->result();
    }

    public function get_out_lh($period)
    {
        return $this->db->query("SELECT SUM(act_lh) as out_qty,
        part_lh as part_number, date
        FROM  display_achievement_new
        WHERE STATUS = 'FP' AND date LIKE '$period' AND part_lh <> ''
        GROUP BY   part_lh, date")->result();
    }

    public function update_out($data = null, $period)
    {
        if ($data == null) {
            return false;
        }
        $period = substr($period, 0, 7);
        $period = str_replace($period[4], '', $period);
        $this->db->trans_start();
        foreach ($data as $item) {
            $data['period'] = $period;
            $check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'period' => $period))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'period' => $period))
                    ->set(array(
                        'out_qty'  => $data['out_qty'],
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $data);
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

    public function update_out_lh($data = null, $period)
    {
        if ($data == null) {
            return false;
        }
        $period = substr($period, 0, 7);
        $period = str_replace($period[4], '', $period);
        $this->db->trans_start();
        foreach ($data as $item) {
            $data['period'] = $period;
            $check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'period' => $period))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'period' => $period))
                    ->set(array(
                        'out_qty_lh'  => $data['out_qty_lh'],
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $data);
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

    public function update_out_lh_2($data = null, $period)
    {
        if ($data == null) {
            return false;
        }
        $period = substr($period, 0, 7);
        $period = str_replace($period[4], '', $period);
        $this->db->trans_start();
        foreach ($data as $item) {
            $data['period'] = $period;
            $check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'period' => $period))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'period' => $period))
                    ->set(array(
                        'out_qty_lh_2'  => $data['out_qty_lh_2'],
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $data);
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

    public function update_in($data = null, $period)
    {
        if ($data == null) {
            return false;
        }

        $period = substr($period, 0, 7);
        $period = str_replace($period[4], '', $period);

        $this->db->trans_start();
        foreach ($data as $item) {
            $item->period = $period;
            $check = $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date))
                    ->set(array(
                        'in_qty'        => $item->in_qty,
                        'update_date'   => date("Y-m-d H:i:s"),
                    ))->update($this->table);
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

    public function update_ifp_out($data = null, $period)
    {
        if ($data == null) {
            return false;
        }
        $period = substr($period, 0, 7);
        $period = str_replace($period[4], '', $period);
        $this->db->trans_start();
        foreach ($data as $item) {
            $item->period = $period;
            $check = $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $period))->get($this->table_ifp);

            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $period))
                    ->set(array(
                        'out_qty'  => $item->out_qty,
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table_ifp);
            } else {
                $this->db->insert($this->table_ifp, $item);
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

    public function update_ifp_in($data = null, $period)
    {
        if ($data == null) {
            return false;
        }

        $period = substr($period, 0, 7);
        $period = str_replace($period[4], '', $period);

        $this->db->trans_start();
        foreach ($data as $item) {
            $item->period = $period;
            $check = $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $item->period))->get($this->table_ifp);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $item->period))
                    ->set(array(
                        'in_qty'        => $item->in_qty,
                        'update_date'   => date("Y-m-d H:i:s"),
                    ))->update($this->table_ifp);
            } else {
                $this->db->insert($this->table_ifp, $item);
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

    public function update_stock($data = null)
    {
        if ($data == null) {
            return false;
        }
        // var_dump($data);
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $item->period))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $item->period))
                    ->set(array(
                        'stock_akhir'  => $item->stock_awal + $item->in_qty - $item->out_qty - $item->out_qty_lh - $item->out_qty_lh_2,
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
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

    public function update_stock_ifp($data = null)
    {
        if ($data == null) {
            return false;
        }
        // var_dump($data);
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $item->period))->get($this->table_ifp);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item->part_number, 'date' => $item->date, 'period' => $item->period))
                    ->set(array(
                        'stock_akhir'  => $item->stock_awal + $item->in_qty - $item->out_qty,
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table_ifp);
            } else {
                $this->db->insert($this->table_ifp, $item);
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

    public function get_data_all($value = "", $key = "", $where = null)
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

    public function get_data_ifp($value = "", $key = "", $where = null)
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
        $res = $this->my_db->get($this->table_ifp);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }


    // public function update_data_stock($socket = true, $date)
    // {
    //     $dateShift = array(
    //         'date' => $date,
    //         'period' => substr($date, 0, 7)
    //     );
    //     $this->db->trans_start();
    //     $this->db->query('CALL update_data_stock(?,?)', $dateShift);
    //     if ($this->db->trans_status() === FALSE) {
    //         $this->db->trans_rollback();
    //         return false;
    //     } else {
    //         $this->db->trans_commit();
    //         // if ($socket) {
    //         //     $client = new Client(new Version2X(config_item('socket_io')));
    //         //     $client->initialize();
    //         //     try {
    //         //         $client->emit('updateAllEmit', ['app' => 'inventory-dashboard']);
    //         //     } catch (ServerConnectionFailureException $e) {
    //         //     } catch (\Exception $e) {
    //         //     }
    //         //     $client->close();
    //         // }
    //         return true;
    //     }
    // }

    public function get_pcs_period($period)
    {
        return $this->db->query("SELECT part_rh, part_lh,
        SUM( IF( DAY(DATE) = 01, lot_rh, 0) ) AS lot_01,
        SUM( IF( DAY(DATE) = 01, act_rh, 0) ) AS act_01,
		SUM( IF( DAY(DATE) = 01, act_rh - lot_rh, 0) ) AS total_01,    
        SUM( IF( DAY(DATE) = 01, lot_lh, 0) ) AS lot_lh_01,
        SUM( IF( DAY(DATE) = 01, act_lh, 0) ) AS act_lh_01,
		SUM( IF( DAY(DATE) = 01, act_lh - lot_lh, 0) ) AS total_lh_01,    
        SUM( IF( DAY(DATE) = 02, lot_rh, 0) ) AS lot_02,
        SUM( IF( DAY(DATE) = 02, act_rh, 0) ) AS act_02,
		SUM( IF( DAY(DATE) = 02, act_rh - lot_rh, 0) ) AS total_02,    
        SUM( IF( DAY(DATE) = 02, lot_lh, 0) ) AS lot_lh_02,
        SUM( IF( DAY(DATE) = 02, act_lh, 0) ) AS act_lh_02,
		SUM( IF( DAY(DATE) = 02, act_lh - lot_lh, 0) ) AS total_lh_02,    
        SUM( IF( DAY(DATE) = 03, lot_rh, 0) ) AS lot_03,
        SUM( IF( DAY(DATE) = 03, act_rh, 0) ) AS act_03,
		SUM( IF( DAY(DATE) = 03, act_rh - lot_rh, 0) ) AS total_03,    
        SUM( IF( DAY(DATE) = 03, lot_lh, 0) ) AS lot_lh_03,
        SUM( IF( DAY(DATE) = 03, act_lh, 0) ) AS act_lh_03,
		SUM( IF( DAY(DATE) = 03, act_lh - lot_lh, 0) ) AS total_lh_03,    
        SUM( IF( DAY(DATE) = 04, lot_rh, 0) ) AS lot_04,
        SUM( IF( DAY(DATE) = 04, act_rh, 0) ) AS act_04,
		SUM( IF( DAY(DATE) = 04, act_rh - lot_rh, 0) ) AS total_04,    
        SUM( IF( DAY(DATE) = 04, lot_lh, 0) ) AS lot_lh_04,
        SUM( IF( DAY(DATE) = 04, act_lh, 0) ) AS act_lh_04,
		SUM( IF( DAY(DATE) = 04, act_lh - lot_lh, 0) ) AS total_lh_04,    
        SUM( IF( DAY(DATE) = 05, lot_rh, 0) ) AS lot_05,
        SUM( IF( DAY(DATE) = 05, act_rh, 0) ) AS act_05,
		SUM( IF( DAY(DATE) = 05, act_rh - lot_rh, 0) ) AS total_05,    
        SUM( IF( DAY(DATE) = 05, lot_lh, 0) ) AS lot_lh_05,
        SUM( IF( DAY(DATE) = 05, act_lh, 0) ) AS act_lh_05,
		SUM( IF( DAY(DATE) = 05, act_lh - lot_lh, 0) ) AS total_lh_05,    
        SUM( IF( DAY(DATE) = 06, lot_rh, 0) ) AS lot_06,
        SUM( IF( DAY(DATE) = 06, act_rh, 0) ) AS act_06,
		SUM( IF( DAY(DATE) = 06, act_rh - lot_rh, 0) ) AS total_06,    
        SUM( IF( DAY(DATE) = 06, lot_lh, 0) ) AS lot_lh_06,
        SUM( IF( DAY(DATE) = 06, act_lh, 0) ) AS act_lh_06,
		SUM( IF( DAY(DATE) = 06, act_lh - lot_lh, 0) ) AS total_lh_06,    
        SUM( IF( DAY(DATE) = 07, lot_rh, 0) ) AS lot_07,
        SUM( IF( DAY(DATE) = 07, act_rh, 0) ) AS act_07,
		SUM( IF( DAY(DATE) = 07, act_rh - lot_rh, 0) ) AS total_07,    
        SUM( IF( DAY(DATE) = 07, lot_lh, 0) ) AS lot_lh_07,
        SUM( IF( DAY(DATE) = 07, act_lh, 0) ) AS act_lh_07,
		SUM( IF( DAY(DATE) = 07, act_lh - lot_lh, 0) ) AS total_lh_07,    
        SUM( IF( DAY(DATE) = 08, lot_rh, 0) ) AS lot_08,
        SUM( IF( DAY(DATE) = 08, act_rh, 0) ) AS act_08,
		SUM( IF( DAY(DATE) = 08, act_rh - lot_rh, 0) ) AS total_08,    
        SUM( IF( DAY(DATE) = 08, lot_lh, 0) ) AS lot_lh_08,
        SUM( IF( DAY(DATE) = 08, act_lh, 0) ) AS act_lh_08,
		SUM( IF( DAY(DATE) = 08, act_lh - lot_lh, 0) ) AS total_lh_08,    
        SUM( IF( DAY(DATE) = 09, lot_rh, 0) ) AS lot_09,
        SUM( IF( DAY(DATE) = 09, act_rh, 0) ) AS act_09,
		SUM( IF( DAY(DATE) = 09, act_rh - lot_rh, 0) ) AS total_09,    
        SUM( IF( DAY(DATE) = 09, lot_lh, 0) ) AS lot_lh_09,
        SUM( IF( DAY(DATE) = 09, act_lh, 0) ) AS act_lh_09,
		SUM( IF( DAY(DATE) = 09, act_lh - lot_lh, 0) ) AS total_lh_09,    
        SUM( IF( DAY(DATE) = 10, lot_rh, 0) ) AS lot_10,
        SUM( IF( DAY(DATE) = 10, act_rh, 0) ) AS act_10,
		SUM( IF( DAY(DATE) = 10, act_rh - lot_rh, 0) ) AS total_10,    
        SUM( IF( DAY(DATE) = 10, lot_lh, 0) ) AS lot_lh_10,
        SUM( IF( DAY(DATE) = 10, act_lh, 0) ) AS act_lh_10,
		SUM( IF( DAY(DATE) = 10, act_lh - lot_lh, 0) ) AS total_lh_10,    
        SUM( IF( DAY(DATE) = 11, lot_rh, 0) ) AS lot_11,
        SUM( IF( DAY(DATE) = 11, act_rh, 0) ) AS act_11,
		SUM( IF( DAY(DATE) = 11, act_rh - lot_rh, 0) ) AS total_11,    
        SUM( IF( DAY(DATE) = 11, lot_lh, 0) ) AS lot_lh_11,
        SUM( IF( DAY(DATE) = 11, act_lh, 0) ) AS act_lh_11,
		SUM( IF( DAY(DATE) = 11, act_lh - lot_lh, 0) ) AS total_lh_11,    
        SUM( IF( DAY(DATE) = 12, lot_rh, 0) ) AS lot_12,
        SUM( IF( DAY(DATE) = 12, act_rh, 0) ) AS act_12,
		SUM( IF( DAY(DATE) = 12, act_rh - lot_rh, 0) ) AS total_12,    
        SUM( IF( DAY(DATE) = 12, lot_lh, 0) ) AS lot_lh_12,
        SUM( IF( DAY(DATE) = 12, act_lh, 0) ) AS act_lh_12,
		SUM( IF( DAY(DATE) = 12, act_lh - lot_lh, 0) ) AS total_lh_12,    
        SUM( IF( DAY(DATE) = 13, lot_rh, 0) ) AS lot_13,
        SUM( IF( DAY(DATE) = 13, act_rh, 0) ) AS act_13,
		SUM( IF( DAY(DATE) = 13, act_rh - lot_rh, 0) ) AS total_13,    
        SUM( IF( DAY(DATE) = 13, lot_lh, 0) ) AS lot_lh_13,
        SUM( IF( DAY(DATE) = 13, act_lh, 0) ) AS act_lh_13,
		SUM( IF( DAY(DATE) = 13, act_lh - lot_lh, 0) ) AS total_lh_13,    
        SUM( IF( DAY(DATE) = 14, lot_rh, 0) ) AS lot_14,
        SUM( IF( DAY(DATE) = 14, act_rh, 0) ) AS act_14,
		SUM( IF( DAY(DATE) = 14, act_rh - lot_rh, 0) ) AS total_14,    
        SUM( IF( DAY(DATE) = 14, lot_lh, 0) ) AS lot_lh_14,
        SUM( IF( DAY(DATE) = 14, act_lh, 0) ) AS act_lh_14,
		SUM( IF( DAY(DATE) = 14, act_lh - lot_lh, 0) ) AS total_lh_14,    
        SUM( IF( DAY(DATE) = 15, lot_rh, 0) ) AS lot_15,
        SUM( IF( DAY(DATE) = 15, act_rh, 0) ) AS act_15,
		SUM( IF( DAY(DATE) = 15, act_rh - lot_rh, 0) ) AS total_15,    
        SUM( IF( DAY(DATE) = 15, lot_lh, 0) ) AS lot_lh_15,
        SUM( IF( DAY(DATE) = 15, act_lh, 0) ) AS act_lh_15,
		SUM( IF( DAY(DATE) = 15, act_lh - lot_lh, 0) ) AS total_lh_15,    
        SUM( IF( DAY(DATE) = 16, lot_rh, 0) ) AS lot_16,
        SUM( IF( DAY(DATE) = 16, act_rh, 0) ) AS act_16,
		SUM( IF( DAY(DATE) = 16, act_rh - lot_rh, 0) ) AS total_16,    
        SUM( IF( DAY(DATE) = 16, lot_lh, 0) ) AS lot_lh_16,
        SUM( IF( DAY(DATE) = 16, act_lh, 0) ) AS act_lh_16,
		SUM( IF( DAY(DATE) = 16, act_lh - lot_lh, 0) ) AS total_lh_16,    
        SUM( IF( DAY(DATE) = 17, lot_rh, 0) ) AS lot_17,
        SUM( IF( DAY(DATE) = 17, act_rh, 0) ) AS act_17,
		SUM( IF( DAY(DATE) = 17, act_rh - lot_rh, 0) ) AS total_17,    
        SUM( IF( DAY(DATE) = 17, lot_lh, 0) ) AS lot_lh_17,
        SUM( IF( DAY(DATE) = 17, act_lh, 0) ) AS act_lh_17,
		SUM( IF( DAY(DATE) = 17, act_lh - lot_lh, 0) ) AS total_lh_17,    
        SUM( IF( DAY(DATE) = 18, lot_rh, 0) ) AS lot_18,
        SUM( IF( DAY(DATE) = 18, act_rh, 0) ) AS act_18,
		SUM( IF( DAY(DATE) = 18, act_rh - lot_rh, 0) ) AS total_18,    
        SUM( IF( DAY(DATE) = 18, lot_lh, 0) ) AS lot_lh_18,
        SUM( IF( DAY(DATE) = 18, act_lh, 0) ) AS act_lh_18,
		SUM( IF( DAY(DATE) = 18, act_lh - lot_lh, 0) ) AS total_lh_18,    
        SUM( IF( DAY(DATE) = 19, lot_rh, 0) ) AS lot_19,
        SUM( IF( DAY(DATE) = 19, act_rh, 0) ) AS act_19,
		SUM( IF( DAY(DATE) = 19, act_rh - lot_rh, 0) ) AS total_19,    
        SUM( IF( DAY(DATE) = 19, lot_lh, 0) ) AS lot_lh_19,
        SUM( IF( DAY(DATE) = 19, act_lh, 0) ) AS act_lh_19,
		SUM( IF( DAY(DATE) = 19, act_lh - lot_lh, 0) ) AS total_lh_19,    
        SUM( IF( DAY(DATE) = 20, lot_rh, 0) ) AS lot_20,
        SUM( IF( DAY(DATE) = 20, act_rh, 0) ) AS act_20,
		SUM( IF( DAY(DATE) = 20, act_rh - lot_rh, 0) ) AS total_20,    
        SUM( IF( DAY(DATE) = 20, lot_lh, 0) ) AS lot_lh_20,
        SUM( IF( DAY(DATE) = 20, act_lh, 0) ) AS act_lh_20,
		SUM( IF( DAY(DATE) = 20, act_lh - lot_lh, 0) ) AS total_lh_20,    
        SUM( IF( DAY(DATE) = 21, lot_rh, 0) ) AS lot_21,
        SUM( IF( DAY(DATE) = 21, act_rh, 0) ) AS act_21,
		SUM( IF( DAY(DATE) = 21, act_rh - lot_rh, 0) ) AS total_21,    
        SUM( IF( DAY(DATE) = 21, lot_lh, 0) ) AS lot_lh_21,
        SUM( IF( DAY(DATE) = 21, act_lh, 0) ) AS act_lh_21,
		SUM( IF( DAY(DATE) = 21, act_lh - lot_lh, 0) ) AS total_lh_21,    
        SUM( IF( DAY(DATE) = 22, lot_rh, 0) ) AS lot_22,
        SUM( IF( DAY(DATE) = 22, act_rh, 0) ) AS act_22,
		SUM( IF( DAY(DATE) = 22, act_rh - lot_rh, 0) ) AS total_22,    
        SUM( IF( DAY(DATE) = 22, lot_lh, 0) ) AS lot_lh_22,
        SUM( IF( DAY(DATE) = 22, act_lh, 0) ) AS act_lh_22,
		SUM( IF( DAY(DATE) = 22, act_lh - lot_lh, 0) ) AS total_lh_22,    
        SUM( IF( DAY(DATE) = 23, lot_rh, 0) ) AS lot_23,
        SUM( IF( DAY(DATE) = 23, act_rh, 0) ) AS act_23,
		SUM( IF( DAY(DATE) = 23, act_rh - lot_rh, 0) ) AS total_23,    
        SUM( IF( DAY(DATE) = 23, lot_lh, 0) ) AS lot_lh_23,
        SUM( IF( DAY(DATE) = 23, act_lh, 0) ) AS act_lh_23,
		SUM( IF( DAY(DATE) = 23, act_lh - lot_lh, 0) ) AS total_lh_23,    
        SUM( IF( DAY(DATE) = 24, lot_rh, 0) ) AS lot_24,
        SUM( IF( DAY(DATE) = 24, act_rh, 0) ) AS act_24,
		SUM( IF( DAY(DATE) = 24, act_rh - lot_rh, 0) ) AS total_24,    
        SUM( IF( DAY(DATE) = 24, lot_lh, 0) ) AS lot_lh_24,
        SUM( IF( DAY(DATE) = 24, act_lh, 0) ) AS act_lh_24,
		SUM( IF( DAY(DATE) = 24, act_lh - lot_lh, 0) ) AS total_lh_24,    
        SUM( IF( DAY(DATE) = 25, lot_rh, 0) ) AS lot_25,
        SUM( IF( DAY(DATE) = 25, act_rh, 0) ) AS act_25,
		SUM( IF( DAY(DATE) = 25, act_rh - lot_rh, 0) ) AS total_25,    
        SUM( IF( DAY(DATE) = 25, lot_lh, 0) ) AS lot_lh_25,
        SUM( IF( DAY(DATE) = 25, act_lh, 0) ) AS act_lh_25,
		SUM( IF( DAY(DATE) = 25, act_lh - lot_lh, 0) ) AS total_lh_25,    
        SUM( IF( DAY(DATE) = 26, lot_rh, 0) ) AS lot_26,
        SUM( IF( DAY(DATE) = 26, act_rh, 0) ) AS act_26,
		SUM( IF( DAY(DATE) = 26, act_rh - lot_rh, 0) ) AS total_26,    
        SUM( IF( DAY(DATE) = 26, lot_lh, 0) ) AS lot_lh_26,
        SUM( IF( DAY(DATE) = 26, act_lh, 0) ) AS act_lh_26,
		SUM( IF( DAY(DATE) = 26, act_lh - lot_lh, 0) ) AS total_lh_26,    
        SUM( IF( DAY(DATE) = 27, lot_rh, 0) ) AS lot_27,
        SUM( IF( DAY(DATE) = 27, act_rh, 0) ) AS act_27,
		SUM( IF( DAY(DATE) = 27, act_rh - lot_rh, 0) ) AS total_27,    
        SUM( IF( DAY(DATE) = 27, lot_lh, 0) ) AS lot_lh_27,
        SUM( IF( DAY(DATE) = 27, act_lh, 0) ) AS act_lh_27,
		SUM( IF( DAY(DATE) = 27, act_lh - lot_lh, 0) ) AS total_lh_27,    
        SUM( IF( DAY(DATE) = 28, lot_rh, 0) ) AS lot_28,
        SUM( IF( DAY(DATE) = 28, act_rh, 0) ) AS act_28,
		SUM( IF( DAY(DATE) = 28, act_rh - lot_rh, 0) ) AS total_28,    
        SUM( IF( DAY(DATE) = 28, lot_lh, 0) ) AS lot_lh_28,
        SUM( IF( DAY(DATE) = 28, act_lh, 0) ) AS act_lh_28,
		SUM( IF( DAY(DATE) = 28, act_lh - lot_lh, 0) ) AS total_lh_28,    
        SUM( IF( DAY(DATE) = 29, lot_rh, 0) ) AS lot_29,
        SUM( IF( DAY(DATE) = 29, act_rh, 0) ) AS act_29,
		SUM( IF( DAY(DATE) = 29, act_rh - lot_rh, 0) ) AS total_29,    
        SUM( IF( DAY(DATE) = 29, lot_lh, 0) ) AS lot_lh_29,
        SUM( IF( DAY(DATE) = 29, act_lh, 0) ) AS act_lh_29,
		SUM( IF( DAY(DATE) = 29, act_lh - lot_lh, 0) ) AS total_lh_29,    
        SUM( IF( DAY(DATE) = 30, lot_rh, 0) ) AS lot_30,
        SUM( IF( DAY(DATE) = 30, act_rh, 0) ) AS act_30,
		SUM( IF( DAY(DATE) = 30, act_rh - lot_rh, 0) ) AS total_30,    
        SUM( IF( DAY(DATE) = 30, lot_lh, 0) ) AS lot_lh_30,
        SUM( IF( DAY(DATE) = 30, act_lh, 0) ) AS act_lh_30,
		SUM( IF( DAY(DATE) = 30, act_lh - lot_lh, 0) ) AS total_lh_30,    
        SUM( IF( DAY(DATE) = 31, lot_rh, 0) ) AS lot_31,
        SUM( IF( DAY(DATE) = 31, act_rh, 0) ) AS act_31,
		SUM( IF( DAY(DATE) = 31, act_rh - lot_rh, 0) ) AS total_31,    
        SUM( IF( DAY(DATE) = 31, lot_lh, 0) ) AS lot_lh_31,
        SUM( IF( DAY(DATE) = 31, act_lh, 0) ) AS act_lh_31,
		SUM( IF( DAY(DATE) = 31, act_lh - lot_lh, 0) ) AS total_lh_31
        FROM display_achievement_new
        WHERE date LIKE '%$period%' and status = 'FP'
        GROUP BY part_rh")->result();
    }

    public function get_ifp_period($where)
    {
        return $this->db->query("
        SELECT  od.part_number, od.stock_awal,
        SUM( IF( DAY(DATE) = 01, in_qty, 0) ) AS in_01,
        trn.date_01 AS out_01,  
        od.stock_awal + SUM( IF( DAY(DATE) = 01, in_qty, 0)) - trn.date_01 AS stock_akhir_01,

        SUM( IF( DAY(DATE) = 02, in_qty, 0) ) AS in_02,
        trn.date_02 AS out_02,
        SUM( IF( DAY(DATE) = 02, in_qty, 0)) - trn.date_02 AS stock_akhir_02,

        SUM( IF( DAY(DATE) = 03, in_qty, 0) ) AS in_03,
        trn.date_03 AS out_03,
        SUM( IF( DAY(DATE) = 03, in_qty, 0)) - trn.date_03 AS stock_akhir_03,
		    
        SUM( IF( DAY(DATE) = 04, in_qty, 0) ) AS in_04,
        trn.date_04 AS out_04,
        SUM( IF( DAY(DATE) = 04, in_qty, 0)) - trn.date_04 AS stock_akhir_04,
		    
        SUM( IF( DAY(DATE) = 05, in_qty, 0) ) AS in_05,
        trn.date_05 AS out_05,
        SUM( IF( DAY(DATE) = 05, in_qty, 0)) - trn.date_05 AS stock_akhir_05,
		    
        SUM( IF( DAY(DATE) = 06, in_qty, 0) ) AS in_06,
        trn.date_06 AS out_06,
        SUM( IF( DAY(DATE) = 06, in_qty, 0)) - trn.date_06 AS stock_akhir_06, 
		   
        SUM( IF( DAY(DATE) = 07, in_qty, 0) ) AS in_07,
        trn.date_07 AS out_07,
        SUM( IF( DAY(DATE) = 07, in_qty, 0)) - trn.date_07 AS stock_akhir_07, 
		   
        SUM( IF( DAY(DATE) = 08, in_qty, 0) ) AS in_08,
        trn.date_08 AS out_08,
        SUM( IF( DAY(DATE) = 08, in_qty, 0)) - trn.date_08 AS stock_akhir_08, 
		   
        SUM( IF( DAY(DATE) = 09, in_qty, 0) ) AS in_09,
        trn.date_09 AS out_09,
        SUM( IF( DAY(DATE) = 09, in_qty, 0)) - trn.date_09 AS stock_akhir_09, 
		   
        SUM( IF( DAY(DATE) = 10, in_qty, 0) ) AS in_10,
        trn.date_10 AS out_10,
        SUM( IF( DAY(DATE) = 10, in_qty, 0)) - trn.date_10 AS stock_akhir_10, 
		   
        SUM( IF( DAY(DATE) = 11, in_qty, 0) ) AS in_11,
        trn.date_11 AS out_11,
        SUM( IF( DAY(DATE) = 11, in_qty, 0)) - trn.date_11 AS stock_akhir_11,
		    
        SUM( IF( DAY(DATE) = 12, in_qty, 0) ) AS in_12,
        trn.date_12 AS out_12,
        SUM( IF( DAY(DATE) = 12, in_qty, 0)) - trn.date_12 AS stock_akhir_12, 
		   
        SUM( IF( DAY(DATE) = 13, in_qty, 0) ) AS in_13,
        trn.date_13 AS out_13,
        SUM( IF( DAY(DATE) = 13, in_qty, 0)) - trn.date_13 AS stock_akhir_13,
		    
        SUM( IF( DAY(DATE) = 14, in_qty, 0) ) AS in_14,
        trn.date_14 AS out_14,
        SUM( IF( DAY(DATE) = 14, in_qty, 0)) - trn.date_14 AS stock_akhir_14, 
		   
        SUM( IF( DAY(DATE) = 15, in_qty, 0) ) AS in_15,
        trn.date_15 AS out_15,
        SUM( IF( DAY(DATE) = 15, in_qty, 0)) - trn.date_15 AS stock_akhir_15, 
		   
        SUM( IF( DAY(DATE) = 16, in_qty, 0) ) AS in_16,
        trn.date_16 AS out_16,
        SUM( IF( DAY(DATE) = 16, in_qty, 0)) - trn.date_16 AS stock_akhir_16,
		    
        SUM( IF( DAY(DATE) = 17, in_qty, 0) ) AS in_17,
        trn.date_17 AS out_17,
        SUM( IF( DAY(DATE) = 17, in_qty, 0)) - trn.date_17 AS stock_akhir_17, 
		   
        SUM( IF( DAY(DATE) = 18, in_qty, 0) ) AS in_18,
        trn.date_18 AS out_18,
        SUM( IF( DAY(DATE) = 18, in_qty, 0)) - trn.date_18 AS stock_akhir_18,
		    
        SUM( IF( DAY(DATE) = 19, in_qty, 0) ) AS in_19,
        trn.date_19 AS out_19,
        SUM( IF( DAY(DATE) = 19, in_qty, 0)) - trn.date_19 AS stock_akhir_19, 
		   
        SUM( IF( DAY(DATE) = 20, in_qty, 0) ) AS in_20,
        trn.date_20 AS out_20,
        SUM( IF( DAY(DATE) = 20, in_qty, 0)) - trn.date_20 AS stock_akhir_20, 
		   
        SUM( IF( DAY(DATE) = 21, in_qty, 0) ) AS in_21,
        trn.date_21 AS out_21,
        SUM( IF( DAY(DATE) = 21, in_qty, 0)) - trn.date_21 AS stock_akhir_21, 
		   
        SUM( IF( DAY(DATE) = 22, in_qty, 0) ) AS in_22,
        trn.date_22 AS out_22,
        SUM( IF( DAY(DATE) = 22, in_qty, 0)) - trn.date_22 AS stock_akhir_22, 
		   
        SUM( IF( DAY(DATE) = 23, in_qty, 0) ) AS in_23,
        trn.date_23 AS out_23,
        SUM( IF( DAY(DATE) = 23, in_qty, 0)) - trn.date_23 AS stock_akhir_23, 
		   
        SUM( IF( DAY(DATE) = 24, in_qty, 0) ) AS in_24,
        trn.date_24 AS out_24,
        SUM( IF( DAY(DATE) = 24, in_qty, 0)) - trn.date_24 AS stock_akhir_24, 
		   
        SUM( IF( DAY(DATE) = 25, in_qty, 0) ) AS in_25,
        trn.date_25 AS out_25,
        SUM( IF( DAY(DATE) = 25, in_qty, 0)) - trn.date_25 AS stock_akhir_25, 
		   
        SUM( IF( DAY(DATE) = 26, in_qty, 0) ) AS in_26,
        trn.date_26 AS out_26,
        SUM( IF( DAY(DATE) = 26, in_qty, 0)) - trn.date_26 AS stock_akhir_26,  
        
        SUM( IF( DAY(DATE) = 27, in_qty, 0) ) AS in_27,
        trn.date_27 AS out_27,
        SUM( IF( DAY(DATE) = 27, in_qty, 0)) - trn.date_27 AS stock_akhir_27, 
		   
        SUM( IF( DAY(DATE) = 28, in_qty, 0) ) AS in_28,
        trn.date_28 AS out_28,
        SUM( IF( DAY(DATE) = 28, in_qty, 0)) - trn.date_28 AS stock_akhir_28, 
		   
        SUM( IF( DAY(DATE) = 29, in_qty, 0) ) AS in_29,
        trn.date_29 AS out_29,
        SUM( IF( DAY(DATE) = 29, in_qty, 0)) - trn.date_29 AS stock_akhir_29, 
		   
        SUM( IF( DAY(DATE) = 30, in_qty, 0) ) AS in_30,
        trn.date_30 AS out_30,
        SUM( IF( DAY(DATE) = 30, in_qty, 0)) - trn.date_30 AS stock_akhir_30, 
		   
        SUM( IF( DAY(DATE) = 31, in_qty, 0) ) AS in_31,
        trn.date_31 AS out_31,
        SUM( IF( DAY(DATE) = 31, in_qty, 0)) - trn.date_31 AS stock_akhir_31
        
        FROM  ms_fix_order  od
        left JOIN trn_fix_order trn ON trn.part_number = od.part_number AND trn.period = '$where'
        LEFT JOIN report_ifp_sum fp ON fp.part_number = od.part_number AND fp.period = '$where'
        GROUP BY od.part_number
        ")->result();
    }

    public function get_master_blank($value = "", $key = "", $where = null)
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
        $res = $this->my_db->get('ms_blank');
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }
    public function get_loop_blank($part_rh, $date)
    {
        return $this->db->query("SELECT SUM(act_rh) as in_qty,
        part_rh as part_number, date
        FROM  display_achievement_new
        WHERE part_rh = '$part_rh' AND date = '$date' AND STATUS = 'BL'
        GROUP BY   part_rh, date")->result();
    }
    public function get_fp_rh($part_rh, $date)
    {
        return $this->db->query("SELECT SUM(act_rh) as in_qty,
        part_rh as part_number, date
        FROM  display_achievement_new
        WHERE part_rh = '$part_rh' AND date = '$date' AND STATUS = 'FP'
        GROUP BY part_rh, date")->result();
    }
    public function get_fp_lh($part_lh, $date)
    {
        return $this->db->query("SELECT SUM(act_lh) as in_qty,
        part_lh as part_number, date
        FROM  display_achievement_new
        WHERE part_lh = '$part_lh' AND date = '$date' AND STATUS = 'FP'
        GROUP BY part_lh, date")->result();
    }

    public function update_data_ifp($data = null, $key = null, $where = null, $check = null)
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
            $this->my_db->update('ms_fix_order', $data);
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

    // public function get_pcs_weekday($start, $end, $tipe)
    // {
    //     $tipe_data = $tipe == 'Achieve' ? "having percentage = 100" : ($tipe == 'Not Achieve' ? "having percentage < 100" : ($tipe == 'Over' ? "having percentage > 100" : ""));

    //     return $this->db->query("SELECT line_id, status, part_rh AS part_number, SUM(lot_rh) plan, SUM(act_rh) AS actual, SUM(act_rh) / SUM(lot_rh) * 100 AS percentage
    //     FROM display_achievement_new WHERE time_shift between '$start 20:00:00' AND '$end 07:15:00'  AND NOT keterangan_all  = 'Lanjut Shift Berikut'  and status = 'FP'
    //     GROUP BY part_rh
    //     $tipe_data

    //     UNION

    //     SELECT line_id, status, part_lh AS part_number, SUM(lot_lh) plan, SUM(act_lh) AS actual, SUM(act_lh) / SUM(lot_lh) * 100 AS percentage 
    //     FROM display_achievement_new WHERE time_shift between '$start 20:00:00' AND '$end 07:15:00' AND part_lh <> ''   AND NOT keterangan_all  = 'Lanjut Shift Berikut'  and status = 'FP'
    //     GROUP BY part_rh
    //     $tipe_data
    //     ;")->result();
    // }
    public function get_pcs_weekday($start, $end, $tipe)
    {
        // if($start == $end) {
        $start = $start . ' 07:15:00';
        $end = $end . ' 20:00:00';
        // } else {
        //     $start = $start.' 20:00:00';
        //     $end = $end.' 07:15:00';
        // }
        $tipe_data = $tipe == 'Achieve' ? "having diff_plan_persen = 100" : ($tipe == 'Not Achieve' ? "having diff_plan_persen < 100" : ($tipe == 'Over' ? "having diff_plan_persen > 100" : ""));

        return $this->db->query("SELECT
            line_id,
            a.STATUS,
            part_rh AS part_number,
            SUM(
                CASE 
                    WHEN shift = 1 AND a.additional = '2' THEN 0
                    WHEN shift = 2 AND a.additional = '2' THEN 0
                    WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                    WHEN keterangan_all = 'Revisi Plan' THEN act_rh + repair_rh
                    WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                    ELSE lot_rh
                END
            ) AS plan,
            SUM(act_rh) + SUM(repair_rh) AS actual,
            (SUM(act_rh) + SUM(repair_rh)) - SUM(
                CASE 
                    WHEN shift = 1 AND a.additional = '2' THEN 0
                    WHEN shift = 2 AND a.additional = '2' THEN 0
                    WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                    WHEN keterangan_all = 'Revisi Plan' THEN act_rh + repair_rh
                    WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                    ELSE lot_rh
                END
            ) AS diff_plan_pcs,
            -- (SUM(act_rh) + SUM(repair_rh)) - SUM(lot_rh) AS diff_plan_pcs,
            CASE 
                WHEN SUM(act_rh) + SUM(repair_rh) = 0 THEN 0
                ELSE (
                    (SUM(act_rh) + SUM(repair_rh)) / 
                    SUM(
                        CASE 
                            WHEN shift = 1 AND a.additional = '2' THEN 0
                            WHEN shift = 2 AND a.additional = '2' THEN 0
                            WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                            WHEN keterangan_all = 'Revisi Plan' THEN act_rh + repair_rh
                            WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                            ELSE lot_rh
                        END
                    )
                ) * 100
            END AS diff_plan_persen,
            -- (SUM(act_rh) + SUM(repair_rh)) / NULLIF(SUM(lot_rh), 0) * 100 AS diff_plan_persen,
            COALESCE(SUM(b.mdfo), 0) - (SUM(act_rh) + SUM(repair_rh)) AS diff_mdfo_pcs,
            (SUM(act_rh) + SUM(repair_rh)) / NULLIF(COALESCE(SUM(b.mdfo), 0), 0) * 100 AS diff_mdfo_persen,
            b.gsph,
            (SUM(act_rh) + SUM(repair_rh)) / NULLIF(b.gsph, 0) AS tpt,  -- Perbaiki perhitungan tpt
            COALESCE(SUM(b.mdfo), 0) AS mdfo
        FROM
            display_achievement_new a
        LEFT JOIN master_mdfo b ON a.part_rh = b.part_number
        WHERE time_shift BETWEEN '$start' AND '$end' AND status_plan = 'FP' and keterangan != 'Cancel Plan' and keterangan != 'Switch Item' and keterangan_all != 'Switch Item' and keterangan_all != 'Cancel Plan'
        GROUP BY part_rh
        $tipe_data

        UNION

        SELECT
            line_id,
            a.STATUS,
            part_lh AS part_number,
            SUM(
                CASE 
                    WHEN shift = 1 AND a.additional = '2' THEN 0
                    WHEN shift = 2 AND a.additional = '2' THEN 0
                    WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                    WHEN keterangan_all = 'Revisi Plan' THEN act_lh + repair_lh
                    WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                    ELSE lot_lh
                END
            ) AS plan,
            SUM(act_lh) + SUM(repair_lh) AS actual,
            (SUM(act_lh) + SUM(repair_lh)) - SUM(
                CASE 
                    WHEN shift = 1 AND a.additional = '2' THEN 0
                    WHEN shift = 2 AND a.additional = '2' THEN 0
                    WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                    WHEN keterangan_all = 'Revisi Plan' THEN act_lh + repair_lh
                    WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                    ELSE lot_lh
                END
            ) AS diff_plan_pcs,
            CASE 
                WHEN SUM(act_lh) + SUM(repair_lh) = 0 THEN 0
                ELSE (
                    (SUM(act_lh) + SUM(repair_lh)) / 
                    SUM(
                        CASE 
                            WHEN shift = 1 AND a.additional = '2' THEN 0
                            WHEN shift = 2 AND a.additional = '2' THEN 0
                            WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                            WHEN keterangan_all = 'Revisi Plan' THEN act_lh + repair_lh
                            WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                            ELSE lot_lh
                        END
                    )
                ) * 100
            END AS diff_plan_persen,
            COALESCE(SUM(b.mdfo), 0) - (SUM(act_lh) + SUM(repair_lh)) AS diff_mdfo_pcs,
            (SUM(act_lh) + SUM(repair_lh)) / NULLIF(COALESCE(SUM(b.mdfo), 0), 0) * 100 AS diff_mdfo_persen,
            b.gsph,
            (SUM(act_lh) + SUM(repair_lh)) / NULLIF(b.gsph, 0) AS tpt,  -- Perbaiki perhitungan tpt
            COALESCE(SUM(b.mdfo), 0) AS mdfo
        FROM
            display_achievement_new a
        LEFT JOIN master_mdfo b ON a.part_lh = b.part_number
        WHERE time_shift BETWEEN '$start' AND '$end' AND part_lh <> '' AND status_plan = 'FP' and keterangan != 'Cancel Plan' and keterangan != 'Switch Item' and keterangan_all != 'Switch Item'  and keterangan_all != 'Cancel Plan'
        GROUP BY part_lh
        $tipe_data;
        ;")->result();
    }

    public function get_pcs_detail($start, $end, $part_number)
    {
        $start = $start . ' 07:15:00';
        $end = $end . ' 20:00:00';
        $this->db->select('part_rh');
        $this->db->where('part_rh', $part_number);
        $this->db->limit(1);
        $part_rh = $this->db->get('display_achievement_new')->result_array();

        if (!$part_rh) {
            $where = "(time_shift between '$start' AND '$end' AND part_lh ='$part_number' and status_plan = 'FP')";
            $select = "part_lh as part_number, SUM(
                CASE 
                    WHEN shift = 1 AND additional = '2' THEN 0
                    WHEN shift = 2 AND additional = '2' THEN 0
                    WHEN keterangan = 'Revisi Plan' THEN act_lh + repair_lh
                    WHEN keterangan_all = 'Revisi Plan' THEN act_lh + repair_lh
                    WHEN keterangan_all = 'Stock FP Over' THEN act_lh + repair_lh
                    ELSE lot_lh
                END
            ) AS lotsize, act_lh lotsize_actual, repair_lh repair, reject_rh reject, ket_repair_lh ket_repair, ket_reject_lh ket_reject";
        } else if ($part_rh) {
            $where = "(time_shift between '$start' AND '$end' AND part_rh = '$part_number' and status_plan = 'FP')";
            $select = "part_rh as part_number,  SUM(
                CASE 
                    WHEN shift = 1 AND additional = '2' THEN 0
                    WHEN shift = 2 AND additional = '2' THEN 0
                    WHEN keterangan = 'Revisi Plan' THEN act_rh + repair_rh
                    WHEN keterangan_all = 'Revisi Plan' THEN act_rh + repair_rh
                    WHEN keterangan_all = 'Stock FP Over' THEN act_rh + repair_rh
                    ELSE lot_rh
                END
            ) AS lotsize, act_rh lotsize_actual, repair_rh repair, reject_rh reject, ket_repair_rh ket_repair, ket_reject_rh ket_reject";
        }
        return $this->db->query("SELECT *, $select FROM display_achievement_new 
        WHERE $where and keterangan != 'Cancel Plan' and keterangan != 'Switch Item'  and keterangan_all != 'Switch Item'  and keterangan_all != 'Cancel Plan'
        GROUP BY DATE, shift
        ;")->result();
    }
    
    public function get_pcs_range_date($start, $end, $line, $cutoff = "")
    {
        try {
            //code...
        $ended = $cutoff == "" ? $end : $cutoff;
        if ($line == "All") {
        $array = $this->db->query("SELECT 
                    a.`date`,
                    a.plan,
                    a.actual,
                    (
                        SELECT SUM(b.plan)
                        FROM (
                        SELECT `date`, SUM(lot_rh) AS plan
                        FROM display_achievement_new
                        WHERE `date` BETWEEN '$start' AND '$ended' AND patan NOT LIKE 'R%' 
                        GROUP BY `date`
                        ) b
                        WHERE b.`date` <= a.`date`
                    ) AS cumm_plan,
                    (
                        SELECT SUM(b.actual)
                        FROM (
                        SELECT `date`, SUM(act_rh) AS actual
                        FROM display_achievement_new
                        WHERE`date` BETWEEN '$start' AND '$ended'
                        GROUP BY `date`
                        ) b
                        WHERE b.`date` <= a.`date`
                    ) AS cumm_act
                    FROM (
                    SELECT `date`, SUM(lot_rh) AS plan, SUM(act_rh) AS actual
                    FROM display_achievement_new
                    WHERE  `date` BETWEEN '$start' AND '$ended'
                    GROUP BY `date`
                    ) a
                    ORDER BY a.`date`;")->result();
        } else {

        $array = $this->db->query("SELECT 
                    a.`date`,
                    a.plan,
                    a.actual,
                    (
                        SELECT SUM(b.plan)
                        FROM (
                        SELECT `date`, SUM(lot_rh) AS plan
                        FROM display_achievement_new
                        WHERE line_id = '$line' AND `date` BETWEEN '$start' AND '$ended' AND patan NOT LIKE 'R%' 
                        GROUP BY `date`
                        ) b
                        WHERE b.`date` <= a.`date`
                    ) AS cumm_plan,
                    (
                        SELECT SUM(b.actual)
                        FROM (
                        SELECT `date`, SUM(act_rh) AS actual
                        FROM display_achievement_new
                        WHERE line_id = '$line' AND `date` BETWEEN '$start' AND '$ended'
                        GROUP BY `date`
                        ) b
                        WHERE b.`date` <= a.`date`
                    ) AS cumm_act
                    FROM (
                    SELECT `date`, SUM(lot_rh) AS plan, SUM(act_rh) AS actual
                    FROM display_achievement_new
                    WHERE line_id = '$line' AND `date` BETWEEN '$start' AND '$ended'
                    GROUP BY `date`
                    ) a
                    ORDER BY a.`date`;")->result();
        }

        $dateList = $this->getListDateInBetween($start,$end);
        // $results = array_map(function($row) {
        //     return [
        //         'date'   => $row->date,
        //         'plan'   => (int)$row->plan,
        //         'actual' => (int)$row->actual,
        //         'pct' => number_format(((int)$row->actual/(int)$row->plan)*100,1),
        //         'cumm_plan'   => (int)$row->cumm_plan,
        //         'cumm_act' => (int)$row->cumm_act,
        //         'cumm_pct' => number_format(((int)$row->cumm_act/(int)$row->cumm_plan)*100,1),
        //     ];
        // }, $array);
        $mappedData = [];
        foreach ($array as $item) {
            $mappedData[$item->date] = $item;
        }

        // Map result with safety check
        $prev_cumm_plan = 0;
        $prev_cumm_act  = 0;

        $results = array_map(function($date) use (&$prev_cumm_plan, &$prev_cumm_act, $mappedData) {
            $row = $mappedData[$date] ?? null;

            $plan  = (int)($row->plan ?? 0);
            $actual = (int)($row->actual ?? 0);

            // If cummulative values not available, fallback to previous
            $cumm_plan = isset($row->cumm_plan) ? (int)$row->cumm_plan : $prev_cumm_plan;
            $cumm_act  = isset($row->cumm_act)  ? (int)$row->cumm_act  : $prev_cumm_act;

            // Save current cummulative values for next iteration
            $prev_cumm_plan = $cumm_plan;
            $prev_cumm_act  = $cumm_act;

            $pct       = $plan > 0 ? number_format(($actual / $plan) * 100, 1) : '0.0';
            $cumm_pct  = $cumm_plan > 0 ? number_format(($cumm_act / $cumm_plan) * 100, 1) : '0.0';

            return [
                'date'       => $date,
                'plan'       => $plan,
                'actual'     => $actual,
                'pct'        => $pct,
                'cumm_plan'  => $cumm_plan,
                'cumm_act'   => $cumm_act,
                'cumm_pct'   => $cumm_pct,
            ];
        }, $dateList);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_line($start, $end, $cutoff = "")
    {
        try {
        $ended = $cutoff == "" ? $end : $cutoff;
        $array = $this->db->query("SELECT line_id, SUM(lot_rh) AS plan, SUM(act_rh) AS actual 
            FROM display_achievement_new
            WHERE `date` BETWEEN '$start' AND '$ended' 
            GROUP BY line_id")->result();

        $results = array_map(function($row) {
            return [
                'line'   => $row->line_id,
                'plan'   => (int)$row->plan,
                'actual' => (int)$row->actual,
                'pct' => $row->plan > 0 ? round(((int)$row->actual / (int)$row->plan) * 100, 1) : 0.0,
            ];
        }, $array);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_date_detail($start, $end, $cutoff = "")
    {
        try {
        $ended = $cutoff == "" ? $end : $cutoff;
        $array = $this->db->query("SELECT line_id, `date`, shift, 
            CASE 
                WHEN part_lh IS NOT NULL AND part_lh != '' THEN CONCAT(part_rh,'')
                ELSE part_rh
            END AS part_number,  
            SUM(lot_rh)  AS plan, SUM(act_rh)  AS actual 
            FROM display_achievement_new
            WHERE `date` BETWEEN '$start' AND '$ended'
            GROUP BY line_id, `date`,part_rh

            -- UNION ALL

            -- SELECT line_id, `date`, shift, CONCAT(part_lh,'') AS part_number, SUM(lot_lh) AS plan,  SUM(act_lh) AS actual 
            -- FROM display_achievement_new
            -- WHERE `date` BETWEEN '$start' AND '$end' AND part_lh IS NOT NULL AND part_lh != ''
            -- GROUP BY line_id, `date`, shift,part_lh

            ORDER BY line_id, `date`, shift"
            )->result();

        $results = array_map(function($row) {
            return [
                'line_id'   => $row->line_id,
                'shift'   => $row->shift,
                'date'   => $row->date,
                'part_number'   => $row->part_number,
                'plan'   => (int)$row->plan,
                'actual' => (int)$row->actual,
            ];
        }, $array);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_detail($start, $end, $cutoff = "")
    {
        try {
            //code...
        $ended = $cutoff == "" ? $end : $cutoff;
        $array = $this->db->query("SELECT line_id, status_plan as `status`,
            CASE 
                WHEN part_lh IS NOT NULL AND part_lh != '' THEN CONCAT(part_rh, '')
                ELSE part_rh
            END AS part_number,  
            SUM(lot_rh)  AS plan, SUM(act_rh)  AS actual,
            SUM(act_rh) / SUM(lot_rh) AS pct  
            FROM display_achievement_new
            WHERE `date` BETWEEN '$start' AND '$ended'
            GROUP BY line_id, part_rh, status_plan

            -- UNION ALL

            -- SELECT line_id, CONCAT(part_lh, '') AS part_number, SUM(lot_lh) AS plan,  SUM(act_lh) AS actual 
            -- FROM display_achievement_new
            -- WHERE `date` BETWEEN '$start' AND '$end' AND part_lh IS NOT NULL AND part_lh != ''
            -- GROUP BY line_id, part_lh

            ORDER BY line_id, pct, part_number"
            )->result();

        $results = array_map(function($row) {
            return [
                'line_id'   => $row->line_id,
                'status'   => $row->status,
                'part_number' => $row->part_number,
                'plan'   => (int)$row->plan,
                'actual' => (int)$row->actual,
            ];
        }, $array);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_date_weld($start, $end, $line, $cutoff = "")
    {
        try {
            $end_cut = $cutoff == "" ? $end : $cutoff;
            if ($line == "All") {
                
            $array = $this->db->query("SELECT 
                a.`date`,
                a.plan,
                CASE 
                    WHEN a.`date` <= '$end_cut' THEN a.actual
                    ELSE 0
                END AS actual,
                (
                    SELECT SUM(b.plan)
                    FROM (
                    SELECT `date`, SUM(lotsize) AS plan
                    FROM majsf_andon_welding.welding_achievement
                    WHERE `date` BETWEEN '$start' AND '$end' 
                        AND patan NOT LIKE 'R%' AND status_plan = 'FP'
                    GROUP BY `date`
                    ) b
                    WHERE b.`date` <= a.`date`
                ) AS cumm_plan,
                (
                    SELECT SUM(b.actual)
                    FROM (
                    SELECT `date`, SUM(lotsize_actual) AS actual
                    FROM majsf_andon_welding.welding_achievement
                    WHERE `date` BETWEEN '$start' AND '$end_cut'
                        AND status_plan = 'FP'
                    GROUP BY `date`
                    ) b
                    WHERE b.`date` <= a.`date`
                ) AS cumm_act
                FROM (
                SELECT `date`,
                        (SELECT SUM(lotsize)
                        FROM majsf_andon_welding.welding_achievement 
                        WHERE `date` = t.`date` AND status_plan = 'FP' AND patan NOT LIKE 'R%') AS plan,
                        (SELECT SUM(lotsize_actual)
                        FROM majsf_andon_welding.welding_achievement 
                        WHERE `date` = t.`date` AND status_plan = 'FP') AS actual
                FROM (
                    SELECT DISTINCT `date`
                    FROM majsf_andon_welding.welding_achievement 
                    WHERE `date` BETWEEN '$start' AND '$end'
                ) t
                ) a
                ORDER BY a.`date`;
            ")->result();
        } else {

        $array = $this->db->query("SELECT 
                a.`date`,
                a.plan,
                CASE 
                    WHEN a.`date` <= '$end_cut' THEN a.actual
                    ELSE 0
                END AS actual,
                (
                    SELECT SUM(b.plan)
                    FROM (
                    SELECT `date`, SUM(lotsize) AS plan
                    FROM majsf_andon_welding.welding_achievement
                    WHERE line_id LIKE '$line%' AND `date` BETWEEN '$start' AND '$end' 
                        AND patan NOT LIKE 'R%' AND status_plan = 'FP'
                    GROUP BY `date`
                    ) b
                    WHERE b.`date` <= a.`date`
                ) AS cumm_plan,
                (
                    SELECT SUM(b.actual)
                    FROM (
                    SELECT `date`, SUM(lotsize_actual) AS actual
                    FROM majsf_andon_welding.welding_achievement
                    WHERE line_id LIKE '$line%' AND `date` BETWEEN '$start' AND '$end_cut'
                        AND status_plan = 'FP'
                    GROUP BY `date`
                    ) b
                    WHERE b.`date` <= a.`date`
                ) AS cumm_act
                FROM (
                SELECT `date`,
                        (SELECT SUM(lotsize)
                        FROM majsf_andon_welding.welding_achievement 
                        WHERE line_id LIKE '$line%' AND `date` = t.`date` AND status_plan = 'FP' AND patan NOT LIKE 'R%') AS plan,
                        (SELECT SUM(lotsize_actual)
                        FROM majsf_andon_welding.welding_achievement 
                        WHERE line_id LIKE '$line%' AND `date` = t.`date` AND status_plan = 'FP') AS actual
                FROM (
                    SELECT DISTINCT `date`
                    FROM majsf_andon_welding.welding_achievement 
                    WHERE line_id LIKE '$line%' AND `date` BETWEEN '$start' AND '$end'
                ) t
                ) a
                ORDER BY a.`date`;")->result();
        }

        $dateList = $this->getListDateInBetween($start,$end);
        $mappedData = [];
        foreach ($array as $item) {
            $mappedData[$item->date] = $item;
        }

        // Map result with safety check
        $prev_cumm_plan = 0;
        $prev_cumm_act  = 0;

        $results = array_map(function($date) use (&$prev_cumm_plan, &$prev_cumm_act, $mappedData) {
            $row = $mappedData[$date] ?? null;

            $plan  = (int)($row->plan ?? 0);
            $actual = (int)($row->actual ?? 0);

            // If cummulative values not available, fallback to previous
            $cumm_plan = isset($row->cumm_plan) ? (int)$row->cumm_plan : $prev_cumm_plan;
            $cumm_act  = isset($row->cumm_act)  ? (int)$row->cumm_act  : $prev_cumm_act;

            // Save current cummulative values for next iteration
            $prev_cumm_plan = $cumm_plan;
            $prev_cumm_act  = $cumm_act;

            $pct       = $plan > 0 ? number_format(($actual / $plan) * 100, 1) : '0.0';
            $cumm_pct  = $cumm_plan > 0 ? number_format(($cumm_act / $cumm_plan) * 100, 1) : '0.0';

            return [
                'date'       => $date,
                'plan'       => $plan,
                'actual'     => $actual,
                'pct'        => $pct,
                'cumm_plan'  => $cumm_plan,
                'cumm_act'   => $cumm_act,
                'cumm_pct'   => $cumm_pct,
            ];
        }, $dateList);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_line_weld($start, $end, $cutoff = "")
    {
        try {
            $end_cut = $cutoff == "" ? $end : $cutoff;
        $array = $this->db->query("SELECT TRIM(SUBSTRING_INDEX(line_id, '-', 1)) AS line, line_id AS line_detail, SUM(lotsize) AS plan, SUM(
                CASE 
                WHEN `date` <= '$end_cut' THEN lotsize_actual
                ELSE 0
                END
            ) AS actual 
            FROM majsf_andon_welding.welding_achievement
            WHERE `date` BETWEEN '$start' AND '$end' AND status_plan = 'FP'
            GROUP BY line")->result();

        $results = array_map(function($row) {
            return [
                'line'   => $row->line,
                'plan'   => (int)$row->plan,
                'actual' => (int)$row->actual,
                'pct' => $row->plan > 0 ? round(((int)$row->actual / (int)$row->plan) * 100, 1) : 0.0,
            ];
        }, $array);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_date_detail_weld($start, $end, $cutoff = "")
    {
        try {
            $end_cut = $cutoff == "" ? $end : $cutoff;
        $array = $this->db->query("SELECT line_id, `date`, part_number,  
            SUM(lotsize) AS plan, SUM(
                CASE 
                WHEN `date` <= '$end_cut' THEN lotsize_actual
                ELSE 0
                END
            ) AS actual 
            FROM majsf_andon_welding.welding_achievement
            WHERE `date` BETWEEN '$start' AND '$end' AND status_plan = 'FP'  AND patan NOT LIKE 'R%'
            GROUP BY line_id, `date`, part_number
            ORDER BY line_id, `date`"
            )->result();

        $results = array_map(function($row) {
            return [
                'line_id'   => $row->line_id,
                'shift'   => $row->shift,
                'date'   => $row->date,
                'part_number'   => $row->part_number,
                'plan'   => (int)$row->plan,
                'actual' => (int)$row->actual,
            ];
        }, $array);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_range_detail_weld($start, $end, $cutoff = "")
    {
        try {
            $ended = $cutoff == "" ? $end : $cutoff;
        $array = $this->db->query("SELECT line_id, part_number,  status_plan as `status`,
            SUM( lotsize) AS plan, SUM(lotsize_actual)  AS actual 
            FROM majsf_andon_welding.welding_achievement
            WHERE `date` BETWEEN '$start' AND '$ended' AND status_plan = 'FP' 
            GROUP BY line_id, part_number, status_plan

            ORDER BY line_id, part_number"
            )->result();

        $results = array_map(function($row) {
            return [
                'line_id'   => $row->line_id,
                'status'   => $row->status,
                'part_number' => $row->part_number,
                'plan'   => (int)$row->plan,
                'actual' => (int)$row->actual,
            ];
        }, $array);
        return $results;
        } catch (\Throwable $th) {
            return $th;
        }
    }
    public function get_pcs_mutasi($period)
    {

        return $this->db->query(" SELECT part_rh part_number, date,
        SUM( IF( DAY(DATE) = 01, lot_rh, 0) ) AS plan_01,
        SUM( IF( DAY(DATE) = 01, act_rh, 0) ) AS act_01,
        SUM( IF( DAY(DATE) = 01, act_rh, 0) ) - SUM( IF( DAY(DATE) = 01, lot_rh, 0) ) as total_01,
        
        SUM( IF( DAY(DATE) = 02, lot_rh, 0) ) AS plan_02,
        SUM( IF( DAY(DATE) = 02, act_rh, 0) ) AS act_02,
        SUM( IF( DAY(DATE) = 02, act_rh, 0) ) - SUM( IF( DAY(DATE) = 02, lot_rh, 0) ) as total_02,

        SUM( IF( DAY(DATE) = 03, lot_rh, 0) ) AS plan_03,
        SUM( IF( DAY(DATE) = 03, act_rh, 0) ) AS act_03,
        SUM( IF( DAY(DATE) = 03, act_rh, 0) ) - SUM( IF( DAY(DATE) = 03, lot_rh, 0) ) as total_03,

        SUM( IF( DAY(DATE) = 04, lot_rh, 0) ) AS plan_04,
        SUM( IF( DAY(DATE) = 04, act_rh, 0) ) AS act_04,
        SUM( IF( DAY(DATE) = 04, act_rh, 0) ) - SUM( IF( DAY(DATE) = 04, lot_rh, 0) ) as total_04,

        SUM( IF( DAY(DATE) = 05, lot_rh, 0) ) AS plan_05,
        SUM( IF( DAY(DATE) = 05, act_rh, 0) ) AS act_05,
        SUM( IF( DAY(DATE) = 05, act_rh, 0) ) - SUM( IF( DAY(DATE) = 05, lot_rh, 0) ) as total_05,

        SUM( IF( DAY(DATE) = 06, lot_rh, 0) ) AS plan_06,
        SUM( IF( DAY(DATE) = 06, act_rh, 0) ) AS act_06,
        SUM( IF( DAY(DATE) = 06, act_rh, 0) ) - SUM( IF( DAY(DATE) = 06, lot_rh, 0) ) as total_06,

        SUM( IF( DAY(DATE) = 07, lot_rh, 0) ) AS plan_07,
        SUM( IF( DAY(DATE) = 07, act_rh, 0) ) AS act_07,
        SUM( IF( DAY(DATE) = 07, act_rh, 0) ) - SUM( IF( DAY(DATE) = 07, lot_rh, 0) ) as total_07,

        SUM( IF( DAY(DATE) = 08, lot_rh, 0) ) AS plan_08,
        SUM( IF( DAY(DATE) = 08, act_rh, 0) ) AS act_08,
        SUM( IF( DAY(DATE) = 08, act_rh, 0) ) - SUM( IF( DAY(DATE) = 08, lot_rh, 0) ) as total_08,

        SUM( IF( DAY(DATE) = 09, lot_rh, 0) ) AS plan_09,
        SUM( IF( DAY(DATE) = 09, act_rh, 0) ) AS act_09,
        SUM( IF( DAY(DATE) = 09, act_rh, 0) ) - SUM( IF( DAY(DATE) = 09, lot_rh, 0) ) as total_09,

        SUM( IF( DAY(DATE) = 10, lot_rh, 0) ) AS plan_10,
        SUM( IF( DAY(DATE) = 10, act_rh, 0) ) AS act_10,
        SUM( IF( DAY(DATE) = 10, act_rh, 0) ) - SUM( IF( DAY(DATE) = 10, lot_rh, 0) ) as total_10,

        SUM( IF( DAY(DATE) = 11, lot_rh, 0) ) AS plan_11,
        SUM( IF( DAY(DATE) = 11, act_rh, 0) ) AS act_11,
        SUM( IF( DAY(DATE) = 11, act_rh, 0) ) - SUM( IF( DAY(DATE) = 11, lot_rh, 0) ) as total_11,

        SUM( IF( DAY(DATE) = 12, lot_rh, 0) ) AS plan_12,
        SUM( IF( DAY(DATE) = 12, act_rh, 0) ) AS act_12,
        SUM( IF( DAY(DATE) = 12, act_rh, 0) ) - SUM( IF( DAY(DATE) = 12, lot_rh, 0) ) as total_12,

        SUM( IF( DAY(DATE) = 13, lot_rh, 0) ) AS plan_13,
        SUM( IF( DAY(DATE) = 13, act_rh, 0) ) AS act_13,
        SUM( IF( DAY(DATE) = 13, act_rh, 0) ) - SUM( IF( DAY(DATE) = 13, lot_rh, 0) ) as total_13,

        SUM( IF( DAY(DATE) = 14, lot_rh, 0) ) AS plan_14,
        SUM( IF( DAY(DATE) = 14, act_rh, 0) ) AS act_14,
        SUM( IF( DAY(DATE) = 14, act_rh, 0) ) - SUM( IF( DAY(DATE) = 14, lot_rh, 0) ) as total_14,

        SUM( IF( DAY(DATE) = 15, lot_rh, 0) ) AS plan_15,
        SUM( IF( DAY(DATE) = 15, act_rh, 0) ) AS act_15,
        SUM( IF( DAY(DATE) = 15, act_rh, 0) ) - SUM( IF( DAY(DATE) = 15, lot_rh, 0) ) as total_15,

        SUM( IF( DAY(DATE) = 16, lot_rh, 0) ) AS plan_16,
        SUM( IF( DAY(DATE) = 16, act_rh, 0) ) AS act_16,
        SUM( IF( DAY(DATE) = 16, act_rh, 0) ) - SUM( IF( DAY(DATE) = 16, lot_rh, 0) ) as total_16,

        SUM( IF( DAY(DATE) = 17, lot_rh, 0) ) AS plan_17,
        SUM( IF( DAY(DATE) = 17, act_rh, 0) ) AS act_17,
        SUM( IF( DAY(DATE) = 17, act_rh, 0) ) - SUM( IF( DAY(DATE) = 17, lot_rh, 0) ) as total_17,

        SUM( IF( DAY(DATE) = 18, lot_rh, 0) ) AS plan_18,
        SUM( IF( DAY(DATE) = 18, act_rh, 0) ) AS act_18,
        SUM( IF( DAY(DATE) = 18, act_rh, 0) ) - SUM( IF( DAY(DATE) = 18, lot_rh, 0) ) as total_18,

        SUM( IF( DAY(DATE) = 19, lot_rh, 0) ) AS plan_19,
        SUM( IF( DAY(DATE) = 19, act_rh, 0) ) AS act_19,
        SUM( IF( DAY(DATE) = 19, act_rh, 0) ) - SUM( IF( DAY(DATE) = 19, lot_rh, 0) ) as total_19,

        SUM( IF( DAY(DATE) = 20, lot_rh, 0) ) AS plan_20,
        SUM( IF( DAY(DATE) = 20, act_rh, 0) ) AS act_20,
        SUM( IF( DAY(DATE) = 20, act_rh, 0) ) - SUM( IF( DAY(DATE) = 20, lot_rh, 0) ) as total_20,

        SUM( IF( DAY(DATE) = 21, lot_rh, 0) ) AS plan_21,
        SUM( IF( DAY(DATE) = 21, act_rh, 0) ) AS act_21,
        SUM( IF( DAY(DATE) = 21, act_rh, 0) ) - SUM( IF( DAY(DATE) = 21, lot_rh, 0) ) as total_21,

        SUM( IF( DAY(DATE) = 22, lot_rh, 0) ) AS plan_22,
        SUM( IF( DAY(DATE) = 22, act_rh, 0) ) AS act_22,
        SUM( IF( DAY(DATE) = 22, act_rh, 0) ) - SUM( IF( DAY(DATE) = 22, lot_rh, 0) ) as total_22,

        SUM( IF( DAY(DATE) = 23, lot_rh, 0) ) AS plan_23,
        SUM( IF( DAY(DATE) = 23, act_rh, 0) ) AS act_23,
        SUM( IF( DAY(DATE) = 23, act_rh, 0) ) - SUM( IF( DAY(DATE) = 23, lot_rh, 0) ) as total_23,

        SUM( IF( DAY(DATE) = 24, lot_rh, 0) ) AS plan_24,
        SUM( IF( DAY(DATE) = 24, act_rh, 0) ) AS act_24,
        SUM( IF( DAY(DATE) = 24, act_rh, 0) ) - SUM( IF( DAY(DATE) = 24, lot_rh, 0) ) as total_24,

        SUM( IF( DAY(DATE) = 25, lot_rh, 0) ) AS plan_25,
        SUM( IF( DAY(DATE) = 25, act_rh, 0) ) AS act_25,
        SUM( IF( DAY(DATE) = 25, act_rh, 0) ) - SUM( IF( DAY(DATE) = 25, lot_rh, 0) ) as total_25,

        SUM( IF( DAY(DATE) = 26, lot_rh, 0) ) AS plan_26,
        SUM( IF( DAY(DATE) = 26, act_rh, 0) ) AS act_26,
        SUM( IF( DAY(DATE) = 26, act_rh, 0) ) - SUM( IF( DAY(DATE) = 26, lot_rh, 0) ) as total_26,

        SUM( IF( DAY(DATE) = 27, lot_rh, 0) ) AS plan_27,
        SUM( IF( DAY(DATE) = 27, act_rh, 0) ) AS act_27,
        SUM( IF( DAY(DATE) = 27, act_rh, 0) ) - SUM( IF( DAY(DATE) = 27, lot_rh, 0) ) as total_27,

        SUM( IF( DAY(DATE) = 28, lot_rh, 0) ) AS plan_28,
        SUM( IF( DAY(DATE) = 28, act_rh, 0) ) AS act_28,
        SUM( IF( DAY(DATE) = 28, act_rh, 0) ) - SUM( IF( DAY(DATE) = 28, lot_rh, 0) ) as total_28,

        SUM( IF( DAY(DATE) = 29, lot_rh, 0) ) AS plan_29,
        SUM( IF( DAY(DATE) = 29, act_rh, 0) ) AS act_29,
        SUM( IF( DAY(DATE) = 29, act_rh, 0) ) - SUM( IF( DAY(DATE) = 29, lot_rh, 0) ) as total_29,

        SUM( IF( DAY(DATE) = 30, lot_rh, 0) ) AS plan_30,
        SUM( IF( DAY(DATE) = 30, act_rh, 0) ) AS act_30,
        SUM( IF( DAY(DATE) = 30, act_rh, 0) ) - SUM( IF( DAY(DATE) = 30, lot_rh, 0) ) as total_30,

        SUM( IF( DAY(DATE) = 31, lot_rh, 0) ) AS plan_31,
        SUM( IF( DAY(DATE) = 31, act_rh, 0) ) AS act_31,
        SUM( IF( DAY(DATE) = 31, act_rh, 0) ) - SUM( IF( DAY(DATE) = 31, lot_rh, 0) ) as total_31

        FROM display_achievement_new
        where date like '$period%' AND NOT keterangan_all  = 'Lanjut Shift Berikut'  and status = 'FP'
        GROUP BY part_rh

        Union

        SELECT part_lh part_number, date,
        SUM( IF( DAY(DATE) = 01, lot_lh, 0) ) AS plan_01,
        SUM( IF( DAY(DATE) = 01, act_lh, 0) ) AS act_01,
        SUM( IF( DAY(DATE) = 01, act_lh, 0) ) - SUM( IF( DAY(DATE) = 01, lot_lh, 0) ) as total_01,
        
        SUM( IF( DAY(DATE) = 02, lot_lh, 0) ) AS plan_02,
        SUM( IF( DAY(DATE) = 02, act_lh, 0) ) AS act_02,
        SUM( IF( DAY(DATE) = 02, act_lh, 0) ) - SUM( IF( DAY(DATE) = 02, lot_lh, 0) ) as total_02,

        SUM( IF( DAY(DATE) = 03, lot_lh, 0) ) AS plan_03,
        SUM( IF( DAY(DATE) = 03, act_lh, 0) ) AS act_03,
        SUM( IF( DAY(DATE) = 03, act_lh, 0) ) - SUM( IF( DAY(DATE) = 03, lot_lh, 0) ) as total_03,

        SUM( IF( DAY(DATE) = 04, lot_lh, 0) ) AS plan_04,
        SUM( IF( DAY(DATE) = 04, act_lh, 0) ) AS act_04,
        SUM( IF( DAY(DATE) = 04, act_lh, 0) ) - SUM( IF( DAY(DATE) = 04, lot_lh, 0) ) as total_04,

        SUM( IF( DAY(DATE) = 05, lot_lh, 0) ) AS plan_05,
        SUM( IF( DAY(DATE) = 05, act_lh, 0) ) AS act_05,
        SUM( IF( DAY(DATE) = 05, act_lh, 0) ) - SUM( IF( DAY(DATE) = 05, lot_lh, 0) ) as total_05,

        SUM( IF( DAY(DATE) = 06, lot_lh, 0) ) AS plan_06,
        SUM( IF( DAY(DATE) = 06, act_lh, 0) ) AS act_06,
        SUM( IF( DAY(DATE) = 06, act_lh, 0) ) - SUM( IF( DAY(DATE) = 06, lot_lh, 0) ) as total_06,

        SUM( IF( DAY(DATE) = 07, lot_lh, 0) ) AS plan_07,
        SUM( IF( DAY(DATE) = 07, act_lh, 0) ) AS act_07,
        SUM( IF( DAY(DATE) = 07, act_lh, 0) ) - SUM( IF( DAY(DATE) = 07, lot_lh, 0) ) as total_07,

        SUM( IF( DAY(DATE) = 08, lot_lh, 0) ) AS plan_08,
        SUM( IF( DAY(DATE) = 08, act_lh, 0) ) AS act_08,
        SUM( IF( DAY(DATE) = 08, act_lh, 0) ) - SUM( IF( DAY(DATE) = 08, lot_lh, 0) ) as total_08,

        SUM( IF( DAY(DATE) = 09, lot_lh, 0) ) AS plan_09,
        SUM( IF( DAY(DATE) = 09, act_lh, 0) ) AS act_09,
        SUM( IF( DAY(DATE) = 09, act_lh, 0) ) - SUM( IF( DAY(DATE) = 09, lot_lh, 0) ) as total_09,

        SUM( IF( DAY(DATE) = 10, lot_lh, 0) ) AS plan_10,
        SUM( IF( DAY(DATE) = 10, act_lh, 0) ) AS act_10,
        SUM( IF( DAY(DATE) = 10, act_lh, 0) ) - SUM( IF( DAY(DATE) = 10, lot_lh, 0) ) as total_10,

        SUM( IF( DAY(DATE) = 11, lot_lh, 0) ) AS plan_11,
        SUM( IF( DAY(DATE) = 11, act_lh, 0) ) AS act_11,
        SUM( IF( DAY(DATE) = 11, act_lh, 0) ) - SUM( IF( DAY(DATE) = 11, lot_lh, 0) ) as total_11,

        SUM( IF( DAY(DATE) = 12, lot_lh, 0) ) AS plan_12,
        SUM( IF( DAY(DATE) = 12, act_lh, 0) ) AS act_12,
        SUM( IF( DAY(DATE) = 12, act_lh, 0) ) - SUM( IF( DAY(DATE) = 12, lot_lh, 0) ) as total_12,

        SUM( IF( DAY(DATE) = 13, lot_lh, 0) ) AS plan_13,
        SUM( IF( DAY(DATE) = 13, act_lh, 0) ) AS act_13,
        SUM( IF( DAY(DATE) = 13, act_lh, 0) ) - SUM( IF( DAY(DATE) = 13, lot_lh, 0) ) as total_13,

        SUM( IF( DAY(DATE) = 14, lot_lh, 0) ) AS plan_14,
        SUM( IF( DAY(DATE) = 14, act_lh, 0) ) AS act_14,
        SUM( IF( DAY(DATE) = 14, act_lh, 0) ) - SUM( IF( DAY(DATE) = 14, lot_lh, 0) ) as total_14,

        SUM( IF( DAY(DATE) = 15, lot_lh, 0) ) AS plan_15,
        SUM( IF( DAY(DATE) = 15, act_lh, 0) ) AS act_15,
        SUM( IF( DAY(DATE) = 15, act_lh, 0) ) - SUM( IF( DAY(DATE) = 15, lot_lh, 0) ) as total_15,

        SUM( IF( DAY(DATE) = 16, lot_lh, 0) ) AS plan_16,
        SUM( IF( DAY(DATE) = 16, act_lh, 0) ) AS act_16,
        SUM( IF( DAY(DATE) = 16, act_lh, 0) ) - SUM( IF( DAY(DATE) = 16, lot_lh, 0) ) as total_16,

        SUM( IF( DAY(DATE) = 17, lot_lh, 0) ) AS plan_17,
        SUM( IF( DAY(DATE) = 17, act_lh, 0) ) AS act_17,
        SUM( IF( DAY(DATE) = 17, act_lh, 0) ) - SUM( IF( DAY(DATE) = 17, lot_lh, 0) ) as total_17,

        SUM( IF( DAY(DATE) = 18, lot_lh, 0) ) AS plan_18,
        SUM( IF( DAY(DATE) = 18, act_lh, 0) ) AS act_18,
        SUM( IF( DAY(DATE) = 18, act_lh, 0) ) - SUM( IF( DAY(DATE) = 18, lot_lh, 0) ) as total_18,

        SUM( IF( DAY(DATE) = 19, lot_lh, 0) ) AS plan_19,
        SUM( IF( DAY(DATE) = 19, act_lh, 0) ) AS act_19,
        SUM( IF( DAY(DATE) = 19, act_lh, 0) ) - SUM( IF( DAY(DATE) = 19, lot_lh, 0) ) as total_19,

        SUM( IF( DAY(DATE) = 20, lot_lh, 0) ) AS plan_20,
        SUM( IF( DAY(DATE) = 20, act_lh, 0) ) AS act_20,
        SUM( IF( DAY(DATE) = 20, act_lh, 0) ) - SUM( IF( DAY(DATE) = 20, lot_lh, 0) ) as total_20,

        SUM( IF( DAY(DATE) = 21, lot_lh, 0) ) AS plan_21,
        SUM( IF( DAY(DATE) = 21, act_lh, 0) ) AS act_21,
        SUM( IF( DAY(DATE) = 21, act_lh, 0) ) - SUM( IF( DAY(DATE) = 21, lot_lh, 0) ) as total_21,

        SUM( IF( DAY(DATE) = 22, lot_lh, 0) ) AS plan_22,
        SUM( IF( DAY(DATE) = 22, act_lh, 0) ) AS act_22,
        SUM( IF( DAY(DATE) = 22, act_lh, 0) ) - SUM( IF( DAY(DATE) = 22, lot_lh, 0) ) as total_22,

        SUM( IF( DAY(DATE) = 23, lot_lh, 0) ) AS plan_23,
        SUM( IF( DAY(DATE) = 23, act_lh, 0) ) AS act_23,
        SUM( IF( DAY(DATE) = 23, act_lh, 0) ) - SUM( IF( DAY(DATE) = 23, lot_lh, 0) ) as total_23,

        SUM( IF( DAY(DATE) = 24, lot_lh, 0) ) AS plan_24,
        SUM( IF( DAY(DATE) = 24, act_lh, 0) ) AS act_24,
        SUM( IF( DAY(DATE) = 24, act_lh, 0) ) - SUM( IF( DAY(DATE) = 24, lot_lh, 0) ) as total_24,

        SUM( IF( DAY(DATE) = 25, lot_lh, 0) ) AS plan_25,
        SUM( IF( DAY(DATE) = 25, act_lh, 0) ) AS act_25,
        SUM( IF( DAY(DATE) = 25, act_lh, 0) ) - SUM( IF( DAY(DATE) = 25, lot_lh, 0) ) as total_25,

        SUM( IF( DAY(DATE) = 26, lot_lh, 0) ) AS plan_26,
        SUM( IF( DAY(DATE) = 26, act_lh, 0) ) AS act_26,
        SUM( IF( DAY(DATE) = 26, act_lh, 0) ) - SUM( IF( DAY(DATE) = 26, lot_lh, 0) ) as total_26,

        SUM( IF( DAY(DATE) = 27, lot_lh, 0) ) AS plan_27,
        SUM( IF( DAY(DATE) = 27, act_lh, 0) ) AS act_27,
        SUM( IF( DAY(DATE) = 27, act_lh, 0) ) - SUM( IF( DAY(DATE) = 27, lot_lh, 0) ) as total_27,

        SUM( IF( DAY(DATE) = 28, lot_lh, 0) ) AS plan_28,
        SUM( IF( DAY(DATE) = 28, act_lh, 0) ) AS act_28,
        SUM( IF( DAY(DATE) = 28, act_lh, 0) ) - SUM( IF( DAY(DATE) = 28, lot_lh, 0) ) as total_28,

        SUM( IF( DAY(DATE) = 29, lot_lh, 0) ) AS plan_29,
        SUM( IF( DAY(DATE) = 29, act_lh, 0) ) AS act_29,
        SUM( IF( DAY(DATE) = 29, act_lh, 0) ) - SUM( IF( DAY(DATE) = 29, lot_lh, 0) ) as total_29,

        SUM( IF( DAY(DATE) = 30, lot_lh, 0) ) AS plan_30,
        SUM( IF( DAY(DATE) = 30, act_lh, 0) ) AS act_30,
        SUM( IF( DAY(DATE) = 30, act_lh, 0) ) - SUM( IF( DAY(DATE) = 30, lot_lh, 0) ) as total_30,

        SUM( IF( DAY(DATE) = 31, lot_lh, 0) ) AS plan_31,
        SUM( IF( DAY(DATE) = 31, act_lh, 0) ) AS act_31,
        SUM( IF( DAY(DATE) = 31, act_lh, 0) ) - SUM( IF( DAY(DATE) = 31, lot_lh, 0) ) as total_31

        FROM display_achievement_new
        where date like '$period%'  AND part_lh <> ''  AND NOT keterangan_all  = 'Lanjut Shift Berikut'  and status = 'FP'
        GROUP BY part_lh
        ")->result();
    }

    private function getListDateInBetween($start_p, $end_p){
        $start = new DateTime($start_p);
        $end = new DateTime($end_p);

        // Add 1 day to include the end date
        $end->modify('+1 day');

        $interval = new DateInterval('P1D'); // 1 Day interval
        $period = new DatePeriod($start, $interval, $end);

        $dateList = [];

        foreach ($period as $date) {
            $dateList[] = $date->format('Y-m-d');
        }
        return $dateList;
    }
}
