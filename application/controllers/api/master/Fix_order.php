<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Fix_order extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_fix_order']);
    }
    public function index_get()
    {
        $output = $this->M_fix_order->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        // $this->auth('Master.Create.FixOrder');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('part_number') as $key => $value) {
                if ($this->post('part_number')[$key]) {
                    $data_insert[$key] = array(
                        'period'      => str_replace('-', '', $this->post('period')),
                        'part_number' => $this->post('part_number')[$key],
                        'job_number'  => $this->post('job_number')[$key],
                        'dn'          => $this->post('dn')[$key],
                        'date_01'     => isset($this->post('date_01')[$key]) ? $this->post('date_01')[$key] : "",
                        'date_02'     => isset($this->post('date_02')[$key]) ? $this->post('date_02')[$key] : "",
                        'date_03'     => isset($this->post('date_03')[$key]) ? $this->post('date_03')[$key] : "",
                        'date_04'     => isset($this->post('date_04')[$key]) ? $this->post('date_04')[$key] : "",
                        'date_05'     => isset($this->post('date_05')[$key]) ? $this->post('date_05')[$key] : "",
                        'date_06'     => isset($this->post('date_06')[$key]) ? $this->post('date_06')[$key] : "",
                        'date_07'     => isset($this->post('date_07')[$key]) ? $this->post('date_07')[$key] : "",
                        'date_08'     => isset($this->post('date_08')[$key]) ? $this->post('date_08')[$key] : "",
                        'date_09'     => isset($this->post('date_09')[$key]) ? $this->post('date_09')[$key] : "",
                        'date_10'     => isset($this->post('date_10')[$key]) ? $this->post('date_10')[$key] : "",
                        'date_11'     => isset($this->post('date_11')[$key]) ? $this->post('date_11')[$key] : "",
                        'date_12'     => isset($this->post('date_12')[$key]) ? $this->post('date_12')[$key] : "",
                        'date_13'     => isset($this->post('date_13')[$key]) ? $this->post('date_13')[$key] : "",
                        'date_14'     => isset($this->post('date_14')[$key]) ? $this->post('date_14')[$key] : "",
                        'date_15'     => isset($this->post('date_15')[$key]) ? $this->post('date_15')[$key] : "",
                        'date_16'     => isset($this->post('date_16')[$key]) ? $this->post('date_16')[$key] : "",
                        'date_17'     => isset($this->post('date_17')[$key]) ? $this->post('date_17')[$key] : "",
                        'date_18'     => isset($this->post('date_18')[$key]) ? $this->post('date_18')[$key] : "",
                        'date_19'     => isset($this->post('date_19')[$key]) ? $this->post('date_19')[$key] : "",
                        'date_20'     => isset($this->post('date_20')[$key]) ? $this->post('date_20')[$key] : "",
                        'date_21'     => isset($this->post('date_21')[$key]) ? $this->post('date_21')[$key] : "",
                        'date_22'     => isset($this->post('date_22')[$key]) ? $this->post('date_22')[$key] : "",
                        'date_23'     => isset($this->post('date_23')[$key]) ? $this->post('date_23')[$key] : "",
                        'date_24'     => isset($this->post('date_24')[$key]) ? $this->post('date_24')[$key] : "",
                        'date_25'     => isset($this->post('date_25')[$key]) ? $this->post('date_25')[$key] : "",
                        'date_26'     => isset($this->post('date_26')[$key]) ? $this->post('date_26')[$key] : "",
                        'date_27'     => isset($this->post('date_27')[$key]) ? $this->post('date_27')[$key] : "",
                        'date_28'     => isset($this->post('date_28')[$key]) ? $this->post('date_28')[$key] : "",
                        'date_29'     => isset($this->post('date_29')[$key]) ? $this->post('date_29')[$key] : "",
                        'date_30'     => isset($this->post('date_30')[$key]) ? $this->post('date_30')[$key] : "",
                        'date_31'     => isset($this->post('date_31')[$key]) ? $this->post('date_31')[$key] : "",
                        'total'       => $this->post('total')[$key],
                        'user_create' => $this->user_data->username,
                        'create_date' => date("Y-m-d H:i:s")
                    );
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_fix_order->upload_part($data_insert);
                if ($insert) {
                    $response = [
                        'success'  => true,
                        'messages' => "Data has been saved",
                    ];
                } else {
                    $response['success'] = false;
                    $response['messages'] = "Failed to save data";
                }
            }
        } else {
            $response['success']  = false;
            $response['messages'] = "Data yang dikirimkan kosong";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function index_put()
    {
        $this->auth('Master.Update.Part');
        $data_update = array(
            'id' => $this->put('id'),
            'job_number' => $this->put('job_number'),
            'part_number' => $this->put('part_number'),
            'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_fix_order->update_data($data_update, null, array('id' => $this->put('id')));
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
    public function add_post()
    {
        $this->auth('Master.Create.Part');
        $data_insert = array(
            'job_number'     => $this->post('job_number'),
            'part_number'     => $this->post('part_number'),
            'is_active'   => $this->post('is_active'),
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s")
        );
        $insert = $this->M_fix_order->insert($data_insert);
        if ($insert) {
            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to save data";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
