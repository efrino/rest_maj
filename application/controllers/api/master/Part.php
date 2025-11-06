<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Part extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_part']);
    }
    public function index_get()
    {
        $where = array(
            'is_active' => "1"
        );
        $output = $this->M_part->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function sto_get()
    {
        $output = $this->M_part->get_data_sto();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function wip_get()
    {
        $output = $this->M_part->get_data_wip(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function wip_kanban_get()
    {
        $output = $this->M_part->get_data_kanban(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function all_get()
    {
        $output = $this->M_part->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function stamping_pic_get()
    {
        $output = $this->M_part->get_data_stp(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function welding_pic_get()
    {
        $output = $this->M_part->get_data_wld(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function index_post()
    {
        $this->auth('Master.Create.Part');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('part_number') as $key => $value) {
                if ($this->post('part_number')[$key]) {
                    $data_insert[$key] = array(
                        'job_number'     => $this->post('job_number')[$key],
                        'part_number'     => $this->post('part_number')[$key],
                        'is_active'   => '1',
                        'user_create' => $this->user_data->username,
                        'create_date' => date("Y-m-d H:i:s")
                    );
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_part->upload_part($data_insert);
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
            'total_dies'  => $this->put('total_dies'),
            'limit_stroke'=> $this->put('limit_stroke'),
            'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_part->update_data($data_update, null, array('id' => $this->put('id')));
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
            'total_dies'      => $this->post('total_dies'),
            'limit_stroke'    => $this->post('limit_stroke'),
            'is_active'   => $this->post('is_active'),
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s")
        );
        $insert = $this->M_part->insert($data_insert);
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

    public function item_patan_get()
    {
        $output =  $this->M_patan->get_item();
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function move_put()
    {
        $move = $this->M_patan->move($this->put());
        if ($move) {
            $response = [
                'success'  => true,
                'messages' => "Data has moved position ",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to move data position";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function export_get()
    {
        $output = [];
        if ($this->get('period')) {
            $where = array(
                'period'    => str_replace("-", "", $this->get('period')),
                'is_active' => "1"
            );
            $data = $this->M_patan->get_data(null, null, $where);
            $title = "Patan ";
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $periode = $this->get('period');
                $periode = date("Y M", strtotime("$periode-01"));
                $config = [
                    'data' => $data,
                    'filename'     => "$title - $periode",
                    'sheet_tilte'  => $periode,
                    'table_header' => [
                        'data' => [
                            'period'      => 'Period',
                            'line_id'     => 'Line',
                            'patan'       => 'Patan',
                            'part_number' => 'Part Number',
                            'lotsize'     => 'Lot Size',
                            'tpt'         => 'TPT (Menit)',
                            'gsph'        => 'GSPH',
                            'cycletime'   => 'Cycle Time',
                            'status_plan'   => 'Status Plan'
                        ],
                        'ignore' => [],
                        'is_not_numeric' => ['period']
                    ],
                    'header_tilte' => "$title - $periode",
                    'column_width' => [4, 45, 17, 17, 17, 17, 17, 17],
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

    public function blank_put()
    {
        $this->auth('Master.Update.Part');
        $data_update = array(
            'part_number' => $this->put('part_number'),
            'out_rh' => $this->put('out_rh'),
            'out_lh' => $this->put('out_lh'),
            'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_part->update_data_blank($data_update, null, array('part_number' => $this->put('part_number')));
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
    public function blank_post()
    {
        $this->auth('Master.Create.Part');
        $data_insert = array(
            'part_number'     => $this->post('part_number'),
            'out_rh' => $this->post('out_rh'),
            'out_lh' => $this->post('out_lh'),
            'is_active'   => $this->post('is_active'),
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s")
        );
        $insert = $this->M_part->insert_blank($data_insert);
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
    public function upload_post()
    {
        $this->auth('Master.Create.Part');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('part_number') as $key => $value) {
                if ($this->post('part_number')[$key]) {
                    $data_insert[$key] = array(
                        'part_number'     => $this->post('part_number')[$key],
                        'out_rh'     => $this->post('out_rh')[$key],
                        'out_lh'     => $this->post('out_lh')[$key],
                        'is_active'   => '1',
                        'user_create' => $this->user_data->username,
                        'create_date' => date("Y-m-d H:i:s")
                    );
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_part->upload_bl($data_insert);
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
}
