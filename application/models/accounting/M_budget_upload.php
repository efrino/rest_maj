<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_budget_upload extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
    }
    public function upload($data)
    {
        $data['RPT'] = 'NEW_T';
        $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
        return json_decode($response);    
    }
    public function update($data)
    {
        $data['RPT'] = 'EDIT_T';
        $response =  $this->M_sap->getFunction('Z_BUDGET', $data , [], false);
        return json_decode($response);    
    }
 
}
