<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Report_delivery extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_delivery']);
        $this->table = 'rpt_delivery_kembali';
    }

    public function index_get()
    {
        $period = $this->get('period');
        $response = $this->M_delivery->get_delivery_customer($period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_ANDON_DN) ? $response->data->ZVIEW_ANDON_DN : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function kembali_get()
    {
        $period = $this->get('period');
        if ($period == 'DAILY') {
            // $table = 'rpt_delivery_kembali';
            $output = $this->M_delivery->get_data();
        } else if ($period == 'MONTHLY') {
            // $table = 'rpt_delivery_kembali_monthly';
            $output = $this->M_delivery->get_data_monthly();
        }
        // $output = $this->M_delivery->get_data_kembali($table, null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function monthly_get()
    {
        $response = $this->M_delivery->get_delivery_monthly();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_ANDON_DN) ? $response->data->ZVIEW_ANDON_DN : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function sap_dn_billing_get()
    {
        $period = $this->get('period');
        $response = $this->M_delivery->get_kembali_daily();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_ANDON_DN) ? $response->data->ZVIEW_ANDON_DN : [];
            var_dump($output);
        }

        $this->M_delivery->insert_data($output);
    }
    public function sap_dn_billing_detail_get()
    {
        $period = $this->get('period');
        $response = $this->M_delivery->get_resume_pgi_billing();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZDT_PGI2) ? $response->data->ZDT_PGI2 : [];
            var_dump($output);
        }

        // $this->M_delivery->insert_data($output);
    }
    public function sap_get()
    {
        $response = $this->M_delivery->get_kembali_daily();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_ANDON_DN) ? $response->data->ZVIEW_ANDON_DN : [];
            var_dump($output);
        }

        $this->M_delivery->insert_data($output);
    }

    public function sap_monthly_get()
    {
        $response = $this->M_delivery->get_kembali_monthly();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_ANDON_DN) ? $response->data->ZVIEW_ANDON_DN : [];
        }

        $this->M_delivery->insert_data_monthly($output);
    }

    public function order_post()
    {
        $response = $this->M_delivery->get_order_daily();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_MODEL) ? $response->data->ZVIEW_MODEL : [];
        }
        $data_insert = [];
        foreach ($output as $key => $value) {
            $data_insert = array(
                'model'          => $value->ZMODEL,
                'yesterday'      => $value->ZYESTERDAY,
                'today'          => $value->ZTODAY,
                'tomorrow'       => $value->ZTOMORROW,
                'ket_today'      => $value->ZKETTODAY,
                'ket_tomorrow'   => $value->ZKETTOMM,
            );
            $this->M_delivery->insert_data_order($data_insert);
        }
    }

    public function order_get()
    {
        $output = $this->M_delivery->get_data_order(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    
    public function billing_get()
    {
        $period = $this->get('period');
        $response = $this->M_delivery->get_billing($period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_ANDON_DN) ? $response->data->ZVIEW_ANDON_DN : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    function compressImage($source, $destination, $quality)
    {
        // mendapatkan info image
        $imgInfo = getimagesize($source);
        $mime = $imgInfo['mime'];
        // membuat image baru
        switch ($mime) {
            // proses kode memilih tipe tipe image 
            case 'image/jpeg':
                $image = imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $image = imagecreatefrompng($source);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($source);
                break;
            default:
                $image = imagecreatefromjpeg($source);
        }

        // Menyimpan image dengan ukuran yang baru
        imagejpeg($image, $destination, $quality);

        // Return image
        return $destination;
    }

    public function pallet_post()
    {
        $this->auth('Module.Create.PalletRegistration');
        $response = $this->post('pallet');
        $filteredArray = array_filter($this->post('pallet'));
        $resultArray = array_values($filteredArray);
        if (!empty($resultArray)) {

            if (isset($_FILES['front_photo']['name']) && isset($_FILES['side_photo']['name'])) {
                $filteredQtyArray = array_filter($this->post('qty'));
                $filteredRemark = array_filter($this->post('remark'));
                $filteredNote = array_filter($this->post('note'));

                // Check if the count of filtered pallet and qty arrays are the same
                if (count($filteredArray) != count($filteredQtyArray)) {
                    $response['status'] = false;
                    $response['messages'] = "Jumlah Pallet dan Quantity yang diisi tidak sesuai";
                    $this->set_response($response, REST_Controller::HTTP_OK);
                    return;
                }
                $date = $this->post('date');
                $filteredQtyArray = array_values($filteredQtyArray);
                $filteredRemark = array_values($filteredRemark);
                $filteredNote = array_values($filteredNote);
                $count_transaction = $this->M_delivery->get_jumlah_transaction($date);
                foreach ($resultArray as $key => $value) {
                    $shift = $this->post('shift');
                    $username = $this->user_data->username;
                    $valid_extensions = array("jpg", "jpeg", "png");
                    $extension_front = str_replace('image/', '', $_FILES['front_photo']['type']);
                    $extension_side = str_replace('image/', '', $_FILES['side_photo']['type']);
                    if (in_array($extension_front, $valid_extensions) && in_array($extension_side, $valid_extensions)) {
                        $front_photo_location = './file/foto-registrasi-pallet/' . 'front-' . $username . '-' . date("dmY")  . '-' . $count_transaction . '.' . $extension_front;
                        $side_photo_location = './file/foto-registrasi-pallet/' . 'side-' . $username . '-' . date("dmY") .  '-' . $count_transaction . '.'  . $extension_side;
                        move_uploaded_file($_FILES['front_photo']['tmp_name'], $front_photo_location);
                        move_uploaded_file($_FILES['side_photo']['tmp_name'], $side_photo_location);
                    } else {
                        $message = 'Only .jpg, .jpeg and .png Image allowed to upload';
                    }
                    $data_insert = array(
                        'date'                  => $date,
                        'shift'                 => $shift,
                        'time_shift'            => $shift == '1' ? $date . ' ' . '07:15:00' : $date . ' ' . '20:00:00',
                        'stakeholder'           => !empty($this->post('customer')) ? $this->post('customer') : $this->post('vendor'),
                        'pallet_type'           => $resultArray[$key],
                        'qty'                   => $filteredQtyArray[$key],
                        'remark'                => !$filteredRemark ? '' : $filteredRemark[$key],
                        'note'                  => !$filteredNote ? '' : trim($filteredNote[$key]),
                        'pallet_flow'           => strtoupper($this->post('pallet_flow')),
                        'front_photo_location'  => $front_photo_location,
                        'side_photo_location'   => $side_photo_location,
                        'user_created'          => $username,
                        'created_at'            => date("Y-m-d H:i:s"),
                    );
                    $update = $this->M_delivery->insert_data_pallet($data_insert);
                    // $update = null;

                    if ($update) {
                        $response = [
                            'success'  => true,
                            'messages' => "Data has been saved",
                        ];
                    } else {
                        $response['status'] = false;
                        $response['messages'] = "Failed to save data";
                    }
                }
            } else {
                $response['status'] = false;
                $response['messages'] = "Mobil belum difoto";
            }
        } else {
            $response['status'] = false;
            $response['messages'] = "Data Pallet tidak lengkap";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function pallet_get()
    {
        $output = $this->M_delivery->get_data_pallet($this->get('date'));
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function delivery_get()
    {
        $response = $this->M_delivery->get_delivery_cycle_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $raw_data = isset($response->data->ZGET_DELIVERY) ? $response->data->ZGET_DELIVERY : [];

            // Hapus duplikat VBELNcycle
            $filtered_output = [];
            foreach ($raw_data as $item) {
                if (!isset($filtered_output[$item->VBELN])) {
                    $filtered_output[$item->VBELN] = $item;
                }
            }

            // Ubah kembali ke array numerik
            $output = array_values($filtered_output);
        }
        // var_dump($output);
        $this->M_delivery->store_delivery($output);
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function delivery_detail_get()
    {
        $response = $this->M_delivery->get_mieruka_delivery_cycle_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZDELIVERY) ? $response->data->ZDELIVERY : [];
        }

        $this->M_delivery->store_delivery_detail($output);
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function delivery_cycle_get()
    {
        $response = $this->M_delivery->get_delivery_cycle();

        foreach ($response as $item) {
            $customer = $item->customer;

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }

            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer][] = $item;
        }

        $this->set_response($groupedData, REST_Controller::HTTP_OK);
    }
    public function delivery_cycle_sap_get()
    {
        $response = $this->M_delivery->get_delivery_sap();

        foreach ($response as $item) {
            $customer = $item->customer;

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }

            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer][] = $item;
        }

        $this->set_response($groupedData, REST_Controller::HTTP_OK);
    }
    public function delivery_cycle_trial_get()
    {
        $all = $this->M_delivery->get_delivery_sap_trial();
        $p4 = $this->M_delivery->get_delivery_sap_trial_p4();

        $response = array_merge($all, $p4);

        foreach ($response as $item) {
            $customer = $item->customer;

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }

            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer][] = $item;
        }
        $this->set_response($groupedData, REST_Controller::HTTP_OK);
    }
    public function delivery_breakdown_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'cycle' => $this->get('cycle'),
            'vdatu' => $this->get('vdatu'),
        ];
        $response = $this->M_delivery->get_breakdown_delivery($where, 'ALL');

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function delivery_breakdown_p4_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'time' => $this->get('time'),
            'vdatu' => $this->get('vdatu'),
        ];
        $response = $this->M_delivery->get_breakdown_delivery($where, 'P4');

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function detail_delivery_get()
    {
        $so_number =  $this->get('so_number');
        $response = $this->M_delivery->get_delivery_item_sap($so_number);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_PARTIAL) ? $response->data->ZGET_PARTIAL : [];
        }

        $result = [];

        // Proses grouping berdasarkan MATNR
        foreach ($output as $row) {
            $matnr = $row->MATNR; // Akses sebagai object, bukan array

            if (!isset($result[$matnr])) {
                $result[$matnr] = (array) $row; // Ubah stdClass ke array
                $result[$matnr]['LFIMG'] = (int) $row->LFIMG; // Konversi LFIMG ke integer
                $result[$matnr]['KWMENG'] = (int) $row->KWMENG; // Konversi KWMENG ke integer
            } else {
                $result[$matnr]['LFIMG'] += (int) $row->LFIMG; // Tambahkan LFIMG
            }
        }

        // Ubah hasil ke array numerik
        $output = array_values($result);
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
    public function detail_delivery_sap_get()
    {
        $so_number =  $this->get('so_number');
        $response = $this->M_delivery->get_delivery_item_sap($so_number);
        $response = json_decode($response);
        
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function delivery_cycle_item_sync_sap_get()
    {
        $response = $this->M_delivery->get_delivery_cycle_sap();
        $response = json_decode($response);
        $output1 = [];
        if ($response->success) {
            $raw_data = isset($response->data->ZGET_DELIVERY) ? $response->data->ZGET_DELIVERY : [];

            // Hapus duplikat VBELN
            $filtered_output = [];
            foreach ($raw_data as $item) {
                if (!isset($filtered_output[$item->VBELN])) {
                    $filtered_output[$item->VBELN] = $item;
                }
            }

            // Ubah kembali ke array numerik
            $output1 = array_values($filtered_output);
        }

        foreach ($output1 as $item) {
            $response = $this->M_delivery->get_delivery_item_sap_full($item->VBELN);
            $response = json_decode($response);
            $output = [];
            if ($response->success) {
                $output = isset($response->data->ZGET_PARTIAL) ? $response->data->ZGET_PARTIAL : [];
            }
            $customer = $item->customer;

            $status = $this->M_delivery->store_delivery_item_sap($output);

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }

            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer]['data'] = $output;
            $groupedData[$customer]['status'] = $status;
        }
        $this->set_response($output1, REST_Controller::HTTP_OK);
    }
    public function delivery_cycle_item_get()
    {
        $all = $this->M_delivery->get_delivery_sap_trial();
        $p4 = $this->M_delivery->get_delivery_sap_trial_p4();
        
        $response = array_merge($all, $p4);
        
        foreach ($response as $item) {
            $customer = $item->customer;
            $detailItem = $this->M_delivery->get_delivery_item_by_vbeln($item->VBELN);

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }
            $item->parts = $detailItem;
            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer][] = $item;
        }
        $this->set_response($groupedData, REST_Controller::HTTP_OK);
    }
    public function delivery_cycle_all_get()
    {
        $all = $this->M_delivery->get_delivery_sap_trial();
        $p4 = $this->M_delivery->get_delivery_sap_trial_p4();
        
        $response = array_merge($all, $p4);
        // foreach ($response as &$row) {  // pakai & supaya langsung ubah value array
        //     $row->ACT  = $row->PLAN;
        // }
        foreach ($response as $item) {
            $customer = $item->customer;
            $hourMinute = date("H:i", strtotime($item->ETD));
            $detailSo = $this->M_delivery->get_delivery_by_cust_hour($item->VDATU, $customer,$hourMinute);
            
            // foreach ($detailSo as $value) {
            //     $detailItem = $this->M_delivery->get_delivery_item_by_vbeln($value->VBELN);
            //     $value->detail_item = $detailItem;
            // }

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }
            $item->details = $detailSo;
            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer][] = $item;
        }
        $this->set_response($groupedData, REST_Controller::HTTP_OK);
    }
    public function delivery_cycle_allt_get()
    {
        $all = $this->M_delivery->get_delivery_sap_trial();
        $p4 = $this->M_delivery->get_delivery_sap_trial_p4();
        
        $response = array_merge($all, $p4);
        foreach ($response as &$row) {  // pakai & supaya langsung ubah value array
            $row->ACT  = $row->PLAN;
        }
        var_dump($response);
        foreach ($response as $item) {
            $customer = $item->customer;
            $hourMinute = date("H:i", strtotime($item->ETD));
            $detailSo = $this->M_delivery->get_delivery_by_cust_hour($item->VDATU, $customer,$hourMinute);
            // foreach ($detailSo as $value) {
            //     $detailItem = $this->M_delivery->get_delivery_item_by_vbeln($value->VBELN);
            //     $value->detail_item = $detailItem;
            // }

            // Jika key belum ada, buat array kosong untuk customer tersebut
            if (!isset($groupedData[$customer])) {
                $groupedData[$customer] = [];
            }
            $item->details = $detailSo;
            // Tambahkan item ke array berdasarkan customer
            $groupedData[$customer][] = $item;
        }
        $this->set_response($groupedData, REST_Controller::HTTP_OK);
    }

    public function mdfo_sap_get($params = '')
    {
        $month = $params == ''? $this->get('month') : $params;
        $response = $this->M_delivery->get_mdfo_monthly($month);
        $response = json_decode($response);
        $output = [];
            if ($response->success) {
                $output = isset($response->data->T_ZPLNDNST) ? $response->data->T_ZPLNDNST : [];
            }

        $result = new stdClass();

        foreach ($output as $key => $value) {
            $qty = [];
            // $qty = new stdClass();
            $month = DateTime::createFromFormat('Ym', $value->SPMON);
            for ($i = 0; $i < $month->format('t'); $i++) {
                $fullDate = $value->SPMON . str_pad(($i+1), 2, '0', STR_PAD_LEFT);
                $date = DateTime::createFromFormat('Ymd', $fullDate);
                $qty[$i] = ["date" => $date->format('Y-m-d')  ,"qty" => (int)$value->{'T' . ($i + 1)}];
            }
            // $value->plan_daily = (int)$qty[date('j')];
            // $value->plan_accum = array_sum(array_slice($qty, 0, date('j') + 1));
            $value->details = $qty;
            $value->TOT = (int)$value->TOT;
        }
        $result->items = $output;

        
        $this->set_response($result, REST_Controller::HTTP_OK);
        return $result;
    }
    public function mdfo_sap_sync_get()
    {
        $month =  $this->get('month');
        $mdfo_sap = $this->mdfo_sap_get($month)->items;

        $output = [];
        foreach ($mdfo_sap as $key => $value){
            // var_dump($value->details);
            foreach($value->details as $val){
                // var_dump($val);
                $output[] = (object)[
                    "part_no"=> $value->MATNR,
                    "customer"=> $value->ZCUST,
                    "model"=> $value->ZMODEL,
                    "date_order"=> $val['date'],
                    "qty_order"=> $val['qty'],
                ];
            }
        };
        $response = $this->M_delivery->store_mdfo_daily($output);
        if ($response) {
            $response = [
                "status" => true,
                "message" => "Update MDFO Daily " . $month . " Successful!",
            ];
        }
        // $result = $output;

        
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function volume_order_sync_sap_get()
    {
        $volume_sap = $this->M_delivery->get_volume_order_full_sap();
        $volume_sap = json_decode($volume_sap);
        if ($volume_sap->success) {

            $status = $this->M_delivery->store_volume_order_trial($volume_sap->data->ZPLANACT_ORDER);
            $response['Success'] = true;
            $response['Message'] = 'Update SAP Success';
        } else {
            $response['Success'] = false;
            $response['Message'] = 'Update SAP Failed';

        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function volume_order_sync_sap_trial_get()
    {
        $volume_sap = $this->M_delivery->get_volume_order_full_sap();
        $volume_sap = json_decode($volume_sap);
        if ($volume_sap->success) {

            $status = $this->M_delivery->store_volume_order_trial($volume_sap->data->ZPLANACT_ORDER);
            $response['Success'] = true;
            $response['Message'] = 'Update SAP Success';
        } else {
            $response['Success'] = false;
            $response['Message'] = 'Update SAP Failed';

        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function volume_order_get()
    {
        $full = $this->M_delivery->get_volume_order_full();
        $group = $this->M_delivery->get_volume_order_group();
        // $full = json_decode($full);
        // $group = json_decode($group);
        $response['full'] = $full;
        $response['group'] = $group;
        
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function volume_order_trial_get()
    {
        $date =  $this->get('date');
        $full = $this->M_delivery->get_volume_order_full();
        $group = $this->M_delivery->get_volume_order_group();
        // $full = json_decode($full);
        // $group = json_decode($group);
        $response['full'] = $full;
        $response['group'] = $group;
        
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function detail_delivery_dn_sap_get()
    {
        $response = $this->M_delivery->get_resume_pgi_billing("MONTHLY");
        $response = json_decode($response);
        
        $this->set_response($response->data->ZDT_PGI2, REST_Controller::HTTP_OK);
    }

    public function sync_delivery_dn_sap_get()
    {
        $data_sap_daily = '';
        $data_sap_daily = $this->M_delivery->get_resume_pgi_billing();
        $data_sap_monthly = $this->M_delivery->get_resume_pgi_billing("MONTHLY");
        $data_sap_daily = json_decode($data_sap_daily);
        $data_sap_monthly = json_decode($data_sap_monthly);
        if ($data_sap_daily->success && $data_sap_monthly->success) {
            var_dump(count($data_sap_daily->data->ZDT_PGI2));
            var_dump(count($data_sap_monthly->data->ZDT_PGI2));
            $status = $this->M_delivery->insert_data_dn_billing($data_sap_daily->data->ZVIEW_ANDON_DN);
            var_dump('dn_billing = ' . $status);
            $status = $this->M_delivery->insert_data_dn_billing_monthly($data_sap_monthly->data->ZVIEW_ANDON_DN);
            var_dump('dn_billing-month = ' . $status);
            $status = $this->M_delivery->insert_data_dn_billing_detail($data_sap_monthly->data->ZDT_PGI2);
            var_dump('dn_billing-detail = ' . $status);
            $response['Success'] = true;
            $response['Message'] = 'Update SAP Success';
        } else {
            $response['Success'] = false;
            if ($data_sap_daily->success) {
                $response['Message'] = 'Update Monhtly SAP Failed';
            } else if($data_sap_monthly->success) {
                $response['Message'] = 'Update Daily SAP Failed';
            } else {
                $response['Message'] = 'Update SAP Failed';
            }

        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function dn_sap_get()
    {
        $response = $this->M_delivery->get_resume_pgi_billing();
        $response = json_decode($response);
        
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function dn_summary_get()
    {
        $period = $this->get('period');
        if ($period == 'DAILY') {
            # code...
            $response = $this->M_delivery->get_dn_daily();
        } else if ($period == 'MONTHLY'){
            $response = $this->M_delivery->get_dn_monthly();
        }
        // $response = json_decode($response);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function dn_detail_get()
    {
        $cust = $this->get('customer');
        $response = $cust? $this->M_delivery->get_dn_detail($cust): $this->M_delivery->get_dn_detail() ;
        // $response = json_decode($response);
        foreach ($response as &$row) {  // pakai & supaya langsung ubah value array
            $row['deliery_date']  = $row['so_date'];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function dn_resume_get()
    {
        $cust = $this->get('customer');
        $response = $cust? $this->M_delivery->get_dn_resume($cust): $this->M_delivery->get_dn_resume() ;

        foreach ($response as &$row) {  // pakai & supaya langsung ubah value array
            $row['total_dn']  = (int) $row['total_dn'];
            $row['low_gr']    = (int) $row['low_gr'];
            $row['med_gr']    = (int) $row['med_gr'];
            $row['high_gr']   = (int) $row['high_gr'];
            $row['total_gr']  = (int) $row['total_gr'];
            $row['low_bill']  = (int) $row['low_bill'];
            $row['med_bill']  = (int) $row['med_bill'];
            $row['high_bill'] = (int) $row['high_bill'];
        }
        // $response = json_decode($response);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function dn_resume_trial_get()
    {
        $cust = $this->get('customer');
        $response = $cust? $this->M_delivery->get_dn_resume_trial($cust): $this->M_delivery->get_dn_resume_trial() ;

        foreach ($response as &$row) {  // pakai & supaya langsung ubah value array
            $row['total_dn']  = (int) $row['total_dn'];
            $row['low_gr']    = (int) $row['low_gr'];
            $row['med_gr']    = (int) $row['med_gr'];
            $row['high_gr']   = (int) $row['high_gr'];
            $row['total_gr']  = (int) $row['total_gr'];
            $row['low_bill']  = (int) $row['low_bill'];
            $row['med_bill']  = (int) $row['med_bill'];
            $row['high_bill'] = (int) $row['high_bill'];
        }
        // $response = json_decode($response);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function forecast_order_get()
    {
        $date =  $this->get('date');
        $response = $this->M_delivery->get_forecast_monthly($date);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
