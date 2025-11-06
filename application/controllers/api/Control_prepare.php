<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Control_prepare extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_control_prepare']);
    }

    // Mendapatkan data yang akan di scan
    public function adm_p5_get()
    {
        $time = date('H:i:s');
        $date = date('Y-m-d');
        $plant = $this->get('dn');
        if ($this->get('cycle') == 'undefined') {
            if ($time >= '00:00:00' && $time <= '07:00:00') {
                $time_from = $date . ' ' . '06:00:00';
                $time_to = $date . ' ' . '13:00:00';
            } elseif ($time >= '07:00:00' && $time <= '12:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '12:00:00' && $time <= '20:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '20:00:00' && $time <= '23:59:59') {
                $time_from = date("Y-m-d", strtotime("+1 day")) . ' ' . '00:00:00';
                $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '12:00:00';
            }

            $output = $this->M_control_prepare->get_p5($time_from, $time_to);
        } else {
            if ($this->get('cycle') == '11' || $this->get('cycle') == '12'|| $this->get('cycle') == '13' || $this->get('cycle') == '14') {
                $date = date("Y-m-d", strtotime("+1 day"));
            }
            $output = $this->M_control_prepare->get_item($this->get('cycle'), $date, $plant);
        }

        // foreach ($output as &$row) {  // pakai & supaya langsung ubah value array
        //     $row['ACT']  = "1";
        //     $row['FINISH']  = "1";
        // }
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    // Mendapatkan Data Item
    public function act_get()
    {
        $time = date('H:i:s');
        $date = date('Y-m-d');

        $plant = 'DN5';

        if ($this->get('cycle') == 'undefined') {
            if ($time >= '00:00:00' && $time <= '07:00:00') {
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '20:00:00';
            } elseif ($time >= '07:00:00' && $time <= '12:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '12:00:00' && $time <= '20:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '20:00:00' && $time <= '23:59:59') {
                $time_from = date("Y-m-d", strtotime("+1 day")) . ' ' . '00:00:00';
                $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '12:00:00';
            }
            $output = $this->M_control_prepare->get_act($time_from, $time_to, $plant);
        } else {
            if ($this->get('cycle') == '11' || $this->get('cycle') == '12'|| $this->get('cycle') == '13' || $this->get('cycle') == '14') {
                $date = date("Y-m-d", strtotime("+1 day"));
            }
            $output = new stdClass();
            $output->total_item = $this->M_control_prepare->get_total_kap($this->get('cycle'), $date);
            $output->total_act = $this->M_control_prepare->get_act_kap($this->get('cycle'), $date);
            $output->etd_act = $this->M_control_prepare->get_act_etd($this->get('cycle'), $date);
        }
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function all_cycle_get()
    {
        $output = $this->M_control_prepare->get_all_cycle();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }
    public function all_cycle_p4_get()
    {
        $output = $this->M_control_prepare->get_all_cycle_p4();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function adm_p4_get()
    {
        $time = date('H:i:s');
        $date = date('Y-m-d');
        $plant = $this->get('dn');
        if ($this->get('cycle') == 'undefined') {
            if ($time >= '00:00:00' && $time <= '07:00:00') {
                $time_from = $date . ' ' . '06:00:00';
                $time_to = $date . ' ' . '13:00:00';
            } elseif ($time >= '07:00:00' && $time <= '12:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
                // $time_from = $date . ' ' . '00:00:00';
                // $time_to = $date . ' ' . '12:00:00';
            } elseif ($time >= '12:00:00' && $time <= '20:00:00') {
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '20:00:00' && $time <= '23:59:59') {
                $time_from = date("Y-m-d", strtotime("+1 day")) . ' ' . '00:00:00';
                $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '12:00:00';
            }
            $output = $this->M_control_prepare->get_p4($time_from, $time_to);
        } else {
            if ($this->get('cycle') == '9' || $this->get('cycle') == '10' || $this->get('cycle') == '11' || $this->get('cycle') == '12') {
                $date = date("Y-m-d", strtotime("+1 day"));
            }
            $output = $this->M_control_prepare->get_item($this->get('cycle'), $date, $plant);
        }
        // foreach ($output as &$row) {  // pakai & supaya langsung ubah value array
        //     $row['ACT']  = "1";
        //     $row['FINISH']  = "1";
        // }

        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    // Mendapatkan Time Cycle
    public function time_p4_get()
    {
        $time = date('H:i:s');
        $get_cycle = $this->M_control_prepare->get_cycle_p4($time);
        $where  = $this->get('cycle');

        $cycle = $get_cycle + $where;
        $time_cycle = $this->M_control_prepare->get_time_p4($cycle);
        $output = new stdClass();
        $output->time_cycle = $time_cycle;
        $output->cycle = $get_cycle;
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function total_p4_get()
    {
        $time = date('H:i:s');
        $date = date('Y-m-d');

        $plant = 'DN4';

        if ($this->get('cycle') == 'undefined') {
            if ($time >= '00:00:00' && $time <= '07:00:00') {
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '20:00:00';
            } elseif ($time >= '07:00:00' && $time <= '12:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '12:00:00' && $time <= '20:00:00') {
                // $time_from = $date . ' ' . '20:00:00';
                // $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '05:00:00';
                $time_from = $date . ' ' . '12:00:00';
                $time_to = $date . ' ' . '23:59:00';
            } elseif ($time >= '20:00:00' && $time <= '23:59:59') {
                $time_from = date("Y-m-d", strtotime("+1 day")) . ' ' . '00:00:00';
                $time_to = date("Y-m-d", strtotime("+1 day")) . ' ' . '12:00:00';
            }
            $output = $this->M_control_prepare->get_act($time_from, $time_to, $plant);
        } else {
            if ($this->get('cycles') == '9' || $this->get('cycles') == '10' || $this->get('cycles') == '11' || $this->get('cycles') == '12') {
                $date = date("Y-m-d", strtotime("+1 day"));
            }
            $output = new stdClass();
            $output->total_item = $this->M_control_prepare->get_total_sap($this->get('cycles'), $date);
            $output->total_act = $this->M_control_prepare->get_act_sap($this->get('cycles'), $date);
            // $output->etd_act = $this->M_control_prepare->get_act_etd($this->get('cycle'), $date);
        }
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    // Add Data
    public function add_post()
    {
        $this->auth('Logistic.Create.Shipping');

        $check = $this->M_control_prepare->check_data();
        if ($check <= 0) {
            $data_insert = array(
                'cycle'        => $this->post('cycle'),
                'time_start'       => $this->post('time_start'),
                'time_end'       => $this->post('time_end'),
                'user_create' => $this->user_data->username,
                'create_date' => date("Y-m-d H:i:s")
            );

            $this->M_control_prepare->insert($data_insert);

            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response = [
                'warning'  => false,
                'messages' => "Data already exist",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    // End Add Data

    public function index_get()
    {
        // $this->auth('Module.View.MasterCycle');
        $cycle = $this->M_control_prepare->get_data();
        $output = [];
        $cycle = $cycle ? $cycle : [];
        foreach ($cycle as $value) {
            $row = new \stdClass();
            $row->detail = [];
            $output[$value->customer] = $row;
        }
        foreach ($cycle as $value) {
            array_push($output[$value->customer]->detail, $value);
        }
        // $response = array(
        //     'status' => true,
        //     'data' => array_values($output)
        // );
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function total_cycle_get()
    {
        $plant = $this->get('dn');
        $output = $this->M_control_prepare->get_total_cycle($plant);
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function index_put()
    {
        $this->auth('Module.Update.MasterCycle');
        $data_update = array(
            'etd'  => $this->put('etd'),
            'eta'    => $this->put('eta'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $where = array(
            'customer'  =>  trim($this->put('customer')),
            'cycle'  =>  trim($this->put('cycle')),
        );
        $update = $this->M_control_prepare->update_data($data_update, null, $where);
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been updated",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to update data";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    // Add Data
    public function index_post()
    {
        $this->auth('Module.Create.MasterCycle');

        $check = $this->M_control_prepare->check_data();
        if ($check <= 0) {
            $data_insert = array(
                'customer'      => $this->post('customer'),
                'cycle'         => $this->post('cycle'),
                'etd'           => $this->post('etd'),
                'eta'           => $this->post('eta'),
                'period'        => date('Ym'),
                'user_create'   => $this->user_data->username,
                'create_date'   => date("Y-m-d H:i:s")
            );

            $this->M_control_prepare->insert($data_insert);

            $response = [
                'success'  => true,
                'messages' => "Data has been saved",
            ];
        } else {
            $response = [
                'warning'  => false,
                'messages' => "Data already exist",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function index_delete()
    {
        $cycle = $this->delete('cycle');
        if ($cycle) {
            if ($this->M_control_prepare->delete($this->delete())) {
                $this->response(['status' => true, 'message' => 'Item has been deleted'], 200);
            } else {
                $this->response(['status' => false, 'message' => 'Failed to delete item'], 400);
            }
        } else {
            $this->response(['status' => false, 'message' => 'Unknown parameter'], 400);
        }
    }
    // End Add Data

    public function ekspor_get()
    {
        $schedule = $this->M_control_prepare->get_ekspor();

        $output = [];
        $schedule = $schedule ? $schedule : [];
        $part_numbers_by_module = [];
        $last_entry_by_module = [];

        foreach ($schedule as $value) {
            // Initialize the week if not already initialized
            if (!isset($output[$value->WEEK])) {
                $row = new \stdClass();
                $row->WEEK = $value->WEEK;
                $row->detail = [];
                $output[$value->WEEK] = $row;
            }
            // Initialize list_part_number if not already initialized
            if (!isset($part_numbers_by_module[$value->NOMODULE])) {
                $part_numbers_by_module[$value->NOMODULE] = [];
            }

            // Track the last entry for each NOMODULE
            $last_entry_by_module[$value->NOMODULE] = $value;

            // Collect part number, total_e_kanban, and scanned for each NOMODULE
            if (!isset($part_numbers_by_module[$value->NOMODULE]['total_e_kanban'])) {
                $part_numbers_by_module[$value->NOMODULE]['total_e_kanban'] = [];
            }
            if (!isset($part_numbers_by_module[$value->NOMODULE]['scanned'])) {
                $part_numbers_by_module[$value->NOMODULE]['scanned'] = [];
            }

            $part_numbers_by_module[$value->NOMODULE]['total_e_kanban'][$value->PARTNO] = $value->total_e_kanban;
            $part_numbers_by_module[$value->NOMODULE]['scanned'][$value->PARTNO] = $value->scanned;
        }

        // Collect the last entries and assign the accumulated list_part_number
        foreach ($last_entry_by_module as $nomodule => $value) {
            $value->list_part_number = [];
            $total_scanned = 0;  // Initialize total_scanned for this module

            // Add PARTNO, total_e_kanban, and scanned to list_part_number
            foreach ($part_numbers_by_module[$nomodule]['total_e_kanban'] as $partno => $total_e_kanban) {
                $scanned = isset($part_numbers_by_module[$nomodule]['scanned'][$partno]) ? $part_numbers_by_module[$nomodule]['scanned'][$partno] : 0;
                $value->list_part_number[] = [
                    'PARTNO' => $partno,
                    'total_e_kanban' => $total_e_kanban,
                    'scanned' => $scanned
                ];

                // Increment total_scanned if total_e_kanban and scanned are equal
                if ($total_e_kanban == $scanned) {
                    $total_scanned++;
                }
            }

            $value->total_scanned = $total_scanned;  // Set total_scanned for this module

            $output[$value->WEEK]->detail[] = $value;
            $unset = ['PERIOD', 'PONUMBER', 'VENDORCODE', 'VENDORALIAS', 'DESTINATION', 'ORDERDATE', 'ORDERNO', 'QTYBOX', 'TOTBOX', 'BOXTYPE', 'ORDERKBN', 'BOXMDL', 'create_date', 'BISMT', 'PARTNO', 'PARTNAME'];
            foreach ($unset as $v) {
                unset($value->$v);
            }
            $value->total = count($part_numbers_by_module[$nomodule]['total_e_kanban']);
        }

        $response = array(
            'status' => true,
            'data' => array_values($output)
        );

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function cycle_get()
    {
        $this->auth('Module.View.MasterCycle');
        $where = array(
            'customer'  => $this->get('customer'),
            'period'    => str_replace('-', '', $this->get('period'))
        );
        if (!$where['customer'] || !$where['period']) {
            $output = [
                'warning'  => false,
                'messages' => "Please choose the customer or period first!",
            ];
        } else {
            $output = $this->M_control_prepare->get_data(null, null, $where);
        }
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function mieruka_shipping_get()
    {
        $date = date('Y-m-d');
        $plant = $this->get('customer');
        $cycle = $this->get('cycle');

        if ($cycle == '11' || $cycle == '12') {
            $date = date("Y-m-d", strtotime("+1 day"));
        }
        $output = new stdClass();
        $output->data = [];
        if($plant == 'hmmi' || $plant == 'tmmin' || $plant == 'mkm' || $plant == 'mmki'){
            $output->data = $this->M_control_prepare->get_mieruka_sap($cycle, $date, $plant);
        } else {
            $output->data = $this->M_control_prepare->get_mieruka($cycle, $date, $plant);
        }
        $output->total_item = $this->M_control_prepare->get_total_item($cycle, $date, $plant);
        $output->total_act = $this->M_control_prepare->get_act_item($cycle, $date, $plant);
        $output->time_delivery = $this->M_control_prepare->get_time_delivery($cycle, $plant);
        $output->total_cycle = $this->M_control_prepare->get_total_cycle_delivery($plant);
        // $output->etd_act = $this->M_control_prepare->get_act_etd($cycle, $date, $plant);
        // foreach ($output->data as &$row) {  // pakai & supaya langsung ubah value array
        //     $row['ACT']  = "1";
        //     $row['FINISH']  = "1";
        // }


        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }
}
