<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Print_barcode extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_print_barcode', 'inventory/M_print_barcode_lost']);
    }

    public function index_get()
    {
        $this->auth('Module.View.PrintBarcode');
        $where = array(
            'create_date' => $this->get('create_date')
        );
        $output = $this->M_print_barcode->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function data_get()
    {
        $this->auth('Module.View.PrintBarcode');
        $output = $this->M_print_barcode->get_item(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    // Add Data
    public function add_post()
    {
        $this->auth('Module.Create.PrintBarcode');

        $check = $this->M_print_barcode->check_data();
        // var_dump($check);
        // if ($check <= 0) {
        $length = $this->post('jarak');
        for ($jarak = 1; $jarak <= $length; $jarak++) {
            $type = str_replace("-", "", $this->post('type'));
            $type = str_replace("/", "", $type);
            if(strlen($type) > 10) {
                $type = substr($type, 7);
            } elseif(strlen($type) > 7 && strlen($type) < 10) {
                $type = substr($type, 3);
            }
            $tipe = $this->post('type');
            $range = $jarak + $check;
            $barcode = $type . $range;
            $data_insert = array(
                'type'        => $tipe,
                'jarak'       => $range,
                'barcode'     => $barcode,
                'qty'     => $length,
                'create_date' => date("Y-m-d H:i"),
            );

            $insert = $this->M_print_barcode->insert($data_insert);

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
    }
    // End Add Data

    // Add Data
    public function print_post()
    {
        $this->auth('Module.Create.PrintBarcode');

        $data_insert = array(
            'type'     => $this->post('type'),
            'jarak'     => $this->post('jarak'),
            'barcode'     => $this->post('barcode'),
            'create_date' => date("Y-m-d H:i"),
        );

        $insert = $this->M_print_barcode_lost->insert($data_insert);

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
    // End Add Data

    // Add Repeat Print
    public function repeat_post()
    {
        $this->auth('Module.Create.PrintBarcode');

        $check = $this->M_print_barcode->check_data();
        // var_dump($check);
        // if ($check <= 0) {
        $from = $this->post('from');
        $to = $this->post('to');
        for ($jarak = $from; $jarak <= $to; $jarak++) {
            $type = str_replace(" ", "", $this->post('type'));
            $tipe = $this->post('type');
            $range = $jarak;
            $barcode = 'MAJ' . $type . $range;
            $data_update = array(
                'update_date' => date("Y-m-d H:i"),
            );
            $where = array(
                'type'        => $tipe,
                'jarak'       => $range,
                'barcode'     => $barcode,
            );

            $update = $this->M_print_barcode->update_data($data_update, null, $where);

            if ($update) {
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
    }

    public function print_get()
    {
        $this->auth('Module.View.PrintBarcode');
        $where = array(
            'update_date' => $this->get('update_date')
        );
        $output = $this->M_print_barcode->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    // End Add Repeat Print
}
