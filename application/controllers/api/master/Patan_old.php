<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Patan extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_patan']);
    }
    public function index_get()
    {
        $this->auth('Master.View.Patan');
        $where = array(
            'period'    => str_replace("-", "", $this->get('period')),
            'line_id'   => $this->get('line'),
            'patan'     => $this->get('patan'),
            'is_active' => "1"
        );
        $output = $this->M_patan->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function index_post()
    {
        $this->auth('Master.Create.Patan');
        if (count($this->post())) {
            $data_insert = [];
            $urut = [];
            $data_detail_machine = [];
            foreach ($this->post('period') as $key => $value) {
                if ($this->post('period')[$key]) {
                    $period  = trim($this->post('period')[$key]);
                    $line_id  = trim($this->post('line')[$key]);
                    $patan  = trim($this->post('patan')[$key]);
                    $id = $period . "-" . $patan . "-" . $line_id;
                    if (!isset($urut[$id])) {
                        $urut[$id] = 1;
                    }
                    $data_insert[$key] = array(
                        'id'          => $id,
                        'period'      => $period,
                        'line_id'     => $line_id,
                        'patan'       => $patan,
                        'urut'        => $urut[$id],
                        'job_number'  => $this->post('job_number')[$key],
                        'part_number' => $this->post('part_number')[$key],
                        'tpt'         => $this->post('tpt')[$key],
                        'gsph'        => $this->post('gsph')[$key],
                        'cycletime'   => $this->post('cycletime')[$key],
                        'lotsize'     => $this->post('lotsize')[$key],
                        'status_plan'     => $this->post('status_plan')[$key],
                        'is_active'   => '1',
                        'user_create' => $this->user_data->username,
                        'create_date' => date("Y-m-d H:i:s")
                    );
                    // $machine = explode(" ", $this->post('machine')[$key]);
                    // $process = explode(" ", $this->post('process')[$key]);
                    // foreach ($machine as $k => $v) {
                    //     $patan_machine = array_merge($data_insert[$key], array(
                    //         'machine' => $v,
                    //         'process' => $process[$k],
                    //     ));
                    //     array_push($data_detail_machine, $patan_machine);
                    // }
                    $urut[$id]++;
                }
            }
            $response = $data_insert;
            if (count($data_insert)) {
                $insert = $this->M_patan->upload_patan($data_insert, $data_detail_machine);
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
