<?php

defined('BASEPATH') or exit('No direct script access allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class Inventory_stock extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_transaksi_h', 'inventory/M_transaksi_d', 'inventory/M_master_transaksi', 'inventory/M_scan_kanban', 'M_sap']);
    }

    public function transaction_post()
    {
        $this->auth();
        $_POST = $this->post();

        $this->form_validation->set_rules('type_transaksi', 'Transaction', 'required');
        $this->form_validation->set_rules('tanggal', 'Transaction Date', 'required');
        $this->form_validation->set_rules('part_number[]', 'Part Number', 'required');
        $this->form_validation->set_rules('qty[]', 'Qty', 'required');

        if ($this->form_validation->run() != false) {
            $kd_transaksi = $this->input->post('type_transaksi');
            $data_master_transaksi = $this->M_master_transaksi->get_data_row(['kd_transaksi' => $kd_transaksi]);
            $no_transaksi = $this->M_transaksi_h->get_running_id('no_transaksi', $kd_transaksi . date('ymd'), ['kd_transaksi' => $kd_transaksi]);
            $current_time = date("Y-m-d H:i:s");
            $data_header = array(
                'no_transaksi' => $no_transaksi,
                'kd_transaksi' => $kd_transaksi,
                'source_loc'   => $data_master_transaksi->source_loc,
                'dest_loc'     => $data_master_transaksi->dest_loc,
                'tanggal'      => date_db($this->input->post('tanggal')),
                'create_date'  => $current_time,
                'user_create'  => $this->user_data->username,
            );

            $part_number = $this->input->post('part_number');
            $qty = $this->input->post('qty');
            $keterangan = $this->input->post('ket');
            $data_detail = [];
            foreach ($part_number as $key => $value) {
                $data_detail[$key] = [
                    'no_transaksi' => $no_transaksi,
                    'part_number'  => $value,
                    'qty'          => $qty[$key],
                    'keterangan'   => $keterangan[$key],
                    'create_date'  => $current_time,
                    'user_create'  => $this->user_data->username,
                ];
            }

            $insert_header = $this->M_transaksi_h->insert($data_header);
            if ($insert_header) {
                $insert_detail = $this->M_transaksi_d->insert_batch($data_detail);
                if ($insert_detail) {
                    $response = [
                        'success'  => true,
                        'messages' => "Data has been saved with the transaction number $no_transaksi",
                    ];
                } else {
                    $response['success'] = false;
                    $response['messages'] = "Failed to save data.(t_detail)";
                }
            } else {
                $response['success'] = false;
                $response['messages'] = "Failed to save data.(t_header)";
            }
        } else {
            $errors = '';
            foreach ($_POST as $key => $value) {
                $errors .= form_error($key) . "<br>";
            }
            $response = [
                'success' => false,
                'messages' => $errors,
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function transaction_delete()
    {
        $this->auth();
        $no_transaksi = $this->delete('no_transaksi');
        $keterangan = $this->delete('keterangan');
        $response['success'] = false;
        if (check_is_null($no_transaksi) && check_is_null($keterangan)) {
            $response['messages'] = "Invalid data sent";
        } else {
            $check = $this->M_transaksi_h->checkBeforeVoid($no_transaksi);
            if (!in_array($check->jenis_transaksi, ['IN', 'OUT'])) {
                $response['messages'] = "Only transactions IN and OUT can be void";
            } else {
                $void  = $this->M_transaksi_h->get_data_row(['no_reff' => $no_transaksi]);
                if ($this->M_transaksi_h->count) {
                    $response['messages'] = "The document has been void with transaction number $void->no_transaksi";
                } else {
                    $where = ['no_transaksi' => $no_transaksi];
                    $data_header = $this->M_transaksi_h->get_data_row($where);
                    $data_detail = $this->M_transaksi_d->get_data(null, null, $where);

                    $kd_transaksi_batal = 'X' . $data_header->kd_transaksi;
                    $no_transaksi_batal = $this->M_transaksi_h->get_running_id('no_transaksi', $kd_transaksi_batal . date('ymd'), ['kd_transaksi' => $kd_transaksi_batal]);

                    $current_time = date("Y-m-d H:i:s");

                    $data_header->no_reff      = $data_header->no_transaksi;
                    $data_header->no_transaksi = $no_transaksi_batal;
                    $data_header->kd_transaksi = $kd_transaksi_batal;
                    $data_header->ket = $keterangan;
                    $data_header->create_date  = $current_time;
                    $data_header->user_create  = $this->user_data->username;

                    foreach ($data_detail as $key => $value) {
                        $data_detail[$key]->no_transaksi = $no_transaksi_batal;
                        $data_detail[$key]->create_date  = $current_time;
                        $data_detail[$key]->user_create  = $this->user_data->username;
                    }
                    $insert_header = $this->M_transaksi_h->insert($data_header);
                    if ($insert_header) {
                        $insert_detail = $this->M_transaksi_d->insert_batch($data_detail);
                        if ($insert_detail) {
                            $response = [
                                'success'  => true,
                                'messages' => "Transaction number $no_transaksi has been void with Transaction number $no_transaksi_batal",
                            ];
                        } else {
                            $response['messages'] = "Failed to void data.(t_detail)";
                        }
                    } else {
                        $response['messages'] = "Failed to void data.(t_header)";
                    }
                }
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function scan_kanban_post()
    {
        $part_number = $this->input->post('part_number');
        $qty = $this->input->post('qty');
        $kanban = $this->input->post('kanban');
        $status = $this->input->post('status');
        $current_time = date("Y-m-d H:i:s");
        foreach ($part_number as $key => $value) {
            $data_detail[$key] = [
                'kanban'      => (int)$kanban[$key],
                'part_number' => $value,
                'qty'         => $qty[$key] * ($status == "OUT" ? -1 : 1),
                'status'      => $status,
                'create_date' => $current_time,
                // 'user_create'  => $this->user_data->username,
            ];
            $this->M_scan_kanban->insert($data_detail[$key], ['kanban', 'status']);
        }
        $response = [
            'success'  => true,
            'messages' => "Data has been saved",
        ];
        // $insert = $this->M_scan_kanban->insert_batch($data_detail);
        // if ($insert) {
        //     $response = [
        //         'success'  => true,
        //         'messages' => "Data has been saved",
        //     ];
        // } else {
        //     $response['success'] = false;
        //     $response['messages'] = "Failed to save data";
        // }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function scan_kanban_hyundai_post()
    {
        $current_time = date("Y-m-d H:i:s");
        $data = [];
        $error1 = [];
        $error2 = [];
        $part_number = [];
        foreach ($this->post('id') as $value) {
            $params = [
                "RPT" => "GET_MATNR",
                "PKKEY" => "$value"
            ];
            $response =  $this->M_sap->getFunction('Z_QC', $params, [], false, false);
            if ($response['success'] && strlen($response['data']['MATNR'])) {
                array_push($part_number, $response['data']['MATNR']);
                $data_detail = [
                    'kanban'      => $value,
                    'part_number' => $response['data']['MATNR'],
                    'qty'         => $response['data']['BEHMG'],
                    'status'      => 'IN',
                    'create_date' => $current_time,
                    'user_create' => 'tamu hyundai',
                ];
                $data[$value] = $this->M_scan_kanban->insert($data_detail, ['kanban', 'status']);
            } else {
                array_push($error1, $value);
                array_push($error2, 404);
            }
        }
        $client = new Client(new Version2X('http://localhost:4000'));
        $client->initialize();
        try {
            $client->emit('scanKanban', $part_number);
        } catch (ServerConnectionFailureException $e) {
        } catch (\Exception $e) {
        }
        $client->close();
        
        $this->set_response(array("tags" => $error1, "errors" => $error2), REST_Controller::HTTP_OK);
    }
}
