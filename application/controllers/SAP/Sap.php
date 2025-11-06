<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Sap extends BD_Controller
{
    // private $config_sap = array();
    function __construct()
    {
        // Construct the parent class
        parent::__construct();
        $this->auth();
        $this->load->model('M_sap');
    }
    public function execute_post()
    {
        $response =  $this->M_sap->getFunctionStock($this->post('function'), $this->post('params'), false);
        die($response);
    }
}
