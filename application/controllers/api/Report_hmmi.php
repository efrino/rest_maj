<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Report_hmmi extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload'));
        $this->load->model(['inventory/M_report_hmmi']);
    }

    public function index_get()
    {
        // $this->auth('Module.View.ReportHmmi');
        // $tour_plan = array(
        //     'DATE_FORMAT(date,"%Y-%m-%d")'    => $this->get('date'),
        // );
        $output = $this->M_report_hmmi->last_data();
        // die_data($where[0]);
        // $output = $this->M_report_hmmi->get_data(null, null, (array)$where[0]);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Module.Create.ReportHmmi');
        $data_insert = [];
        foreach ($this->post('date') as $key => $value) {
                $data_insert[$key] = array(
                    'part_number'     => trim($this->post('part_number')[$key]),
                    'date'      =>  date('Y-m-d',strtotime($value)),
                    'rit1'     => trim($this->post('rit1')[$key]),
                    'rit2'     => trim($this->post('rit2')[$key]),
                    'rit3'     => trim($this->post('rit3')[$key]),
                    'rit4'     => trim($this->post('rit4')[$key]),
                    'rit5'     => trim($this->post('rit5')[$key]),
                    'rit6'     => trim($this->post('rit6')[$key]),
                    'rit7'     => trim($this->post('rit7')[$key]),
                    'rit8'     => trim($this->post('rit8')[$key]),
                    'rit9'     => trim($this->post('rit9')[$key]),
                    'rit10'     => trim($this->post('rit10')[$key]),
                    'rit11'     => trim($this->post('rit11')[$key]),
                    'total_plan' => trim($this->post('total_plan')[$key]), 
                    'create_date' => date("Y-m-d H:i:s")
                );
        }

        $insert = $this->M_report_hmmi->upload_report_hmmi($data_insert);
        if ($insert) {
            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response = [
                'success'  => false,
                'messages' => "Failed to update data",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    // public function index_put()
    // {
    //     $this->auth('Module.Update.ReportHmmi');
    //     $data_update = array(
    //         'date'      =>  trim($this->put('date')),
    //         'rit1'     => trim($this->post('rit1')),
    //         'rit2'     => trim($this->post('rit2')),
    //         'rit3'     => trim($this->post('rit3')),
    //         'rit4'     => trim($this->post('rit4')),
    //         'rit5'     => trim($this->post('rit5')),
    //         'rit6'     => trim($this->post('rit6')),
    //         'rit7'     => trim($this->post('rit7')),
    //         'rit8'     => trim($this->post('rit8')),
    //         'rit9'     => trim($this->post('rit9')),
    //         'rit10'     => trim($this->post('rit10')),
    //         'rit11'     => trim($this->post('rit11')),
    //         'update_date' => date("Y-m-d H:i:s")
    //     );
    //     $where = array(
    //         'part_number'  =>  trim($this->put('part_number')),
    //         'part_name'  =>  trim($this->put('part_name')),
    //     );
    //     $update = $this->M_report_hmmi->update_data($data_update, null, $where);
    //     if ($update) {
    //         $response = [
    //             'success'  => true,
    //             'messages' => "Data has been updated",
    //         ];
    //     } else {
    //         $response['success'] = false;
    //         $response['messages'] = "Failed to update data";
    //     }
    //     $this->set_response($response, REST_Controller::HTTP_OK);
    // }

}
