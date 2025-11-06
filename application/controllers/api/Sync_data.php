<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Sync_data extends BD_Controller
{
    
    function __construct()
    {
        parent::__construct();
        $this->load->model(['M_sap', 'M_stock']);
    }
    public function stock_get()
    {
        /* STOCK PS */
        $function = 'Z_RFC_GET_STOCK';
        $params = array(
            'RPT'   => 'GETSTOCK_PS',
        );
        $all_response = [];
        $response_ps =  $this->M_sap->getFunction($function, $params, null, true, false);
        if ($response_ps['success']) {
            $stock = str_replace('"BISMT"','"STOCK":"PS","BISMT"', json_encode($response_ps['data']['T_STOCK4']));
            $all_response = array_merge($all_response, json_decode($stock));
        }

        /* STOCK IFP */
        $function = 'Z_RFC_GET_STOCK';
        $params = array(
            'RPT'   => 'GETSTOCK',
        );
        $response_ifp =  $this->M_sap->getFunction($function, $params, null, true, false);
        if ($response_ifp['success']) {
            $stock = str_replace('"BISMT"','"STOCK":"IFP","BISMT"', json_encode($response_ifp['data']['T_STOCK4']));
            $all_response = array_merge($all_response, json_decode($stock));
        }
        var_dump($all_response);
        /* STOCK IRM */
        $function = 'Z_RFC_GET_STOCK';
        $params = array(
            'RPT'   => 'GETSTOCK_IRM',
        );
        $response_irm =  $this->M_sap->getFunction($function, $params, null, true, false);
        if ($response_irm['success']) {
            $stock = str_replace('"BISMT"','"STOCK":"IRM","BISMT"', json_encode($response_irm['data']['T_STOCK4']));
            $all_response = array_merge($all_response, json_decode($stock));
        }

        /* STOCK WIP */
        $function = 'Z_RFC_GET_STOCK';
        $params = array(
            'RPT'   => 'GETSTOCK_WIP',
        );
        $response_irm =  $this->M_sap->getFunction($function, $params, null, true, false);
        if ($response_irm['success']) {
            $stock = str_replace('"BISMT"','"STOCK":"WIP","BISMT"', json_encode($response_irm['data']['T_STOCK4']));
            $all_response = array_merge($all_response, json_decode($stock));
        }
        
        session_destroy();
        // if (count($all_response)) {
        //     $update_stock = $this->M_stock->update_stock($all_response,$response_ps['data']['ZWD']);
        //     if ($update_stock) {
        //         echo "Berhasil Update Stock";
        //     }else{
        //         echo "Gagal Update Stock";
        //     }
        // } else {
        //     echo "Tidak ada data Stock";
        // }
    }
}
