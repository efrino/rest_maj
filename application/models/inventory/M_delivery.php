<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_delivery extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
        $this->table = 'rpt_delivery_kembali';
        $this->table_monthly = 'rpt_delivery_kembali_monthly';
        $this->table_dn = 'rpt_delivery_dn_billing';
        $this->table_dn_monthly = 'rpt_delivery_dn_billing_monthly';
        $this->table_dn_detail = 'rpt_delivery_dn_billing_detail';
        $this->table_order = 'report_order_daily';
        $this->table_forecast = 'tmp_forecast_order';
        $this->database = 'db_inv';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_delivery_customer($period)
    {
        if ($period == 'DAILY') {
            $params = ['RPT' => 'REPORT_DN_ADM', 'ACTION' => 'DAILY'];
            $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
            return $response;
        } else {
            $params = ['RPT' => 'REPORT_DN_ADM', 'ACTION' => 'MONTHLY'];
            $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
            return $response;
        }
    }

    public function get_billing($period)
    {
        if ($period == 'DAILY') {
            $params = ['RPT' => 'RPT_BILLING', 'ACTION' => 'DAILY'];
            $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
            return $response;
        } else {
            $params = ['RPT' => 'RPT_BILLING', 'ACTION' => 'MONTHLY'];
            $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
            return $response;
        }
    }

    public function get_kembali_daily()
    {
        $params = ['RPT' => 'DN_KEMBALI', 'ACTION' => 'DAILY'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function get_kembali_monthly()
    {
        $params = ['RPT' => 'DN_KEMBALI', 'ACTION' => 'MONTHLY'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function get_resume_pgi_billing($period = "DAILY")
    {
        $params = ['RPT' => 'RESUME_PGI', 'ACTION' => $period];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function get_order_daily()
    {
        $params = ['RPT' => 'RPT_MODEL'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function insert_data_dn_billing($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('customer' => $item->ZCUST))->get($this->table_dn);
            if ($check->num_rows()) {
                $this->db->where(array('customer' => $item->ZCUST))
                    ->set(array(
                        'customer'        => $item->ZCUST,
                        'plan_dn'         => $item->ZPLAN_DNKBL,
                        'actual_dn'       => $item->ZACTUAL_DNKBL,
                        'minus_dn'        => $item->MINUS_DNKBL,
                        'plan_tp'         => $item->ZPLAN_TP,
                        'actual_tp'       => $item->ZACTUAL_TP,
                        'minus_tp'        => $item->MINUS_TP,
                        'plan_pgi'         => $item->ZPLAN_PGI,
                        'actual_pgi'       => $item->ZACTUAL_PGI,
                        'minus_pgi'        => $item->MINUS_PGI,
                        'plan_bill'         => $item->ZPLAN_BILL,
                        'actual_bill'       => $item->ZACTUAL_BILL,
                        'minus_bill'        => $item->MINUS_BILL,
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table_dn);
            } else {
                $this->db->insert($this->table_dn, array(
                        'customer'        => $item->ZCUST,
                        'plan_dn'         => $item->ZPLAN_DNKBL,
                        'actual_dn'       => $item->ZACTUAL_DNKBL,
                        'minus_dn'        => $item->MINUS_DNKBL,
                        'plan_tp'         => $item->ZPLAN_TP,
                        'actual_tp'       => $item->ZACTUAL_TP,
                        'minus_tp'        => $item->MINUS_TP,
                        'plan_pgi'         => $item->ZPLAN_PGI,
                        'actual_pgi'       => $item->ZACTUAL_PGI,
                        'minus_pgi'        => $item->MINUS_PGI,
                        'plan_bill'         => $item->ZPLAN_BILL,
                        'actual_bill'       => $item->ZACTUAL_BILL,
                        'minus_bill'        => $item->MINUS_BILL,
                        'update_date'     => date("Y-m-d H:i:s")
                    ));
                var_dump('insert');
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
    public function insert_data_dn_billing_monthly($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('customer' => $item->ZCUST))->get($this->table_dn_monthly);
            if ($check->num_rows()) {
                $this->db->where(array('customer' => $item->ZCUST))
                    ->set(array(
                        'plan_dn'         => $item->ZPLAN_DNKBL,
                        'actual_dn'       => $item->ZACTUAL_DNKBL,
                        'minus_dn'        => $item->MINUS_DNKBL,
                        'plan_tp'         => $item->ZPLAN_TP,
                        'actual_tp'       => $item->ZACTUAL_TP,
                        'minus_tp'        => $item->MINUS_TP,
                        'plan_pgi'         => $item->ZPLAN_PGI,
                        'actual_pgi'       => $item->ZACTUAL_PGI,
                        'minus_pgi'        => $item->MINUS_PGI,
                        'plan_bill'         => $item->ZPLAN_BILL,
                        'actual_bill'       => $item->ZACTUAL_BILL,
                        'minus_bill'        => $item->MINUS_BILL,
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table_dn_monthly);
                    var_dump('update');
            } else {
                $this->db->insert($this->table_dn_monthly, array(
                        'customer'        => $item->ZCUST,
                        'plan_dn'         => $item->ZPLAN_DNKBL,
                        'actual_dn'       => $item->ZACTUAL_DNKBL,
                        'minus_dn'        => $item->MINUS_DNKBL,
                        'plan_tp'         => $item->ZPLAN_TP,
                        'actual_tp'       => $item->ZACTUAL_TP,
                        'minus_tp'        => $item->MINUS_TP,
                        'plan_pgi'         => $item->ZPLAN_PGI,
                        'actual_pgi'       => $item->ZACTUAL_PGI,
                        'minus_pgi'        => $item->MINUS_PGI,
                        'plan_bill'         => $item->ZPLAN_BILL,
                        'actual_bill'       => $item->ZACTUAL_BILL,
                        'minus_bill'        => $item->MINUS_BILL,
                        'update_date'     => date("Y-m-d H:i:s")
                    ));
                var_dump('insert');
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
    public function insert_data_dn_billing_detail($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('no_dn' => $item->BSTNK))->get($this->table_dn_detail);
            if ($check->num_rows()) {
                $this->db->where(array('no_dn' => $item->BSTNK))
                    ->set(array(
                        'customer'        => $item->ZCUST,
                        'delivery_date'   => $item->ERDAT,
                        'so_date'         => $item->ZTGLSO,
                        'no_dn'           => $item->BSTNK,
                        'no_so'           => $item->VBELV,
                        'kembali_date'    => $item->ZDNKBL,
                        'tp_date'         => $item->BUDAT,
                        'tp_mark'         => $item->ZCLOSED3,
                        'kembali_pgi_mark'=> $item->ZCHECKDN,
                        'pgi_date'        => $item->WADAT_IST,
                        'billing_date'    => $item->ZBILL,
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table_dn_detail);
                    // var_dump('update' . $item->BSTNK. ' ' . $item->ZCUST);
                $error = $this->db->error(); 

                if ($error['code'] != 0) {
                    var_dump($this->db->last_query());
                    var_dump($error);
                }
            } else {
                $this->db->insert($this->table_dn_detail, array(
                        'customer'        => $item->ZCUST,
                        'delivery_date'   => $item->ERDAT,
                        'so_date'         => $item->ZTGLSO,
                        'no_dn'           => $item->BSTNK,
                        'no_so'           => $item->VBELV,
                        'kembali_date'    => $item->ZDNKBL,
                        'tp_date'         => $item->BUDAT,
                        'tp_mark'         => $item->ZCLOSED3,
                        'kembali_pgi_mark'=> $item->ZCHECKDN,
                        'pgi_date'        => $item->WADAT_IST,
                        'billing_date'    => $item->ZBILL,
                        'update_date'     => date("Y-m-d H:i:s")
                    ));
                var_dump('insert');
                $error = $this->db->error(); 
    
                if ($error['code'] != 0) {
                    var_dump($this->db->last_query());
                    var_dump($error);
                }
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

    public function get_dn_daily(){
    
        try {
            //code...
            $query = $this->db->select('*')
            ->from($this->table_dn)
            ->get();
            $res = $query->result_array();
            $this->count = $query->num_rows();
            // var_dump($this->count);
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }
    public function get_dn_monthly(){
    
        try {
            //code...
            $query = $this->db->select('*')
            ->from($this->table_dn_monthly)
            ->get();
            $res = $query->result_array();
            $this->count = $query->num_rows();
            // var_dump($this->count);
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }
    public function get_dn_resume($cust='all'){
    
        try {
            //code...
            $query = $this->db->from('resume_dn_priority')->order_by('delivery_date', 'DESC');
            if ($cust!='all' && $cust!='SAP') {
                $cust = strpos($cust,'SAP') !== false? 'ADM P4': (strpos($cust,'KAP') !== false? 'ADM P5' : $cust);
                $query = $query->where('customer',$cust)->limit(5);
            } else if ($cust=='SAP'){
                $query = $this->db->select('delivery_date, SUM(total_dn) AS total_dn, SUM(high_gr) AS high_gr, SUM(med_gr) AS med_gr, SUM(low_gr) AS low_gr, SUM(total_gr) AS total_gr, SUM(high_bill) AS high_bill, SUM(med_bill) AS med_bill, SUM(low_bill) AS low_bill');
                $query = $query->where('customer','ADM P1')->or_where('customer', 'ADM P4')->group_by('delivery_date')->limit(5);

            };

            $query = $query->get();
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($this->db->last_query());
                var_dump($error);
            }
            $res = $query->result_array();
            $this->count = $query->num_rows();
            $res = array_reverse($res);
            // var_dump($this->count);
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }
    public function get_dn_resume_trial($cust='all'){
    
        try {
            //code...
            $query = $this->db->from('resume_dn_priority')->order_by('delivery_date', 'DESC');
            if ($cust!='all' && $cust!='SAP') {
                $cust = strpos($cust,'SAP') !== false? 'ADM P4': (strpos($cust,'KAP') !== false? 'ADM P5' : $cust);
                $query = $query->where('customer',$cust)->limit(5);
            } else if ($cust=='SAP'){
                $query = $this->db->select('delivery_date, SUM(total_dn) AS total_dn, SUM(high_gr) AS high_gr, SUM(med_gr) AS med_gr, SUM(low_gr) AS low_gr, SUM(total_gr) AS total_gr, SUM(high_bill) AS high_bill, SUM(med_bill) AS med_bill, SUM(low_bill) AS low_bill');
                $cust = strpos($cust,'SAP') !== false? 'ADM P4': (strpos($cust,'KAP') !== false? 'ADM P5' : $cust);
                $query = $query->where('customer','ADM P1')->or_where('customer', 'ADM P4')->group_by('delivery_date')->limit(5);

            };

            $query = $query->get();
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($this->db->last_query());
                var_dump($error);
            }
            $res = $query->result_array();
            $this->count = $query->num_rows();
            $res = array_reverse($res);
            // var_dump($this->count);
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }

    public function get_dn_detail($cust='all'){
    
        try {
            //code...
            $query = $this->db->select('*')
            ->from($this->table_dn_detail)
            ->where('MONTH(delivery_date) >= MONTH(CURDATE())-2')
            ->where('YEAR(delivery_date) = YEAR(CURDATE())')
            ->where('YEAR(billing_date) = "0000"')
            // ->order_by('delivery_date', 'ASC')
            ->order_by("CASE 
                           WHEN kembali_date = '0000-00-00' AND DATEDIFF(NOW(), delivery_date) >= 2 THEN 1
                           WHEN kembali_date = '0000-00-00' THEN 2
                           ELSE 3
                        END
                        ")
                        ->order_by('billing_date', 'ASC')
                        ->order_by('kembali_date', 'ASC')
                        ->order_by('tp_date', 'ASC')
                        ->order_by('pgi_date', 'ASC');
            if ($cust!='all') {
                $cust = strpos($cust,'SAP') !== false? 'ADM P4': (strpos($cust,'KAP') !== false? 'ADM P5' : $cust);
                $query = $query->where('customer',$cust);
            };
            $query = $query->get();
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($this->db->last_query());
                var_dump($error);
            }
            // var_dump($query);
            $res = $query->result_array();
            $this->count = $query->num_rows();
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }

    public function insert_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('customer' => $item->ZCUST))->get($this->table);
            if ($check) {
                $this->db->where(array('customer' => $item->ZCUST))
                    ->set(array(
                        'customer'        => $item->ZCUST,
                        'plan_dn'         => $item->ZPLAN_DN,
                        'actual_dn'       => $item->ZACTUAL_DN,
                        'minus_dn'        => $item->MINUS_DN,
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table);
                    var_dump('update');
            } else {
                $this->db->insert($this->table, $data);
                var_dump('insert');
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

    public function get_data($value = "", $key = "", $where = null)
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

    public function insert_data_monthly($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('customer' => $item->ZCUST))->get($this->table_monthly);
            if ($check) {
                $this->db->where(array('customer' => $item->ZCUST))
                    ->set(array(
                        'customer'        => $item->ZCUST,
                        'plan_dn'         => $item->ZPLAN_DN,
                        'actual_dn'       => $item->ZACTUAL_DN,
                        'minus_dn'        => $item->MINUS_DN,
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table_monthly);
            } else {
                $this->db->insert($this->table_monthly, $data);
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

    public function get_data_monthly($value = "", $key = "", $where = null)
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
        $res = $this->my_db->get($this->table_monthly);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_data_order($value = "", $key = "", $where = null)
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
        $res = $this->my_db->get($this->table_order);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function insert_data_order($data = null)
    {
        $this->db = $this->load->database($this->database, TRUE);
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('model' => $data['model']))->get($this->table_order);
            if ($check->num_rows()) {
                $this->db->where(array('model' => $data['model']))
                    ->set(array(
                        'model'          => $data['model'],
                        'yesterday'      => $data['yesterday'],
                        'today'          => $data['today'],
                        'tomorrow'       => $data['tomorrow'],
                        'ket_today'      => $data['ket_today'],
                        'ket_tomorrow'   => $data['ket_tomorrow'],
                        'update_date'    => date("Y-m-d H:i:s")
                    ))->update($this->table_order);
            } else {
                $this->db->insert($this->table_order, $data);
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

    public function coba()
    {
        $params = ['RPT' => 'ANDON', 'ACTION' => 'IFP'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function insert_data_pallet($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $this->db->insert('registrasi_pallet', $data);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    function upload_file($imagepath, $file_name, $size = false, $overwrite = false, $field_name, $file_extension)
    {
        //validasi image
        if (!file_exists($imagepath)) {
            mkdir($imagepath, 0775);
        }
        $current_time = date("Ymd H:i:s");
        $current_time = str_replace(" ", "_", $current_time);
        $current_time = str_replace(":", "-", $current_time);
        //$imageval = $this->query_model->getQuery('row', '*', 'mssettingfile', array('SettingFileID' => 1));
        $config['upload_path'] = $imagepath;
        $config['allowed_types'] = $file_extension;
        $config['file_name'] = $file_name . "_" . $current_time;
        if ($size != false) {
            $config['max_size'] = $size;
        }
        //$config['max_width'] = $imageval->Width;
        //$config['max_height'] = $imageval->Height;
        $config['overwrite'] = $overwrite;

        $this->upload->initialize($config);

        if ($this->upload->do_upload($field_name)) {
            $data['error_flag'] = 0;
            $data['data'] = $this->upload->data();
            $data['message'] = false;
        } else {
            $data['error_flag'] = 1;
            $data['data'] = false;
            $data['message'] = $this->upload->display_errors();
        }

        return $data;
    }


    public function get_data_pallet($date)
    {
        $query = $this->db->select('*')
            ->from('registrasi_pallet')
            ->where('date', $date) // Ganti 'date_column' dengan nama kolom yang sesuai di tabel Anda
            ->group_by(['stakeholder', 'pallet_flow', 'front_photo_location'])
            ->get();

        $result = $query->result(); // Menggunakan result() untuk mendapatkan semua hasil query
        return $result ? $result : [];
    }

    public function get_jumlah_transaction($date)
    {
        $query = $this->db->select('*')
            ->from('registrasi_pallet')
            ->where('date', $date) // Ganti 'date_column' dengan nama kolom yang sesuai di tabel Anda
            ->group_by(['stakeholder', 'pallet_flow', 'front_photo_location'])
            ->get();

        $result = $query->num_rows(); // Menggunakan result() untuk mendapatkan semua hasil query
        return $result ? $result : 1;
    }

    public function get_delivery_cycle_sap()
    {
        $params = ['RPT' => 'CYCLE_DELIVERY', 'TDID' => 'Z002', 'TDOBJECT' => 'VBBK', 'TDSPRAS' => 'EN'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function store_delivery($data)
    {
        $this->db->trans_start();
        // var_dump($data);
        foreach ($data as $item) {
            $check = $this->db->get_where('cycle_delivery_sap', ['VBELN' => $item->VBELN]);

            switch (substr($item->VBELN, 0, 1)) {
                case 'P':
                    if (substr($item->VBELN, 0, 2) == 'P1') {
                        $customer = 'ADM PLANT 1';
                    } elseif (substr($item->VBELN, 0, 2) == 'P4') {
                        $customer = 'ADM PLANT 4';
                    } elseif (substr($item->VBELN, 0, 2) == 'P5') {
                        $customer = 'ADM PLANT 5';
                    } elseif (substr($item->VBELN, 0, 3) == 'PJP') {
                        $customer = 'MMKI';
                    }
                    break;

                case 'T':
                    $customer = 'TMMIN';
                    break;

                case 'G':
                    $customer = 'GAYA MOTOR';
                    break;

                case 'H':
                    $customer = 'HMMI';
                    break;

                case 'M':
                    if (substr($item->VBELN, 0, 3) == 'M12' || substr($item->VBELN, 0, 3) == 'M22') {
                        $customer = 'MKM';
                    } else if (substr($item->VBELN, 0, 3) == 'MKR' || substr($item->VBELN, 0, 3) == 'CNC' || substr($item->VBELN, 0, 3) == 'MKI' || substr($item->VBELN, 0, 3) == 'MCN') {
                        $customer = 'MMKI';
                    }
                    break;

                default:
                    $customer = 'OTHER';
                    break;
            }

            switch ($customer) {
                case 'ADM PLANT 1':
                case 'ADM PLANT 4':
                case 'GAYA MOTOR':
                case 'MKM':
                    $eta = 1.5;
                    break;

                case 'ADM PLANT 5':
                case 'TMMIN':
                case 'HMMI':
                case 'MKM':
                    $eta = 2;
                    break;

                default:
                    $eta = 1;
                    break;
            }
            // if (strpos($item->VSNMR_V, 'AM') !== false || strpos($item->VSNMR_V, 'PM') !== false) {
            //     $dateTime = DateTime::createFromFormat('h:i:s A', $item->VSNMR_V);
            //     $item->VSNMR_V = $dateTime->format('h:i:s');
            // }

            if ($item->VSNMR_V) {   
                if (strlen($item->VSNMR_V) == 5) {
                    $vsnmr_v_time = DateTime::createFromFormat('H:i', $item->VSNMR_V);
                } elseif (strlen($item->VSNMR_V) == 8) {
                    $vsnmr_v_time = DateTime::createFromFormat('H:i:s', $item->VSNMR_V);
                } elseif (strlen($item->VSNMR_V) == 7) {
                    $vsnmr_v_time = DateTime::createFromFormat('H:i:s', $item->VSNMR_V);
                }
                if ($vsnmr_v_time) {
                    $hours = floor($eta);
                    $minutes = ($eta - $hours) * 60;
                    $vsnmr_v_time->modify("-{$hours} hours -{$minutes} minutes");
                    $etd = $vsnmr_v_time->format('H:i');
                } else {
                    $etd = false;
                }
                if (((int)substr($etd, 0, 2)) % 2 == 0 && $etd !== false && $customer == 'ADM PLANT 4') {
                    $vsnmr_v_time->modify("+1 hour");
                    $etd = $vsnmr_v_time->format('H:i');
                }
            } else {
                $etd = '';
            }
            // var_dump($check->num_rows());
            if ($check->num_rows() > 0) {
                $this->db->where(['VBELN' => $item->VBELN]);
                // var_dump($item->VBELN);
                $this->db->set(array(
                    // 'VDATU'          => $item->VDATU,
                    'ETA'            => $item->VSNMR_V,
                    'ETD'            => $etd,
                    'LFSTK'          => $item->LFSTK,
                    // 'CYCLE'          => $item->CYCLE,
                    'ACT'            => ($item->LFSTK == 'C') ? 1 : 0,
                    'ERZET'          => $item->ERZET,
                    'ERDAT'          => $item->ERDAT,
                    'update_date'    => date("Y-m-d H:i:s")
                ))->update('cycle_delivery_sap');
            } else {
                $data_insert = array(
                    'VBELN'          => $item->VBELN,
                    'CUSTOMER'       => $customer,
                    'VDATU'          => $item->VDATU,
                    'ETA'            => $item->VSNMR_V,
                    'ETD'            => $etd,
                    'VBTYP'          => $item->VBTYP,
                    'BSTNK'          => $item->BSTNK,
                    'KUNNR'          => $item->KUNNR,
                    'LFSTK'          => $item->LFSTK,
                    'CYCLE'          => $item->CYCLE,
                    'ERZET'          => $item->ERZET,
                    'ERDAT'          => $item->ERDAT,
                    'PLAN'           => 1,
                    'ACT'            => ($item->LFSTK == 'C') ? 1 : 0
                );

                $this->db->insert('cycle_delivery_sap', $data_insert);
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

    public function get_mieruka_delivery_cycle_sap()
    {
        $params = ['RPT' => 'DETAIL_CYCLE_DELIVERY', 'TDID' => 'Z002', 'TDOBJECT' => 'VBBK', 'TDSPRAS' => 'EN'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }




    public function store_delivery_detail($data)
    {
        $this->db->trans_start();
        // var_dump($data);
        foreach ($data as $item) {
            $check = $this->db->where(['VBELN' => $item->VBELN, 'MATNR' => $item->MATNR])->get('mieruka_delivery');

            switch (substr($item->VBELN, 0, 1)) {
                case 'P':
                    if (substr($item->VBELN, 0, 2) == 'P1') {
                        $customer = 'ADM PLANT 1';
                    } elseif (substr($item->VBELN, 0, 2) == 'P4') {
                        $customer = 'ADM PLANT 4';
                    } elseif (substr($item->VBELN, 0, 2) == 'P5') {
                        $customer = 'ADM PLANT 5';
                    } elseif (substr($item->VBELN, 0, 3) == 'PJP') {
                        $customer = 'MMKI';
                    }
                    break;

                case 'T':
                    $customer = 'TMMIN';
                    break;

                case 'G':
                    $customer = 'GAYA MOTOR';
                    break;

                case 'H':
                    $customer = 'HMMI';
                    break;

                case 'M':
                    if (substr($item->VBELN, 0, 3) == 'M12' || substr($item->VBELN, 0, 3) == 'M22') {
                        $customer = 'MKM';
                    } else if (substr($item->VBELN, 0, 3) == 'MKR' || substr($item->VBELN, 0, 3) == 'CNC' || substr($item->VBELN, 0, 3) == 'MKI' || substr($item->VBELN, 0, 3) == 'MCN') {
                        $customer = 'MMKI';
                    }
                    break;

                default:
                    $customer = 'OTHER';
                    break;
            }

            switch ($customer) {
                case 'ADM PLANT 1':
                case 'ADM PLANT 4':
                case 'GAYA MOTOR':
                case 'MKM':
                    $eta = 1.5;
                    break;

                case 'ADM PLANT 5':
                case 'TMMIN':
                case 'HMMI':
                case 'MKM':
                    $eta = 2;
                    break;

                default:
                    $eta = 1;
                    break;
            }
            if (strpos($item->VSNMR_V, 'AM') !== false || strpos($item->VSNMR_V, 'PM') !== false) {
                $dateTime = DateTime::createFromFormat('h:i:s A', $item->VSNMR_V);
                $item->VSNMR_V = $dateTime->format('h:i:s');
            }

            if ($item->VSNMR_V) {
                if (strlen($item->VSNMR_V) == 5) {
                    $vsnmr_v_time = DateTime::createFromFormat('H:i', $item->VSNMR_V);
                } elseif (strlen($item->VSNMR_V) == 8) {
                    $vsnmr_v_time = DateTime::createFromFormat('H:i:s', $item->VSNMR_V);
                } elseif (strlen($item->VSNMR_V) == 7) {
                    $vsnmr_v_time = DateTime::createFromFormat('H:i:s', $item->VSNMR_V);
                }
                if ($vsnmr_v_time) {
                    $hours = floor($eta);
                    $minutes = ($eta - $hours) * 60;
                    $vsnmr_v_time->modify("-{$hours} hours -{$minutes} minutes");
                    $etd = $vsnmr_v_time->format('H:i');
                } else {
                    $etd = false;
                }
                if (((int)substr($etd, 0, 2)) % 2 == 0 && $etd !== false && $customer == 'ADM PLANT 4') {
                    $vsnmr_v_time->modify("+1 hour");
                    $etd = $vsnmr_v_time->format('H:i');
                }
            } else {
                $etd = '';
            }

            if ($check->num_rows()) {
                $this->db->where(['VBELN' => $item->VBELN, 'MATNR' => $item->MATNR]);
                $this->db->set(array(
                    'VDATU'          => $item->VDATU,
                    'ETA'            => $item->VSNMR_V,
                    'ETD'            => $etd,
                    'LFSTK'          => $item->LFSTK,
                    // 'CYCLE'          => $item->CYCLE,
                    'ACT'            => ($item->LFSTK == 'C') ? 1 : 0,
                    'KWMENG'          => $item->KWMENG,
                    'LFIMG'          => $item->LFIMG,
                    'BISMT'          => $item->BISMT,
                    'update_date'    => date("Y-m-d H:i:s")
                ))->update('mieruka_delivery');
            } else {
                $data_insert = array(
                    'VBELN'          => $item->VBELN,
                    'CUSTOMER'       => $customer,
                    'VDATU'          => $item->VDATU,
                    'MATNR'          => $item->MATNR,
                    'ETA'            => $item->VSNMR_V,
                    'ETD'            => $etd,
                    'VBTYP'          => $item->VBTYP,
                    'BSTNK'          => $item->BSTNK,
                    'KUNNR'          => $item->KUNNR,
                    'LFSTK'          => $item->LFSTK,
                    'CYCLE'          => $item->CYCLE,
                    'KWMENG'         => $item->KWMENG,
                    'LFIMG'          => $item->LFIMG,
                    'BISMT'          => $item->BISMT,
                    'PLAN'           => 1,
                    'ACT'            => ($item->LFSTK == 'C') ? 1 : 0
                );

                $this->db->insert('mieruka_delivery', $data_insert);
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

    public function get_delivery_cycle()
    {
        $today = date('Ymd');
        $tomorrow = date('Ymd', strtotime($today . ' +1 day'));
        $res = $this->db->query("			
		SELECT
            VDATU,
            MAX(VBELN) AS VBELN,
            a.CYCLE,
            SUM(PLAN) AS PLAN,
            SUM(ACT) AS ACT,
            a.customer, b.etd
        FROM
            cycle_delivery a
            LEFT JOIN control_prepare.cycle b ON b.customer = a.CUSTOMER AND b.cycle = a.CYCLE
        WHERE
            VDATU BETWEEN '$today' AND '$tomorrow'
        GROUP BY
            a.vdatu,
            a.CYCLE,
            a.customer
        ORDER BY
            a.customer,
            a.CYCLE;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_delivery_sap()
    {
        $today = date('Ymd');
        $tomorrow = date('Ymd', strtotime($today . ' +1 day'));
        $res = $this->db->query("			
		SELECT
            VDATU,
            MAX(VBELN) AS VBELN,
            a.CYCLE,
            SUM(PLAN) AS PLAN,
            SUM(ACT) AS ACT,
            a.customer, b.etd
        FROM
            cycle_delivery_sap a
            LEFT JOIN control_prepare.cycle b ON b.customer = a.CUSTOMER AND b.cycle = a.CYCLE
        WHERE
            VDATU BETWEEN '$today' AND '$tomorrow'
        GROUP BY
            a.vdatu,
            a.CYCLE,
            a.customer
        ORDER BY
            a.customer,
            a.CYCLE;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_delivery_sap_trial()
    {
        $today = date('Ymd');
        $tomorrow = date('Ymd', strtotime($today . ' +1 day'));
        $res = $this->db->query("			
		SELECT
    VDATU,
    MAX(VBELN) AS VBELN,
    a.CYCLE,
    MIN(a.ETD) AS ETD, -- Mengambil ETD terendah (atau bisa gunakan MAX jika mau ETD tertinggi)
    SUM(PLAN) AS PLAN,
    SUM(ACT) AS ACT,
    a.customer
FROM
    cycle_delivery_sap a
WHERE
    (
        (
            (TIME(a.ETD) < '07:00:00' OR TIME(a.ETD) >= '23:00:00')
            AND VDATU = '$tomorrow'
        )
        OR
        (
            TIME(a.ETD) BETWEEN '07:00:00' AND '23:00:00'
            AND VDATU = '$today'
        )
    )
    #VDATU BETWEEN '$today' AND '$tomorrow'
    AND customer <> 'ADM PLANT 4'
GROUP BY
    a.ETD,
    a.VDATU,
    a.customer
ORDER BY
    a.customer,
    a.CYCLE;

        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_breakdown_delivery($where, $type)
    {
        if ($type == 'ALL') {
            $query = $this->db->select('*')
                ->from('cycle_delivery_sap')
                ->where('customer', $where['customer'])
                ->where('cycle', $where['cycle'])
                ->where('vdatu', $where['vdatu'])
                ->get();
        } else if ($type == 'P4') {
            $query = $this->db->select('*')
                ->from('cycle_delivery_sap')
                ->where('customer', $where['customer'])
                ->like('ETD', substr($where['time'], 0, 2), 'after')
                ->where('vdatu', $where['vdatu'])
                ->get();
        }

        $result = $query->result_array();
        return $result ? $result : [];
    }

    public function get_delivery_sap_trial_p4()
    {
        $today = date('Ymd');
        $tomorrow = date('Ymd', strtotime($today . ' +1 day'));
        $res = $this->db->query("			
		SELECT
            VDATU,
            MAX(VBELN) AS VBELN,
            a.CYCLE,
            TIME_FORMAT(MIN(a.ETD),'%H:%i:%s')  AS ETD,
            SUM(PLAN) AS PLAN,
            SUM(ACT) AS ACT,
            a.customer
        FROM
            cycle_delivery_sap a
        WHERE
            VDATU = '$today'
            AND customer = 'ADM PLANT 4'
        GROUP BY
            a.ETD,
            a.VDATU,
            a.customer
        ORDER BY
            a.customer,
            a.ETD;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function get_delivery_item_sap($so_number)
    {
        $params = ['RPT' => 'GET_DATA_PARTIAL', 'ZVGBELSO' => $so_number];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }
    public function get_delivery_item_sap_full($so_number)
    {
        $params = ['RPT' => 'TRIAL_GET_DATA_PARTIAL', 'ZVGBELSO' => $so_number];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }
    public function store_delivery_item_sap($items)
    {
        $this->db->trans_start();
        foreach ($items as $item) {
            $item->update_date = date("Y-m-d H:i:s");
            $check = $this->db->where(['VBELN' => $item->VBELN, 'MATNR' => $item->MATNR])->get('cycle_delivery_item_sap');
            if($check->num_rows()){
                $this->db->where(['VBELN' => $item->VBELN, 'MATNR' => $item->MATNR]);
                $this->db->set($item)->update('cycle_delivery_item_sap');
            } else {
                $this->db->insert('cycle_delivery_item_sap', $item);  
            }
        };
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function get_delivery_item_by_vbeln($vbeln)
    {
        $res = $this->db->query("			
		SELECT *
        FROM
            cycle_delivery_item_sap a
        WHERE
            VBELN = '$vbeln'

        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_delivery_by_cust_hour($vdatu, $customer, $hourMinute){

        $res = $this->db->query("			
		SELECT
            ca.*,
            cda.MATNR,
            cda.KWMENG,
            cda.LFIMG,
            cda.ERZET,
            cda.ERDAT,
            cda.BISMT
        FROM
            cycle_delivery_sap ca
        INNER JOIN cycle_delivery_item_sap cda ON ca.VBELN = cda.VBELN
        WHERE
            ca.VDATU = '$vdatu' AND DATE_FORMAT(ca.ETD, '%H:%i') = '$hourMinute'
            AND ca.customer = '$customer'
        ORDER BY
            ca.VDATU,
            ca.ETD;
        ");
        // $res = $this->db->query("			
		// SELECT *
        // FROM
        //     cycle_delivery_sap a
        // WHERE
        //     VDATU = '$vdatu' AND DATE_FORMAT(ETD, '%H:%i') = '$hourMinute'
        //     AND customer = '$customer'
        // ORDER BY
        //     a.customer,
        //     a.VDATU,
        //     a.ETD;
        // ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    
    public function get_mdfo_monthly($ZSPMON)
    {
        $params = ['RPT' => 'GET_DAILY_MDFO', 'ZSPMON' => $ZSPMON];
        $response =  $this->M_sap->getFunction('Z_RFC_GET_STOCK', $params, [], false);
        return $response;
    }
    
    public function get_volume_order_full_sap()
    {
        $params = ['RPT' => 'PLANACT_ORDER'];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }
    
    public function store_volume_order($items)
    {
        $this->db->trans_start();
        foreach ($items as $item) {
            $item->updated_at = date("Y-m-d H:i:s");
            $check = $this->db->where(['MATNR' => $item->MATNR,'ZCUST' => $item->ZCUST, 'ZMODEL' => $item->ZMODEL])->get('report_volume_order');
            if($check->num_rows()){
                $this->db->where(['MATNR' => $item->MATNR,'ZCUST' => $item->ZCUST, 'ZMODEL' => $item->ZMODEL]);
                $this->db->set($item)->update('report_volume_order');
            } else {
                $status = $this->db->insert('report_volume_order', $item);  
            }
        };
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function store_volume_order_trial($items)
    {
        $this->db->trans_start();
        foreach ($items as $item) {
            $item->updated_at = date("Y-m-d H:i:s");
            $check = $this->db->where(['MATNR' => $item->MATNR,'ZCUST' => $item->ZCUST, 'ZMODEL' => $item->ZMODEL])->get('report_volume_order_copy');
            if($check->num_rows()){
                $this->db->where(['MATNR' => $item->MATNR,'ZCUST' => $item->ZCUST, 'ZMODEL' => $item->ZMODEL]);
                $this->db->set($item)->update('report_volume_order_copy');
            } else {
                $status = $this->db->insert('report_volume_order_copy', $item);  
            }
        };
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
    public function store_mdfo_daily($items)
    {
        try {
            //code...
            $values = [];
            foreach ($items as $row) {
                $values[] = "('" . $row->customer . "', '" . $row->part_no . "', '" . $row->model . "', '" . $row->date_order . "', '" . $row->qty_order . "')";
            }
            $sql = "
            INSERT INTO majsf_glc.ms_mdfo_daily (customer, part_no, model, date_order, qty_order)
                    VALUES " . implode(", ", $values) . "
                    ON DUPLICATE KEY UPDATE 
                        date_order = VALUES(date_order),
                        customer = VALUES(customer),
                        part_no = VALUES(part_no),
                        updated_at = NOW()
                    ";
                    
                    // var_dump($sql);
            $res = $this->db->query($sql);
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($error);
            }

            return $res;
        } catch (\Throwable $th) {
            var_dump($th);
            // return $th;
        }
    }
    
    public function get_volume_order_group_old(){
    
        $res = $this->db->query("			
            SELECT
                ZCUST as customer,
                MIN(ZPROJECT) as project,
                ZMODEL as model,
                MIN(VBELN) AS VBELN,
                
                SUM(ZYESTERDAY) AS yesterday,
                SUM(ZTODAY) AS today,
                SUM(ZTOMORROW) AS tomorrow,
                SUM(ZPLANDAILY) AS plan_daily,
                SUM(ZACTDAILY) AS act_daily,
                SUM(ZDIFFDAILY) AS diff_daily,
                
                CASE WHEN SUM(ZDIFFDAILY) < 0 THEN 'TURUN' ELSE 'NAIK' END AS status_daily,
                
                SUM(ZPLANCUMM) AS plan_acum,
                SUM(ZACTCUMM) AS act_acum,
                SUM(ZDIFFCUMM) AS diff_acum,
                
                CASE WHEN SUM(ZDIFFCUMM) < 0 THEN 'TURUN' ELSE 'NAIK' END AS status_acum,
                
                MIN(created_at) AS created_at,
                MIN(updated_at) AS updated_at

            FROM report_volume_order
            GROUP BY ZCUST, ZMODEL
            ORDER BY 
                CASE 
                    WHEN ZCUST LIKE '%ADM%' OR ZCUST LIKE '%HMMI%' OR ZCUST LIKE '%HPM%' OR ZCUST LIKE '%MKM%' OR ZCUST LIKE '%MMKI%' OR ZCUST LIKE '%SIM%' OR ZCUST LIKE '%TMMIN%' THEN 0
                    ELSE 1
                END,
                ZCUST ASC;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_volume_order_group(){
    
        $res = $this->db->query("			
            SELECT
                CASE WHEN ZCUST LIKE '%ADM%' OR ZCUST LIKE '%TMMIN%' THEN '1' 
                WHEN ZCUST LIKE '%MKM%' OR ZCUST LIKE '%MMKI%' OR ZCUST LIKE '%HMMI%' THEN '2'
                ELSE '' END AS group_no,

                CASE WHEN ZCUST LIKE '%P4%' OR ZCUST LIKE '%P1%' THEN 'SAP' 
                WHEN ZCUST LIKE '%P5%' THEN 'KAP' 
                ELSE ZCUST END AS alias,
            
                ZCUST as customer,
                MIN(ZPROJECT) as project,
                ZMODEL as model,
                MIN(VBELN) AS VBELN,
                
                SUM(ZYESTERDAY) AS yesterday,
                SUM(ZTODAY) AS today,
                SUM(ZTOMORROW) AS tomorrow,
                SUM(ZPLANDAILY) AS plan_daily,
                SUM(ZACTDAILY) AS act_daily,
                SUM(ZDIFFDAILY) AS diff_daily,
                
                CASE WHEN SUM(ZDIFFDAILY) < 0 THEN 'TURUN' 
                    WHEN SUM(ZDIFFDAILY) > 0 THEN 'NAIK' 
                    ELSE 'SAMA' END AS status_daily,
                
                SUM(ZPLANCUMM) AS plan_acum,
                SUM(ZACTCUMM) AS act_acum,
                SUM(ZDIFFCUMM) AS diff_acum,
                
                CASE WHEN SUM(ZDIFFCUMM) < 0 THEN 'TURUN' 
                    WHEN SUM(ZDIFFCUMM) > 0 THEN 'NAIK' 
                    ELSE 'SAMA' END AS status_acum,

                SUM(ZBLNN) AS month,
                SUM(ZBLNN1) AS next_month,
                SUM(ZDIFFBLN) AS diff_month,
                
                CASE WHEN SUM(ZDIFFBLN) < 0 THEN 'TURUN'
                    WHEN SUM(ZDIFFBLN) > 0 THEN 'NAIK' 
                    ELSE 'SAMA' END AS status_month,
                
                SUM(REVISI) AS REVISI,
                
                MIN(created_at) AS created_at,
                MIN(updated_at) AS updated_at

            FROM report_volume_order_copy
            GROUP BY ZCUST, ZMODEL
            ORDER BY 
                CASE 
                    WHEN ZCUST LIKE '%ADM%' OR ZCUST LIKE '%HMMI%' OR ZCUST LIKE '%HPM%' OR ZCUST LIKE '%MKM%' OR ZCUST LIKE '%MMKI%' OR ZCUST LIKE '%SIM%' OR ZCUST LIKE '%TMMIN%' THEN 0
                    ELSE 1
                END,
                ZCUST ASC;
        ");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    
    public function get_volume_order_full_old(){
    
        try {
            //code...
            $query = $this->db->select('*')
            ->from('report_volume_order')->get();
            $res = $query->result_array();
            $this->count = $query->num_rows();
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }
    public function get_volume_order_full(){
    
        try {
            //code...
            $query = $this->db->select('*')
            ->from('report_volume_order_copy')->get();
            $res = $query->result_array();
            $this->count = $query->num_rows();
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }

    public function get_forecast_monthly($date){
    
        try {
            //code...
            $query = $this->db->select('*')
            ->from($this->table_forecast . ' fc')
            ->where('MONTH(date) >= MONTH("'.$date.'")')
            ->where('YEAR(date) = YEAR("'.$date.'")')
            ->join('majsf_rundown.models m',' fc.project = m.model ', 'inner')
            ->get();
            $res = $query->result_array();
            $this->count = $query->num_rows();
            // var_dump($this->count);
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }
}
