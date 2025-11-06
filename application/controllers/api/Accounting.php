<?php

defined('BASEPATH') or exit('No direct script access allowed');

error_reporting(-1);
ini_set('display_errors', 1);

class Accounting extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library(array('form_validation', 'upload'));
        $this->load->model(['M_file', 'M_table', 'accounting/M_budget', 'accounting/M_budget_upload', 'accounting/M_budget_list', 'accounting/M_budget_gl', 'accounting/M_material']);
        $this->M_table->set_params('db_andon_pallet', 'trn_request_pallet', 'request_id');
    }
    public function budget_main_get()
    {
        $this->auth('Module.View.BudgetMain');
        $response = $this->M_budget->get_data('MAIN');
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function budget_main_post()
    {
        $this->auth('Module.Create.BudgetMain');
        $_POST = $this->post();
        $ZKODE_MAIN = $this->post('code');
        $response['success'] = false;
        if (check_is_null($ZKODE_MAIN)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $this->form_validation->set_rules('code', 'ID', 'required');
            $this->form_validation->set_rules('desc', 'Description', 'required');
            $response = [
                'success'  => true,
                'messages' => "{$this->post('code')} saved successfully",
            ];
            if ($this->form_validation->run() != false) {
                $data_insert = array(
                    'ZKODE_MAIN' => $this->input->post('code'),
                    'ZDESC_MAIN' => $this->input->post('desc'),
                    'ZTYPE_MAIN' => 'MAIN',
                    'ZSTATUS'    => 'ACTIVE',
                );
                $insert = $this->M_budget->insert_sap($data_insert);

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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_main_put()
    {
        $this->auth('Module.Update.BudgetMain');
        $ZKODE_MAIN = $this->put('code');
        $ZDESC_MAIN = $this->put('desc');
        $ZSTATUS = $this->put('status');
        $response['success'] = false;
        if (check_is_null($ZKODE_MAIN) || check_is_null($ZDESC_MAIN) || check_is_null($ZSTATUS)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $response = [
                'success'  => true,
                'messages' => "{$this->put('code')} updated successfully",
            ];
            $data_update = array(
                'ZKODE_MAIN' => $this->put('code'),
                'ZDESC_MAIN' => $this->put('desc'),
                'ZTYPE_MAIN' => 'MAIN',
                'ZSTATUS'    => $this->put('status'),
            );
            $update = $this->M_budget->update_sap($data_update);

            if (!$update->success) {
                $response['success'] = false;
                $response['messages'] = $update->message;
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_sub_get()
    {
        $this->auth('Module.View.BudgetSub');
        $response = $this->M_budget->get_data('SUB');
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function budget_sub_post()
    {
        $this->auth('Module.Create.BudgetSub');
        $_POST = $this->post();
        $ZKODE_MAIN = $this->post('code');
        $response['success'] = false;
        if (check_is_null($ZKODE_MAIN)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $this->form_validation->set_rules('code', 'ID', 'required');
            $this->form_validation->set_rules('desc', 'Description', 'required');
            $response = [
                'success'  => true,
                'messages' => "{$this->post('code')} saved successfully",
            ];
            if ($this->form_validation->run() != false) {
                $data_insert = array(
                    'ZKODE_MAIN' => $this->input->post('code'),
                    'ZDESC_MAIN' => $this->input->post('desc'),
                    'ZTYPE_MAIN' => 'SUB',
                    'ZSTATUS'    => 'ACTIVE',
                );
                $insert = $this->M_budget->insert_sap($data_insert);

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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_sub_put()
    {
        $this->auth('Module.Update.BudgetSub');
        $ZKODE_MAIN = $this->put('code');
        $ZDESC_MAIN = $this->put('desc');
        $ZSTATUS = $this->put('status');
        $response['success'] = false;
        if (check_is_null($ZKODE_MAIN) || check_is_null($ZDESC_MAIN) || check_is_null($ZSTATUS)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $response = [
                'success'  => true,
                'messages' => "{$this->put('code')} updated successfully",
            ];
            $data_update = array(
                'ZKODE_MAIN' => $this->put('code'),
                'ZDESC_MAIN' => $this->put('desc'),
                'ZTYPE_MAIN' => 'SUB',
                'ZSTATUS'    => $this->put('status'),
            );
            $update = $this->M_budget->update_sap($data_update);

            if (!$update->success) {
                $response['success'] = false;
                $response['messages'] = $update->message;
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_group_get()
    {
        $this->auth('Module.View.BudgetGroup');
        $response = $this->M_budget->get_data('GROUP');
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function budget_group_post()
    {
        $this->auth('Module.Create.BudgetGroup');
        $_POST = $this->post();
        $ZKODE_MAIN = $this->post('code');
        $response['success'] = false;
        if (check_is_null($ZKODE_MAIN)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $this->form_validation->set_rules('code', 'ID', 'required');
            $this->form_validation->set_rules('desc', 'Description', 'required');
            $response = [
                'success'  => true,
                'messages' => "'{$this->post('code')} - {$this->post('desc')}' saved successfully",
            ];
            if ($this->form_validation->run() != false) {
                $data_insert = array(
                    'ZKODE_MAIN' => $this->input->post('code'),
                    'ZDESC_MAIN' => $this->input->post('desc'),
                    'ZTYPE_MAIN' => 'GROUP',
                    'ZSTATUS'    => 'ACTIVE',
                );
                $insert = $this->M_budget->insert_sap($data_insert);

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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_group_put()
    {
        $this->auth('Module.Update.BudgetGroup');
        $ZKODE_MAIN = $this->put('code');
        $ZDESC_MAIN = $this->put('desc');
        $ZSTATUS = $this->put('status');
        $response['success'] = false;
        if (check_is_null($ZKODE_MAIN) || check_is_null($ZDESC_MAIN) || check_is_null($ZSTATUS)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $response = [
                'success'  => true,
                'messages' => "{$this->put('code')} updated successfully",
            ];
            $data_update = array(
                'ZKODE_MAIN' => $this->put('code'),
                'ZDESC_MAIN' => $this->put('desc'),
                'ZTYPE_MAIN' => 'GROUP',
                'ZSTATUS'    => $this->put('status'),
            );
            $update = $this->M_budget->update_sap($data_update);

            if (!$update->success) {
                $response['success'] = false;
                $response['messages'] = $update->message;
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_list_get()
    {
        $this->auth('Module.View.BudgetList');
        $response = $this->M_budget_list->get_data();
        $response = json_decode($response);
        $output = ['budget_list' => [], 'budget_group' => []];
        if ($response->success) {
            $output['budget_group'] = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
            $output['budget_list'] = isset($response->data->ZTBL_BUDGET_LIST) ? $response->data->ZTBL_BUDGET_LIST : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function budget_list_select_get()
    {
        $this->auth('Module.View.BudgetList');

        $output = ['main' => [], 'sub' => [], 'group' => []];

        $response = $this->M_budget->get_data_active('MAIN');
        $response = json_decode($response);
        if ($response->success) {
            $output['main'] = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
        }

        $response = $this->M_budget->get_data_active('SUB');
        $response = json_decode($response);
        if ($response->success) {
            $output['sub'] = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
        }

        $response = $this->M_budget->get_data_active('GROUP');
        $response = json_decode($response);
        if ($response->success) {
            $output['group'] = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
        }

        $this->set_response($output, REST_Controller::HTTP_OK);
    }

    public function budget_list_post()
    {
        $this->auth('Module.Create.BudgetList');
        $_POST = $this->post();
        $ZMAIN_BUDGET = $this->post('main');
        $ZSUB_BUDGET = $this->post('sub');
        $ZSUM_CODE = $this->post('group');
        $ZDESC_KD = $this->post('desc');
        $response['success'] = false;
        if (check_is_null($ZMAIN_BUDGET) || check_is_null($ZSUB_BUDGET) || check_is_null($ZSUM_CODE) || check_is_null($ZDESC_KD)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $this->form_validation->set_rules('main', 'Budget Main', 'required');
            $this->form_validation->set_rules('sub', 'Budget Sub', 'required');
            $this->form_validation->set_rules('group', 'Budget Group', 'required');
            $this->form_validation->set_rules('desc', 'Description', 'required');
            $response = [
                'success'  => true,
                'messages' => "'{$this->post('desc')}' saved successfully",
            ];
            if ($this->form_validation->run() != false) {
                $data_insert = array(
                    'ZMAIN_BUDGET' => $this->input->post('main'),
                    'ZSUB_BUDGET' => $this->input->post('sub'),
                    'ZSUM_CODE' => $this->input->post('group'),
                    'ZDESC_KD' => $this->input->post('desc'),
                    'ZSTATUS'    => 'ACTIVE',
                );
                $insert = $this->M_budget_list->insert_sap($data_insert);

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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_list_put()
    {
        $this->auth('Module.Update.BudgetList');
        $ZMAIN_BUDGET = $this->put('main');
        $ZSUB_BUDGET = $this->put('sub');
        $ZSUM_CODE = $this->put('group');
        $ZKD_BUDGET = $this->put('code');
        $ZDESC_KD = $this->put('desc');
        $ZSTATUS = $this->put('status');
        $response['success'] = false;
        if (check_is_null($ZMAIN_BUDGET) || check_is_null($ZSUB_BUDGET) || check_is_null($ZSUM_CODE) || check_is_null($ZKD_BUDGET) || check_is_null($ZDESC_KD) || check_is_null($ZSTATUS)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $response = [
                'success'  => true,
                'messages' => "{$this->put('code')} updated successfully",
            ];
            $data_update = array(
                'ZMAIN_BUDGET' => $ZMAIN_BUDGET,
                'ZSUB_BUDGET'  => $ZSUB_BUDGET,
                'ZSUM_CODE'    => $ZSUM_CODE,
                'ZKD_BUDGET'   => $ZKD_BUDGET,
                'ZDESC_KD'     => $ZDESC_KD,
                'ZSTATUS'      => $ZSTATUS,
            );

            $update = $this->M_budget_list->update_sap($data_update);

            if (!$update->success) {
                $response['success'] = false;
                $response['messages'] = $update->message;
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function budget_gl_get()
    {
        $this->auth('Module.View.BudgetGL');
        $response = $this->M_budget_gl->get_data();
        $response = json_decode($response);
        $output = ['budget_gl' => [], 'budget_group' => []];
        if ($response->success) {
            $output['budget_group'] = isset($response->data->ZTBL_BUDGET_MAIN) ? $response->data->ZTBL_BUDGET_MAIN : [];
            $output['budget_gl'] = isset($response->data->ZTBL_GL) ? $response->data->ZTBL_GL : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
    public function budget_gl_put()
    {
        $this->auth('Module.Update.BudgetGL');
        $SAKNR = $this->put('gl_account');
        $ZGRP_BUDGET = $this->put('group');
        $response['success'] = false;
        if (check_is_null($SAKNR) || check_is_null($ZGRP_BUDGET)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $response = [
                'success'  => true,
                'messages' => "{$this->put('gl_account')} updated successfully",
            ];
            $data_update = array(
                'P_HKONT'   => $SAKNR,
                'ZSUM_CODE' => $ZGRP_BUDGET
            );

            $update = $this->M_budget_gl->update_sap($data_update);

            if (!$update->success) {
                $response['success'] = false;
                $response['messages'] = $update->message;
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function material_post()
    {
        $this->auth('Module.Create.MaterialBudget');
        $MATNR = $this->post('material');
        $type = $this->post('type');
        $response['success'] = false;
        if (check_is_null($MATNR) || check_is_null($type)) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $this->form_validation->set_rules('material', 'Material Number', 'required');
            $this->form_validation->set_rules('type', 'TYPE', 'required');

            if ($this->form_validation->run() != false) {
                $response['messages'] = "Data Not Found!!";
                $params = array(
                    'P_MATNR' => $this->post('material'),
                    'RPT_ACTION' => 'READ_BY_ID_' . strtoupper($type),
                );
                $response = $this->M_material->get_data($params);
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
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function material_put()
    {
        $this->auth('Module.Update.MaterialBudget');
        $type = $this->put('type');
        $MATNR = $this->put('material');
        $ZKD_BUDGET = $this->put('budget_code');
        $P_COST_CENTER = $this->put('cost_center');
        $P_MAKTX = $this->put('description');
        $check = false;
        if ($type == "budget") {
            $check = (check_is_null($MATNR) || check_is_null($ZKD_BUDGET) || check_is_null($P_COST_CENTER));
        }
        if ($type == "desc") {
            $check = (check_is_null($MATNR) || check_is_null($P_MAKTX));
        }
        $response['success'] = false;
        if ($check) {
            $response['messages'] = "Data yang anda kirim tidak sesuai";
            $this->set_response($response, REST_Controller::HTTP_NO_CONTENT);
        } else {
            $response = [
                'success'  => true,
                'messages' => "{$this->put('material')} updated successfully",
            ];
            if ($type == "budget") {
                $data_update = array(
                    'P_MATNR'       => $this->put('material'),
                    'RPT_ACTION'    => 'UPDATE_' . strtoupper($type),
                    'ZKD_BUDGET'    => $this->put('budget_code'),
                    'P_COST_CENTER' => $this->put('cost_center'),
                );
            }
            if ($type == "desc") {
                $data_update = array(
                    'P_MATNR'       => $this->put('material'),
                    'RPT_ACTION'    => 'UPDATE_' . strtoupper($type),
                    'P_MAKTX'       => $this->put('description'),
                );
            }
            $update = $this->M_material->update_sap($data_update);

            if (!$update->success) {
                $response['success'] = false;
                $response['messages'] = $update->message;
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function budget_upload_selection_post()
    {
        $this->auth('Module.Create.BudgetUpload');
        $output = ['kode_budget' => [], 'cost_center' => []];
        $response = $this->M_budget->selection('COST_CENTER');
        if ($response->success) {
            $output['cost_center'] = isset($response->data->ZTBL_SELECTION1) ? $response->data->ZTBL_SELECTION1 : [];
        }
        $response = $this->M_budget->selection('KODE_BUDGET');
        if ($response->success) {
            $output['kode_budget'] = isset($response->data->ZTBL_SELECTION2) ? $response->data->ZTBL_SELECTION2 : [];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
    public function budget_upload_post()
    {
        $this->auth('Module.Create.BudgetUpload');
        $totalRow   = count($this->post('ZSPMON'));
        $errorRow   = [];
        $successRow = [];

        foreach ($this->post('ZSPMON') as $key => $value) {
            $spmon = explode('.', trim($this->post('ZSPMON')[$key]));
            $data = array(
                'ZSPMON'     => $spmon[1] . $spmon[0],
                'KOSTL'      => trim($this->post('KOSTL')[$key]),
                'ZKD_BUDGET' => trim($this->post('ZKD_BUDGET')[$key]),
                'ZBUDGET'    => trim($this->post('ZBUDGET')[$key]),
                'ZWBUDGET'   => trim($this->post('ZWBUDGET')[$key]),
            );
            $response = $this->M_budget_upload->upload($data);
            if (!$response->success) {
                if (strpos($response->message, 'Sudah Ada')) {
                    $response->message = 'Data Already Exist';
                }
                $errorRow[$key + 1] = $response->message;
            } else {
                $successRow[$key + 1] = 'OK';
            }
        }
        $error = count($errorRow);
        $response = [
            'success'     => true,
            'messages'    => "Uploaded " . ($totalRow - $error) . "/$totalRow",
            'errors'      => $errorRow,
            'success_row' => $successRow,
        ];
        if ($error) {
            $response['success']  = false;
            $response['messages'] = "Uploaded " . ($totalRow - $error) . "/$totalRow \n Error on rows : \n";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function budget_upload_put()
    {
        $this->auth('Module.Create.BudgetUpload');
        $spmon = explode('.', trim($this->put('ZSPMON')));
        $data = array(
            'ZSPMON'     => $spmon[1] . $spmon[0],
            'KOSTL'      => trim($this->put('KOSTL')),
            'ZKD_BUDGET' => trim($this->put('ZKD_BUDGET')),
            'ZBUDGET'    => (int)$this->put('ZBUDGET'),
            'ZWBUDGET'   => (int)$this->put('ZWBUDGET'),
        );
        $response = $this->M_budget_upload->update($data);
        $output = [
            'success'  => true,
            'messages' => "Updated Success"
        ];
        if (!$response->success) {
            $output = [
                'success'  => false,
                'messages' => $response->message
            ];
        }
        $this->set_response($output, REST_Controller::HTTP_OK);
    }
}
