<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_budget extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
    }
    public function get_data($type='MAIN')
    {
        $response =  $this->M_sap->getFunction('Z_BUDGET', ['RPT' => 'BUDGET', 'RPT_ACTION' => 'READ', 'ZTYPE_MAIN' => $type], [], false);
        return $response;
    }

    public function get_data_active($type='MAIN')
    {
        $response =  $this->M_sap->getFunction('Z_BUDGET', ['RPT' => 'BUDGET', 'RPT_ACTION' => 'READ_ACT', 'ZTYPE_MAIN' => $type], [], false);
        return $response;
    }

    public function insert_sap($data = [])
    {
        if ($data) {
            $data['RPT'] = 'BUDGET';
            $data['RPT_ACTION'] = 'CREATE';
            $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
            return json_decode($response);    
        }
        return false;
    }

    public function update_sap($data = [])
    {
        if ($data) {
            $data['RPT'] = 'BUDGET';
            $data['RPT_ACTION'] = 'UPDATE';
            $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
            return json_decode($response);    
        }
        return false;
    }

    public function selection($item = '')
    {
        $data['RPT'] = 'SELECTION';
        $data['RPT_ACTION'] = $item;
        $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
        return json_decode($response);    
    }
 
}
