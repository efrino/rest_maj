<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_data extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->db_master = $this->load->database('db_master', TRUE);
        $this->t_customer = 'ms_customer';
        $this->t_project = 'ms_project';
    }


    public function customer()
    {
        return $this->db_master->select('customer_id AS id,customer_name as name,customer_alias as alias,customer_logo as logo')->get($this->t_customer)->result();
    }

    public function customer_project()
    {
        $data = [];
        $color = ["red", "gray", "pink", "orange", "blue", "green"];
        $i = 0;
        $customers = $this->customer();
        foreach ($customers as $customer) {

            $data[] = [
                'name' => $customer->name,
                'alias' => $customer->alias,
                'color' => $color[$i],
                'logo' => $customer->logo,
                'projects' => $this->project($customer->id)
            ];

            $i++;
        }

        return $data;
    }

    public function project($customer_id)
    {
        return $this->db_master->select('project_id AS id,project_name as alias')
            ->where('customer_id', $customer_id)->get($this->t_project)->result();
    }

}
