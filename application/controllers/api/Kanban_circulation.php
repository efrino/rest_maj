<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);

class Kanban_circulation extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model([
            'inventory/M_kanban_circulation',
            'M_sap',
            'inventory/M_achievement',
        ]);
    }

    public function kanban_status_wait_get()
    {
        $this->auth('Production.View.AchievementStamping');

        $line_id = $this->get('line_id');
        $date    = $this->get('date');
        $shift   = $this->get('shift');

        $list_data = $this->M_achievement->get_display_with_machine($date, $shift, $line_id);

        foreach ($list_data as $value) {
            $output = [
                'part_number'   => '',
                'status'        => 1,
                'created_at'    => date("Y-m-d H:i:s"),
                'user_created'  => $this->user_data->username,
            ];

            // Proses part_rh
            if (!empty($value->part_rh)) {
                $response_rh = $this->M_kanban_circulation->get_kanban_wait_sap($value->part_rh);
                $response_rh = json_decode($response_rh);

                if ($response_rh->success) {
                    $sap_rh = isset($response_rh->data) ? $response_rh->data : [];
                    foreach ($sap_rh->IDKBN as $value_kanban) {
                        $output['part_number']  = $value->part_rh;
                        $output['id_kanban']    = $value_kanban->PKKEY;
                        $output['qty_kanban']    = $sap_rh->ZBEHMG;
                        $this->M_kanban_circulation->insert_kanban_wait($output);
                    }
                }
            }

            // Proses part_lh
            if (!empty($value->part_lh)) {
                $response_lh = $this->M_kanban_circulation->get_kanban_wait_sap($value->part_lh);
                $response_lh = json_decode($response_lh);

                if ($response_lh->success) {
                    $sap_lh = isset($response_lh->data) ? $response_lh->data : [];
                    foreach ($sap_lh->IDKBN as $value_kanban) {
                        $output['part_number']  = $value->part_lh;
                        $output['id_kanban']    = $value_kanban->PKKEY;
                        $output['qty_kanban']   = $sap_lh->ZBEHMG;
                        $this->M_kanban_circulation->insert_kanban_wait($output);
                    }
                }
            }

            $response = [
                'status' => true,
                'messages' => "Data SAP untuk part_rh dan part_lh telah terupdate ke andon",
            ];
            $this->set_response($response, REST_Controller::HTTP_OK);
        }
    }

    public function kanban_status_to_empty_post()
    {
        $this->auth('Production.Create.AchievementStamping');

        $part_rh = $this->post('part_rh');
        $part_lh = $this->post('part_lh');
        $total_kanban = (int) $this->post('total_kanban');

        $responseMessages = [];

        $processPart = function($part_number, $total_kanban) use (&$responseMessages) {
            $kbn_wait = $this->M_kanban_circulation->get_status_kanban($part_number, 'WAIT');
        
            if (!empty($kbn_wait)) {
                $limit = $total_kanban !== null ? min($total_kanban, count($kbn_wait)) : count($kbn_wait);
                for ($i = 0; $i < $limit; $i++) {
                    $id_kanban = $kbn_wait[$i]['id_kanban'];
                    $sap_response = $this->M_kanban_circulation->set_sap_kanban_empty($id_kanban);
                    $this->M_kanban_circulation->update_status_kanban($id_kanban, 'EMPTY');
                }
        
                $responseMessages[] = "Status kanban untuk part $part_number telah diubah menjadi EMPTY sebanyak $limit data.";
            } else {
                $responseMessages[] = "Tidak ada data kanban dengan status WAIT untuk part $part_number.";
            }
        };

        if (!empty($part_rh)) {
            $processPart($part_rh, $total_kanban);
        }

        if (!empty($part_lh)) {
            $processPart($part_lh, $total_kanban);
        }

        if (empty($part_rh) && empty($part_lh)) {
            $this->set_response([
                'status' => false,
                'messages' => "Tidak ada part number yang dikirim.",
            ], REST_Controller::HTTP_OK);
            return;
        }

        $this->set_response([
            'status' => true,
            'messages' => $responseMessages,
        ], REST_Controller::HTTP_OK);
    }

    // public function kanban_status_to_full_post()
    // {
    //     $this->auth('Production.Create.AchievementStamping');
    //     $part_number = $this->post('part_number');

    //     if (!empty($part_number)) {
    //         $kbn_empty = $this->M_kanban_circulation->get_status_kanban($part_number, 'EMPTY');
    //         $qty_ok = (int)$this->post('qty_ok');
    //         $total_qty_kanban = array_sum(array_column($kbn_empty, 'qty_kanban'));

    //         if ($qty_ok > $total_qty_kanban) {
    //             // Jika qty_ok lebih besar dari total kanban, kirimkan respons gagal
    //             $response = [
    //                 'success' => false,
    //                 'messages' => "Qty Ok melebihi total kanban EMPTY.",
    //             ];
    //             $this->set_response($response, REST_Controller::HTTP_OK);
    //         } else if ($qty_ok < $kbn_empty[0]['qty_kanban']) {
    //             // Jika qty_ok lebih kecil dari qty / kanban, kirimkan respons gagal
    //             $response = [
    //                 'success' => false,
    //                 'messages' => "Qty Ok kurang dari QTY / Kanban.",
    //             ];
    //             $this->set_response($response, REST_Controller::HTTP_OK);
    //         } else {

    //             // Menghitung jumlah kanban yang dipilih
    //             $kbn_ok = (int)($qty_ok / $kbn_empty[0]['qty_kanban']);  // Pastikan pembagian bulat
    //             $kbn_selected = array_slice($kbn_empty, 0, $kbn_ok); // Ambil kanban yang dipilih
    //             $kbn_not_selected = array_slice($kbn_empty, $kbn_ok); // Sisa kanban yang tidak dipilih

    //             $error_message = '';

    //             // Proses kanban yang terpilih menjadi full
    //             foreach ($kbn_selected as $value) {
    //                 $response = $this->M_kanban_circulation->set_sap_kanban_full($value['id_kanban']);
    //                 $response = json_decode($response);
    //                 $error_message = $this->M_kanban_circulation->get_error_status_sap($response->message);
    //                 if ($error_message) {
    //                     $response = [
    //                         'status' => false,
    //                         'messages' => $error_message,
    //                     ];
    //                     $this->set_response($response, REST_Controller::HTTP_OK);
    //                 }

    //                 // $this->M_kanban_circulation->update_status_kanban($value['id_kanban'], $where);
    //             }

    //             if (!$error_message) {
    //                 // Setelah proses selesai, kirimkan response sukses
    //                 $response = [
    //                     'success' => true,
    //                     'messages' => "Status kanban has changed to FULL.",
    //                 ];
    //                 $this->set_response($response, REST_Controller::HTTP_OK);
    //             }

    //             // Proses kanban yang tidak terpilih menjadi wait
    //             if ($kbn_not_selected) {
    //                 foreach ($kbn_not_selected as $value) {
    //                     // $response = $this->M_kanban_circulation->set_sap_kanban_wait($value['id_kanban']);
    //                     // $response = json_decode($response);
    //                     // $this->M_kanban_circulation->update_status_kanban($value['id_kanban'], $where);
    //                 }
    //             }
    //         }
    //     } else {
    //         // Jika part_number kosong, kirimkan respons gagal
    //         $response = [
    //             'status' => false,
    //             'messages' => "Part number is empty. Failed to change status.",
    //         ];
    //         $this->set_response($response, REST_Controller::HTTP_OK);
    //     }
    // }

    public function print_e_kanban_put()
    {
        $this->auth('Production.Create.AchievementStamping');
        $qty_oke = (int) $this->put('qty_oke');
        $part_numbers = $this->put('part_number');

        foreach ($part_numbers as $part_number) {
            for ($i = 0; $i < $qty_oke; $i++) {
                $kbn_empty = $this->M_kanban_circulation->get_status_kanban($part_number, 'EMPTY');
                if ($kbn_empty) {
                    $kbn_empty = $kbn_empty[0];

                    $this->M_kanban_circulation->update_status_kanban($kbn_empty['id_kanban'], 'FULL');
                    $responseSAP = $this->M_kanban_circulation->set_sap_kanban_full($kbn_empty['id_kanban']);
                    $responseSAP = json_decode($responseSAP);

                    if (!$responseSAP->success) {
                        $error_message = $this->M_kanban_circulation->get_error_status_sap($responseSAP->message);
                        if ($error_message) {
                            $this->set_response([
                                'status' => false,
                                'success' => false,
                                'messages' => $error_message,
                            ], REST_Controller::HTTP_OK);
                            return;
                        }
                    }

                } else {
                    $this->set_response([
                        'status'    => false,
                        'success'   => false,
                        'messages'  => "Part number $part_number tidak memiliki kanban kosong. Gagal ubah status.",
                    ], REST_Controller::HTTP_OK);
                    return;
                }
            }
        }

        $this->set_response([
            'status'    => true,
            'success'   => true,
            'messages'  => "$qty_oke Status kanban berhasil diubah menjadi FULL.",
        ], REST_Controller::HTTP_OK);
    }


    public function sap_get()
    {
        $this->auth('Production.Create.AchievementStamping');
        $data = [];

        $part_number_param = $this->get('part_number'); // e.g. "71554-I7000,71564-I7000"
        $date = $this->get('date');

        if (!$part_number_param) {
            return $this->set_response([
                'status' => false,
                'message' => 'Parameter part_number tidak ditemukan.'
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        // Ubah string menjadi array
        $part_numbers = array_map('trim', explode(',', $part_number_param));

        $responseAll = [];

        foreach ($part_numbers as $MATNR) {
            $response = $this->M_kanban_circulation->get_data_kanban_sap($MATNR);
            $filtered_date_kbn = $this->M_kanban_circulation->get_data_kbn_date($MATNR, $date);
            $response = json_decode($response);
        
            if ($response && $response->success) {
                $data_kbn = isset($response->data->Z_KBN_DATA) ? $response->data->Z_KBN_DATA : [];
                
                // Ambil list id_kanban dari KBNFULL
                $KBNFULL = $this->M_kanban_circulation->get_data_kbn_date($MATNR, $date);
                $list_id_kanban_full = array_column($KBNFULL, 'id_kanban');
                // Filter data_kbn yang id_kanbannya ada di list_id_kanban_full
                $filtered_kbn = array_filter($data_kbn, function($item) use ($list_id_kanban_full) {
                    return in_array($item->PKKEY, $list_id_kanban_full);
                });
               
        
                if (!empty($filtered_kbn)) {
                    $filtered_kbn = array_values($filtered_kbn);
        
                    $total = count($filtered_kbn);
        
                    foreach ($KBNFULL as $index => $kanban) {
                        $id_kanban = $kanban['id_kanban'];
                        $identity = $kanban['identity'];
        
                        $ms_kanban = $this->M_kanban_circulation->get_data_kanban_additional_sap($id_kanban, $MATNR);
                        $ms_kanban = json_decode($ms_kanban);
        
                        if ($ms_kanban && $ms_kanban->success) {
                            $data_order = isset($ms_kanban->data->Z_KBN_ORDER) ? $ms_kanban->data->Z_KBN_ORDER : [];
                            $order = reset($data_order);
        
                            if ($order && isset($filtered_kbn[$index])) {
                                $filtered_kbn[$index]->AUFNR = $order->AUFNR ?? '';
                                $filtered_kbn[$index]->ZSTATUS = $order->ZSTATUS ?? '';
                                $filtered_kbn[$index]->PKKEY = $id_kanban;
                                $filtered_kbn[$index]->IDENT = $identity;
        
                                // Tambahkan INDEX dan TOTAL
                                $filtered_kbn[$index]->INDEX = $index + 1;
                                $filtered_kbn[$index]->TOTAL = $total;
                                $filtered_kbn[$index]->USERNAME = $this->user_data->username;
                                if (!empty($order->AUFNR)){
                                    $this->M_kanban_circulation->update_prod_order($id_kanban, $order->AUFNR);
                                }
                            }
                        }
                    }
        
                    $data = array_merge($data, $filtered_kbn);
                }
            }
        }        

        return $this->set_response([
            'status' => true,
            'data' => $data
        ], REST_Controller::HTTP_OK);
        
        $this->set_response($data, REST_Controller::HTTP_OK);

        // echo json_encode($output[0]);
    }

    public function scan_ekanban_put()
    {
        $this->auth('Production.Create.ScanBarcodeEkanban');
        $id = $this->put('scan');

        $kbn_full = $this->M_kanban_circulation->get_status_id_kanban($id, 'FULL');

        if (!empty($kbn_full)) {
            $id_kanban = $kbn_full['id_kanban'];

            $res_inuse = $this->M_kanban_circulation->set_kanban_to_inuse($id_kanban);
            $res_inuse = json_decode($res_inuse);

            if (isset($res_inuse->success)) {
                $res_wait = $this->M_kanban_circulation->set_kanban_to_wait($id_kanban);
                $this->M_kanban_circulation->update_status_kanban($id_kanban, 'WAIT');

                $this->set_response([
                    'status' => true,
                    'messages' => "Status kanban berhasil diubah menjadi WAIT.",
                    'sap_response_inuse' => $res_inuse,
                    'sap_response_wait' => json_decode($res_wait)
                ], REST_Controller::HTTP_OK);
                return;
            } else {
                $this->set_response([
                    'status' => false,
                    'messages' => 'Gagal: response SAP tidak valid.',
                    'sap_response_inuse' => $res_inuse
                ], REST_Controller::HTTP_OK);
                return;
            }
        } else {
            $this->set_response([
                'status' => false,
                'messages' => 'Tidak ditemukan kanban dengan status FULL untuk part number terkait.'
            ], REST_Controller::HTTP_OK);
            return;
        }
    }

    public function cancel_e_kanban_put()
    {
        $this->auth('Production.Create.AchievementStamping');
        $qty_oke = (int) $this->put('qty_oke');
        $part_numbers = $this->put('part_number');

        foreach ($part_numbers as $part_number) {
            for ($i = 0; $i < $qty_oke; $i++) {
                $kbn_empty = $this->M_kanban_circulation->get_status_kanban($part_number, 'EMPTY');
                if ($kbn_empty) {
                    $kbn_empty = $kbn_empty[0];

                    $this->M_kanban_circulation->update_status_kanban($kbn_empty['id_kanban'], 'WAIT');
                    $responseSAP = $this->M_kanban_circulation->reset_sap_kanban($kbn_empty['id_kanban']);
                    $responseSAP = json_decode($responseSAP);

                    if (!$responseSAP->success) {
                        $msg = $responseSAP->error_info->message ?? '';

                        if (stripos($msg, 'Sucess di Cancel') !== false) {
                            $responseSAP->success = true;
                        } else {
                            $this->set_response([
                                'status' => false,
                                'messages' => $msg ?: 'Gagal reset SAP tanpa pesan detail.',
                            ], REST_Controller::HTTP_OK);
                            return;
                        }
                    }

                } else {
                    $this->set_response([
                        'status' => false,
                        'messages' => "Part number $part_number tidak memiliki kanban kosong. Gagal ubah status.",
                    ], REST_Controller::HTTP_OK);
                    return;
                }
            }
        }

        $this->set_response([
            'status' => true,
            'messages' => "$qty_oke Status kanban berhasil direset.",
        ], REST_Controller::HTTP_OK);
    }
}
