<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Report_kanban extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_report_kanban', 'inventory/M_achievement']);
    }

    public function index_post()
    {
        $this->auth('Report.View.AchievementKanbanStamping');

        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_kanban->get_data_kanban_stp($data['start'], $data['end']);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_get()
    {
        $this->auth('Report.View.AchievementKanbanStamping');

        $output = $this->M_report_kanban->get_data_dashboard();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function chart_post()
    {
        $this->auth('Report.View.AchievementKanbanStamping');

        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_kanban->get_data_chart($data['start'], $data['end']);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function incomplete_post()
    {
        $this->auth('Report.View.AchievementKanbanStamping');

        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_kanban->get_data_kanban_incomplete($data['start'], $data['end']);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function detail_post()
    {
        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_kanban->get_kanban_detail($data['start'], $data['end'],$data['part_number']);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function sync_sap_get()
    {
        $this->load->model('M_sap');
        $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
        $time = get_current_shift();
        $period = substr($time['date'], 0, 4) . substr($time['date'], 5, 2);

        $period = $this->get('period') ? str_replace('-', '', $this->get('period')) : $period;
        $response = $this->M_achievement->get_data_sap($TAG, $period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_REPORT_LKH) ? $response->data->ZTBL_REPORT_LKH : [];
            
            $response = array(
                'status' => True,
                'messages' => "Data SAP telah terupdate ke andon",
                'data count' => count($output),
                'period' => $period,
                'data' => $output
            );
            
        }
        foreach($output as $value){
            $data_kanban = [
                'ZDATE'          => substr($value->ZDATE, 0, 4) . '-' . substr($value->ZDATE, 4, 2) . '-' . substr($value->ZDATE, 6, 2),
                'ZSHIFT'         => $value->ZSHIFT,
                'MATNR'          => $value->MATNR,
                'ZQTY_SAP'       => $value->ZQTY_SAP,
                'create_date'    => date("Y-m-d H:i:s")
            ];
            if($TAG == 'LKH-WLD'){
                $this->M_report_kanban->insert_data_kanban_wld($data_kanban);
            } else {
                $this->M_report_kanban->insert_data_kanban($data_kanban);
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

}
