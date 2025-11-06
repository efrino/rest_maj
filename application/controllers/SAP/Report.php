<?php

defined('BASEPATH') or exit('No direct script access allowed');

use SAPNWRFC\Connection as SapConnection;
use SAPNWRFC\Exception as SapException;

class Report extends BD_Controller
{
    // private $config_sap = array();
    function __construct()
    {
        // Construct the parent class
        parent::__construct();
        $this->auth();
        $this->load->model('M_sap');
    }

    public function lkh_harian_post()
    {
        // $ket = $this->post('ket');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT' => 'LKH',
            // 'KET' => $ket, //{WLD/STP}
        );
        $response =  $this->M_sap->getFunction($function, $params);
        die($response);
    }
    public function quality_reject_post()
    {
        $date = $this->post('date');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT' => 'RQC',
            'ZDATEQC' => $date, //YYYYMMDD
        );
        $response =  $this->M_sap->getFunction($function, $params);
        die($response);
    }
    public function ppc_skm_post()
    {
        extract($this->post());
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT' => 'SKM_EXCEL',
            'ZSKM' => $ZSKM, //NO SKM
            'EBELN' => $EBELN, //NO PO
            'DATE1' => $DATE1, //TGL ORDER 1
            'DATE2' => $DATE2, //TGL ORDER 2
            'DATE3' => $DATE3, //TGL DELIVERY 1
            'DATE4' => $DATE4, //TGL DELIVERY 2
        );
        // die(json_encode($params));
        $response =  $this->M_sap->getFunction($function, $params);
        die($response);
    }
}
