<?php if (!defined('BASEPATH')) exit('No direct script allowed');


class M_rundown_wip extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_run';
        $this->table = 'stocks';
        $this->db = $this->load->database($this->database, TRUE);
        $this->db_inv = $this->load->database('db_inv', TRUE);
    }

    public function get_data_stock()
    {
        $this->db->select('SORTL');
        $this->db->select('COUNT(*) AS total');
        $this->db->select('SUM(CASE WHEN zstrength < 8 THEN 1 ELSE 0 END) AS kritis', FALSE);
        $this->db->select('SUM(CASE WHEN zstrength > 36 THEN 1 ELSE 0 END) AS over', FALSE);
        $this->db->select('SUM(CASE WHEN zstrength >= 8 AND zstrength <= 36 THEN 1 ELSE 0 END) AS safe', FALSE);
        $this->db->from('stocks');
        $this->db->where('MTART', 'HALB');
        $this->db->where_in('SORTL', array('MGL', 'ISA', 'MPI', 'TAIKISHA', 'AAP', 'YOSKA', 'GDM'));
        $this->db->group_by('SORTL');
        
        $query = $this->db->get();
        return $query->result();
    }

    public function get_stock_sap()
    {
        $res = $this->db->query("			
        SELECT
        st.DEST1 AS customer,
        st.project_id AS model, SUM(
        CASE 
        WHEN (sap.SLOC_2202) / st.ZPLNPH < 1 THEN 1 ELSE 0 END
        ) AS kritis, SUM(
        CASE 
        WHEN (sap.SLOC_2202) / st.ZPLNPH >= 1 AND (sap.SLOC_2202) / st.ZPLNPH <= 3 THEN 1 ELSE 0 END
        ) AS safe, SUM(
        CASE 
        WHEN (sap.SLOC_2202) / st.ZPLNPH > 3 THEN 1 ELSE 0 END
        ) AS over, AVG(
        CASE 
        WHEN (sap.SLOC_2202 / st.ZPLNPH) < 1 AND st.ZMAJPH > 0 THEN (sap.SLOC_2202 / st.ZPLNPH) ELSE NULL END
        ) AS hours, COUNT(st.MATNR) AS total
        FROM
        stocks st
        LEFT JOIN (
        SELECT MATNR, SLOC_2202
        FROM majsf_sap.Z_HARIGAMI_RUNDOWN_2
        GROUP BY MATNR
        ) sap ON sap.MATNR = st.MATNR
        WHERE
        st.MTART = 'HALB'
        GROUP BY
        st.DEST1,
        st.project_id;
            ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function update_stock_wip_sap($response)
    {
        foreach ($response as $item) {
            // Mengecek apakah LGORT adalah 2200
            if ($item->LGORT === '2200') {
                // Mengecek apakah MATNR ada di tabel stocks_wip_inhouse
                $check = $this->db->where(array('MATNR' => $item->MATNR))->get('majsf_rundown.stocks_wip_inhouse');
                $labst_column = 'LABST';
                $data = [
                    'UPDATE_AT' => date("Y-m-d H:i:s"),
                    $labst_column => $item->LABST ? $item->LABST : 0, // Menggunakan 0 jika LABST tidak ada
                ];
                // Lakukan update jika MATNR ditemukan
                if ($check->num_rows()) {
                    $this->db->where('MATNR', $item->MATNR);
                    $this->db->set($data)->update('majsf_rundown.stocks_wip_inhouse');
                }
            }
        }
    }
    public function getWipInhouseData($period) {
        $year = substr($period, 0, 4);
        $month = substr($period, 4, 2);
        $query = "SELECT w.*, sa.stock_awal,
                    p.part_rh, p.part_lh,
                    CASE 
                        WHEN m.part_number IS NOT NULL THEN 'MDFO'
                        WHEN d.part_number IS NOT NULL THEN 'DN'
                        ELSE 'WIP'
                    END AS source,
                    CASE
                        WHEN p.part_rh = w.part_number THEN 'RH'
                        WHEN p.part_lh = w.part_number THEN 'LH'
                        ELSE NULL
                    END AS type_part";
        
        for ($day = 1; $day <= 31; $day++) {
            $dayFormatted = str_pad($day, 2, '0', STR_PAD_LEFT);
            $query .= ",
                m.day_{$day} AS mdfo_{$dayFormatted},
                d.day_{$day} AS dn_{$dayFormatted},
                pw.day_{$day}_d AS prod_welding_{$dayFormatted}_d,
                pw.day_{$day}_n AS prod_welding_{$dayFormatted}_n";
            for ($shift = 1; $shift <= 2; $shift++) {
                $query .= ",
                    SUM( IF( DAY(p.DATE) = {$day} AND p.shift = {$shift}, p.lot_rh, 0) ) AS lot_rh_{$dayFormatted}_{$shift},
                    SUM( IF( DAY(p.DATE) = {$day} AND p.shift = {$shift}, p.act_rh, 0) ) AS act_rh_{$dayFormatted}_{$shift},
                    SUM( IF( DAY(p.DATE) = {$day} AND p.shift = {$shift}, p.lot_lh, 0) ) AS lot_lh_{$dayFormatted}_{$shift},
                    SUM( IF( DAY(p.DATE) = {$day} AND p.shift = {$shift}, p.act_lh, 0) ) AS act_lh_{$dayFormatted}_{$shift}";
            }
        }
        
        $query .= " FROM ms_part_wip_inhouse w
            LEFT JOIN display_achievement_new p ON p.part_rh = w.part_number OR p.part_lh = w.part_number
            LEFT JOIN ms_mdfo_wip_inhouse m ON m.part_number = w.part_number AND m.period = ?
            LEFT JOIN ms_dn_wip_inhouse d ON d.part_number = w.part_number AND d.period = ?
            LEFT JOIN prod_welding pw ON pw.part_number = w.part_number AND pw.period = ?
            LEFT JOIN ms_stock_awal_wip_inhouse sa ON sa.part_number = w.part_number AND sa.period = ?
            WHERE YEAR(p.DATE) = ? AND MONTH(p.DATE) = ?
            GROUP BY w.part_number, source";
        
        $result = $this->db_inv->query($query, [$period, $period, $period, $period, $year, $month])->result_array();
        
        foreach ($result as &$row) {
            $mdfo = [];
            $dn = [];
            $lot_rh = [];
            $lot_lh = [];
            $act_rh = [];
            $act_lh = [];
            $prod_welding = [];
            
            foreach ($row as $key => $value) {
                if (strpos($key, 'mdfo_') === 0) {
                    $mdfo[$key] = $value;
                    unset($row[$key]);
                } elseif (strpos($key, 'dn_') === 0) {
                    $dn[$key] = $value;
                    unset($row[$key]);
                } elseif (strpos($key, 'lot_rh_') === 0) {
                    $lot_rh[$key] = $value;
                    unset($row[$key]);
                } elseif (strpos($key, 'lot_lh_') === 0) {
                    $lot_lh[$key] = $value;
                    unset($row[$key]);
                } elseif (strpos($key, 'act_rh_') === 0) {
                    $act_rh[$key] = $value;
                    unset($row[$key]);
                } elseif (strpos($key, 'act_lh_') === 0) {
                    $act_lh[$key] = $value;
                    unset($row[$key]);
                } elseif (strpos($key, 'prod_welding_') === 0) {
                    $prod_welding[$key] = $value;
                    unset($row[$key]);
                }
            }
            
            $row['mdfo'] = $mdfo;
            $row['dn'] = $dn;
            $row['lot_rh'] = $lot_rh;
            $row['lot_lh'] = $lot_lh;
            $row['act_rh'] = $act_rh;
            $row['act_lh'] = $act_lh;
            $row['prod_welding'] = $prod_welding;
        }
        
        return $result;
    }


    public function upload_data($data = null, $period, $type_data)
    {
        if ($data == null || $type_data == null) {
            return false;
        }

        switch($type_data){
            case 'DN':
                $table = 'majsf_inventory.ms_dn_wip_inhouse';
            break;
            case 'MDFO':
                $table = 'majsf_inventory.ms_mdfo_wip_inhouse';
            break;
            case 'Prod Welding':
                $table = 'majsf_inventory.prod_welding';
            break;
            case 'Stock Awal':
                $table = 'majsf_inventory.ms_stock_awal_wip_inhouse';
            break;
        }
        $this->db->trans_start();
        $res = $this->db->where(array('period' => $period))->get($table);
        if ($res->num_rows()) {
            $this->db->delete($table, array('period' => $period));
        }

        $this->db->insert_batch($table, $data);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    
    public function update_data_wip($data = null, $key = null, $where = null)
    {
        if ($data == null && $key == null && $where == null) {
            return false;
        } else {
            $this->db_inv->trans_start();
            if ($key != null) {
                $this->db_inv->where($this->key, $key);
            }
            if ($where != null) {
                foreach ($where as $k => $v) {
                    $this->db_inv->where($k, $v);
                }
            }
            $this->db_inv->update('ms_part_wip_inhouse', $data);
            $this->sql = $this->db_inv->last_query();
            if ($this->db_inv->trans_status() === FALSE) {
                $this->db_inv->trans_rollback();
                return false;
            } else {
                $this->db_inv->trans_commit();
                return true;
            }
        }
    }
    public function update_data_stock($data = null, $key = null, $where = null)
    {
        if ($data == null && $key == null && $where == null) {
            return false;
        } else {
            $this->db_inv->trans_start();
            if ($key != null) {
                $this->db_inv->where($this->key, $key);
            }
            if ($where != null) {
                foreach ($where as $k => $v) {
                    $this->db_inv->where($k, $v);
                }
            }
            $this->db_inv->update('ms_stock_awal_wip_inhouse', $data);
            $this->sql = $this->db_inv->last_query();
            if ($this->db_inv->trans_status() === FALSE) {
                $this->db_inv->trans_rollback();
                return false;
            } else {
                $this->db_inv->trans_commit();
                return true;
            }
        }
    }
    public function delete_rundown_wip()
    {
        $this->db->where('MTART', 'HALB');
        $this->db->empty_table($this->table);
    }

     public function get_stock_wss_excel()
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

        WHERE st.MTART = 'WSS-SA'

        GROUP BY st.DEST1, st.project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
     public function get_stock_press_excel()
    {
        $res = $this->db->query("			
          SELECT 
            st.DEST1 AS customer,
            st.project_id AS model,
            m.model_name AS model_name,
            c.alias AS alias_name,
            c.group as group_name,
            
            --- Procces Classification
            SUM(CASE 
            WHEN st.ZROUTING NOT LIKE '%SP%' THEN 1
            ELSE 0
            END)*-1 AS big_press,
            SUM(CASE 
            WHEN st.ZROUTING LIKE '%SP%'  THEN 1
            ELSE 0
            END) AS small_press,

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

        WHERE st.MTART = 'PRESS-IFP'

        GROUP BY st.DEST1, st.project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function get_detail_item_wss($where)
    {
        if ($where['type'] == 'kritis') {
            
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location
            WHERE main.DEST1 = ? AND main.MTART = 'WSS-SA'
            AND main.project_id = ?
            AND main.ZSTRENGTH < str.min_str
            AND ZPLNPH != 0
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location
            WHERE main.DEST1 = ? AND main.MTART = 'WSS-SA'
            AND main.project_id = ?
            AND main.ZSTRENGTH > str.max_str
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location
            WHERE main.DEST1 = ? AND main.MTART = 'WSS-SA'
            AND main.project_id = ?
            AND main.ZSTRENGTH >= str.min_str AND main.ZSTRENGTH <= str.max_str
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'all') {
            $query = $this->db->query("
            SELECT *, str.min_str,
                            CASE
                WHEN main.ZSTRENGTH < str.min_str THEN 'kritis'
                WHEN main.ZSTRENGTH > str.max_str THEN 'over'
                ELSE 'safe'
                END AS type
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location
            WHERE main.DEST1 = ? AND main.MTART = 'WSS-SA'
            AND main.project_id = ?
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array($where['customer'], $where['model']));
        }
        $result = $query->result_array();
        return $result ? $result : [];
    }
}
