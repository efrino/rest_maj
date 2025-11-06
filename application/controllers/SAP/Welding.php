<?php

defined('BASEPATH') or exit('No direct script access allowed');

use SAPNWRFC\Connection as SapConnection;
use SAPNWRFC\Exception as SapException;

class Welding extends BD_Controller
{
    // private $config_sap = array();
    function __construct()
    {
        // Construct the parent class
        parent::__construct();
        $this->auth();
        $this->load->model('M_sap');
    }

    public function prod_number_post()
    {
        $kanban = $this->post('kanban');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT' => 'WLD',
            'STATUS' => '2',
            // 'ZNIK' => $this->session->userdata('identity'),
            // 'ZMESIN' => 'MESIN',
            'PKKEY' => $kanban
        );
        $response =  $this->M_sap->getFunction($function,$params);
        die ($response);
    }

    public function pull_post()
    {
        $id_kanban = $this->post('id_kanban');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT' => 'WLD',
            'STATUS' => '5',
            'PKKEY' => $id_kanban
        );
        $response =  $this->M_sap->getFunction($function,$params);
        die ($response);
    }

    public function get_child_part_post()
    {
        $kanban_child = $this->post('kanban_child');
        $kanban_mother = $this->post('kanban_mother');
        $function = 'Z_PROD_WELDING';
        $params = array(
            'RPT' => 'CHILD',
            'ZMOTHER' => $kanban_mother,
            'PKKEY' => $kanban_child
        );
        $response =  $this->M_sap->getFunction($function,$params);
        die ($response);
    }
}
