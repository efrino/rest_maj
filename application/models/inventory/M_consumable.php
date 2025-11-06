<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_consumable extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->table = 'material_consumable';
        $this->master_table = (object)[
            'consumable' => 'material_consumable as mc',
            'tooling' => 'material_tooling as mt',
            'plant_Service' => 'material_plant_service as mps',
            'budget' => 'budget_all_department as bads',
            'reservation' => 'reservation_consumable',
            'master' => 'master_cost_center as mcc',
            'incoming' => 'incoming_consumable',
        ];
        $this->database = 'db_int';
        $this->load->model('M_sap');
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_master_cost_center()
    {
        $query = $this->db->select('*')
            ->from($this->master_table->master)
            ->get();

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_data_chart($code_material)
    {
        if ($code_material == 'empty') {
            $query = $this->db->select("mc.*, (mc.stok / mc.pcs_day) as strength")
                ->from($this->master_table->consumable)
                ->where('mc.stok !=', 0)
                ->get();
        } else if ($code_material) {
            $query = $this->db->select("mc.*, (mc.stok / mc.pcs_day) as strength")
                ->from($this->master_table->consumable)
                ->where('code_material', $code_material)
                ->get();
        } else {
            $query = $this->db->select("mc.*, (mc.stok / mc.pcs_day) as strength")
                ->from($this->master_table->consumable)
                ->limit('100')
                ->get();
        }


        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_master_data($type)
    {
        switch ($type) {
            case 'CONSUMABLE':
                $table = $this->master_table->consumable;
                break;
            case 'PLANT SERVICE':
            case 'ELECTRIC':
            case 'MECHANIC':
            case 'PNEUMATIC':
            case 'HYDRAULIC':
                $table = $this->master_table->plant_service;
                break;
            case 'TOOLING':
                $table = $this->master_table->tooling;
                break;
            default:
                $table = '';
                break;
        }

        $query = $this->db->select('*')
            ->from($table)
            ->get();

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function check_data($type)
    {
        switch ($type) {
            case 'CONSUMABLE':
                $table = $this->master_table->consumable;
                break;
            case 'PLANT SERVICE':
            case 'ELECTRIC':
            case 'MECHANIC':
            case 'PNEUMATIC':
            case 'HYDRAULIC':
                $table = $this->master_table->plant_service;
                break;
            case 'TOOLING':
                $table = $this->master_table->tooling;
                break;
            default:
                $table = '';
                break;
        }

        return $this->db->query("SELECT * FROM $table where code_material='" . $this->input->post('code_material') . "'")->num_rows();
    }

    public function upload_data($data = null, $type)
    {
        $clean_table = (object) array_map(function ($value) {
            return preg_replace('/\s+as\s+\w+/', '', $value);
        }, (array) $this->master_table);

        switch ($type) {
            case 'CONSUMABLE':
                $table = $clean_table->consumable;
                break;
            case 'PLANT SERVICE':
            case 'ELECTRIC':
            case 'MECHANIC':
            case 'PNEUMATIC':
            case 'HYDRAULIC':
                $table = $clean_table->plant_Service;
                break;
            case 'TOOLING':
                $table = $clean_table->tooling;
                break;
            default:
                // Log jika $type tidak valid
                $table = '';
                error_log("Invalid type provided: $type");
                break;
        }

        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item => $value) {
            $check = $this->db->where(array('code_material' => $value['code_material']))->get($table);
            if ($check->num_rows()) {
                $this->db->where(array('code_material' => $value['code_material']))
                    ->set(array(
                        'material_description'  => $value['material_description'],
                        'pcs_day'               => $value['pcs_day'],
                        'satuan'                => $value['satuan'],
                        'stok'                  => $value['stok'],
                        'strength'              => $value['strength'],
                        'lokasi'                => $value['lokasi'],
                        'user_update'           => $this->user_data->username,
                        'update_date'           => date("Y-m-d H:i:s")
                    ))->update($table);
            } else {
                $this->db->insert($table, $value);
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

    public function fetch_stock_sap($item)
    {
        $params = ['RPT' => 'STOCK_WAREHOUSE', 'P_MATNR' => $item];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function update_data_stock($data)
    {
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            foreach ($data as $item) {
                $check_table = $this->db->where(array('code_material' => $data['code_material']))->get($this->table);
                if ($check_table->num_rows()) {
                    $this->db->where(array('code_material' => $data['code_material']))
                        ->set(array(
                            'stok'  => $data['stok'],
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
    }

    public function fetch_budget_sap($ZCOST)
    {
        $params = ['RPT' => 'INT_WAREHOUSE', 'COSTCTR' => $ZCOST];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function update_data_budget($data)
    {
        $cleanedTable = str_replace(" as bads", "", $this->master_table->budget);

        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            $check_table = $this->db->where(array('ZCOST' => $data['ZCOST'], 'ZMATL' => $data['ZMATL'], 'ZPERIOD' => $data['ZPERIOD']))->get($cleanedTable);
            if ($check_table->num_rows()) {
                $this->db->where(array('ZCOST' => $data['ZCOST'], 'ZMATL' => $data['ZMATL'], 'ZPERIOD' => $data['ZPERIOD']))
                    ->set(array(
                        'ZQTY'          => $data['ZQTY'],
                        'updated_at'   => date("Y-m-d H:i:s"),
                    ))->update($cleanedTable);
            } else {
                $this->db->insert($cleanedTable, $data);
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
    public function get_master_data_budget($where)
    {
        $this->db->select('*')
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period']);

        if ($where['department'] !== 'ALL') {
            $this->db->where('ZCOST', $where['department']);
        }

        $this->db->order_by('ZQTY', 'DESC');
        $query = $this->db->get();

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_chart_actual_budget_all_dept($where)
    {
        // Cek dulu apakah ada data di ZPERIOD ini
        $count = $this->db
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->count_all_results();

        if ($count === 0) {
            return [
                'status' => 'empty',
                'message' => 'Data tidak ditemukan untuk periode tersebut',
                'data' => [],
            ];
        }

        // Step 1: Ambil total per ZNAME
        $mainQuery = $this->db->select("ZMATL, ZDESK, CONCAT(ZMATL, ' ', ZDESK) AS ZNAME, SUM(ZQTY) AS total_qty, SUM(ZPLAN) AS total_plan")
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->group_by(['ZMATL', 'ZDESK'])
            ->having('SUM(ZQTY) !=', 0)
            ->having('SUM(ZQTY) <= SUM(ZPLAN)')
            ->order_by('total_qty', 'DESC')
            ->get()
            ->result_array();

        // Step 2: Ambil detail dan index by ZNAME
        $detailQuery = $this->db->select("CONCAT(ZMATL, ' ', ZDESK) AS ZNAME, ZCOST, SUM(ZQTY) AS qty, SUM(ZPLAN) AS plan")
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->group_by(['ZMATL', 'ZDESK', 'ZCOST'])
            ->having('SUM(ZQTY) !=', 0)
            ->having('SUM(ZQTY) <= SUM(ZPLAN)')
            ->get()
            ->result_array();

        // Index detail by ZNAME
        $detailIndex = [];
        foreach ($detailQuery as $detail) {
            $zname = $detail['ZNAME'];
            if (!isset($detailIndex[$zname])) {
                $detailIndex[$zname] = [];
            }
            $detailIndex[$zname][] = [
                'ZCOST' => $detail['ZCOST'],
                'qty' => (int) $detail['qty'],
                'plan' => (int) $detail['plan']
            ];
        }

        // Gabungkan
        $dataGabung = [];
        foreach ($mainQuery as $row) {
            $zname = $row['ZNAME'];
            $row['zcost_info'] = $detailIndex[$zname] ?? [];
            $dataGabung[] = $row;
        }

        return [
            'status' => 'success',
            'message' => 'Data berhasil diambil ✨',
            'data' => $dataGabung,
        ];
    }

    public function get_chart_over_budget_all_dept($where)
    {
        // Cek dulu apakah ada data di ZPERIOD ini
        $count = $this->db
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->count_all_results();

        if ($count === 0) {
            return [
                'status' => 'empty',
                'message' => 'Data tidak ditemukan untuk periode tersebut',
                'data' => [],
            ];
        }

        // Step 1: Ambil total per ZNAME
        $mainQuery = $this->db->select("ZMATL, ZDESK, CONCAT(ZMATL, ' ', ZDESK) AS ZNAME, SUM(ZQTY) AS total_qty, SUM(ZPLAN) AS total_plan")
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->group_by(['ZMATL', 'ZDESK'])
            ->having('SUM(ZQTY) > SUM(ZPLAN)')
            ->order_by('total_qty', 'DESC')
            ->get()
            ->result_array();

        // Step 2: Ambil detail dan index by ZNAME
        $detailQuery = $this->db->select("CONCAT(ZMATL, ' ', ZDESK) AS ZNAME, ZCOST, SUM(ZQTY) AS qty, SUM(ZPLAN) AS plan")
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->group_by(['ZMATL', 'ZDESK', 'ZCOST'])
            ->having('SUM(ZQTY) > SUM(ZPLAN)')
            ->get()
            ->result_array();

        // Index detail by ZNAME
        $detailIndex = [];
        foreach ($detailQuery as $detail) {
            $zname = $detail['ZNAME'];
            if (!isset($detailIndex[$zname])) {
                $detailIndex[$zname] = [];
            }
            $detailIndex[$zname][] = [
                'ZCOST' => $detail['ZCOST'],
                'qty' => (int) $detail['qty'],
                'plan' => (int) $detail['plan']
            ];
        }

        // Gabungkan
        $dataGabung = [];
        foreach ($mainQuery as $row) {
            $zname = $row['ZNAME'];
            $row['zcost_info'] = $detailIndex[$zname] ?? [];
            $dataGabung[] = $row;
        }

        return [
            'status' => 'success',
            'message' => 'Data berhasil diambil ✨',
            'data' => $dataGabung,
        ];
    }


    public function get_chart_over_budget($where)
    {
        $query = $this->db->select("CONCAT(ZMATL, ' ', ZDESK) AS ZNAME, ZQTY, ZPLAN")
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->where('ZCOST', $where['department'])
            ->where('ZQTY > ZPLAN')
            ->order_by('ZQTY', 'DESC')
            ->limit(5)
            ->get();

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_chart_actual_budget($where)
    {
        $query = $this->db->select("CONCAT(ZMATL, ' ', ZDESK) AS ZNAME, ZQTY, ZPLAN")
            ->from($this->master_table->budget)
            ->where('ZPERIOD', $where['period'])
            ->where('ZCOST', $where['department'])
            ->where('ZQTY <= ZPLAN')
            ->order_by('ZQTY', 'DESC')
            ->limit(5)
            ->get();

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function upload_data_budget($data = null)
    {

        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item => $value) {
            $check = $this->db->where(array('ZMATL' => $value['ZMATL'], 'ZPERIOD' => $value['ZPERIOD'], 'ZCOST' => $value['ZCOST']))->get(str_replace(' as bads', '', $this->master_table->budget));
            if ($check->num_rows()) {
                $this->db->where(array('ZMATL' => $value['ZMATL'], 'ZPERIOD' => $value['ZPERIOD'], 'ZCOST' => $value['ZCOST']))
                    ->set(array(
                        'ZPLAN'         => $value['ZPLAN'],
                        'user_updated'   => $this->user_data->username,
                        'updated_at'   => date("Y-m-d H:i:s")
                    ))->update(str_replace(' as bads', '', $this->master_table->budget));
            } else {
                $this->db->insert(str_replace(' as bads', '', $this->master_table->budget), $value);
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

    public function insert_data_budget($data)
    {
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            $check = $this->db->where(array('ZMATL' => $data['ZMATL'], 'ZPERIOD' => $data['ZPERIOD'], 'ZCOST' => $data['ZCOST']))->get($this->master_table->budget);

            if ($check->num_rows()) {
                $this->db->where(array('ZMATL' => $data['ZMATL'], 'ZPERIOD' => $data['ZPERIOD'], 'ZCOST' => $data['ZCOST']))
                    ->set(array(
                        'ZDESK'         => $data['ZDESK'],
                        'ZPLAN'         => $data['ZPLAN'],
                        'user_updated'  => $this->user_data->username,
                        'updated_at'    => date("Y-m-d H:i:s")
                    ))->update(str_replace(' as bads', '', $this->master_table->budget));
            } else {
                $this->db->insert(str_replace(' as bads', '', $this->master_table->budget), $data);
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

    public function check_data_budget($department, $period)
    {
        return $this->db
            ->where('ZMATL', $department)
            ->where('ZPERIOD', $period)
            ->count_all_results($this->master_table->budget);
    }

    public function upload_data_incoming($data = null)
    {

        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item => $value) {
            // var_dump($value);
            $check = $this->db->where(array('ZMATL' => $value['ZMATL'], 'ZPERIOD' => $value['ZPERIOD']))->get($this->master_table->incoming);
            if ($check->num_rows()) {
                $this->db->where(array('ZMATL' => $value['ZMATL'], 'ZPERIOD' => $value['ZPERIOD']))
                    ->set(array(
                        'ZQTY'         => $value['ZQTY'],
                        'ZPLAN'        => $value['ZPLAN'],
                        'ZSATUAN'        => $value['ZSATUAN'],
                        'ZASPEK'        => $value['ZASPEK'],
                        'user_updated'   => $this->user_data->username,
                        'updated_at'   => date("Y-m-d H:i:s")
                    ))->update($this->master_table->incoming);
            } else {
                $this->db->insert($this->master_table->incoming, $value);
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

    public function get_master_data_incoming($where)
    {
        $query = $this->db->select('*')
            ->from($this->master_table->incoming)
            ->where('ZPERIOD', $where)
            ->order_by('ZASPEK')
            ->get();

        $result = $query->result_array();
        return $result ? $result : [];
    }


    public function insert_data_incoming($data)
    {
        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();

            $check = $this->db->where(array('ZMATL' => $data['ZMATL'], 'ZPERIOD' => $data['ZPERIOD']))->get($this->master_table->incoming);

            if ($check->num_rows()) {
                $this->db->where(array('ZMATL' => $data['ZMATL'], 'ZPERIOD' => $data['ZPERIOD']))
                    ->set(array(
                        'ZDESK'         => $data['ZDESK'],
                        'ZPLAN'         => $data['ZPLAN'],
                        'ZQTY'         => $data['ZQTY'],
                        // 'ZPENDING'         => $data['ZPENDING'],
                        'ZSATUAN'         => $data['ZSATUAN'],
                        'user_updated'  => $this->user_data->username,
                        'updated_at'    => date("Y-m-d H:i:s")
                    ))->update($this->master_table->incoming);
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

    public function get_chart_incoming($where)
    {
        $res = $this->db->query(
            "SELECT 
                CONCAT('ASPEK ', ZASPEK) AS ZASPEK, 
                (SUM(CASE 
                    WHEN ZASPEK IN (1, 2, 3, 4) AND ZQTY > 0 
                    THEN 1 ELSE 0 
                END) * 100.0) / 
                (SELECT COUNT(*) FROM incoming_consumable WHERE ZPERIOD = '$where') AS persentase
            FROM incoming_consumable
            WHERE ZPERIOD = '$where'
            GROUP BY incoming_consumable.ZASPEK

            UNION ALL

            SELECT 
                'PENDING' AS ZASPEK, 
                (COUNT(*) * 100.0) / 
                (SELECT COUNT(*) FROM incoming_consumable WHERE ZPERIOD = '$where') AS persentase
            FROM incoming_consumable
            WHERE ZPERIOD = '$where' AND (ZQTY - ZPLAN) < 0;
            "
        );

        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function update_data_reservation($data)
    {
        $tableName = $this->master_table->reservation;

        if ($data == null) {
            return false;
        } else {
            $this->db->trans_start();
            $check_table = $this->db->where(array('RSNUM' => $data['RSNUM'], 'RSPOS' => $data['RSPOS']))->get($tableName);
            if ($check_table->num_rows()) {
                $this->db->where(array('RSNUM' => $data['RSNUM'], 'RSPOS' => $data['RSPOS']))
                    ->set(array(
                        'BDMNG'          => (int) $data['BDMNG'],
                        'ENMNG'          => (int) $data['ENMNG'],
                        'ZDIFF'          => (int) $data['ZDIFF'],
                        'updated_at'   => date("Y-m-d H:i:s"),
                    ))->update($tableName);
            } else {
                var_dump($data['RSNUM'] . ', ' . $data['RSPOS']);
                $this->db->insert($tableName, $data);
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
    public function fetch_reservation_sap($data)
    {
        $params = ['RPT' => 'RESV_WAREHOUSE', 'COSTCTR' => $data, 'ZTGLFROM' => date('Ymd', strtotime('-1 day')), 'ZTGLTO' => date("Ymd")];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }
    public function fetch_act_incom_sap()
    {
        $params = ['RPT' => 'ACT_WAREHOUSE'];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }
    public function get_master_data_reservation($where)
    {
        $this->db->select('*')
            ->from($this->master_table->reservation)
            ->where('YEAR(BDTER)', $where['year'])
             ->where('MONTH(BDTER)', $where['month'])
             ->where('DAY(BDTER)', $where['day']);

        if (strtoupper($where['department']) != 'ALL') {
            $this->db->like('KOSTL', $where['department'], 'after');
        }

        $this->db->order_by('RSPOS', 'DESC');
        $query = $this->db->get();

        $result = $query->result_array();
        foreach ($result as &$row) {
            $row['BDMNG'] = (int) $row['BDMNG'];
            $row['ENMNG'] = (int) $row['ENMNG'];
            $row['ZDIFF'] = (int) $row['ZDIFF'];
        }
        return $result ? $result : [];
    }

}
