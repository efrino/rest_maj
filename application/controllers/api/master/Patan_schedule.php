<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Patan_schedule extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_patan_schedule']);
    }

    public function index_get()
    {
        $this->auth('Master.View.PatanSchedule');
        $where = array(
            'DATE_FORMAT(date,"%Y-%m")'    => $this->get('date'),
            'is_active' => "1"
        );
        $output = $this->M_patan_schedule->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Master.Create.PatanSchedule');
        $data_insert = [];
        foreach ($this->post('date') as $key => $value) {
            if ($this->post('date')[$key]) {
                $data_insert[$key] = array(
                    'date'      =>  date('Y-m-d',strtotime($value)),
                    'shift'     => trim($this->post('shift')[$key]),
                    'patan'       => trim($this->post('patan')[$key]),
                    'is_active'   => '1',
                    'user_create' => $this->user_data->username,
                    'create_date' => date("Y-m-d H:i:s")
                );
            } 
        }

        $insert = $this->M_patan_schedule->upload_patan_schedule($data_insert);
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

    public function index_put()
    {
        $this->auth('Master.Update.PatanSchedule');
        $data_update = array(
            'patan' => trim($this->put('patan')),
            // 'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $where = array(
            'date'  =>  trim($this->put('date')),
            'shift'  =>  trim($this->put('shift')),
        );
        $update = $this->M_patan_schedule->update_data($data_update, null, $where);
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

    // Add Data
    public function add_post()
    {
        $this->auth('Master.Create.PatanSchedule');

        $check = $this->M_patan_schedule->check_data();
        if ($check <= 0) {
            $data_insert = array(
                'date'        => $this->post('date'),
                'shift'       => $this->post('shift'),
                'patan'       => $this->post('patan'),
                'is_active'   => '1',
                'user_create' => $this->user_data->username,
                'create_date' => date("Y-m-d H:i:s")
            );

            $this->M_patan_schedule->insert($data_insert);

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
    // End Add Data
}
