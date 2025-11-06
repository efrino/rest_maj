<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Stroke_dies extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_stroke']);
        $this->load->model('inventory/M_print_kanban');
    }

    public function index_get()
    {
        $output = $this->M_stroke->get_data_stroke();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function data_stroke_get()
    {
        $output = $this->M_stroke->get_data_stroke();
        // $output = "OEO";
        // var_dump($output);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function period_get()
    {
        $period=$this->get('period');
        $start_date = ''.$period.'-01';
        $end_date = ''.$period.'-31';
        $output = $this->M_stroke->getPivotData($start_date, $end_date);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function stroke_running_text_get()
    {
        $current = get_current_shift();

        $response = $this->M_stroke->get_data_running_text($current['date']);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function cycle_time_press_get()
    {
        $from = $this->get('from');
        $to = $this->get('to');
        $response = $this->M_stroke->get_cycle_time_press($from, $to);
        foreach ($response as $item) {
            $item->cycle_time = (float) $item->cycle_time;
            $item->dandori = (int) $item->dandori;
            $item->downtime = (int) $item->downtime;
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }



    public function mdfo_get()
    {
        $response = $this->M_stroke->get_data_mdfo();
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function sap_get()
    {
        $MATNR = $this->get('part_number');
        $response = $this->M_print_kanban->get_data_now($MATNR);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->Z_KBN_DATA) ? $response->data->Z_KBN_DATA : [];
        }
        
        $data_insert = [];
        foreach ($output as $key => $value) {
            $ms_kanban = $this->M_print_kanban->get_no_kanban($value->PKKEY);

            $ZSTATUS = $this->M_print_kanban->get_status_part($MATNR);
            $ZSTATUS = json_decode($ZSTATUS);
            switch ($ZSTATUS->message) {
                case 'SUBCONT':
                    $status = 'NON GPART';
                    break;
                default:
                    $status = 'GPART';
                    break;
            }
            $data_insert = array(
                'range'          => (int)$value->PKPOS,
                'part_number'    => $value->MATNR,
                'job_number'     => $value->JOBNO,
                'part_name'      => $value->MAKTX,
                'id_kanban'      => $value->PKKEY,
                'no_kanban'      => $ms_kanban ? $ms_kanban['no_kanban'] : 0,
                'qty_kbn'        => $value->QTKBN,
                'qty_pallet'     => $value->QTPLT,
                'type_pallet'    => $value->TYPLT,
                'storage'        => $value->STLOC,
                'car'            => $value->CARMD,
                'customer'       => $value->CUSTM,
                'line'           => $value->ROUT1,
                'line2'          => $value->ROUT2,
                'status'         => $value->ZSTTKBN,
                'status_lock'    => $value->ZSLOCK,
                'zstatus'        => $status,
                'identity'       => $ms_kanban ? $ms_kanban['identity'] : '',
                'check_date'     => date("Y-m-d H:i:s")
            );
        }
        $this->set_response($data_insert, REST_Controller::HTTP_OK);
    }
    public function daily_mdfo_get(){
        $MATNR = $this->get('part_number');
        $ZSPMON = $this->get('month');
        $response = $this->M_stroke->get_daily_mdfo_sap($ZSPMON, $MATNR);
        $response = json_decode($response);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    
}
