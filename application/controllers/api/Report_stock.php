<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Report_stock extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_report_stock']);
    }

    public function blank_get()
    {
        $this->auth('Report.View.Stock');
        $period = str_replace('-', '', $this->get('period'));
        $where = substr($period, 0, 6);
        // $date = $this->get('date');
        // $this->M_report_stock->update_data_stock(true, $date);
        $output = $this->M_report_stock->get_data_period($where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function ifp_get()
    {
        $this->auth('Report.View.Stock');
        $period = str_replace('-', '', $this->get('period'));
        $where = substr($period, 0, 6);
        // $date = $this->get('date');
        // $this->M_report_stock->update_data_stock(true, $date);
        $output = $this->M_report_stock->get_ifp_period($where);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function period_get()
    {
        $this->auth('Report.View.Stock');
        $period = $this->get('period');
        $output = $this->M_report_stock->get_pcs_period($period);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function update_qty_get()
    {
        // $date =  '2024-01-02';
        $date =  $this->get('date');
        // $blank = $this->M_report_stock->get_master_blank($date);
        $period = substr($date, 0, 7);
        $period = $period . '%';

        // foreach ($blank as $key => $value) {
        //     $part_rh = $value->part_number;

        //     $data_in = $this->M_report_stock->get_loop_blank($part_rh, $date);
        //     $this->M_report_stock->update_in($data_in, $period);

        //     $part_out_rh = $value->out_rh;

        //     $bl_rh = $this->M_report_stock->get_fp_rh($part_out_rh, $date);
        //     foreach ($bl_rh as $key => $value_bl) {
        //         $data_out_rh = array(
        //             'part_number' => $value->part_number,
        //             'out_qty' => $value_bl->in_qty,
        //             'date' => $date
        //         );
        //         $this->M_report_stock->update_out($data_out_rh, $date);
        //     }

        //     $part_out_lh = $value->out_lh;

        //     $bl_lh = $this->M_report_stock->get_fp_lh($part_out_lh, $date);
        //     foreach ($bl_lh as $key => $value_bl) {
        //         if (!$value->out_lh) {
        //             continue;
        //         } else {
        //             $data_out_lh = array(
        //                 'part_number' => $value->part_number,
        //                 'out_qty_lh' => $value_bl->in_qty,
        //                 'date' => $date
        //             );
        //             $this->M_report_stock->update_out_lh($data_out_lh, $date);
        //         }
        //     }

        //     $lh_out = $this->M_report_stock->get_fp_rh($part_out_lh, $date);
        //     foreach ($lh_out as $key => $value_bl) {
        //         if (!$value->out_lh) {
        //             continue;
        //         } else {
        //             $data_out_lh = array(
        //                 'part_number' => $value->part_number,
        //                 'out_qty_lh_2' => $value_bl->in_qty,
        //                 'date' => $date
        //             );
        //             $this->M_report_stock->update_out_lh_2($data_out_lh, $date);
        //         }
        //     }
        // }
        // $loop = $this->M_report_stock->get_loop_blank($where);


        // Data yg status FP
        // $rh_out = $this->M_report_stock->get_out_rh($period);
        // $lh_out = $this->M_report_stock->get_out_lh($period);
        // $data_out = array_merge($rh_out, $lh_out);

        // $rh_in = $this->M_report_stock->get_in_blank_rh($period);
        // $lh_in = $this->M_report_stock->get_in_blank_lh($period);
        // $data_in = array_merge($rh_in, $lh_in);

        $rh_ifp_in = $this->M_report_stock->get_in_ifp_rh($period);
        $lh_ifp_in = $this->M_report_stock->get_in_ifp_lh($period);
        $data_ifp_in = array_merge($rh_ifp_in, $lh_ifp_in);

        // $data = $this->M_report_stock->get_data_all($period);

        // $this->M_report_stock->update_stock($data);

        // $data_ifp = $this->M_report_stock->get_data_ifp($period);
        // Update IFP
        // $this->M_report_stock->update_ifp_out($data_out, $period);
        $this->M_report_stock->update_ifp_in($data_ifp_in, $period);
        // $this->M_report_stock->update_stock_ifp($data_ifp);
        // var_dump($data);
        // die;
    }

    public function stock_awal_put()
    {
        // $this->auth('Report.Update.StockBlank');
        $date =  $this->put('period');
        $year = substr($date, 0, 4);
        $month = substr($date, 5, 2);
        $period = $year . $month;
        $data_update = array(
            'stock_awal'   => $this->put('stock_awal'),
            'user_update' => $this->user_data->username,
            'update_date' => date("Y-m-d H:i:s")
        );
        $where = array(
            'part_number'  =>  trim($this->put('part_number')),
            'period' => $period
        );
        if($this->put('tipe') == 'bl'){
            $update = $this->M_report_stock->update_data($data_update, null, $where);
        } else if($this->put('tipe') == 'ifp'){
            $update = $this->M_report_stock->update_data_ifp($data_update, null, $where);
        } else{
            $update = false;
        }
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

    public function weekday_post()
    {
        // $period = $this->get('period');
        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_stock->get_pcs_weekday($data['start'], $data['end'],$data['tipe']);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function range_date_get()
    {
        $start = $this->get('start');
        $end = $this->get('end');
        $line = $this->get('line');
        $cutoff = $this->get('cutoff');
        $data = $this->security->xss_clean($_POST);
        $output['summary'] = $this->M_report_stock->get_pcs_range_date($start, $end, $line,$cutoff);
        $output['summary_line'] = $this->M_report_stock->get_pcs_range_line($start, $end,$cutoff);
        $output['detail_daily'] = $this->M_report_stock->get_pcs_range_date_detail($start, $end,$cutoff);
        $output['detail'] = $this->M_report_stock->get_pcs_range_detail($start, $end,$cutoff);
        
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function range_date_weld_get()
    {
        $start = $this->get('start');
        $end = $this->get('end');
        $line = $this->get('line');
        $cutoff = $this->get('cutoff');
        $data = $this->security->xss_clean($_POST);
        $output['summary'] = $this->M_report_stock->get_pcs_range_date_weld($start, $end, $line,$cutoff);
        $output['summary_line'] = $this->M_report_stock->get_pcs_range_line_weld($start, $end,$cutoff);
        $output['detail_daily'] = $this->M_report_stock->get_pcs_range_date_detail_weld($start, $end,$cutoff);
        $output['detail'] = $this->M_report_stock->get_pcs_range_detail_weld($start, $end,$cutoff);
    
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function detail_post()
    {
        $part_number = $this->get('part_number');
        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_stock->get_pcs_detail($data['start'], $data['end'],$data['part_number']);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function mutasi_post()
    {
        $data = $this->security->xss_clean($_POST);
        $output = $this->M_report_stock->get_pcs_mutasi(substr($data['start'],0,7));
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    
    public function report_get()
    {
        $output     = [];
        $start      = date_create($this->get('start'));
        $start_d    = date_format($start, 'd/m');
        $start      = date_format($start, 'd-m-y');
        $end        = date_create($this->get('end'));
        $end_d      = date_format($end, 'd/m');
        $end        = date_format($end, 'd-m-y');
        $tipe       = $this->get('tipe');

        if ($this->get('start')) {
            $data = $this->M_report_stock->get_pcs_weekday($this->get('start'), $this->get('end'), $this->get('tipe'));
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $config = [
                    'data' => $data,
                    'filename'     => "PRESS $start_d - $end_d $tipe",
                    'sheet_tilte'  => "$start s.d. $end",
                    'table_header' => [
                        'data' => [
                            'part_number'       => 'Part Number',
                            'line_id'           => 'Line',
                            'plan'              => 'Plan',
                            'mdfo'              => 'MDFO',
                            'actual'            => 'Actual',
                            'diff_plan_pcs'     => 'Diff Plan (pcs)',
                            'diff_plan_persen'  => 'Diff Plan (%)',
                            'diff_mdfo_pcs'     => 'Diff MDFO (pcs)',
                            'diff_mdfo_persen'  => 'Diff MDFO (%)',
                            'gsph'              => 'GSPH',
                            'tpt'               => 'TPT',
                            // 'percentage'        => 'Percentage',
                        ],
                        'ignore'         => [],
                        'is_not_numeric' => ['plan', 'actual', 'mdfo', 'diff_plan_pcs', 'diff_plan_persen', 'diff_mdfo_pcs', 'diff_mdfo_persen', 'gsph', 'tpt'],
                        'is_condition'   => ['diff_plan_persen', 'diff_mdfo_persen'],
                    ],
                    'header_tilte' => "Achievement Press $start s.d. $end",
                    'column_width' => [4, 24, 10, 10, 14, 14, 14, 14, 14, 14],
                    'order_number' => true,
                    'style_title'  => [
                        'font' => [
                            'bold' => true,
                            'size' => 16
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color'       => ['argb' => '000000'],
                            ],
                        ],
                        'fill' => [
                            'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => [
                                'argb' => 'c0c0c0',
                            ],
                        ]
                    ],
                    'style_header'  => config_item('excel_header_style'),
                    'style_content' => config_item('excel_content_style'),
                ];
                $this->simple_excel->create($config);
            } else {
                echo '
                    <script language="javascript">
                        var childWindow = window;
                        setTimeout(function(){
                            childWindow.close();
                        },1000);
                        alert("No data to download");
                    </script>';
            }
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
}
