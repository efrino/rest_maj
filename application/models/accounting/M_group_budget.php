<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_group_budget extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
    }
    public function get_data()
    {
        $response =  $this->M_sap->getFunction('Z_BUDGET', ['RPT' => 'BUDGET_GROUP', 'RPT_ACTION' => 'READ'], [], false);
        return $response;
    }

    public function insert_sap($data = [])
    {
        if ($data) {
            $data['RPT'] = 'BUDGET_GROUP';
            $data['RPT_ACTION'] = 'CREATE';
            $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
            return json_decode($response);    
        }
        return false;
    }

    public function update_sap($data = [])
    {
        if ($data) {
            $data['RPT'] = 'BUDGET_GROUP';
            $data['RPT_ACTION'] = 'UPDATE';
            $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
            return json_decode($response);    
        }
        return false;
    }
}
