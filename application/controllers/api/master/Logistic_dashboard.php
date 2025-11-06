<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Logistic_dashboard extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['master/M_logistic_dashboard']);
    }

    public function index_get()
    {
        $output = $this->M_logistic_dashboard->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Master.Create.Pallet');

        $check = $this->M_logistic_dashboard->check_data();
        if ($check <= 0) {
            $data_insert = array(
                'pallet'       => $this->post('pallet'),
                'user_create' => $this->user_data->username,
                'create_date' => date("Y-m-d H:i:s")
            );

            $this->M_logistic_dashboard->insert($data_insert);

            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response = [
                'warning'  => false,
                'messages' => "Data already exist",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function index_put()
    {
        $this->auth('Master.Update.Pallet');
        $data_update = array(
            'pallet' => trim($this->put('pallet')),
            // 'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $where = array(
            'id'  =>  trim($this->put('id')),
        );
        $update = $this->M_logistic_dashboard->update_data($data_update, null, $where);
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been updated",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to update data";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
