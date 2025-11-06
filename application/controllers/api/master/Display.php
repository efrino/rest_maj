<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Display extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['master/M_display']);
    }

    public function index_get()
    {
        $this->auth('Master.View.AndonManagement');
        $output = $this->M_display->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function andon_get()
    {
        $link = $this->get('shortlink');
        $id   = $this->get('id');
        if ($link) {
            $response = $this->M_display->get_data_andon($link);
        } else if ($id) {
            $response = $this->M_display->get_data_andon($id);
        } else {
            $response = [
                'success'  => false,
                'messages' => "Where is your link ?",
            ];
        }
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function index_delete()
    {
        $where = [
            'id' => $this->delete('id'),
        ];
        $delete = $this->M_display->delete_data($where);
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
        $this->auth('Master.Create.AndonManagement');
        $short_link = $this->post('short_link');
        
        $check = $this->M_display->check_data($short_link);
        if ($check <= 0) {
            $data_insert = array(
                'title'        => $this->post('title'),
                'location'     => $this->post('location'),
                'device'       => $this->post('device'),
                'ip_address'   => $this->post('ip_address'),
                'short_link'   => $short_link,
                'user_created' => $this->user_data->username,
                'created_at'   => date("Y-m-d H:i:s")
            );

            $this->M_display->insert($data_insert);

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
        $this->auth('Master.Update.AndonManagement');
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
        $update = $this->M_display->update_data($data_update, null, $where);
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

    public function group_post()
    {
        $this->auth('Master.Create.AndonManagement');

        // ID Induk dari Group Andon
        $display_id = $this->post('display_id');

        // ID dari andon
        $andon_id = $this->post('andon_id');

        $parameter = $this->post('parameter');
        // var_dump($parameter !== 'undefined');
        $check = $this->M_display->check_list_data($display_id, $andon_id, $parameter);

        $order = $this->M_display->check_order($display_id);
        if ($check <= 0) {
            $data_insert = array(
                'display_id'   => $display_id,
                'andon_id'     => $andon_id,
                'title_andon'  => $this->post('title_andon'),
                'duration'     => $this->post('duration'),
                "urut"         => $order+1,
                "parameter"    => $parameter !== 'undefined' ? strtoupper($parameter) : '',
                'user_created' => $this->user_data->username,
                'created_at'   => date("Y-m-d H:i:s")
            );

            $this->M_display->insert_record('list_display_andon', $data_insert);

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

    public function Group_put()
    {
        $this->auth('Master.Update.AndonManagement');

        $parameter = $this->put('parameter');
        // $check = $this->M_display->check_list_data($display_id, $andon_id, $parameter);
        // if ($check <= 0) {
        $data_update = array(
            'title_andon'  => $this->put('title_andon'),
            'duration'     => $this->put('duration'),
            "parameter"    => $parameter !== 'undefined' ? strtoupper($parameter) : '',
            'user_updated' => $this->user_data->username,
            'updated_at'   => date("Y-m-d H:i:s")
        );
        $where = array(
            'id'     =>  trim($this->put('id')),
        );
        $update = $this->M_display->update_record('list_display_andon',$data_update, null, $where);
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

    public function move_put()
    {
        $move = $this->M_display->move($this->put());
        if ($move) {
            $response = [
                'success'  => true,
                'messages' => "Data has moved position",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to move data position";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
