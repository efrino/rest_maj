<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);
ini_set('memory_limit', '-1');

class Welding_achievement extends BD_Controller
{
  function __construct()
  {
    parent::__construct();
    $this->load->library(array('upload', 'form_validation'));
    $this->load->model([
      'inventory/M_achievement_welding',
      'inventory/M_kanban',
      'inventory/M_achievement',
      'master/M_welding_schedule',
      'master/M_patan'
    ]);
  }

  public function display_get()
  {
    // ambil shift sekarang
    $current = get_current_shift();
    // $current = array(
    //   'date' => '2024-05-27',
    //   'shift' => '1'
    // );

    // Cek schedule skrg
    $check_schedule = $this->M_achievement_welding->cek_schedule($current);
    // jika tidak ada tampilkan response
    if (!$check_schedule) {
      $response = array(
        'status' => false,
        'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
      );
    } else {
      $achievement = $this->M_achievement_welding->get_display($current['date'], $current['shift'], $this->get('line'));
      // jika data achievement nya belum ada maka
      if (!$achievement) {
        // Ambil tanggal berdasarkan sekarang
        $where = array(
          "date"    => $current['date'],
          "shift"   => $current['shift'],
        );

        $schedule_data = $this->M_achievement_welding->get_data_schedule($where);

        // Ambil data yang sudah ada
        $existing_data = $this->M_achievement_welding->get_existing_data($where);

        $new_data = [];
        foreach ($schedule_data as $key => $value) {
          // Buat identifier unik berdasarkan primary key
          $current_identifier = $value->date . '|' . $value->shift . '|' . $value->line_id . '|' . $value->urut_plan . '|' . $value->part_number;

          // Jika identifier ini tidak ada di existing_data, tambahkan ke $new_data
          $existing_identifiers = array_column($existing_data, 'unique_identifier');
          if (!in_array($current_identifier, $existing_identifiers)) {
            $value->user_create = 'Schedule';
            $value->create_date = date("Y-m-d H:i:s");
            $value->user_open = null;
            $new_data[] = $value;
          }
        }

        // Hanya insert jika ada data baru
        if (!empty($new_data)) {
          $this->M_achievement_welding->insert_batch($new_data);
        }
      }

      $where = array(
        "date"    => $current['date'],
        "shift"   => $current['shift'],
      );
      $output = new stdClass();
      $detail = $this->M_achievement_welding->get_display($current['date'], $current['shift'], $this->get('line'));
      if ($this->M_achievement_welding->count) {
        $attendance = $this->M_achievement_welding->get_data_attendance($current['date'], $current['shift'], $this->get('line'));

        $output->attendance = $attendance;
        $output->detail = $detail;
        $output->line_id = $this->get('line');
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

  public function achievement_get()
  {
    // Ambil tanggal berdasarkan inputan user
    $current = array(
      'date'  => $this->get('date'),
      'shift' => $this->get('shift'),
    );
    $check_schedule = $this->M_achievement_welding->cek_schedule($current);
    // jika tidak ada tampilkan response
    if (!$check_schedule) {
      $response = array(
        'status' => false,
        'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
      );
    } else {
      $achievement = $this->M_achievement_welding->get_display($current['date'], $current['shift']);

      // jika data achievement nya belum ada maka insert data dari schedule
      if (!$achievement) {
        // Ambil tanggal berdasarkan sekarang
        $where = array(
          "date"    => $current['date'],
          "shift"   => $current['shift'],
        );

        $schedule_data = $this->M_achievement_welding->get_data_schedule($where);

        // Ambil data yang sudah ada
        $existing_data = $this->M_achievement_welding->get_existing_data($where);

        $new_data = [];
        foreach ($schedule_data as $key => $value) {
          // Buat identifier unik berdasarkan primary key
          $current_identifier = $value->date . '|' . $value->shift . '|' . $value->line_id . '|' . $value->urut_plan . '|' . $value->part_number;

          // Jika identifier ini tidak ada di existing_data, tambahkan ke $new_data
          $existing_identifiers = array_column($existing_data, 'unique_identifier');
          if (!in_array($current_identifier, $existing_identifiers)) {
            $value->user_create = 'Schedule';
            $value->create_date = date("Y-m-d H:i:s");
            $value->user_open = null;
            $new_data[] = $value;
          }
        }

        // Hanya insert jika ada data baru
        if (!empty($new_data)) {
          $this->M_achievement_welding->insert_batch($new_data);
        }
      }

      // jika data ada tampilkan data achievement
      $patan = $this->M_achievement_welding->get_display($this->get('date'), $this->get('shift'), $this->get('line'));
      $output = [];
      $patan = $patan ? $patan : [];
      foreach ($patan as $value) {
        $row = new \stdClass();
        $row->patan = $value->patan;
        $row->line_id = $value->line_id;
        $row->detail = [];
        $row->attendance = [];
        $output[$value->line_id] = $row;
      }
      foreach ($patan as $value) {
        array_push($output[$value->line_id]->detail, $value);
        $unset = ['patan', 'shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
        foreach ($unset as $v) {
          unset($value->$v);
        }
      }
      $attendance = $this->M_achievement_welding->get_data_attendance($this->get('date'), $this->get('shift'), $this->get('line'));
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
    $this->auth('Production.Create.AchievementWelding');
    if (count($this->post('part_number'))) {
      $urut = 1;
      $new = 1;
      // eliminasi array yang kosong
      $filteredArray = array_filter($this->post('part_number'));

      $resultArray = array_values($filteredArray);
      if ($resultArray) {
        foreach ($resultArray as $key => $value) {
          if ($this->post('part_number')[$key]) {
            $date = $this->post('date');
            $shift = $this->post('shift');
            $line_id = $this->post('line_id');
            $where = array(
              "date"    => $date,
              "shift"   => $shift,
            );
            $schedule = $this->M_achievement_welding->cek_schedule($where);

            //Data Display Line
            $keterangan = $this->post('part_number')[$key] . " " . $this->post('keterangan_actual')[$key];
            $user_create = $this->M_achievement_welding->get_user_create($date, $shift, $line_id,  $new);
            $create_date = $this->M_achievement_welding->get_create_date($date, $shift, $line_id,  $new);
            if (!$create_date) {
              $line_nama = $line_id;
              $urut_last = $this->M_achievement_welding->get_last_urut($line_nama, $date, $shift);
              $urut_new = $urut_last + 1;
            }
            $hadir      = explode(',', $this->post('hadir'));
            $izin       = explode(',', $this->post('izin'));
            $sakit      = explode(',', $this->post('sakit'));
            $ganti_hari = explode(',', $this->post('ganti_hari'));

            $id = str_replace("-", "", $date) . '-' . $shift . '-' . str_replace("-", "", $line_id) . '-' . $new;
            $data_update = array(
              'id'                    => $id,
              'time_shift'            => $shift == '1' ? $date . ' ' . '07:15:00' : $date . ' ' . '20:00:00',
              'urut_plan'             => !$create_date ? $urut_new : $this->post('urut_plan')[$key],
              'patan'                 => $schedule->patan,
              'additional'            => $this->post('additional')[$key] == 'Add' ? '1' : ($this->post('additional')[$key] == 'LJ' ? '2' : ($this->post('additional')[$key] == 'TP' ? '3' : $this->post('additional')[$key])),
              'part_number'           => $this->post('part_number')[$key],
              'total_process'         => $this->post('total_process')[$key],
              'tpt'                   => $this->post('tpt')[$key] == '0' && !$this->post('is_tandem')[$key] ? $this->post('tpt_actual')[$key] : $this->post('tpt')[$key],
              'lotsize'               => $this->post('lotsize')[$key],
              'status_plan'           => $this->post('status_plan')[$key],
              'stroke_plan'           => $this->post('stroke_plan')[$key],
              'status'                => 'FP',
              'dandori_plan'          => $this->post('dandori_plan')[$key],
              'uph_plan'              => $this->post('uph_plan')[$key],
              'tpt_actual'            => $this->post('tpt_actual')[$key],
              'finish_actual'         => $this->post('finish_actual')[$key],
              'lotsize_actual'        => $this->post('lotsize_actual')[$key]  == ''? null : $this->post('lotsize_actual')[$key],
              'stroke_act'            => $this->post('stroke_act')[$key]  == ''? null : $this->post('stroke_act')[$key],
              'repair'                => $this->post('repair')[$key] == ''? null : $this->post('repair')[$key],
              'reject'                => $this->post('reject')[$key] == ''? null : $this->post('reject')[$key],
              'dandori'               => $this->post('dandori')[$key] == ''? null : $this->post('dandori')[$key],
              'dt_machines'           => $this->post('dt_machines')[$key] == ''? null : $this->post('dt_machines')[$key],
              'dt_jig'                => $this->post('dt_jig')[$key] == ''? null : $this->post('dt_jig')[$key],
              'dt_other'              => $this->post('dt_other')[$key] == ''? null : $this->post('dt_other')[$key],
              'dt_wip'                => $this->post('dt_wip')[$key] == ''? null : $this->post('dt_wip')[$key],
              'dt_total'              => $this->post('total_dt')[$key],
              'idletime'              => $this->post('idletime')[$key]  == ''? null : $this->post('idletime')[$key],
              'is_running'            => $this->post('is_running')[$key],
              'is_next'               => $this->post('is_next')[$key],
              'information'           => $this->post('keterangan_actual')[$key] ? $keterangan : "",
              'uph_act'               => $this->post('uph')[$key],
              'is_tandem'             => $this->post('is_tandem')[$key] ? "1" : "0",
              'user_create'           => !$user_create ? $this->user_data->username : $user_create,
              'create_date'           => !$create_date ? date("Y-m-d H:i:s") : $create_date,
              'user_update'           => $this->user_data->username,
              'update_date'           => date("Y-m-d H:i:s")
            );


            $where_information = array(
              'achievement_id'        => $id
            );
            if (!empty($this->post('keterangan_plan')[$key])) {
              $id_information = $this->M_achievement_welding->check_id($this->post('keterangan_plan')[$key], 'plan');
              $data_plan_information = array(
                'achievement_id'        => $id,
                'information_id'           => $id_information,
              );
              if ($this->M_achievement_welding->check_exist_information($data_plan_information, $where_information, null, 'plan')) {
                // Jika sudah ada, lakukan pembaruan data
                $this->M_achievement_welding->update_data_information($data_plan_information, null, $where_information, null, 'plan');
              } else {
                // Jika belum ada, lakukan penyisipan data baru
                $this->M_achievement_welding->insert_data_information($data_plan_information, null, $where_information, null, 'plan');
              }
            } else {
              // Jika keterangan_plan kosong/null, hapus data terkait
              $where_information = array(
                'achievement_id' => $id,
                // Tambahkan kriteria lainnya jika diperlukan
              );
              $this->M_achievement_welding->delete_data_information($where_information, 'plan');
            }

            if (!empty($this->post('keterangan_actual')[$key])) {
              $id_information = $this->M_achievement_welding->check_id($this->post('keterangan_actual')[$key], 'actual');
              $data_actual_information = array(
                'achievement_id'        => $id,
                'information_id'           => $id_information,
              );
              if ($this->M_achievement_welding->check_exist_information($data_actual_information,  $where_information, null, 'actual')) {
                $this->M_achievement_welding->update_data_information($data_actual_information, null, $where_information, null, 'actual');
              } else {
                $this->M_achievement_welding->insert_data_information($data_actual_information, null, $where_information, null, 'actual');
              }
            }

            if (!empty($this->post('ket_repair')[$key]) || !empty($this->post('ket_reject')[$key])) {
              $data_quality_information = array(
                'achievement_id'        => $id,
                'repair'                => $this->post('ket_repair')[$key],
                'reject'                => $this->post('ket_reject')[$key],
              );
              if ($this->M_achievement_welding->check_exist_information($data_quality_information,  $where_information, null, 'quality')) {
                $this->M_achievement_welding->update_data_information($data_quality_information, null, $where_information, null, 'quality');
              } else {
                $this->M_achievement_welding->insert_data_information($data_quality_information, null, $where_information, null, 'quality');
              }
            }

            if (!empty($this->post('ket_dt_machines')[$key]) || !empty($this->post('ket_dt_jig')[$key]) || !empty($this->post('ket_dt_other')[$key]) || !empty($this->post('ket_dt_wip')[$key])) {
              $data_downtime_information = array(
                'achievement_id'        => $id,
                'machine'               => $this->post('ket_dt_machines')[$key],
                'jig'                   => $this->post('ket_dt_jig')[$key],
                'others'                => $this->post('ket_dt_other')[$key],
                'wip'                   => $this->post('ket_dt_wip')[$key],
              );
              if ($this->M_achievement_welding->check_exist_information($data_downtime_information,  $where_information, null, 'dt')) {
                $this->M_achievement_welding->update_data_information($data_downtime_information, null, $where_information, null, 'dt');
              } else {
                $this->M_achievement_welding->insert_data_information($data_downtime_information, null, $where_information, null, 'dt');
              }
            }

            $where = array(
              "date"    => $date,
              "shift"   => $shift,
              "line_id" => $line_id,
              "urut"    => $new++,
            );
            $data_insert = array_merge($data_update, $where);
            $update = $this->M_achievement_welding->update_data_achievement($data_insert);
          }

          if ($update) {
            $response = [
              'success'  => true,
              'messages' => "Data has been saved",
              'additional_info' => ''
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
            $id_roles = $this->M_achievement_welding->check_id_att($key);
            $data_attendance = array(
              'id_role'  => $id_roles,
              'standard'          => $this->post('standard') ? $this->post('standard')[$key] : 0,
              'present'           => $this->post('present') ? $this->post('present')[$key] : 0,
              'sick'              => isset($sicks[$key]) ? $sicks[$key] : 0,
              'leave'             => isset($leaves[$key]) ? $leaves[$key] : 0,
              'user_created'      => $this->user_data->username,
              'created_at'        => date("Y-m-d H:i:s"),
            );

            $data_attendance = array_merge($where, $data_attendance);
            unset($data_attendance['urut']);

            $this->M_achievement_welding->store_data_attendance($data_attendance);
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

  public function close_refresh_put()
  {
    $where = array(
      "date"    => $this->put('date'),
      "shift"   => $this->put('shift'),
      "user_open" => $this->put('user_open'),
    );
    $data_update = array(
      "is_open"    => '0',
      'user_open' => null,
    );
    $this->M_achievement_welding->update_data($data_update, null, $where);
  }

  public function check_get()
  {

    $where = array(
      "date"    => $this->get('date'),
      "shift"   => $this->get('shift'),
      "line_id" => $this->get('line_id'),
    );
    $output = $this->M_achievement_welding->get_form($where);
    $user = $this->M_achievement_welding->get_user($where);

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

  public function open_put()
  {
    $this->auth('Production.Create.AchievementWelding');
    $where = array(
      "date"    => $this->put('date'),
      "shift"   => $this->put('shift'),
      "line_id" => $this->put('line_id'),
    );
    $data_update = array(
      "is_open"    => '1',
      'user_open' => $this->user_data->fullname,
    );
    $output = $this->M_achievement_welding->get_form($where);
    if ($output == 0) {
      $this->M_achievement_welding->update_data($data_update, null, $where);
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
      'user_open' => null,
    );
    $this->M_achievement_welding->update_data($data_update, null, $where);
  }

  public function start_running_put()
  {
    $where = array(
      "date"        => $this->put('date'),
      "shift"       => $this->put('shift'),
      "line_id"     => $this->put('line_id'),
      "part_number" => $this->put('part_number'),
      "urut_plan"   => $this->put('urut_plan'),
    );
    $data_update = array(
      "is_running"    => '1',
      "is_next"    => '0',
    );
    $data_insert = $this->M_achievement_welding->update_data($data_update, null, $where);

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
      "date"        => $this->put('date'),
      "shift"       => $this->put('shift'),
      "line_id"     => $this->put('line_id'),
      "part_number" => $this->put('part_number'),
      "urut_plan"   => $this->put('urut_plan'),
    );
    $data_update = array(
      "is_running"    => '0',
    );
    $data_insert = $this->M_achievement_welding->update_data($data_update, null, $where);

    if ($data_insert) {
      $response = [
        'success'  => true,
        'messages' => "Item Stop",
      ];
    }
    $this->set_response($response, REST_Controller::HTTP_OK);
  }

  public function start_process_put()
  {
    $where = array(
      "date"        => $this->put('date'),
      "shift"       => $this->put('shift'),
      "line_id"     => $this->put('line_id'),
      "part_number" => $this->put('part_number'),
      "urut_plan"   => $this->put('urut_plan'),
    );
    $data_update = array(
      "is_next"    => '1',
      "is_running"    => '0',
    );
    $data_insert = $this->M_achievement_welding->update_data($data_update, null, $where);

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
      "date"        => $this->put('date'),
      "shift"       => $this->put('shift'),
      "line_id"     => $this->put('line_id'),
      "part_number" => $this->put('part_number'),
      "urut_plan"   => $this->put('urut_plan'),
    );
    $data_update = array(
      "is_next"    => '0',
    );
    $data_insert = $this->M_achievement_welding->update_data($data_update, null, $where);

    if ($data_insert) {
      $response = [
        'success'  => true,
        'messages' => "Next Process Finish",
      ];
    }
    $this->set_response($response, REST_Controller::HTTP_OK);
  }

  public function move_put()
  {
    $move = $this->M_achievement_welding->move($this->put());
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

  public function display_refresh_get()
  {
    // ambil shift 
    $current = array(
      'date'  => $this->get('date'),
      'shift' => $this->get('shift'),
    );
    $output =  new \stdClass();
    $detail = $this->M_achievement_welding->get_display($current['date'], $current['shift'], $this->get('line'));
    $output->detail = $detail;
    $output->line_id = $this->get('line');
    $response = array(
      'status' => true,
      'data' => $output
    );
    $this->set_response($response, REST_Controller::HTTP_OK);
  }

  public function data_delete()
  {
    $delete = $this->M_achievement_welding->delete_data($this->delete());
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

  public function report_post()
  {
    $data = $this->security->xss_clean($_POST);
    $where = array(
      'main.date >= ' => $data['start'],
      'main.date <= ' => $data['end'],
    );
    $response = $this->M_achievement_welding->get_item(null, null, $where);
    $this->set_response($response ? $response : [], REST_Controller::HTTP_OK);
  }

  public function report_get()
  {
    $output = [];
    if ($this->get('start')) {
      $where = array(
        'date >= ' => $this->get('start'),
        'date <= ' => $this->get('end'),
      );
      $data = $this->M_achievement_welding->get_item(null, null, $where);
      if (isset($data)) {
        $this->config->load('general', FALSE, TRUE);
        $this->load->library('simple_excel');
        $start_date = date('d-m-Y', strtotime($this->get('start')));
        $end_date = date('d-m-Y', strtotime($this->get('end')));

        $filename = ($start_date !== $end_date)
          ? "Achievement Welding {$start_date} - {$end_date}"
          : "Achievement Welding {$start_date}";
        $config = [
          'data' => $data,
          'filename'     => "$filename",
          'sheet_tilte'  => "Achievement",
          'table_header' => [
            'data' => [
              'date'               => 'Date',
              'shift'              => 'Shift',
              'additional_text'    => 'Patan',
              'line_id'            => 'Line',
              'status_plan'        => 'Status Plan',
              'part_number'        => 'Part Number',
              'status_plan'        => 'Status Plan',
              'stroke_plan'        => 'Stroke Plan',
              'lotsize'            => 'Qty Finish Plan',
              'tpt'                => 'TPT Plan',
              'uph_plan'           => 'UPH Plan',
              'keterangan'         => 'Keterangan Planning',
              'stroke_actual'      => 'Stroke Actual',
              'lotsize_actual'     => 'Qty OK Actual',
              'repair'             => 'Qty Repair',
              'ket_repair'         => 'Keterangan Repair',
              'reject'             => 'Qty Reject',
              'ket_reject'         => 'Keterangan Reject',
              'total_lotsize'      => 'Qty Finish Actual',
              'status'             => 'Status',
              'idletime'           => 'Idletime',
              'dandori'            => 'Dandori',
              'dt_machines'        => 'Downtime Machines',
              'ket_dt_machines'    => 'Keterangan Downtime Machines',
              'dt_jig'             => 'Downtime Jig',
              'ket_dt_jig'         => 'Keterangan Downtime JIG',
              'dt_other'           => 'Downtime Other',
              'ket_dt_other'       => 'Keterangan Downtime Other',
              'dt_wip'             => 'Downtime Bahan',
              'ket_dt_wip'         => 'Keterangan Downtime Bahan',
              'dt_total'           => 'Total Downtime',
              'tpt_actual'         => 'TPT Actual',
              'uph_act'            => 'UPH Actual',
              'keterangan_all'     => 'Keterangan',
              'total_standard'     => 'Total Standard',
              'total_present'      => 'Total Hadir',
              'total_leave'        => 'Total Izin',
              'total_sick'         => 'Total Sakit',
            ],
            'ignore' => [],
            'is_not_numeric' => ['finish_actual', 'shift', 'urut', 'is_tandem', 'tpt', 'stroke_actual', 'status_plan', 'tpt_actual', 'status', 'stroke_plan', 'lotsize', 'lotsize_actual', 'repair', 'reject',  'idletime', 'dandori', 'dt_machines', 'dt_jig', 'dt_other', 'dt_wip', 'dt_total', 'uph', 'total_standard', 'total_present', 'total_leave', 'total_sick', 'combination']
          ],
          'header_tilte' => "$filename",
          'column_width' => [4, 10, 7, 7, 14, 7, 18, 10, 10, 10, 7, 12, 10, 10, 10, 17, 10, 17, 10, 10, 12, 12, 10, 30, 10, 30, 10, 30, 10, 30, 10, 30, 10, 10, 10, 10, 10, 10, 10, 10, 30, 10, 10, 10, 10, 10],
          'order_number' => true,
          'style_title'  => [
            'font' => [
              'bold' => true,
              'size' => 16
            ],
            'alignment' => [
              'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
              'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
              'wrapText' => true, // Mengaktifkan Word Wrap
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

  public function achievement_kanban_wld_get()
  {
    $current = array(
      'date'  => $this->get('date'),
      'shift' => $this->get('shift'),
    );
    $check_schedule = $this->M_achievement_welding->cek_schedule($current);
    $output = [];
    if (!$check_schedule) {
      $response = array(
        'status' => false,
        'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
      );
    } else {

      $patan = $this->M_achievement_welding->get_display_kanban_wld($current['date']);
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

  public function sync_sap_get()
  {
    $this->load->model('M_sap');
    $TAG = 'LKH-WLD';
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
    var_dump($output);
    // $this->M_achievement->update_qty($output);
    // $this->M_achievement->update_qty_lh($output);
  }
  public function achievement_sap_get()
  {
    $this->auth('Production.View.AchievementWelding');
    // Ambil tanggal berdasarkan inputan user
    $current = array(
      'date'  => $this->get('date'),
      'shift' => $this->get('shift'),
    );
    $check_schedule = $this->M_achievement_welding->cek_schedule($current);
    // jika tidak ada tampilkan response
    if (!$check_schedule) {
      $response = array(
        'status' => false,
        'messages' => 'PLANNING PATAN PRODUKSI TANGGAL ' . date("d-m-Y", strtotime($current['date'])) . ' BELUM TERSEDIA.'
      );
    } else {

      // jika data ada tampilkan data achievement
      $patan = $this->M_achievement_welding->get_display_sap($this->get('date'), $this->get('shift'));
      $output = [];
      $patan = $patan ? $patan : [];
      foreach ($patan as $value) {
        $row = new \stdClass();
        $row->patan = $value->patan;
        $row->line_id = $value->line_id;
        $row->detail = [];
        $row->attendance = [];
        $output[$value->line_id] = $row;
      }
      foreach ($patan as $value) {
        array_push($output[$value->line_id]->detail, $value);
        $unset = ['patan', 'shift', 'date', 'line_id', 'create_date', 'user_create', 'user_update'];
        foreach ($unset as $v) {
          unset($value->$v);
        }
      }
      $attendance = $this->M_achievement_welding->get_data_attendance($this->get('date'), $this->get('shift'), $this->get('line'));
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

  public function achievement_sap_post()
  {
    $this->auth('Production.Create.AchievementWelding');
    if (count($this->post('part_number'))) {
      foreach ($this->post('part_number') as $key => $value) {
        if ($this->post('part_number')[$key]) {
          $where = array(
            "date"    => $this->post('date'),
            "shift"   => $this->post('shift'),
            "line_id" => $this->post('line_id'),
          );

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
            "part_number" => $value,
          );
          $update = $this->M_achievement_welding->update_data($data_update, null, $where);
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

  public function tag_ok_get()
  {
    // $this->auth('Production.View.AchievementWelding');
    $where = [
      'part_number' => $this->get('part_number'),
      'date'        => $this->get('create_date'),
      'shift'       => $this->get('shift'),
    ];
    $data_andon = $this->M_achievement_welding->get_data_tag_ok($where);

    $this->set_response($data_andon, REST_Controller::HTTP_OK);
  }

  public function print_tag_ok_put()
  {
    $where = array(
      "date"        => $this->put('date'),
      "shift"       => $this->put('shift'),
      "line_id LIKE"     => $this->put('line_id'),
    );
    $data_update = array(
      'print_date'  =>  date("Y-m-d H:i:s"),
    );
    $update = $this->M_achievement_welding->update_data_tag_ok($data_update, $where);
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
    $this->auth('Production.Create.TagOKWLDADD');

    if ($this->post('part_number')) {
      $where = [
        'part_number' => $this->post('part_number'),
        'date'        => $this->post('date'),
        'shift'       => $this->post('shift'),
      ];
      $data_kanban = $this->M_achievement_welding->get_data_andon($where);

      $data_ifp = $this->M_achievement_welding->get_data_ifp($where['part_number']);
      $qty_kanban = $data_ifp[0]['qty_kbn'];
      $total_kanban = $this->post('lotsize_actual') / $qty_kanban;

      $line_id  = $data_kanban ? $data_kanban[0]['line_id'] : 'OUT';
      $range = 1;
      $last_range = $this->M_welding_schedule->get_last_range($this->post('date'), $this->post('shift'));
      $last_range_tag_ok = $this->M_achievement_welding->get_last_range_tag_ok_kanban($this->put('date'), $this->put('shift'));

      $last_range_tag_ok = (int) substr($last_range_tag_ok, -5);
      // Pilih last_range yang nilainya paling besar
      $max_last_range = max($last_range, $last_range_tag_ok);

      // Ambil 5 digit terakhir
      $last_five_digits = (int) substr($max_last_range, -5);
      for ($i = 1; $i <= $total_kanban; $i++) {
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
        $data_tag = $data_kanban ? $data_kanban : $data_ifp;
        foreach ($data_tag as $value) {
          $uniqid = $this->M_patan->getNextUniqId('tag_ok_wld');
          $id_tag_ok_generated = 'MAJWLD' . date('dmy') . '0' . $where['shift'] . sprintf('%05d', $uniqid);
          $data_tag_ok = array(
            'line_id'     => $line_tag,
            'date'        => $where['date'],
            'shift'       => $where['shift'],
            'status'      => $data_kanban ? 'FP' : 'FP',
            'part_number' => $where['part_number'],
            'range'       => $uniqid,
            'total_tag_ok' => $total_kanban,
            'id_tag_ok'   => $id_tag_ok_generated,
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s"),
            'print_date' => date("Y-m-d H:i:s"),
            'additional' => 'Y'
          );
          $this->M_achievement_welding->insert_data_tag_ok($data_tag_ok);
        }
      }

      $response['success'] = true;
      $response['messages'] = "Print Tag OK";
    } else {
      $response['success'] = false;
      $response['messages'] = "Gagal Print Tag OK";
    }
    $this->set_response($response, REST_Controller::HTTP_OK);
  }
  
  public function print_put()
  {
    $this->auth('Production.Create.TagOKWLD');
    // Cek Kanban
    $id_kanban = $this->M_achievement->get_id_kanban($this->put('id_kanban'));
    if ($id_kanban) {
      // Ambil Master data Kanban
      $data_kanban = $this->M_achievement->get_data_kanban($this->put('id_kanban'));

      // ambil urut terakhir
      $last_range = $this->M_welding_schedule->get_last_range($this->put('date'), $this->put('shift'));
      $last_range_tag_ok = $this->M_achievement_welding->get_last_range_tag_ok_kanban($this->put('date'), $this->put('shift'));
      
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
          'id_label'      =>  "MAJWLD" . date("dmy") . '0' . $this->put('shift') . sprintf('%05d', $last_five_digits),
          "part_number"   => $value->part_number,
          "job_number"    => $value->job_number,
          "identity"      => $value->identity,
          "qty"           => $value->qty_kbn,
          "part_name"     => $value->part_name,
          "page"          => $value->no_kanban,
          "page_of"       => $value->total,
          "status"        => 'WLD',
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

  public function tag_ok_by_id_kanban_get()
  {
    $this->auth('Production.View.TagOKWLD');
    $parameter = json_decode($this->get('parameter_tag'));
    $where = [
      'id_kanban' => $parameter->id_kanban,
    ];
    $data_andon = $this->M_achievement_welding->get_data_tag_ok_by_kanban($where);

    $this->set_response($data_andon, REST_Controller::HTTP_OK);
  }
  public function data_andon_tag_get()
  {
    $parameter = json_decode($this->get('parameter_tag'));
    $where = [
      'part_number' => $this->post('part_number'),
      'date'        => $this->post('date'),
      'shift'       => $this->post('shift'),
    ];
    $data_kanban = $this->M_achievement_welding->get_data_andon($where);

    $this->set_response($data_andon, REST_Controller::HTTP_OK);
  }

  public function download_template_excel_get()
  {
      $this->config->load('general', FALSE, TRUE);
      $this->load->library('simple_excel');
      
      $date = $this->get('date');

      $filename = "Report Achievement Welding";

      $config = [
        'data' => [],
        'filename'     => $filename,
        'sheet_tilte'  => "Report Achievement Welding",
        'table_header' => [
            'data' => [
                'date'         => 'Date',
                'shift'        => 'Shift',
                'line'         => 'Line',
                'patan'        => 'Patan',
                'part_number'  => 'Part Number',
                'stroke'       => 'Stroke',
                'actual'       => 'Actual',
                'tpt'          => 'TPT',
                'uph'          => 'UPH',
                'status_plan'  => 'Status Plan',
                'actual_stroke'=> 'Actual Stroke',
                'repair'       => 'Repair',
                'reject'       => 'Reject',
                'total_actual_lotsize'  => 'Total Lot Size',
                'idletime'     => 'Idletime',
                'dandori'      => 'Dandori',
                'downtime_machine'  => 'Downtime Machine',
                'downtime_jig'  => 'Downtime Jig',
                'downtime_other'  => 'Downtime Other',
                'downtime_bahan'  => 'Downtime Bahan',
                'total_downtime'  => 'Total Downtime',
                'tpt_actual'  => 'Actual TPT',
                'uph_actual'  => 'Actual UPH',
            ],
            'ignore' => [],
            'is_not_numeric' => ['date', 'line', 'patan', 'part_number', 'status_plan']
        ],
        'header_tilte' => $filename,
        'column_width' => [
            5,   // No.
            15,  // date
            10,  // shift
            15,  // line
            15,  // patan
            25,  // part_number
            10,  // stroke
            10,  // actual
            10,  // tpt
            10,  // uph
            15,  // status_plan
            15,  // actual_stroke
            10,  // repair
            10,  // reject
            15,  // total_actual_lotsize
            10,  // Idletime
            10,  // dandori
            15,  // downtime_machine
            15,  // downtime_jig
            15,  // downtime_other
            15,  // downtime_bahan
            15,  // total_downtime
            10,  // tpt_actual
            10,  // uph_actual
        ],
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
                'startColor' => ['argb' => 'c0c0c0'],
            ]
        ],
        'style_header'  => config_item('excel_header_style'),
        'style_content' => config_item('excel_content_style'),
    ];
    $this->simple_excel->create($config);
  }

  public function import_template_excel_post()
  {
    $date = $this->post('date');
    $shift = $this->post('shift');
    if (empty($_FILES['file']['name'])) {
        return $this->response([
            'status'  => false,
            'message' => 'No file uploaded.'
        ], 400);
    }

    $filePath = $_FILES['file']['tmp_name'];

    try {
      $this->load->library('simple_excel');

      $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
      $sheet = $spreadsheet->getActiveSheet();
      $rows = $sheet->toArray();

      $header = array_map('strtolower', $rows[0]);
      unset($rows[1]);

      $data = [];
      foreach ($rows as $rowIndex => $row) {
          if ($rowIndex === 0) continue;
      
          $dateRaw = isset($row[1]) ? $row[1] : '';
          if (is_numeric($dateRaw)) {
              $dateFormatted = Date::excelToDateTimeObject($dateRaw)->format('Y-m-d');
          } else {
              $dateFormatted = date('Y-m-d', strtotime(str_replace('/', '-', $dateRaw)));
          }
      
          $data[] = [
            'date'                 => $dateFormatted,
            'shift'                => isset($row[2]) && trim($row[2]) !== '' ? $row[2] : null,
            'line'                 => isset($row[3]) && trim($row[3]) !== '' ? $row[3] : null,
            'patan'                => isset($row[4]) && trim($row[4]) !== '' ? $row[4] : null,
            'part_number'          => isset($row[5]) && trim($row[5]) !== '' ? $row[5] : null,
            'stroke'               => isset($row[6]) && trim($row[6]) !== '' ? $row[6] : null,
            'actual'               => isset($row[7]) && trim($row[7]) !== '' ? $row[7] : null,
            'tpt'                  => isset($row[8]) && trim($row[8]) !== '' ? $row[8] : null,
            'uph'                  => isset($row[9]) && trim($row[9]) !== '' ? $row[9] : null,
            'status_plan'          => isset($row[10]) && trim($row[10]) !== '' ? $row[10] : null,
            'actual_stroke'        => isset($row[11]) && trim($row[11]) !== '' ? $row[11] : null,
            'repair'               => isset($row[12]) && trim($row[12]) !== '' ? $row[12] : null,
            'reject'               => isset($row[13]) && trim($row[13]) !== '' ? $row[13] : null,
            'total_actual_lotsize' => isset($row[14]) && trim($row[14]) !== '' ? $row[14] : null,
            'idletime'             => isset($row[15]) && trim($row[15]) !== '' ? $row[15] : null,
            'dandori'              => isset($row[16]) && trim($row[16]) !== '' ? $row[16] : null,
            'downtime_machine'     => isset($row[17]) && trim($row[17]) !== '' ? $row[17] : null,
            'downtime_jig'         => isset($row[18]) && trim($row[18]) !== '' ? $row[18] : null,
            'downtime_other'       => isset($row[19]) && trim($row[19]) !== '' ? $row[19] : null,
            'downtime_bahan'       => isset($row[20]) && trim($row[20]) !== '' ? $row[20] : null,
            'total_downtime'       => isset($row[21]) && trim($row[21]) !== '' ? $row[21] : null,
            'tpt_actual'           => isset($row[22]) && trim($row[22]) !== '' ? $row[22] : null,
            'uph_actual'           => isset($row[23]) && trim($row[23]) !== '' ? $row[23] : null,
        ];
        
      }

      $result = $this->M_achievement_welding->getMatchedScheduleFromExcel($data);

      foreach ($result['matched'] as $row) {
        $this->M_achievement_welding->saveOrUpdateAchievement($row);
      }

      $matchedCount = count($result['matched']);
      $notFoundCount = count($result['not_found']);

      if ($notFoundCount === 0) {
          return $this->set_response([
              'success'  => true,
              'messages'  => 'Semua data telah diperbarui',
              'matched'  => $result['matched']
          ], REST_Controller::HTTP_OK);
      }
      
      return $this->set_response([
          'messages'    => 'Terdapat data yang tidak sesuai dengan patan',
          'matched'    => $result['matched'],
          'not_found'  => $result['not_found']
      ], REST_Controller::HTTP_OK);

    } catch (Exception $e) {
        return $this->set_response([
          'status'  => false,
          'messages' => 'Gagal membaca file: ' . $e->getMessage()
      ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }
  }

}
