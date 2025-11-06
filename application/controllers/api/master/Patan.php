<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Patan extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_patan', 'inventory/M_achievement']);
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

        $this->load->model('M_sap');
        if (count($this->post())) {
            $data_insert = [];
            $data_tag_ok = [];
            $urut = [];
            $urut_plan = [];
            $urut_tag = [];
            $range = 1;
            $array_period = array_filter($this->post('period'));
            foreach ($this->post('period') as $key => $value) {
                $data = $this->post('part_rh')[$key];
                $params = ['RPT' => 'LKH', 'ACTION' => 'CEK_PART', 'PMATNR' => $data];
                $response1 =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
                $response1 = json_decode($response1);
                if ($this->post('period')[$key]) {
                    $period  = trim($this->post('period')[$key]);
                    $line_id  = trim($this->post('line')[$key]);
                    $patan  = trim($this->post('patan')[$key]);

                    $patan_counts = array_count_values($this->post('patan'));
                    // Temukan nilai patan yang paling banyak muncul (modus)
                    $most_common_patan = array_search(max($patan_counts), $patan_counts);

                    $id =  $period . "-" . $most_common_patan . "-" . $this->post('shift') . "-" . $line_id;
                    $id1 = $period . "-" . $most_common_patan . "-" . $this->post('shift') . "-" . $line_id;

                    if (!isset($urut[$id])) {
                        $urut[$id] = 1;
                        $urut_plan[$id1] = 1;
                    }

                    $date   = $this->post('date');
                    $shift  = $this->post('shift');

                    $data_insert[$key] = array(
                        'id'          => $id . '-' . $urut[$id1],
                        'period'      => $period,
                        'line_id'     => $line_id,
                        'patan'       => $most_common_patan,
                        'additional'  => $patan == 'Add' ? '1' : ($patan == 'LJ' ? '2' : ($patan == 'TP' ? '3' : '0')),
                        'urut'        => $urut[$id],
                        'urut_plan'   => $urut_plan[$id1],
                        'date'        => $date,
                        'shift'       => $shift,
                        'time_shift'  => $shift == '1' ? $this->post('date') . ' ' . '07:15:00' : $this->post('date') . ' ' . '20:00:00',
                        'combination' => $this->post('combination')[$key],
                        'value_combination' => $this->post('value_combination')[$key],
                        'plan_process' => $this->post('plan_process')[$key],
                        'part_rh'     => $this->post('part_rh')[$key],
                        'part_lh'     => $this->post('part_lh')[$key],
                        'stroke_plan' => $this->post('stroke_plan')[$key],
                        'lot_rh'      => $this->post('lot_rh')[$key],
                        'lot_lh'      => $this->post('lot_lh')[$key],
                        'tpt'         => $this->post('tpt')[$key],
                        'gsph'         => $this->post('gsph')[$key],
                        'dandori_plan'         => $this->post('dandori_plan')[$key],
                        'status_plan'     => $this->post('status_plan')[$key],
                        'is_active'   => '1',
                        'user_create' => $this->user_data->username,
                        'create_date' => date("Y-m-d H:i:s")
                    );
                    $urut[$id]++;
                    $urut_plan[$id1]++;
                }

                if ((int)$this->post('stock_sap')[$key] < (int)$this->post('need_qty')[$key]) {
                    $where = array(
                        'date'      => $date,
                        'shift'     => $shift,
                        'line_id'   => $line_id
                    );

                    $data_rm[$key] = array(
                        'part_number'      => $this->post('part_rh')[$key],
                        'part_number_rm'   => $this->post('raw_matnr')[$key],
                        'qty_plan'         => $this->post('lot_rh')[$key],
                        'qty_plan_rm'      => $this->post('need_qty')[$key],
                        'stock_sap'        => $this->post('stock_sap')[$key],
                        'user_create'      => $this->user_data->username,
                        'create_at'      => date("Y-m-d H:i:s")
                    );

                    $data_rm = array_merge($where, $data_rm[$key]);

                    $this->M_patan->insert_log_rm($data_rm);
                }

                // Data Tag OK
                if (isset($this->post('part_rh')[$key])) {
                    $qty_kbn = $this->M_patan->get_qty_kbn($this->post('part_rh')[$key]);

                    if ($qty_kbn > 0) {
                        $total_tag_ok = ceil((int)$this->post('lot_rh')[$key] / $qty_kbn);
                        $id_tag =  $line_id . "-" . $date . "-" . $shift . "-" . $this->post('part_rh')[$key];

                        if (!isset($urut_tag[$id_tag])) {
                            $urut_tag[$id_tag] = 1;
                        }

                        for ($i = 0; $i < $total_tag_ok; $i++) {
                            $uniqid = $this->M_patan->getNextUniqId('tag_ok_press');
                            $id_tag_ok_generated = 'MAJ' . date('dmy') . '0' . $shift . sprintf('%05d', $uniqid);
                            $data_tag_ok = array(
                                'line_id'     => $line_id,
                                'date'        => $date,
                                'shift'       => $shift,
                                'status'       => $this->post('status_plan')[$key],
                                'part_number' => $this->post('part_rh')[$key],
                                'range'       => $uniqid,
                                'total_tag_ok' => $total_tag_ok,
                                'id_tag_ok'   => "MAJ" . date("dmy") . '0' . $shift . sprintf('%05d', $range),
                                'user_create' => $this->user_data->username,
                                'create_date' => date("Y-m-d H:i:s")
                            );
                            $range++;
                            $urut_tag[$id_tag]++;

                            $this->M_patan->insert_data_tag_ok($data_tag_ok);
                        }
                    }
                }

                if (isset($this->post('part_lh')[$key])) {
                    $qty_kbn = $this->M_patan->get_qty_kbn($this->post('part_lh')[$key]);

                    if ($qty_kbn > 0) {
                        $total_tag_ok = ceil((int)$this->post('lot_lh')[$key] / $qty_kbn);
                        $id_tag =  $line_id . "-" . $date . "-" . $shift . "-" . $this->post('part_lh')[$key];

                        if (!isset($urut_tag[$id_tag])) {
                            $urut_tag[$id_tag] = 1;
                        }

                        for ($i = 0; $i < $total_tag_ok; $i++) {
                            $uniqid = $this->M_patan->getNextUniqId('tag_ok_press');
                            $id_tag_ok_generated = 'MAJ' . date('dmy') . '0' . $shift . sprintf('%05d', $uniqid);
                            $data_tag_ok = array(
                                'line_id'     => $line_id,
                                'date'        => $date,
                                'shift'       => $shift,
                                'status'       => $this->post('status_plan')[$key],
                                'part_number' => $this->post('part_lh')[$key],
                                'range'       => $uniqid,
                                'total_tag_ok' => $total_tag_ok,
                                'id_tag_ok'   => "MAJ" . date("dmy") . '0' . $shift . sprintf('%05d', $range),
                                'user_create' => $this->user_data->username,
                                'create_date' => date("Y-m-d H:i:s")
                            );
                            $range++;
                            $urut_tag[$id_tag]++;

                            $this->M_patan->insert_data_tag_ok($data_tag_ok);
                        }
                    }
                }
                $material = $response1->params->PMATNR;
                if ($response1->message == 'Material Not Found') {
                    $info = 'Material Not Found';
                    $matnr = $material;
                }
            }
            $shift = $this->post('shift');
            $date = $this->post('date');
            $response = $data_insert;

            // Cek data apakah sudah diisi
            $check_data = $this->M_patan->cek_data($shift, $date);
            $check_user = $this->M_patan->cek_user();
            $current = get_current_shift();

            if ($check_data > 0) {
                $response = [
                    'success'  => false,
                    'messages' => "Data Qty Actual sudah terisi, tidak bisa upload patan !!!",
                ];
            } elseif ($shift == 'undefined') {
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
            } elseif ($info == 'Material Not Found') {
                $response = [
                    'success'  => false,
                    'messages' => "$matnr Material Not Found !!!",
                ];
            // } elseif ($check_user && $current['date'] == $date && $current['shift'] == $shift) {
            //     $response = [
            //         'success'  => false,
            //         'messages' => "Form masih dibuka oleh " . $check_user . "!!!",
            //     ];
            } elseif ($info == '') {
                $insert = $this->M_patan->upload_schedule($data_insert, $shift, $date, $current);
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
            'combination' => $this->put('combination'),
            'part_rh'     => $this->put('part_rh'),
            'part_lh'     => $this->put('part_lh'),
            'stroke_plan' => $this->put('stroke_plan'),
            'lot_rh'      => $this->put('lot_rh'),
            'lot_lh'      => $this->put('lot_lh'),
            'tpt'         => $this->put('tpt'),
            'gsph'        => $this->put('gsph'),
            'status_plan'   => $this->put('status_plan'),
            'is_active'   => $this->put('is_active'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_patan->update_data($data_update, null, array('id' => $id, 'urut' => $this->put('urut')));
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
        $this->auth('Master.Create.Patan');
        $period      = trim(str_replace("-", "", $this->post('period')));
        $line_id     = trim($this->post('line_id'));
        $date       = $this->post('date');
        $shift       = $this->post('shift');
        $last_data = $this->M_patan->get_last_data_schedule($shift, $line_id, $date);
        $id          = $period . "-" . $last_data->patan . "-" . $line_id;
        $data_insert = array(
            'id'          => $id,
            'period'      => $period,
            'line_id'     => $line_id,
            'patan'       => $last_data->patan,
            'urut'        => (int)$last_data->urut + 1,
            'urut_plan'   => (int)$last_data->urut + 1,
            'time_shift'  => $this->post('shift') == '1' ? $this->post('date') . ' ' . '07:15:00' : $this->post('date') . ' ' . '20:00:00',
            'date'        => $date,
            'shift'       => $shift,
            'combination' => $this->post('combination'),
            'value_combination' => substr($this->post('combination'), 0, 1),
            'plan_process' => $this->post('plan_process'),
            'part_rh'     => $this->post('part_rh'),
            'part_lh'     => $this->post('part_lh'),
            'stroke_plan' => $this->post('stroke_plan'),
            'lot_rh'      => $this->post('lot_rh'),
            'lot_lh'      => $this->post('lot_lh'),
            'tpt'         => $this->post('tpt'),
            'status_plan' => $this->post('status_plan'),
            'dandori_plan' => $this->post('dandori_plan'),
            'gsph'      => $this->post('gsph'),
            'is_active'   => $this->post('is_active'),
            'user_create' => $this->user_data->username,
            'create_date' => date("Y-m-d H:i:s")
        );
        $insert = $this->M_patan->insert_data_schedule($data_insert);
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

    public function schedule_press_get()
    {
        $this->auth('Master.View.Patan');
        $where = array(
            'date'      => $this->get('date'),
            'line_id'   => $this->get('line'),
            'shift'     => $this->get('shift'),
            'is_active' => "1"
        );
        $output = $this->M_patan->get_schedule(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function schedule_get()
    {
        $current = array(
            'date'  => $this->get('date'),
            'shift' => $this->get('shift'),
        );
        $check_schedule = $this->M_patan->get_schedule(null, null, $current);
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

            $patan = $this->M_patan->get_schedule(null, null, $where);
            $output = [];
            $patan = $patan ? $patan : [];
            foreach ($patan as $value) {
                $output[$value->line_id] = $value->line_id;
            }
            $response = array(
                'status' => true,
                'data' => array_values($output)
            );
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function refresh_get()
    {
        $this->M_patan->refresh_all_client();
    }

    public function fetch_data_irm_get()
    {
        $part_number = $this->get('PMATNR');
        $lot_size = $this->get('EMENG');

        $response = $this->M_patan->data_irm_sap($part_number, $lot_size);

        $output = [];
        if ($response['success']) {
            $output = $response['data']['ISTPOX'] ? $response['data']['ISTPOX'] : [];
        }

        $output[0]['LABST'] = $this->M_patan->data_stock_irm_sap($response['data']['ISTPOX'][0]['IDNRK']);
        

        echo json_encode($output[0], JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    public function data_tag_ok_get()
    {
        $this->auth('Master.View.Patan');
        $parameter = json_decode($this->get('parameter_tag'));
        $where = array(
            'date'  => $parameter->date,
            'shift' => $parameter->shift,
            'line_id' => $parameter->line_id,
            'status' => $parameter->tipe_part,
            'additional' => 'N'
        );

        $output = $this->M_patan->get_tag_ok($where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function data_tag_ok_add_get()
    {
        $parameter = json_decode($this->get('parameter_tag'));
        $limit = ($parameter->lotize_actual / $parameter->qty_kbn);

        // Ambil tanggal dan jam sekarang (tanpa detik)

        $where = array(
            'date'  => $parameter->date,
            'ms_patan_tag_ok.part_number'  => $parameter->part_number,
            'shift' => $parameter->shift,
            'additional' => 'Y',
        );
        $output = $this->M_patan->get_tag_ok($where,$limit);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
