<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Countdown extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['master/M_countdown']);
    }

    public function index_get()
    {
        $status = $this->get('status');
        $output = $this->M_countdown->get_job_data($status);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_delete()
    {
        $where = [
            'id' => $this->delete('id'),
        ];
        $delete = $this->M_countdown->delete_data($where);
        if ($delete) {
            $response = [
                'success'  => true,
                'messages' => "Data has been deleted ",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to delete data";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Master.Create.CountdownManagement');
        $where = [
            'job_description' => $this->post('job_description'),
            'due_date' => $this->post('due_date'),
            'user_id' => $this->post('user_id'),
        ];

        $check = $this->M_countdown->check_data($where);
        if ($check <= 0) {
            $data_insert = array(
                'job_description' => $this->post('job_description'),
                'due_date' => $this->post('due_date'),
                'user_id' => $this->post('user_id'),
                'created_date'   => date("Y-m-d H:i:s")
            );

            $this->M_countdown->insert($data_insert);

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
        $this->auth('Master.Update.CountdownManagement');
        $data_update = array(
            'title'        => $this->put('title'),
            'location'     => $this->put('location'),
            'device'       => $this->put('device'),
            'ip_address'   => $this->put('ip_address'),
            'short_link'   => $this->put('short_link'),
            'user_updated' => $this->user_data->username,
            'updated_at'   => date("Y-m-d H:i:s")
        );
        $where = array(
            'id'           =>  trim($this->put('id')),
        );
        $update = $this->M_countdown->update_data($data_update, null, $where);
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

    public function job_done_put()
    {
        $this->auth('Master.Update.CountdownManagement');
        $data_update = array(
            'is_finished'    => 'Y',
            'updated_date'   => date("Y-m-d H:i:s")
        );
        $where = array(
            'job_description'  =>  $this->put('job_description'),
            'user_id'  =>  $this->put('user_id'),
        );
        $update = $this->M_countdown->update_data($data_update, null, $where);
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
