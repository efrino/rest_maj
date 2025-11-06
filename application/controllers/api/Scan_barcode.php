<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Scan_barcode extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model([
        'inventory/M_scan_barcode',
        'inventory/M_print_barcode_lost',
        'inventory/M_shipping',
        'inventory/M_kanban_circulation',
        'M_sap',
        'inventory/M_achievement'
        ]);
    }

    public function index_get()
    {
        $this->auth('Module.View.PrintBarcode');
        $where = array(
            'create_date' => $this->get('create_date')
        );
        $output = $this->M_print_barcode->get_data(null, null, $where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function data_get()
    {
        $this->auth('Module.View.PrintBarcode');
        $output = $this->M_print_barcode->get_item(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function scan_put()
    {
        $data = $this->put('scan');

        $where = array(
            "BISMT"    => $data,
        );
        $job_number = $this->M_scan_barcode->cek_job_number($data);
        $qty = $this->M_scan_barcode->cek_data($data);
        $data_update = array(
            "LABST"    => $qty + 24,
        );

        if ($data == $job_number) {
            $this->M_scan_barcode->update_data($data_update, null, $where);
            $response = [
                'success'  => true,
                'messages' => "Data has been scanned",
            ];
        } elseif ($data !== $job_number) {
            $response = [
                'success'  => false,
                'messages' => "Failed to scan data",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    // Add Data
    public function index_put()
    {
            $data_insert = array(
                'area'       => $this->put('area'),
                'part_number' => $this->put('part_number'),
                'type' =>  $this->put('type'),
                'qty' => $this->put('qty'),
                'date' => date("Y-m-d"),
                'hour' => date("H:i:s"),
            );
            if ($data_insert['area'] == 'undefined' || $data_insert['area'] == '') {
                $response = [
                    'success'  => false,
                    'messages' => "Kolom Area Tidak Boleh Kosong",
                ];
            } elseif ($data_insert['part_number'] == 'undefined' || $data_insert['part_number'] == ''|| $data_insert['part_number'] == 0) {
                $response = [
                    'success'  => false,
                    'messages' => "Part Number / Job Number Tidak Boleh Kosong",
                ];
            } elseif ($data_insert['type'] == 'undefined' || $data_insert['type'] == '') {
                $response = [
                    'success'  => false,
                    'messages' => "Status Part Tidak Boleh Kosong",
                ];
            } else {
                $this->M_scan_barcode->insert_data($data_insert);

                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            }
        
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End Add Data


    public function scan_shipping_put()
    {
        // $this->auth('Module.Create.ScanBarcodeShipping');

        $inputJSON = file_get_contents("php://input");
        $barcode = json_decode($inputJSON, true);
        foreach ($barcode as $key => $value) {
            $buffer_toggle_check = 0; // Default

            //DN ADM
            $kanban_customer = $this->M_scan_barcode->get_kanban_customer($value['kanban_adm']);

            //E-MANIFEST TMMIN KHUSUS T034
            if (!$kanban_customer) {
                $kanban_customer = $this->M_scan_barcode->get_emanifest($value['kanban_adm']);
                if ($kanban_customer) {
                    $buffer_toggle_check = 1; // Tanda bahwa ini dari e-manifest

                    $pn = $kanban_customer->part_number;
                    if (strlen($pn) >= 12) {
                        $kanban_customer->part_number = substr($pn, 0, 5) . '-' . substr($pn, 5, 5) . '-' . substr($pn, 10, 2);
                    }
                }
            }

            //E-MANIFEST TMMIN TMAJ
            if (!$kanban_customer) {
                // Formatkan part number manual: 52141BZ10000 → 52141-BZ100-00
                $formatted_part_number = substr($value['kanban_adm'], 0, 5) . '-' . substr($value['kanban_adm'], 5, 5) . '-' . substr($value['kanban_adm'], 10, 2);
                
                // Simulasikan object seperti hasil query untuk digunakan pada perbandingan part_number
                $kanban_customer = (object)[
                    'part_number' => $formatted_part_number
                ];
                
                $buffer_toggle_check = 1; // Tanda bahwa ini dari part number format e-manifest
            }

            //TAG OK STP
            $tag_ok = $this->M_scan_barcode->get_tag_ok($value['tag_ok']);

            //TAG OK WLD
            if (!$tag_ok) {
                $tag_ok = $this->M_scan_barcode->get_tag_ok_wld($value['tag_ok']);
            }

            //E-KANBAN
            if (!$tag_ok) {
                $tag_ok = $this->M_scan_barcode->get_tag_e_kanban($value['tag_ok']);
            }

            if (strlen($value['kanban_adm']) > 26) {
                $response = [
                    'success'  => false,
                    'messages' => "Anda Tidak Sengaja SCAN 2 KALI !",
                ];
            } elseif (!$kanban_customer) {
                $response = [
                    'success'  => false,
                    'messages' => "No kanban Customer tidak dikenal",
                ];
            } elseif (!$tag_ok) {
                $response = [
                    'success'  => false,
                    'messages' => "No TAG OK tidak dikenal",
                ];
            } elseif ($kanban_customer->is_scan == 1) {
                $response = [
                    'warning'  => false,
                    'messages' => "kanban telah discan",
                ];
            } elseif ($kanban_customer->part_number !== $tag_ok->part_number) {
                $response = [
                    'warning'  => false,
                    'messages' => "Kanban Tidak Cocok",
                ];
            } elseif ($value['kanban_adm'] == null) {
                $response = [
                    'warning'  => false,
                    'messages' => "Masukkan Barcode Kanban",
                ];
            } else {
                // if ($buffer_toggle_check == 1) {
                //     $response = [
                //         'success'  => true,
                //         'messages' => "E-Manifest has been scanned",
                //         'plant' => $kanban_customer->plant
                //     ];
                // } else {
                //     $response = [
                //         'success'  => true,
                //         'messages' => "Barcode has been scanned",
                //         'plant' => $kanban_customer->plant
                //     ];
                // }
                


                $res_inuse = $this->M_kanban_circulation->set_kanban_to_inuse($value['tag_ok']);
                $res_inuse = json_decode($res_inuse);

                if (isset($res_inuse->success)) {
                    $res_wait = $this->M_kanban_circulation->set_kanban_to_wait($value['tag_ok']);
                    $this->M_kanban_circulation->update_status_kanban($value['tag_ok'], 'WAIT');

                    //JIKA MENGGUNAKAN DN SELAIN TMMIN
                    if ($buffer_toggle_check == 0) {
                        $data_update = array(
                            'is_scan'        => '1',
                            'is_finish'        => '1',
                            'scan_time'        => date("Y-m-d H:i:s"),
                        );
                        $where = array(
                            "barcode"    => $value['kanban_adm'],
                        );
                        $this->M_shipping->update_data($data_update, null, $where);
                        $this->M_scan_barcode->update_scan_tag_ok($value['tag_ok']);
                    }
                    

                    $response = [
                        'success'  => true,
                        'messages' => "Scan Success",
                        'part_no' => $kanban_customer->part_number
                    ];

                    // $this->set_response([
                    //     'status' => true,
                    //     'messages' => "Status kanban berhasil diubah menjadi WAIT.",
                    //     'sap_response_inuse' => $res_inuse,
                    //     'sap_response_wait' => json_decode($res_wait)
                    // ], REST_Controller::HTTP_OK);
                    // return;
                } else {
                    $response = [
                        'success'  => false,
                        'messages' => "Scan Failed",
                        'part_no' => $kanban_customer->part_number
                    ];
                    // $this->set_response([
                    //     'status' => false,
                    //     'messages' => 'Gagal: response SAP tidak valid.',
                    //     'sap_response_inuse' => $res_inuse
                    // ], REST_Controller::HTTP_OK);
                    // return;
                }

                
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End Add Data

    public function kanban_get()
    {
        $this->auth('Report.View.ScanBarcodeKanban');
        $output = $this->M_scan_barcode->get_data_kanban(null, null, null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function dn_get()
    {
        $data_dn = $this->M_scan_barcode->check_data_dn($this->get('dn'));

        if (!$data_dn) {
            $response = [
                'success'  => false,
                'messages' => "No DN ADM salah !!!",
            ];
            $this->set_response($response, REST_Controller::HTTP_OK);
        } else {
            foreach ($data_dn as $key => $value) {
                $data_insert = array(
                    'period' => $value->period,
                    'cycle' => $value->cycle,
                    'delivery_date' => $value->delivery_date,
                    'job_number' => $value->job_number,
                    'part_number' => $value->part_number,
                    'qty' => $value->qty,
                    'barcode' => $value->barcode,
                    'plan' => $value->plan,
                    'is_scan' => $value->is_scan,
                    'is_finish' => $value->is_finish,
                    'create_date' => $value->create_date,
                    'update_date' => $value->update_date,
                );
                $this->M_scan_barcode->insert_log($data_insert, null, null);
            }

            $output = $this->M_scan_barcode->get_result_dn($this->get('dn'));
            foreach ($output as $key => $value) {
                $this->set_response($value ? $value : [], REST_Controller::HTTP_OK);
            }
        }
    }

    public function scan_adm_put()
    {
        $this->auth('Module.Create.ScanLabel');

        // Ambil dan potong part number dari 'scan_adm'
        $part_customer = substr($this->put('scan_adm'), 17, 17);

        // Memisahkan string berdasarkan tanda '#' dan mendapatkan NOMODULE
        $kanban_customer = explode('#', $this->put('scan_adm'));
        $module_number = substr($kanban_customer[0], 0, -3);
        $sequence = substr($kanban_customer[3], 1, 2);

        // Mendapatkan CASEMARK dari input 'case_mark'
        $case_mark_qrcode = explode('#', $this->put('case_mark'));
        $case_mark = substr($case_mark_qrcode[0], 0, -3);

        // Ambil barcode dari input 'scan_maj'
        $e_kanban = $this->put('scan_maj');

        $where = [
            'NOMODULE'      => $case_mark,
            'PARTNO'        => $part_customer,
            'BOXNO'         => 'BOX_' . $sequence
        ];

        // Validasi data dengan memanggil model
        $module_check = $this->M_scan_barcode->cek_module($part_customer, $module_number);
        $kanban_check = $this->M_scan_barcode->cek_label_maj($e_kanban);
        $is_scanned = $this->M_scan_barcode->cek_scanned($where);

        // Validasi data dan kirimkan respon yang sesuai
        if ($part_customer === 'undefined') {
            $response = [
                'success'  => false,
                'messages' => "Scan Kanban ADM terlebih dahulu !!!",
            ];
        } elseif (!$kanban_check) {
            $response = [
                'success'  => false,
                'messages' => "E Kanban Salah !!!",
            ];
        } elseif ($is_scanned) {
            $response = [
                'success'  => false,
                'messages' => "Kanban Pernah discan !!!",
            ];
        } elseif ($kanban_check->part_number !== $part_customer) {
            $response = [
                'success'  => false,
                'messages' => "Kanban tidak cocok !!!",
            ];
        } elseif ($module_number !== $case_mark) {
            $response = [
                'success'  => false,
                'messages' => "Module Number tidak cocok dengan Case Mark !!!",
            ];
        } elseif ($module_number !== $module_check->NOMODULE) {
            $response = [
                'success'  => false,
                'messages' => "Module Number tidak ditemukan !!!",
            ];
        } else {
            // Insert data jika semua validasi berhasil
            $this->M_scan_barcode->update_scan($where);

            $output_data = $this->M_scan_barcode->get_data_scanned($part_customer, $kanban_check->so_number);
            $this->set_response($output_data ? $output_data : [], REST_Controller::HTTP_OK);

            $response = [
                'success'  => true,
                'messages' => "Data berhasil discan",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function list_scanned_get()
    {
        $case_mark_qrcode = explode('#', $this->get('case_mark'));
        $case_mark = substr($case_mark_qrcode[0], 0, -3);

        $output = $this->M_scan_barcode->get_data_scanned($case_mark);

        if (!$output) {
            $output = [
                'success'  => false,
                'messages' => "Case Mark tidak dikenali",
            ];
        }
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
