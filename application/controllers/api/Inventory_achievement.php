<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);
ini_set('memory_limit', '-1');

class Inventory_achievement extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_achievement_header', 'inventory/M_achievement', 'M_sap', 'inventory/M_achievement_machine', 'inventory/M_kanban', 'inventory/M_print_kanban', 'inventory/M_achievement_detail', 'master/M_line', 'master/M_patan', 'master/M_patan_schedule']);
    }
    public function display_get()
    {
        // ambil shift sekarang
        $current = get_current_shift();
        // $current = array(
        //     'date'  => '2024-11-08',
        //     'shift' => '1',
        // );

        // Cek schedule skrg
        $check_schedule = $this->M_achievement->cek_schedule($current);

        // jika tidak ada tampilkan response
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            $achievement = $this->M_achievement->get_display_with_machine($current['date'], $current['shift']);

            // jika data achievement nya belum ada maka
            if (!$achievement) {
                $where = array(
                    "date"    => $current['date'],
                    "shift"   => $current['shift'],
                );

                // Cek data schedule ada atau tidak jika
                $check_schedule = $this->M_achievement->cek_schedule($where);
                $schedule_data = $this->M_achievement->get_data_schedule($where);

                // jika data schedule tidak ada ambil dari database patan
                if (!$check_schedule) {
                    // ambil data patan berdasrkan where
                    $where = array(
                        "mps.date"    => $current['date'],
                        "mps.shift"   => $current['shift']
                    );
                    $patan = $this->M_achievement->get_data_patan($where);
                    if ($this->M_achievement->count) {
                        foreach ($patan as $key => $value) {
                            $patan[$key]->is_active   = '1';
                            $patan[$key]->user_create = 'Patan';
                            $patan[$key]->create_date = date("Y-m-d H:i:s");
                            $patan[$key]->user_open = 'Close';
                            $patan[$key]->is_done = '0';
                        }
                        $this->M_achievement->insert_batch($patan);
                    }
                } else {
                    $processed_lines = [];

                    foreach ($schedule_data as $key => $value) {
                        $schedule_data[$key]->is_active   = '1';
                        $schedule_data[$key]->user_create = 'Schedule';
                        $schedule_data[$key]->create_date = date("Y-m-d H:i:s");
                        $schedule_data[$key]->user_open = 'Close';
                        $schedule_data[$key]->is_done = '0';
                        $schedule_data[$key]->original_line = $value->line_id;

                        if (!in_array($value->line_id, $processed_lines)) {
                            $data_mesin = [
                                'date'          => $value->date,
                                'shift'         => $value->shift,
                                'line_id'       => $value->line_id,
                                'jumlah_mesin'  => $value->jumlah_mesin,
                                'created_date'  => date("Y-m-d H:i:s"),
                                'user_created'  => 'Schedule'
                            ];

                            $this->M_achievement->insert_data_mesin($data_mesin);
                            $processed_lines[] = $value->line_id;
                        }
                    }
                    // Menghapus field 'jumlah_mesin' dari setiap item untuk batch insert
                    foreach ($schedule_data as &$item) {
                        unset($item->jumlah_mesin); // Hapus field 'jumlah_mesin'
                    }
                    unset($item); // Lepaskan referensi

                    $this->M_achievement->insert_batch($schedule_data);
                    $this->M_patan->refresh_all_client();
                }
            }
            $where = array(
                "date"    => $current['date'],
                "shift"   => $current['shift'],
            );
            $output = new stdClass();
            $detail = $this->M_achievement->get_display_with_machine($current['date'], $current['shift'], $this->get('line'));
            $lenght_lh = $this->M_achievement->get_length_part_lh($current['date'], $current['shift'], $this->get('line'));
            if ($this->M_achievement->count) {
                $attendance = $this->M_achievement->get_data_attendance($current['date'], $current['shift'], $this->get('line'));
                $output->detail = $detail;
                $output->attendance = $attendance;
                $output->line_id = $this->get('line');
                $output->length = $lenght_lh;
                $output->patan =  $check_schedule->patan;
                $output->shift =  $detail[0]->shift;
                $output->jumlah_mesin = $detail[0]->jumlah_mesin;
                $response = array(
                    'status' => true,
                    'data' => $output
                );
            } else {
                $date = date("d-m-Y", strtotime($current['date']));
                $response = array(
                    'status' => false,
                    'messages' => "LINE {$this->get('line')}, TANGGAL {$date} SHIFT {$current['shift']} (LINE OFF)"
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
        $check_schedule = $this->M_achievement->cek_schedule($current);
        $output = [];
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' SHIFT ' . $current['shift'] . ' BELUM TERSEDIA.'
            );
        } else {
            $where = array(
                "date"    => $current['date'],
                "shift"   => $current['shift'],
            );
            $this->M_patan->get_data_row($where);

            $patan = $this->M_achievement->get_display_with_machine($this->get('date'), $this->get('shift'), $this->get('line'));
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $row = new \stdClass();
                $row->patan = $value->patan;
                $row->line_id = $value->line_id;
                $row->shift =  $value->shift;
                $row->jumlah_mesin =  $value->jumlah_mesin;
                $row->detail = [];
                $row->attendance = [];
                $output[$value->line_id] = $row;
            }
            foreach ($patan as $value) {
                array_push($output[$value->line_id]->detail, $value);
                $unset = ['shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
                foreach ($unset as $v) {
                    unset($value->$v);
                }
            }
            $attendance = $this->M_achievement->get_data_attendance($this->get('date'), $this->get('shift'), $this->get('line'));
            foreach ($attendance as $value_att) {
                array_push($output[$value_att->line_id]->attendance, $value_att);
            }
            $response = array(
                'status' => true,
                'data' => array_values($output)
            );
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function achievement_post()
    {
        $this->auth('Production.Create.AchievementStamping');
        if (count($this->post('part_rh'))) {
            $urut = 1;
            $new = 1;
            $part =  $this->M_patan->get_item();
            $part_list = [];
            foreach ($part as $key => $value) {
                $part_list[$value->job_number] = $value->part_number;
            }
            // eliminasi array yang kosong
            $filteredArray = array_filter($this->post('part_rh'));

            $resultArray = array_values($filteredArray);
            if ($resultArray) {
                foreach ($resultArray as $key => $value) {
                    if ($this->post('part_rh')[$key] || $this->post('part_lh')[$key]) {
                        $date = $this->post('date');
                        $shift = $this->post('shift');
                        $line_id = $this->post('line_id');
                        $where = array(
                            "date"    => $date,
                            "shift"   => $shift,
                        );
                        $schedule = $this->M_achievement->cek_schedule($where);
                        $period  = date('Ym', strtotime($date));
                        $patan  = $schedule->patan;
                        $id = $period . "-" . $patan . "-" . $this->post('shift') . "-" . $line_id;

                        $combination = $this->post('combination')[$key];
                        if ($combination == "4 - 0") {
                            $value_combination = 4;
                        } elseif ($combination == "3 - 0") {
                            $value_combination = 3;
                        } elseif ($combination == "2 - 0") {
                            $value_combination = 2;
                        } elseif ($combination == "1 - 0") {
                            $value_combination = 1;
                        } elseif ($combination == "5 - 0") {
                            $value_combination = 5;
                        } elseif ($combination == "0 - 1") {
                            $value_combination = 1;
                        } else {
                            $value_combination = 1;
                        }

                        //Data Display Line
                        $keterangan = $this->post('part_rh')[$key] . " " . $this->post('keterangan_all')[$key];
                        $user_create = $this->M_achievement->get_user_create($date, $shift, $line_id,  $new);
                        $create_date = $this->M_achievement->get_create_date($date, $shift, $line_id,  $new);
                        if (!$create_date) {
                            $line_nama = $line_id;
                            $urut_last = $this->M_achievement->get_last_urut($line_nama, $date, $shift);
                            $urut_new = $urut_last + 1;
                        }
                        $data_update = array(
                            'job_number_actual'     => $this->post('part_rh')[$key],
                            'time_shift'            => $shift == '1' ? $date . ' ' . '07:15:00' : $date . ' ' . '20:00:00',
                            'tpt_actual'            => $this->post('tpt_actual')[$key],
                            'finish_actual'         => $this->post('finish_actual')[$key],
                            'status'                => $this->post('status')[$key],
                            'part_rh'               => $this->post('part_rh')[$key],
                            'part_lh'               => $this->post('part_lh')[$key],
                            'combination'           => $this->post('combination')[$key],
                            'original_line'        => $this->post('original_line')[$key],
                            'additional'            => $this->post('additional')[$key] == 'Add' ? '1' : ($this->post('additional')[$key] == 'LJ' ? '2' : ($this->post('additional')[$key] == 'TP' ? '3' : $this->post('additional')[$key])),
                            'value_combination'     => $value_combination,
                            'plan_process'          => $this->post('plan_process')[$key] == '0' ? $this->post('act_process')[$key] : $this->post('plan_process')[$key],
                            'total_process'         => $this->post('act_process')[$key] . '/' . $this->post('plan_process')[$key],
                            'act_process'           => $this->post('act_process')[$key],
                            'dandori_plan'           => $this->post('dandori_plan')[$key],
                            'status_plan'           => $this->post('status_plan')[$key],
                            // 'tpt'                   => $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 2' || $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 1' ? $this->post('tpt_actual')[$key] : $this->post('tpt')[$key],
                            // 'stroke_plan'           => $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 2' || $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 1' ? $this->post('stroke_act')[$key] : $this->post('stroke_plan')[$key],
                            // 'lot_rh'                => $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 2' || $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 1' ? $this->post('act_rh')[$key] : $this->post('lot_rh')[$key],
                            // 'lot_lh'                => $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 2' || $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 1' ? $this->post('act_lh')[$key] : $this->post('lot_lh')[$key],
                            'tpt'                   => $this->post('is_tandem')[$key] ? '0' : ($this->post('tpt')[$key] == '0' && !$this->post('is_tandem')[$key]  ? $this->post('tpt_actual')[$key] : $this->post('tpt')[$key]),
                            'stroke_plan'           => $this->post('stroke_plan')[$key],
                            'lot_rh'                => $this->post('lot_rh')[$key],
                            'lot_lh'                => $this->post('lot_lh')[$key],
                            'stroke_act'            => $this->post('stroke_act')[$key],
                            'act_rh'                => $this->post('act_rh')[$key],
                            'act_lh'                => $this->post('act_lh')[$key],
                            'sap_rh'                => $this->post('sap_rh')[$key],
                            'sap_lh'                => $this->post('sap_lh')[$key],
                            'repair_rh'             => $this->post('repair_rh')[$key],
                            'repair_lh'             => $this->post('repair_lh')[$key],
                            'ket_repair_rh'         => $this->post('ket_repair_rh')[$key],
                            'ket_repair_lh'         => $this->post('ket_repair_lh')[$key],
                            'reject_rh'             => $this->post('reject_rh')[$key],
                            'reject_lh'             => $this->post('reject_lh')[$key],
                            'ket_reject_rh'         => $this->post('ket_reject_rh')[$key],
                            'ket_reject_lh'         => $this->post('ket_reject_lh')[$key],
                            'dandori'               => $this->post('dandori')[$key],
                            'dt_machines'           => $this->post('dt_machines')[$key],
                            'dt_dies'               => $this->post('dt_dies')[$key],
                            'dt_other'              => $this->post('dt_other')[$key],
                            'dt_material'           => $this->post('dt_material')[$key],
                            'dt_total'              => $this->post('total_dt')[$key],
                            'ket_idletime'          => $this->post('ket_idletime')[$key],
                            'ket_dt_machines'       => $this->post('ket_dt_machines')[$key],
                            'ket_dt_dies'           => $this->post('ket_dt_dies')[$key],
                            'ket_dt_other'          => $this->post('ket_dt_other')[$key],
                            'ket_dt_material'       => $this->post('ket_dt_material')[$key],
                            'urut_plan'             => !$create_date ? $urut_new : $this->post('urut_plan')[$key],
                            'idletime'              => $this->post('idletime')[$key],
                            'gsph_plan'             => $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 2' || $this->post('additional')[$key] && $this->post('keterangan_all')[$key] !== 'Lanjutan Shift 1' ? $this->post('gsph')[$key] : $this->post('gsph_plan')[$key],
                            'keterangan'            => $this->post('keterangan')[$key],
                            'keterangan_all'        => $this->post('keterangan_all')[$key],
                            'information'           => $this->post('keterangan_all')[$key] ? $keterangan : "",
                            'keterangan_sap'        => $this->post('keterangan_sap')[$key],
                            'status_delivery'       => $this->post('status_delivery')[$key],
                            'act_palet'             => $this->post('act_palet')[$key],
                            'tipe_palet'            => $this->post('tipe_palet')[$key],
                            'is_tandem'             => $this->post('is_tandem')[$key] ? "1" : "0",
                            'is_trial'              => $this->post('is_trial')[$key] ? "1" : "0",
                            'is_done'               => $this->post('is_done') == 'true' ? '1' : '0',
                            'hadir'                 => $this->post('hadir')[0],
                            'izin'                  => $this->post('izin')[0],
                            'sakit'                 => $this->post('sakit')[0],
                            'ganti_hari'            => $this->post('ganti_hari')[0],
                            'is_active'             => '1',
                            'patan'                 => $schedule->patan,
                            'user_create'           => !$user_create ? $this->user_data->username : $user_create,
                            'create_date'           => !$create_date ? date("Y-m-d H:i:s") : $create_date,
                            'user_update'           => $this->user_data->username,
                            'update_date'           => date("Y-m-d H:i:s")
                        );

                        $where = array(
                            "date"    => $date,
                            "shift"   => $shift,
                            "line_id" => $line_id,
                            "urut"    => $new++,
                        );
                        $data_insert = array_merge($data_update, $where);

                        $current = get_current_shift();
                        $update = '';
                        if ($current['date'] == $date) {
                            if($this->post('act_process')[$key] > 0 && ($this->post('machine')[$key] == '' || $this->post('process')[$key] == '')){
                                $update = false;
                                $message = "Failed to save data, LED Running Text belum diisi !";
                            } else if (
                                $this->post('act_rh')[$key] > 0 &&
                                ($this->post('tipe_palet')[$key] == '' || $this->post('act_palet')[$key] == "0")
                            ) {
                                $update = false;
                                $message = "Failed to save data, Tipe / Jumlah Palet Belum diisi !";
                            } 
                            else if(($this->post('machine')[$key] != '' && $this->post('process')[$key] == '') || ($this->post('machine')[$key] == '' && $this->post('process')[$key] != '')){
                                $update = false;
                                if ($this->post('process')[$key] == '') {
                                    $message = "Failed to save data, Process " .$this->post('part_rh')[$key]. " Belum diisi !";
                                } else {
                                    $message = "Failed to save data, Machine ".$this->post('part_rh')[$key]." Belum diisi !";

                                }
                            } 
                            else {
                                $checks = [
                                    'machines'  => 'Keterangan DT Machine Belum diisi !',
                                    'dies'      => 'Keterangan DT Dies Belum diisi !',
                                    'other'     => 'Keterangan DT Other Belum diisi !',
                                    'material'  => 'Keterangan DT Material Belum diisi !',
                                ];

                                foreach ($checks as $type => $errorMsg) {
                                    if ($this->post("ket_dt_$type")[$key] == '' && $this->post("dt_$type")[$key] > 0) {
                                        $update = false;
                                        $message = "Failed to save data, $errorMsg";
    
                                        break;
                                    }
                                }

                                $checks_qc = [
                                    'ket_repair_rh'  => 'Keterangan Repair RH Belum diisi !',
                                    'ket_repair_lh'  => 'Keterangan Repair LH Belum diisi !',
                                    'ket_reject_rh'  => 'Keterangan Reject RH Belum diisi !',
                                    'ket_reject_lh'  => 'Keterangan Reject LH Belum diisi !',
                                ];

                                foreach ($checks_qc as $type => $errorMsg) {
                                    if ($this->post("$type")[$key] == '' && $this->post(str_replace('ket_', '', $type))[$key] > 0) {
                                        $update = false;
                                        $message = "Failed to save data, $errorMsg";
    
                                        break;
                                    }
                                }
                                
                                if ($update !== false) {
                                    
                                    if (
                                        !empty($this->post('part_rh')[$key]) &&
                                        !empty($this->post('lot_rh')[$key]) &&
                                        (
                                            (empty($this->post('part_lh')[$key]) && $this->post('lot_lh')[$key] == 0) ||
                                            (!empty($this->post('part_lh')[$key]) && $this->post('lot_lh')[$key] > 0)
                                        )
                                    ) {
                                        
                                        if ($urut == 0) {
                                            $update = $this->M_achievement->update_data_new($data_insert);
                                        } else {
                                             
                                            if (!$create_date) {
                                                $data_id = [
                                                    'id'            => $id . '-' . $urut_new,
                                                    'original_line' => $this->post('original_line')[$key] ?: $this->post('line_id'),
                                                ];
                                                $data_insert = array_merge($data_insert, $data_id);
                                            }
                                            $update = $this->M_achievement->update_data_achivement($data_insert);
                                            
                                        }
                                    } 
                                    else {
                                        $update = false;
                                        $message = "Failed to save data, LotSize Plan Belum diisi !";                                        
                                        
                                    }
                                    
                                }
                                
                            }
                        } else {
                            
                            if ($urut == '0') {
                                $update = $this->M_achievement->update_data_new($data_insert);
                    
                            } else {
                                $update = $this->M_achievement->update_data_achivement($data_insert);
                   
                            }
                        }
                        // var_dump($data_insert);
                        //Data Display Machine
                        
                        $list_machine = explode(",", $this->post('machine')[$key]);
                        $list_process = explode(",", $this->post('process')[$key]);

                        // $where_delete_machine = array_merge($where, array(
                        //     "machine_position > " => count($list_machine),
                        // ));
                        // $this->M_achievement_machine->delete($where_delete_machine);

                        foreach ($list_machine as $km => $vm) {
                            if ($vm != "") {
                                $unlink = [
                                    'original_line',
                                    'act_palet',
                                    'tipe_palet',
                                    'finish_actual',
                                    'sap_rh',
                                    'sap_lh',
                                    'time_shift',
                                    'dandori_plan',
                                    'ket_dt_material',
                                    'dt_material',
                                    'hadir',
                                    'izin',
                                    'sakit',
                                    'ganti_hari',
                                    'qty_actual',
                                    'information',
                                    'tpt_actual',
                                    'status',
                                    'repair',
                                    'reject',
                                    'downtime',
                                    'idletime',
                                    'breaktime',
                                    'plan_process',
                                    'act_process',
                                    'total_process',
                                    'keterangan',
                                    'is_tandem',
                                    'is_done',
                                    'is_trial',
                                    'is_done',
                                    'part_rh',
                                    'part_lh',
                                    'combination',
                                    'value_combination',
                                    'lot_rh',
                                    'lot_lh',
                                    'additional',
                                    'stroke_plan',
                                    'stroke_act',
                                    'status_plan',
                                    'repair_rh',
                                    'repair_lh',
                                    'tpt',
                                    'ket_repair_rh',
                                    'ket_repair_lh',
                                    'act_rh',
                                    'act_lh',
                                    'reject_rh',
                                    'reject_lh',
                                    'ket_reject_rh',
                                    'ket_reject_lh',
                                    'dt_machines',
                                    'dt_dies',
                                    'dt_other',
                                    'dt_total',
                                    'ket_idletime',
                                    'ket_dt_machines',
                                    'ket_dt_dies',
                                    'ket_dt_other',
                                    'dandori',
                                    'keterangan_all',
                                    'urut_plan',
                                    "keterangan_sap",
                                    "gsph_plan",
                                    "status_delivery"
                                ];
                                foreach ($unlink as $value) {
                                    unset($data_update[$value]);
                                }
                                $data_machine = array_merge($data_update, array(
                                    // 'patan'       => $line->patan,
                                    'part_number'  => $this->post('part_rh')[$key],
                                    'job_number'  => $this->post('part_rh')[$key],
                                    'lotsize'     => $this->post('lot_rh')[$key],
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
                        if ($update === false) {
                            $response['success'] = false;
                            $response['messages'] = $message? $message : '';
                            
                            break; // Exit the loop if false value is encountered
                        }
                    }

                    if ($update) {
                        if ($this->post('act_rh')[$key] && !$this->post('act_process')[$key]) {
                            $info = $this->post('part_rh')[$key] . ' Total Actual Process Belum diisi !';
                        } else if ($this->post('part_lh')[$key] && $this->post('act_lh')[$key] && !$this->post('act_process')[$key]) {
                            $info = $this->post('part_rh')[$key] . ' Total Actual Process Belum diisi !';
                        } else if ($this->post('act_rh')[$key] && $this->post('part_lh')[$key] && !$this->post('act_lh')[$key] && $this->post('repair_lh')[$key] == 0 && $this->post('reject_lh')[$key] == 0) {
                            $info = $this->post('part_lh')[$key] . ' ACT PCS LH BELUM DIISI !';
                        } else if (!$this->post('act_rh')[$key] && $this->post('act_lh')[$key] && $this->post('repair_rh')[$key] == 0 && $this->post('reject_rh')[$key] == 0) {
                            $info = $this->post('part_rh')[$key] . ' ACT PCS RH BELUM DIISI !';
                        } else if ($this->post('status')[$key] && $this->post('status')[$key] !== $this->post('status_plan')[$key]) {
                            $info = $this->post('part_rh')[$key] . ' Status item PLAN dan ACTUAL tidak sama !';
                        }
                        $response = [
                            'success'  => true,
                            'messages' => "Data has been saved",
                            'additional_info' => isset($info) ? $info : ''
                        ];
                    } else {
                        $response['success'] = false;
                        $response['messages'] = "Failed to save data";
                    }
                }
                $standards = $this->post('standard');
                $presents = $this->post('present');
                $sicks = $this->post('sick');
                $leaves = $this->post('leave');

                if (!empty($standards) || !empty($presents) || !empty($sicks) || !empty($leaves)) {
                    foreach ($this->post('standard') as $key => $value) {
                        $id_roles = $this->M_achievement->check_id($key);
                        $data_attendance = array(
                            'id_role_stamping'  => $id_roles,
                            'standard'          => $this->post('standard') ? $this->post('standard')[$key] : 0,
                            'present'           => $this->post('present') ? $this->post('present')[$key] : 0,
                            'sick'              => isset($sicks[$key]) ? $sicks[$key] : 0,
                            'leave'             => isset($leaves[$key]) ? $leaves[$key] : 0,
                            'user_created'      => $this->user_data->username,
                            'created_at'        => date("Y-m-d H:i:s"),
                        );

                        $data_attendance = array_merge($where, $data_attendance);
                        unset($data_attendance['urut']);

                        $this->M_achievement->store_data_attendance($data_attendance);
                    }
                }
                if ($this->post('jumlah_mesin')[0]) {
                    $where = array(
                        "date"    => $date,
                        "shift"   => $shift,
                        "line_id" => $line_id,
                    );
                    $current_data = $this->M_achievement->get_data_by_where($where);
                    if ($current_data) {
                        $current_jumlah_mesin = $current_data['jumlah_mesin'];

                        if ($this->post('jumlah_mesin')[0] != $current_jumlah_mesin) {
                            $data_update = [
                                'jumlah_mesin'  => $this->post('jumlah_mesin')[0],
                                'updated_date'  => date("Y-m-d H:i:s"),
                                'user_updated'  => $this->user_data->username,
                            ];

                            $this->M_achievement->update_data_jumlah_mesin($data_update, $where);
                        }
                    }
                }
            } else {
                $response['success'] = false;
                $response['messages'] = "Data yang anda masukkan kosong";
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
                // $response['data'] = $this->post('status') == 'dandori_start' ? "" : $data;
                $response['data'] = $data;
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
            'da.' . 'date >= ' => $data['start'],
            'da.' . 'date <= ' => $data['end'],
            // 'keterangan NOT IN' => ['Cancel Plan', 'Switch Item'],
        );

        $response = $this->M_achievement->get_item($where);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function report_get()
    {
        $output = [];
        if ($this->get('start')) {
            $where = array(
                'da.' . 'date >= ' => $this->get('start'),
                'da.' . 'date <= ' => $this->get('end'),
                // 'keterangan_all' => ['R/M Kosong'],
            );
            $this->M_achievement->select = "*, IF(is_tandem='1','Tandem','-') as is_tandem_text, IF(is_trial='1','Trial','-') as is_trial_text,  CASE 
            WHEN additional = '1' THEN 'Additional' 
            WHEN additional = '2' THEN 'Lanjutan' 
            WHEN additional = '3' THEN 'Tarik Patan' 
            ELSE da.patan
        END AS additional_text";
            $data = $this->M_achievement->get_item_new($where);
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $start_date = date('d-m-Y', strtotime($this->get('start')));
                $end_date = date('d-m-Y', strtotime($this->get('end')));

                $filename = ($start_date !== $end_date)
                    ? "Achievement Press {$start_date} - {$end_date}"
                    : "Achievement Press {$start_date}";
                $config = [
                    'data' => $data,
                    'filename'     => "$filename",
                    'sheet_tilte'  => "Achievement",
                    'table_header' => [
                        'data' => [
                            'date'               => 'Date',
                            'shift'              => 'Shift',
                            'additional_text'    => 'Patan',
                            'line_plan'          => 'Line Plan',
                            'line_id'            => 'Line Act',
                            'status_plan'        => 'Status Plan',
                            'urut'               => 'Urut',
                            'is_tandem_text'     => 'Tandem',
                            'is_trial_text'      => 'Trial',
                            'part_rh'            => 'Part RH',
                            'part_lh'            => 'Part LH',
                            'combination'        => 'Combination Process',
                            'status_plan'        => 'Status Plan',
                            'stroke_plan'        => 'Stroke Plan',
                            'lot_rh'             => 'Qty Finish Plan RH',
                            'lot_lh'             => 'Qty Finish Plan LH',
                            'tpt'                => 'TPT Plan',
                            'keterangan'         => 'Keterangan',
                            'stroke_actual'      => 'Stroke Actual',
                            'act_rh'             => 'Qty OK Actual RH',
                            'act_lh'             => 'Qty OK Actual LH',
                            'repair_rh'          => 'Repair RH',
                            'repair_lh'          => 'Repair LH',
                            'ket_repair_rh'      => 'Keterangan Repair RH',
                            'ket_repair_lh'      => 'Keterangan Repair LH',
                            'reject_rh'          => 'Reject RH',
                            'reject_lh'          => 'Reject LH',
                            'ket_reject_rh'      => 'Keterangan Reject RH',
                            'ket_reject_lh'      => 'Keterangan Reject LH',
                            'total_lotsize_rh'   => 'Qty Finish Actual RH',
                            'total_lotsize_lh'   => 'Qty Finish Actual LH',
                            'status'             => 'Status',
                            'idletime'           => 'Idletime',
                            'dandori'            => 'Dandori',
                            'dt_machines'        => 'Down Time Machines',
                            'dt_dies'            => 'Down Time Dies',
                            'dt_other'           => 'Down Time Other',
                            'ket_dt_machines'    => 'Keterangan Down Time Machines',
                            'ket_dt_dies'        => 'Keterangan Down Time Dies',
                            'ket_dt_other'       => 'Keterangan Down Time Other',
                            'dt_total'           => 'Total Down Time',
                            'tpt_actual'         => 'TPT Actual',
                            'finish_actual'      => 'Finish Actual',
                            'gsph'               => 'GSPH',
                            'keterangan_all'     => 'Keterangan',
                            'tipe_palet'         => 'Tipe Palet',
                            'act_palet'          => 'Act Palet',
                            'total_standard'     => 'Total Standard',
                            'total_present'      => 'Total Hadir',
                            'total_leave'        => 'Total Izin',
                            'total_sick'         => 'Total Sakit',
                            'machine_1'         => 'Machine Ke 1',
                            'machine_2'         => 'Machine Ke 2',
                            'machine_3'         => 'Machine Ke 3',
                            'machine_4'         => 'Machine Ke 4',
                            'process_1'         => 'Process Ke 1',
                            'process_2'         => 'Process Ke 2',
                            'process_3'         => 'Process Ke 3',
                            'process_4'         => 'Process Ke 4',

                        ],
                        'ignore' => [],
                        'is_not_numeric' => ['act_palet', 'finish_actual', 'shift', 'urut', 'is_tandem', 'tpt', 'stroke_actual', 'status_plan', 'tpt_actual', 'status', 'stroke_plan', 'lot_rh', 'lot_lh', 'act_rh', 'act_lh', 'repair_rh', 'repair_lh', 'reject_rh', 'reject_lh', 'idletime', 'dandori', 'dt_machines', 'dt_dies', 'dt_other', 'dt_total', 'gsph', 'total_standard', 'total_present', 'total_leave', 'total_sick']
                    ],
                    'header_tilte' => "$filename",
                    'column_width' => [4, 14, 7, 10, 7, 7, 10, 10, 10, 20, 20, 10, 20, 10, 10, 17, 17, 10, 10, 10, 12, 12, 30, 30, 10, 10, 30, 30, 10, 10, 10, 10, 10, 10, 10, 10, 30, 30, 30, 10, 10, 10, 10, 20, 10, 10, 10, 10, 10, 10, 16, 16, 16, 16, 16, 16, 16, 16],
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
        $response = $this->M_achievement->get_summary($data['start'], $data['end']);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function summary_get()
    {
        $output = [];
        if ($this->get('start')) {
            $data = $this->M_achievement->get_summary($this->get('start'), $this->get('end'));
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $config = [
                    'data' => $data,
                    'filename'     => "Summary Achievement Press",
                    'sheet_tilte'  => "Achievement",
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
                            'date',
                            'shift',
                            'patan',
                            'line_id',
                            'status_plan',
                            'gsph_plan',
                            'gsph_actual',
                            'downtime_plan',
                            'downtime_actual',
                            'ideltime_plan',
                            'ideltime_actual',
                            'cycletime_plan',
                            'cycletime_actual',
                            'qty_plan',
                            'qty_actual',
                            'good_plan',
                            'good_actual',
                            'repair_plan',
                            'repair_actual',
                            'reject_plan',
                            'reject_actual '
                        ]
                    ],
                    'header_tilte' => "Summary Achievement Press",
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

        $data['start'] = isset($data['start']) ? $data['start'] : $shift['date'];
        $data['end']   = isset($data['end']) ? $data['end'] : $shift['date'];
        $data['shift'] = isset($data['shift']) ? $data['shift'] : $shift['shift'];

        $response = $this->M_achievement_machine->summary($data['start'], $data['end'], isset($data['shift']) ? $data['shift'] : null, $this->post('machine'));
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
                    'filename'     => "Achievement Machine Press",
                    'sheet_tilte'  => "Achievement",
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
                            'date',
                            'shift',
                            'patan',
                            'line_id',
                            'lotsize',
                            'qty_actual',
                            'dandori',
                            'tpt',
                            'g_sarana',
                            'g_bahan',
                            'g_dies',
                            'g_machine'
                        ]
                    ],
                    'header_tilte' => "Summary Achievement Press",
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

    public function report_sap_post()
    {
        $data = $this->security->xss_clean($_POST);
        $where = array(
            'da.' . 'date >= ' => $data['start'],
            'da.' . 'date <= ' => $data['end'],
            'status' => 'FP',
        );
        $this->M_achievement->select = "*, IF(is_tandem='1','Tandem','-') as is_tandem_text, , IF(is_trial='1','Trial','-') as is_trial_text";
        $response = $this->M_achievement->get_item_sap($where);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function report_sap_get()
    {
        $output = [];
        if ($this->get('start')) {
            $where = array(
                'da.' . 'date >= ' => $this->get('start'),
                'da.' . 'date <= ' => $this->get('end'),
                'status' => 'FP',
            );
            $this->M_achievement->select = "*, IF(is_tandem='1','Tandem','-') as is_tandem_text, , IF(is_trial='1','Trial','-') as is_trial_text";
            $data = $this->M_achievement->get_item_sap($where);
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');

                $start_date = date('d-m-Y', strtotime($this->get('start')));
                $end_date = date('d-m-Y', strtotime($this->get('end')));
                $filename = ($start_date !== $end_date)
                    ? "Achievement Press SAP {$start_date} - {$end_date}"
                    : "Achievement Press SAP {$start_date}";

                $config = [
                    'data' => $data,
                    'filename'     => "$filename",
                    'sheet_tilte'  => "Achievement",
                    'table_header' => [
                        'data' => [
                            'date'               => 'Date',
                            'shift'              => 'Shift',
                            'patan'              => 'Patan',
                            'line_id'            => 'Line',
                            'urut'               => 'Urutan',
                            'part_rh'            => 'Part RH',
                            'part_lh'            => 'Part LH',
                            'lot_rh'             => 'Qty Plan RH',
                            'lot_lh'             => 'Qty Plan LH',
                            'total_lotsize_rh'   => 'Qty Finish Actual RH',
                            'total_lotsize_lh'   => 'Qty Finish Actual LH',
                            'sap_rh'             => 'Qty SAP RH',
                            'sap_lh'             => 'Qty SAP LH',
                            'gap_rh'             => 'SAP vs LKH (RH)',
                            'gap_lh'             => 'SAP vs LKH (LH)',
                        ],
                        'ignore' => [],
                        'is_green'      => ['sap_rh', 'sap_lh'],
                        'is_yellow'     => ['total_lotsize_rh', 'total_lotsize_lh'],
                        'is_red'        => ['gap_rh', 'gap_lh'],
                        'is_blue'       => ['order_number', 'date', 'shift', 'patan', 'line_id', 'urut', 'part_rh', 'part_lh', 'lot_rh', 'lot_lh'],
                        'is_not_numeric' => ['reject_rh', 'reject_lh', 'total_lotsize_rh', 'total_lotsize_lh', 'shift', 'urut', 'is_tandem', 'lot_rh', 'lot_lh', 'act_rh', 'act_lh', 'sap_rh', 'sap_lh', 'gap_rh', 'gap_lh']
                    ],
                    'header_tilte' => "$filename",
                    'column_width' => [4, 17, 7, 7, 7, 7, 20, 20, 14, 14, 18, 18, 14, 14, 14, 14, 14],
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

    public function edit_put()
    {
        $this->auth('Production.Update.AchievementStamping');
        $line =  $this->put('line');
        $date = date('Y-m-d');
        $data_update = array(
            'keterangan' => $this->put('keterangan'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_achievement->update_data1($data_update, null, array('line_id' => $line, 'date' => $date));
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

    public function move_put()
    {
        $move = $this->M_achievement->move($this->put());
        if ($move) {
            $response = [
                'success'  => true,
                'messages' => "Data has moved position",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to move data position";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function data_delete()
    {
        $this->auth('Production.Update.AchievementStamping');
        $data_delete = $this->delete();

        $delete = $this->M_achievement->delete_data($this->delete());

        // Function to compare 'urut' values
        function compareUrut($a, $b)
        {
            return (int)$a->urut - (int)$b->urut;
        }

        $data_line = $this->M_achievement->get_display_with_machine($data_delete['date'], $data_delete['shift'], $data_delete['line_id']);

        // Sort the array
        usort($data_line, 'compareUrut');

        /// Fill missing 'urut' values
        $currentUrut = 1;
        foreach ($data_line as $item) {
            $item->urut = $currentUrut;
            $currentUrut++;

            unset($item->machine);
            unset($item->process);
            unset($item->qty_actual_machine);
            unset($item->dandori_machine);
            unset($item->last_status);
            unset($item->tpt_machine);
            unset($item->tpt_start);
            unset($item->tpt_end);
            // var_dump((array)$item);
            $this->M_achievement->update_data_delete((array)$item);
        }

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

    public function display_refresh_get()
    {
        // ambil shift 
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );
        $output =  new \stdClass();
        $detail = $this->M_achievement->get_display_with_machine($current['date'], $current['shift'], $this->get('line'));
        $attendance = $this->M_achievement->get_data_attendance($current['date'], $current['shift'], $this->get('line'));
        $output->attendance = $attendance;
        $output->detail = $detail;
        $output->line_id = $this->get('line');
        $response = array(
            'status' => true,
            'data' => $output
        );
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function open_put()
    {
        $this->auth('Production.Create.AchievementStamping');
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "line_id" => $this->put('line_id'),
        );
        $data_update = array(
            "is_open"    => '1',
            'user_open' => $this->user_data->fullname,
        );
        $output = $this->M_achievement->get_form($where);
        if ($output == 0) {
            $this->M_achievement->update_data($data_update, null, $where);
        }
    }

    public function close_put()
    {
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "line_id" => $this->put('line_id'),
        );
        $data_update = array(
            "is_open"    => '0',
            'user_open' => 'Close',
        );
        $this->M_achievement->update_data($data_update, null, $where);
    }

    public function close_refresh_put()
    {
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "user_open" => $this->put('user_open'),
        );
        $data_update = array(
            "is_open"    => '0',
            'user_open' => 'Close',
        );
        $this->M_achievement->update_data($data_update, null, $where);
    }

    public function close_all_get()
    {
        $where = array(
            "user_open"    => $this->get('user'),
        );
        $data_update = array(
            'user_open' => 'Close',
        );
        $this->M_achievement->update_data($data_update, null, $where);
    }

    public function check_get()
    {

        $where = array(
            "date"    => $this->get('date'),
            "shift"   => $this->get('shift'),
            "line_id" => $this->get('line_id'),
        );
        $output = $this->M_achievement->get_form($where);
        $user = $this->M_achievement->get_user($where);

        if ($output == 1) {
            $response = array(
                'status' => false,
                'messages' => "Form sedang dibuka oleh $user data tidak bisa disimpan sampai $user menutup formnya",
                'user' => $user,
            );
        } else {
            $response = array(
                'status' => true,
                'user' => $user,
            );
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function gangguan_get()
    {
        $gangguan = $this->M_achievement->get_display_gangguan($this->get('date'), $this->get('shift'));
        if ($gangguan) {
            $response = array(
                'status' => true,
                'data' => array_values($gangguan)
            );
        } else {
            $response['success'] = false;
            $response['messages'] = "Gangguan Mesin Tidak ada";
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function gangguan_dies_get()
    {
        $gangguan = $this->M_achievement->get_gangguan_dies($this->get('date'), $this->get('shift'));
        if ($gangguan) {
            $response = array(
                'status' => true,
                'data' => array_values($gangguan)
            );
        } else {
            $response['success'] = false;
            $response['messages'] = "Gangguan Dies Tidak ada";
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function gangguan_sarana_get()
    {
        $gangguan = $this->M_achievement->get_gangguan_sarana($this->get('date'), $this->get('shift'));
        if ($gangguan) {
            $response = array(
                'status' => true,
                'data' => array_values($gangguan)
            );
        } else {
            $response['success'] = false;
            $response['messages'] = "Gangguan Sarana Tidak ada";
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function gangguan_machine_get()
    {
        $machine = $this->get('machine');

        $gangguan = $this->M_achievement->get_machine($this->get('date'), $this->get('shift'), $machine);
        $response = array(
            'status' => true,
            'data' => array_values($gangguan)
        );
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function print_put()
    {
        if ($this->put('tipe') == 'STP') {
            $this->auth('Production.Create.TagOKSTP');
        } else if ($this->put('tipe') == 'IFP') {
            $this->auth('Production.Create.TagOKIFP');
        }
        // $this->M_print_kanban->clear_table();

        if ($this->put('tipe') == 'IFP') {
            if ($this->put('id_kanban') == '4138031164') {
                $data_kanban = $this->M_achievement->get_data_kanban_eksternal('53208-BZ060', $this->put('id_kanban'));
            } else {
                $data_kanban = $this->M_achievement->get_data_kanban_eksternal(substr($this->put('id_kanban'), 16, 8), $this->put('id_kanban'));
            }

            if ($data_kanban) {

                // ambil urut terakhir
                $last_range = $this->M_achievement->get_last_range($this->put('date'), $this->put('shift'));
                $last_range = (int) substr($last_range, -5);
                foreach ($data_kanban as $key => $value) {
                    $data_insert = array(
                        "date"          => $this->put('date'),
                        "shift"         => $this->put('shift'),
                        "line_id"       => $value->plan,
                        'pic'           => $this->user_data->fullname,
                        'nickname'      => $this->user_data->first_name,
                        'id_kanban'     => $this->put('id_kanban'),
                        'id_label'      => "MAJ" . date("dmy") . '0' . $this->put('shift') . sprintf('%05d', $last_range + 1),
                        "part_number"   => $value->part_number,
                        "job_number"    => $value->job_number,
                        "identity"      => '',
                        "qty"           => $value->qty_kbn,
                        "part_name"     => $value->part_name,
                        "page"          => $value->no_kanban,
                        "page_of"       => $value->total,
                        "status"        => $this->put('tipe') == 'STP' ? $value->status : '',
                        "range"         => $last_range + 1,
                        'user_create'   => $this->user_data->username,
                        'date_print'    => date("Y-m-d H:i:s"),
                    );
                    $this->M_kanban->insert_tag($data_insert);
                    $this->M_kanban->insert_log($data_insert);
                }
                $response = [
                    'success'  => true,
                    'messages' => "Data has been printed ",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Data kanban eksternal tidak ditemukan",
                ];
            }
            $this->set_response($response, REST_Controller::HTTP_OK);
        } else {
            // Cek Kanban
            $id_kanban = $this->M_achievement->get_id_kanban($this->put('id_kanban'));
            if ($id_kanban) {
                // Ambil Master data Kanban
                $data_kanban = $this->M_achievement->get_data_kanban($this->put('id_kanban'));

                // ambil urut terakhir
                $last_range = $this->M_achievement->get_last_range($this->put('date'), $this->put('shift'));
                $last_range_tag_ok = $this->M_achievement->get_last_range_tag_ok($this->put('date'), $this->put('shift'));

                $last_range = (int) substr($last_range, -5);
                $last_range_tag_ok = (int) substr($last_range_tag_ok, -5);
                // Pilih last_range yang nilainya paling besar
                $max_last_range = max($last_range, $last_range_tag_ok);
                // Ambil 5 digit terakhir
                $last_five_digits = (int) substr($max_last_range, -5) + 1;

                foreach ($data_kanban as $key => $value) {
                    $data_insert = array(
                        "date"          => $this->put('date'),
                        "shift"         => $this->put('shift'),
                        "line_id"       => $value->line,
                        'pic'           => $this->user_data->fullname,
                        'nickname'      => $this->user_data->first_name,
                        'id_kanban'     => $this->put('id_kanban'),
                        'id_label'      =>  "MAJ" . date("dmy") . '0' . $this->put('shift') . sprintf('%05d', $last_five_digits),
                        "part_number"   => $value->part_number,
                        "job_number"    => $value->job_number,
                        "identity"      => $value->identity,
                        "qty"           => $value->qty_kbn,
                        "part_name"     => $value->part_name,
                        "page"          => $value->no_kanban,
                        "page_of"       => $value->total,
                        "status"        => 'STP',
                        "range"         => 0,
                        'user_create'   => $this->user_data->username,
                        'date_print'    => date("Y-m-d H:i:s"),
                    );
                    $this->M_kanban->insert_log($data_insert);
                }
                $response = [
                    'success'  => true,
                    'messages' => "Data has been printed ",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "ID Kanban Tidak Ditemukan",
                ];
            }
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
    }

    public function print_get()
    {
        // $this->auth('Module.View.PrintBarcode');
        $date = date('Y-m-d');
        $print = $this->M_achievement->get_print($date);
        $where = $this->get('create_date');
        // $hour = $this->get('create_hour');
        $output = $this->M_kanban->get_data_print($where, $print);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }


    public function sync_sap_get()
    {
        $this->load->model('M_sap');
        $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
        $time = get_current_shift();
        $period = substr($time['date'], 0, 4) . substr($time['date'], 5, 2);
        // $period = '202409';

        $period = $this->get('period') ? str_replace('-', '', $this->get('period')) : $period;
        // if ($TAG == 'LKH-STP') {
        //     $this->auth('Report.View.LkhStamping');
        // } else {
        //     $this->auth('Report.View.LkhWelding');
        // }
        $response = $this->M_achievement->get_data_sap($TAG, $period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_REPORT_LKH) ? $response->data->ZTBL_REPORT_LKH : [];
            $response = array(
                'status' => True,
                'messages' => "Data SAP telah terupdate ke andon"
            );
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
        $this->M_achievement->update_qty($output);
        $this->M_achievement->update_qty_lh($output);
    }

    public function sync_sap_test_get()
    {
        $this->load->model('M_sap');
        $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
        $period = $this->get('period') ? $this->get('period') : date('Ym');
        // if ($TAG == 'LKH-STP') {
        //     $this->auth('Report.View.LkhStamping');
        // } else {
        //     $this->auth('Report.View.LkhWelding');
        // }
        $response = $this->M_achievement->get_data_sap($TAG, $period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_REPORT_LKH) ? $response->data->ZTBL_REPORT_LKH : [];
            $response = array(
                'status' => True,
                'messages' => "Data SAP telah terupdate ke andon"
            );
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
        var_dump($output);
        $this->M_achievement->update_qty($output);
        $this->M_achievement->update_qty_lh($output);
    }

    public function period_get()
    {
        $this->auth('Report.View.StampingPeriod');
        $period = $this->get('period');
        $output = $this->M_achievement->get_data_period($period);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function achievement_sap_get()
    {
        $this->auth('Production.View.AchievementStampingSAP');
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );
        $check_schedule = $this->M_achievement->cek_schedule($current);
        $output = [];
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            $where = array(
                "shift"   => $current['shift'],
                'period' => date('Ym', strtotime($current['date']))
            );
            $this->M_patan->get_data_row($where);

            $patan = $this->M_achievement->get_display_sap($this->get('date'), $this->get('shift'));
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $row = new \stdClass();
                $row->patan = $value->patan;
                $row->line_id = $value->line_id;
                $row->detail = [];
                $output[$value->line_id] = $row;
                $row->keterangan = $value->keterangan;
            }
            foreach ($patan as $value) {
                array_push($output[$value->line_id]->detail, $value);
                $unset = ['patan', 'shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
                foreach ($unset as $v) {
                    unset($value->$v);
                }
            }
            $response = array(
                'status' => true,
                'data' => array_values($output)
            );
            if (!$response['data']) {
                $response = array(
                    'status' => false,
                    'messages' => 'Data LKH Belum ada yang berstatus FP',
                    'data' => array_values($output)
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function achievement_sap_post()
    {
        $this->auth('Production.Create.AchievementStamping');
        if (count($this->post('part_rh'))) {
            $urut = 1;
            $part =  $this->M_patan->get_item();
            $part_list = [];
            foreach ($part as $key => $value) {
                $part_list[$value->job_number] = $value->part_number;
            }

            foreach ($this->post('part_rh') as $key => $value) {
                if ($this->post('part_rh')[$key] || $this->post('part_lh')[$key]) {
                    $date = $this->post('date');
                    $where = array(
                        "date"    => $this->post('date'),
                        "shift"   => $this->post('shift'),
                        "line_id" => $this->post('line_id'),
                    );

                    $urut = $this->post('urut_plan')[$key];
                    if ($urut == '') {
                        $line_nama = $this->post('line_id');
                        $date = $this->post('date');
                        $urut_last = $this->M_achievement->get_last_urut($line_nama, $date, $this->post('shift'));
                        $urut_new = $urut_last + 1;
                    }

                    //Data Display Line
                    $data_update = array(
                        'keterangan_sap'        => $this->post('keterangan_sap')[$key],
                        'user_update'           => $this->user_data->username,
                        'update_date'           => date("Y-m-d H:i:s")
                    );
                    $where = array(
                        "date"    => $this->post('date'),
                        "shift"   => $this->post('shift'),
                        "line_id" => $this->post('line_id'),
                        'urut'      => $this->post('urut')[$key],
                    );
                    $update = $this->M_achievement->update_data($data_update, null, $where);
                }

                if ($update) {
                    $response = [
                        'success'  => true,
                        'messages' => "Data has been saved",
                        'additional_info' => isset($info) ? $info : ''
                    ];
                } else {
                    $response['success'] = false;
                    $response['messages'] = "Failed to save data";
                }
            }
        } else {
            $response['success'] = false;
            $response['messages'] = "Data Planning tidak lengkap";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function report_machine_last_post()
    {
        $data = $this->security->xss_clean($_POST);
        $shift = get_current_shift();

        $data['start'] = isset($data['start']) ? $data['start'] : $shift['date'];
        $data['end']   = isset($data['end']) ? $data['end'] : $shift['date'];
        $data['shift'] = isset($data['shift']) ? $data['shift'] : $shift['shift'];

        $response = $this->M_achievement_machine->summary_last($data['start'], $data['end'], isset($data['shift']) ? $data['shift'] : null, $this->post('machine'));
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function start_running_put()
    {
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "line_id"   => $this->put('line_id'),
            "part_rh" => $this->put('part_rh'),
            "urut_plan" => $this->put('urut_plan'),
        );
        $data_update = array(
            "is_running"    => '1',
            "is_next"    => '0',
        );
        $data_insert = $this->M_achievement->update_data($data_update, null, $where);

        if ($data_insert) {
            $response = [
                'success'  => true,
                'messages' => "Item Running",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function stop_running_put()
    {
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "line_id"   => $this->put('line_id'),
            "part_rh" => $this->put('part_rh'),
            "urut_plan" => $this->put('urut_plan'),
        );
        $data_update = array(
            "is_running"    => '0',
        );
        $data_insert = $this->M_achievement->update_data($data_update, null, $where);

        if ($data_insert) {
            $response = [
                'success'  => true,
                'messages' => "Item Stop",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function running_text_get()
    {
        $shift = $this->get('shift');
        $date = $this->get('date');

        $response = $this->M_achievement_machine->summary_running_text($date, $date, $shift);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function stop_all_put()
    {
        $where = array(
            "line_id"   => $this->put('line_id'),
        );
        $data_update = array(
            "is_running"    => '0',
        );
        $this->M_achievement->update_data($data_update, null, $where);
    }

    public function display_machine_get()
    {
        // ambil shift sekarang
        $current = get_current_shift();

        // Cek schedule skrg
        $check_schedule = $this->M_achievement->cek_schedule($current);

        // jika tidak ada tampilkan response
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            $achievement = $this->M_achievement->get_display_with_machine($current['date'], $current['shift']);

            // jika data achievement nya belum ada maka
            if (!$achievement) {
                $where = array(
                    "date"    => $current['date'],
                    "shift"   => $current['shift'],
                );

                // Cek data schedule ada atau tidak jika
                $check_schedule = $this->M_achievement->cek_schedule($where);
                $schedule_data = $this->M_achievement->get_data_schedule($where);

                // jika data schedule tidak ada ambil dari database patan
                if (!$check_schedule) {
                    // ambil data patan berdasrkan where
                    $where = array(
                        "mps.date"    => $current['date'],
                        "mps.shift"   => $current['shift']
                    );
                    $patan = $this->M_achievement->get_data_patan($where);
                    if ($this->M_achievement->count) {
                        foreach ($patan as $key => $value) {
                            $patan[$key]->is_active   = '1';
                            $patan[$key]->user_create = 'Patan';
                            $patan[$key]->create_date = date("Y-m-d H:i:s");
                            $patan[$key]->user_open = 'Close';
                            $patan[$key]->is_done = '0';
                        }
                        $this->M_achievement->insert_batch($patan);
                    }
                } else {
                    foreach ($schedule_data as $key => $value) {
                        $schedule_data[$key]->is_active   = '1';
                        $schedule_data[$key]->user_create = 'Schedule';
                        $schedule_data[$key]->create_date = date("Y-m-d H:i:s");
                        $schedule_data[$key]->user_open = 'Close';
                        $schedule_data[$key]->is_done = '0';
                    }
                    $this->M_achievement->insert_batch($schedule_data);
                }
            }
            $where = array(
                "date"    => $current['date'],
                "shift"   => $current['shift'],
            );
            $output = new stdClass();
            $detail = $this->M_achievement->get_display_running_text($current['date'], $current['shift'], $this->get('line'));
            $lenght_lh = $this->M_achievement->get_length_part_lh($current['date'], $current['shift'], $this->get('line'));
            if ($this->M_achievement->count) {
                $output->detail = $detail;
                $output->line_id = $this->get('line');
                $output->length = $lenght_lh;
                $output->patan =  $check_schedule->patan;
                $output->shift =  $detail[0]->shift;
                $response = array(
                    'status' => true,
                    'data' => $output
                );
            } else {
                $date = date("d-m-Y", strtotime($current['date']));
                $response = array(
                    'status' => false,
                    'messages' => "LINE {$this->get('line')}, TANGGAL {$date} SHIFT {$current['shift']} (LINE OFF)"
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function achievement_keterangan_get()
    {
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );

        $data = $this->M_achievement->get_display_with_machine($this->get('date'), $this->get('shift'), $this->get('line'));
        $rj_lh = [];
        $rj_rh = [];
        $rp_lh = [];
        $rp_rh = [];
        $dies = [];
        $mc = [];
        $other = [];
        $material = [];
        foreach ($data as $value) {
            if ($value->ket_reject_lh !== '' && $value->ket_reject_lh !== NULL) {
                $rj_lh[] = $value->ket_reject_lh;
            }
            if ($value->ket_reject_rh !== '' && $value->ket_reject_rh !== NULL) {
                $rj_rh[] = $value->ket_reject_rh;
            }
            if ($value->ket_repair_lh !== '' && $value->ket_repair_lh !== NULL) {
                $rp_lh[] = $value->ket_repair_lh;
            }
            if ($value->ket_repair_rh !== '' && $value->ket_repair_rh !== NULL) {
                $rp_rh[] = $value->ket_repair_rh;
            }
            if ($value->ket_dt_dies) {
                $dies[] = $value->ket_dt_dies;
            }
            if ($value->ket_dt_machines) {
                $mc[] = $value->ket_dt_machines;
            }
            if ($value->ket_dt_other) {
                $other[] = $value->ket_dt_other;
            }
            if ($value->ket_dt_material) {
                $material[] = $value->ket_dt_material;
            }
        }
        switch ($this->get('tipe')) {
            case 'repair':
                if (!$rp_lh && !$rp_rh) {
                    $response = array(
                        'status' => false,
                        'messages' => "Tidak ada Keterangan Repair"
                    );
                } else {
                    $response = $data;
                }
                break;
            case 'reject':
                if (!$rj_lh && !$rj_rh) {
                    $response = array(
                        'status' => false,
                        'messages' => "Tidak ada Keterangan Reject"
                    );
                } else {
                    $response = $data;
                }
                break;
            case 'dies':
                if (!$dies) {
                    $response = array(
                        'status' => false,
                        'messages' => "Tidak ada Keterangan Problem Dies"
                    );
                } else {
                    $response = $data;
                }
                break;
            case 'machine':
                if (!$mc) {
                    $response = array(
                        'status' => false,
                        'messages' => "Tidak ada Keterangan Problem Machine"
                    );
                } else {
                    $response = $data;
                }
                break;
            case 'other':
                if (!$other) {
                    $response = array(
                        'status' => false,
                        'messages' => "Tidak ada Keterangan Problem Sarana"
                    );
                } else {
                    $response = $data;
                }
                break;
            case 'material':
                if (!$material) {
                    $response = array(
                        'status' => false,
                        'messages' => "Tidak ada Keterangan Problem Material"
                    );
                } else {
                    $response = $data;
                }
                break;
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function display_union_get()
    {
        // ambil shift sekarang
        $current = get_current_shift();

        // ambil schedule skrg
        $schedule = $this->M_patan_schedule->get_data_row($current);
        // jika tidak ada tampilkan response
        $response = array(
            'status' => false,
            'messages' => 'PATAN SCHEDULE UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
        );
        // jika patan schedule ada maka
        if ($this->M_patan_schedule->count) {
            // patan sekarang dan schedule sekarang
            $where = array(
                'patan' => $schedule->patan,
                'period' => date('Ym', strtotime($current['date']))
            );
            // mengambil data terakhir dari patan berdasarkan where
            $this->M_patan->get_data_row($where);
            // hitung data patan ada berapa
            // mengambil satu baris data berdasarkan shift sekarang
            $this->M_achievement->get_data_row($current);
            // jika data achievement nya belum ada maka
            if (!$this->M_achievement->count) {
                $where = array(
                    "date"    => $current['date'],
                    "shift"   => $current['shift'],
                    "patan"   => $schedule->patan,
                );
                $where1 = array(
                    "mps.date"    => $current['date'],
                    "mpms.shift"   => $current['shift'],
                    "mps.patan"   => $schedule->patan,
                );
                // Cek data schedule ada atau tidak
                $check_schedule = $this->M_achievement->cek_schedule($where);
                $schedule_data = $this->M_achievement->get_data_schedule($where1);
                // jika data schedule tidak ada ambil dari database patan jika tidak ambil dari database schedule
                if (!$check_schedule) {
                    // ambil data patan berdasrkan where
                    $where = array(
                        "mps.date"    => $current['date'],
                        "mps.shift"   => $current['shift']
                    );
                    $patan = $this->M_achievement->get_data_patan($where);
                    if ($this->M_achievement->count) {
                        foreach ($patan as $key => $value) {
                            $patan[$key]->is_active   = '1';
                            $patan[$key]->user_create = 'Patan';
                            $patan[$key]->create_date = date("Y-m-d H:i:s");
                            $patan[$key]->user_open = 'Close';
                            $patan[$key]->is_done = '0';
                        }
                        $this->M_achievement->insert_batch($patan);
                    }
                } else {
                    foreach ($schedule_data as $key => $value) {
                        $schedule_data[$key]->is_active   = '1';
                        $schedule_data[$key]->user_create = 'Schedule';
                        $schedule_data[$key]->create_date = date("Y-m-d H:i:s");
                        $schedule_data[$key]->user_open = 'Close';
                        $schedule_data[$key]->is_done = '0';
                    }

                    $this->M_achievement->insert_batch($schedule_data);
                }
            }
            $where = array(
                "date"    => $current['date'],
                "shift"   => $current['shift'],
            );
            $output =  $this->M_achievement->get_schedule($where);
            $detail = $this->M_achievement->get_display_union($current['date'], $current['shift'], $this->get('line'));
            $lenght_lh = $this->M_achievement->get_length_part_lh($current['date'], $current['shift'], $this->get('line'));
            if ($this->M_achievement->count) {
                $output->detail = $detail;
                $output->line_id = $this->get('line');
                $output->length = $lenght_lh;
                $response = array(
                    'status' => true,
                    'data' => $output
                );
            } else {
                $date = date("d-m-Y", strtotime($output->date));
                $response = array(
                    'status' => false,
                    'messages' => "PATAN {$output->patan}, LINE {$this->get('line')}, TANGGAL {$date} SHIFT {$output->shift} (DATA TIDAK TERSEDIA)"
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function achievement_v2_get()
    {

        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );

        $check_schedule = $this->M_achievement->cek_schedule($current);
        $output = [];
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            if ($this->get('line') == NULL || $this->get('line') == 'A, B, C, E') {
                $line = array('A', 'B', 'C', 'E');
                $line = json_encode($line);
                $line = str_replace(['{', '[', '<'], '(', str_replace(['}', ']', '>'], ')', $line));
            } elseif ($this->get('line') == 'D, F, G, H') {
                $line = array('D', 'F', 'G', 'H');
                $line = json_encode($line);
                $line = str_replace(['{', '[', '<'], '(', str_replace(['}', ']', '>'], ')', $line));
            } else {
                $line = array('300T', 'SP');
                $line = json_encode($line);
                $line = str_replace(['{', '[', '<'], '(', str_replace(['}', ']', '>'], ')', $line));
            }

            $patan = $this->M_achievement->get_display_with_array($current['date'], $current['shift'], $line);
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $row = new \stdClass();
                $row->patan = $value->patan;
                $row->line_id = $value->line_id;
                $row->detail = [];
                $output[$value->line_id] = $row;
            }
            foreach ($patan as $value) {
                array_push($output[$value->line_id]->detail, $value);
                $unset = ['shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
                foreach ($unset as $v) {
                    unset($value->$v);
                }
            }
            if (!empty($output)) {
                $response = array(
                    'status' => true,
                    'data' => array_values($output)
                );
            } else {
                $response = array(
                    'status' => false,
                    'messages' => 'PLANNING LINE ' . $this->get('line') . ' UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' SHIFT ' . $this->get('shift') . ' TIDAK ADA.'
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function add_line_post()
    {
        $where = array(
            "date"    => $this->post('date'),
            "shift"   => $this->post('shift'),
        );

        // Cek schedule skrg
        $check_schedule = $this->M_achievement->cek_schedule($where);
        // jika tidak ada tampilkan response
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'Failed to save data'
            );
        } else {
            $where = array(
                "date"    => $this->post('date'),
                "shift"   => $this->post('shift'),
                "line_id" => $this->post('line_id'),
                "patan" => $this->post('patan'),
                "patan" => $this->post('patan'),
                "urut" => 1,
            );
            $line = $this->M_achievement->get_data_row($where);

            if ($line) {
                $response = [
                    'success'  => false,
                    'messages' => "Line sudah ada",
                ];
            } else {
                $this->M_achievement->insert_new_row($where);
                $response['success'] = true;
                $response['messages'] = "Data has been added";
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function display_akurasi_get()
    {
        // ambil shift sekarang
        $current = get_current_shift();
        // $current = array (
        //     "date"=> "2023-04-17",
        //     "shift"=> '2'
        // );

        // patan sekarang dan schedule sekarang
        $where = array(
            "date"    => $current['date'],
            "shift"   => $current['shift'],
        );
        $output =  $this->M_achievement->get_schedule($where);
        $detail = $this->M_achievement->get_display_akurasi($current['date'], $current['shift'], $this->get('line'));
        if ($this->M_achievement->count) {
            $patan = $this->M_achievement->get_display_akurasi($current['date'], $current['shift'], $this->get('line'));
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $row = new \stdClass();
                $row->patan = $value->patan;
                $row->line_id = $value->line_id;
                $row->detail = [];
                $output[$value->line_id] = $row;
            }
            foreach ($patan as $value) {
                array_push($output[$value->line_id]->detail, $value);
                $unset = ['patan', 'shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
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
                'messages' => 'PATAN SCHEDULE UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' SHIFT ' .  $current['shift'] . ' BELUM TERSEDIA.'
            );
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function display_sap_get()
    {
        // ambil shift sekarang
        $current = get_current_shift();

        // ambil schedule skrg
        $schedule = $this->M_patan_schedule->get_data_row($current);
        // jika tidak ada tampilkan response
        $response = array(
            'status' => false,
            'messages' => 'PATAN SCHEDULE UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
        );
        // jika patan schedule ada maka
        if ($this->M_patan_schedule->count) {
            // patan sekarang dan schedule sekarang
            $where = array(
                'patan' => $schedule->patan,
                'period' => date('Ym', strtotime($current['date']))
            );
            // mengambil data terakhir dari patan berdasarkan where
            $this->M_patan->get_data_row($where);
            // hitung data patan ada berapa
            // mengambil satu baris data berdasarkan shift sekarang
            $this->M_achievement->get_data_row($current);
            // jika data achievement nya belum ada maka
            if (!$this->M_achievement->count) {
                $where = array(
                    "date"    => $current['date'],
                    "shift"   => $current['shift'],
                    "patan"   => $schedule->patan,
                );
                $where1 = array(
                    "mps.date"    => $current['date'],
                    "mpms.shift"   => $current['shift'],
                    "mps.patan"   => $schedule->patan,
                );
                // Cek data schedule ada atau tidak
                $check_schedule = $this->M_achievement->cek_schedule($where);
                $schedule_data = $this->M_achievement->get_data_schedule($where1);
                // jika data schedule tidak ada ambil dari database patan jika tidak ambil dari database schedule
                if (!$check_schedule) {
                    // ambil data patan berdasrkan where
                    $where = array(
                        "mps.date"    => $current['date'],
                        "mps.shift"   => $current['shift']
                    );
                    $patan = $this->M_achievement->get_data_patan($where);
                    if ($this->M_achievement->count) {
                        foreach ($patan as $key => $value) {
                            $patan[$key]->is_active   = '1';
                            $patan[$key]->user_create = 'Patan';
                            $patan[$key]->create_date = date("Y-m-d H:i:s");
                            $patan[$key]->user_open = 'Close';
                            $patan[$key]->is_done = '0';
                        }
                        $this->M_achievement->insert_batch($patan);
                    }
                } else {
                    foreach ($schedule_data as $key => $value) {
                        $schedule_data[$key]->is_active   = '1';
                        $schedule_data[$key]->user_create = 'Schedule';
                        $schedule_data[$key]->create_date = date("Y-m-d H:i:s");
                        $schedule_data[$key]->user_open = 'Close';
                        $schedule_data[$key]->is_done = '0';
                    }
                    $this->M_achievement->insert_batch($schedule_data);
                }
            }
            $where = array(
                "date"    => $current['date'],
                "shift"   => $current['shift'],
            );
            $output =  $this->M_achievement->get_schedule($where);
            $detail = $this->M_achievement->get_display_sap($this->get('date'), $this->get('shift'), $this->get('line'));
            $lenght_lh = $this->M_achievement->get_length_part_lh($this->get('date'), $this->get('shift'), $this->get('line'));
            if ($this->M_achievement->count) {
                $output->detail = $detail;
                $output->line_id = $this->get('line');
                $output->length = $lenght_lh;
                $response = array(
                    'status' => true,
                    'data' => $output
                );
            } else {
                $response = array(
                    'status' => false,
                    'messages' => 'Data LKH Belum ada yang berstatus FP'
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function display_next_get()
    {
        // ambil shift sekarang
        $current = get_current_shift();

        // Cek schedule skrg
        $check_schedule = $this->M_achievement->cek_schedule($current);

        // jika tidak ada tampilkan response
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI UNTUK TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            $output = new stdClass();
            $detail = $this->M_achievement->get_display_next_process($current['date'], $current['shift']);
            $detail_running = $this->M_achievement->get_display_running_process($current['date'], $current['shift']);
            if ($this->M_achievement->count) {
                $output = [];
                if (!!$detail_running) {
                    foreach ($detail as $value) {
                        $row = new \stdClass();
                        $row->patan = $value->patan;
                        $row->line_id = $value->line_id;
                        $row->shift = $value->shift;
                        $row->detail = [];
                        $row->detail_running = [];
                        $output[$value->line_id] = $row;
                    }
                }
                foreach ($detail_running as $value) {
                    $row = new \stdClass();
                    $row->patan = $value->patan;
                    $row->line_id = $value->line_id;
                    $row->shift = $value->shift;
                    $row->detail = [];
                    $row->detail_running = [];
                    $output[$value->line_id] = $row;
                }
                foreach ($detail as $value) {
                    array_push($output[$value->line_id]->detail, $value);
                }
                foreach ($detail_running as $value) {
                    array_push($output[$value->line_id]->detail_running, $value);
                }
                $response = array(
                    'status' => true,
                    'data' => array_values($output)
                );
            } else {
                $date = date("d-m-Y", strtotime($current['date']));
                $response = array(
                    'status' => false,
                    'messages' => "TANGGAL {$date} SHIFT {$current['shift']} (DATA NEXT PROCESS TIDAK TERSEDIA)"
                );
            }
        }
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function start_process_put()
    {
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "line_id"   => $this->put('line_id'),
            "part_rh" => $this->put('part_rh'),
            "urut_plan" => $this->put('urut_plan'),
        );
        $data_update = array(
            "is_next"    => '1',
            "is_running"    => '0',
        );
        $data_insert = $this->M_achievement->update_data($data_update, null, $where);

        if ($data_insert) {
            $response = [
                'success'  => true,
                'messages' => "Next Process Start",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function stop_process_put()
    {
        $where = array(
            "date"    => $this->put('date'),
            "shift"   => $this->put('shift'),
            "line_id"   => $this->put('line_id'),
            "part_rh" => $this->put('part_rh'),
            "urut_plan" => $this->put('urut_plan'),
        );
        $data_update = array(
            "is_next"    => '0',
        );
        $data_insert = $this->M_achievement->update_data($data_update, null, $where);

        if ($data_insert) {
            $response = [
                'success'  => true,
                'messages' => "Next Process Finish",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function stroke_running_text_get()
    {
        $current = get_current_shift();

        $response = $this->M_achievement->get_data_running_text($current['date']);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function data_weekly_get()
    {
        $monday = date('Y-m-d', strtotime('monday this week'));

        $response = $this->M_achievement->get_weekly_data($monday);
        $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
    }

    public function achievement_kanban_get()
    {
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );
        $check_schedule = $this->M_achievement->cek_schedule($current);
        $output = [];
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            $where = array(
                "shift"   => $current['shift'],
                'period' => date('Ym', strtotime($current['date']))
            );
            $this->M_patan->get_data_row($where);

            $patan = $this->M_achievement->get_display_kanban_stp($this->get('date'));
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $row = new \stdClass();
                $row->patan = $value->patan;
                $row->line_id = $value->line_id;
                $row->detail = [];
                $output[$value->line_id] = $row;
            }
            foreach ($patan as $value) {
                array_push($output[$value->line_id]->detail, $value);
                $unset = ['patan', 'shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
                foreach ($unset as $v) {
                    unset($value->$v);
                }
            }
            $response = array(
                'status' => true,
                'data' => array_values($output)
            );
            if (!$response['data']) {
                $response = array(
                    'status' => false,
                    'messages' => 'Data LKH Belum ada yang berstatus FP',
                    'data' => array_values($output)
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function achievement_kanban_wld_get()
    {
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );
        $check_schedule = $this->M_achievement->cek_schedule($current);
        $output = [];
        if (!$check_schedule) {
            $response = array(
                'status' => false,
                'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
            );
        } else {
            $where = array(
                "shift"   => $current['shift'],
                'period' => date('Ym', strtotime($current['date']))
            );
            $this->M_patan->get_data_row($where);

            $patan = $this->M_achievement->get_display_kanban_wld($this->get('date'));
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $row = new \stdClass();
                $row->line_id = $value->line;
                $row->detail = [];
                $output[$value->line] = $row;
            }
            foreach ($patan as $value) {
                array_push($output[$value->line]->detail, $value);
            }
            $response = array(
                'status' => true,
                'data' => array_values($output)
            );
            if (!$response['data']) {
                $response = array(
                    'status' => false,
                    'messages' => 'Data LKH Belum ada yang berstatus FP',
                    'data' => array_values($output)
                );
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function kanban_wait_get()
    {
        $this->auth('Production.Create.AchievementStamping');

        $line_id = $this->get('line_id');
        $date    = $this->get('date');
        $shift   = $this->get('shift');

        $list_data = $this->M_achievement->get_display_with_machine($date, $shift, $line_id);

        foreach ($list_data as $value) {
            $output = [
                'date'          => $date,
                'shift'         => $shift,
                'line_id'       => $line_id,
                'part_rh'       => '',
                'ztotkbn_rh'    => 0,
                'zbehmg_rh'     => 0,
                'ztotqty_rh'    => 0,
                'part_lh'       => '',
                'ztotkbn_lh'    => 0,
                'zbehmg_lh'     => 0,
                'ztotqty_lh'    => 0,
                'zstatus'        => 1,
                'created_at'    => date("Y-m-d H:i:s"),
                'user_created'  => $this->user_data->username,
            ];

            // Proses part_rh
            if (!empty($value->part_rh)) {
                $response_rh = $this->M_achievement->get_kanban_wait_sap($value->part_rh);
                $response_rh = json_decode($response_rh);

                if ($response_rh->success) {
                    $sap_rh = isset($response_rh->data) ? $response_rh->data : [];
                    $output['part_rh']    = $value->part_rh;
                    $output['ztotkbn_rh'] = $sap_rh->ZTOTKBN ?? 0;
                    $output['zbehmg_rh']  = $sap_rh->ZBEHMG ?? 0;
                    $output['ztotqty_rh'] = $sap_rh->ZTOTWAIT ?? 0;
                }
            }

            // Proses part_lh
            if (!empty($value->part_lh)) {
                $response_lh = $this->M_achievement->get_kanban_wait_sap($value->part_lh);
                $response_lh = json_decode($response_lh);

                if ($response_lh->success) {
                    $sap_lh = isset($response_lh->data) ? $response_lh->data : [];
                    $output['part_lh']    = $value->part_lh;
                    $output['ztotkbn_lh'] = $sap_lh->ZTOTKBN ?? 0;
                    $output['zbehmg_lh']  = $sap_lh->ZBEHMG ?? 0;
                    $output['ztotqty_lh'] = $sap_lh->ZTOTWAIT ?? 0;
                }
            }

            // Simpan data ke database jika salah satu part berhasil diproses
            if ($output['part_rh'] || $output['part_lh']) {
                $this->M_achievement->insert_kanban_wait($output);

                $response = [
                    'status' => true,
                    'messages' => "Data SAP untuk part_rh dan part_lh telah terupdate ke andon",
                ];
                $this->set_response($response, REST_Controller::HTTP_OK);
            }
        }
    }

    public function fetch_planning_gsph_post()
    {
        $parameter = $this->post('parameter');
        $where = [
            'date' => $parameter['date'],
            'shift' => $parameter['shift'],
            'part_rh' => $parameter['job_number_actual'],
            'line_id' => substr($parameter['machine'], 0, -1),
        ];

        $response = $this->M_achievement->get_gsph_plan($where);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function print_tag_ok_put()
    {
        $where = array(
            "date"        => $this->put('date'),
            "shift"       => $this->put('shift'),
            "line_id"     => $this->put('line_id'),
        );
        $data_update = array(
            'print_date'  =>  date("Y-m-d H:i:s"),
        );
        $update = $this->M_achievement->update_data_tag_ok($data_update, $where);
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "No Data to Print";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    // create tasg ok if not in planning
    public function print_tag_ok_post()
    {
        $this->auth('Production.Create.TagOKSTPADD');

        if ($this->post('part_number')) {
            $where = [
                'part_number' => $this->post('part_number'),
                'date'        => $this->post('date'),
                'shift'       => $this->post('shift'),
            ];
            $data_kanban = $this->M_achievement->get_data_andon($where);
            if (!$data_kanban) {
                $qty_kbn = $this->M_achievement->get_qty_kanban($where['part_number']);
            }

            $qty_kbn = $data_kanban ? $data_kanban[0]['qty_kbn'] : $qty_kbn->qty_kbn;
            $total_kanban = $this->post('lotsize_actual') / $qty_kbn;

            $range = 1;
            $last_range = $this->M_achievement->get_last_range_tag_ok($this->post('date'), $this->post('shift'));
            $last_five_digits = (int) substr($last_range, -5);

            for ($i = 1; $i <= $total_kanban; $i++) {
                $uniqid = $this->M_patan->getNextUniqId('tag_ok_press');
                $id_tag_ok_generated = 'MAJ' . date('dmy') . '0' . $where['shift'] . sprintf('%05d', $uniqid);
                $data_tag_ok = array(
                    'line_id'     => $data_kanban ? $data_kanban[0]['line_id'] : '',
                    'date'        => $where['date'],
                    'shift'       => $where['shift'],
                    'status'      => $data_kanban ? $data_kanban[0]['status_plan'] : '',
                    'part_number' => $where['part_number'],
                    'range'       => $uniqid,
                    'total_tag_ok' => $total_kanban,
                    'id_tag_ok'   => $id_tag_ok_generated,
                    'user_create' => $this->user_data->username,
                    'create_date' => date("Y-m-d H:i:s"),
                    'print_date' => date("Y-m-d H:i:s"),
                    'additional' => 'Y'
                );
                $this->M_achievement->insert_data_tag_ok($data_tag_ok);
            }

            $response['success'] = true;
            $response['messages'] = "Print Tag OK";
        } else {
            $response['success'] = false;
            $response['messages'] = "Gagal Print Tag OK";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function tag_ok_by_id_kanban_get()
    {
        $this->auth('Production.View.TagOKSTP');
        $parameter = json_decode($this->get('parameter_tag'));
        $where = [
            'id_kanban' => $parameter->id_kanban,
        ];
        $data_andon = $this->M_achievement->get_data_tag_ok_by_kanban($where);

        $this->set_response($data_andon, REST_Controller::HTTP_OK);
    }
}
