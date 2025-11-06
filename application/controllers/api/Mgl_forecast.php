<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Mgl_forecast extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload'));
        $this->load->model(['inventory/magelang/M_mgl_forecast', 'inventory/magelang/M_mgl_header_forecast', 'inventory/magelang/M_mgl_delivery_number']);
    }

    public function forecast_get()
    {
        $this->auth('Master.View.Forecast');
        $where = array(
            'period'    => str_replace("-", "", $this->get('period')),
        );
        $output = $this->M_mgl_forecast->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    // Upload Schedule
    public function forecast_post()
    {
        $this->auth('Module.Create.Forecast');

        // Tabel forecast
        if (count($this->post())) {
            $data_insert = [];
            $urut = [];
            foreach ($this->post('period') as $key => $value) {
                if ($this->post('period')[$key]) {
                    $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                    if (!isset($urut[$period])) {
                        $urut[$period] = 1;
                    }
                    $data_insert[$key] = array(
                        'period'      => $period,
                        'job_number'  => trim($this->post('job_number')[$key]),
                        'part_number' => trim($this->post('part_number')[$key]),
                        'part_name'   => trim($this->post('part_name')[$key]),
                        'po_number'   => trim($this->post('po_number')[$key]),
                        'item_number' => $urut[$period],
                        'date_01' => trim($this->post('date_01')[$key]),
                        'date_02' => trim($this->post('date_02')[$key]),
                        'date_03' => trim($this->post('date_03')[$key]),
                        'date_04' => trim($this->post('date_04')[$key]),
                        'date_05' => trim($this->post('date_05')[$key]),
                        'date_06' => trim($this->post('date_06')[$key]),
                        'date_07' => trim($this->post('date_07')[$key]),
                        'date_08' => trim($this->post('date_08')[$key]),
                        'date_09' => trim($this->post('date_09')[$key]),
                        'date_10' => trim($this->post('date_10')[$key]),
                        'date_11' => trim($this->post('date_11')[$key]),
                        'date_12' => trim($this->post('date_12')[$key]),
                        'date_13' => trim($this->post('date_13')[$key]),
                        'date_14' => trim($this->post('date_14')[$key]),
                        'date_15' => trim($this->post('date_15')[$key]),
                        'date_16' => trim($this->post('date_16')[$key]),
                        'date_17' => trim($this->post('date_17')[$key]),
                        'date_18' => trim($this->post('date_18')[$key]),
                        'date_19' => trim($this->post('date_19')[$key]),
                        'date_20' => trim($this->post('date_20')[$key]),
                        'date_21' => trim($this->post('date_21')[$key]),
                        'date_22' => trim($this->post('date_22')[$key]),
                        'date_23' => trim($this->post('date_23')[$key]),
                        'date_24' => trim($this->post('date_24')[$key]),
                        'date_25' => trim($this->post('date_25')[$key]),
                        'date_26' => trim($this->post('date_26')[$key]),
                        'date_27' => trim($this->post('date_27')[$key]),
                        'date_28' => trim($this->post('date_28')[$key]),
                        'date_29' => trim($this->post('date_29')[$key]),
                        'date_30' => trim($this->post('date_30')[$key]),
                        'date_31' => trim($this->post('date_31')[$key]),
                        'total'   => trim($this->post('total')[$key]),
                        'create_date' => date("Y-m-d H:i:s"),
                        'user_create' => $this->user_data->username,
                    );
                    $urut[$period]++;
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_mgl_forecast->upload_forecast($data_insert);
                if ($insert) {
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
            }
        } else {
            $response['success']  = false;
            $response['messages'] = "Data yang dikirimkan kosong";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);

        // Tabel Header
        // $data_insert_header = [];
        // foreach ($this->post('period') as $key => $value) {
        //     for ($key; $key < 31; $key++) {
        //         $period =  trim(str_replace("-", "", $this->post('period')[$key]));
        //         $period1 =  trim($this->post('period')[$key]);
        //         $order      = $this->M_mgl_forecast->get_numbering();
        //         $number = $order++;
        //         if (!isset($urut[$key])) {
        //             $urut[$key] = 1;
        //         }
        //         $delivery_number = $period . $urut[$key] . $number;
        //         $delivery_date = $period1 . "-" . $urut[$key];
        //         $data_insert_header[$key] = array(
        //             'period' =>  $period,
        //             'delivery_number' => $delivery_number,
        //             'delivery_date' => $delivery_date,
        //             'user_create' => $this->user_data->username,
        //             'create_date' => date("Y-m-d H:i:s")
        //         );
        //         $urut[$key]++;
        //     }
        // }

        // $insert = $this->M_mgl_forecast->upload_header($data_insert_header);
        // if ($insert) {
        //     $response = [
        //         'success'  => true,
        //         'messages' => "Data has been saved",
        //     ];
        // } else {
        //     $response = [
        //         'success'  => false,
        //         'messages' => "Failed to update data",
        //     ];
        // }
        // $this->set_response($response, REST_Controller::HTTP_OK);

        // Tabel Detail
        // $data_insert_detail = [];
        // foreach ($this->post('period') as $key => $value) {
        //     for ($key; $key < 31; $key++) {
        //         $period =  trim(str_replace("-", "", $this->post('period')[$key]));
        //         $period1 =  trim($this->post('period')[$key]);
        //         $order      = $this->M_mgl_forecast->get_numbering();
        //         $number = $order++;
        //         if (!isset($urut[$key])) {
        //             $urut[$key] = 1;
        //         }
        //         $delivery_number = $period . $urut[$key] . $number;
        //         $delivery_date = $period1 . "-" . $urut[$key];
        //         $data_insert_detail[$key] = array(
        //             'period' =>  $period,
        //             'delivery_number' => $delivery_number,
        //             'part_name' => trim($this->post('part_name')[$key]),
        //             'part_number' => trim($this->post('part_number')[$key]),
        //             'job_number' => trim($this->post('job_number')[$key]),
        //             'date_01' => trim($this->post('qty')[$key]),
        //             'delivery_date' => $delivery_date,
        //             'user_create' => $this->user_data->username,
        //             'create_date' => date("Y-m-d H:i:s")
        //         );
        //         $urut[$key]++;
        //     }
        // }
        // $this->M_mgl_forecast->upload_detail($data_insert_detail);

        // $check = $this->M_mgl_print_forecast->check_data();
        // if ($check <= 0) {
        //     $this->M_mgl_print_forecast->insert_item();
        // } else {
        //     $this->M_mgl_print_forecast->update_item();
        // }

        $where  = trim(str_replace("-", "", $this->post('period'))[$key]);
        $length_date = $this->M_mgl_forecast->get_length_date($where);

        $where_detail = array(
            $periode    =  trim($this->post('period')[$key]),
            $delivery_date = $periode . "-" . 01,
            'period'    => trim(str_replace("-", "", $this->post('period')[$key])),
            'delivery_date' => $delivery_date,
        );
        $detail = $this->M_mgl_forecast->get_item_detail(null, null, $where_detail);

        $data_insert_detail1 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 01;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "01" . "$order";
                $data_insert_detail1[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_01')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail1);

        $data_insert_detail2 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 02;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "02" . "$order";
                $data_insert_detail2[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_02')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail2);

        $data_insert_detail3 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 03;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "03" . "$order";
                $data_insert_detail3[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_03')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail3);

        $data_insert_detail4 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 04;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "04" . "$order";
                $data_insert_detail4[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_04')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail4);

        $data_insert_detail5 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 05;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "05" . "$order";
                $data_insert_detail5[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_05')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail5);

        $data_insert_detail6 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 06;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "06" . "$order";
                $data_insert_detail6[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_06')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail6);

        $data_insert_detail7 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 07;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "07" . "$order";
                $data_insert_detail7[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_07')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail7);

        $data_insert_detail8 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . "08";
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "08" . "$order";
                $data_insert_detail8[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_08')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail8);

        $data_insert_detail9 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . "09";
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "09" . "$order";
                $data_insert_detail9[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_09')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail9);

        $data_insert_detail10 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 10;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "10" . "$order";
                $data_insert_detail10[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_10')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail10);

        $data_insert_detail11 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 11;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "11" . "$order";
                $data_insert_detail11[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_11')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail11);

        $data_insert_detail12 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 12;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "12" . "$order";
                $data_insert_detail12[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_12')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail12);

        $data_insert_detail13 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 13;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "13" . "$order";
                $data_insert_detail13[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_13')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail13);

        $data_insert_detail14 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 14;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "14" . "$order";
                $data_insert_detail14[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_14')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail14);

        $data_insert_detail15 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 15;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "15" . "$order";
                $data_insert_detail15[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_15')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail15);

        $data_insert_detail16 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 16;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "16" . "$order";
                $data_insert_detail16[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_16')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail16);

        $data_insert_detail17 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 17;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "17" . "$order";
                $data_insert_detail17[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_17')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail17);

        $data_insert_detail18 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 18;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "18" . "$order";
                $data_insert_detail18[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_18')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail18);

        $data_insert_detail19 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 19;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "19" . "$order";
                $data_insert_detail19[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_19')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail19);

        $data_insert_detail20 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 20;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "20" . "$order";
                $data_insert_detail20[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_20')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail20);

        $data_insert_detail21 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 21;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "21" . "$order";
                $data_insert_detail21[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_21')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail21);

        $data_insert_detail22 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 22;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "22" . "$order";
                $data_insert_detail22[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_22')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail22);

        $data_insert_detail23 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 23;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "23" . "$order";
                $data_insert_detail23[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_23')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail23);

        $data_insert_detail24 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 24;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "24" . "$order";
                $data_insert_detail24[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_24')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail24);

        $data_insert_detail25 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 25;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "25" . "$order";
                $data_insert_detail25[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_25')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail25);

        $data_insert_detail26 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 26;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "26" . "$order";
                $data_insert_detail26[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_26')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail26);

        $data_insert_detail27 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 27;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "27" . "$order";
                $data_insert_detail27[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_27')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail27);

        $data_insert_detail28 = [];
        foreach ($this->post('period') as $key => $value) {
            if ($this->post('period')[$key]) {
                $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                $periode =  trim($this->post('period')[$key]);
                $delivery_date = $periode . "-" . 28;
                $order      = $this->M_mgl_forecast->get_numbering();
                $delivery_number = $period . "28" . "$order";
                $data_insert_detail28[$key] = array(
                    'period'      => $period,
                    'delivery_number' => $delivery_number,
                    'job_number'  => trim($this->post('job_number')[$key]),
                    'part_number' => trim($this->post('part_number')[$key]),
                    'part_name'   => trim($this->post('part_name')[$key]),
                    'qty'           => trim($this->post('date_28')[$key]),
                    'delivery_date' => $delivery_date,
                    'create_date' => date("Y-m-d H:i:s"),
                    'user_create' => $this->user_data->username,
                );
            }
        }
        $this->M_mgl_forecast->upload_detail($data_insert_detail28);

        if ($length_date >= 29) {
            $data_insert_detail29 = [];
            foreach ($this->post('period') as $key => $value) {
                if ($this->post('period')[$key]) {
                    $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                    $periode =  trim($this->post('period')[$key]);
                    $delivery_date = $periode . "-" . 29;
                    $order      = $this->M_mgl_forecast->get_numbering();
                    $delivery_number = $period . "29" . "$order";
                    $data_insert_detail29[$key] = array(
                        'period'      => $period,
                        'delivery_number' => $delivery_number,
                        'job_number'  => trim($this->post('job_number')[$key]),
                        'part_number' => trim($this->post('part_number')[$key]),
                        'part_name'   => trim($this->post('part_name')[$key]),
                        'qty'           => trim($this->post('date_29')[$key]),
                        'delivery_date' => $delivery_date,
                        'create_date' => date("Y-m-d H:i:s"),
                        'user_create' => $this->user_data->username,
                    );
                }
            }
            $this->M_mgl_forecast->upload_detail($data_insert_detail29);

            if ($length_date == 31 || 30) {
                $data_insert_detail30 = [];
                foreach ($this->post('period') as $key => $value) {
                    if ($this->post('period')[$key]) {
                        $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                        $periode =  trim($this->post('period')[$key]);
                        $delivery_date = $periode . "-" . 30;
                        $order      = $this->M_mgl_forecast->get_numbering();
                        $delivery_number = $period . "30" . "$order";
                        $data_insert_detail30[$key] = array(
                            'period'      => $period,
                            'delivery_number' => $delivery_number,
                            'job_number'  => trim($this->post('job_number')[$key]),
                            'part_number' => trim($this->post('part_number')[$key]),
                            'part_name'   => trim($this->post('part_name')[$key]),
                            'qty'           => trim($this->post('date_30')[$key]),
                            'delivery_date' => $delivery_date,
                            'create_date' => date("Y-m-d H:i:s"),
                            'user_create' => $this->user_data->username,
                        );
                    }
                }
                $this->M_mgl_forecast->upload_detail($data_insert_detail30);
            }

            if ($length_date == 31) {
                $data_insert_detail31 = [];
                foreach ($this->post('period') as $key => $value) {
                    if ($this->post('period')[$key]) {
                        $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                        $periode =  trim($this->post('period')[$key]);
                        $delivery_date = $periode . "-" . "31";
                        $order      = $this->M_mgl_forecast->get_numbering();
                        $delivery_number = $period . "31" . "$order";
                        $data_insert_detail31[$key] = array(
                            'period'      => $period,
                            'delivery_number' => $delivery_number,
                            'job_number'  => trim($this->post('job_number')[$key]),
                            'part_number' => trim($this->post('part_number')[$key]),
                            'part_name'   => trim($this->post('part_name')[$key]),
                            'qty'           => trim($this->post('date_31')[$key]),
                            'delivery_date' => $delivery_date,
                            'create_date' => date("Y-m-d H:i:s"),
                            'user_create' => $this->user_data->username,
                        );
                    }
                }
                $this->M_mgl_forecast->upload_detail($data_insert_detail31);
            }
        }
    }

    // View Delivery Number
    public function delivery_number_get()
    {
        $where = array(
            'delivery_date'   => $this->get('delivery_date'),
        );
        $output = $this->M_mgl_delivery_number->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function delivery_number_put()
    {
        $this->auth('Magelang.Update.ViewDeliveryNumber');

        $where = array(
            'period'            => str_replace("-", "", $this->put('period')),
            'delivery_number'   => $this->put('delivery_number'),
            'part_number'       => $this->put('part_number'),
        );

        // memilih field tabel sesuai tanggal
        $delivery_date = str_replace("-", "", $this->put('delivery_date'));
        $date = substr($delivery_date, 6, 2);

        // cek data qty di tabel dan di edit
        $check = $this->M_mgl_delivery_number->get_item(null, null, $where);
        $qty   = $this->put('qty');

        if ($qty <= $check) {
            $data_update = array(
                'qty'         => $qty,
                'user_update' => $this->user_data->username,
                'update_date' => date("Y-m-d H:i:s")
            );

            $data_update_forecast = array(
                'period'      => str_replace("-", "", $this->put('period')),
                'part_number' => $this->put('part_number'),
                'date_' . $date => $qty,
                'user_update' => $this->user_data->username,
                'update_date' => date("Y-m-d H:i:s")
            );

            $this->M_mgl_delivery_number->update_data($data_update, null, $where);
            $this->M_mgl_forecast->update_data($data_update_forecast, null, $where);

            $response = [
                'success'  => true,
                'messages' => "Data telah disimpan",
            ];
        } else {
            $response = [
                'warning'  => false,
                'messages' => "Data tidak boleh melebihi data awal",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End View Delivery Number

    // Print
    public function print_get()
    {
        $where = array(
            'delivery_date'   => $this->get('delivery_date'),
        );
        $output = $this->M_mgl_forecast->get_item_print(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function print_post()
    {
        $this->auth('Magelang.Print.Forecast');

        $data_update = array(
            'delivery_date' => $this->post('delivery_date'),
            'driver_name'   => $this->post('driver_name'),
            'number_plate'  => $this->post('number_plate'),
            'user_update'   => $this->user_data->username,
            'update_date'   => date("Y-m-d H:i:s")
        );
        $where = array(
            'delivery_date'  => $this->post('delivery_date'),
        );
        $update = $this->M_mgl_delivery_number->update_data($data_update, null, $where);
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been updated",
            ];
        } else {
            $response = [
                'success'  => true,
                'messages' => "Failed to update data",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End Print

    // Print Minus Delivery
    public function minus_get()
    {
        $where = array(
            'delivery_date'    => $this->get('delivery_date'),
        );
        $output = $this->M_mgl_forecast->get_item_minus(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    // End Print Minus Delivery

    public function po_get()
    {
        $PO = $this->get('po_number');
        $response = $this->M_mgl_forecast->get_po($PO);
        var_dump($response);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->QTY_PO) ? $response->data->QTY_PO : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function po_number_post()
    {
        $this->auth('Module.Create.Forecast');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('period') as $key => $value) {
                if ($this->post('period')[$key]) {
                    $period  = trim(str_replace("-", "", $this->post('period')[$key]));
                    $data_insert[$key] = array(
                        'period'      => $period,
                        'job_number'  => trim($this->post('job_number')[$key]),
                        'part_number' => trim($this->post('part_number')[$key]),
                        'part_name'   => trim($this->post('part_name')[$key]),
                        'po_number'   => trim($this->post('po_number')[$key]),
                        'create_date' => date("Y-m-d H:i:s"),
                        'user_create' => $this->user_data->username,
                    );
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_mgl_forecast->upload_po_number($data_insert);
                if ($insert) {
                    $response = [
                        'success'  => true,
                        'messages' => "Data has been checked",
                    ];
                } else {
                    $response = [
                        'success'  => false,
                        'messages' => "Failed to check data",
                    ];
                }
            }
        } else {
            $response = [
                'success'  => false,
                'messages' => "Data yang dikirimkan kosong",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function po_number_get()
    {
        
            $period    = str_replace("-", "", $this->get('period'));

        $output = $this->M_mgl_forecast->get_po_number($period);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
