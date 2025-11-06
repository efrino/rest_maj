<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Welding extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('form_validation'));
        $this->load->model(['master/M_welding']);
    }
    public function index_get()
    {
        // $this->auth('Master.View.AndonWelding');

        $output = $this->M_welding->get_data(null, null, null, $this->get('tipe'));
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Master.Create.AndonWelding');
        $data_insert = [];
        $tipe = $this->post('tipe');
        if($tipe == 'plan' || $tipe == 'act'){
            $data_insert = array(
                'information'     => $this->post('information'),
                'user_created'     => $this->user_data->username,
                'created_at'     => date("Y-m-d H:i:s")
            );
        } else if ($tipe == 'part') {
            $data_insert = array(
                'part_number'   => $this->post('part_number'),
                'job_number'    => $this->post('job_number'),
                'line'          => $this->post('line'),
                'model'         => $this->post('model'),
                'user_created'  => $this->user_data->username,
                'created_at'    => date("Y-m-d H:i:s")
            );
        }

        $insert = $this->M_welding->insert_data($data_insert, $tipe);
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

    public function index_put()
    {
        $this->auth('Master.Update.AndonWelding');
        $tipe = $this->put('tipe');
        $where = array(
            'id'      =>  trim($this->put('id')),
        );
        if($tipe == 'plan' || $tipe == 'act'){
            $data_update = array(
                'information'     => $this->put('information'),
                'user_updated'     => $this->user_data->username,
                'updated_at'     => date("Y-m-d H:i:s")
            );
        } else if ($tipe == 'part') {
            $data_update = array(
                'part_number'   => $this->put('part_number'),
                'job_number'    => $this->put('job_number'),
                'line'          => $this->put('line'),
                'model'         => $this->put('model'),
                'user_updated'  => $this->user_data->username,
                'updated_at'    => date("Y-m-d H:i:s")
            );
        }

        $update = $this->M_welding->update_data($data_update, $where, $tipe);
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

    public function qty_kanban_get()
    {
        $part_number = $this->get('part_number');
        $output =  $this->M_welding->get_qty_kanban($part_number);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function part_ifp_get()
    {
        $output = $this->M_welding->get_data_ifp();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

}
