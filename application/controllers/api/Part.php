<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Part extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_part', 'inventory/M_item_dn']);
    }
    public function index_get()
    {
        $output = $this->M_part->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function part_get()
    {
        $output = $this->M_item_dn->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    
    public function index_post()
    {
        $this->auth('Master.Create.Patan');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('part_number') as $key => $value) {
                if ($this->post('part_number')[$key]) {
                    $data_insert[$key] = array(
                        'part_number' => $this->post('part_number')[$key],
                        'job_number'  => $this->post('job_number')[$key],
                    );
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_part->upload_patan($data_insert);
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
        $this->auth('Master.Update.Patan');
        $period      = trim(str_replace("-", "", $this->put('period')));
        $line_id     = trim($this->put('line_id'));
        $patan       = trim($this->put('patan'));
        $id          = $period . "-" . $patan . "-" . $line_id;
        $data_update = array(
            'job_number'  => $this->put('job_number'),
            'part_number' => $this->put('part_number'),
            'tpt'         => $this->put('tpt'),
            'lotsize'     => $this->put('lotsize'),
            'gsph'        => $this->put('gsph'),
            'cycletime'   => $this->put('cycletime'),
            'status_plan'   => $this->put('status_plan'),
            'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_patan->update_data($data_update, null, array('id' => $id, 'urut' => $this->put('urut')));
        if ($update) {
            $this->M_patan->update_display();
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
        $this->auth('Master.Create.Patan');
        $period      = trim(str_replace("-", "", $this->post('period')));
        $line_id     = trim($this->post('line_id'));
        $patan       = trim($this->post('patan'));
        $id          = $period . "-" . $patan . "-" . $line_id;
        $this->M_patan->get_data($id, 'id');
        $data_insert = array(
            'id'          => $id,
            'period'      => $period,
            'line_id'     => $line_id,
            'patan'       => $patan,
            'urut'        => $this->M_patan->count + 1,
            'job_number'  => $this->post('job_number'),
            'part_number' => $this->post('part_number'),
            'tpt'         => $this->post('tpt'),
            'gsph'        => $this->post('gsph'),
            'cycletime'   => $this->post('cycletime'),
            'lotsize'     => $this->post('lotsize'),
            'status_plan' => $this->post('status_plan'),
            'is_active'   => $this->post('is_active'),
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s")
        );
        $insert = $this->M_patan->insert($data_insert);
        if ($insert) {
            $this->M_patan->update_display();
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
                            'job_number'  => 'Job Number',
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
}
