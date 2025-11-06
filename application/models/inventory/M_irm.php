<?php

class M_irm extends CI_Model
{
    function __construct()
    {
        parent::__construct();
        $this->load->model('M_sap');
        $this->db_majsf = $this->load->database('db_majsf', TRUE);
        $this->db_sap = $this->load->database('db_sap', TRUE);
        $this->db_irm = $this->load->database('db_irm', TRUE);
        $this->db_master = $this->load->database('db_master', TRUE);
        $this->table = 'Z_STOCK';

        $this->irm_table = (object)[
            'customer' => 'majsf_irm.rundown_customers'
        ];

        $this->master_table = (object)[
            'customer' => 'majsf_master.ms_customer',
            'sloc' => 'majsf_master.ms_storage_location'
        ];

        $this->sap_table = (object)[
            'stock' => 'majsf_sap.Z_STOCK',
            'sch_gr' => 'majsf_inventory.schedule_material_sap'
        ];
    }

    public function customer($id = null, $select = "ic.id,ic.customer_id,sloc_id,type,identity_descriptions,customer_name,customer_alias, customer_logo")
    {
        $this->db_irm->select($select)
            ->from($this->irm_table->customer . " AS ic")
            ->join($this->master_table->customer . " mc", "ic.customer_id=mc.customer_id")
            ->join($this->master_table->sloc . " s", "s.storage_location_id=ic.sloc_id")
            ->where(['ic.is_visible' => 1, 'ic.is_active' => 1]);
        if ($id) {
            return $this->db_irm->where(['id' => $id])->get()->row();
        } else {
            return $this->db_irm->get()->result();
        }
    }

    public function inventory($sloc_id, $descriptions = null)
    {
        $this->db_sap->select('ZNO,MAKTX,BISMT,MATNR,BEHMG,LGORT,MODEL,ZPLNPH,ZTANGGAL,ZJAM,ZLOC,ZBQ,LABST,ZQTY_DELAY,ZQTY_GR,ZSTRENGTH')
            ->where(['LGORT' => $sloc_id, 'STOCK' => 'IRM']);
        if ($descriptions) {
            $key = explode("%", $descriptions)[1];
            if (strpos($descriptions, 'NOT') !== false) {
                $this->db_sap->not_like('MATNR', $key);
            } else {
                $this->db_sap->like('MATNR', $key);
            }
        }
        return $this->db_sap->order_by('ZSTRENGTH', 'ASC')
            ->get($this->sap_table->stock)
            ->result();
    }

    public function get_schedule_prpogr_sap($period)
    {
        $params = ['RPT' => 'SCH_PRPOGR', 'PERIODE' => $period];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;

    }
    public function insert_schedule_prpogr($data=null)
    {

        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array("part_no"=>$item->MATNR, "descr"=>$item->DESCR, 'date_month'=> date("Y-m-d")))->get($this->sap_table->sch_gr);
            if ($check->num_rows()) {
                $this->db->where(array("part_no"=>$item->MATNR,"descr"=>$item->DESCR, 'date_month'=> date("Y-m-d")))
                    ->set(array(
                        "part_no"=>$item->MATNR,
                        "pr_no"=>$item->BANFN,
                        "req_item"=>$item->BNFPO,
                        "po_no"=>$item->EBELN,
                        "item_no"=>$item->EBELP,
                        "supplier_id"=>$item->LIFNR,
                        "supplier_name"=>$item->NAME1,
                        "descr_no"=>$item->TYPE,
                        "descr"=>$item->DESCR,
                        "p1"=>$item->H7,
                        "p2"=>$item->H6,
                        "p3"=>$item->H5,
                        "p4"=>$item->H4,
                        "p5"=>$item->H3,
                        "p6"=>$item->H2,
                        "p7"=>$item->H1,
                        "c1"=>$item->T1,
                        "c2"=>$item->T2,
                        "c3"=>$item->T3,
                        "c4"=>$item->T4,
                        "c5"=>$item->T5,
                        "c6"=>$item->T6,
                        "c7"=>$item->T7,
                        "c8"=>$item->T8,
                        "c9"=>$item->T9,
                        "c10"=>$item->T10,
                        "c11"=>$item->T11,
                        "c12"=>$item->T12,
                        "c13"=>$item->T13,
                        "c14"=>$item->T14,
                        "c15"=>$item->T15,
                        "c16"=>$item->T16,
                        "c17"=>$item->T17,
                        "c18"=>$item->T18,
                        "c19"=>$item->T19,
                        "c20"=>$item->T20,
                        "c21"=>$item->T21,
                        "c22"=>$item->T22,
                        "c23"=>$item->T23,
                        "c24"=>$item->T24,
                        "c25"=>$item->T25,
                        "c26"=>$item->T26,
                        "c27"=>$item->T27,
                        "c28"=>$item->T28,
                        "c29"=>$item->T29,
                        "c30"=>$item->T30,
                        "c31"=>$item->T31,
                        "total"=>$item->TOT,
                        "line_color"=>$item->LINE_COLOR	,
                        'update_date'     => date("Y-m-d H:i:s"),
                    ))->update($this->sap_table->sch_gr);
                    var_dump('update '. $item->MATNR);
                    $error = $this->db->error(); 

                    if ($error['code'] != 0) {
                        var_dump($this->db->last_query());
                        var_dump($error);
                    }
            } else {
                $this->db->insert($this->sap_table->sch_gr, array(
                        "part_no"=>$item->MATNR,
                        "pr_no"=>$item->BANFN,
                        "req_item"=>$item->BNFPO,
                        "po_no"=>$item->EBELN,
                        "item_no"=>$item->EBELP,
                        "supplier_id"=>$item->LIFNR,
                        "supplier_name"=>$item->NAME1,
                        "descr_no"=>$item->TYPE,
                        "descr"=>$item->DESCR,
                        "p1"=>$item->H7,
                        "p2"=>$item->H6,
                        "p3"=>$item->H5,
                        "p4"=>$item->H4,
                        "p5"=>$item->H3,
                        "p6"=>$item->H2,
                        "p7"=>$item->H1,
                        "c1"=>$item->T1,
                        "c2"=>$item->T2,
                        "c3"=>$item->T3,
                        "c4"=>$item->T4,
                        "c5"=>$item->T5,
                        "c6"=>$item->T6,
                        "c7"=>$item->T7,
                        "c8"=>$item->T8,
                        "c9"=>$item->T9,
                        "c10"=>$item->T10,
                        "c11"=>$item->T11,
                        "c12"=>$item->T12,
                        "c13"=>$item->T13,
                        "c14"=>$item->T14,
                        "c15"=>$item->T15,
                        "c16"=>$item->T16,
                        "c17"=>$item->T17,
                        "c18"=>$item->T18,
                        "c19"=>$item->T19,
                        "c20"=>$item->T20,
                        "c21"=>$item->T21,
                        "c22"=>$item->T22,
                        "c23"=>$item->T23,
                        "c24"=>$item->T24,
                        "c25"=>$item->T25,
                        "c26"=>$item->T26,
                        "c27"=>$item->T27,
                        "c28"=>$item->T28,
                        "c29"=>$item->T29,
                        "c30"=>$item->T30,
                        "c31"=>$item->T31,
                        "total"=>$item->TOT,
                        "line_color"=>$item->LINE_COLOR	,
                        'update_date'     => date("Y-m-d H:i:s"),
                        'date_month'     => date("Y-m-d")
                    ));
                var_dump('insert');
                $error = $this->db->error(); 

                if ($error['code'] != 0) {
                    var_dump($this->db->last_query());
                    var_dump($error);
                }
            }
        }
        var_dump(count($data));

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }

    }

    public function get_schedule_prpogr($date='202405'){
    
        try {
            //code...
            $year = substr($date, 0, 4);
            $month = substr($date, 4, 2);
            $query = $this->db->select('*')
            ->from($this->sap_table->sch_gr)
            ->where('MONTH(date_month) = ', $month)
            ->where('YEAR(date_month) = ', $year)
            // ->like('descr_no', 9, 'after')
            ->order_by('part_no', 'ASC')
            ->order_by('descr_no', 'ASC')
            ->get();
            $res = $query->result_array();
            $this->count = $query->num_rows();
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($this->db->last_query());
                var_dump($error);
            }
            return ($this->count) ? $res : [];
        } catch (\Throwable $th) {
            var_dump($th);
            return $th;
            //throw $th;
        }
    }
}
