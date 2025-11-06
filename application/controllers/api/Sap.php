<?php

defined('BASEPATH') or exit('No direct script access allowed');
ini_set('memory_limit', '44M');
class Sap extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->auth();
        $this->load->model('M_sap');
    }
    public function execute_post()
    {
        $response =  $this->M_sap->getFunction($this->post('function'), $this->post('params'), $this->post('set_integer'), false);
        session_destroy();
        die($response);
    }
    public function execute_array_post()
    {
        $data = $this->post('data');
        $response =  $this->M_sap->getFunctionArray($data, false);
        die($response);
    }
    public function execute_2_post()
    {
        $response =  $this->M_sap->getFunctionStock($this->post('function'), $this->post('params'), false);
        die($response);
    }
    public function mobile_execute_post()
    {
        $response =  $this->M_sap->getFunction($this->post('function'), $this->post('params'), $this->post('set_integer'), false);
        $sap = json_encode($response);
        $data = [];
        if ($sap['success']) {
            $table = $this->post('table');
            $data = (isset($sap['data'][$table])) ? $sap['data'][$table] : [];
        }
        die(json_encode($data));
    }
}
