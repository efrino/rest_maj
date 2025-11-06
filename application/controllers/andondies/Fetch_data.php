<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Fetch_data extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->auth();
        $this->load->model('andondies/M_report');
    }

    public function diagram_get()
    {
        $data = $this->M_report->rekap_mesin_harian();
        foreach ($data as $key => $value) {
            $value->totalDandory = microtime_to_hour($value->totalDandory);
            $value->totalIdle = microtime_to_hour($value->totalIdle);
            $value->totalRunning = microtime_to_hour($value->totalRunning);
            $value->totalTMachine = microtime_to_hour($value->totalTMachine);
            $value->totalTTools = microtime_to_hour($value->totalTTools);
            $output["rekap_mesin_harian"][$key] = $value;
        }
        $output["rekap_mesin_bulanan"] = $this->M_report->rekap_mesin_bulanan();
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
}
