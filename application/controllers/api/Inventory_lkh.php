<?php

defined('BASEPATH') or exit('No direct script access allowed');
error_reporting(-1);
ini_set('display_errors', 1);

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriteClsx;

class Inventory_lkh extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('upload', 'form_validation'));
        $this->load->model(['inventory/M_lkh']);
    }

    public function material_get()
    {
        $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
        if ($TAG == 'LKH-STP') {
            $this->auth('Production.View.LkhStamping');
        } else {
            $this->auth('Production.View.LkhWelding');
        }
        $response = $this->M_lkh->get_material($TAG);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_MATERIAL) ? $response->data->ZTBL_MATERIAL : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function lkh_now_get()
    {
        $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
        var_dump($TAG == 'LKH-STP');
        $period = $this->get('period') ? $this->get('period') : date('Ymd');
        if ($TAG == 'LKH-STP') {
            $this->auth('Report.View.LkhStamping');
        } else {
            $this->auth('Report.View.LkhWelding');
        }
        $response = $this->M_lkh->get_data_now($TAG, $period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_PROD_LKH) ? $response->data->ZTBL_PROD_LKH : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function lkh_report_get()
    {
        $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
        $period = $this->get('period') ? $this->get('period') : date('Ym');
        if ($TAG == 'LKH-STP') {
            $this->auth('Report.View.LkhStamping');
        } else {
            $this->auth('Report.View.LkhWelding');
        }

        $response = $this->M_lkh->get_data($TAG, $period);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_REPORT_LKH) ? $response->data->ZTBL_REPORT_LKH : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function lkh_post()
    {
        $TAG = $this->post('tag') ? $this->post('tag') : 'LKH-STP';
        if ($TAG == 'LKH-STP') {
            $this->auth('Production.Create.LkhStamping');
        } else {
            $this->auth('Production.Create.LkhWelding');
        }

        $this->form_validation->set_rules('date', 'Date', 'required');
        $this->form_validation->set_rules('shift', 'Shift', 'required');
        $this->form_validation->set_rules('part_number', 'Part Number', 'required');
        $this->form_validation->set_rules('qty', 'Qty', 'required');
        $response = [
            'success'  => true,
            'messages' => "{$this->post('part_number')} saved successfully",
        ];
        if ($this->form_validation->run() != false) {
            $data_insert = array(
                'PTAG'        => $this->post('tag'),
                'PDATE'       => str_replace("-", "", $this->post('date')),
                'PSHIFT'      => (int)$this->post('shift'),
                'PMATNR'      => $this->post('part_number'),
                'PQTY'        => (int)$this->post('qty'),
                'PKET'        => $this->post('keterangan'),
                'PUSER_INPUT' => "{$this->user_data->username} - {$this->user_data->fullname}",
                'PDATE_INPUT' => date("Y-m-d H:i:s"),
            );
            $insert = $this->M_lkh->insert_sap($data_insert);

            if (!$insert->success) {
                $response['success'] = false;
                $response['messages'] = $insert->message;
            }
        } else {
            foreach ($_POST as $key => $value) {
                $errors[$key] = form_error($key);
            }
            $response = [
                'success' => false,
                'messages' => "",
                'errors' => $errors
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function lkh_delete()
    {
        $TAG = $this->delete('tag') ? $this->delete('tag') : 'LKH-STP';
        if ($TAG == 'LKH-STP') {
            $this->auth('Production.Update.LkhStamping');
        } else {
            $this->auth('Production.Update.LkhWelding');
        }
        $id = $this->delete('id');
        $response['success'] = false;
        if (check_is_null($id)) {
            $response['messages'] = "Data yang dikirim tidak lengkap";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $delete =  $this->M_lkh->delete_sap($id);
            if ($delete->success) {
                $response = [
                    'success'  => true,
                    'messages' => "Data successfully void"
                ];
                $this->set_response($response, REST_Controller::HTTP_OK);
            } else {
                $response['messages'] = "Data yang anda kirim tidak sesuai";
                $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
            }
        }
    }
    // public function lkh_export_get()
    // {
    //     $output = [];
    //     if ($this->get('tag')) {
    //         $TAG = $this->get('tag') ? $this->get('tag') : 'LKH-STP';
    //         $TAG_LIST = [
    //             'LKH-STP' => 'STAMPING',
    //             'LKH-WLD' => 'WELDING',
    //         ];
    //         $table_header = [
    //             'ZID'      => 'ID',
    //             'ZDATE'    => 'Date',
    //             'ZSHIFT'   => 'Shift',
    //             'BISMT'    => 'Job Number',
    //             'MATNR'    => 'Part Number',
    //             'ZPROJECT' => 'Model',
    //             'MAKTX'    => 'Description',
    //             'ZQTY'     => 'Qty'
    //         ];
    //         $period = $this->get('period') ? str_replace('-', '', $this->get('period')) : date('Ymd');
    //         $response = $this->M_lkh->get_data_export($TAG, $period);
    //         $response = json_decode($response);
    //         if ($response->success) {
    //             $output = $this->M_lkh->get_data_table($this->get('date'));
    //             $data = $response->data->ZTBL_REPORT_LKH;
    //             // die_data($data);
    //             $period = $this->get('period') ? substr($period, 0, 6)  : date('Ym');

    //             $period = [
    //                 'period' => $period,
    //                 'start' => (int)substr(date('Ymd', strtotime($period . '01')), 6, 2),
    //                 'end' => (int)substr(date('Ymt', strtotime($period . '01')), 6, 2),
    //             ];
    //             var_dump($output);
    //             if (isset($output)) {
    //                 $tabel = [];
    //                 foreach ($output as $key => $value) {
    //                     // var_dump($output);
    //                     $date = (int)substr($value['date'], 8, 2);
    //                     // var_dump($date);
    //                     $qty = isset($tabel[$value['part_number']][$date][$value['shift']]) ? $tabel[$value['part_number']][$date][$value['shift']] : 0;
    //                     $tabel[$value['part_number']][$date][$value['shift']]['actual'] =  (int)$qty + (int)$value['qty'];
    //                     $tabel[$value['part_number']][$date][$value['shift']]['sap'] =  (int)$qty + (int)$value['qty_sap'];
    //                     $tabel[$value['part_number']]['job_number'] =  $value['job_number'];
    //                     $tabel[$value['part_number']]['model'] =  $value['model'];
    //                     // $tabel[$value['part_number']]['actual'] =  $value['qty'];
    //                     // $tabel[$value['part_number']]['sap'] =  $value['qty_sap'];
    //                 }
    //                 // echo " <html>
    //                 // <head>
    //                 // <script type='text/javascript' src='https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js'></script>
    //                 // </head>
    //                 // <body>
    //                 // <table id='tbl_exporttable_to_xls' border=1 >";

    //                 // echo "<tr>";
    //                 // echo "<th colspan='".(($period['end']*2)+5)."' width='50px'>REPORT LKH {$TAG_LIST[$TAG]} </th>";
    //                 // echo "</tr>";

    //                 // echo "<tr style='background-color: #ffeb3b'>";
    //                 // echo "<th rowspan='3' width='50px'>No</th>";
    //                 // echo "<th rowspan='3'>Job No</th>";
    //                 // echo "<th rowspan='3'>Part No</th>";
    //                 // echo "<th rowspan='3'>Model</th>";
    //                 // echo "<th rowspan='3'>Ket</th>";
    //                 // echo "<th colspan='".($period['end']*2)."'>".date("F Y", strtotime($period['period'] . '01'))."</th>";
    //                 // echo "</tr>";

    //                 // echo "<tr  style='background-color: grey'>";
    //                 // foreach (range($period['start'], $period['end']) as $value) {
    //                 //     echo "<th colspan='2'>{$value}</th>";
    //                 // }
    //                 // echo "</tr>";

    //                 // echo "<tr  style='background-color: grey'>";
    //                 // foreach (range($period['start'], $period['end']) as $value) {
    //                 //     echo "<th width='50px'>I</th>";
    //                 //     echo "<th width='50px'>II</th>";
    //                 // }
    //                 // echo "</tr>";

    //                 // $no = 0;
    //                 // foreach ($tabel as $key => $value) {
    //                 //     $no++;
    //                 //     echo "<tr>";
    //                 //     echo "<td rowspan='2'>{$no}</td>";
    //                 //     echo "<td rowspan='2'>{$key}</td>";
    //                 //     echo "<td rowspan='2'>{$key}</td>";
    //                 //     echo "<td rowspan='2'>{$key}</td>";
    //                 //     echo "<td>ACTUAL</td>";
    //                 //     foreach (range($period['start'], $period['end']) as $v) {
    //                 //         if (isset($value[$v])) {
    //                 //             $shift1 = isset($value[$v][1]) ? $value[$v][1] : '';
    //                 //             $shift2 = isset($value[$v][2]) ? $value[$v][2] : '';
    //                 //             echo "<td>{$shift1}</td>";
    //                 //             echo "<td>{$shift2}</td>";
    //                 //         } else {
    //                 //             echo "<td></td>";
    //                 //             echo "<td></td>";
    //                 //         }
    //                 //     }
    //                 //     echo "</tr>";

    //                 //     echo "<tr>";
    //                 //     echo "<td>SAP</td>";
    //                 //     foreach (range($period['start'], $period['end']) as $v) {
    //                 //         echo "<td></td>";
    //                 //         echo "<td></td>";
    //                 //     }
    //                 //     echo "</tr>";
    //                 // }
    //                 // echo "</table></body>
    //                 // <script language='javascript'>
    //                 //     function ExportToExcel(type, fn, dl) {
    //                 //         var elt = document.getElementById('tbl_exporttable_to_xls');
    //                 //         var wb = XLSX.utils.table_to_book(elt, { sheet: 'sheet1' });
    //                 //         return dl ?
    //                 //         XLSX.write(wb, { bookType: type, bookSST: true, type: 'base64' }):
    //                 //         XLSX.writeFile(wb, fn || ('MySheetName.' + (type || 'xlsx')));
    //                 //     }
    //                 //     ExportToExcel('xlsx')
    //                 //  </script>
    //                 // </html> ";

    //                 // foreach ($data as $key => $value) {
    //                 //     $data[$key]->ZDATE = date('d-m-Y', strtotime($value->ZDATE));
    //                 //     $data[$key]->ZSHIFT = "Shift {$value->ZSHIFT}";
    //                 // }


    //                 $this->config->load('general', FALSE, TRUE);
    //                 $title_periode = date("F Y", strtotime($period['period'] . '01'));
    //                 $config = [
    //                     'data' => $tabel,
    //                     'filename'     => "REPORT LKH {$TAG_LIST[$TAG]} " . $title_periode,
    //                     'sheet_title'  => $title_periode,
    //                     'table_header' => [
    //                         'data' => $table_header,
    //                         'ignore' => ['ZID']
    //                     ],
    //                     'header_title' => "REPORT LKH {$TAG_LIST[$TAG]} " . $title_periode,
    //                     'column_width' => [4, 4, 20, 20, 20, 10],
    //                     'order_number' => true,
    //                     'style_title'  => [
    //                         'font' => [
    //                             'bold' => true,
    //                             'size' => 16
    //                         ],
    //                         'alignment' => [
    //                             'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
    //                             'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
    //                         ],
    //                         'borders' => [
    //                             'allBorders' => [
    //                                 'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
    //                                 'color'       => ['argb' => '000000'],
    //                             ],
    //                         ],
    //                         'fill' => [
    //                             'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
    //                             'startColor' => [
    //                                 'argb' => 'c0c0c0',
    //                             ],
    //                         ]
    //                     ],
    //                     'style_header'  => config_item('excel_header_style'),
    //                     'style_content' => config_item('excel_content_style'),
    //                 ];
    //                 $i = 0;
    //                 $order_number = isset($config['order_number']) && $config['order_number'] == true;
    //                 if ($order_number) {
    //                     $table_title[$i] = 'No';
    //                     $i++;
    //                 }
    //                 foreach ($config['table_header']['data'] as $key => $value) {
    //                     if (!in_array($key, $config['table_header']['ignore'])) {
    //                         $table_title[$i] = $value;
    //                         $table_key[$i] = $key;
    //                         $i++;
    //                     }
    //                 }
    //                 if ($order_number) {
    //                     $end_x_coordinate = number_to_alphabet(($period['end'] * 2) + 6);
    //                 }
    //                 $spreadsheet = new Spreadsheet();
    //                 $sheet = $spreadsheet->getActiveSheet();
    //                 $sheet->setTitle($config['sheet_title']);
    //                 $row = 1;
    //                 $sheet->getStyle("B$row")->applyFromArray($config['style_title']);
    //                 $sheet->setCellValue('B' . $row,  $config['header_title']);
    //                 $sheet->mergeCells("B$row:" . $end_x_coordinate . "$row");
    //                 $row++;

    //                 $sheet->setCellValue('B' . $row,  "NO");
    //                 $sheet->setCellValue('C' . $row,  "Job No");
    //                 $sheet->setCellValue('D' . $row,  "Part No");
    //                 $sheet->setCellValue('E' . $row,  "Model");
    //                 $sheet->setCellValue('F' . $row,  "Ket.");
    //                 foreach (range('B', 'F') as $col) {
    //                     $sheet->mergeCells("$col$row:$col" . ($row + 2));
    //                 }
    //                 $sheet->setCellValue('G' . $row,  $title_periode);
    //                 $sheet->mergeCells("G$row:$end_x_coordinate$row");
    //                 $row++;
    //                 $date = 0;
    //                 foreach (range($period['start'], $period['end'] * 2) as $value) {
    //                     if ($value % 2 == 0) {
    //                         continue;
    //                     }
    //                     $date++;
    //                     $sheet->setCellValue(number_to_alphabet(6 + $value) . $row,  $date);
    //                     $start = number_to_alphabet(6 + $value);
    //                     $end = number_to_alphabet(7 + $value);
    //                     $sheet->mergeCells("$start$row:$end$row");
    //                 }
    //                 $row++;
    //                 foreach (range($period['start'], $period['end'] * 2) as $value) {
    //                     $shift = "I";
    //                     if ($value % 2 == 0) {
    //                         $shift = "II";
    //                     }
    //                     $sheet->setCellValue(number_to_alphabet(6 + $value) . $row,  $shift);
    //                 }
    //                 $sheet->getStyle("B2:" . $end_x_coordinate . "$row")->applyFromArray($config['style_header']);

    //                 $start = ++$row;
    //                 $no = 1;

    //                 foreach ($config['data'] as $key => $value) {
    //                     $x_coordinate = 'B';
    //                     if ($order_number) {
    //                         $sheet->setCellValue($x_coordinate . $row, $no);
    //                         $no++;
    //                         $x_coordinate++;
    //                     }
    //                     $sheet->setCellValue('C' . $row, $value['job_number']);
    //                     $sheet->setCellValue('D' . $row,  $key);
    //                     $sheet->setCellValue('E' . $row, $value['model']);
    //                     $sheet->setCellValue('F' . $row,  'ACTUAL');
    //                     $sheet->setCellValue('F' . ($row + 1),  'SAP');
    //                     foreach (range('B', 'E') as $col) {
    //                         $sheet->mergeCells("$col$row:$col" . ($row + 1));
    //                     }

    //                     foreach (range($period['start'], $period['end']) as $v) {
    //                         if (isset($value[$v])) {
    //                             $shift1 = isset($value[$v][1]['actual']) ? $value[$v][1]['actual'] : '';
    //                             $shift2 = isset($value[$v][2]['actual']) ? $value[$v][2]['actual'] : '';
    //                             $shift1_sap = isset($value[$v][1]['sap']) ? $value[$v][1]['sap'] : '';
    //                             $shift2_sap = isset($value[$v][2]['sap']) ? $value[$v][2]['sap'] : '';
    //                             $sheet->setCellValue(number_to_alphabet(6 + ($v * 2) - 1) . $row, ($shift1) ? $shift1 : '');
    //                             $sheet->setCellValue(number_to_alphabet(6 + ($v * 2)) . $row, ($shift2) ? $shift2 : '');
    //                             $sheet->setCellValue(number_to_alphabet(6 + ($v * 2) - 1) . ($row + 1), ($shift1_sap) ? $shift1_sap : '');
    //                             $sheet->setCellValue(number_to_alphabet(6 + ($v * 2)) . ($row + 1), ($shift2_sap) ? $shift2_sap : '');
    //                         }
    //                     }
    //                     $row += 2;
    //                 }

    //                 $sheet->getStyle("B$start:" . $end_x_coordinate . "$row")->applyFromArray($config['style_content']);
    //                 if ($order_number) {
    //                     $sheet->getStyle("B$start:F$row")->applyFromArray(['alignment' => [
    //                         'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
    //                         'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
    //                     ]]);
    //                 }

    //                 if (is_for($config['column_width'])) {
    //                     foreach ($config['column_width'] as $key => $value) {
    //                         $sheet->getColumnDimension(number_to_alphabet($key + 1))->setWidth($value);
    //                     }
    //                 }
    //                 foreach (range($period['start'], $period['end'] * 2) as $v) {
    //                     $sheet->getColumnDimension(number_to_alphabet($v + 6))->setWidth(5.1);
    //                 }
    //                 $writer = new WriteClsx($spreadsheet);

    //                 header('Content-Type: application/vnd.ms-excel');
    //                 header('Content-Disposition: attachment;filename="' . $config['filename'] . '.xlsx"');
    //                 header('Cache-Control: max-age=0');

    //                 ob_end_clean();
    //                 $writer->save('php://output');
    //                 die;
    //             } else {
    //                 echo '
    //                     <script language="javascript">
    //                         var childWindow = window;
    //                         setTimeout(function(){
    //                             childWindow.close();
    //                         },1000);
    //                         alert("No data to download");
    //                     </script>';
    //             }
    //         }
    //     } else {
    //         $output = ["Failed to download"];
    //     }
    //     $this->set_response($output, REST_Controller::HTTP_OK);
    // }

    public function lkh_export_get()
    {
        $output     = [];
        $date       = $this->get('date');

        if ($this->get('date')) {
            $data =  $this->M_lkh->get_data_welding($date, $this->get('line'));
            // var_dump($data);
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');
                $config = [
                    'data' => $data,
                    'filename'     => "LKH Welding From SAP $date",
                    'sheet_tilte'  => "$date",
                    'table_header' => [
                        'data' => [
                            'part_number'       => 'Part Number',
                            'job_number'           => 'Line',
                            'lotsize'            => 'Lot Size',
                            'qty_kbn'              => 'QTY/Kbn',
                            'qty'            => 'Plan',
                            'qty_sap'        => 'Actual',
                            // 'qty' - 'qty_sap'        => 'balance',
                        ],
                        'ignore'         => [],
                        'is_not_numeric' => ['plan', 'actual'],
                        'is_condition'   => ['percentage'],
                    ],
                    'header_tilte' => "LKH Welding $date",
                    'column_width' => [4, 24, 14,20, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 14, 14, 14, 14],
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
                $i = 0;
                $order_number = isset($config['order_number']) && $config['order_number'] == true;
                if ($order_number) {
                    $table_title[$i] = 'No';
                    $i++;
                }
                foreach ($config['table_header']['data'] as $key => $value) {
                    if (!in_array($key, $config['table_header']['ignore'])) {
                        $table_title[$i] = $value;
                        $table_key[$i] = $key;
                        $i++;
                    }
                }
                if ($order_number) {
                    $end_x_coordinate = number_to_alphabet(count($table_title));
                }
                $spreadsheet = new Spreadsheet();
                $end_x_coordinate = number_to_alphabet(count($table_title));
                // var_dump($end_x_coordinate);
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle($config['sheet_tilte']);
                $row = 1;
                $sheet->getStyle("A$row")->applyFromArray($config['style_title']);
                $sheet->setCellValue('A' . $row,  $config['header_tilte']);
                $sheet->mergeCells("A$row:" . 'T' . "$row");
                $row++;
                $sheet->setCellValue('A' . $row,  "NO");
                $sheet->setCellValue('B' . $row,  "Part Number");
                $sheet->setCellValue('C' . $row,  "Job Number");
                $sheet->setCellValue('D' . $row,  "Line");
                $sheet->setCellValue('E' . $row,  "Lot Size");
                $sheet->setCellValue('F' . $row,  "Qty / kbn");
                $sheet->setCellValue('G' . $row,  'SHIFT 1');
                $sheet->setCellValue('L' . $row,  'SHIFT 2');
                $sheet->setCellValue('Q' . $row,  'Total Produksi');
                $sheet->setCellValue('R' . $row,  'Total Balance');
                $sheet->setCellValue('S' . $row,  'Total %');
                $sheet->setCellValue('T' . $row,  'Total NG');
                $sheet->mergeCells("G$row:" . 'K' . "$row");
                $sheet->mergeCells("L$row:" . 'P' . "$row");
                foreach (range('A', 'F') as $col) {
                    $sheet->mergeCells("$col$row:$col" . ($row + 1));
                }
                foreach (range('Q', 'T') as $col) {
                    $sheet->mergeCells("$col$row:$col" . ($row + 1));
                }
                $start = $row;
                $row++;
                $sheet->setCellValue('G' . $row,  'Plan');
                $sheet->setCellValue('H' . $row,  'Actual');
                $sheet->setCellValue('I' . $row,  'Balance');
                $sheet->setCellValue('J' . $row,  '%');
                $sheet->setCellValue('K' . $row,  'NG');
                $sheet->setCellValue('L' . $row,  'Plan');
                $sheet->setCellValue('M' . $row,  'Actual');
                $sheet->setCellValue('N' . $row,  'Balance');
                $sheet->setCellValue('O' . $row,  '%');
                $sheet->setCellValue('P' . $row,  'NG');
                // $sheet->mergeCells("F$row:" . 'G' . "$row");

                // $this->simple_excel->create($config);

                $no = 0;
                foreach ($config['data'] as $key => $value) {
                    $x_coordinate = 'A';
                    if ($order_number) {
                        $sheet->setCellValue($x_coordinate . $row, $no);
                        $no++;
                        $x_coordinate++;
                    }
                    $row++;
                    $sheet->setCellValue('B' . $row, $value['part_number']);
                    $sheet->setCellValue('C' . $row, $value['job_number']);
                    $sheet->setCellValue('D' . $row, $value['line']);
                    $sheet->setCellValue('E' . $row, $value['lotsize']);
                    $sheet->setCellValue('F' . $row, $value['qty_kbn']);
                    $sheet->setCellValue('G' . $row, $value['plan_shift_1']);
                    $sheet->setCellValue('H' . $row, $value['qty_shift_1']);
                    $sheet->setCellValue('I' . $row, $value['qty_shift_1'] - $value['plan_shift_1']);
                    $sheet->setCellValue('J' . $row, $value['qty_kbn']);
                    $sheet->setCellValue('K' . $row, $value['qty_ng']);
                    $sheet->setCellValue('L' . $row, $value['plan_shift_2']);
                    $sheet->setCellValue('M' . $row, $value['qty_shift_2']);
                    $sheet->setCellValue('N' . $row, $value['qty_shift_2'] - $value['plan_shift_2']);
                    $sheet->setCellValue('O' . $row, $value['qty_kbn']);
                    $sheet->setCellValue('P' . $row, $value['qty_ng']);
                    $sheet->setCellValue('Q' . $row, $value['qty_shift_1'] + $value['qty_shift_2']);
                    $sheet->setCellValue('R' . $row, $value['qty_shift_1'] - $value['plan_shift_1'] +  $value['qty_shift_2'] - $value['plan_shift_2']);
                    $sheet->setCellValue('S' . $row, $value['plan_shift_1'] ? ($value['qty_shift_1'] + $value['qty_shift_2'] / $value['plan_shift_1'] + $value['plan_shift_2']) * 100 : 0 ) ;
                    $sheet->setCellValue('T' . $row, $value['qty_ng']);
                }

                $sheet->getStyle("A$start:" . 'T' . "$row")->applyFromArray($config['style_content']);
                // if ($order_number) {
                $sheet->getStyle("A$start:T$row")->applyFromArray(['alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ]]);
                // }

                if (is_for($config['column_width'])) {
                    foreach ($config['column_width'] as $key => $value) {
                        $sheet->getColumnDimension(number_to_alphabet($key + 1))->setWidth($value);
                    }
                }
                $writer = new WriteClsx($spreadsheet);

                header('Content-Type: application/vnd.ms-excel');
                header('Content-Disposition: attachment;filename="' . $config['filename'] . '.xlsx"');
                header('Cache-Control: max-age=0');

                ob_end_clean();
                $writer->save('php://output');
                die;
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

    public function data_get()
    {
        $TAG     = $this->get('tag');
        $period  = $this->get('period') ? $this->get('period') : date('Ym');
        if ($TAG == 'LKH-STP') {
            $this->auth('Report.View.LkhStamping');
            $LINE = 'STP';
        } else {
            $this->auth('Report.View.LkhWelding');
            $LINE = 'WLD';
        }
        $response = $this->M_lkh->get_data($TAG, $period, $LINE);
        $response = json_decode($response);
        $output   = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_REPORT_LKH) ? $response->data->ZTBL_REPORT_LKH : [];
        }
        var_dump($response);

        if ($TAG == 'LKH-STP') {
            $response_model = $this->M_lkh->get_data_export($TAG, $period);
            $response_model = json_decode($response_model);
            if ($response_model->success) {
                $data_lain = $response_model->data->ZTBL_REPORT_LKH;
            }
            $this->M_lkh->update_data($data_lain);

            $data_insert = [];
            foreach ($output as $key => $value) {
                $data_insert = array(
                    'date'             => $value->ZDATE,
                    'shift'            => $value->ZSHIFT,
                    'part_number'      => $value->MATNR,
                    'part_name'        => $value->MAKTX,
                    'qty_sap'          => $value->ZQTY_SAP,
                    'update_date'      => date("Y-m-d H:i:s")
                );
                $this->M_lkh->insert_data($data_insert);
            }
        } else {
            $data_insert = [];
            foreach ($output as $key => $value) {
                $data_insert = array(
                    'date'             => $value->ZDATE,
                    'shift'            => $value->ZSHIFT,
                    'part_number'      => $value->MATNR,
                    'part_name'        => $value->MAKTX,
                    'qty_sap'          => $value->ZQTY_SAP,
                    'update_date'      => date("Y-m-d H:i:s")
                );
                $this->M_lkh->insert_data_welding($data_insert);
            }

            // Ambil Master Data Welding
            $data_line = $this->M_lkh->get_data_line_wld();

            // Update data Model dan Line karena tidak dapat dari SAP
            $this->M_lkh->update_ms_welding($data_line);
        }
    }

    public function update_qty_get()
    {
        // var_dump($data_lain);
        $date =  date("Y-m-d");
        $shift =  '1';
        // $date =  '2023-05-19';
        // $shift =  '2';
        $data = $this->M_lkh->get_qty($date, $shift);
        $data_lh = $this->M_lkh->get_qty_lh($date, $shift);
        // var_dump($date, $shift, $data);
        $response = $this->M_lkh->update_qty($data);
        $this->M_lkh->update_qty_lh($data_lh);
        // $response = 'DONE';
        $this->set_response($response, REST_Controller::HTTP_OK);
        // $this->M_lkh->get_qty($date, $shift);
    }

    public function index_get()
    {
        $date =  $this->get('date');
        $line =  $this->get('line');
        $output = $this->M_lkh->get_data_table($date, $line);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function welding_get()
    {
        $date =  $this->get('date');
        $line =  $this->get('line');
        $output = $this->M_lkh->get_data_welding($date, $line);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function so_get()
    {
        $date =  '20240212';
        $response = $this->M_lkh->get_data_so($date);
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZVBAPFIX) ? $response->data->ZVBAPFIX : [];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
