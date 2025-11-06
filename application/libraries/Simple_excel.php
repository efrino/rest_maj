<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriteClsx;

class Simple_excel
{
    public function create($config)
    {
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
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($config['sheet_tilte']);
        $row = 1;
        $sheet->getStyle("A$row")->applyFromArray($config['style_title']);
        $sheet->setCellValue('A' . $row,  $config['header_tilte']);
        $sheet->mergeCells("A$row:" . $end_x_coordinate . "$row");
        $row++;
        $sheet->fromArray($table_title, NULL, "A$row");
        $sheet->getStyle("A$row:" . $end_x_coordinate . "$row")->applyFromArray([
            'alignment' => [
                'wrapText' => true, // Mengaktifkan word wrap
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getStyle("A$row:" . $end_x_coordinate . "$row")->applyFromArray($config['style_header']);

        $start = ++$row;
        foreach ($config['data'] as $value) {
            $x_coordinate = 'A';
            if ($order_number) {
                $sheet->setCellValue($x_coordinate . $row, ($row - $start) + 1);
                $x_coordinate++;
            }
            foreach ($value as $k => $v) {
                if (!in_array($k, $config['table_header']['ignore']) && in_array($k, $table_key)) {
                    $x_index = array_search($k, $table_key);
                    $x_coordinate = number_to_alphabet($order_number ? $x_index + 1 : $x_index);

                    $sheet->setCellValue($x_coordinate . $row, $v);
                    $config['table_header']['is_not_numeric'] = isset($config['table_header']['is_not_numeric']) ? $config['table_header']['is_not_numeric'] : [];
                    if (is_numeric($v) && !in_array($k, $config['table_header']['is_not_numeric'])) {
                        $sheet->getStyle($x_coordinate . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                        $sheet->getStyle($x_coordinate . $row)->applyFromArray(['alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT,
                            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        ]]);
                    }
                    $config['table_header']['is_condition'] = isset($config['table_header']['is_condition']) ? $config['table_header']['is_condition'] : [];
                    if (in_array($k, $config['table_header']['is_condition'])) {
                        if ($value->$k < 100) {
                            $sheet->getStyle($x_coordinate . $row)->applyFromArray(['font' => [
                                'color' => array('rgb' => 'F44336'),
                                'bold' => true,
                            ]]);
                        } elseif ($value->$k > 100) {
                            $sheet->getStyle($x_coordinate . $row)->applyFromArray(['font' => [
                                'color' => array('rgb' => '2196F3'),
                                'bold' => true,
                            ]]);
                        } else {
                            $sheet->getStyle($x_coordinate . $row)->applyFromArray(['font' => [
                                'color' => array('rgb' => '4CAF50'),
                                'bold' => true,
                            ]]);
                        }
                    }
                    $config['table_header']['is_strength'] = isset($config['table_header']['is_strength']) ? $config['table_header']['is_strength'] : [];
                    if (in_array($k, $config['table_header']['is_strength'])) {
                        if ($value->$k < 4) {
                            $sheet->getStyle($x_coordinate . $row)->applyFromArray(['font' => [
                                'color' => array('rgb' => 'F44336'),
                                'bold' => true,
                            ]]);
                        } elseif ($value->$k > 12) {
                            $sheet->getStyle($x_coordinate . $row)->applyFromArray(['font' => [
                                'color' => array('rgb' => '2196F3'),
                                'bold' => true,
                            ]]);
                        } else {
                            $sheet->getStyle($x_coordinate . $row)->applyFromArray(['font' => [
                                'color' => array('rgb' => '4CAF50'),
                                'bold' => true,
                            ]]);
                        }
                    }
                    $config['table_header']['is_green'] = isset($config['table_header']['is_green']) ? $config['table_header']['is_green'] : [];
                    if (in_array($k, $config['table_header']['is_green'])) {
                        $sheet->getStyle($x_coordinate . 2)->applyFromArray([
                            'fill' => [
                                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                                'startColor' => ['rgb' => '4CAF50'], // Warna Background
                            ],
                            'font' => [
                                'bold' => true,
                                'color' => ['rgb' => 'FFFFFF'], // Biar teks tetap terbaca, kasih warna putih
                            ],
                        ]);
                    }
                    $config['table_header']['is_blue'] = isset($config['table_header']['is_blue']) ? $config['table_header']['is_blue'] : [];
                    if (in_array($k, $config['table_header']['is_blue'])) {
                        $sheet->getStyle($x_coordinate . 2)->applyFromArray([
                            'fill' => [
                                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                                'startColor' => ['rgb' => '2196F3'], // Warna Background
                            ],
                            'font' => [
                                'bold' => true,
                                'color' => ['rgb' => 'FFFFFF'], // Biar teks tetap terbaca, kasih warna putih
                            ],
                        ]);
                    }
                    $config['table_header']['is_yellow'] = isset($config['table_header']['is_yellow']) ? $config['table_header']['is_yellow'] : [];
                    if (in_array($k, $config['table_header']['is_yellow'])) {
                        $sheet->getStyle($x_coordinate . 2)->applyFromArray([
                            'fill' => [
                                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'ffd54d'], // Warna Background
                            ],
                        ]);
                    }
                    $config['table_header']['is_red'] = isset($config['table_header']['is_red']) ? $config['table_header']['is_red'] : [];
                    if (in_array($k, $config['table_header']['is_red'])) {
                        $sheet->getStyle($x_coordinate . 2)->applyFromArray([
                            'fill' => [
                                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'F44336'], // Warna Background
                            ],
                            'font' => [
                                'bold' => true,
                                'color' => ['rgb' => 'FFFFFF'], // Biar teks tetap terbaca, kasih warna putih
                            ],
                        ]);
                    }
                    $x_coordinate++;
                }
            }
            $row++;
        }

        $sheet->getStyle("A$start:" . $end_x_coordinate . "$row")->applyFromArray($config['style_content']);
        if ($order_number) {
            $sheet->getStyle("A$start:A$row")->applyFromArray(['alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ]]);
        }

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
    }
}
