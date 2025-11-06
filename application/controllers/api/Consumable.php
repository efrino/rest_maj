<?php

use SebastianBergmann\Environment\Console;

defined('BASEPATH') or exit('No direct script access allowed');

class Consumable extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_consumable']);
    }

    public function index_get()
    {
        $code_mtr = $this->get('code_material');

        $output = $this->M_consumable->get_data_chart($code_mtr ? $code_mtr : null);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function master_data_get()
    {
        $type = $this->get('type');

        $output = $this->M_consumable->get_master_data($type);
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->auth('Master.Create.Consumable');

        $type = $this->post('type');
        $action = $this->post('action');
        $code_matr = $this->post('code_material');

        $check = $this->M_consumable->check_data($type);

        if ($action == 'Add') {
            if ($check <= 0) {
                $valid_extensions = array("jpg", "jpeg", "png");
                $extension_photo = str_replace('image/', '', $_FILES['photo']['type']);
                if (in_array($extension_photo, $valid_extensions)) {
                    $photo_location = './../part/consumable/' . $code_matr . '.' .  $extension_photo;
                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_location);
                } else {
                    $message = 'Only .jpg, .jpeg and .png Image allowed to upload';
                }


                $data_insert = array(
                    'code_material'         => $code_matr,
                    'material_description'  => $this->post('material_description'),
                    'area'                  => $this->post('area'),
                    'satuan'                => $this->post('satuan'),
                    'user_create'           => $this->user_data->username,
                    'create_date'           => date("Y-m-d H:i:s")
                );

                $this->M_consumable->insert($data_insert);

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
        } else {
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $valid_extensions = array("jpg", "jpeg", "png");
                $extension_photo = str_replace('image/', '', $_FILES['photo']['type']);

                if (in_array($extension_photo, $valid_extensions)) {
                    $photo_location = './../part/consumable/' . $code_matr . '.' .  $extension_photo;

                    if (file_exists($photo_location)) {
                        rename($photo_location, './../part/consumable/' . $code_matr . '-old.' . $extension_photo);
                    }

                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_location);
                } else {
                    $response = [
                        'success'  => false,
                        'messages' => "Invalid file format. Only JPG, JPEG, PNG are allowed",
                    ];
                    $this->set_response($response, REST_Controller::HTTP_OK);
                    return;
                }
            }

            $where = array(
                'code_material'  =>  $code_matr,
            );

            $data_update = array(
                'material_description'  => $this->post('material_description'),
                'lokasi'                => $this->post('area'),
                'satuan'                => $this->post('satuan'),
                'pcs_day'               => $this->post('pcs_day'),
                'user_update'           => $this->user_data->username,
                'update_date'           => date("Y-m-d H:i:s")
            );

            $update = $this->M_consumable->update_data($data_update, null, $where);

            if ($update) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been updated",
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => "Failed to update data",
                ];
            }
        }


        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function index_put()
    {
        $this->auth('Master.Update.Consumable');

        $code_matr = $this->put('code_material');
        $data_update = array(
            'material_description'  => $this->put('material_description'),
            'area'                  => $this->put('area'),
            'satuan'                => $this->put('satuan'),
            'user_update'           => $this->user_data->username,
            'update_date'           => date("Y-m-d H:i:s")
        );
        $where = array(
            'code_material'  =>  $code_matr,
        );

        // var_dump($this->upload());
        $input = fopen('php://input', 'r');
        $temp_file = tempnam(sys_get_temp_dir(), 'php');
        $temp = fopen($temp_file, 'w');
        while ($data = fread($input, 1024)) {
            fwrite($temp, $data);
        }

        fclose($input);
        fclose($temp);

        $valid_extensions = array("jpg", "jpeg", "png");
        $extension_photo = 'png';
        if (in_array($extension_photo, $valid_extensions)) {
            $photo_location = './../part/consumable/' . $code_matr . '.' . $extension_photo;

            if (file_exists($photo_location)) {
                rename($photo_location, './../part/consumable/' . $code_matr . '-old.' . $extension_photo);
            }
            var_dump($temp_file, $photo_location);
            rename($temp_file, $photo_location);
            // move_uploaded_file($temp_file, $photo_location);
        } else {
            $response = [
                'success'  => false,
                'messages' => "Invalid file format. Only JPG, JPEG, PNG are allowed",
            ];
            $this->set_response($response, REST_Controller::HTTP_OK);
            return;
        }

        // $update = $this->M_consumable->update_data($data_update, null, $where);

        $update = null;
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been updated",
            ];
        } else {
            $response = [
                'success'  => false,
                'messages' => "Failed to update data",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function upload()
    {
        return $_FILES['photo'];
    }
    public function upload_post()
    {
        $this->auth('Master.Create.Consumable');
        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('code_material') as $key => $value) {
                if ($this->post('code_material')[$key]) {

                    $data_insert[$key] = array(
                        'code_material'         => $this->post('code_material')[$key],
                        'material_description'  => $this->post('material_description')[$key],
                        'pcs_day'               => $this->post('pcs_day')[$key],
                        'stok'                  => isset($this->post('stok')[$key]) ? $this->post('stok')[$key] : 0,
                        'strength'              => $this->post('strength')[$key],
                        'lokasi'                => $this->post('lokasi')[$key] !== 'undefined' ? str_replace('RAK ', '', $this->post('lokasi')[$key]) : '',
                        'user_create'           => $this->user_data->username,
                        'create_date'           => date("Y-m-d H:i:s")
                    );
                }
            }
            $response = $data_insert;

            $insert = $this->M_consumable->upload_data($data_insert);
            if ($insert) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            } else {
                $response['success'] = false;
                $response['messages'] = "Failed to save data";
            }
        } else {
            $response['success']  = false;
            $response['messages'] = "Data yang dikirimkan kosong";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function sync_stock_get()
    {
        $type = 'CONSUMABLE';

        $output = $this->M_consumable->get_master_data($type);

        foreach($output as $value){
            $response = $this->M_consumable->fetch_stock_sap($value['code_material']);
            $response = json_decode($response);
            $stock_sap = [];
            if ($response->success) {
                $stock_sap = isset($response->data->STOCK_WRHS) ? $response->data->STOCK_WRHS : [];
            }

            $data_sap = [
                'code_material' => $value['code_material'],
                'stok'          => $stock_sap,
                'update_date'   => date("Y-m-d H:i:s")
            ];
            $this->M_consumable->update_data_stock($data_sap);
        }
    }

    public function sync_budget_get()
    {
        $costctr = $this->M_consumable->get_master_cost_center();
        foreach($costctr as $value){
            $response = $this->M_consumable->fetch_budget_sap($value['ZCOST']);
            $response = json_decode($response);
            $stock_sap = [];
            if ($response->success) {
                $stock_sap = isset($response->data->ZINT_WHOUSE) ? $response->data->ZINT_WHOUSE : [];
            }
            foreach($stock_sap as $value){
                $data_sap = [
                    'ZPERIOD'       => date('Ym'),
                    'ZMATL'         => $value->ZMATL,
                    'ZQTY'          => $value->ZQTY,
                    'ZCOST'         => $value->ZCOST,
                    'ZDESK'         => $value->ZDESK,
                    'created_at'    => date("Y-m-d H:i:s")
                ];
                $this->M_consumable->update_data_budget($data_sap);
            }
        }
    }

    
    public function master_data_budget_get()
    {
        $where = [
            'department' => $this->get('department'),
            'period'     => str_replace("-", "", $this->get('period'))
        ];

        $output = new stdClass();
        $data = $this->M_consumable->get_master_data_budget($where);
        $chart_over = $this->M_consumable->get_chart_over_budget($where);
        $chart_actual = $this->M_consumable->get_chart_actual_budget($where);

        $output->data = $data;
        $output->chart_over = $chart_over;
        $output->chart_actual = $chart_actual;
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function fetch_budget_all_dept_get()
    {
        $where = [
            'department' => 'ALL',
            'period'     => str_replace("-", "", $this->get('period'))
        ];

        $output = new stdClass();
        $data = $this->M_consumable->get_master_data_budget($where);
        $chart_actual = $this->M_consumable->get_chart_actual_budget_all_dept($where);
        $chart_over = $this->M_consumable->get_chart_over_budget_all_dept($where);

        $output->data = $data;
        $output->chart_over = $chart_over;
        $output->chart_actual = $chart_actual;

        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function upload_budget_post()
    {
        $this->auth('Master.Create.BudgetConsumable');

        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('ZMATL') as $key => $value) {
                $data_insert[$key] = [];

                $postNames = [
                    "ZPRESS",
                    "ZWELD",
                    "ZLOG",
                    "ZDIEMTC",
                    "ZDIEMFG",
                    "ZPSPRESS",
                    "ZPSWELDING",
                    "ZTOOLJIG",
                    "ZQC",
                    "ZGA",
                ];
                $departmentMap = [
                    'ZPRESS' => 'Press',
                    'ZWELD' => 'Welding',
                    'ZLOG' => 'Logistic',
                    'ZDIEMTC' => "Dies Maintenance",
                    'ZDIEMFG' => "Dies Manufacture",
                    'ZPSPRESS' => "Plant Service Press",
                    'ZPSWELDING' => "Plant Service Welding",
                    'ZTOOLJIG' => "Tooling JIG",
                    'ZQC' => "Quality Control",
                    'ZGA' => "General Affair",
                ];

                foreach ($postNames as $postName) {
                    if ($this->post($postName)[$key]) {
                        // Find the department name based on the post name
                        $department = $departmentMap[$postName];
            
                        $data_insert[$key][] = [
                            'ZPERIOD' => str_replace("-", "", $this->post('period')),
                            'ZMATL' => $this->post('ZMATL')[$key],
                            'ZDESK' => $this->post('ZDESK')[$key],
                            'ZPLAN' => $this->post($postName)[$key],
                            'ZCOST' => $department,
                            'user_created' => $this->user_data->username,
                            'created_at' => date("Y-m-d H:i:s")
                        ];
                    }
                }
                $insert = $this->M_consumable->upload_data_budget($data_insert[$key]);
            }
            // var_dump($data_insert);
            $response = $data_insert;

            // $insert = true;
            if ($insert) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            } else {
                $response['success'] = false;
                $response['messages'] = "Failed to save data";
            }
        } else {
            $response['success']  = false;
            $response['messages'] = "Data yang dikirimkan kosong";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_post()
    {
        $this->auth('Master.Create.BudgetConsumable');

        $department = $this->post('department');
        $period     = str_replace("-", "", $this->post('period'));

        $check = $this->M_consumable->check_data_budget($department, $period);

        if ($check <= 0) {
            $data_insert = array(
                'ZPERIOD'       => $period,
                'ZMATL'         => $this->post('ZMATL'),
                'ZDESK'         => $this->post('ZDESK'),
                'ZPLAN'         => $this->post('ZPLAN'),
                'ZCOST'         => $department,
                'user_created'  => $this->user_data->username,
                'created_at'    => date("Y-m-d H:i:s")
            );

            $this->M_consumable->insert_data_budget($data_insert);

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

    public function budget_put()
    {
        $this->auth('Master.Update.BudgetConsumable');
        $data_update = array(
            'ZMATL'         => $this->put('ZMATL'),
            'ZCOST'         => $this->put('department'),
            'ZPERIOD'       => str_replace("-", "", $this->put('period')),
            'ZDESK'         => $this->put('ZDESK'),
            'ZPLAN'         => $this->put('ZPLAN'),
            'user_updated'  => $this->user_data->username,
            'updated_at'    => date("Y-m-d H:i:s")
        );
        $update = $this->M_consumable->insert_data_budget($data_update);
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been updated",
            ];
        } else {
            $response = [
                'success'  => false,
                'messages' => "Failed to update data",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function ekspor_get()
    {
        $output = [];
        if ($this->get('department')) {
            $where = [
                'department' => $this->get('department'),
                'period'     => str_replace("-", "", $this->get('period'))
            ];

            $data = $this->M_consumable->get_master_data_budget($where);
            if (isset($data)) {
                $this->config->load('general', FALSE, TRUE);
                $this->load->library('simple_excel');

                $filename = "Budget {$where['department']} Period {$where['period']}";

                $config = [
                    'data' => $data,
                    'filename'     => "$filename",
                    'sheet_tilte'  => "Budget",
                    'table_header' => [
                        'data' => [
                            'ZMATL'              => 'Part Number',
                            'ZDESK'              => 'Part Name',
                            'ZPLAN'              => 'PLAN',
                            'ZQTY'               => 'OUT',
                        ],
                        'ignore' => [],
                        'is_not_numeric' => ['ZMATL', 'ZDESK', 'ZPLAN', 'ZQTY']
                    ],
                    'header_tilte' => "$filename",
                    'column_width' => [4, 10, 40, 7, 7, 7],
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

    public function upload_incoming_post()
    {
        $this->auth('Master.Create.IncomingConsumable');

        if (count($this->post())) {
            $data_insert = [];
            foreach ($this->post('ZMATL') as $key => $value) {
                if ($this->post('ZMATL')[$key]) {

                    $data_insert[$key] = array(
                        'ZPERIOD'       => str_replace("-", "", $this->post('period')),
                        'ZMATL'         => $this->post('ZMATL')[$key],
                        'ZDESK'         => $this->post('ZDESK')[$key],
                        'ZPLAN'         => $this->post('ZPLAN')[$key],
                        'ZQTY'          => isset($this->post('ZQTY')[$key]) ? $this->post('ZQTY')[$key] : 0,
                        // 'ZPENDING'      => $this->post('ZPENDING')[$key],
                        'ZSATUAN'       => $this->post('ZSATUAN')[$key],
                        'ZASPEK'        => $this->post('ZASPEK')[$key],
                        'user_created'  => $this->user_data->username,
                        'created_at'    => date("Y-m-d H:i:s")
                    );
                }
            }
            $response = $data_insert;

            $insert = $this->M_consumable->upload_data_incoming($data_insert);
            if ($insert) {
                $response = [
                    'success'  => true,
                    'messages' => "Data has been saved",
                ];
            } else {
                $response['success'] = false;
                $response['messages'] = "Failed to save data";
            }
        } else {
            $response['success']  = false;
            $response['messages'] = "Data yang dikirimkan kosong";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function master_data_incoming_get()
    {
        $where = str_replace("-", "", $this->get('period'));
        $output = new stdClass();
        $data = $this->M_consumable->get_master_data_incoming($where);
        $chart = $this->M_consumable->get_chart_incoming($where);

        $output->data = $data;
        $output->chart = $chart;

        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }

    public function incoming_put()
    {
        $this->auth('Master.Update.IncomingConsumable');
        $data_update = array(
            'ZPERIOD'         => str_replace("-", "", $this->put('period')),
            'ZMATL'         => $this->put('ZMATL'),
            'ZDESK'         => $this->put('ZDESK'),
            'ZPLAN'         => $this->put('ZPLAN'),
            'ZQTY'          => $this->put('ZQTY'),
            // 'ZPENDING'      => $this->put('ZPENDING'),
            'ZSATUAN'       => $this->put('ZSATUAN'),
            'user_updated'  => $this->user_data->username,
            'updated_at'    => date("Y-m-d H:i:s")
        );
        $update = $this->M_consumable->insert_data_incoming($data_update);
        if ($update) {
            $response = [
                'success'  => true,
                'messages' => "Data has been updated",
            ];
        } else {
            $response = [
                'success'  => false,
                'messages' => "Failed to update data",
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function reservation_sap_get()
    {
        // $firstDay = DateTime::createFromFormat('m-Y', $this->get('period'));
        // $firstDay->modify('first day of this month');
        // $lastDay = clone $firstDay;
        // $lastDay->modify('last day of this month');
        $where = [
            'department' => $this->get('department'),
            // 'date_from'     => $firstDay->format('Ymd'),
            // 'date_to'     => $lastDay->format('Ymd')
        ];
        $output = new stdClass();
        $data = $this->M_consumable->fetch_reservation_sap($where['department']);
        $data = json_decode($data);

        $output->data = $data;

        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function act_incom_sap_get()
    {
        $output = new stdClass();
        $data = $this->M_consumable->fetch_act_incom_sap();
        $data = json_decode($data);

        $output->data = $data;

        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
    public function sync_reservation_get()
    {
        $costctr = $this->M_consumable->get_master_cost_center();
        $allData = [];
        foreach($costctr as $value){
            $response = $this->M_consumable->fetch_reservation_sap($value['ZCOST']);
            $response = json_decode($response);
            $stock_sap = [];
            if ($response->success) {
                $stock_sap = isset($response->data->ZRESV_INTWHOUSE) ? $response->data->ZRESV_INTWHOUSE : [];
                $allData = array_merge($allData, $stock_sap);
            }

            foreach($stock_sap as $value){
                $data_sap = [
                    'RSNUM'         => $value->RSNUM,
                    'RSPOS'         => $value->RSPOS,
                    'MATNR'         => $value->MATNR,
                    'MAKTX'         => $value->MAKTX,
                    'BDTER'         => date("Y-m-d", strtotime($value->BDTER)),
                    'BDMNG'         => (int)$value->BDMNG,
                    'ENMNG'         => (int)$value->ENMNG,
                    'ZDIFF'         => (int)$value->ZDIFF,
                    'KOSTL'         => $value->KOSTL,
                    'MBLNR'         => $value->MBLNR,
                    'BKTXT'         => $value->BKTXT,
                    'created_at'    => date("Y-m-d H:i:s")
                ];
                $this->M_consumable->update_data_reservation($data_sap);
            }
        }

        $this->set_response($response ? [$response, isset($response->data->ZRESV_INTWHOUSE), $allData] : [], REST_Controller::HTTP_OK);
    }

    public function master_data_reservation_get()
    {
        $depts = [["Logistic", "LOGI"],["Press", "STAMP"],["Welding", "WELD"], ["Dies Manufacture", "DIEM"],["Dies Maintenance","DIET"],["Plant Service Press", "PLAN"],["Plant Service Welding", "PLAN"], ["Tooling JIG", "TOOL"], ["Quality Control", "QUAL"], ["General Affair", "GASH"]];
        $index = -1;
        foreach ($depts as $key => $department) {
            if ($department[0] === $this->get('department')) {
                $index = $key;
                break;
            }
        }
        list($year, $month, $day) = explode('-', $this->get('date'));
        $where = [
            'department' => substr($depts[$index][1], 0, 4),
            'year'     => str_replace("-", "", $year),
            'month'     => str_replace("-", "", $month),
            'day'     => str_replace("-", "", $day)
        ];

        $output = new stdClass();
        $data = $this->M_consumable->get_master_data_reservation($where);
        // $chart_over = $this->M_consumable->get_chart_over_budget($where);
        // $chart_actual = $this->M_consumable->get_chart_actual_budget($where);

        $output->data = $data;
        $output->day = $day;
        // $output->chart_over = $chart_over;
        // $output->chart_actual = $chart_actual;
        $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
    }
}
