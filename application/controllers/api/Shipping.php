<?php
ob_start();
defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);

class Shipping extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_lkh', 'inventory/M_shipping']);
    }

    public function index_post()
    {
        $time = date('H:i:s');
        $date = date('Y-m-d');

        if (date('l', strtotime($date)) == 'Friday' && $time >= '14:00:00' && $time <= '23:00:00') {
            $ORDERDATE = date('Ymd', strtotime("+3 day"));
        } elseif ($time >= '00:00:00' && $time <= '06:00:00') {
            $ORDERDATE = date('Ymd', strtotime("+1 day"));
        } elseif ($time >= '06:00:01' && $time <= '18:59:00') {
            $ORDERDATE = date('Ymd', strtotime("+1 day"));
        } elseif ($time >= '19:00:01' && $time <= '23:59:00') {
            $ORDERDATE = date('Ymd', strtotime("+1 day"));
        }
        
        //$ORDERDATE = date('20250623');
        $response = $this->M_shipping->get_label($ORDERDATE);
        
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_SCAN) ? $response->data->ZVIEW_SCAN : [];
        }
        var_dump($ORDERDATE);
        var_dump($output);
        $data_insert = [];
        foreach ($output as $key => $value) {
            $data_insert = array(
                'part_number'       => $value->MATNR,
                'job_number'        => $value->BISMT,
                'period'            => $value->SPMON,
                'delivery_date'     => $value->DELDATE,
                'etd'               => substr($value->DELTIME, 0, 2) . ':' . substr($value->DELTIME, 2, 2) . ':' . substr($value->DELTIME, 4, 4),
                'eta'               => substr($value->DELDATE, 0, 4) . '-' . substr($value->DELDATE, 4, 2) . '-' . substr($value->DELDATE, 6, 2) . ' ' . substr($value->DELTIME, 0, 2) . ':' . substr($value->DELTIME, 2, 2) . ':' . substr($value->DELTIME, 4, 4),
                'cycle'             => $value->DELCYCLE,
                'barcode'           => $value->ZLBX,
                'qty'               => $value->BEHMG,
                'plan'              => substr($value->ZLBX, 0, 3),
                'create_date'       => date("Y-m-d H:i:s")
            );
            $insert = $this->M_shipping->insert_data($data_insert);
        }

        $response = $data_insert;
        if (!$response) {
            $response = 'Data Belum Diupload';
        } else {
            $response = 'Data Berhasil Diimport';
        }
        echo ($response);
    }

    public function index_get()
    {
        $time = date('H:i:s');
        $date = date('Y-m-d');

        if (date('l', strtotime($date)) == 'Friday' && $time >= '14:00:00' && $time <= '23:00:00') {
            $ORDERDATE = date('Ymd', strtotime("+3 day"));
        } elseif ($time >= '00:00:00' && $time <= '06:00:00') {
            $ORDERDATE = date('Ymd', strtotime("+1 day"));
        } elseif ($time >= '06:00:01' && $time <= '18:59:00') {
            $ORDERDATE = date('Ymd', strtotime("+1 day"));
        } elseif ($time >= '19:00:01' && $time <= '23:59:00') {
            $ORDERDATE = date('Ymd', strtotime("+1 day"));
        }
        // $ORDERDATE = date('20240614');

        $response = $this->M_shipping->get_label_ckd($ORDERDATE);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_UP_CKD) ? $response->data->ZVIEW_UP_CKD : [];
        }
        // $data_insert = [];
        // foreach ($output as $key => $value) {
        //     $data_insert = array(
        //         'part_number'       => $value->MATNR,
        //         'job_number'        => $value->BISMT,
        //         'period'            => $value->SPMON,
        //         'delivery_date'     => $value->DELDATE,
        //         'etd'               => substr($value->DELTIME,0,2).':'.substr($value->DELTIME,2,2).':'.substr($value->DELTIME,4,4),
        //         'eta'               => substr($value->DELDATE,0,4).'-'.substr($value->DELDATE,4,2).'-'.substr($value->DELDATE,6,2) . ' ' . substr($value->DELTIME,0,2).':'.substr($value->DELTIME,2,2).':'.substr($value->DELTIME,4,4),
        //         'cycle'             => $value->DELCYCLE,
        //         'barcode'           => $value->ZLBX,
        //         'qty'               => $value->BEHMG,
        //         'plan'              => substr($value->ZLBX, 0, 3),
        //         'create_date'       => date("Y-m-d H:i:s")
        //     );
        //     $insert = $this->M_shipping->insert_data($data_insert);
        // }

        // $response = $data_insert;
        // if(!$response){
        //     $response = 'Data Belum Diupload';
        // } else {
        //     $response = 'Data Berhasil Diimport';
        // }
        // echo($output);
        var_dump($response);
    }

    public function upload_post()
    {
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('del_date') as $key => $value) {
                $data_insert = array(
                    'PLANCODE' => $this->post('plant_code')[$key],
                    'SHOPCODE' => $this->post('shop_code')[$key],
                    'PARTCATEGORY' => $this->post('part_category')[$key],
                    'ROUTE' => $this->post('route')[$key],
                    'LP' => $this->post('lp')[$key],
                    'TRIP' => (int)$this->post('trip')[$key],
                    'VENDORCODE' => $this->post('vendor_code')[$key],
                    'VENDORALIAS' => $this->post('vendor_alias')[$key],
                    'VENDORSITE' => $this->post('vendor_site')[$key],
                    'VENDORSITEALIAS' => $this->post('vendor_site_alias')[$key],
                    'ORDERNO' => $this->post('order_no')[$key],
                    'PONUMBER' => $this->post('po_number')[$key],
                    'CALCDATE' => $this->post('calc_date')[$key],
                    'ORDERDATE' => $this->post('order_date')[$key],
                    'ORDERDATE' => $this->post('order_time')[$key],
                    'DELDATE' => $this->post('del_date')[$key],
                    'DELTIME' => $this->post('del_time')[$key],
                    'DELCYCLE' => $this->post('del_cycle')[$key],
                    'DOCNO' => $this->post('doc_no')[$key],
                    'RECSTATUS' => $this->post('rec_status')[$key],
                    'DNTYPE' => $this->post('dn_type')[$key],
                    'RECBY' => $this->post('rec_by')[$key],
                    'PARTNO' => $this->post('part_number')[$key],
                    'PARTNAME' => $this->post('part_name')[$key],
                    'JOBNO' => $this->post('job_number'),
                    'LANE' => $this->post('lane'),
                    'QTYKBN' => $this->post('qty_kbn'),
                    'ORDERKBN' => $this->post('order_kbn'),
                    'ORDERPCS' => $this->post('order_pcs'),
                    'QTYRECEIVE' => $this->post('qty_receive'),
                    'QTYBALANCE' => $this->post('qty_balance'),
                    'CANCELSTATUS' => $this->post('cancel_Status'),
                    'REMARK' => $this->post('remark'),
                    'LASTDATA' => NULL,
                );
            }
            $this->M_shipping->insert_sap($data_insert);
            $response = $data_insert;
            if (count($data_insert)) {
                // if ($insert) {
                //     $response = [
                //         'success'  => true,
                //         'messages' => "Data has been saved",
                //     ];
                // } else {
                //     $response['success'] = false;
                //     $response['messages'] = "Failed to save data";
                // }
            }
        } else {
            $response['success']  = false;
            $response['messages'] = "Data yang dikirimkan kosong";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function ckd_post()
    {

        // for ($i = 1; $i <= (int)date('t'); $i++) {
            // $day = sprintf("%02d", $i);

            // $ORDERDATE = date('Ym') . $day;
            $ORDERDATE = '20250114';

            $response = $this->M_shipping->get_label_ckd($ORDERDATE);
            $response = json_decode($response);
            $output = [];
            if ($response->success) {
                $output = isset($response->data->ZVIEW_UP_CKD) ? $response->data->ZVIEW_UP_CKD : [];
            }
            $data_insert = [];
            foreach ($output as $key => $value) {
                // Convert ORDERDATE to the desired format
                $orderDate = DateTime::createFromFormat('Ymd', $value->ORDERDATE)->format('Y-m-d');

                $data_insert = array(
                    'PERIOD'       => $value->PERIOD,
                    'PONUMBER'     => $value->PONUMBER,
                    'VENDORCODE'   => $value->VENDORCODE,
                    'VENDORALIAS'  => $value->VENDORALIAS,
                    'DESTINATION'  => $value->DESTINATION,
                    'WEEK'         => $value->WEEK,
                    'ORDERDATE'    => $orderDate,
                    'ORDERNO'      => $value->ORDERNO,
                    'PARTNO'       => $value->PARTNO,
                    'PARTNAME'     => $value->PARTNAME,
                    'BOXTYPE'      => $value->BOXTYPE,
                    'QTYBOX'       => $value->QTYBOX,
                    'TOTBOX'       => $value->TOTBOX,
                    'ORDERKBN'     => $value->ORDERKBN,
                    'BOXMDL'       => $value->BOXMDL,
                    'NOMODULE'     => $value->NOMODULE,
                    'create_date'  => date("Y-m-d H:i:s")
                );

                $this->M_shipping->insert_data_ckd($data_insert);
                for ($i = 1; $i <= (int)$value->TOTBOX; $i++) {
                    $boxNo = 'BOX_' . str_pad($i, 2, '0', STR_PAD_LEFT);
                    $content_list = array(
                        'BOXNO'        => $boxNo,
                        'WEEK'         => $value->WEEK,
                        'PARTNO'       => $value->PARTNO,
                        'PARTNAME'     => $value->PARTNAME,
                        'QTYBOX'       => $value->QTYBOX,
                        'NOMODULE'     => $value->NOMODULE,
                        'create_date'  => date("Y-m-d H:i:s")
                    );
                    // var_dump($i);
                    $this->M_shipping->insert_content_list($content_list);
                }
            }
        // }

        $response = $data_insert;
        if (!$response) {
            $response = 'Data Belum Diupload';
        } else {
            $response = 'Data Berhasil Diimport';
        }
        echo ($response);
    }
}
