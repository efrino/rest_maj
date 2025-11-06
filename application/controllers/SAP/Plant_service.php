<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Plant_service extends BD_Controller
{
    // private $config_sap = array();
    function __construct()
    {
        // Construct the parent class
        parent::__construct();
        $this->auth();
        $this->load->model('M_sap');
    }
    /* STOCK */
    public function get_stock_post()
    {
        $function = 'Z_RFC_GET_STOCK';
        $params = array(
            'RPT'   => 'GETSTOCK_PS',
        );
        $response =  $this->M_sap->getFunctionStock($function, $params, false);
        die($response);
    }
}
