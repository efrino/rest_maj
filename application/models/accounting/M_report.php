<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_report extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_sap');
    }
    public function get_budget_summary($zspmon, $refresh = null)
    {
        $RPT= 'REPORT_GROUPING';
        if ($refresh) {
            $RPT= 'REPORT_GROUPING_NOW';
        }
        $response =  $this->M_sap->getFunction('Z_BUDGET', ['RPT' => $RPT, 'ZSPMON' => $zspmon], [], false);
        return $response;
    }
    public function get_budget_po($zspmon, $refresh = null)
    {
        $RPT= 'GET_REPORT';
        $RPT_ACTION= 'BUDGET_PO';
        if ($refresh) {
            $RPT_ACTION= 'BUDGET_PO_NOW';
        }
        $response =  $this->M_sap->getFunction('Z_BUDGET', ['RPT' => $RPT, 'RPT_ACTION' => $RPT_ACTION, 'ZSPMON' => $zspmon], [], false);
        return $response;
    }
    public function get_budget_gl($zspmon, $refresh = null)
    {
        $RPT= 'GET_REPORT';
        $RPT_ACTION= 'BUDGET_GL';
        if ($refresh) {
            $RPT_ACTION= 'BUDGET_GL_NOW';
        }
        $response =  $this->M_sap->getFunction('Z_BUDGET', ['RPT' => $RPT, 'RPT_ACTION' => $RPT_ACTION, 'ZSPMON' => $zspmon], [], false);
        return $response;
    }
}
