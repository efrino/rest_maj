<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Gsph extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['master/M_gsph']);
    }
    public function index_get()
    {
        $patan = $this->M_gsph->get_data(null, null, $this->get('period2'));
        $output = [];
        // var_dump($patan);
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
        $response = array(
            'status' => true,
            'data' => array_values($output)
        );
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Master.Create.Patan');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('period2') as $key => $value) {
                if ($this->post('period')) {

                    $data_insert[$key] = array(
                        'period'      => trim(str_replace("-", "", $this->post('period'))),
                        'line_id'     => $this->post('line'),
                        'patan'       => $this->post('patan')[$key],
                        'job_number'        => $this->post('job_number')[$key],
                        'part_number'        => $this->post('part_number')[$key],
                        'urut'        => $this->post('urut')[$key],
                        'status'       => $this->post('status')[$key],
                        'tandem'       => $this->post('tandem')[$key],
                        'model'       => $this->post('model')[$key],
                        'op' => $this->post('op')[$key],
                        'main_process' => $this->post('main_process')[$key],
                        'press_line' => $this->post('press_line')[$key],
                        'add_process' => $this->post('add_process')[$key],
                        'press_line2' => $this->post('press_line2')[$key],
                        'forecast' => $this->post('forecast')[$key],
                        'lot_size'     => $this->post('lot_size')[$key],
                        'interval_prod'     => $this->post('interval_prod')[$key],
                        'ct'     => $this->post('ct')[$key],
                        'press_time' => $this->post('press_time')[$key],
                        'dct'      => $this->post('dct')[$key],
                        'downtime'      => $this->post('downtime')[$key],
                        'pt'         => $this->post('pt')[$key],
                        'tpt'         => $this->post('tpt')[$key],
                        'gsph'     => $this->post('gsph')[$key],
                        'stroke'     => $this->post('stroke')[$key],
                        'qty_kbn'     => $this->post('qty_kbn')[$key],
                        'total_palet'     => $this->post('total_palet')[$key],
                        'palet'     => $this->post('palet')[$key],
                        'material'     => $this->post('material')[$key],
                        'user_create' => $this->user_data->username,
                        'create_date' => date("Y-m-d H:i:s")
                    );
                }
                // $material = $response1->params->PMATNR;
                // if($response1->message == 'Material Not Found') {
                //     $info = 'Material Not Found';
                //     $matnr = $material;
                // }
            }
            // var_dump($data_insert);
            $period = $this->post('period');
            $line = $this->post('line');
            $response = $data_insert;
            if ($period == 'undefined') {
                $response = [
                    'success'  => false,
                    'messages' => "Pilih Shift !!!",
                ];
            } elseif ($line == 'undefined') {
                $response = [
                    'success'  => false,
                    'messages' => "Pilih Tanggal Schedule !!!",
                ];
            } else {
                // } elseif ($info == 'Material Not Found') {
                //     $response = [
                //         'success'  => false,
                //         'messages' => "$matnr Material Not Found !!!",
                //     ];
                // } elseif ($info == '') {
                $period = date('Ym');
                // $check_period = $this->M_gsph->cek_period($period);
                // if (!$check_period) {
                // $this->M_gsph->upload_patan($data_insert, $data_detail_machine, $shift, $date);
                // }
                $insert = $this->M_gsph->upload_schedule($data_insert, $period, $line);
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
        $this->auth('Master.Update.GSPH');
        $data_update = array(
            'part_number'  => $this->put('part_number'),
            'status'       => $this->put('status'),
            'op'           => $this->put('op'),
            'main_process' => $this->put('main_process'),
            'forecast'     => $this->put('forecast'),
            'lot_size'     => $this->put('lot_size'),
            'ct'           => $this->put('ct'),
            'press_time'   => $this->put('press_time'),
            'dct'          => $this->put('dct'),
            'downtime'     => $this->put('downtime'),
            'pt'           => $this->put('pt'),
            'tpt'          => $this->put('tpt'),
            'gsph'         => $this->put('gsph'),
            'stroke'       => $this->put('stroke'),
            'qty_kbn'      => $this->put('qty_kbn'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $update = $this->M_gsph->update_data_schedule($data_update, null, array('period' => trim(str_replace("-", "", $this->put('period'))), 'urut' => $this->put('urut'), 'line_id'     => $this->put('line_id'),));
        if ($update) {
            // $this->M_gsph->update_display();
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
        $this->auth('Master.Create.GSPH');
        $period      = trim(str_replace("-", "", $this->post('period')));
        $line_id     = trim($this->post('line_id'));
        $patan       = trim($this->post('patan'));
        $urut = $this->M_gsph->get_urut_data_schedule($period, $line_id, $patan);
        $data_insert = array(
            'period'      => trim(str_replace("-", "", $this->post('period'))),
            'line_id'     => $this->post('line_id'),
            'patan'       => $this->post('line_id'),
            'urut'        => (int)$urut + 1,
            'part_number'  => $this->post('part_number'),
            'status'       => $this->post('status'),
            'op'           => $this->post('op'),
            'main_process' => $this->post('main_process'),
            'forecast'     => $this->post('forecast'),
            'lot_size'     => $this->post('lot_size'),
            'ct'           => $this->post('ct'),
            'press_time'   => $this->post('press_time'),
            'dct'          => $this->post('dct'),
            'downtime'     => $this->post('downtime'),
            'pt'           => $this->post('pt'),
            'tpt'          => $this->post('tpt'),
            'gsph'         => $this->post('gsph'),
            'stroke'       => $this->post('stroke'),
            'qty_kbn'      => $this->post('qty_kbn'),
            'user_create'  => $this->user_data->username,
            'create_date'  => date("Y-m-d H:i:s")
        );
        $insert = $this->M_gsph->insert_data_schedule($data_insert);
        if ($insert) {
            // $this->M_gsph->update_display();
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

    public function glc_post()
    {
        $this->auth('Production.Create.AchievementStamping');
        if ($this->post('part_number')) {
            foreach ($this->post('part_number') as $key => $value) {

                //Data Display Line
                $data_update = array(
                    'period'      => trim(str_replace("-", "", $this->post('period'))),
                    'line_id'     => $this->post('line_id'),
                    'patan'       => $this->post('patan')[$key],
                    'job_number'        => $this->post('job_number')[$key],
                    'part_number'        => trim($this->post('part_number')[$key]),
                    'urut'        => $this->post('urut')[$key],
                    'status'       => $this->post('status')[$key],
                    'tandem'       => $this->post('tandem')[$key],
                    'model'       => $this->post('model')[$key],
                    'op' => $this->post('op')[$key],
                    'main_process' => $this->post('main_process')[$key],
                    'press_line' => $this->post('press_line')[$key],
                    'add_process' => $this->post('add_process')[$key],
                    'press_line2' => $this->post('press_line2')[$key],
                    'forecast' => $this->post('forecast')[$key],
                    'lot_size'     => $this->post('lot_size')[$key],
                    'interval_prod'     => $this->post('interval_prod')[$key],
                    'ct'     => $this->post('ct')[$key],
                    'press_time' => $this->post('press_time')[$key],
                    'dct'      => $this->post('dct')[$key],
                    'downtime'      => $this->post('downtime')[$key],
                    'pt'         => $this->post('pt')[$key],
                    'tpt'         => $this->post('tpt')[$key],
                    'gsph'     => $this->post('gsph')[$key],
                    'stroke'     => $this->post('stroke')[$key],
                    'qty_kbn'     => $this->post('qty_kbn')[$key],
                    'total_palet'     => $this->post('total_palet')[$key],
                    'palet'     => $this->post('palet')[$key],
                    'material'     => $this->post('material')[$key],
                    'user_update'        => $this->user_data->username,
                    'update_date'        => date("Y-m-d H:i:s")
                );
                // var_dump($data_update);
                $urut = $this->post('urut')[$key];
                if ($urut == '') {
                    $line_nama = $this->post('line_id');
                    $patan = $this->post('patan')[$key];
                    $urut_last = $this->M_gsph->get_last_urut($line_nama, $patan);
                    $urut_new = $urut_last + 1;
                }
                $where = array(
                    "line_id" => $this->post('line_id'),
                    'patan'       => $this->post('patan')[$key],
                    'part_number'        => $this->post('part_number')[$key],
                    'job_number'        => $this->post('job_number')[$key],
                    'urut'        => $this->post('urut')[$key],

                );
                if ($urut == '') {
                    $urut_array = array(
                        "urut"    => $urut_new,
                    );
                }
                if ($this->M_gsph->get_data_row($where)) {
                    $update = $this->M_gsph->update_data($data_update, null, $where);
                } else {
                    $data_insert = array_merge($data_update, $where);
                    if ($urut == '') {
                        $data_insert = array_merge($data_insert, $urut_array);
                    }
                    $update = $this->M_gsph->insert($data_insert);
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
        } else {
            $response['success'] = false;
            $response['messages'] = "Data Planning tidak lengkap";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
