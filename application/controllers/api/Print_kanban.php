<?php
ini_set('max_execution_time', '300');
defined('BASEPATH') or exit('No direct script access allowed');

class Print_kanban extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model('inventory/M_print_kanban');
    }

    public function index_get()
    {
        $this->auth('Module.View.PrintKanban');
        $output = $this->M_print_kanban->get_data_print(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function tag_get()
    {
        // $this->auth('Module.View.PrintBarcode');
        $output = $this->M_print_kanban->get_data_tag(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function sap_get()
    {
        $MATNR = $this->get('part_number');
        $response = $this->M_print_kanban->get_data_now($MATNR);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->Z_KBN_DATA) ? $response->data->Z_KBN_DATA : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
        $data_insert = [];
        foreach ($output as $key => $value) {
            $ms_kanban = $this->M_print_kanban->get_no_kanban($value->PKKEY);

            $ZSTATUS = $this->M_print_kanban->get_status_part($MATNR);
            $ZSTATUS = json_decode($ZSTATUS);
            switch ($ZSTATUS->message) {
                case 'SUBCONT':
                    $status = 'NON GPART';
                    break;
                default:
                    $status = 'GPART';
                    break;
            }
            $data_insert = array(
                'range'          => (int)$value->PKPOS,
                'part_number'    => $value->MATNR,
                'job_number'     => $value->JOBNO,
                'part_name'      => $value->MAKTX,
                'id_kanban'      => $value->PKKEY,
                'no_kanban'      => $ms_kanban ? $ms_kanban['no_kanban'] : 0,
                'qty_kbn'        => $value->QTKBN,
                'qty_pallet'     => $value->QTPLT,
                'type_pallet'    => $value->TYPLT,
                'storage'        => $value->STLOC,
                'car'            => $value->CARMD,
                'customer'       => $value->CUSTM,
                'line'           => $value->ROUT1,
                'line2'          => $value->ROUT2,
                'status'         => $value->ZSTTKBN,
                'status_lock'    => $value->ZSLOCK,
                'zstatus'        => $status,
                'identity'       => $ms_kanban ? $ms_kanban['identity'] : '',
                'check_date'     => date("Y-m-d H:i:s")
            );
            $this->M_print_kanban->insert_data($data_insert);
        }
    }

    public function data_log_get()
    {
        $this->auth('Module.View.PrintKanban');
        $output = $this->M_print_kanban->get_data(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    // Add Data
    public function add_post()
    {
        $this->auth('Module.Create.PrintKanban');
        $data_insert = [];
        foreach ($this->post('id_kanban') as $key => $value) {
            $ms_kanban = $this->M_print_kanban->get_no_kanban($value->PKKEY);
            
            $data_insert = array(
                'range'          => $this->post('range')[$key],
                'part_number'    => $this->post('part_number')[$key],
                'job_number'     => $this->post('job_number')[$key],
                'part_name'      => $this->post('part_name')[$key],
                'id_kanban'      => $this->post('id_kanban')[$key],
                'qty_kbn'        => $this->post('qty_kbn')[$key],
                'qty_pallet'     => $this->post('qty_pallet')[$key],
                'type_pallet'    => $this->post('type_pallet')[$key],
                'storage'        => $this->post('storage')[$key],
                'car'            => $this->post('car')[$key],
                'customer'       => $this->post('customer')[$key],
                'line'           => $this->post('line')[$key],
                'line2'          => $this->post('line2')[$key],
                'is_nc'          => $this->post('tipe'),
                'zstatus'        => $this->post('zstatus')[$key],
                'identity'       => $ms_kanban ? $ms_kanban['identity'] : '',
                'user_create'    => $this->user_data->username,
                'create_date'    => date("Y-m-d H:i:s"),
            );
            $this->M_print_kanban->print_data($data_insert);
        }
    }
    // End Add Data

    // Add Data
    public function print_post()
    {
        $this->auth('Module.Create.PrintKanban');

        $data_insert = array(
            'type'     => $this->post('type'),
            'jarak'     => $this->post('jarak'),
            'barcode'     => $this->post('barcode'),
            'create_date' => date("Y-m-d H:i"),
        );

        $insert = $this->M_print_barcode_lost->insert($data_insert);

        if ($insert) {
            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response = [
                'success'  => false,
                'messages' => "Failed to update data",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End Add Data

    // Add Repeat Print
    public function repeat_post()
    {
        $this->auth('Module.Create.PrintKanban');

        $check = $this->M_print_barcode->check_data();
        // if ($check <= 0) {
        $from = $this->post('from');
        $to = $this->post('to');
        for ($jarak = $from; $jarak <= $to; $jarak++) {
            $type = str_replace(" ", "", $this->post('type'));
            $tipe = $this->post('type');
            $range = $jarak;
            $barcode = 'MAJ' . $type . $range;
            $data_update = array(
                'update_date' => date("Y-m-d H:i"),
            );
            $where = array(
                'type'        => $tipe,
                'jarak'       => $range,
                'barcode'     => $barcode,
            );

            $update = $this->M_print_barcode->update_data($data_update, null, $where);

            if ($update) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Failed to update data",
                ];
            }

            $this->set_response($response, REST_Controller::HTTP_OK);
        }
    }

    public function print_get()
    {
        $this->auth('Module.View.PrintKanban');
        $where = array(
            'update_date' => $this->get('update_date')
        );
        $output = $this->M_print_barcode->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    // End Add Repeat Print

    public function wip_put()
    {
        $this->auth('Production.Create.TagOKSTP');
        $this->M_print_kanban->empty();

        if ($this->put('part_number')) {

            $ms_part = $this->M_print_kanban->get_part($this->put('part_number'));
            $ms_part_wip = $this->M_print_kanban->get_part_wip($this->put('part_number'));
            if ((int)$this->put('qty_pcs') > 1) {
                if ($ms_part_wip) {
                    for ($i = 1; $i <= (((int)$this->put('qty_pcs') / $ms_part->qty_kbn)); $i++) {
                        $last_range = $this->M_print_kanban->get_last_range($this->put('date'), $this->put('shift'));
                        $data_log = array(
                            'date'              => $this->put('date'),
                            'shift'             => $this->put('shift'),
                            'tgl_surat_jalan'   => $this->put('tgl_surat_jalan'),
                            'part_number'       => $this->put('part_number'),
                            'part_name'         => $ms_part->part_name,
                            'job_number'        => $ms_part->job_number,
                            'supplier'          => $ms_part_wip->supplier,
                            'outbond_number'    => $this->put('outbond_number'),
                            'barcode'           => "DNS" . date("dmy") . $this->put('outbond_number') . sprintf('%05d', $last_range + 1),
                            'qty'               => $this->put('qty_pcs'),
                            'qty_kbn'           => $ms_part->qty_kbn,
                            "page"              => $i,
                            "page_of"           => ((int)$this->put('qty_pcs') / $ms_part->qty_kbn),
                            "range"             => $last_range + 1,
                            'user_create'       => $this->user_data->username,
                            'date_print'        => date("Y-m-d H:i:s"),
                        );
                        $this->M_print_kanban->insert_data_temp($data_log);
                        $this->M_print_kanban->insert_wip($data_log);
                    }

                    $response = [
                        'success'  => true,
                        'messages' => "Data has been printed",
                    ];
                } else {
                    $response = [
                        'success'  => false,
                        'messages' => "Data kanban tidak ditemukan",
                    ];
                }
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Masukkan QTY PCS",
                ];
            }
        } else {
            $response = [
                'success'  => false,
                'messages' => "Pilih Part Number !",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function kanban_wip_get()
    {
        // $this->auth('Module.View.PrintBarcode');
        $output = $this->M_print_kanban->get_data_wip(null, null, null);
        $failed = [
            'success'  => false,
            'messages' => "Failed to print data",
        ];
        $this->set_response($output ? $output : $failed, REST_Controller::HTTP_OK);
    }

    public function sync_sap_get()
    {
        $response = $this->M_print_kanban->get_master_data();
        $response = json_decode($response);
        $output = [];

        if ($response->success) {
            $output = isset($response->data->T_KBN) ? $response->data->T_KBN : [];
        }

        $this->set_response($output, REST_Controller::HTTP_OK);
        $data_insert = [];
        
        foreach ($output as $key => $value) {

            $data_insert = array(
                'id_kanban'       => $value->PKKEY,
                'part_number'     => $value->MATNR,
                'part_name'       => $value->MAKTX,
                'job_number'      => $value->BISMT,
                'qty_kbn'         => $value->BEHMG,
                'created_at'      => date("Y-m-d H:i:s")
            );

            $this->M_print_kanban->insert_master_data($data_insert);
        }

        $this->sort_no_kanban_get();
    }

    public function sort_no_kanban_get()
    {
        // Mendapatkan data kanban
        $data_kanban = $this->M_print_kanban->get_master_data_kanban();

        // Mengurutkan data berdasarkan part_number dan id_kanban
        usort($data_kanban, function ($a, $b) {
            if ($a->part_number == $b->part_number) {
                return $a->id_kanban <=> $b->id_kanban;
            }
            return $a->part_number <=> $b->part_number;
        });

        // Variabel untuk melacak no_kanban terakhir untuk setiap part_number
        $current_part_number = null;
        $no_kanban = 0;

        // Memproses dan memperbarui setiap item kanban
        foreach ($data_kanban as $value) {
            // Jika part_number berubah, reset no_kanban ke 1
            if ($current_part_number !== $value->part_number) {
                $current_part_number = $value->part_number;
                $no_kanban = 1;
            } else {
                $no_kanban++;
            }

            // Membuat array data untuk update
            $data_update = array(
                'no_kanban'   => $no_kanban,
                'id_kanban'   => $value->id_kanban,
                'part_number' => $value->part_number,
                'part_name'   => $value->part_name,
                'job_number'  => $value->job_number,
                'qty_kbn'    => $value->qty_kbn,
                'updated_at'  => date("Y-m-d H:i:s")
            );

            // Memperbarui data master kanban
            $this->M_print_kanban->update_master_data($data_update);
        }
    }

    public function index_post()
    {
        $this->auth('Master.Create.Kanban');

        $action = $this->post('action');
        $tipe = $this->post('tipe');
        $matnr = $this->post('part_number');

        $where = array(
            'part_number'  =>  $matnr,
        );

        if ($tipe == 'PRESS') {
            $check = $this->M_print_kanban->get_data_record('ms_part_sap', null, null, $where);
        } else if ($tipe == 'WIP') {
            $check = $this->M_print_kanban->get_data_record('ms_part_wip', null, null, $where);
        } else if ($tipe == 'WELDING') {
            $check = $this->M_print_kanban->get_data_record('ms_part_welding', null, null, $where);
        }

        if ($action == 'Add') {
            if ($check <= 0) {
                $valid_extensions = array("png");
                $extension_photo = str_replace('image/', '', $_FILES['photo']['type']);
                if (in_array($extension_photo, $valid_extensions)) {
                    $photo_location = './../part/' . $matnr . '.' .  $extension_photo;
                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_location);
                } else {
                    $response = [
                        'success'  => false,
                        'messages' => "Invalid file format. Only PNG are allowed",
                    ];
                    $this->set_response($response, REST_Controller::HTTP_OK);
                    return;
                }


                $data_insert = array(
                    'part_number'   => $matnr,
                    'job_number'    => $this->post('job_number'),
                    'is_active'     => 1,
                    'user_create'   => $this->user_data->username,
                    'create_date'   => date("Y-m-d H:i:s")
                );

                if ($tipe == 'PRESS') {
                    $check = $this->M_print_kanban->insert_record('ms_part_sap', $data_insert, null);
                } else if ($tipe == 'WIP') {
                    $check = $this->M_print_kanban->insert_record('ms_part_wip', $data_insert, null);
                } else if ($tipe == 'WELDING') {
                    $check = $this->M_print_kanban->insert_record('ms_part_welding', $data_insert, null);
                }

                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            } else {
                $response = [
                    'warning'  => false,
                    'messages' => "Data already exist",
                ];
            }
        } else {
            if ($_FILES['photo']) {
                $valid_extensions = array("png");
                $extension_photo = str_replace('image/', '', $_FILES['photo']['type']);

                if (in_array($extension_photo, $valid_extensions)) {
                    $photo_location = './../part/' . $matnr . '.' .  $extension_photo;

                    if (file_exists($photo_location)) {
                        rename($photo_location, './../part/' . $matnr . '-old.' . $extension_photo);
                    }

                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_location);
                } else {
                    $response = [
                        'success'  => false,
                        'messages' => "Invalid file format. Only PNG are allowed",
                    ];
                    $this->set_response($response, REST_Controller::HTTP_OK);
                    return;
                }
            }

            $where = array(
                'part_number'  =>  $matnr,
            );

            $data_update = array(
                'job_number'  => $this->post('job_number'),
                'user_update'           => $this->user_data->username,
                'update_date'           => date("Y-m-d H:i:s")
            );

            if ($tipe == 'PRESS') {
                $update = $this->M_print_kanban->update_record('ms_part_sap', $data_update, null, $where);
            } else if ($tipe == 'WIP') {
                $update = $this->M_print_kanban->update_record('ms_part_wip', $data_update, null, $where);
            } else if ($tipe == 'WELDING') {
                $update = $this->M_print_kanban->update_record('ms_part_welding', $data_update, null, $where);
            }

            if ($update) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been updated",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Failed to update data",
                ];
            }
        }


        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
