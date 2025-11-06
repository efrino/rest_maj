<?php

defined('BASEPATH') or exit('No direct script access allowed');

ini_set('MAX_EXECUTION_TIME', '-1');

require FCPATH . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
class Inventory extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload'));
        $this->load->model(['inventory/M_ifp', 'inventory/M_irm', 'inventory/M_wip', 'inventory/M_rundown']);
    }

    public function index_get()
    {
        $type = $this->get('type');
        $data = $this->get('data');
        $data = $this->M_rundown->inventory($type, $data);
        $this->response($data, 200);
    }

    public function rundown_all_get()
    {
        $data = $this->M_rundown->rundown_all();
        $this->response($data, 200);
    }

    public function wip_post()
    {
        $this->auth();
        $data = [
            'MATNR' => $this->post('MATNR'),
            'line_id' => $this->post('line_id'),
            'EXTWG' => $this->post('EXTWG'),
            'EXTWG2' => $this->post('EXTWG2'),
            'EXTWG3' => $this->post('EXTWG3'),
            'project_id' => $this->post('project_id'),
            'is_active' => 1
        ];
        if ($id = $this->post('id')) {
            $res = $this->M_rundown->update($id, $data);
        } else {
            $res = $this->M_rundown->insert($data);
        }
        $this->response($res, 200);
    }

    public function wip_delete()
    {
        $id = $this->delete('id');
        if ($id) {
            if ($this->M_wip->delete($id)) {
                $this->response(['status' => true, 'message' => 'Item has been deleted'], 200);
            } else {
                $this->response(['status' => false, 'message' => 'Failed to delete item'], 400);
            }
        } else {
            $this->response(['status' => false, 'message' => 'Unknown parameter'], 400);
        }
    }

    public function field_get()
    {
        $type = $this->get('type');
        $reference = $this->get('reference');

        $data = $this->M_rundown->field($type, $reference);

        $this->response(['type' => $type, 'fields' => $data], 200);
    }

    public function field_post()
    {
        $data = $this->post('fields');
        if (!$data) {
            $data = [
                'field_name' => $this->post('field_name'),
                'display_name' => $this->post('display_name'),
                'width' => $this->post('width'),
                'type' => $this->post('type')
            ];
            $res = $this->M_rundown->insert_field($data);
        } else {
            $res = $this->M_rundown->update_field($data);
        }
        $this->response($res, 200);
    }

    public function strength_get()
    {
        $type = $this->get('type');
        $data = $this->M_rundown->strength($type);

        $this->response(['type' => $type, 'data' => $data], 200);
    }

    public function strength_post()
    {
        $data = $this->post('data');
        $type = $this->post('type');
        $response = $this->M_rundown->update_strength($data, $type);

        $this->response(['success' => $response], 200);
    }

    public function strength_indicator_get()
    {
        $type = $this->get('type');
        $data = $this->M_rundown->strength_indicator($type);

        $this->response(['type' => $type, 'data' => $data], 200);
    }

    public function strength_indicator_post()
    {
        $data = $this->post('data');
        $response = $this->M_rundown->update_strength_indicator($data);

        $this->response(['success' => $response], 200);
    }

    public function mutation_get()
    {
        $month = $this->get('month');
        $year = $this->get('year');
        $part_number = $this->get('part_number');
        if (!$part_number) {
            $data = $this->M_wip->mutation($month, $year);
        } else {
            $sloc = $this->get('sloc');
            $data = $this->M_wip->mutation_detail($part_number, $sloc, $month, $year);
        }
        $this->response(['mutations' => $data], 200);
    }

    public function transaction_get()
    {
        $month = $this->get('month');
        $year = $this->get('year');
        $trx_id = $this->get('no_transaksi');
        if (!$trx_id) {
            $data = $this->M_wip->transaction($month, $year);
        } else {
            $data = $this->M_wip->transaction_detail($trx_id);
        }
        $this->response(['transactions' => $data], 200);
    }

    public function sync_trial_get()
    {
        $file = $this->input->get('file', true);
        $this->load->library('Excel_ftp');
        $excel = new Excel_ftp();


        $excel->config((object)[
            // 'ftp_server' => '192.168.10.77',
            'server_file' => "Rundown Stock/BACKUP SRC/$file.xlsx",
            'local_file' => "tmp/$file.xlsx"
        ]);
        // var_dump($file);
        $excel->source();
        $reader  = new Xlsx();
        $spreadsheet  = $reader->load("tmp/$file.xlsx");
        
        // var_dump("uhuy");
        // var_dump($spreadsheet->setActiveSheetIndex(1)->toArray());
        $sheet[0]  = $spreadsheet->setActiveSheetIndex(0)->toArray();
        $sheet[1]  = $spreadsheet->setActiveSheetIndex(1)->toArray();
        /**
         * WIP & IFP dummy PROCESS & LGORT column
         */
        $structure = $file == 'Master IFP' ? 
        [
            ["name" => "ifp1", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'LOTCYCLE' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
            ["name" => "ifp2", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'LOTCYCLE' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]]
        ] : ($file == 'Master IRM' ?  [
            ["name" => "irm1", "list" => ["MATNR" => 1, "PROCESS" => 2, "SORTL" => 3, "BISMT" => 4, 'MAKTX' => 5, 'ZPLNPH' => 6, 'ZMAJPH' => 7, 'ZROUTING' => 8, 'BEHMG' => 9, 'LABST' => 10, 'ZSTRENGTH' => 11, 'project_id' => 12, 'dest1' => 14, 'dest2' => 15, 'LOTCYCLE' => 16, 'LGORT' => 17, 'runout' => 18, 'remark' => 18]],
            ["name" => "irm2", "list" => ["MATNR" => 1, "PROCESS" => 2, "SORTL" => 3, "BISMT" => 4, 'MAKTX' => 5, 'ZPLNPH' => 6, 'ZMAJPH' => 7, 'ZROUTING' => 8, 'BEHMG' => 9, 'LABST' => 10, 'ZSTRENGTH' => 11, 'project_id' => 12, 'dest1' => 14, 'dest2' => 15, 'LOTCYCLE' => 16, 'LGORT' => 17, 'runout' => 18, 'remark' => 18]]  
        ] : ( $file == 'Master WSS'? 
            [
            ["name" => "wss1", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'LOTCYCLE' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
            ["name" => "wss2", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'LOTCYCLE' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]]
            ] :
        ( $file == 'Master PRESS'? 
            [
            ["name" => "press1", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'LOTCYCLE' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
            ["name" => "press2", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'LOTCYCLE' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]]
            ] : [
            ["name" => "wip1out", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 7, 'ZROUTING' => 6, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'dest3' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
            ["name" => "wip2out", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 7, 'ZROUTING' => 6, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'dest3' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
        ])));
        foreach ($sheet as  $idx => $type)  
        {
            foreach ($type as $key => $item) {
                $row = [];

                if ($key >= 9) {
                    for ($i = 0; $i < count($structure[$idx]["list"]); $i++) {
                        $column = $structure[$idx]["list"][array_keys($structure[$idx]["list"])[$i]];
                        if ($column == null) {
                            $row[array_keys($structure[$idx]["list"])[$i]] = '';
                        } else {
                            $row[array_keys($structure[$idx]["list"])[$i]] = trim($item[$column]);
                        }
                    }

                    $row['MATNR'] = trim($row['MATNR']);
                    $row['ZSTRENGTH'] = $row['ZSTRENGTH'] < 0 ? 0 : $row['ZSTRENGTH'];
                    $row['LABST'] = $row['LABST'] < 0 ? 0 : $row['LABST'];
                    $row['ZSTRENGTH'] = round($row['ZSTRENGTH'], 2);

                    switch ($file) {
                        case 'Master WIP':
                            $row['MTART'] = 'HALB';
                            break;
                        case 'Master IFP':
                            $row['MTART'] = 'FERT';
                            break;
                        case 'Master IFPD':
                            $row['MTART'] = 'IFPD';
                            break;
                        case 'Master IRM':
                            $row['MTART'] = 'ROH';
                            break;
                        case 'Master WSS':
                            $row['MTART'] = 'WSS-SA';
                            break;
                        case 'Master PRESS':
                            $row['MTART'] = 'PRESS-IFP';
                            break;
                    }

                    $data[] = $row;

                    $matnr[] = $item[1];
                    $sortl[] = $item[2];
                    $mtart[] = $item[19];
                }
            }
        }
        
        // die_data($data);
        $res = $this->M_rundown->import_trial($data, $matnr, $sortl,$mtart);

        die_data($res);
    }
    public function sync_get()
    {
        $file = $this->input->get('file', true);
        $this->load->library('Excel_ftp');
        $excel = new Excel_ftp();


        $excel->config((object)[
            // 'ftp_server' => '192.168.10.77',
            'server_file' => "Rundown Stock/SRC/$file.xlsx",
            'local_file' => "tmp/$file.xlsx"
        ]);

        $excel->source();
        $reader  = new Xlsx();
        $spreadsheet  = $reader->load("tmp/$file.xlsx");

        $sheet[0]  = $spreadsheet->setActiveSheetIndex(0)->toArray();
        $sheet[1]  = $spreadsheet->setActiveSheetIndex(1)->toArray();
        // var_dump($spreadsheet);
        /**
         * WIP & IFP dummy PROCESS & LGORT column
         */
        $structure = $file == 'Master IFP' || $file == 'Master IFPD'? 
        [
            ["name" => "ifp1", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'dest3' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
            ["name" => "ifp2", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 6, 'ZROUTING' => 7, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'dest3' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]]
        ] : ($file == 'Master IRM' || $file == 'Master IFRM' ?  [
            ["name" => "irm1", "list" => ["MATNR" => 1, "PROCESS" => 2, "SORTL" => 3, "BISMT" => 4, 'MAKTX' => 5, 'ZPLNPH' => 6, 'ZMAJPH' => 7, 'ZROUTING' => 8, 'BEHMG' => 9, 'LABST' => 10, 'ZSTRENGTH' => 11, 'project_id' => 12, 'dest1' => 14, 'dest2' => 15, 'dest3' => 16, 'LGORT' => 17, 'runout' => 18, 'remark' => 19]],
            ["name" => "irm2", "list" => ["MATNR" => 1, "PROCESS" => 2, "SORTL" => 3, "BISMT" => 4, 'MAKTX' => 5, 'ZPLNPH' => 6, 'ZMAJPH' => 7, 'ZROUTING' => 8, 'BEHMG' => 9, 'LABST' => 10, 'ZSTRENGTH' => 11, 'project_id' => 12, 'dest1' => 14, 'dest2' => 15, 'dest3' => 16, 'LGORT' => 17, 'runout' => 18, 'remark' => 19]]  
        ] : [
            ["name" => "wip1out", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 7, 'ZROUTING' => 6, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'dest3' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
            ["name" => "wip2out", "list" => ["MATNR" => 1, "SORTL" => 2, "BISMT" => 3, 'MAKTX' => 4, 'ZPLNPH' => 5, 'ZMAJPH' => 7, 'ZROUTING' => 6, 'BEHMG' => 8, 'LABST' => 9, 'ZSTRENGTH' => 10, 'project_id' => 11, 'dest1' => 13, 'dest2' => 14, 'dest3' => 15, "PROCESS" => null, 'LGORT' => 16, 'runout' => 17, 'remark' => 18]],
        ]);
        foreach ($sheet as  $idx => $type)  
        {
            
            foreach ($type as $key => $item) {
                $row = [];

                if ($key >= 9) {
                    for ($i = 0; $i < count($structure[$idx]["list"]); $i++) {
                        $column = $structure[$idx]["list"][array_keys($structure[$idx]["list"])[$i]];
                        if ($column == null) {
                            $row[array_keys($structure[$idx]["list"])[$i]] = '';
                        } else {
                            $row[array_keys($structure[$idx]["list"])[$i]] = trim($item[$column]);
                        }
                    }

                    $row['MATNR'] = trim($row['MATNR']);
                    $row['ZSTRENGTH'] = $row['ZSTRENGTH'] < 0 ? 0 : $row['ZSTRENGTH'];
                    $row['LABST'] = $row['LABST'] < 0 ? 0 : $row['LABST'];
                    $row['ZSTRENGTH'] = round($row['ZSTRENGTH'], 2);

                    switch ($file) {
                        case 'Master WIP Outhouse':
                            $row['MTART'] = 'HALB';
                            break;
                        case 'Master IFP':
                            $row['MTART'] = 'IFPD';
                            break;
                        case 'Master IRM':
                            $row['MTART'] = 'IFRM';
                            break;
                        case 'Master IFPW':
                            $row['MTART'] = 'IFPW';
                            break;
                        case 'Master IFRM':
                            $row['MTART'] = 'IFRM';
                            break;
                        case 'Master IFPP':
                            $row['MTART'] = 'IFPP';
                            break;
                        case 'Master IFPD':
                            $row['MTART'] = 'IFPD';
                            break;
                    }

                    $data[] = $row;
                    $matnr[] = $item[1];
                    $bismt[] = $item[3];
                    $mtart[] = $row['MTART'];
                }
            }
        }
        // var_dump($mtart);
        // die_data($data);
        
        $res = $this->M_rundown->import($data, $matnr, $bismt,$mtart);

        die_data($res);
    }

    public function resume_stock_history_get()
    {
        $area = $this->get('area');
        $alias = $this->get('alias');
        $group = $this->get('group');
        $response = $this->M_rundown->get_resume_stock_history($area, $alias, $group);

        foreach ($response['hour'] as &$row) {  // pakai & supaya langsung ubah value array
            $row['safe_teiki1']  = (int) $row['safe_teiki1'];
            $row['safe_teiki2']  = (int) $row['safe_teiki2'];
            $row['safe_teiryo1']  = (int) $row['safe_teiryo1'];
            $row['safe_teiryo2']  = (int) $row['safe_teiryo2'];
            $row['kritis']  = (int) $row['kritis'];
            $row['safe']  = (int) $row['safe'];
            $row['over']  = (int) $row['over'];
            $row['total']  = (int) $row['total'];
        }
        foreach ($response['minute'] as &$row) {  // pakai & supaya langsung ubah value array
            $row['safe_teiki1']  = (int) $row['safe_teiki1'];
            $row['safe_teiki2']  = (int) $row['safe_teiki2'];
            $row['safe_teiryo1']  = (int) $row['safe_teiryo1'];
            $row['safe_teiryo2']  = (int) $row['safe_teiryo2'];
            $row['kritis']  = (int) $row['kritis'];
            $row['safe']  = (int) $row['safe'];
            $row['over']  = (int) $row['over'];
            $row['total']  = (int) $row['total'];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
