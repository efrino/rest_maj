<?php

defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Quality_database extends BD_Controller
{
    private $imagepath = "./tmp/";
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload'));
        $this->load->model(['M_file', 'M_table', 'quality/M_data', 'quality/M_material']);
    }

    public function upload_file_post()
    {
        $this->auth();
        $field     = "file";
        $file_name = str_replace('.','',$this->post('part_number'));
        if (isset($_FILES[$field])) {
            if ($_FILES[$field]['error'] != 4) {
                $result_upload = $this->M_file->upload_file($this->imagepath, $file_name, '10240', true, $field, 'pdf');
                if ($result_upload['error_flag'] == 1) {
                    $response = [
                        'success' => false,
                        'messages' => $result_upload['message'],
                    ];
                } else {
                    $data_insert = array(
                        'document_type'     => strtoupper($this->post('document_type')),
                        'part_number'       => strtoupper($this->post('part_number')),
                        'job_number'        => strtoupper($this->post('job_number')),
                        'document_location' => $result_upload['data']['file_name'],
                        'is_active'         => '1',
                        'create_date'       => date("Y-m-d H:i:s"),
                        'user_create'       => $this->post('username'),
                    );
                    $response = [
                        'success' => true,
                        'messages' => "Dokumen " . $data_insert['document_type'] . " berhasil disimpan"
                    ];
                    $this->M_file->upload_ftp($result_upload['data']['file_name'], $this->imagepath, "Document/" . $data_insert['part_number'] . "/" . $data_insert['document_type']);
                    $this->M_table->set_params('db_master', 'ms_document_quality', 'document_id');
                    $insert = $this->M_table->insert($data_insert, ['part_number', 'document_type', 'document_location']);
                    if (!$insert) {
                        $response['success'] = false;
                        if (!$this->M_table->exist) {
                            $response['messages'] = "Dokumen " . $data_insert['document_type'] . " gagal disimpan";
                        } else {
                            $response['messages'] = "Dokumen " . $data_insert['document_type'] . " gagal disimpan, sudah tersedia";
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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function view_get()
    {
        $this->M_table->set_params('db_master', 'ms_document_quality', 'document_id');
        $data = $this->M_table->get_data_row($_GET);
        if ($this->M_table->count) {
            $file = 'ftp://WEBAPP:ult1m4t3@192.168.10.77/Document/' . $this->get('part_number') . '/' . $this->get('document_type') . '/' . $data->document_location;
        } else {
            $file = 'ftp://WEBAPP:ult1m4t3@192.168.10.77/Document/Not_Found.pdf';
        }
        var_dump($file);
        // Header Content Type
        header('Content-type: application/pdf');
        header('Content-Disposition: inline; filename="' . $file . '"');
        header('Content-Transfer-Encoding: binary');
        header('Accept-Ranges: bytes');

        // Read the file
        @readfile($file);
    }
    public function migrasi_file_get()
    {
        // set_time_limit(3600);
        // $this->M_table->set_params('db_master', 'ms_document_quality', 'document_id');
        // $data = $this->M_table->get_data();
        // foreach ($data as $key => $value) {
        //     $this->M_file->upload_ftp($value->document_location, './assets/', "Document/migrasi/" . $value->part_number . "/" . $value->document_type);

        // }
        // $this->set_response($data, 200);

    }

    public function part_number_get()
    {
        $data = $this->M_material->part_number_file();
        $this->set_response($data, $this->M_material->count ? REST_Controller::HTTP_OK : $status = REST_Controller::HTTP_NO_CONTENT);
    }

    public function sync_z_harigami_get()
    {
        $this->load->model('M_sap');
        $response =  $this->M_sap->getFunction("Z_RFC_HARIGAMI", ["RPT" => "QC"], [], false);
        $data_sap = json_decode($response)->data->Z_HARIGAMI;
        // var_dump($data_sap);
        $this->M_table->set_params('db_sap', 'Z_HARIGAMI', 'ZNOID');
        $delete = $this->M_table->delete(["ZNOID <>" => null]);
        if ($delete) {
            $data_response['delete'] = 'Berhasil Delete Data Z_HARIGAMI';
        } else {
            $data_response['delete']  = 'Gagal Delete Data Z_HARIGAMI';
        }
        $insert = $this->M_table->insert_batch($data_sap);
        if ($insert) {
            $data_response['insert']  = 'Berhasil Update Data Z_HARIGAMI';
        } else {
            $data_response['insert'] = 'Gagal Update Data Z_HARIGAMI';
        }

        session_destroy();
        $this->set_response($data_response, 200);
    }

    
    public function sync_z_harigami_rm_get()
    {
        $this->load->model('M_sap');
        $response =  $this->M_sap->getFunction("Z_RFC_HARIGAMI", ["RPT" => "RM"], [], false);
        $data_sap = json_decode($response)->data->Z_HARIGAMI;
        echo json_encode($data_sap);
        //$this->M_table->set_params('db_sap', 'Z_HARIGAMI_WIP', 'ZNOID');
        //$delete = $this->M_table->delete(["ZNOID <>" => null]);
        //if ($delete) {
            //$data_response['delete'] = 'Berhasil Delete Data Z_HARIGAMI';
        //} else {
            //$data_response['delete']  = 'Gagal Delete Data Z_HARIGAMI';
        //}
        //$insert = $this->M_table->insert_batch($data_sap);
        //if ($insert) {
            //$data_response['insert']  = 'Berhasil Update Data Z_HARIGAMI';
        //} else {
           // $data_response['insert'] = 'Gagal Update Data Z_HARIGAMI';
        //}

        //session_destroy();
        //$this->set_response($data_response, 200);
    }

    public function customer_get()
    {
        $data = $this->M_data->customer();

        if (!$data) {
            $this->set_response($data, 204);
        } else {
            $this->set_response($data, 200);
        }
    }

    public function customer_project_get()
    {
        $data = $this->M_data->customer_project();

        if (!$data) {
            $this->set_response($data, 204);
        } else {
            $this->set_response($data, 200);
        }
    }

    public function project_post()
    {
        $project = $this->post('project');
        $doc_type = $this->post('doc_type');
        $data = $this->M_material->finish_part($project, $doc_type);

        if (!$data) {
            $this->set_response($data, 204);
        } else {
            $this->set_response($data, 200);
        }
    }

    public function part_number_post()
    {
        $part_number = $this->post('part_number');
        $doc_type = $this->post('doc_type');
        $data = $this->M_material->part($part_number, $doc_type);

        if (!$data) {
            $this->set_response($data, 204);
        } else {
            $this->set_response($data, 200);
        }
    }


    public function sync_data_get()
    {
        $this->load->model('M_sap');
        $response =  $this->M_sap->getFunction("Z_RFC_HARIGAMI", ["RPT" => "QC"], [], false);
        $data_sap = json_decode($response)->data->Z_HARIGAMI;
        $this->set_response($data_sap, 200);
    }

    public function test_get()
    {
        $data_0 = $this->M_material->fetch_part_number_mother();
        $list_part = [];
        foreach ($data_0 as $k_0 => $level_0) {
            $data_1 = $this->M_material->fetch_part_number_child($level_0->MATNR, 1);
            $list_part_1 = [];
            $last_part_1 = end($data_1);
            foreach ($data_1 as $k_1 => $level_1) {
                $from = $level_1->ZNOID;
                $to = null;
                if ($level_1->ZNOID != $last_part_1->ZNOID) {
                    $to = $data_1[$k_1 + 1]->ZNOID;
                }
                $data_2 = $this->M_material->fetch_part_number_child($level_0->MATNR, 2, $from, $to);
                $list_part_2 = [];
                $last_part_2 = end($data_2);
                //LEVEL 2
                foreach ($data_2 as $k_2 => $level_2) {
                    $from = $level_2->ZNOID;
                    $to = null;
                    if ($level_2->ZNOID != $last_part_2->ZNOID) {
                        $to = $data_2[$k_2 + 1]->ZNOID;
                    }
                    $data_3 = $this->M_material->fetch_part_number_child($level_0->MATNR, 3, $from, $to);
                    $list_part_3 = [];
                    $last_part_3 = end($data_3);
                    //LEVEL 3
                    foreach ($data_3 as $k_3 => $level_3) {
                        $from = $level_3->ZNOID;
                        $to = null;
                        if ($level_3->ZNOID != $last_part_3->ZNOID) {
                            $to = $data_3[$k_3 + 1]->ZNOID;
                        }
                        $data_4 = $this->M_material->fetch_part_number_child($level_0->MATNR, 4, $from, $to);
                        $list_part_4 = [];
                        $last_part_4 = end($data_4);
                        //LEVEL 4
                        foreach ($data_4 as $k_4 => $level_4) {
                            $from = $level_4->ZNOID;
                            $to = null;
                            if ($level_4->ZNOID != $last_part_4->ZNOID) {
                                $to = $data_4[$k_4 + 1]->ZNOID;
                            }
                            $data_5 = $this->M_material->fetch_part_number_child($level_0->MATNR, 5, $from, $to);
                            if (count($data_5)) {
                                $level_4->child = $data_5;
                            }
                            array_push($list_part_4, $level_4);
                        }
                        if (count($list_part_4)) {
                            $level_3->child = $list_part_4;
                        }
                        array_push($list_part_3, $level_3);
                    }
                    if (count($list_part_3)) {
                        $level_2->child = $list_part_3;
                    }
                    array_push($list_part_2, $level_2);
                }
                if (count($list_part_2)) {
                    $level_1->child = $list_part_2;
                }
                array_push($list_part_1, $level_1);
            }
            $level_0->child = $list_part_1;
            array_push($list_part, $level_0);
        }
        $this->set_response($list_part, count($list_part) ? REST_Controller::HTTP_OK : REST_Controller::HTTP_NO_CONTENT);
    }

    ///////////////////////////////////////////////////////////////////////////////FAHMI SANTOSO///////////////////////////////////////////////////////////////////////////////
    
    public function delete_document_part_post()
    {
        $matnr = $this->post('matnr');
        $doc_type = $this->post('docType');

        $delete = $this->M_material->delete_document_part($matnr, $doc_type);

        if ($delete) {
            $this->set_response([
                'status' => true,
                'message' => 'Data berhasil dihapus'
            ], 200);
        } else {
            $this->set_response([
                'status' => false,
                'message' => 'Gagal menghapus data'
            ], 500);
        }

        $this->set_response($data, 200);
    }

    public function export_project_data_get($project, $doc_type)
    {
        $data = $this->M_material->finish_part($project, $doc_type);
        if (!$data) {
            $this->set_response($data, 204);
        } else {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
        
            $sheet->setCellValue('A1', 'MATNR');
            $sheet->setCellValue('B1', 'Is Ready');
            $sheet->setCellValue('C1', 'Sub Parts');
        
            $row = 2;
            foreach ($data as $item) {
                $sheet->setCellValue('A' . $row, $item['matnr']);
                $sheet->setCellValue('B' . $row, $item['is_ready']);
                $sub_parts = implode(', ', array_column($item['sub_parts'], 'matnr'));
                $sheet->setCellValue('C' . $row, $sub_parts);
                $row++;
            }
        
            $filename = 'project_data_' . $project . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
        
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            
            $this->set_response($data, 200);
        }
    }


    public function file_upload_post()
    {
        $this->auth();
        $field     = "file";
        $file_name = str_replace('.', '', $this->post('part_number'));

        if (isset($_FILES[$field])) {
            if ($_FILES[$field]['error'] != 4) {
                $document_type = strtoupper($this->post('document_type'));
                $part_number = strtoupper($this->post('part_number'));

                $existing_document = $this->M_material->get_existing_document($part_number, $document_type);

                if ($existing_document) {
                    $local_path = $this->imagepath . $existing_document->document_location;
                    if (file_exists($local_path)) {
                        unlink($local_path);
                    }

                    $ftp_server = "192.168.10.77";
                    $ftp_user = "WEBAPP";
                    $ftp_pwd = "ult1m4t3";
                    $ftp_conn = ftp_connect($ftp_server) or die("Could not connect to $ftp_server");
                    $login = ftp_login($ftp_conn, $ftp_user, $ftp_pwd);
                    $server_file_path = config_item('ftp_path') . "Document/" . $part_number . "/" . $document_type . "/" . $existing_document->document_location;

                    ftp_delete($ftp_conn, $server_file_path);
                    ftp_close($ftp_conn);

                    $result_upload = $this->M_file->upload_file($this->imagepath, $file_name, '10240', true, $field, 'pdf');
                    if ($result_upload['error_flag'] == 1) {
                        $response = [
                            'success' => false,
                            'messages' => $result_upload['message'],
                        ];
                    } else {
                        $data_update = array(
                            'document_location' => $result_upload['data']['file_name'],
                            'update_date'       => date("Y-m-d H:i:s"),
                            'user_create'       => $this->post('username'),
                        );

                        $this->M_material->update_existing_document($part_number, $document_type, $data_update);

                        $response = [
                            'success' => true,
                            'messages' => "Dokumen " . $document_type . " berhasil diperbarui"
                        ];

                        $this->M_file->upload_ftp($result_upload['data']['file_name'], $this->imagepath, "Document/" . $part_number . "/" . $document_type);
                    }
                } else {
                    $result_upload = $this->M_file->upload_file($this->imagepath, $file_name, '10240', true, $field, 'pdf');
                    if ($result_upload['error_flag'] == 1) {
                        $response = [
                            'success' => false,
                            'messages' => $result_upload['message'],
                        ];
                    } else {
                        $data_insert = array(
                            'document_type'     => $document_type,
                            'part_number'       => $part_number,
                            'job_number'        => strtoupper($this->post('job_number')),
                            'document_location' => $result_upload['data']['file_name'],
                            'is_active'         => '1',
                            'create_date'       => date("Y-m-d H:i:s"),
                            'user_create'       => $this->post('username'),
                        );

                        $response = [
                            'success' => true,
                            'messages' => "Dokumen " . $data_insert['document_type'] . " berhasil disimpan"
                        ];

                        $this->M_file->upload_ftp($result_upload['data']['file_name'], $this->imagepath, "Document/" . $data_insert['part_number'] . "/" . $data_insert['document_type']);
                        $this->M_table->set_params('db_master', 'ms_document_quality', 'document_id');
                        $this->M_table->insert($data_insert, ['part_number', 'document_type', 'document_location']);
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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    ///////////////////////////////////////////////////////////////////////////////FAHMI SANTOSO///////////////////////////////////////////////////////////////////////////////
}
