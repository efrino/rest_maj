<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Maintenance extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_maintenance']);
    }
    public function index_get()
    {
        $where  = $this->get('est_start_checking');
        $output = $this->M_maintenance->get_item($where);
        $this->set_response($output ? $output : NULL, REST_Controller::HTTP_OK);
    }

    public function sc_get()
    {
        $where  = $this->get('est_start_checking');
        $output = $this->M_maintenance->get_item_sc($where);
        $this->set_response($output ? $output : NULL, REST_Controller::HTTP_OK);
    }

    public function plan_get()
    {
        $where  = $this->get('est_start_checking');
        $output = $this->M_maintenance->get_item_plan($where);
        $this->set_response($output ? $output : NULL, REST_Controller::HTTP_OK);
    }

    public function act_get()
    {
        $where  = $this->get('est_start_checking');
        $output = $this->M_maintenance->get_item_act($where);
        $this->set_response($output ? $output : NULL, REST_Controller::HTTP_OK);
    }

    public function daily_get()
    {
        $where  = $this->get('est_start_checking');
        $total  = $this->M_maintenance->get_total_daily($where);
        $close  = $this->M_maintenance->get_close_daily($where);
        $c = (int)$close;
        $t = (int)$total;
        // $output = $c / $t * 100;
        $output = $c;
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function request_get()
    {
        $where  = $this->get('est_start_checking');
        $total  = $this->M_maintenance->get_total_request($where);
        $close  = $this->M_maintenance->get_close_request($where);
        $c = (int)$close;
        $t = (int)$total;
        if ($c == 0 || $t == 0) {
            echo '0';
        } else {
            echo ($output = $c / $t * 100);
        }
        var_dump($output);
        $this->set_response($output ? $output : NULL, REST_Controller::HTTP_OK);
    }
}
