<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_summary_supplier extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->load->library('session');
        $this->load->model('M_sap');
        $this->table = (object)[
            'summary' => 'report_supplier_delivery',
            'detail' =>  'rpt_delivery_supplier',
        ];
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_data($value = "", $key = "", $where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($this->select) {
            $this->my_db->select($this->select);
            $this->select = null;
        }
        if ($key != "" && $value != "") {
            $this->my_db->where($key, $value);
        }

        if ($where != null) {
            foreach ($where as $key => $value) {

                if ($value == null) {
                    $this->my_db->where($key);
                } else {
                    $this->my_db->where($key, $value);
                }
            }
        }
        $res = $this->my_db->get($this->table->summary);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_data_detail($tipe, $customer)
    {
        $where_customer = $customer == 'ALL' ? "" : " AND ms.customer =  '$customer'";

        $query = $this->db->query("SELECT *
        FROM majsf_inventory.rpt_delivery_supplier ms
        LEFT JOIN majsf_sap.Z_HARIGAMI_RUNDOWN_2 str ON str.MATNR = ms.matnr
        WHERE tipe = '$tipe'
        $where_customer AND blc < 0
        ORDER BY coil_center ASC, blc ASC");

        $result = $query->result_array();
        return $result;
    }

    public function get_delivery_ckd()
    {
        $params = ['RPT' => 'SCHEDULE_PO', 'ACTION' => 'CKD'];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function get_delivery_material()
    {
        $params = ['RPT' => 'SCHEDULE_PO', 'ACTION' => 'MATERIAL'];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function get_delivery_subcont()
    {
        $params = ['RPT' => 'SCHEDULE_PO', 'ACTION' => 'SUBCONT'];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function insert_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('vendor' => $data['vendor'], 'tipe' => $data['tipe']))->get($this->table->summary);
            if ($check->num_rows()) {
                $this->db->where(array('vendor' => $data['vendor'], 'tipe' => $data['tipe']))
                    ->set(array(
                        'vendor'        => $data['vendor'],
                        'tipe'           => $data['tipe'],
                        'ontime'         => $data['ontime'],
                        'delay'       => $data['delay'],
                        'total_schedule'        => $data['total_schedule'],
                        'persentase'        => $data['persentase'],
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table->summary);
            } else {
                $this->db->insert($this->table->summary, $data);
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function empty_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $this->db->where(array('tipe' => $data['tipe']))
            ->set(array(
                'ontime'         => 0,
                'delay'          => 0,
                'total_schedule' => 0,
                'persentase'     => 0,
                'update_date'    => date("Y-m-d H:i:s")
            ))->update($this->table->summary);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            // $this->update_display(false);
            return true;
        }
    }

    public function get_detail_delivery($TIPE, $CUST)
    {
        // var_dump($TIPE, $CUST);
        // die;
        $CUST = $CUST == 'ALL' ? '' : $CUST;
        $params = ['RPT' => 'OUTSTANDING', 'ACTION' => $TIPE, 'I_CUST' => $CUST];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function insert_detail_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('matnr' => $data['matnr'], 'coil_center' => $data['coil_center'], 'tipe' => $data['tipe']))->get($this->table->detail);
            if ($check->num_rows()) {
                $this->db->where(array('matnr' => $data['matnr'], 'coil_center' => $data['coil_center'], 'tipe' => $data['tipe']))
                    ->set(array(
                        'qty_outstanding'   => $data['qty_outstanding'],
                        'plan'              => $data['plan'],
                        'actual'            => $data['actual'],
                        'blc'               => $data['blc'],
                        'ZSTRENGTH'               => $data['ZSTRENGTH'],
                        'remark'               => $data['remark'],
                        'update_date'       => date("Y-m-d H:i:s")
                    ))->update($this->table->detail);
            } else {
                $this->db->insert($this->table->detail, $data);
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }
}
