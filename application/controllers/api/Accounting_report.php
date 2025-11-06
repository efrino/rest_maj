<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);
class Accounting_report extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('form_validation', 'upload'));
        $this->load->model(['M_file', 'M_table', 'accounting/M_report']);
        $this->table_header = [
			'ZSUM_CODE'    => 'Summary Code',
			'ZDESC'        => 'Desciption Code',
			'ZBUDGET'      => 'Budget',
			'ZACT'         => 'Actual PO',
			'ZPO_BUDGET'   => 'PO VS Budget',
			'ZCONT'        => 'Contribution',
			'ZGAP'         => 'Gap Value',
			'ZGAP_PERCENT' => 'Gap Percent',
		];
    }
    public function budget_summary_get()
    {
        $this->auth('Report.View.BudgetSummary');
        $output = [];
        if ($this->get('period')) {
            $response = $this->M_report->get_budget_summary($this->get('period'),$this->get('refresh'));
            $response = json_decode($response);
            if ($response->success) {
                $output = isset($response->data->ZTBL_BUDGET_GRP) ? $response->data->ZTBL_BUDGET_GRP : [];
            }
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
    public function budget_po_get()
    {
        $this->auth('Report.View.BudgetPO');
        $output = [];
        if ($this->get('period')) {
            $response = $this->M_report->get_budget_po($this->get('period'),$this->get('refresh'));
            $response = json_decode($response);
            if ($response->success) {
                $output = isset($response->data->ZTBL_BUDGET_GRP) ? $response->data->ZTBL_BUDGET_GRP : [];
            }
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
    public function budget_gl_get()
    {
        $this->auth('Report.View.BudgetGL');
        $output = [];
        if ($this->get('period')) {
            $response = $this->M_report->get_budget_gl($this->get('period'),$this->get('refresh'));
            $response = json_decode($response);
            if ($response->success) {
                $output = isset($response->data->ZTBL_BUDGET_GRP) ? $response->data->ZTBL_BUDGET_GRP : [];
            }
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }    

    public function budget_po_export_get(){
        $_GET['type'] = 'po';
        $this->budget_summary_export_get();
    }

    public function budget_gl_export_get(){
        $_GET['type'] = 'gl';
        $this->budget_summary_export_get();
    }

    public function budget_summary_export_get()
    {
        $output = [];
        if ($this->get('period')) {
            switch ($_GET['type']) {
                case 'gl':
                    $title= 'Budget GL';
                    $response = $this->M_report->get_budget_gl($this->get('period'));
                    break;
                case 'po':
                    $title= 'Budget PO';
                    $response = $this->M_report->get_budget_po($this->get('period'));
                    break;                    
                default:
                    $title= 'Budget Summary';
                    $response = $this->M_report->get_budget_summary($this->get('period'));
                    break;
            }
            $response = json_decode($response);
            if ($response->success) {
                $data = $response->data->ZTBL_BUDGET_GRP;
                if (isset($data)) {
                    $this->config->load('general', FALSE, TRUE);
                    $this->load->library('simple_excel');
                    $periode = $this->get('period');
                    $periode = date("Y M", strtotime(substr($periode,0,4)."-".substr($periode,4,6)."-01"));
                    $config = [
                        'data' => $data,
                        'filename'     => "$title - $periode",
                        'sheet_tilte'  => $periode,
                        'table_header' => [
                            'data' => $this->table_header,
                            'ignore' => ['ZSUM_CODE']
                        ],
                        'header_tilte' => "$title - $periode",
                        'column_width' => [4, 45, 17, 17, 17, 17, 17, 17],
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
                $output = isset($response->data->ZTBL_BUDGET_GRP) ? $response->data->ZTBL_BUDGET_GRP : [];
            }
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
}
