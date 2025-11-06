<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Rundown_wip extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_rundown_wip', 'inventory/M_rundown_ifp']);
    }

    public function index_get()
    {
        $output = $this->M_rundown_wip->get_data_stock();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function wss_get()
    {
        $output = $this->M_rundown_wip->get_stock_wss_excel();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }
    public function press_get()
    {
        $output = $this->M_rundown_wip->get_stock_press_excel();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function stock_sap_get()
    {
        $response = $this->M_rundown_ifp->rundown_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_STOCK) ? $response->data->ZGET_STOCK : [];
        }
        $this->M_rundown_wip->update_stock_wip_sap($output);

        $response = $this->M_rundown_wip->get_stock_sap();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function monitoring_wip_inhouse_get()
    {
        $period = str_replace("-", "", trim($this->get('period')));
        $response = $this->M_rundown_wip->getWipInhouseData($period);

        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function data_wip_post()
    {
        $this->auth('Module.Create.MonitoringWipInhouse');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('part_number') as $key => $value) {
                $period  = str_replace("-", "", trim($this->post('period')));
                $type_data = $this->post('type_data');

                // Buat array days secara manual
                $days = [];
                for ($i = 1; $i <= 31; $i++) {
                    if ($type_data === "Prod Welding") {
                        // Jika WLD, ambil day_X_d dan day_X_n
                        $days["day_{$i}_d"] = $this->post("day_{$i}_d")[$key] ?? "";
                        $days["day_{$i}_n"] = $this->post("day_{$i}_n")[$key] ?? "";
                    } else {
                        // Jika bukan WLD, gunakan day_X biasa
                        $days["day_{$i}"] = $this->post("day_{$i}")[$key] ?? "";
                    }
                }

                if($type_data == 'Stock Awal'){
                    $data_insert[$key] = array(
                        'period'          => $period,
                        'part_number'     => $this->post('part_number')[$key],
                        'stock_awal'   => $this->post('stock_awal') ? $this->post('stock_awal')[$key] : 0,
                        'user_created' => $this->user_data->username,
                        'created_date' => date("Y-m-d H:i:s")
                    );
                } else {
                    $data_insert[$key] = array_merge([
                        'no'              => $this->post('no')[$key],
                        'period'          => $period,
                        'part_number'     => $this->post('part_number')[$key],
                        'job_number'      => $this->post('job_number')[$key],
                        'part_name'       => $this->post('part_name')[$key] ?? "",
                        'customer'        => $this->post('customer')[$key] ?? "",
                        'line_id'         => $this->post('line_id')[$key] ?? "",
                        'lotsize'         => $this->post('lotsize')[$key] ?? "",
                        'qty_kbn'         => $this->post('qty_kbn')[$key] ?? "",
                        'orderan'         => $this->post('orderan')[$key] ?? "",
                        'total'           => $this->post('total')[$key],
                        'user_created'    => $this->user_data->username,
                        'created_date'    => date("Y-m-d H:i:s")
                    ], $days);
                }
            }

            $response = $data_insert;
            if ($period == 'undefined' || !$period) {
                $response = [
                    'success'  => false,
                    'messages' => "Pilih Period !!!",
                ];
            } else {
                $insert = $this->M_rundown_wip->upload_data($data_insert, $period, $type_data);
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
    
    public function master_data_put()
    {
        $this->auth('Module.Create.MonitoringWipInhouse');

        $period =  str_replace("-", "", trim($this->put('period')));
        $part_number = trim($this->put('part_number'));

        // Pastikan data `put()` tidak null atau kosong
        if (!$this->put('stock_awal') || !$part_number || !$period) {
            die("Data tidak lengkap, update dibatalkan!");
        }

        $data_update = array(
            'part_name'    => $this->put('part_name'),
            'job_number'   => $this->put('job_number'),
            'line_id'      => $this->put('line_id'),
            'part_finish'  => $this->put('part_finish'),
            'user_updated' => $this->user_data->username,
            'updated_date' => date("Y-m-d H:i:s")
        );

        $data_stock = array(
            'stock_awal'   => $this->put('stock_awal'),
            'user_updated' => $this->user_data->username,
            'updated_date' => date("Y-m-d H:i:s")
        );

        $where = array(
            'part_number' => $part_number
        );

        $where_stock = array(
            'part_number' => $part_number,
            'period'      => $period
        );

        // Pastikan `where` memiliki nilai
        if (!empty($where['part_number']) && !empty($where_stock['period'])) {
            $update = $this->M_rundown_wip->update_data_wip($data_update, null, $where);
            $update = $this->M_rundown_wip->update_data_stock($data_stock, null, $where_stock);

            if ($update) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Failed to save data",
                ];
            }
        } else {
            $response = [
                'success'  => false,
                'messages' => "Data yang dikirimkan kosong",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function delete_rundown_wip_get()
    {
        $delete = $this->M_rundown_wip->delete_rundown_wip();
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

    public function item_detail_wss_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_wip->get_detail_item_wss($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
