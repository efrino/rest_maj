<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Rundown_wip_outhouse extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_rundown_wip_outhouse']);
    }

    public function index_get()
    {
        $output = $this->M_rundown_wip_outhouse->get_data_strength();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function ifpp_outhouse_get()
    {
        $output = $this->M_rundown_wip_outhouse->get_stock_ifpp_outhouse_excel();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function stock_ifp_post()
    {
        $this->auth('Module.View.RundownStockSAP');
        $status = $this->post('status');

        $response = $this->M_rundown_wip_outhouse->get_stock_ifp($status);
        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function report_stock_ifp_get()
    {
        $output     = [];
        $status     = $this->get('status') ? $this->get('status') : 'ALL';
        $update     = $this->post('update');

        $data = $this->M_rundown_wip_outhouse->get_stock_ifp($this->get('customer'), $this->get('model'), $status);
        if (isset($data)) {
            $this->config->load('general', FALSE, TRUE);
            $this->load->library('simple_excel');
            $config = [
                'data' => $data,
                'filename'     => "Rundown STOCK $status LAST UPDATE $update",
                'sheet_tilte'  => "$status",
                'table_header' => [
                    'data' => [
                        'MATNR'             => 'Part Number',
                        'MAKTG'             => 'Part Name',
                        'ZPROJECT'          => 'Project',
                        'TOT'               => 'MDFO',
                        'ZCUST'             => 'Customer 1',
                        'ZCUST2'            => 'Customer 2',
                        'LABST_IFP'         => 'Stock IFP',
                        'LABST_SHIPPING'    => 'Stock Shipping',
                        'total_stock'       => 'Total Stock',
                        'STRENGTH'          => 'Strength',
                    ],
                    'ignore'            => [],
                    'is_not_numeric'    => ['MATNR', 'MAKTG'],
                    'is_strength'       => ['STRENGTH'],
                ],
                'header_tilte' => "Rundown Stock $status",
                'column_width' => [4, 18, 26, 8, 14, 10, 10, 10, 10],
                'order_number' => true,
                'style_title'  => [
                    'font' => [
                        'bold' => true,
                        'size' => 16
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color'       => ['argb' => '000000'],
                        ],
                    ],
                    'fill' => [
                        'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => [
                            'argb' => 'c0c0c0',
                        ],
                    ]
                ],
                'style_header'  => config_item('excel_header_style'),
                'style_content' => config_item('excel_content_style'),
            ];
            $this->simple_excel->create($config);
        } else {
            echo '
                    <script language="javascript">
                        var childWindow = window;
                        setTimeout(function(){
                            childWindow.close();
                        },1000);
                        alert("No data to download");
                    </script>';
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function stock_detail_post()
    {
        $customer = $this->post('customer');
        $model = $this->post('model');
        $status = $this->post('status');
        $response = $this->M_rundown_wip_outhouse->get_stock_detail_ifp($customer, $model, $status);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function stock_get()
    {
        $response = $this->M_rundown_wip_outhouse->get_wip_outhouse_summary();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function stock_sap_get()
    {
        $response = $this->M_rundown_wip_outhouse->ifp();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_STOCK) ? $response->data->ZGET_STOCK : [];
        }
        $this->M_rundown_wip_outhouse->fetch_data($output);

        $response = $this->M_rundown_wip_outhouse->get_ifp_sap();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

     // Rundown PCS
    public function ifp_summary_get()
    {
        $response = $this->M_rundown_wip_outhouse->get_ifp_summary();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function irm_summary_get()
    {
        $response = $this->M_rundown_wip_outhouse->get_irm_summary();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function irm_detail_post()
    {
        $customer = $this->post('customer');
        $model = $this->post('model');
        $status = $this->post('status');
        $response = $this->M_rundown_wip_outhouse->get_stock_detail_irm($customer, $model, $status);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function wip_summary_get()
    {
        $response = $this->M_rundown_wip_outhouse->get_wip_summary();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function wip_detail_post()
    {
        $customer = $this->post('customer');
        $model = $this->post('model');
        $status = $this->post('status');
        $response = $this->M_rundown_wip_outhouse->get_stock_detail_wip($customer, $model, $status);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function ckd_summary_get()
    {
        $response = $this->M_rundown_wip_outhouse->get_ckd_summary();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function zstock_get()
    {
        $response = $this->M_rundown_wip_outhouse->rundown_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_STOCK) ? $response->data->ZGET_STOCK : [];
        }
        // var_dump($output);
        $this->M_rundown_wip_outhouse->update_stock_sap($output);
    }

    public function stock_ifp_get()
    {
        $response = $this->M_rundown_wip_outhouse->ifp();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_STOCK) ? $response->data->ZGET_STOCK : [];
        }
        $this->M_rundown_wip_outhouse->fetch_data($output);
    }

    public function update_structure_get()
    {
        $response = $this->M_rundown_wip_outhouse->rundown_sap();
        $response = json_decode($response);
        $response =  $this->M_sap->getFunction("Z_RFC_HARIGAMI", ["RPT" => "QC"], [], false);
        $data_sap = json_decode($response)->data->Z_HARIGAMI;

        $this->M_rundown_wip_outhouse->update_structure_harigami($data_sap);
    }

    public function empty_get()
    {
        $response = $this->M_rundown_wip_outhouse->rundown_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_STOCK) ? $response->data->ZGET_STOCK : [];
        }
        $this->M_rundown_wip_outhouse->empty_stock($output);
    }

    public function mdfo_monthly_get()
    {
        $all_customer = [
            [
                "customer"  => "ADM1",
                "model"     => "D26A",
                "sloc"      => "IRM",
            ],
        ];
    }

    public function proporsional_get()
    {
        $data_customer = $this->M_rundown_wip_outhouse->get_customer();
        // var_dump($data_customer);

        foreach ($data_customer as $key) {
            $response = $this->M_rundown_wip_outhouse->proporsional_sap($key->model, $key->sloc, $key->customer);

            // $response = '';
            $response = json_decode($response);
            $output = [];
            if ($response->success) {
                $output = isset($response->data->ZGET_ZBOM) ? $response->data->ZGET_ZBOM : [];
            }
            var_dump($output);
            // $this->M_rundown_wip_outhouse->update_master_proporsional($output);
            foreach ($output as $value) {
                $BQ = str_replace('.', ',', $value->BQ_C);
                $data_sap = [
                    'BISMT'         => $value->BISMT,
                    'MATNR'         => $value->MATNR,
                    'MAKTG'         => $value->MAKTG,
                    'MTART'         => $value->MTART,
                    'MOTHER_PART'   => $value->DMATNR,
                    'ZPROJECT'      => $value->ZPROJECT,
                    'BQ'            => round((float)$BQ),
                    'MDFO'          => $value->MDFO_P1,
                    'MDFO_OTHER_P'  => $value->MDFO_P2,
                    // 'SLOC_2001'     => $item->BISMT,
                    // 'SLOC_2002'     => $item->BISMT,
                    // 'SLOC_2003'     => $item->BISMT,
                    // 'SLOC_2004'     => $item->BISMT,
                    // 'SLOC_2005'     => $item->BISMT,
                    // 'SLOC_2006'     => $item->BISMT,
                    // 'SLOC_2100'     => $item->BISMT,
                    // 'SLOC_2102'     => $item->BISMT,
                    // 'SLOC_2200'     => $item->BISMT,
                    // 'SLOC_2202'     => $item->BISMT,
                    // 'SLOC_2300'     => $item->BISMT,
                    // 'SLOC_2500'     => $item->BISMT,
                    'create_date'   => date("Y-m-d H:i:s"),
                    // 'update_date'   => date("Y-m-d H:i:s")
                ];
                $this->M_rundown_wip_outhouse->update_master_stock_sap($data_sap);
            }
        }
        // if ($output) {
        //     $response = [
        //         'success'  => true,
        //         'messages' => "Data has been updated",
        //     ];
        // } else {
        //     $response['success'] = false;
        //     $response['messages'] = "Failed to update data";
        // }
        // $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function update_mdfo_get()
    {
        $response =  $this->M_rundown_wip_outhouse->fetch_mdfo();
        $response = json_decode($response);
        $data_sap = [];
        if ($response->success) {
            $data_sap = isset($response->data->ZMDFO) ? $response->data->ZMDFO : [];
        }
        $this->M_rundown_wip_outhouse->update_mdfo($data_sap);
    }

    public function update_mdfo_mmki_get()
    {
        $response =  $this->M_rundown_wip_outhouse->fetch_mdfo_mmki();
        $response = json_decode($response);
        $data_sap = [];
        if ($response->success) {
            $data_sap = isset($response->data->ZMDFO) ? $response->data->ZMDFO : [];
        }
        $this->M_rundown_wip_outhouse->update_mdfo_mmki($data_sap);
    }


    public function delete_data_get()
    {
        $delete = $this->M_rundown_wip_outhouse->delete_data();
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
    public function delete_rundown_ifp_get()
    {
        $delete = $this->M_rundown_wip_outhouse->delete_rundown_ifp();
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

    public function index_put()
    {
        $this->auth('Master.Update.DisplayIfpInhouse');
        $data_update = array(
            'min_str'       => $this->put('min_str'),
            'max_str'       => $this->put('max_str'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $where = array(
            'customer'  =>  trim($this->put('customer')),
            'model'  =>  trim($this->put('model')),
        );
        $update = $this->M_rundown_wip_outhouse->update_data_strength($data_update, null, $where);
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
        $this->auth('Master.Create.DisplayWipOuthouse');

        $check = $this->M_rundown_wip_outhouse->check_data();
        if ($check <= 0) {
            $data_insert = array(
                'customer'        => $this->post('customer'),
                'model'       => $this->post('model'),
                'min_str'       => $this->post('min_str'),
                'max_str'       => $this->post('max_str'),
                'user_create' => $this->user_data->username,
                'create_date' => date("Y-m-d H:i:s")
            );

            $this->M_rundown_wip_outhouse->insert_data($data_insert);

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

    public function item_detail_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_wip_outhouse->get_detail_item($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function item_detail_ifpp_outhouse_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_wip_outhouse->get_detail_item_ifpp_outhouse($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function item_detail_sap_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_wip_outhouse->get_detail_item_sap($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function ekspor_get()
    {
        $output = [];
        if ($this->get('customer')) {
            $where = [
                'customer' => $this->get('customer'),
                'model' => $this->get('model'),
                'type' => $this->get('type'),
            ];
            $data = $this->M_rundown_wip_outhouse->get_detail_item($where);
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');

                $filename = "Stock {$where['type']} Model {$where['model']} Customer {$where['customer']}";

                $config = [
                    'data' => $data,
                    'filename'     => "$filename",
                    'sheet_tilte'  => "Rundown Stock",
                    'table_header' => [
                        'data' => [
                            'MATNR'              => 'Part Number',
                            'BISMT'              => 'Job Number',
                            'ZPLNPH'             => 'Keb / Day',
                            'LABST'              => 'Stock',
                            'ZSTRENGTH'          => 'Strength',
                        ],
                        'ignore' => [],
                        'is_not_numeric' => ['MATNR', 'BISMT', 'ZPLNPH', 'LABST', 'ZSTRENGTH']
                    ],
                    'header_tilte' => "$filename",
                    'column_width' => [4, 20, 20, 14, 14, 14],
                    'order_number' => true,
                    'style_title'  => [
                        'font' => [
                            'bold' => true,
                            'size' => 16
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color'       => ['argb' => '000000'],
                            ],
                        ],
                        'fill' => [
                            'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => [
                                'argb' => 'c0c0c0',
                            ],
                        ]
                    ],
                    'style_header'  => config_item('excel_header_style'),
                    'style_content' => config_item('excel_content_style'),
                ];
                $this->simple_excel->create($config);
            } else {
                echo '
                    <script language="javascript">
                        var childWindow = window;
                        setTimeout(function(){
                            childWindow.close();
                        },1000);
                        alert("No data to download");
                    </script>';
            }
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
}
