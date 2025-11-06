<?php
use PhpOffice\PhpSpreadsheet\Spreadsheet;
if (!defined('BASEPATH')) exit('No direct script access allowed');
$config["excel_header_style"] = [
	'font' => [
		'bold' => true,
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
	],
];
$config["excel_content_style"] = [
	'font' => [
		'bold' => true,
	],
	'borders' => [
		'allBorders' => [
			'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
			'color'       => ['argb' => '000000'],
		],
	],
];

$config["excel_content_center"] = [
	'alignment' => [
		'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
		'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
	],
];
$config["excel_content_right"] = [
	'alignment' => [
		'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT,
		'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
	],
];

