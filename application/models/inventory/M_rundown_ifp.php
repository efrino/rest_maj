<?php if (!defined('BASEPATH')) exit('No direct script allowed');


class M_rundown_ifp extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_run';
        $this->table = 'stocks';
        $this->table_rundown = 'majsf_rundown.stocks';
        $this->table_rundown_trial = 'majsf_rundown.stocks_trial';
        $this->table_ifp = 'majsf_rundown.stocks_ifp';
        $this->table_ms_stock = 'majsf_sap.Z_HARIGAMI_RUNDOWN';
        $this->table_ms_stock_2 = 'majsf_sap.Z_HARIGAMI_RUNDOWN_2';
        $this->db = $this->load->database($this->database, TRUE);
        $this->my_db = $this->load->database('db_sap', TRUE);
    }

    public function get_danger($model, $destination, $kritis)
    {
        $this->db->select('COUNT(MATNR) as danger');
        $this->db->where('project_id', $model);
        $this->db->where('DEST1', $destination);
        $this->db->where('ZSTRENGTH <', $kritis);
        $this->db->where('SORTL', '');

        $query = $this->db->get($this->table);
        $result = $query->row();
        return $result->danger;
    }

    public function get_safe($model, $destination, $kritis, $over)
    {
        $this->db->select('COUNT(MATNR) as safe');
        $this->db->where('project_id', $model);
        $this->db->where('DEST1', $destination);
        $this->db->where('ZSTRENGTH >=', $kritis);
        $this->db->where('ZSTRENGTH <=', $over);
        $this->db->where('SORTL', '');

        $query = $this->db->get($this->table);
        $result = $query->row();
        return $result->safe;
    }

    public function get_over($model, $destination, $over)
    {
        $this->db->select('COUNT(MATNR) as over');
        $this->db->where('project_id', $model);
        $this->db->where('DEST1', $destination);
        $this->db->where('ZSTRENGTH >', $over);
        $this->db->where('SORTL', '');

        $query = $this->db->get($this->table);
        $result = $query->row();
        return $result->over;
    }

    public function delete_data()
    {
        $this->db->empty_table($this->table_rundown);
    }
    public function delete_rundown_ifp()
    {
        $this->db->where('MTART', 'IFPD');
        $this->db->empty_table($this->table_rundown);
    }
    public function get_data_strength($value = "", $key = "", $where = null)
    {
        $this->my_db = $this->load->database('db_inv', TRUE);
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
        $res = $this->my_db->get('ms_strength_ifp');
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function insert_data($data, $check = null)
    {
        $this->my_db = $this->load->database('db_inv', TRUE);
        if ($data == null) {
            return false;
        } else {
            if ($check != null) {
                if ($this->check_exist($data, $check)) {
                    return false;
                }
            }
            $this->my_db->trans_start();
            $this->my_db->insert('ms_strength_ifp', $data);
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

    public function update_data_strength($data = null, $key = null, $where = null, $check = null)
    {
        $this->my_db = $this->load->database('db_inv', TRUE);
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
            $this->my_db->update('ms_strength_ifp', $data);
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

    public function check_data()
    {
        return $this->db->query("SELECT * FROM majsf_inventory.ms_strength_ifp where customer='" . $this->input->post('customer') . "' and model='" . $this->input->post('model') . "'")->num_rows();
    }
    public function ifp()
    {
        $this->load->model('M_sap');
        $params = ['RPT' => 'ANDON', 'ACTION' => 'IFP',];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);

        return $response;
    }
    public function fetch_mdfo()
    {
        $this->load->model('M_sap');
        $params = ['RPT' => 'ANDON', 'ACTION'     => 'MDFO',];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);

        return $response;
    }
    public function fetch_mdfo_mmki()
    {
        $this->load->model('M_sap');
        $params = ['RPT' => 'ANDON', 'ACTION' => 'MDFO_MMKI',];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);

        return $response;
    }
    public function rundown_sap()
    {
        $this->load->model('M_sap');
        $params = ['RPT' => 'ANDON', 'ACTION'     => 'STOCK_SAP',];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);

        return $response;
    }
    public function fetch_data($response)
    {
        // var_dump($response);
        $this->db->trans_start();
        foreach ($response as $item) {
            // if ($item->ZCUST !== 'MMKI' && $item->ZCUST !== 'MKM') {
            $check = $this->db->where(array('MATNR' => $item->MATNR))->get($this->table_ifp);
            // Tentukan kolom untuk menyimpan nilai LABST berdasarkan nilai LGORT
            if ($item->LGORT === '2300') {
                $labst_column = 'LABST_IFP';
            } elseif ($item->LGORT === '2500') {
                $labst_column = 'LABST_SHIPPING';
            } elseif ($item->LGORT === '2202') {
                $labst_column = 'LABST_WLD';
            } else {
                // Jika LGORT tidak sesuai, gunakan kolom LABST
                $labst_column = 'LABST';
            }

            // Mendapatkan nilai $item->TOT
            $TOT = $item->TOT;

            // Menetapkan nilai TEIRYO berdasarkan rentang nilai $TOT
            if ($TOT >= 8000) {
                $TEIRYO = 'N';
            } elseif ($TOT >= 6000 && $TOT <= 7999) {
                $TEIRYO = 'A';
            } elseif ($TOT >= 4000 && $TOT <= 5999) {
                $TEIRYO = 'B';
            } elseif ($TOT >= 2000 && $TOT <= 3999) {
                $TEIRYO = 'C';
            } elseif ($TOT >= 1000 && $TOT <= 1999) {
                $TEIRYO = 'D';
            } elseif ($TOT >= 500 && $TOT <= 999) {
                $TEIRYO = 'E';
            } elseif ($TOT >= 1 && $TOT <= 499) {
                $TEIRYO = 'F';
            } else {
                $TEIRYO = '';
            }

            $data = array(
                'BISMT'         => $item->BISMT,
                'MATNR'         => $item->MATNR,
                'MAKTG'         => $item->MAKTG,
                // Gunakan nilai LABST sesuai dengan kolom yang ditentukan
                $labst_column   => $item->LABST ? $item->LABST : 0,
                'MTART'         => $item->MTART,
                // 'ZPROJECT'      => $item->ZPROJECT,
                'LGORT'         => $item->LGORT,
                'ZSTT_MRP'      => $item->ZSTT_MRP,
                'ZSTATUS'       => $item->ZSTATUS,
                // 'TOT'           => $item->TOT,
                // 'TEIRYO'        => $TEIRYO,
                // 'ZCUST'         => strlen($item->ZCUST) > 5 ? substr($item->ZCUST, 0, 4) : $item->ZCUST,
                // 'ZCUST2'         => strlen($item->ZCUST) > 5 ? substr($item->ZCUST, 5) : '-',
                'update_date'   => date("Y-m-d H:i:s")
            );
            if ($check->num_rows()) {
                $this->db->where(array('MATNR' => $item->MATNR))
                    ->set($data)->update($this->table_ifp);
            }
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

    public function update_mdfo($response)
    {
        // $this->my_db = $this->load->database('db_sap', TRUE);
        $this->db->trans_start();
        foreach ($response as $item) {
            $check = $this->db->where(array('MATNR' => $item->MATNR))->get('stocks_ifp');
            $data = array(
                'TOT'     => $item->TOT,
                'update_date'   => date("Y-m-d H:i:s")
            );
            if ($check->num_rows()) {
                $this->db->where(array('MATNR' => $item->MATNR))
                    ->set($data)->update('stocks_ifp');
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

    public function update_mdfo_mmki($response)
    {
        // $this->db = $this->load->database('db_sap', TRUE);
        $this->db->trans_start();
        foreach ($response as $item) {
            $check = $this->db->where(array('MATNR' => $item->MATNR, 'ZCUST' => 'MMKI'))->get('stocks_ifp');
            $data = array(
                'TOT'     => $item->TOT,
                'update_date' => date("Y-m-d H:i:s")
            );
            if ($check->num_rows()) {
                $this->db->where(array('MATNR' => $item->MATNR, 'ZCUST' => 'MMKI'))
                    ->set($data)->update('stocks_ifp');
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

    public function get_stock_ifp($customer, $model, $tipe)
    {
        $tipe_data = $tipe == 'Over' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND STRENGTH >12) OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND STRENGTH >16)" : ($tipe == 'Safe' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND STRENGTH >= 4 AND STRENGTH <= 12) 
        OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND STRENGTH >= 4 AND STRENGTH <= 16);" : ($tipe == 'Kritis' ? "having STRENGTH < 4" : ""));

        return $this->db->query("SELECT *, (LABST_IFP + LABST_SHIPPING) as total_stock, (LABST_IFP + LABST_SHIPPING) / ((TOT/21) / 16) as STRENGTH FROM stocks_ifp WHERE ZCUST = '$customer' AND ZPROJECT = '$model' $tipe_data;")->result();
    }

    public function get_stock_detail_ifp($customer, $model, $status)
    {
        $status_stock = $status == 'OVER' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH, 0) >12) OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH, 0) >16)" : ($status == 'SAFE' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH, 0) >= 4 AND COALESCE(STRENGTH, 0) <= 12) 
        OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH, 0) >= 4 AND COALESCE(STRENGTH, 0) <= 16);" : ($status == 'KRITIS' ? "having COALESCE(STRENGTH, 0) < 4" : ""));

        return $this->db->query("SELECT *, (LABST_IFP + LABST_SHIPPING) as total_stock, (LABST_IFP + LABST_SHIPPING) / ((TOT/21) / 16) as STRENGTH, (TOT/21) as pcs_day, (TOT/21) / 16 AS pcs_jam FROM stocks_ifp WHERE 
        ZCUST IS NOT NULL AND ZCUST != '' AND ZCUST = '$customer' AND ZPROJECT = '$model' $status_stock;")->result();
    }

    public function get_ifp_summary()
    {
        $res = $this->db->query("			
        SELECT Customer,
        Model, SUM(Kritis) AS Total_Kritis, SUM(Safe) AS Total_Safe, SUM(OVER) AS Total_Over, SUM(Total_Stock_Kritis) AS Total_Stock_Kritis, SUM(Total_Stock_Safe) AS Total_Stock_Safe, SUM(Total_Stock_Over) AS Total_Stock_Over, SUM(Total_Stock_Kritis + Total_Stock_Safe + Total_Stock_Over) AS Total_Stock_All, 
		AVG(strength_kritis) as hours, SUM(single) AS single, SUM(semi) AS semi, SUM(sa) AS sa, SUM(md) AS md, SUM(single + semi + sa + md) AS total_delivery_part, SUM(Kritis + Safe + OVER) AS total
        FROM
        (
        SELECT ZCUST AS Customer,
        sap.matnr,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) < str.min_str THEN COALESCE(xls.ZSTRENGTH, (LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) ELSE NULL END ELSE CASE
        WHEN xls.ZSTRENGTH < str.min_str THEN xls.ZSTRENGTH ELSE NULL END END AS strength_kritis,
        COUNT(DISTINCT CASE WHEN delivery_part = 'SINGLE PART' THEN sap.matnr ELSE NULL END) AS single,
        COUNT(DISTINCT CASE WHEN delivery_part = 'SEMI SUB ASSY' THEN sap.matnr ELSE NULL END) AS semi,
        COUNT(DISTINCT CASE WHEN delivery_part = 'SUB ASSY' THEN sap.matnr ELSE NULL END) AS sa,
        COUNT(DISTINCT CASE WHEN delivery_part = 'MODULE' THEN sap.matnr ELSE NULL END) AS md,
        ZPROJECT AS Model, CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) < str.min_str THEN 1 ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH < str.min_str THEN 1 ELSE 0 END END AS Kritis,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) <= str.max_str THEN 1
        WHEN TOT = 0 AND LABST_IFP = 0 AND LABST_SHIPPING = 0 THEN 1 ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 1 ELSE 0 END END AS safe,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) > str.max_str THEN 1
        WHEN TOT = 0 AND (LABST_IFP > 0 OR LABST_SHIPPING > 0) THEN 1 ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH > str.max_str THEN 1 ELSE 0 END END AS OVER, SUM(CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) < str.min_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH < str.min_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END END) AS Total_Stock_Kritis,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) <= str.max_str THEN LABST_IFP + LABST_SHIPPING
        WHEN TOT = 0 AND LABST_IFP = 0 AND LABST_SHIPPING = 0 THEN LABST_IFP + LABST_SHIPPING ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END END AS Total_Stock_Safe,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) > str.max_str THEN LABST_IFP + LABST_SHIPPING
        WHEN TOT = 0 AND (LABST_IFP > 0 OR LABST_SHIPPING > 0) THEN LABST_IFP + LABST_SHIPPING ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH > str.max_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END END AS Total_Stock_Over
        FROM stocks_ifp sap
        LEFT JOIN stocks xls ON xls.MATNR = sap.MATNR AND xls.project_id = sap.ZPROJECT
        LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST AND str.model = sap.ZPROJECT
        WHERE (ZCUST IS NOT NULL AND ZCUST != '' AND ZPROJECT IS NOT NULL AND ZPROJECT != '')  AND xls.MTART = 'IFPD'
        GROUP BY sap.matnr,
        ZCUST,
        ZPROJECT, delivery_part

        UNION ALL

        SELECT ZCUST2 AS Customer,
        sap.matnr,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) < str.min_str THEN COALESCE(xls.ZSTRENGTH, (LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) ELSE NULL END ELSE CASE
        WHEN xls.ZSTRENGTH < str.min_str THEN xls.ZSTRENGTH ELSE NULL END END AS strength_kritis,
        COUNT(DISTINCT CASE WHEN delivery_part = 'SINGLE PART' THEN sap.matnr ELSE NULL END) AS single,
        COUNT(DISTINCT CASE WHEN delivery_part = 'SEMI SUB ASSY' THEN sap.matnr ELSE NULL END) AS semi,
        COUNT(DISTINCT CASE WHEN delivery_part = 'SUB ASSY' THEN sap.matnr ELSE NULL END) AS sa,
        COUNT(DISTINCT CASE WHEN delivery_part = 'MODULE' THEN sap.matnr ELSE NULL END) AS md,
        ZPROJECT AS Model, CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) < str.min_str THEN 1 ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH < str.min_str THEN 1 ELSE 0 END END AS Kritis,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) <= str.max_str THEN 1
        WHEN TOT = 0 AND LABST_IFP = 0 AND LABST_SHIPPING = 0 THEN 1 ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 1 ELSE 0 END END AS safe,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) > str.max_str THEN 1
        WHEN TOT = 0 AND (LABST_IFP > 0 OR LABST_SHIPPING > 0) THEN 1 ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH > str.max_str THEN 1 ELSE 0 END END AS OVER, SUM(CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) < str.min_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH < str.min_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END END) AS Total_Stock_Kritis,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) <= str.max_str THEN LABST_IFP + LABST_SHIPPING
        WHEN TOT = 0 AND LABST_IFP = 0 AND LABST_SHIPPING = 0 THEN LABST_IFP + LABST_SHIPPING ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END END AS Total_Stock_Safe,
        CASE
        WHEN xls.ZSTRENGTH IS NULL THEN CASE
        WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 21) / 16)) > str.max_str THEN LABST_IFP + LABST_SHIPPING
        WHEN TOT = 0 AND (LABST_IFP > 0 OR LABST_SHIPPING > 0) THEN LABST_IFP + LABST_SHIPPING ELSE 0 END ELSE CASE
        WHEN xls.ZSTRENGTH > str.max_str THEN LABST_IFP + LABST_SHIPPING ELSE 0 END END AS Total_Stock_Over
        FROM stocks_ifp sap
        LEFT JOIN stocks xls ON xls.MATNR = sap.MATNR AND xls.project_id = sap.ZPROJECT
        LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST2 AND str.model = sap.ZPROJECT
        WHERE (ZCUST2 IS NOT NULL AND ZCUST2 != '' AND ZPROJECT IS NOT NULL AND ZPROJECT != '') AND xls.MTART = 'IFPD'
        GROUP BY sap.matnr,
        ZCUST2,
        ZPROJECT, delivery_part) AS subquery
        GROUP BY Customer,
        Model;
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
    public function get_ifp_sap()
    {
        $res = $this->db->query("			
        SELECT
            Customer,
            Model,
            SUM(Kritis) AS Total_Kritis,
            SUM(Safe) AS Total_Safe,
            SUM(OVER) AS Total_Over,
            AVG(strength_kritis) AS hours,
            SUM(single) AS single,
            SUM(semi) AS semi,
            SUM(sa) AS sa,
            SUM(md) AS md,
            SUM(single + semi + sa + md) AS total_delivery_part,
            SUM(Kritis + Safe + OVER) AS total
        FROM
            (
                SELECT
                    ZCUST AS Customer,
                    sap.matnr,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) < str.min_str THEN (LABST_IFP / xls.ZMAJPH) END AS strength_kritis,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'SINGLE PART' THEN sap.matnr ELSE NULL END
                    ) AS single,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'SEMI SUB ASSY' THEN sap.matnr ELSE NULL END
                    ) AS semi,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'SUB ASSY' THEN sap.matnr ELSE NULL END
                    ) AS sa,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'MODULE' THEN sap.matnr ELSE NULL END
                    ) AS md,
                    ZPROJECT AS Model,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) < str.min_str THEN 1 ELSE 0 END AS Kritis,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) >= str.min_str
                    AND (LABST_IFP / xls.ZMAJPH) <= str.max_str THEN 1 ELSE 0 END AS safe,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) > str.max_str THEN 1 ELSE 0 END AS OVER
                FROM
                    majsf_rundown.stocks_ifp sap
                    LEFT JOIN majsf_rundown.stocks xls ON xls.MATNR = sap.MATNR
                    AND xls.project_id = sap.ZPROJECT
                    LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST
                    AND str.model = sap.ZPROJECT
                WHERE
                    (
                        ZCUST IS NOT NULL
                        AND ZCUST != ''
                        AND ZPROJECT IS NOT NULL
                        AND ZPROJECT != ''
                    )
                GROUP BY
                    sap.matnr,
                    ZCUST,
                    ZPROJECT,
                    delivery_part
                UNION ALL
                SELECT
                    ZCUST2 AS Customer,
                    sap.matnr,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) < str.min_str THEN (LABST_IFP / xls.ZMAJPH) END AS strength_kritis,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'SINGLE PART' THEN sap.matnr ELSE NULL END
                    ) AS single,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'SEMI SUB ASSY' THEN sap.matnr ELSE NULL END
                    ) AS semi,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'SUB ASSY' THEN sap.matnr ELSE NULL END
                    ) AS sa,
                    COUNT(
                        DISTINCT CASE WHEN delivery_part = 'MODULE' THEN sap.matnr ELSE NULL END
                    ) AS md,
                    ZPROJECT AS Model,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) < str.min_str THEN 1 ELSE 0 END AS Kritis,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) >= str.min_str
                    AND (LABST_IFP / xls.ZMAJPH) <= str.max_str THEN 1 ELSE 0 END AS safe,
                    CASE WHEN (LABST_IFP / xls.ZMAJPH) > str.max_str THEN 1 ELSE 0 END AS OVER
                FROM
                    majsf_rundown.stocks_ifp sap
                    LEFT JOIN majsf_rundown.stocks xls ON xls.MATNR = sap.MATNR
                    AND xls.project_id = sap.ZPROJECT
                    LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST2
                    AND str.model = sap.ZPROJECT
                WHERE
                    (
                        ZCUST2 IS NOT NULL
                        AND ZCUST2 != ''
                        AND ZPROJECT IS NOT NULL
                        AND ZPROJECT != ''
                    )
                GROUP BY
                    sap.matnr,
                    ZCUST2,
                    ZPROJECT,
                    delivery_part
            ) AS subquery
        GROUP BY
            Customer,
            Model;
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
    public function get_irm_summary()
    {
        $res = $this->db->query("			
        SELECT 
        Customer,
        Model,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Kritis, 0) END) AS Total_Kritis,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN COALESCE(Kritis, 0) + COALESCE(Safe, 0) + COALESCE(Over, 0) ELSE COALESCE(Safe, 0) END) AS Total_Safe,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Over, 0) END) AS Total_Over,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Total_Stock_Kritis, 0) END) AS Total_Stock_Kritis,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN COALESCE(Total_Stock_Kritis, 0) + COALESCE(Total_Stock_Safe, 0) + COALESCE(Total_Stock_Over, 0) ELSE COALESCE(Total_Stock_Safe, 0) END) AS Total_Stock_Safe,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Total_Stock_Over, 0) END ) AS Total_Stock_Over,
        SUM(COALESCE(Total_Stock_Kritis, 0) + COALESCE(Total_Stock_Safe, 0) + COALESCE(Total_Stock_Over, 0)) AS Total_Stock_All
    FROM (
        SELECT a.MATNR,
            ifp.ZCUST AS Customer,
            ifp.ZPROJECT AS Model, a.MOTHER_PART,
            CASE 
                WHEN xls.ZSTRENGTH IS NULL then case when ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) < str.min_str THEN 1 
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH < str.min_str THEN 1 ELSE 0 END END AS Kritis,
            
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) <= str.max_str THEN 1 
                ELSE 0 
            END 
                ELSE CASE
                        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 1  ELSE 0 END END AS Safe,
            
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) > str.max_str THEN 1 
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH > str.max_str THEN 1 ELSE 0 END END AS OVER,
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) < str.min_str THEN
                    ROUND(
                        (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    )
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH < str.min_str THEN ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    ) END END AS Total_Stock_Kritis,
            
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) <= str.max_str THEN
                    ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    )
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ 
                    ) END END AS Total_Stock_Safe,
                    
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) > str.max_str THEN
                    ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    )
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH > str.max_str THEN ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ 
                    ) END END AS Total_Stock_Over,
            ROUND(
                (
                    CASE 
                        WHEN xls.ZSTRENGTH < str.min_str OR xls.ZSTRENGTH IS NULL THEN 
                            (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                        ELSE 0 
                    END
                ) +
                (
                    CASE 
                        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 
                            (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                        ELSE 0 
                    END
                ) +
                (
                    CASE 
                        WHEN xls.ZSTRENGTH > str.max_str THEN 
                            (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                        ELSE 0 
                    END
                )
            ) AS Total_Stock_All
        FROM 
            majsf_sap.Z_HARIGAMI_RUNDOWN_2 AS a
        INNER JOIN 
            majsf_rundown.stocks_ifp AS ifp ON ifp.MATNR = a.MOTHER_PART
        LEFT JOIN majsf_rundown.stocks xls ON xls.MATNR = ifp.MATNR AND xls.project_id = ifp.ZPROJECT
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = ifp.ZCUST AND str.model = ifp.ZPROJECT
        WHERE  a.mtart = 'ROH'
        GROUP BY 
            a.matnr, ifp.ZCUST, ifp.ZPROJECT
            
        UNION ALL
        
        SELECT a.MATNR,
            ifp.ZCUST2 AS Customer,
            ifp.ZPROJECT AS Model, a.MOTHER_PART,
            CASE 
                WHEN xls.ZSTRENGTH IS NULL then case when ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) < str.min_str THEN 1 
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH < str.min_str THEN 1 ELSE 0 END END AS Kritis,
            
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) <= str.max_str THEN 1 
                ELSE 0 
            END 
                ELSE CASE
                        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 1  ELSE 0 END END AS Safe,
            
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) > str.max_str THEN 1 
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH > str.max_str THEN 1 ELSE 0 END END AS OVER,
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) < str.min_str THEN
                    ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    )
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH < str.min_str THEN ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ 
                    ) END END AS Total_Stock_Kritis,
            
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) >= str.min_str AND ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) <= str.max_str THEN
                    ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    )
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    ) END END AS Total_Stock_Safe,
                    
            CASE 
                WHEN xls.ZSTRENGTH IS NULL THEN CASE WHEN ((LABST_IFP + LABST_SHIPPING) / ((TOT / 23) / 16)) > str.max_str THEN
                    ROUND(
                       (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    )
                ELSE 0 
            END 
                ELSE CASE
                    WHEN xls.ZSTRENGTH > str.max_str THEN ROUND(
                        (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                    ) END END AS Total_Stock_Over,
            ROUND(
                (
                    CASE 
                        WHEN xls.ZSTRENGTH < str.min_str OR xls.ZSTRENGTH IS NULL THEN 
                            (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                        ELSE 0 
                    END
                ) +
                (
                    CASE 
                        WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 
                            (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                        ELSE 0 
                    END
                ) +
                (
                    CASE 
                        WHEN xls.ZSTRENGTH > str.max_str THEN 
                            (a.MDFO / (a.MDFO + a.MDFO_OTHER_P)) * (SLOC_2001 + SLOC_2002 + SLOC_2003 + SLOC_2004 + SLOC_2005 + SLOC_2006 + SLOC_2100 + SLOC_2200) / a.BQ
                        ELSE 0 
                    END
                )
            ) AS Total_Stock_All
        FROM 
            majsf_sap.Z_HARIGAMI_RUNDOWN_2 AS a
        INNER JOIN 
            majsf_rundown.stocks_ifp AS ifp ON ifp.MATNR = a.MOTHER_PART
        LEFT JOIN majsf_rundown.stocks xls ON xls.MATNR = ifp.MATNR AND xls.project_id = ifp.ZPROJECT
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = ifp.ZCUST2 AND str.model = ifp.ZPROJECT
        WHERE  a.mtart = 'ROH'
        GROUP BY 
            a.matnr, ifp.ZCUST2, ifp.ZPROJECT
    ) AS subquery
    GROUP BY 
    Customer, Model;
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
    public function get_stock_detail_irm($customer, $model, $status)
    {
        $status_stock = $status == 'OVER' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >12) OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >16)" : ($status == 'SAFE' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >= 4 AND COALESCE(STRENGTH_MOTHER, 0) <= 12) 
        OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >= 4 AND COALESCE(STRENGTH_MOTHER, 0) <= 16);" : ($status == 'KRITIS' ? "having COALESCE(STRENGTH_MOTHER, 0) < 4" : ""));

        return $this->db->query("SELECT *,
        (SUM(total_stock) / ((SUM(MDFO)/21) / 16)) AS STRENGTH,
        (SUM(MDFO)/21) AS pcs_day,
        (SUM(MDFO)/21) / 16 AS pcs_jam
        FROM (
            SELECT 
                CASE
                    WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (a.SLOC_2001 + a.SLOC_2002 + a.SLOC_2003 + a.SLOC_2004 + a.SLOC_2005 + a.SLOC_2006 + a.SLOC_2100 + a.SLOC_2200)
                    WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (a.SLOC_2001 + a.SLOC_2002 + a.SLOC_2003 + a.SLOC_2004 + a.SLOC_2005 + a.SLOC_2006 + a.SLOC_2100 + a.SLOC_2200)
                    ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (a.SLOC_2001 + a.SLOC_2002 + a.SLOC_2003 + a.SLOC_2004 + a.SLOC_2005 + a.SLOC_2006 + a.SLOC_2100 + a.SLOC_2200)
                END AS total_stock,
                CASE
                    WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN MDFO_P3
                    WHEN ZPROJECT != a.PROJECT1 THEN MDFO_P2
                    ELSE MDFO_P1
                END AS MDFO,
                a.MATNR, a.MAKTX, b.ZCUST2,
                b.ZPROJECT, a.MOTHER_PART, b.ZCUST, (LABST_IFP + LABST_SHIPPING) / ((TOT/21) / 16) as STRENGTH_MOTHER
            FROM majsf_sap.Z_HARIGAMI_RUNDOWN AS a
            INNER JOIN majsf_rundown.stocks_ifp AS b ON b.MATNR = a.MOTHER_PART
            WHERE (LEVELING_PART = '...3' OR LEVELING_PART = '..2' OR LEVELING_PART = '....4'  OR LEVELING_PART = '.1')
            AND (a.matnr LIKE 'M%' OR a.matnr LIKE 'S%') AND a.mtart = 'ROH'
            AND ZCUST = '$customer'
            AND ZPROJECT = '$model'
        ) AS subquery
        GROUP BY matnr, ZPROJECT
        $status_stock;")->result();
    }

    public function get_wip_summary()
    {
        $res = $this->db->query("			
        SELECT 
        Customer,
        Model,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE Kritis END) AS Total_Kritis,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN COALESCE(Kritis, 0) + COALESCE(Safe, 0) + COALESCE(Over, 0) ELSE COALESCE(Safe, 0) END) AS Total_Safe,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Over, 0) END) AS Total_Over,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Total_Stock_Kritis, 0) END) AS Total_Stock_Kritis,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN COALESCE(Total_Stock_Kritis, 0) + COALESCE(Total_Stock_Safe, 0) + COALESCE(Total_Stock_Over, 0) ELSE COALESCE(Total_Stock_Safe, 0) END) AS Total_Stock_Safe,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE COALESCE(Total_Stock_Over, 0) END) AS Total_Stock_Over,
        SUM(COALESCE(Total_Stock_Kritis, 0) + COALESCE(Total_Stock_Safe, 0) + COALESCE(Total_Stock_Over, 0)) AS Total_Stock_All
    FROM (
        SELECT a.MATNR,
            b.ZCUST AS Customer,
            ZPROJECT AS Model, a.MOTHER_PART,
            CASE 
                WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) < 4 OR ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) IS NULL THEN 1 
                ELSE 0 
            END AS Kritis,
            CASE 
                WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) >= 4 AND ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) <= 12 THEN 1 
                ELSE 0 
            END AS Safe,
            CASE 
                WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) > 12 THEN 1 
                ELSE 0 
            END AS Over,
            CASE 
                WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) < 4 OR ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) IS NULL THEN 
                    ROUND(
                        CASE 
                            WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                        END
                    )
                ELSE 0 
            END AS Total_Stock_Kritis,
            CASE 
                WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) >= 4 AND ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) <= 12 THEN 
                    ROUND(
                        CASE 
                            WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                        END
                    )
                ELSE 0 
            END AS Total_Stock_Safe,
            CASE 
                WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) > 12 THEN 
                    ROUND(
                        CASE 
                            WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                        END
                    )
                ELSE 0 
            END AS Total_Stock_Over,
            ROUND(
                (
                    CASE 
                        WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) < 4 OR ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) IS NULL THEN 
                            CASE 
                                WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                                WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                                ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            END
                        ELSE 0 
                    END
                ) +
                (
                    CASE 
                        WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) >= 4 AND ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) <= 12 THEN 
                            CASE 
                                WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                                WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                                ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            END
                        ELSE 0 
                    END
                ) +
                (
                    CASE 
                        WHEN ( (LABST_IFP + LABST_SHIPPING) / (TOT / 23 / 16)) > 12 THEN 
                            CASE 
                                WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                                WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                                ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                            END
                        ELSE 0 
                    END
                )
            ) AS Total_Stock_All
        FROM 
            majsf_sap.Z_HARIGAMI_RUNDOWN AS a
        INNER JOIN 
            majsf_rundown.stocks_ifp AS b ON b.MATNR = a.MOTHER_PART
        WHERE 
            (LEVELING_PART = '.1' OR LEVELING_PART = '..2') AND (a.MTART = 'IFPD' OR a.MTART = 'HALB')
        GROUP BY 
            a.matnr, b.ZPROJECT
    ) AS subquery
    GROUP BY 
    Customer, Model;
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function get_stock_detail_wip($customer, $model, $status)
    {
        $status_stock = $status == 'OVER' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >12) OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >16)" : ($status == 'SAFE' ? "having (ZCUST NOT IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >= 4 AND COALESCE(STRENGTH_MOTHER, 0) <= 12) 
        OR (ZCUST IN ('MMKI', 'HMMI', 'MKM') AND COALESCE(STRENGTH_MOTHER, 0) >= 4 AND COALESCE(STRENGTH_MOTHER, 0) <= 16);" : ($status == 'KRITIS' ? "having COALESCE(STRENGTH_MOTHER, 0) < 4" : ""));

        return $this->db->query("SELECT *,
        (SUM(total_stock) / ((SUM(MDFO)/21) / 16)) AS STRENGTH,
        (SUM(MDFO)/21) AS pcs_day,
        (SUM(MDFO)/21) / 16 AS pcs_jam
        FROM (
            SELECT 
                CASE
                    WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN (a.MDFO_P3 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                    WHEN ZPROJECT != a.PROJECT1 THEN (a.MDFO_P2 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                    ELSE (a.MDFO_P1 / (a.MDFO_P1 + a.MDFO_P2 + a.MDFO_P3 + a.MDFO_P4 + a.MDFO_P5)) * (SLOC_2200 + SLOC_2202 + SLOC_2300 + SLOC_2500)
                END AS total_stock,
                CASE
                    WHEN ZPROJECT != a.PROJECT1 AND ZPROJECT != a.PROJECT2 THEN MDFO_P3
                    WHEN ZPROJECT != a.PROJECT1 THEN MDFO_P2
                    ELSE MDFO_P1
                END AS MDFO,
                a.MATNR, a.MAKTX, b.ZCUST2,
                b.ZPROJECT, a.MOTHER_PART, b.ZCUST, (LABST_IFP + LABST_SHIPPING) / ((TOT/21) / 16) as STRENGTH_MOTHER
            FROM majsf_sap.Z_HARIGAMI_RUNDOWN AS a
            INNER JOIN majsf_rundown.stocks_ifp AS b ON b.MATNR = a.MOTHER_PART
            WHERE (LEVELING_PART = '.1' OR LEVELING_PART = '..2')
            AND (a.MTART = 'IFPD' OR a.MTART = 'HALB')
            AND ZCUST = '$customer'
            AND ZPROJECT = '$model'
        ) AS subquery
        GROUP BY matnr, ZPROJECT
        $status_stock;")->result();
    }
    public function get_ckd_summary()
    {
        $res = $this->db->query("			
        SELECT Customer,
        Model,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE Kritis END) AS Total_Kritis,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN Kritis + Safe + Over ELSE Safe END) AS Total_Safe,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE Over END) AS Total_Over,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE Total_Stock_Kritis END) AS Total_Stock_Kritis,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN Total_Stock_Kritis + Total_Stock_Safe + Total_Stock_Over ELSE Total_Stock_Safe END) AS Total_Stock_Safe,
        SUM(CASE WHEN Customer = 'MMKI' AND Model = 'SL' THEN 0 ELSE Total_Stock_Over END ) AS Total_Stock_Over,
        SUM(Total_Stock_Kritis + Total_Stock_Safe + Total_Stock_Over) AS Total_Stock_All
        FROM (
            SELECT 
                b.ZCUST AS Customer,
                b.ZPROJECT AS Model,
                COUNT(CASE WHEN xls.ZSTRENGTH < str.min_str OR xls.ZSTRENGTH IS NULL THEN 1 END) AS Kritis,
                COUNT(CASE WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN 1 END) AS Safe,
                COUNT(CASE WHEN xls.ZSTRENGTH > str.max_str THEN 1 END) AS Over,
                SUM(CASE WHEN xls.ZSTRENGTH < str.min_str OR xls.ZSTRENGTH IS NULL THEN   (a.SLOC_2200 + a.SLOC_2202 + a.SLOC_2300 + a.SLOC_2500) ELSE 0 END) AS Total_Stock_Kritis,
                SUM(CASE WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH <= str.max_str THEN   (a.SLOC_2200 + a.SLOC_2202 + a.SLOC_2300 + a.SLOC_2500) ELSE 0 END) AS Total_Stock_Safe,
                SUM(CASE WHEN xls.ZSTRENGTH > str.max_str THEN   (a.SLOC_2200 + a.SLOC_2202 + a.SLOC_2300 + a.SLOC_2500) ELSE 0 END) AS Total_Stock_Over
        FROM 
            majsf_sap.Z_HARIGAMI_RUNDOWN AS a
        LEFT JOIN 
            majsf_rundown.stocks_ifp AS b ON b.MATNR = a.MOTHER_PART
             LEFT JOIN majsf_rundown.stocks xls ON xls.MATNR = b.MATNR AND xls.project_id = b.ZPROJECT
        		LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = b.ZCUST AND str.model = b.ZPROJECT
        WHERE (LEVELING_PART = '...3' OR LEVELING_PART = '.1'  OR LEVELING_PART = '..2')
        AND (a.matnr LIKE '1%' OR a.matnr LIKE '6%' OR a.matnr LIKE '9%' OR a.matnr LIKE 'MS%'  OR a.matnr LIKE 'MH%'  )
        AND a.mtart = 'ROH'
        GROUP BY 
            b.ZCUST, b.ZPROJECT
            
            UNION ALL

        SELECT 
            b.ZCUST2 AS Customer,
            b.ZPROJECT AS Model,
            COUNT(CASE WHEN xls.ZSTRENGTH < str.min_str OR xls.ZSTRENGTH  IS NULL THEN 1 END) AS Kritis,
                COUNT(CASE WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH  <= str.max_str THEN 1 END) AS Safe,
                COUNT(CASE WHEN xls.ZSTRENGTH > str.max_str THEN 1 END) AS Over,
                SUM(CASE WHEN xls.ZSTRENGTH < str.min_str OR xls.ZSTRENGTH  IS NULL THEN (a.SLOC_2102 + a.SLOC_2106 + a.SLOC_2202) ELSE 0 END) AS Total_Stock_Kritis,
                SUM(CASE WHEN xls.ZSTRENGTH >= str.min_str AND xls.ZSTRENGTH  <= str.max_str THEN  (a.SLOC_2102 + a.SLOC_2106 + a.SLOC_2202) ELSE 0 END) AS Total_Stock_Safe,
                SUM(CASE WHEN xls.ZSTRENGTH > str.max_str THEN (a.SLOC_2102 + a.SLOC_2106 + a.SLOC_2202) ELSE 0 END) AS Total_Stock_Over
            FROM 
            majsf_sap.Z_HARIGAMI_RUNDOWN AS a
            LEFT JOIN 
            majsf_rundown.stocks_ifp AS b ON b.MATNR = a.MOTHER_PART
            LEFT JOIN majsf_rundown.stocks xls ON xls.MATNR = b.MATNR AND xls.project_id = b.ZPROJECT
        		LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = b.ZCUST AND str.model = b.ZPROJECT
        WHERE (LEVELING_PART = '...3' OR LEVELING_PART = '.1'  OR LEVELING_PART = '..2')
        AND (a.matnr LIKE '1%' OR a.matnr LIKE '6%' OR a.matnr LIKE '9%' OR a.matnr LIKE 'MS%'  OR a.matnr LIKE 'MH%'  )
        AND a.mtart = 'ROH'
        GROUP BY 
            ZCUST2, ZPROJECT
    ) AS subquery
    GROUP BY 
        Customer, Model;
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function update_stock_sap($response)
    {
        $this->my_db->trans_start();

        // Lakukan batch update
        foreach ($response as $item) {
            $check = $this->db->where(array('MATNR' => $item->MATNR))->get($this->table_ms_stock_2);
            // Tentukan kolom untuk menyimpan nilai LABST berdasarkan nilai LGORT
            if ($item->LGORT === '2200') {
                $labst_column = 'SLOC_2200';
            } elseif ($item->LGORT === '2202') {
                $labst_column = 'SLOC_2202';
            } elseif ($item->LGORT === '2300') {
                $labst_column = 'SLOC_2300';
            } elseif ($item->LGORT === '2500') {
                $labst_column = 'SLOC_2500';
            } elseif ($item->LGORT === '2106') {
                $labst_column = 'SLOC_2106';
            } elseif ($item->LGORT === '2102') {
                $labst_column = 'SLOC_2102';
            } elseif ($item->LGORT === '2100') {
                $labst_column = 'SLOC_2100';
            } elseif ($item->LGORT === '2001') {
                $labst_column = 'SLOC_2001';
            } elseif ($item->LGORT === '2002') {
                $labst_column = 'SLOC_2002';
            } elseif ($item->LGORT === '2003') {
                $labst_column = 'SLOC_2003';
            } elseif ($item->LGORT === '2004') {
                $labst_column = 'SLOC_2004';
            } elseif ($item->LGORT === '2005') {
                $labst_column = 'SLOC_2005';
            } elseif ($item->LGORT === '2006') {
                $labst_column = 'SLOC_2006';
            } else {
                // Jika LGORT tidak sesuai, gunakan kolom LABST
                $labst_column = 'LABST';
            }
            $data = [
                'BQ' => $item->MENGE ? $item->MENGE : 0,
                'update_date' => date("Y-m-d H:i:s"),
                $labst_column => $item->LABST ? $item->LABST : 0,
            ];
            // Lakukan update untuk setiap MATNR
            if ($check->num_rows()) {
                $this->db->where('MATNR', $item->MATNR);

                $this->db->set($data)->update($this->table_ms_stock_2);
            }
        }

        if ($this->my_db->trans_status() === FALSE) {
            $this->my_db->trans_rollback();
            return false;
        } else {
            $this->my_db->trans_commit();
            return true;
        }
    }

    public function proporsional_sap($model, $sloc, $customer)
    {
        // var_dump($model, $sloc, $customer);
        // die;
        $this->load->model('M_sap');
        $params = ['RPT' => 'GET_BOM_FP', 'MODELP' => $model, 'SLOC' => $sloc, 'DESTCUST' => $customer];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);

        return $response;
    }

    public function update_master_proporsional($response)
    {
        $this->my_db->trans_start();
        foreach ($response as $item) {
            $this->my_db->select('stocks_ifp.*');
            $this->my_db->from('majsf_rundown.stocks_ifp');
            $this->my_db->join('Z_HARIGAMI_RUNDOWN', 'Z_HARIGAMI_RUNDOWN.MOTHER_PART = stocks_ifp.MATNR');
            $this->my_db->where(array('Z_HARIGAMI_RUNDOWN.MATNR' => $item->MATNR));
            $this->my_db->where(array('majsf_rundown.stocks_ifp.ZPROJECT' => $item->PROJECT1));
            $check = $this->my_db->get()->row();
            if ($check) {
                $data = array(
                    'update_date' => date("Y-m-d H:i:s"),
                    'MDFO' => $item->MDFO_P1,
                    'MDFO_OTHER_P' => $item->MDFO_P2,
                );

                $this->my_db->where('MATNR', $item->MATNR)->where('MOTHER_PART', $item->DMATNR)->where('IDPROJECT', $item->PROJECT1)->update('majsf_sap.Z_HARIGAMI_RUNDOWN', $data);
            }
        }

        if ($this->my_db->trans_status() === FALSE) {
            $this->my_db->trans_rollback();
            return false;
        } else {
            $this->my_db->trans_commit();
            return true;
        }
    }

    public function empty_stock($response)
    {
        $this->my_db->trans_start();

        // Lakukan batch update
        foreach ($response as $item) {
            $check = $this->db->where(array('MATNR' => $item->MATNR))->get($this->table_ms_stock_2);
            $data = [
                'update_date' => date("Y-m-d H:i:s"),
                'SLOC_2200' => 0,
                'SLOC_2202' => 0,
                'SLOC_2300' => 0,
                'SLOC_2500' => 0,
                'SLOC_2106' => 0,
                'SLOC_2102' => 0,
                'SLOC_2100' => 0,
                'SLOC_2001' => 0,
                'SLOC_2002' => 0,
                'SLOC_2003' => 0,
                'SLOC_2004' => 0,
                'SLOC_2005' => 0,
                'SLOC_2006' => 0,
            ];
            // Lakukan update untuk setiap MATNR
            if ($check->num_rows()) {
                $this->db->where(array('MATNR' => $item->MATNR))
                    ->set($data)->update($this->table_ms_stock_2);
            }
        }

        if ($this->my_db->trans_status() === FALSE) {
            $this->my_db->trans_rollback();
            return false;
        } else {
            $this->my_db->trans_commit();
            return true;
        }
    }

    public function update_master_stock_sap($data)
    {
        $this->my_db->trans_start();
        $check = $this->my_db->where('MATNR', $data['MATNR'])->get('majsf_sap.Z_HARIGAMI_RUNDOWN_2');
        
        if ($check->num_rows()) {
            $this->my_db->where('MATNR', $data['MATNR'])
                ->set(array(
                    'BQ'            => $data['BQ'],
                    'MDFO'          => $data['MDFO'],
                    'MDFO_OTHER_P'  => $data['MDFO_OTHER_P'],
                    'update_date'       => date("Y-m-d H:i:s"),
                ))->update('majsf_sap.Z_HARIGAMI_RUNDOWN_2');
        } else {
            $this->db->insert('majsf_sap.Z_HARIGAMI_RUNDOWN_2', $data);
        }

        if ($this->my_db->trans_status() === FALSE) {
            $this->my_db->trans_rollback();
            return false;
        } else {
            $this->my_db->trans_commit();
            return true;
        }
    }

    public function get_customer($value = "", $key = "", $where = null)
    {
        $this->my_db = $this->load->database('db_inv', TRUE);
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
        $res = $this->my_db->get('ms_customer');
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_stock_ifp_excel()
    {
        $res = $this->db->query("			
        SELECT 
            st.DEST1 AS customer,
            st.project_id AS model,
            m.model_name AS model_name,
            c.alias AS alias_name,
            c.group as group_name,
            
            -- Strength Classification

            --- Strength Safe
            SUM(CASE 
            WHEN st.DEST3 = 'TEIKI1' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0
            END)*-1 AS safe_teiki1,
            SUM(CASE 
            WHEN st.DEST3 = 'TEIKI2' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0
            END) AS safe_teiki2,
            SUM(CASE 
            WHEN st.DEST3 = 'TEIRYO1' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0
            END) AS safe_teiryo1,
            SUM(CASE 
            WHEN st.DEST3 = 'TEIRYO2' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0 
            END) AS safe_teiryo2,

            --- OVER (gabungan semua cycle)
            SUM(CASE 
                WHEN (st.DEST3 = 'TEIKI1'  AND st.ZSTRENGTH > ms.max_str)
                OR (st.DEST3 = 'TEIKI2'  AND st.ZSTRENGTH > ms.max_str)
                OR (st.DEST3 = 'TEIRYO1' AND st.ZSTRENGTH > ms.max_str)
                OR (st.DEST3 = 'TEIRYO2' AND st.ZSTRENGTH > ms.max_str)
                THEN 1 ELSE 0 END)*-1  AS over_total,

            --- KRITIS (gabungan semua cycle)
            SUM(CASE 
                WHEN (st.DEST3 = 'TEIKI1' AND st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0')
                OR (st.DEST3 = 'TEIKI2' AND st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0')
                OR (st.DEST3 = 'TEIRYO1' AND st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0')
                OR (st.DEST3 = 'TEIRYO2' AND st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0')
                THEN 1 ELSE 0 END)*-1  AS kritis_total,
            
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' THEN st.MATNR 
            ELSE NULL 
            END) AS kritis,

            COUNT(DISTINCT CASE 
            WHEN (st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0' THEN st.MATNR 
            ELSE NULL 
            END) AS safe,

            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str THEN st.MATNR 
            ELSE NULL 
            END) AS over,

            -- Strength Kritis
            CASE 
                WHEN SUM(ZMAJPH) > 0 THEN 
                    MIN(CASE WHEN (st.LABST / st.ZMAJPH) < ms.min_str THEN (st.LABST / st.ZMAJPH) END)
                ELSE 0
            END AS strength_kritis,

            -- Total Material Count
            COUNT(DISTINCT st.MATNR) AS total

        FROM stocks st
        LEFT JOIN ms_strength ms
            ON st.MTART = ms.location AND ms.customer = st.DEST1 AND ms.model = st.project_id AND ms.cycle_type = st.DEST3
         INNER JOIN
            models m ON st.project_id = m.model
        LEFT JOIN ( 
            SELECT name_customer, alias, name_alias, `group`  -- or MIN(value) or any aggregate
            FROM customer
            GROUP BY name_customer) 
                c ON UPPER(st.DEST1) = c.name_customer

        WHERE st.MTART = 'IFPD'

        GROUP BY st.DEST1, st.project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
    public function get_stock_ifpd_excel()
    {
        $res = $this->db->query("			
        SELECT 
            st.DEST1 AS customer,
            st.project_id AS model,
            m.model_name AS model_name,
            c.alias AS alias_name,
            c.group as group_name,
            
            -- Strength Classification

            --- Strength Safe
            SUM(CASE 
            WHEN st.LOTCYCLE = 'TEIKI1' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0
            END)*-1 AS safe_teiki1,
            SUM(CASE 
            WHEN st.LOTCYCLE = 'TEIKI2' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0
            END) AS safe_teiki2,
            SUM(CASE 
            WHEN st.LOTCYCLE = 'TEIRYO1' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0
            END) AS safe_teiryo1,
            SUM(CASE 
            WHEN st.LOTCYCLE = 'TEIRYO2' AND ((st.ZSTRENGTH BETWEEN ms.min_str AND ms.max_str) OR st.ZPLNPH = '0') THEN 1
            ELSE 0 
            END) AS safe_teiryo2,

            --- OVER (gabungan semua cycle)
            SUM(CASE 
                WHEN (st.LOTCYCLE = 'TEIKI1'  AND st.ZSTRENGTH > ms.max_str)
                OR (st.LOTCYCLE = 'TEIKI2'  AND st.ZSTRENGTH > ms.max_str)
                OR (st.LOTCYCLE = 'TEIRYO1' AND st.ZSTRENGTH > ms.max_str)
                OR (st.LOTCYCLE = 'TEIRYO2' AND st.ZSTRENGTH > ms.max_str)
                THEN 1 ELSE 0 END)*-1  AS over_total,

            --- KRITIS (gabungan semua cycle)
            SUM(CASE 
                WHEN (st.LOTCYCLE = 'TEIKI1'  AND st.ZSTRENGTH < ms.min_str)
                OR (st.LOTCYCLE = 'TEIKI2'  AND st.ZSTRENGTH < ms.min_str)
                OR (st.LOTCYCLE = 'TEIRYO1' AND st.ZSTRENGTH < ms.min_str)
                OR (st.LOTCYCLE = 'TEIRYO2' AND st.ZSTRENGTH < ms.min_str)
                THEN 1 ELSE 0 END)*-1  AS kritis_total,
            
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' THEN st.MATNR 
            ELSE NULL 
            END) AS kritis,

            COUNT(DISTINCT CASE 
            WHEN (st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0' THEN st.MATNR 
            ELSE NULL 
            END) AS safe,

            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str THEN st.MATNR 
            ELSE NULL 
            END) AS over,

            -- Strength Kritis
            CASE 
                WHEN SUM(ZMAJPH) > 0 THEN 
                    MIN(CASE WHEN (st.LABST / st.ZMAJPH) < ms.min_str THEN (st.LABST / st.ZMAJPH) END)
                ELSE 0
            END AS strength_kritis,

            -- Total Material Count
            COUNT(DISTINCT st.MATNR) AS total

        FROM stocks_trial st
        LEFT JOIN ms_strength ms
            ON st.MTART = ms.location AND ms.customer = st.DEST1 AND ms.model = st.project_id AND ms.cycle_type = st.LOTCYCLE
         INNER JOIN
            models m ON st.project_id = m.model
        LEFT JOIN ( 
            SELECT name_customer, alias, name_alias, `group`  -- or MIN(value) or any aggregate
            FROM customer
            GROUP BY name_customer) 
                c ON UPPER(st.DEST1) = c.name_customer

        WHERE st.MTART = 'IFPD'

        GROUP BY st.DEST1, st.project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
    public function get_stock_ifp_trial_excel()
    {
        $res = $this->db->query("			
        SELECT 
            st.DEST1 AS customer,
            st.project_id AS model,
            m.model_name AS model_name,
            
            -- Strength Classification KRITIS
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' THEN st.MATNR
            ELSE NULL 
            END) AS kritis,
            ---- Single 
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' AND st.REMARK = 'SINGLE' THEN st.MATNR
            ELSE NULL 
            END) AS kritis_single,
            ---- Semi SA 
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' AND st.REMARK = 'SEMI SUB-ASSY' THEN st.MATNR 
            ELSE NULL 
            END) AS kritis_semi,
            ---- SA 
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' AND st.REMARK = 'SUB-ASSY' THEN st.MATNR 
            ELSE NULL 
            END) AS kritis_sa,
            ---- Module 
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH < ms.min_str AND st.ZPLNPH != '0' AND st.REMARK = 'SUB-ASSY MODULE' THEN st.MATNR 
            ELSE NULL 
            END) AS kritis_module,

            -- Strength Classification SAFE
            COUNT(DISTINCT CASE 
            WHEN (st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0'  THEN st.MATNR 
            ELSE NULL 
            END) AS safe,
            ---- Single
            COUNT(DISTINCT CASE 
            WHEN ((st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0') AND st.REMARK = 'SINGLE' THEN st.MATNR 
            ELSE NULL 
            END) AS safe_single,
            ---- Semi SA
            COUNT(DISTINCT CASE 
            WHEN ((st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0') AND st.REMARK = 'SEMI SUB-ASSY' THEN st.MATNR 
            ELSE NULL 
            END) AS safe_semi,
            ---- SA
            COUNT(DISTINCT CASE 
            WHEN ((st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0') AND st.REMARK = 'SUB-ASSY' THEN st.MATNR 
            ELSE NULL 
            END) AS safe_sa,
            ---- Module
            COUNT(DISTINCT CASE 
            WHEN ((st.ZSTRENGTH >= ms.min_str AND st.ZSTRENGTH <= ms.max_str) OR st.ZPLNPH = '0') AND st.REMARK = 'SUB-ASSY MODULE' THEN st.MATNR 
            ELSE NULL 
            END) AS safe_module,


            -- Strength Classification OVER 
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str THEN st.MATNR 
            ELSE NULL 
            END) AS over,
            ---- Single
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str AND st.REMARK = 'SINGLE' THEN st.MATNR 
            ELSE NULL 
            END) AS over_single,
            ---- Semi SA
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str AND st.REMARK = 'SEMI SUB-ASSY' THEN st.MATNR 
            ELSE NULL 
            END) AS over_semi,
            ---- SA
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str AND st.REMARK = 'SUB-ASSY' THEN st.MATNR 
            ELSE NULL 
            END) AS over_sa,
            ---- Module
            COUNT(DISTINCT CASE 
            WHEN st.ZSTRENGTH > ms.max_str AND st.REMARK = 'SUB-ASSY MODULE' THEN st.MATNR 
            ELSE NULL 
            END) AS over_module,

            -- Material Type Count
            COUNT(DISTINCT CASE WHEN st.REMARK = 'SINGLE' THEN st.MATNR ELSE NULL END) AS single,
            COUNT(DISTINCT CASE WHEN st.REMARK = 'SEMI SUB-ASSY' THEN st.MATNR ELSE NULL END) AS semi,
            COUNT(DISTINCT CASE WHEN st.REMARK = 'SUB-ASSY' THEN st.MATNR ELSE NULL END) AS sa,
            COUNT(DISTINCT CASE WHEN st.REMARK = 'SUB-ASSY MODULE' THEN st.MATNR ELSE NULL END) AS md,

            -- Strength Kritis
            CASE 
                WHEN SUM(ZMAJPH) > 0 THEN 
                    MIN(CASE WHEN (st.LABST / st.ZMAJPH) < ms.min_str THEN (st.LABST / st.ZMAJPH) END)
                ELSE 0
            END AS strength_kritis,

            -- Total Material Count
            COUNT(DISTINCT st.MATNR) AS total

        FROM stocks st
        LEFT JOIN majsf_inventory.ms_strength_ifp ms 
            ON ms.customer = st.DEST1 AND ms.model = st.project_id
        INNER JOIN
            models m ON st.project_id = m.model

        WHERE st.MTART = 'IFPD'

        GROUP BY st.DEST1, st.project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function get_detail_item($where)
    {
        if ($where['type'] == 'kritis') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks main
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.customer = main.DEST1 AND str.model = main.project_id
            WHERE main.DEST1 = ? AND MTART = 'IFPD'
            AND main.project_id = ?
            AND main.ZSTRENGTH < str.min_str
            AND ZPLNPH != 0
            GROUP BY main.MATNR", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks main
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.customer = main.DEST1 AND str.model = main.project_id
            WHERE main.DEST1 = ? AND MTART = 'IFPD'
            AND main.project_id = ?
            AND main.ZSTRENGTH > str.max_str
            GROUP BY main.MATNR", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks main
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.customer = main.DEST1 AND str.model = main.project_id
            WHERE main.DEST1 = ? AND MTART = 'IFPD'
            AND main.project_id = ?
            AND main.ZSTRENGTH >= str.min_str AND main.ZSTRENGTH <= str.max_str
            GROUP BY main.MATNR", array($where['customer'], $where['model']));
        }

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function update_structure_harigami($response)
    {
        // $this->db = $this->load->database('db_sap', TRUE);
        $this->db->trans_start();
        foreach ($response as $item) {
            $check = $this->db->where(array('MATNR' => $item->MATNR))->get($this->table_ms_stock_2);
            $data = array(
                'LEVELING_PART'     => $item->LEVELING_PART,
                'update_date' => date("Y-m-d H:i:s")
            );
            if ($check->num_rows()) {
                $this->db->where(array('MATNR' => $item->MATNR, 'MOTHER_PART' => $item->MOTHER_PART))
                    ->set($data)->update($this->table_ms_stock_2);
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
    public function get_detail_item_sap($where)
    {
        if ($where['type'] == 'kritis') {
            $query = $this->db->query("
            SELECT sap.MATNR, sap.BISMT, xls.ZPLNPH, xls.ZMAJPH, (LABST_IFP / xls.ZMAJPH) ZSTRENGTH, sap.LABST_IFP as LABST, str.min_str
            FROM stocks_ifp sap
            LEFT JOIN stocks xls ON xls.MATNR = sap.MATNR AND xls.project_id = sap.ZPROJECT
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST AND str.model = sap.ZPROJECT
            WHERE (sap.ZCUST = ? OR sap.ZCUST2 = ?)
            AND sap.ZPROJECT = ?
            AND (LABST_IFP / xls.ZMAJPH) < str.min_str
            GROUP BY sap.MATNR", array($where['customer'], $where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT sap.MATNR, sap.BISMT, xls.ZPLNPH, xls.ZMAJPH, (LABST_IFP / xls.ZMAJPH) ZSTRENGTH, sap.LABST_IFP as LABST, str.min_str
            FROM stocks_ifp sap
            LEFT JOIN stocks xls ON xls.MATNR = sap.MATNR AND xls.project_id = sap.ZPROJECT
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST AND str.model = sap.ZPROJECT
            WHERE (sap.ZCUST = ? OR sap.ZCUST2 = ?)
            AND sap.ZPROJECT = ?
            AND (LABST_IFP / xls.ZMAJPH) > str.max_str
            GROUP BY sap.MATNR", array($where['customer'], $where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT sap.MATNR, sap.BISMT, xls.ZPLNPH, xls.ZMAJPH, (LABST_IFP / xls.ZMAJPH) ZSTRENGTH, sap.LABST_IFP as LABST, str.min_str
            FROM stocks_ifp sap
            LEFT JOIN stocks xls ON xls.MATNR = sap.MATNR AND xls.project_id = sap.ZPROJECT
            LEFT JOIN majsf_inventory.ms_strength_ifp str ON str.alias_cust = sap.ZCUST AND str.model = sap.ZPROJECT
            WHERE (sap.ZCUST = ? OR sap.ZCUST2 = ?)
            AND sap.ZPROJECT = ?
            AND (LABST_IFP / xls.ZMAJPH) >= str.min_str AND (LABST_IFP / xls.ZMAJPH) <= str.max_str
            GROUP BY sap.MATNR", array($where['customer'], $where['customer'], $where['model']));
        }

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_detail_item_ifpd($where)
    {
        if ($where['type'] == 'kritis') {
            
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.DEST3
            WHERE main.DEST1 = ? AND main.MTART = 'IFPD' 
            AND main.project_id = ?
            AND main.ZSTRENGTH < str.min_str
            AND ZPLNPH != 0
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.DEST3
            WHERE main.DEST1 = ? AND main.MTART = 'IFPD'
            AND main.project_id = ?
            AND main.ZSTRENGTH > str.max_str
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.DEST3
            WHERE main.DEST1 = ? AND main.MTART = 'IFPD'
            AND main.project_id = ?
            AND main.ZSTRENGTH >= str.min_str AND main.ZSTRENGTH <= str.max_str
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'all') {
            $query = $this->db->query("
            SELECT *, str.min_str,
                            CASE
                WHEN (main.ZSTRENGTH < str.min_str AND main.ZPLNPH != 0)  THEN 'kritis'
                WHEN main.ZSTRENGTH > str.max_str THEN 'over'
                ELSE 'safe'
                END AS type
            FROM stocks main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.DEST3
            WHERE main.DEST1 = ? AND main.MTART = 'IFPD'
            AND main.project_id = ?
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array($where['customer'], $where['model']));
        }
        $result = $query->result_array();
        return $result ? $result : [];
    }
}
