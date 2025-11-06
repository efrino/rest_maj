<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Rundown_irm extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_rundown_irm', 'inventory/M_rundown_ifp','inventory/M_rundown']);
    }
    
    public function index_get()   
    {
        $output = $this->M_rundown_irm->get_stock_irm_excel();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }
    public function ifrm_get()   
    {
        $output = $this->M_rundown_irm->get_stock_ifrm_excel();
        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function stock_get()   
    {
        $stock_irm = $this->M_rundown_irm->get_stock_irm_excel();
        $stock_ifp = $this->M_rundown_ifp->get_ifp_summary();

        $stock = new stdClass();
        $stock->irm = $stock_irm;
        $stock->ifp = $stock_ifp;

        $this->set_response($stock ? $stock : 0, REST_Controller::HTTP_OK);
    }

    public function item_detail_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_irm->get_detail_item($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function item_detail_ifrm_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_irm->get_detail_item_ifrm($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function stock_sap_get()
    {
        // Update data Stock SAP
        $response = $this->M_rundown_ifp->rundown_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZGET_STOCK) ? $response->data->ZGET_STOCK : [];
        }
        $this->M_rundown_irm->update_stock_sap($output);

        $response = $this->M_rundown_irm->get_stock_sap();

        $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
    }

    public function item_detail_sap_get()
    {
        $where = [
            'customer' => $this->get('customer'),
            'model' => $this->get('model'),
            'type' => $this->get('type'),
        ];
        $response = $this->M_rundown_irm->get_detail_item_sap($where);

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function po_sap_get()
    {
        // Update data Stock SAP
        $response = $this->M_rundown_irm->po_sap();
        $response = json_decode($response);
        $output = [];
        if ($response->success) {
            $output = isset($response->data->ZSCH_PO) ? $response->data->ZSCH_PO : [];
        }

        $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
    }

    public function delete_rundown_irm_get()
    {
        $delete = $this->M_rundown_irm->delete_rundown_irm();
        if ($delete) {
            $response = [
                'success'  => true,
                'messages' => "Data has been deleted ",
            ];
        } else {
            $response['success'] = false;
            $response['messages'] = "Failed to delete data";
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function shortage_stock_get()
    {
        try {
            //code...
            // Update data Stock SAP
            $where = [
                'start' => $this->get('start'),
                'end' => $this->get('end'),
            ];
            $response = $this->M_rundown_irm->get_shortage_stock($where);
            // $response = json_decode($response);
            // var_dump($response);
            $this->set_response($response ? $response : 0, REST_Controller::HTTP_OK);
        } catch (\Throwable $th) {
            //throw $th;
            var_dump($th);
            $this->set_response($th, REST_Controller::HTTP_NOT_FOUND);
        }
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
