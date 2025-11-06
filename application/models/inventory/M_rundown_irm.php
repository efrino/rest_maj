<?php if (!defined('BASEPATH')) exit('No direct script allowed');


class M_rundown_irm extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_run';
        $this->table = 'stocks';
        $this->table_rundown = 'majsf_rundown.stocks';
        $this->table_rundown_trial = 'majsf_rundown.stocks_trial';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_stock_irm_excel()
    {
        $res = $this->db->query("			
        SELECT
                st.DEST1 AS customer,
                st.project_id AS model,
                m.model_name AS model_name,
                SUM(
                    CASE WHEN st.ZSTRENGTH < 1 THEN 1 ELSE 0 END
                ) AS kritis,
                SUM(
                    CASE WHEN st.ZSTRENGTH >= 1
                    AND st.ZSTRENGTH <= 3 THEN 1 ELSE 0 END
                ) AS safe,
                SUM(
                    CASE WHEN st.ZSTRENGTH > 3 THEN 1 ELSE 0 END
                ) AS over,
                AVG(
                    CASE WHEN st.ZSTRENGTH < 1 THEN st.LABST / st.ZMAJPH ELSE NULL END
                ) AS hours,
                COUNT(MATNR) AS total,
                COUNT(
                    DISTINCT CASE WHEN DEST2 = 'SINGLE PART' THEN st.MATNR ELSE NULL END
                ) AS single,
                COUNT(
                    DISTINCT CASE WHEN DEST2 = 'SEMI SUB ASSY' THEN st.MATNR ELSE NULL END
                ) AS semi,
                COUNT(
                    DISTINCT CASE WHEN DEST2 = 'SUB ASSY' THEN st.MATNR ELSE NULL END
                ) AS sa,
                COUNT(
                    DISTINCT CASE WHEN DEST2 = 'MODULE' THEN st.MATNR ELSE NULL END
                ) AS md,
                COUNT(
                    DISTINCT CASE WHEN st.DEST2 IN (
                        'SINGLE PART', 'SEMI SUB ASSY', 'SUB ASSY',
                        'MODULE'
                    ) THEN st.MATNR ELSE NULL END
                ) AS total_delivery_part
            FROM
                stocks st
            INNER JOIN
                    models m ON st.project_id = m.model
            WHERE
                MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
            GROUP BY
                DEST1,
                project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function get_stock_adj()
    {
        $res = $this->db->query("SELECT * FROM majsf_inventory.stock_irm_adjustment");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function get_detail_item($where)
    {
        if ($where['type'] == 'kritis') {
            $query = $this->db->query("
            SELECT
                *
            FROM
                stocks st
            WHERE
                MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
                AND DEST1 = ?
                AND project_id = ?
                AND st.ZSTRENGTH < 1
            GROUP BY
                MATNR", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT
                *
            FROM
                stocks st
            WHERE
                MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
                AND DEST1 = ?
                AND project_id = ?
                AND st.ZSTRENGTH > 3
            GROUP BY
                MATNR
            ORDER BY
                st.ZSTRENGTH DESC", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT
                *
            FROM
                stocks st
            WHERE
                MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
                AND DEST1 = ?
                AND project_id = ?
                AND st.ZSTRENGTH >= 1
                AND st.ZSTRENGTH <= 3
            GROUP BY
                MATNR
            ORDER BY
                st.ZSTRENGTH ASC", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'all') {
            $query = $this->db->query("
            SELECT
                *,
                CASE
                WHEN st.ZSTRENGTH < 1 THEN 'kritis'
                WHEN st.ZSTRENGTH > 3 THEN 'over'
                ELSE 'safe'
                END AS type
            FROM
                stocks st
            WHERE
                MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
                AND DEST1 = ?
                AND project_id = ?
            GROUP BY
                MATNR
            ORDER BY
                st.ZSTRENGTH ASC
                ", array($where['customer'], $where['model']));
        }

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_stock_sap()
    {
        $res = $this->db->query("			
        SELECT
            st.DEST1 AS customer,
            st.project_id AS model,
            SUM(
                CASE 
                    WHEN (
                        (
                            sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                            sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                        ) / sap.BQ
                    ) / st.ZPLNPH < 1 THEN 1 ELSE 0 
                END
            ) AS kritis,
            SUM(
                CASE 
                    WHEN (
                        (
                            sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                            sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                        ) / sap.BQ
                    ) / st.ZPLNPH >= 1 AND (
                        (
                            sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                            sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                        ) / sap.BQ
                    ) / st.ZPLNPH <= 3 THEN 1 ELSE 0 
                END
            ) AS safe,
            SUM(
                CASE 
                    WHEN (
                        (
                            sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                            sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                        ) / sap.BQ
                    ) / st.ZPLNPH > 3 THEN 1 ELSE 0 
                END
            ) AS over,
            AVG(
                CASE 
                    WHEN (
                        (
                            sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                            sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                        ) / sap.BQ
                    ) / st.ZPLNPH < 1 AND st.ZMAJPH > 0 THEN (
                        (
                            sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                            sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                        ) / sap.BQ
                    ) / st.ZPLNPH < 1 ELSE NULL 
                END
            ) AS hours,
            COUNT(st.MATNR) AS total,
            COUNT(
                DISTINCT CASE 
                    WHEN st.DEST3 = 'SINGLE PART' THEN st.MATNR ELSE NULL 
                END
            ) AS single,
            COUNT(
                DISTINCT CASE 
                    WHEN st.DEST3 = 'SEMI SUB ASSY' THEN st.MATNR ELSE NULL 
                END
            ) AS semi,
            COUNT(
                DISTINCT CASE 
                    WHEN st.DEST3 = 'SUB ASSY' THEN st.MATNR ELSE NULL 
                END
            ) AS sa,
            COUNT(
                DISTINCT CASE 
                    WHEN st.DEST3 = 'MODULE' THEN st.MATNR ELSE NULL 
                END
            ) AS md,
            COUNT(
                DISTINCT CASE 
                    WHEN st.DEST3 IN ('SINGLE PART', 'SEMI SUB ASSY', 'SUB ASSY', 'MODULE') THEN st.MATNR ELSE NULL 
                END
            ) AS total_delivery_part
        FROM
            stocks st
        LEFT JOIN (
            SELECT *
            FROM majsf_sap.Z_HARIGAMI_RUNDOWN_2
            GROUP BY MATNR
        ) sap ON sap.MATNR = st.MATNR
        WHERE
            st.MTART = 'IFRM'
            AND st.PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
        GROUP BY
            st.DEST1,
            st.project_id;
            ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    public function get_detail_item_sap($where)
    {
        if ($where['type'] == 'kritis') {
            $query = $this->db->query("
            SELECT
                st.MATNR, 
                st.MAKTX, 
                st.ZPLNPH, 
                st.MTART,
                st.BISMT, 
                st.`PROCESS`, 
                st.REMARK, 
                (
                    sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                    sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                ) / sap.BQ AS LABST, 
                (
                    (
                        sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                        sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                    ) / sap.BQ
                ) / st.ZPLNPH AS ZSTRENGTH
            FROM
                stocks st
            LEFT JOIN (
                SELECT *
                FROM majsf_sap.Z_HARIGAMI_RUNDOWN_2
                GROUP BY MATNR
            ) sap ON sap.MATNR = st.MATNR
            WHERE
                st.MTART = 'IFRM' 
                AND st.`PROCESS` IN ('TBN', 'ISA', 'MPI', 'YOSKA') 
                AND st.DEST1 = ?
                AND st.project_id = ?
            GROUP BY
                st.MATNR
            HAVING
                ZSTRENGTH < 1", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT
                st.MATNR, 
                st.MAKTX, 
                st.ZPLNPH, 
                st.MTART,
                st.BISMT, 
                st.`PROCESS`, 
                st.REMARK, 
                (
                    sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                    sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                ) / sap.BQ AS LABST, 
                (
                    (
                        sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                        sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                    ) / sap.BQ
                ) / st.ZPLNPH AS ZSTRENGTH
            FROM
                stocks st
            LEFT JOIN (
                SELECT *
                FROM majsf_sap.Z_HARIGAMI_RUNDOWN_2
                GROUP BY MATNR
            ) sap ON sap.MATNR = st.MATNR
            WHERE
                st.MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
                AND DEST1 = ?
                AND project_id = ?
            GROUP BY
                st.MATNR
            HAVING
                ZSTRENGTH > 3", array($where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT
                st.MATNR, 
                st.MAKTX, 
                st.ZPLNPH, 
                st.MTART, 
                st.BISMT,
                st.`PROCESS`, 
                st.REMARK, 
                (
                    sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                    sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                ) / sap.BQ AS LABST, 
                (
                    (
                        sap.SLOC_2001 + sap.SLOC_2002 + sap.SLOC_2003 + sap.SLOC_2004 +
                        sap.SLOC_2005 + sap.SLOC_2006 + sap.SLOC_2100 + sap.SLOC_2200
                    ) / sap.BQ
                ) / st.ZPLNPH AS ZSTRENGTH
            FROM
                stocks st
            LEFT JOIN (
                SELECT *
                FROM majsf_sap.Z_HARIGAMI_RUNDOWN_2
                GROUP BY MATNR
            ) sap ON sap.MATNR = st.MATNR
            WHERE
                st.MTART = 'IFRM'
                AND PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
                AND DEST1 = ?
                AND project_id = ?
            GROUP BY
                st.MATNR
            HAVING
                ZSTRENGTH >= 1
                AND ZSTRENGTH <= 3", array($where['customer'], $where['model']));
        }

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function update_stock_sap($response)
    {
        $this->db->trans_start();

        // Lakukan batch update
        foreach ($response as $item) {
            $check = $this->db->where(array('MATNR' => $item->MATNR, 'MTART' => 'ROH'))->get('majsf_sap.Z_HARIGAMI_RUNDOWN_2');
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

                $this->db->set($data)->update('majsf_sap.Z_HARIGAMI_RUNDOWN_2');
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

    public function rundown_sap()
    {
        $this->load->model('M_sap');
        $params = ['RPT' => 'ANDON', 'ACTION'     => 'STOCK_RM_SAP',];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);

        return $response;
    }

    public function po_sap()
    {
        $this->load->model('M_sap');
        $params = ['RPT' => 'SCH_PRPO', 'ACTION' => 'SCH_PO',];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);

        return $response;
    }
    public function delete_rundown_irm()
    {
        $this->db->where('MTART', 'IFRM');
        $this->db->empty_table($this->table_rundown);
    }

    public function get_shortage_stock($where)
    {
        if ($where['end']=='') {
            $res = $this->db->query("SELECT * FROM majsf_inventory.material_stock_shortage WHERE `date` = ? AND `date` > '2025-08-11'", array($where['start']));
        } else {
            $res = $this->db->query("SELECT * FROM majsf_inventory.material_stock_shortage WHERE `date` BETWEEN ? AND ? AND `date` > '2025-08-11'", array($where['start'], $where['end']));
        }
        // $this->sql = $this->db->last_query();
        // $this->count = $res->num_rows();
        $output = $res->result_array();
        // var_dump($output);
        return $output != 0 ? $output : [];
    }

    public function get_detail_item_ifrm($where)
    {
        if ($where['type'] == 'kritis') {
            
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.LOTCYCLE
            WHERE main.DEST1 = ? AND main.MTART = 'IFRM' AND main.PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
            AND main.project_id = ?
            AND main.ZSTRENGTH < str.min_str
            AND ZPLNPH != 0
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'over') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.LOTCYCLE
            WHERE main.DEST1 = ? AND main.MTART = 'IFRM' AND main.PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
            AND main.project_id = ?
            AND main.ZSTRENGTH > str.max_str
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array( $where['customer'], $where['model']));
        } else if ($where['type'] == 'safe') {
            $query = $this->db->query("
            SELECT *, str.min_str
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.LOTCYCLE
            WHERE main.DEST1 = ? AND main.MTART = 'IFRM' AND main.PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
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
            FROM stocks_trial main
            LEFT JOIN ms_strength str ON str.customer = main.DEST1 AND str.model = main.project_id AND main.MTART = str.location AND str.cycle_type = main.LOTCYCLE
            WHERE main.DEST1 = ? AND main.MTART = 'IFRM' AND main.PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')
            AND main.project_id = ?
            GROUP BY main.MATNR
            ORDER BY main.ZSTRENGTH ASC", array($where['customer'], $where['model']));
        }
        $result = $query->result_array();
        return $result ? $result : [];
    }
    public function get_stock_ifrm_excel()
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
                WHEN (st.DEST3 = 'TEIKI1'  AND st.ZSTRENGTH < ms.min_str)
                OR (st.DEST3 = 'TEIKI2'  AND st.ZSTRENGTH < ms.min_str)
                OR (st.DEST3 = 'TEIRYO1' AND st.ZSTRENGTH < ms.min_str)
                OR (st.DEST3 = 'TEIRYO2' AND st.ZSTRENGTH < ms.min_str)
                AND st.ZSTRENGTH != 0
                THEN 1
                WHEN st.ZSTRENGTH = 0 THEN 1 ELSE 0 END)*-1  AS kritis_total,
            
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

        WHERE st.MTART = 'IFRM'
        AND st.PROCESS IN ('TBN', 'ISA', 'MPI', 'YOSKA')

        GROUP BY st.DEST1, st.project_id
    ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }
}
