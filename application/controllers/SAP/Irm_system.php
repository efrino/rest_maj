<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Irm_system extends BD_Controller
{
    // private $config_sap = array();
    function __construct()
    {
        // Construct the parent class
        parent::__construct();
        $this->auth();
        $this->load->model('M_sap');
    }
    /* INCOMING */
    // public function check_coil_barcode_post()
    // {
    //     $ZCOIL = $this->post('ZCOIL');
    //     $ZNIK = $this->post('ZNIK');
    //     $function = 'Z_PROD_WELDING';
    //     $params = array(
    //         'RPT'   => 'GR',
    //         'ZCOIL' => $ZCOIL,
    //         'ZNIK'  => $ZNIK,
    //     );
    //     $response =  $this->M_sap->getFunction($function, $params, false);
    //     die($response);
    // }

    public function update_skm_post()
    {
        $ZNOID = $this->post('ZNOID');
        $ZPIC = $this->post('ZPIC');
        $ZPKKEY = $this->post('ZPKKEY');
        $ZSKM = $this->post('ZSKM');
        $MJAHR = $this->post('MJAHR');
        $ZQTY_GR = (int)$this->post('ZQTY_GR');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'UPD',
            'ZNOID'  => $ZNOID,
            'ZPIC'  => $ZPIC,
            'ZSKM'  => "$ZSKM",
            'PKKEY'  => $ZPKKEY,
            'ZQTY_GR'  => $ZQTY_GR,
            'MJAHR'  => $MJAHR,
        );
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }

    public function fix_gr_post()
    {
        $ZPIC = $this->post('ZPIC');
        $DATE1 = $this->post('DATE1');
        $DATE2 = $this->post('DATE2');
        $ZHEADER = $this->post('ZHEADER');
        $MJAHR = $this->post('MJAHR');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'GR_FIX',
            'ZPIC'  => $ZPIC,
            'DATE1'  => $DATE1, //posting date
            'DATE2'  => $DATE2, //document date
            'ZHEADER'  => $ZHEADER,
            'MJAHR'  => $MJAHR,
        );

        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }

    public function cancel_gr_post()
    {
        $ZNOID = $this->post('ZNOID');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'CANCEL',
            'ZNOID'  => $ZNOID,
        );
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }

    /* SKM */
    public function upload_skm_post()
    {
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'UPLOAD_POST',
        );
        $params = array_merge($params, $this->post());
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }

    /* OUTGOING */
    public function check_tp_post()
    {
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'TP',
        );
        $params = array_merge($params, $this->post());
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }
    public function update_tp_post()
    {
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'UPD_TP',
        );
        $params = array_merge($params, $this->post());
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }
    public function process_tp_post()
    {
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'TP_FIX',
        );
        $params = array_merge($params, $this->post());
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }
    public function cancel_tp_post()
    {
        $ZNOID = $this->post('ZNOID');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'CANCEL_TP',
            'ZNOID'  => $ZNOID,
        );
        $response =  $this->M_sap->getFunction($function, $params, false);
        die($response);
    }

    /* STOCK */
    public function get_stock_post()
    {
        $function = 'Z_RFC_GET_STOCK';
        $params = array(
            'RPT'   => 'GETSTOCK_IRM',
        );
        $response =  $this->M_sap->getFunctionStock($function, $params, false);
        die($response);
    }
    public function get_reprint_post()
    {
        $MBLNR = $this->post('MBLNR');
        $MAHJR = $this->post('MAHJR');

        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT'   => 'REPRINT',
            'MBLNR' => $MBLNR,
            'MAHJR' => $MAHJR,
        );
        $response =  $this->M_sap->getFunctionStock($function, $params, false);
        die($response);
    }
}
