<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Welding_schedule extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_welding_schedule', 'inventory/M_achievement', 'master/M_patan']);
    }
    public function index_get()
    {
        $this->auth('Master.View.WeldingSchedule');
        $where = array(
            'date'     => $this->get('date'),
            'shift'     => $this->get('shift'),
            'line_id LIKE'     => $this->get('line_id'),
        );
        $current = get_current_shift();

        $output = $this->M_welding_schedule->get_data(null, null, $where);
        if ($this->M_welding_schedule->count) {
            $output = $this->M_welding_schedule->get_data(null, null, $where);
            $response = array(
                'status' => true,
                'data' => $output
            );
        } else {
            if ($output) {
                $output = $output;
            } else {
                $output = new stdClass();
                $output->date =  $current['date'];
                $output->shift = $current['shift'];
            }
            $response = array(
                'status' => false,
                'messages' => "Schedule TANGGAL " . date('d-m-Y', strtotime($current['date'])) . " SHIFT {$output->shift} (Belum Ada)"
            );
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function index_post()
    {
        $this->auth('Master.Create.WeldingSchedule');
        if (count($this->post())) {
            $data_insert = [];
            $urut = [];
            $urut_plan = [];
            $urut_tag = [];
            $new = 1;
            $range = 1;
            $shift = $this->post('shift');
            $date = $this->post('date');
            $array_period = array_filter($this->post('period'));
            $array_patan = array_filter($this->post('patan'));
            foreach ($this->post('period') as $key => $value) {
                if ($this->post('period')[$key]) {
                    $period  = trim($this->post('period')[$key]);
                    $line_id  = trim($this->post('line_id')[$key]);
                    $id = str_replace("-", "", $date) . '-' . $shift . '-' . str_replace("-", "", $line_id);
                    $id1 = str_replace("-", "", $date) . '-' . $shift . '-' . str_replace("-", "", $line_id);
                    if (!isset($urut[$id])) {
                        $urut[$id] = 1;
                        $urut_plan[$id1] = 1;
                    }

                    $data_insert[$key] = array(
                        'id'                => $id . '-' . $urut_plan[$id1],
                        'period'            => $period,
                        'date'              => $date,
                        'patan'             => $this->post('patan')[$key],
                        'shift'             => $shift,
                        'time_shift'        => $this->post('shift') == '1' ? $this->post('date') . ' ' . '07:15:00' : $this->post('date') . ' ' . '20:00:00',
                        'line_id'           => $this->post('line_id')[$key],
                        'urut'              => $urut[$id],
                        'urut_plan'         => $urut_plan[$id1],
                        'part_number'       => $this->post('part_number')[$key],
                        'total_process'     => $this->post('total_process')[$key],
                        'lotsize'           => $this->post('lotsize')[$key],
                        'stroke'            => $this->post('stroke')[$key],
                        'uph'               => $this->post('uph')[$key],
                        'tpt'               => $this->post('tpt')[$key],
                        'status_plan'       => $this->post('status_plan')[$key],
                        'user_create'       => $this->user_data->username,
                        'create_date'       => date("Y-m-d H:i:s")
                    );
                    $urut[$id]++;
                    $urut_plan[$id1]++;
                }
                $new++;

                // Create Tag OK
                if (isset($this->post('part_number')[$key])) {
                    $qty_kbn = $this->M_patan->get_qty_kbn($this->post('part_number')[$key]);
                    if ($qty_kbn > 0) {
                        $total_tag_ok = ceil((int)$this->post('lotsize')[$key] / $qty_kbn);
                        $id_tag =  $line_id . "-" . $date . "-" . $shift . "-" . $this->post('part_number')[$key];

                        if (!isset($urut_tag[$id_tag])) {
                            $urut_tag[$id_tag] = 1;
                        }
                        switch ($line_id) {
                            case 'CO2 ROBOT':
                                $line_tag = 'CO2 RB';
                                break;
                            case 'S/A ADM MANUAL':
                                $line_tag = 'S/A MAN';
                                break;
                            case 'S/A ADM ROBOT':
                                $line_tag = 'S/A RB';
                                break;
                            default:
                                $line_tag = $line_id;
                        }
                        for ($i = 0; $i < $total_tag_ok; $i++) {
                            $uniqid = $this->M_patan->getNextUniqId('tag_ok_wld');
                            $id_tag_ok_generated = 'MAJWLD' . date('dmy') . '0' . $shift . sprintf('%05d', $uniqid);
                            $data_tag_ok = array(
                                'line_id'     => $line_tag,
                                'date'        => $date,
                                'shift'       => $shift,
                                'status'       => $this->post('status_plan')[$key],
                                'part_number' => $this->post('part_number')[$key],
                                'range'       => $uniqid,
                                'total_tag_ok' => $total_tag_ok,
                                'id_tag_ok'   => $id_tag_ok_generated,
                                'user_create' => $this->user_data->username,
                                'create_date' => date("Y-m-d H:i:s")
                            );
                            $this->M_welding_schedule->insert_data_tag_ok($data_tag_ok);
                        }
                    }
                }
                // END Create TAG OK

            }
            $response = $data_insert;
            $current = get_current_shift();
            if ($shift == 'undefined' || !$shift) {
                $response = [
                    'success'  => false,
                    'messages' => "Pilih Shift !!!",
                ];
            } elseif ($date == 'undefined') {
                $response = [
                    'success'  => false,
                    'messages' => "Pilih Tanggal Schedule !!!",
                ];
            } elseif (count(array_unique($array_period)) > 1) {
                $response = [
                    'success'  => false,
                    'messages' => "Terdapat 2 Period pada file !!!",
                ];
            } elseif (count(array_unique($array_patan)) > 1) {
                $response = [
                    'success'  => false,
                    'messages' => "File harus berisi hanya patan yang akan digunakan!!!",
                ];
            } else {
                $period = date('Ym');
                $insert = $this->M_welding_schedule->upload_schedule($data_insert, $shift, $date, $current);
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
        $this->auth('Master.Update.WeldingSchedule');
        $date      = trim(str_replace("-", "", $this->put('date')));
        $shift     = trim($this->put('shift'));
        $line_id       = $this->put('line_id');
        $id = $date . "-" . $shift . "-" . $line_id . "-" . $this->put('urut');

        $data_update = array(
            'lotsize' => $this->put('lotsize'),
            'uph'     => $this->put('uph'),
            'stroke'     => $this->put('stroke'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        // var_dump(array('id' => $id, 'urut' => $this->put('urut'), 'date' => $this->put('date')), $data_update);
        $update = $this->M_welding_schedule->update_data($data_update, null, array('id' => $id, 'date' => $this->put('date')));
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
        $this->auth('Master.Create.WeldingSchedule');
        $period      = trim(str_replace("-", "", $this->post('period')));
        $date       = $this->post('date');
        $line_id       = $this->post('line_id');
        $patan       = $this->post('patan');
        $shift     = trim($this->post('shift'));
        $id = $period . "-" . $shift . "-" . $line_id;
        $urut = $this->M_welding_schedule->get_urut_data_schedule($line_id, $patan, $date);
        $data_insert = array(
            'id'          => $id,
            'period'      => $period,
            'line_id'     => $line_id,
            'patan'       => $patan,
            'urut'        => (int)$urut + 1,
            'date'        => $date,
            'shift'       => $this->post('shift'),
            'part_number' => $this->post('part_number'),
            'tpt'     => $this->post('tpt'),
            'stroke'     => $this->post('stroke'),
            'uph'      => $this->post('uph'),
            'lotsize'      => $this->post('lotsize'),
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s")
        );
        $insert = $this->M_welding_schedule->insert($data_insert);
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
        $output =  $this->M_welding_schedule->get_item();
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function move_put()
    {
        $move = $this->M_welding_schedule->move($this->put());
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
            $data = $this->M_welding_schedule->get_data(null, null, $where);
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

    public function data_tag_ok_get()
    {
        // $this->auth('Master.View.WeldingSchedule');
        $parameter = json_decode($this->get('parameter_tag'));
        $limit = ($parameter->lotsize / $parameter->qty_kbn);
        if($parameter->part_number){
            $where = array(
                'welding_production_tag_ok.part_number'  => $parameter->part_number,
                'welding_production_tag_ok.date' =>  $parameter->date,
                'welding_production_tag_ok.shift' =>  $parameter->shift,
                // 'YEAR(welding_production_tag_ok.date)' =>  substr($parameter->date,0,4),
                // 'MONTH(welding_production_tag_ok.date)' =>  substr($parameter->date,5,2),
                'additional' => 'Y'
            );
        } else {
            $where = array(
                'date'  => $parameter->date,
                'shift' => $parameter->shift,
                'line_id' => substr($parameter->line_id, 0,16),
                'status' => $parameter->tipe_part,
                'additional' => 'N'
            );
        }
        
        $output = $this->M_welding_schedule->get_tag_ok($where,$limit);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function line_list_get()
    {
  
      $data_andon = $this->M_welding_schedule->get_line_list();
  
      $this->set_response($data_andon, REST_Controller::HTTP_OK);
    }

}
