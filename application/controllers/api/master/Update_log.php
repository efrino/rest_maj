<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Update_log extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_update_log']);
    }
    public function index_get()
    {
        $date_now = date("Y-m-d");
        $output = $this->M_update_log->get_data_update($date_now);
        $this->set_response($output ? $output : false, REST_Controller::HTTP_OK);
    }

    public function report_get()
    {
        $output = $this->M_update_log->get_data_report();
        $this->set_response($output ? $output : false, REST_Controller::HTTP_OK);
    }
    public function report_monthly_get()
    {
        $output = $this->M_update_log->get_data_report_monthly();
        $this->set_response($output ? $output : false, REST_Controller::HTTP_OK);
    }

    // public function check_get()
    // {
    //     $user = $this->get('user');
    //     $output = $this->M_update_log->check_read_data($user);
    //     $this->set_response($output ? $output : false, REST_Controller::HTTP_OK);
    // }

    // public function read_post()
    // {
    //     $data_insert = array(
    //         'username'  => $this->post('user'),
    //         'date'       => date("Y-m-d"),
    //         'read_date'  => date("Y-m-d H:i:s"),
    //         'is_read'    => '1'
    //     );
    //     $this->M_update_log->insert_read_update($data_insert);
    // }

    public function all_get()
    {
        $user = $this->get('user');
        $output = $this->M_update_log->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    // Add Data
    public function add_post()
    {
        $this->auth('Master.Create.UpdateLog');
        $data_insert = array(
            'date'        => $this->post('date'),
            'end_date'        => $this->post('end_date'),
            'data_update' => $this->post('data_update'),
            'create_date' => date("Y-m-d H:i:s")
        );

        $this->M_update_log->insert($data_insert);

        $response = [
            'success'  => true,
            'messages' => "Data has been saved",
        ];

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End Add Data
}
