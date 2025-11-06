<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Summary_supplier extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_summary_supplier']);
    }

    public function index_get()
    {
        $where = array(
            "tipe"    => $this->get('supplier'),
        );
        $output = $this->M_summary_supplier->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function sap_get()
    {
        $response = $this->M_summary_supplier->get_delivery_material();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_PUD) ? $response->data->ZVIEW_PUD : [];
        }

        $data_insert = [];
        if (!$response->error_info->message) {
            foreach ($output as $key => $value) {
                $data_insert = array(
                    'vendor'            => $value->ZVENDOR,
                    'tipe'              => 'MATERIAL',
                    'ontime'            => $value->ZONTIME,
                    'delay'             => $value->ZMINDEL,
                    'total_schedule'    => $value->ZTOTSCH,
                    'persentase'        => $value->ZPERSEN,
                    'update_date'       => date("Y-m-d H:i:s")
                );
                $this->M_summary_supplier->insert_data($data_insert);
            }
        } else {
            $data_insert = array(
                'tipe'           => 'MATERIAL',
            );
            $this->M_summary_supplier->empty_data($data_insert);
        }

        $response = $this->M_summary_supplier->get_delivery_ckd();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_PUD) ? $response->data->ZVIEW_PUD : [];
        }
        $data_insert = [];
        if (!$response->error_info->message) {
            foreach ($output as $key => $value) {
                $data_insert = array(
                    'vendor'            => $value->ZVENDOR,
                    'tipe'              => 'CKD',
                    'ontime'            => $value->ZONTIME,
                    'delay'             => $value->ZMINDEL,
                    'total_schedule'    => $value->ZTOTSCH,
                    'persentase'        => $value->ZPERSEN,
                    'update_date'       => date("Y-m-d H:i:s")
                );
                $this->M_summary_supplier->insert_data($data_insert);
            }
        } else {
            $data_insert = array(
                'tipe'           => 'CKD',
            );
            $this->M_summary_supplier->empty_data($data_insert);
        }

        $response = $this->M_summary_supplier->get_delivery_subcont();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_PUD) ? $response->data->ZVIEW_PUD : [];
        }

        $data_insert = [];
        if (!$response->error_info->message) {
            foreach ($output as $key => $value) {
                $data_insert = array(
                    'vendor'            => $value->ZVENDOR,
                    'tipe'              => 'SUBCONT',
                    'ontime'            => $value->ZONTIME,
                    'delay'             => $value->ZMINDEL,
                    'total_schedule'    => $value->ZTOTSCH,
                    'persentase'        => $value->ZPERSEN,
                    'update_date'       => date("Y-m-d H:i:s")
                );
                $this->M_summary_supplier->insert_data($data_insert);
            }
        } else {
            $data_insert = array(
                'tipe'           => 'SUBCONT',
            );
            $this->M_summary_supplier->empty_data($data_insert);
        }
    }

    public function detail_get()
    {
        $tipe     = $this->get('supplier');
        $customer  = $this->get('customer');
        $output = $this->M_summary_supplier->get_data_detail($tipe, $customer);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function detail_post()
    {
        $tipe    = $this->post('supplier');
        $cust    = $this->post('customer');

        $response = $this->M_summary_supplier->get_detail_delivery($tipe, $cust);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_PUD) ? $response->data->ZVIEW_PUD : [];
        }
        // var_dump($response);
        $data_insert = [];
        if (!$response->error_info->message) {
            foreach ($output as $key => $value) {
                $data_insert = array(
                    'matnr'            => $value->ZMATERIAL,
                    'maktg'            => $value->ZMAT_DESC,
                    'zproject'         => $value->ZMODEL,
                    'qty_outstanding'  => $value->ZQTY_OUTSTANDING,
                    'coil_center'      => $value->ZCOIL_CENTER,
                    'plan'             => $value->ZPLAN,
                    'actual'           => $value->ZACTUAL,
                    'blc'              => $value->ZBLC,
                    'customer'         => $value->ZCUST,
                    'ZSTRENGTH'         => $value->ZSTRENGTH,
                    'tipe'             => strtoupper($tipe),
                    'remark'            => $value->ZREMARK,
                    'create_date'      => date("Y-m-d H:i:s")
                );
                $this->M_summary_supplier->insert_detail_data($data_insert);
            }
            $response = array(
                'status' => true,
                'messages' => ''
            );
            $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
        } else {
            $response = array(
                'status' => false,
                'messages' => str_replace(date('Ym'), date('F Y'), $response->error_info->message)
            );
            $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
        }
    }

    public function detail_sap_get()
    {
        $tipe    = $this->post('supplier');
        $cust    = $this->post('customer');

        $response = $this->M_summary_supplier->get_detail_delivery($tipe, $cust);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVIEW_PUD2) ? $response->data->ZVIEW_PUD2 : [];
        }
        // var_dump($output);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
