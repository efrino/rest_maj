<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);

class Guest_book extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_guest_book']);
    }
    public function index_post()
    {
        // $this->auth('Public.Create.Guest');

        $br      = $this->post('barcode');
        if(strlen($br) == 3) {
            $barcode      = "QCC-QCC2024-".$br;
        } else {
            $barcode = $this->post('barcode');
        }
        // nama, company di cek dari database barcodenya
        $name = $this->M_guest_book->get_name($barcode);
        // var_dump($name);
        $company = $this->M_guest_book->get_company($barcode);
        $cek_data = $this->M_guest_book->cek_data($name);
        $response = $name;
        // var_dump($response, $cek_data);
        $guest_data = [
            'name' => $name,
            'company' => $company,
        ];
        if ($response == true && $cek_data == NULL) {
            $data_insert = array(
                'name'          => $name,
                'company'      => $company,
                'scan_date' => date("Y-m-d H:i:s")
            );
            $insert = $this->M_guest_book->insert($data_insert);
            if ($insert) {
                $response = [
                    'success'  => true,
                    'messages' => "Barcode Berhasil discan",
                    'data'     => $guest_data
                ];
            }
        } elseif ($response == true && !empty($cek_data)) {
            $response = [
                'success'  => false,
                'messages' => "Barcode Telah discan",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Barcode Tidak Terdaftar";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function number_post()
    {
        // $this->auth('Public.Create.Guest');
        
        $br      = $this->post('barcode');
        $barcode      = "ASC-QCC2022-".$br;
        // nama, company di cek dari database barcodenya
        $name = $this->M_guest_book->get_name($barcode);
        // var_dump($name);
        $company = $this->M_guest_book->get_company($barcode);
        $cek_data = $this->M_guest_book->cek_data($name);
        $response = $name;
        // var_dump($response, $cek_data);
        if ($response == true && $cek_data == NULL) {
            $data_insert = array(
                'name'          => $name,
                'company'      => $company,
                'scan_date' => date("Y-m-d H:i:s")
            );
            $insert = $this->M_guest_book->insert($data_insert);
            if ($insert) {
                $response = [
                    'success'  => true,
                    'messages' => "Barcode Berhasil discan",
                ];
            }
        } elseif ($response == true && !empty($cek_data)) {
            $response = [
                'success'  => false,
                'messages' => "Barcode Telah discan",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Barcode Tidak Terdaftar";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    
    public function index_get()
    {
        $output = $this->M_guest_book->get_nama();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function company_get()
    {
        $output = $this->M_guest_book->get_perusahaan();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function hadir_get()
    {
        $output = $this->M_guest_book->get_hadir();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function undangan_get()
    {
        $output = $this->M_guest_book->get_undangan();
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
