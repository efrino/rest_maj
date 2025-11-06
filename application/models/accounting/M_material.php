<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_material extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
    }
    public function get_data($data)
    {
        $data['RPT'] = 'MATERIAL';
        $response =  $this->M_sap->getFunction('Z_BUDGET', $data, [], false);
        $response = json_decode($response);
        if ($response->success) {
            $output['success'] = true;
            $output['budget_group'] = isset($response->data->ZTBL_SELECTION) ? $response->data->ZTBL_SELECTION : [];
            $output['cost_center'] = isset($response->data->ZTBL_SELECTION1) ? $response->data->ZTBL_SELECTION1 : [];
            $output['data'] = isset($response->data->ZTBL_SELECTION2) ? (count($response->data->ZTBL_SELECTION2) ? $response->data->ZTBL_SELECTION2[0] : []) : [];
        }else{
            $output['success'] = false;
            $output['messages'] = $response->message;
        }
        return $output;
    }

    public function update_sap($data = [])
    {
        if ($data) {
            $data['RPT'] = 'MATERIAL';
            $response =  $this->M_sap->getFunction('Z_BUDGET', $data, [], false);
            return json_decode($response);
        }
        return false;
    }
}
