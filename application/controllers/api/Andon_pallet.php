<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Andon_pallet extends BD_Controller
{
    private $tmp_path = "./tmp/";

    function __construct()
    {
        parent::__construct();
        $this->load->library(array('form_validation', 'upload'));
        $this->load->model(['M_file', 'M_table', 'andon_pallet/M_request_pallet']);
        $this->M_table->set_params('db_andon_pallet', 'trn_request_pallet', 'request_id');
    }
    public function request_pallet_move_put()
    {
        $this->auth('Module.Update.PalletRequest');
        $move = $this->put('move');
        $request_id = $this->put('request_id');

        if (check_is_null($move) || check_is_null($request_id)) {
            $response = [
                'success'  => false,
                'messages' => "Data yang dikirim tidak lengkap",
            ];
            $this->set_response($response, REST_Controller::HTTP_OK);
        } else {
            $moved = false;
            switch ($move) {
                case 'UP':
                    $moved = $this->M_request_pallet->move_up($request_id);
                    break;
                case 'DOWN':
                    $moved = $this->M_request_pallet->move_down($request_id);
                    break;
                default:
                    $moved = false;
                    break;
            }
            if ($moved) {
                $response = [
                    'success'  => true,
                    'messages' => "",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Gagal mengurutkan data",
                ];
            }
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
    }
    public function request_pallet_get()
    {
        $response = $this->M_request_pallet->get_data_request();
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function request_pallet_post()
    {
        $this->auth('Module.Create.PalletRequest');
        $_POST = $this->post();
        $this->M_table->set_params('db_master', 'ms_part_number_pallet', 'id');
        $part_number_pallet_id = $this->post('part_number_pallet_id');
        $response['success'] = false;
        if (check_is_null($part_number_pallet_id)) {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
        $data_part = $this->M_request_pallet->pallet_active_by_id($this->post('part_number_pallet_id'));
        if (is_null($data_part)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $this->form_validation->set_rules('part_number_pallet_id', 'Part Number/Pallet', 'required');
            $this->form_validation->set_rules('qty_request', 'Qty Request', 'required');
            $response = [
                'success'  => true,
                'messages' => "Data kebutuhan {$data_part->pallet_type} untuk {$data_part->part_number} sebanyak {$this->post('qty_request')} sudah tersimpan",
            ];
            if ($this->form_validation->run() != false) {
                $current_time = date("Y-m-d H:i:s");
                $data_insert = array(
                    'line_id'               => 'LNE',
                    'part_number_pallet_id' => strtoupper($this->input->post('part_number_pallet_id')),
                    'qty_request'           => (int)$this->input->post('qty_request'),
                    'status'                => 'O',
                    'create_date'           => $current_time,
                    'user_create'           => $this->user_data->username,
                    '_order'                => time()
                );
                $this->M_table->set_params('db_andon_pallet', 'trn_request_pallet', 'request_id');
                $insert = $this->M_table->insert($data_insert);
                if (!$insert) {
                    $response['success'] = false;
                    $response['messages'] = "Data gagal disimpan";
                }
            } else {
                foreach ($_POST as $key => $value) {
                    $errors[$key] = form_error($key);
                }
                $response = [
                    'success' => false,
                    'messages' => "",
                    'errors' => $errors
                ];
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function request_pallet_put()
    {
        $this->auth('Module.Update.PalletRequest');
        $request_id = $this->put('request_id');
        $status = $this->put('status');
        $response['success'] = false;
        if (!isset($request_id) || $request_id == null || $request_id == '' || !isset($status) || $status == null || $status == '') {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        }
        $data = $this->M_table->get_data_row(['request_id' => $request_id]);
        if (!$this->M_table->count) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            if ($data->status == 'C') {
                $response['messages'] = "Data sudah dikonfirmasi, tidak bisa diproses !!";
                $this->set_response($response, REST_Controller::HTTP_NON_AUTHORITATIVE_INFORMATION);
            } else if ($data->status == 'V') {
                $response['messages'] = "Data sudah dibatalkan, tidak bisa diproses !!";
                $this->set_response($response, REST_Controller::HTTP_NON_AUTHORITATIVE_INFORMATION);
            } else {
                $current_time = date("Y-m-d H:i:s");
                $data_update = array(
                    'status'      => $status,
                    'update_date' => $current_time,
                    'user_update' => $this->user_data->username,
                    '_order'      => time()
                );
                if ($status == 'R') {
                    $qty_actual = $this->put('qty_actual');
                    if (!check_is_null($qty_actual)) {
                        unset($data_update['_order']);
                        $data_update['qty_actual'] = $qty_actual;
                        if ($qty_actual == $data->qty_request) {
                            $data_update['status'] = 'C';
                        }
                    }else{
                        $data_update['start_time'] = $current_time;
                    }
                } elseif ($data->status == 'O' && $status == 'C') {
                    $data_update['qty_actual'] = $data->qty_request;
                    $data_update['start_time'] = $current_time;
                    $data_update['finish_time'] = $current_time;
                    $data_update['duration'] = 0;
                } elseif ($status == 'C') {
                    $duration = get_duration($data->start_time, $current_time);
                    $data_update['qty_actual'] = $data->qty_request;
                    $data_update['finish_time'] = $current_time;
                    $data_update['duration'] = $duration['duration'];
                }
                $update = $this->M_table->update_data($data_update, $request_id);
                if (!$update) {
                    $response['messages'] = "Data gagal diupdate";
                } else {
                    $response['success'] = true;
                    $response['messages'] = "Data berhasil dikonfirmasi";
                }
                $this->set_response($response, REST_Controller::HTTP_OK);
            }
        }
    }

    public function master_pallet_post()
    {
        $this->auth('Module.Create.MasterPallet');
        $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
        $field     = "image";
        $file_name = $this->post('type_pallet');
        if (isset($_FILES[$field])) {
            if ($_FILES[$field]['error'] != 4) {
                $result_upload = $this->M_file->upload_file($this->tmp_path, $file_name, '10240', true, $field, 'png');
                if ($result_upload['error_flag'] == 1) {
                    $response = [
                        'success'  => false,
                        'messages' => $result_upload['message'],
                    ];
                } else {
                    $data_insert = array(
                        'pallet_type'       => strtoupper($this->post('type_pallet')),
                        'document_location' => $result_upload['data']['file_name'],
                        'create_date'       => date("Y-m-d H:i:s"),
                        'user_create'       => $this->user_data->username,
                    );
                    $response = [
                        'success'  => true,
                        'messages' => "Data 'Pallet " . $data_insert['pallet_type'] . "' berhasil disimpan"
                    ];
                    $this->M_file->upload_ftp($result_upload['data']['file_name'], $this->tmp_path, "Document/Pallet/");
                    $insert = $this->M_table->insert($data_insert, ['pallet_type']);
                    if (!$insert) {
                        $response['success'] = false;
                        if (!$this->M_table->exist) {
                            $response['messages'] = "Data 'Pallet " . $data_insert['pallet_type'] . "' gagal disimpan";
                        } else {
                            $response['messages'] = "Data 'Pallet " . $data_insert['pallet_type'] . "' gagal disimpan, sudah tersedia";
                        }
                    }
                }
            } else {
                $response = [
                    'success' => false,
                    'messages' => "",
                    'errors' => [
                        "file_location" => '<div class="text-danger">The Upload File field is required.</div>'
                    ]
                ];
            }
        } else {
            $response = [
                'success'  => false,
                'messages' => "Pilih foto terlebih dahulu",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function master_pallet_edit_post()
    {
        $this->auth('Module.Update.MasterPallet');
        $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
        $pallet_id = $this->post('pallet_id');
        $pallet_type = $this->post('type_pallet');
        $response['success'] = false;
        if (check_is_null($pallet_id) || check_is_null($pallet_type)) {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        }
        $data = $this->M_table->get_data_row(['pallet_id' => $pallet_id]);
        if (!$this->M_table->count) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $field     = "image";
            $file_name = $this->post('type_pallet');
            if (isset($_FILES[$field])) {
                if ($_FILES[$field]['error'] != 4) {
                    $result_upload = $this->M_file->upload_file($this->tmp_path, $file_name, '10240', true, $field, 'png');
                    if ($result_upload['error_flag'] == 1) {
                        $response = [
                            'success'  => false,
                            'messages' => $result_upload['message'],
                        ];
                    } else {
                    }
                } else {
                    $response = [
                        'success' => false,
                        'messages' => "",
                        'errors' => [
                            "file_location" => '<div class="text-danger">The Upload File field is required.</div>'
                        ]
                    ];
                }
                $this->set_response($response, REST_Controller::HTTP_OK);
            }

            $data_update = array(
                'pallet_type'       => strtoupper($this->post('type_pallet')),
                'update_date'       => date("Y-m-d H:i:s"),
                'user_update'       => $this->user_data->username,
            );
            if (isset($result_upload['data']['file_name'])) {
                $data_update['document_location'] = $result_upload['data']['file_name'];
                $this->M_file->upload_ftp($result_upload['data']['file_name'], $this->tmp_path, "Document/Pallet/");
            }
            $response = [
                'success'  => true,
                'messages' => "Data 'Pallet " . $data_update['pallet_type'] . "' berhasil diupdate"
            ];
            $update = $this->M_table->update_data($data_update, $pallet_id, null, ['pallet_type']);
            if (!$update) {
                $response['success'] = false;
                if (!$this->M_table->exist) {
                    $response['messages'] = "Data 'Pallet " . $data_update['pallet_type'] . "' gagal diupdate";
                } else {
                    $response['messages'] = "Data 'Pallet " . $data_update['pallet_type'] . "' gagal diupdate, sudah tersedia";
                }
            }

            $this->set_response($response, REST_Controller::HTTP_OK);
        }
    }
    public function master_pallet_get()
    {
        $this->auth('Module.View.MasterPallet');
        $response = $this->M_request_pallet->get_data_pallet();
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function master_pallet_delete()
    {
        $this->auth('Module.Update.MasterPallet');
        $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
        $pallet_id = $this->delete('pallet_id');
        $response['success'] = false;
        if (check_is_null($pallet_id)) {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $data = $this->M_table->get_data_row(['pallet_id' => $pallet_id]);
            if (!$this->M_table->count) {
                $response['messages'] = "Data yang anda kirim tidak sesuai";
                $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
            } else {
                if ($this->M_request_pallet->update_status_pallet($this->delete('pallet_id'))) {
                    $status = $data->is_active ? 'dinonaktifkan' : ' diaktifkan';
                    $response = [
                        'success'  => true,
                        'messages' => "Data 'Pallet $data->pallet_type' berhasil $status"
                    ];
                    $this->set_response($response, REST_Controller::HTTP_OK);
                } else {
                    $response['messages'] = "Data yang anda kirim tidak sesuai";
                    $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
                }
            }
        }
    }
    public function pallet_picture_get()
    {
        $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
        $data = $this->M_table->get_data_row($_GET);
        if ($this->M_table->count) {
            $file = 'ftp://WEBAPP:ult1m4t3@192.168.10.77/' . config_item('ftp_path') . 'Document/Pallet/' . $data->document_location;
        } else {
            $file = 'ftp://WEBAPP:ult1m4t3@192.168.10.77/Document/Not_Found.pdf';
        }
        // die_data($file);
        // Header Content Type
        header('Content-type: image/png');
        header('Content-Disposition: inline; filename="' . $file . '"');
        header('Content-Transfer-Encoding: binary');
        header('Accept-Ranges: bytes');

        // Read the file
        @readfile($file);
    }

    public function pallet_active_get()
    {
        $response = $this->M_request_pallet->get_data_pallet(isset($_GET) ? $_GET : ['is_active' => '1']);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function master_part_number_pallet_post()
    {
        $this->auth('Module.Create.MasterPartNumberPallet');
        $_POST = $this->post();
        $this->form_validation->set_rules('part_number', 'Part Number', 'required');
        $this->form_validation->set_rules('pallet_id', 'Type Pallet', 'required');
        $this->form_validation->set_rules('capacity', 'Capacity', 'required');
        if ($this->form_validation->run() != false) {
            $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
            $data = $this->M_table->get_data_row(['pallet_id' => $this->input->post('pallet_id')]);
            $response = [
                'success'  => true,
                'messages' => "Data PALLET {$data->pallet_type} untuk {$this->post('part_number')} dengan kapasitas {$this->input->post('capacity')} berhasil disimpan",
            ];
            $current_time = date("Y-m-d H:i:s");
            $data_insert = array(
                'pallet_id'   => strtoupper($this->input->post('pallet_id')),
                'part_number' => strtoupper($this->input->post('part_number')),
                'capacity'    => (int)$this->input->post('capacity'),
                'create_date' => $current_time,
                'user_create' => $this->user_data->username,
            );
            $this->M_table->set_params('db_master', 'ms_part_number_pallet', 'id');
            $insert = $this->M_table->insert($data_insert, ['part_number', 'pallet_id']);
            if (!$insert) {
                $response['success'] = false;
                if (!$this->M_table->exist) {
                    $response['messages'] = "Data gagal disimpan";
                } else {
                    $response['messages'] = "Data gagal disimpan, sudah tersedia";
                }
            }
        } else {
            foreach ($_POST as $key => $value) {
                $errors[$key] = form_error($key);
            }
            $response = [
                'success' => false,
                'messages' => "",
                'errors' => $errors
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function master_part_number_pallet_get()
    {
        $this->auth('Module.View.MasterPartNumberPallet');
        $response = $this->M_request_pallet->get_data_part_number_pallet(isset($_GET) ? $_GET : null);
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function master_part_number_pallet_active_get()
    {
        $this->auth('Module.View.MasterPartNumberPallet');
        $response = $this->M_request_pallet->get_data_part_number_pallet_active();
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function master_part_number_pallet_delete()
    {
        $this->auth('Module.Update.MasterPartNumberPallet');
        $this->M_table->set_params('db_master', 'ms_part_number_pallet', 'id');
        $id = $this->delete('id');
        $response['success'] = false;
        if (check_is_null($id)) {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $data = $this->M_table->get_data_row(['id' => $id]);
            if (!$this->M_table->count) {
                $response['messages'] = "Data yang anda kirim tidak sesuai";
                $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
            } else {
                if ($this->M_request_pallet->update_status_part_number_pallet($id)) {
                    $status = $data->is_active ? 'dinonaktifkan' : ' diaktifkan';
                    $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
                    $data_pallet = $this->M_table->get_data_row(['pallet_id' => $data->pallet_id]);

                    $response = [
                        'success'  => true,
                        'messages' => "Data Part Number $data->part_number dengan Type Pallet $data_pallet->pallet_type berhasil $status"
                    ];
                    $this->set_response($response, REST_Controller::HTTP_OK);
                } else {
                    $response['messages'] = "Data yang anda kirim tidak sesuai";
                    $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
                }
            }
        }
    }


    public function master_part_number_pallet_put()
    {
        $this->auth('Module.Update.MasterPartNumberPallet');
        $this->M_table->set_params('db_master', 'ms_part_number_pallet', 'id');
        $id = $this->put('id');
        $_POST = $this->put();
        $response['success'] = false;
        if (check_is_null($id)) {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
        $data = $this->M_table->get_data_row(['id' => $id]);
        if (!$this->M_table->count) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($this->M_table->sql, REST_Controller::HTTP_OK);
        } else {
            $data_update = array(
                'pallet_id'   => strtoupper($this->input->post('pallet_id')),
                'part_number' => strtoupper($this->input->post('part_number')),
                'capacity'    => (int)$this->input->post('capacity'),
                'update_date' => date("Y-m-d H:i:s"),
                'user_update' => $this->user_data->username,
            );
            $this->M_table->set_params('db_master', 'ms_pallet', 'pallet_id');
            $data_pallet = $this->M_table->get_data_row(['pallet_id' => $this->input->post('pallet_id')]);
            $response = [
                'success'  => true,
                'messages' => "Data Part Number $data->part_number dengan Type Pallet $data_pallet->pallet_type berhasil diupdate"

            ];
            $this->M_table->set_params('db_master', 'ms_part_number_pallet', 'id');
            $update = $this->M_table->update_data($data_update, $id, null, ['part_number', 'pallet_id']);
            if (!$update) {
                $response['success'] = false;
                $response['messages'] = "Data Part Number $data->part_number dengan Type Pallet $data_pallet->pallet_type gagal diupdate";
                if ($this->M_table->exist) {
                    $response['messages'] .= ", sudah tersedia";
                }
            }

            $this->set_response($response, REST_Controller::HTTP_OK);
        }
    }
    public function pallet_active_by_part_number_post()
    {
        $this->auth('Module.View.MasterPartNumberPallet');
        $response = $this->M_request_pallet->pallet_active_by_part_number($this->post('part_number'));
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
