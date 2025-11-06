<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);

class Inventory_achievement_old extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_achievement_header', 'inventory/M_achievement_old', 'inventory/M_achievement_machine', 'inventory/M_achievement_detail', 'master/M_line', 'master/M_patan', 'master/M_patan_schedule']);
    }
    public function display_get()
    {
        $current = get_current_shift_new();
        $schedule = $this->M_patan_schedule->get_data_row($current);
        $response = array(
            'status' => false,
            'messages' => 'PATAN SCHEDULE UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
        );
        if ($this->M_patan_schedule->count) {
            $where = array(
                'patan' => $schedule->patan,
                'period' => date('Ym', strtotime($current['date']))
            );
            $this->M_patan->get_data_row($where);
            if ($this->M_patan->count) {
                $this->M_achievement_old->get_data_row($current);
                if (!$this->M_achievement_old->count) {
                    $where = array(
                        "mps.date"    => $current['date'],
                        "mps.shift"   => $current['shift']
                    );
                    $patan = $this->M_achievement_old->get_data_patan($where);
                    if ($this->M_achievement_old->count) {
                        foreach ($patan as $key => $value) {
                            $patan[$key]->is_active   = '1';
                            $patan[$key]->user_create = 'display';
                            $patan[$key]->create_date = date("Y-m-d H:i:s");
                        }
                        $this->M_achievement_old->insert_batch($patan);
                    }
                }
                $where = array(
                    "date"    => $current['date'],
                    "shift"   => $current['shift'],
                );
                $output =  $this->M_achievement_old->get_schedule($where);
                $detail = $this->M_achievement_old->get_display_with_machine($current['date'],$current['shift'],$this->get('line'));
                if ($this->M_achievement_old->count) {
                    $output->detail = $detail;
                    $output->line_id = $this->get('line');
                    $output->gsph_plan = $output->detail[0]->gsph;
                    $output->downtime_plan = 10;
                    $output->idletime_plan = 0;
                    $output->cycle_time_plan = $output->detail[0]->cycletime;
                    $output->good_plan = 100;
                    $output->repair_plan = 0.5;
                    $output->reject_plan = 0.02;
                    $response = array(
                        'status' => true,
                        'data' => $output
                    );
                } else {
                    $response = array(
                        'status' => false,
                        'messages' => "PATAN {$output->patan}, LINE {$this->get('line')}, TANGGAL {$output->date} SHIFT {$output->shift} (DATA TIDAK TERSEDIA)"
                    );
                }
            } else {
                $response = array(
                    'status' => false,
                    'messages' => "PATAN {$schedule->patan} TIDAK TERSEDIA"
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function achievement_get()
    {
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );
        $schedule = $this->M_patan_schedule->get_data_row($current);
        $response = array(
            'status' => false,
            'messages' => 'PATAN SCHEDULE UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
        );
        if ($this->M_patan_schedule->count) {
            $where = array(
                'patan' => $schedule->patan,
                'period' => date('Ym', strtotime($current['date']))
            );
            $this->M_patan->get_data_row($where);
            if ($this->M_patan->count) {

                $patan = $this->M_achievement_old->get_display_with_machine($this->get('date'),$this->get('shift'));
                $output = [];

                $patan = $patan ? $patan : [];
                foreach ($patan as $value) {
                    $row = new \stdClass();
                    $row->patan = $value->patan;
                    $row->line_id = $value->line_id;
                    $row->gsph_plan = $value->gsph;
                    $row->downtime_plan = 10;
                    $row->idletime_plan = 0;
                    $row->cycle_time_plan = $value->cycletime;
                    $row->good_plan = 100;
                    $row->repair_plan = 0.5;
                    $row->reject_plan = 0.02;
                    $row->connection = false;
                    $row->detail = [];
                    $output[$value->line_id] = $row;
                    // var_dump($value->gsph);
                }
                foreach ($patan as $value) {
                    array_push($output[$value->line_id]->detail, $value);
                    $unset = ['patan', 'shift', 'date', 'line_id', 'create_date', 'user_create', 'update_date', 'user_update'];
                    foreach ($unset as $v) {
                        unset($value->$v);
                    }
                }
                $response = array(
                    'status' => true,
                    'data' => array_values($output)
                );
            } else {
                $response = array(
                    'status' => false,
                    'messages' => "PATAN {$schedule->patan} TIDAK TERSEDIA"
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function achievement_post()
    {
        $this->auth('Production.Create.AchievementStamping');
        if (count($this->post('job_number_actual'))) {
            $urut = 1;
            $part =  $this->M_patan->get_item();
            $part_list = [];
            foreach ($part as $key => $value) {
                $part_list[$value->job_number] = $value->part_number;
            }

            foreach ($this->post('job_number') as $key => $value) {
                if ($this->post('job_number')[$key] || $this->post('job_number_actual')[$key]) {
                    $where1 = array(
                        "date"    => $this->post('date'),
                        "shift"   => $this->post('shift'),
                        "line_id" => $this->post('line_id'),
                    );
                    //Data Display Line
                    $line1 = $this->M_achievement_old->get_data_row($where1);
                    $data_update = array(
                        'job_number_actual'  => $this->post('job_number_actual')[$key],
                        'part_number_actual' => isset($part_list[$this->post('job_number_actual')[$key]]) ? $part_list[$this->post('job_number_actual')[$key]] : '',
                        'tpt_actual'         => $this->post('tpt_actual')[$key],
                        'qty_actual'         => $this->post('qty_actual')[$key],
                        'status'             => $this->post('status')[$key],
                        'repair'             => $this->post('repair')[$key],
                        'reject'             => $this->post('reject')[$key],
                        'downtime'           => $this->post('downtime')[$key],
                        'idletime'           => $this->post('idletime')[$key],
                        'breaktime'          => $this->post('breaktime')[$key],
                        'gsph'               => $line1->gsph,
                        'cycletime'          => $line1->cycletime,
                        'keterangan'         => $this->post('keterangan')[$key],
                        'is_tandem'          => $this->post('is_tandem')[$key] ? "1" : "0",
                        'is_trial'           => $this->post('is_trial')[$key] ? "1" : "0",
                        'is_active'          => '1',
                        'patan'              => $this->post('patan'),
                        'user_update'        => $this->user_data->username,
                        'update_date'        => date("Y-m-d H:i:s")
                    );
                    $where = array(
                        "date"    => $this->post('date'),
                        "shift"   => $this->post('shift'),
                        "line_id" => $this->post('line_id'),
                        "urut"    => $urut++
                    );

                    //Data Display Line
                    $line = $this->M_achievement_old->get_data_row($where);
                    if ($this->M_achievement_old->count) {
                        $update = $this->M_achievement_old->update_data($data_update, null, $where);
                    } else {
                        $data_insert = array_merge($data_update, $where);
                        $update = $this->M_achievement_old->insert($data_insert);
                    }
                    //Data Display Machine
                    $list_machine = explode(",", $this->post('machine')[$key]);
                    $list_process = explode(",", $this->post('process')[$key]);

                    $where_delete_machine = array_merge($where, array(
                        "machine_position > "=>count($list_machine),
                    ));
                    $this->M_achievement_machine->delete($where_delete_machine);

                    foreach ($list_machine as $km => $vm) {
                        if ($vm != "") {
                            $unlink = ['qty_actual', 'tpt_actual', 'status', 'repair', 'reject', 'downtime', 'idletime', 'breaktime', 'keterangan', 'is_tandem', 'is_trial'];
                            foreach ($unlink as $value) {
                                unset($data_update[$value]);
                            }
                            $line1 = $this->M_achievement_old->get_data_row($where1);
                            $data_machine = array_merge($data_update, array(
                                'patan'       => $line1->patan,
                                'job_number'  => $this->post('job_number')[$key],
                                'part_number' => $this->post('part_number')[$key],
                                'lotsize'     => $this->post('lotsize')[$key],
                                'machine'     => $vm,
                                'process'     => isset($list_process[$km]) ? $list_process[$km] : "",
                            ));
                            $where_machine = array_merge($where, array(
                                'machine_position'           => $km + 1,
                            ));
                            $this->M_achievement_machine->get_data_row($where_machine);
                            if ($this->M_achievement_machine->count) {
                                unset($data_machine["is_active"]);
                                $this->M_achievement_machine->update_data($data_machine, null, $where_machine);
                            } else {
                                $data_insert = array_merge($data_machine, $where_machine);
                                unset($data_insert["is_active"]);
                                $data_insert['is_finish'] = '0';
                                $data_insert['qty_actual'] = '0';
                                $this->M_achievement_machine->insert($data_insert);
                            }
                        }
                    }
                    if ($update) {
                        $response = [
                            'success'  => true,
                            'messages' => "Data has been saved",
                        ];
                    } else {
                        $response['success'] = false;
                        $response['messages'] = "Failed to save data";
                    }
                }
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data Planning tidak lengkap";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function machine_get()
    {
        $data = array(
            'status' => false,
            'data' => [],
            "messages" => ""
        );
        if ((int)$this->get('process') > 0) {
            $where = get_current_shift();
            $where['machine'] = $this->get('machine');

            $dt = $this->M_achievement_machine->get_display($where, $this->get('process') - 1);

            if ($this->M_achievement_machine->count) {

                $shift = get_current_shift();
                $where = array(
                    $shift['date'],
                    $shift['shift'],
                    $this->get('machine'),
                    $this->get('process') - 1,
                    'start'
                );
                $dt = $this->M_achievement_machine->update_dandori($where);
                unset($dt->date);
                unset($dt->shift);
                unset($dt->line_id);
                unset($dt->patan);
                unset($dt->machine);
                unset($dt->process);
                unset($dt->part_number);
                unset($dt->job_number_actual);
                unset($dt->part_number_actual);
                $data['data'] = $dt;
            }
            $data['status'] = $this->M_achievement_machine->count ? true : false;
        }
        $this->set_response($data, REST_Controller::HTTP_OK);
    }
    public function machine_data_post()
    {
        $shift = get_current_shift();
        $where = array(
            'date'    => $shift['date'],
            'shift'   => $shift['shift'],
            'machine' => $this->post('machine'),
        );
        $data = $this->M_achievement_machine->get_data(null, null, $where);
        if ($this->M_achievement_machine->count) {
            $response['success'] = true;
            $response['data'] = $data;
        } else {
            $response['success'] = false;
            $response['messages'] = "No Data";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function machine_post()
    {
        if ((int)$this->post('process') > 0) {
            $shift = get_current_shift();
            $where = array(
                $shift['date'],
                $shift['shift'],
                $this->post('machine'),
                $this->post('process') - 1,
                $this->post('qty')
            );
            $update = $this->M_achievement_machine->update_qty($where);
            if ($update) {
                $response['success'] = true;
                $response['messages'] = "Data updated successfully";
            } else {
                $response['success'] = false;
                $response['messages'] = "Failed to save data";
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data not valid";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function dandori_post()
    {
        if ($this->post('machine') != "") {
            $shift = get_current_shift();
            $where = array(
                $shift['date'],
                $shift['shift'],
                $this->post('machine'),
                0,
                $this->post('status'),
                ''
            );
            $data = $this->M_achievement_machine->update_machine_achievement($where);
            if ($this->M_achievement_machine->count) {
                $response['success'] = true;
                $response['data'] = $this->post('status') == 'dandori_start' ? "" : $data;
            } else {
                $response['success'] = false;
                $response['messages'] = "NO DATA";
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data not valid";
        }
        $response['t'] = $this->post('status');
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function gangguan_post()
    {
        if ($this->post('machine') != "") {
            $shift = get_current_shift();
            $where = array(
                $shift['date'],
                $shift['shift'],
                $this->post('machine'),
                0,
                $this->post('status'),
                $this->post('type'),
            );
            $data = $this->M_achievement_machine->update_machine_achievement($where);
            if ($this->M_achievement_machine->count) {
                $response['success'] = true;
                $response['data'] = $this->post('status') == 'dandori_start' ? "" : $data;
            } else {
                $response['success'] = false;
                $response['messages'] = "NO DATA";
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data not valid";
        }
        $response['t'] = $this->post('status');
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function on_start_post()
    {
        if ($this->post('machine') != "") {
            $shift = get_current_shift();
            $where = array(
                $shift['date'],
                $shift['shift'],
                $this->post('machine'),
                0,
                'on_start',
                '',
            );
            $data = $this->M_achievement_machine->update_machine_achievement($where);
            if ($this->M_achievement_machine->count) {
                $response['success'] = true;
                $response['data'] = $data;
            } else {
                $response['success'] = false;
                $response['messages'] = "NO DATA";
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data not valid";
        }
        $response['t'] = "on_start";
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function counter_post()
    {
        if ($this->post('machine') != "") {
            $shift = get_current_shift();
            $where = array(
                $shift['date'],
                $shift['shift'],
                $this->post('machine'),
                $this->post('qty'),
                'update_qty',
                ''
            );
            $this->M_achievement_machine->update_machine_achievement($where);
            if ($this->M_achievement_machine->count) {
                $response['success'] = true;
            } else {
                $response['success'] = false;
                $response['messages'] = "NO DATA";
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data not valid";
        }
        $response['t'] = "update_qty";
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function report_post()
    {
        $data = $this->security->xss_clean($_POST);
        $where = array(
            'da.'.'date >= ' => $data['start'],
            'da.'.'date <= ' => $data['end'],
        );
        $this->M_achievement_old->select = "*, IF(is_tandem='1','Tandem','-') as is_tandem_text, , IF(is_trial='1','Trial','-') as is_trial_text";
        $response = $this->M_achievement_old->get_item(null, null, $where);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }
    public function report_get()
    {  
        $output = [];
        if ($this->get('start')) {
            $where = array(
                'da.'.'date >= ' => $this->get('start'),
                'da.'.'date <= ' => $this->get('end'),
            );
            $this->M_achievement_old->select = "*, IF(is_tandem='1','Tandem','-') as is_tandem_text, , IF(is_trial='1','Trial','-') as is_trial_text";
            $data = $this->M_achievement_old->get_item(null, null, $where);
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $config = [
                    'data' => $data,
                    'filename'     => "Acievement Press",
                    'sheet_tilte'  => "Acievement",
                    'table_header' => [
                        'data' => [
                            'date'               => 'Date',
                            'shift'              => 'Shift',
                            'patan'              => 'Patan',
                            'line_id'            => 'Line',
                            'status_plan'        => 'Status Plan',
                            'urut'               => 'Urut',
                            'is_tandem_text'     => 'Tandem',
                            'is_trial_text'      => 'Trial',
                            'job_number'         => 'Job Number Plan',
                            'part_number'        => 'Part Number Plan',
                            'job_number_actual'  => 'Job Number Actual',
                            'part_number_actual' => 'Part Number Actual',
                            'tpt'                => 'TPT Plan',
                            'tpt_actual'         => 'TPT Actual',
                            'tpt_machine'        => 'TPT Actual Machine',
                            'lotsize'            => 'Qty Finish Plan',
                            'qty_actual'         => 'Qty Finish Actual',
                            'qty_actual_machine' => 'Qty Finish Machine',
                            'status'             => 'Status',
                            'repair'             => 'Repair',
                            'reject'             => 'Reject',
                            'downtime'           => 'Down Time',
                            'idle_time'          => 'Idle Time',
                            'breaktime'          => 'Break Time',
                            'keterangan'         => 'Keterangan',

                        ],
                        'ignore' => [],
                        'is_not_numeric' => ['shift', 'urut', 'is_tandem', 'tpt', 'status_plan', 'tpt_actual', 'tpt_machine', 'lotsize', 'qty_actual', 'qty_actual_machine', 'status', 'repair', 'reject', 'downtime', 'idle_time', 'breaktime']
                    ],
                    'header_tilte' => "Acievement Press",
                    'column_width' => [4, 17, 7, 7, 7, 7, 10, 10, 10, 20, 20, 20, 20, 10, 10, 17, 17, 10, 10, 10, 12, 12, 12, 50],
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
    public function summary_post()
    {
        $data = $this->security->xss_clean($_POST);
        $response = $this->M_achievement_old->get_summary($data['start'], $data['end']);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }
    public function summary_get()
    {
        $output = [];
        if ($this->get('start')) {
            $data = $this->M_achievement_old->get_summary($this->get('start'), $this->get('end'));
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $config = [
                    'data' => $data,
                    'filename'     => "Summary Acievement Press",
                    'sheet_tilte'  => "Acievement",
                    'table_header' => [
                        'data' => [
                            'date'             => 'Date',
                            'shift'            => 'Shift',
                            'patan'            => 'Patan',
                            'line_id'          => 'Line',
                            'status_plan'      => 'Status Plan',
                            'gsph_plan'        => 'GSPH Plan',
                            'gsph_actual'      => 'GSPH Actual',
                            'downtime_plan'    => 'Downtime Plan',
                            'downtime_actual'  => 'Downtime Actual',
                            'ideltime_plan'    => 'Idle Time Plan',
                            'ideltime_actual'  => 'Idle Time Actual',
                            'cycletime_plan'   => 'Cycle Time Plan',
                            'cycletime_actual' => 'Cycle Time Actual',
                            'qty_plan'         => 'Qty Plan',
                            'qty_actual'       => 'Qty Actual',
                            'good_plan'        => 'Good Plan',
                            'good_actual'      => 'Good Actual',
                            'repair_plan'      => 'Repair Plan',
                            'repair_actual'    => 'Repair Actual',
                            'reject_plan'      => 'Reject Plan',
                            'reject_actual'    => 'Reject Actual',
                        ],
                        'ignore' => [],
                        'is_not_numeric' => [
                            'date', 'shift', 'patan', 'line_id', 'status_plan', 'gsph_plan', 'gsph_actual', 'downtime_plan', 'downtime_actual', 'ideltime_plan', 'ideltime_actual', 'cycletime_plan', 'cycletime_actual', 'qty_plan', 'qty_actual', 'good_plan', 'good_actual', 'repair_plan', 'repair_actual', 'reject_plan', 'reject_actual '
                        ]
                    ],
                    'header_tilte' => "Summary Acievement Press",
                    'column_width' => [4, 17, 7, 7, 7, 7, 10, 10, 10, 20, 20, 20, 20, 10, 10, 17, 17, 10, 10, 10, 12, 12, 12, 50],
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
    public function report_machine_post()
    {
        $data = $this->security->xss_clean($_POST);
        $shift = get_current_shift();
        
        $data['start'] = isset($data['start'])?$data['start']:$shift['date'];
        $data['end']   = isset($data['end'])?$data['end']:$shift['date'];
        $data['shift'] = isset($data['shift'])?$data['shift']:$shift['shift'];

        $response = $this->M_achievement_machine->summary($data['start'], $data['end'], isset($data['shift'])?$data['shift']:null, $this->post('machine'));
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }
    public function report_machine_get()
    {
        $output = [];
        if ($this->get('start')) {
            $data = $this->M_achievement_machine->summary($this->get('start'), $this->get('end'));
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $config = [
                    'data' => $data,
                    'filename'     => "Acievement Machine Press",
                    'sheet_tilte'  => "Acievement",
                    'table_header' => [
                        'data' => [
                            "date"              => 'Date',
                            "shift"             => 'Shift',
                            "patan"             => 'Patan',
                            "line_id"           => 'Line',
                            "machine"           => 'Machine',
                            "job_number_actual" => 'Job Number Actual',
                            "process"           => 'Process',
                            "lotsize"           => 'Qty Plan',
                            "qty_actual"        => 'Qty Actual',
                            "dandori"           => 'Dandori',
                            "tpt"               => 'TPT',
                            "g_sarana"          => 'Gangguan Sarana',
                            "g_bahan"           => 'Gangguan Bahan',
                            "g_dies"            => 'Gangguan Dies',
                            "g_machine"         => 'Gangguan Machine',
                        ],
                        'ignore' => [],
                        'is_not_numeric' => [
                            'date', 'shift', 'patan', 'line_id', 'lotsize', 'qty_actual', 'dandori', 'tpt', 'g_sarana', 'g_bahan', 'g_dies', 'g_machine'
                        ]
                    ],
                    'header_tilte' => "Summary Acievement Press",
                    'column_width' => [4, 14, 7, 7, 7, 10, 20, 10, 10, 10, 10, 10, 17, 17, 17, 17],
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

    public function note_get()
    {
        $this->auth('Production.View.AchievementStamping');
        $output = $this->M_achievement_old->get_note();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
