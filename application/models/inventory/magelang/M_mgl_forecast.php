<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_mgl_forecast extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'mgl_forecast';
        $this->table_header = 'mgl_dn_header';
        $this->table_detail = 'mgl_detail_forecast';
        $this->table_po = 'mgl_po_forecast';
        $this->table_tmp = 'mgl_tmp_forecast';
        $this->table_tmp1 = 'tmp_mgl_detail_forecast';
        $this->table_app = 'app_numbering';
        $this->table_date = 'mgl_date';
        $this->table_revision = 'mgl_revisi';
        $this->table_po_number = 'mgl_po_number';
        $this->key =  'period';
        $this->db = $this->load->database($this->database, TRUE);
        $this->load->model('M_sap');
    }

    public function upload_forecast($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))
                    ->set('revision', 'revision+1', FALSE)
                    ->set(array(
                        'period'  => $item['period'],
                        'job_number'  => $item['job_number'],
                        'part_number' => $item['part_number'],
                        'part_name'   => $item['part_name'],
                        'po_number'   => $item['po_number'],
                        'date_01' => $item['date_01'],
                        'date_02' => $item['date_02'],
                        'date_03' => $item['date_03'],
                        'date_04' => $item['date_04'],
                        'date_05' => $item['date_05'],
                        'date_06' => $item['date_06'],
                        'date_07' => $item['date_07'],
                        'date_08' => $item['date_08'],
                        'date_09' => $item['date_09'],
                        'date_10' => $item['date_10'],
                        'date_11' => $item['date_11'],
                        'date_12' => $item['date_12'],
                        'date_13' => $item['date_13'],
                        'date_14' => $item['date_14'],
                        'date_15' => $item['date_15'],
                        'date_16' => $item['date_16'],
                        'date_17' => $item['date_17'],
                        'date_18' => $item['date_18'],
                        'date_19' => $item['date_19'],
                        'date_20' => $item['date_20'],
                        'date_21' => $item['date_21'],
                        'date_22' => $item['date_22'],
                        'date_23' => $item['date_23'],
                        'date_24' => $item['date_24'],
                        'date_25' => $item['date_25'],
                        'date_26' => $item['date_26'],
                        'date_27' => $item['date_27'],
                        'date_28' => $item['date_28'],
                        'date_29' => $item['date_29'],
                        'date_30' => $item['date_30'],
                        'date_31' => $item['date_31'],
                        'total' => $item['total'],
                        'update_date' => date("Y-m-d H:i:s"),
                        'user_update'        => $this->user_data->username,
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $item);
            }

            // update Revisi
            $this->db->where(array('period' => $item['period']))
            ->set('revision', 'revision+1', FALSE)
            ->set(array(
                'update_date' => date("Y-m-d H:i:s"),
                'user_update'        => $this->user_data->username,
            ))->update($this->table_revision);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function tmp_upload_forecast($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))->get($this->table_tmp);

            if ($check->num_rows()) {
                $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))
                    ->set('revision', 'revision+1', FALSE)
                    ->set(array(
                        'period'  => $item['period'],
                        'job_number'  => $item['job_number'],
                        'part_number' => $item['part_number'],
                        'part_name'   => $item['part_name'],
                        'date_01' => $item['date_01'],
                        'date_02' => $item['date_02'],
                        'date_03' => $item['date_03'],
                        'date_04' => $item['date_04'],
                        'date_05' => $item['date_05'],
                        'date_06' => $item['date_06'],
                        'date_07' => $item['date_07'],
                        'date_08' => $item['date_08'],
                        'date_09' => $item['date_09'],
                        'date_10' => $item['date_10'],
                        'date_11' => $item['date_11'],
                        'date_12' => $item['date_12'],
                        'date_13' => $item['date_13'],
                        'date_14' => $item['date_14'],
                        'date_15' => $item['date_15'],
                        'date_16' => $item['date_16'],
                        'date_17' => $item['date_17'],
                        'date_18' => $item['date_18'],
                        'date_19' => $item['date_19'],
                        'date_20' => $item['date_20'],
                        'date_21' => $item['date_21'],
                        'date_22' => $item['date_22'],
                        'date_23' => $item['date_23'],
                        'date_24' => $item['date_24'],
                        'date_25' => $item['date_25'],
                        'date_26' => $item['date_26'],
                        'date_27' => $item['date_27'],
                        'date_28' => $item['date_28'],
                        'date_29' => $item['date_29'],
                        'date_30' => $item['date_30'],
                        'date_31' => $item['date_31'],
                        'update_date' => date("Y-m-d H:i:s")
                    ))->update($this->table_tmp);
            } else {
                $this->db->insert($this->table_tmp, $item);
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

    public function upload_header($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array($this->key => $item['period'], 'delivery_number' => $item['delivery_number']))->get($this->table_header);

            if ($check->num_rows()) {
                $this->db->update($this->table_header, $item);
            } else {
                $this->db->insert($this->table_header, $item);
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

    public function get_numbering()
    {
        $query = $this->db->select('numbering')
            ->from('app_numbering')
            ->where('app', 'Subcon')
            ->get();
        $result = $query->row();
        return $result->numbering;
    }

    public function get_item($value = "", $key = "", $where = null)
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
        $res = $this->my_db->select("*")
            ->get($this->table_detail);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_item_print($value = "", $key = "", $where = null)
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
        $query = $this->my_db->select("*")
            ->where("qty >= 1")
            ->get($this->table_detail);
        $this->sql = $this->my_db->last_query();
        $this->count = $query->num_rows();
        return ($this->count) ? $query->result() : false;
    }

    public function get_item_minus($value = "", $key = "", $where = null)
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
        $query = $this->my_db->select("*, (po - qty) AS total")
            ->having("total >= 1")
            ->group_by("part_number")
            ->get($this->table_detail);
        $this->sql = $this->my_db->last_query();
        $this->count = $query->num_rows();
        return ($this->count) ? $query->result() : false;
    }

    public function numbering($value, $panjang)
    {
        $no_urut = $value;
        $urut = (int)$no_urut;
        $length = strval($urut);
        $new_no_urut = $no_urut;
        for ($length; $length <= $panjang; $length++) {
            $new_no_urut = 0 + (int)$new_no_urut;
        }
        return $new_no_urut;
    }

    public function get_item_po($value = "", $key = "", $where = null)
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
        $res = $this->my_db->select("period, job_number, part_number, part_name, item_number,date_01, date_02, date_03, date_04, date_05, date_06, date_07, date_08, date_09, date_10,
        date_11, date_12, date_13, date_14, date_15, date_16, date_17, date_18, date_19, date_20, date_21, date_22, date_23, date_24, date_25, date_26, date_27, date_28, date_29, date_30, date_31")->get($this->table_po);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_item_tmp($value = "", $key = "", $where = null)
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
        $res = $this->my_db->select("period, job_number, part_number, part_name, item_number,date_01, date_02, date_03, date_04, date_05, date_06, date_07, date_08, date_09, date_10,
        date_11, date_12, date_13, date_14, date_15, date_16, date_17, date_18, date_19, date_20, date_21, date_22, date_23, date_24, date_25, date_26, date_27, date_28, date_29, date_30, date_31")->get($this->table_tmp);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_item_detail($where)
    {
        return $this->db->query("SELECT * FROM mgl_detail_forecast where '" . $where . "'");
    }

    // public function upload_detail($data = null)
    // {
    //     if ($data == null) {
    //         return false;
    //     }

    //     $this->db->trans_start();
    //     foreach ($data as $item) {
    //         $check = $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))->get($this->table_detail);

    //         if ($check->num_rows()) {
    //             $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))
    //                 ->set(array(
    //                     'period'  => $item['period'],
    //                     'delivery_number'  => $item['delivery_number'],
    //                     'job_number'  => $item['job_number'],
    //                     'part_number' => $item['part_number'],
    //                     'part_name'   => $item['part_name'],
    //                     'date_01'     => $item['qty'],
    //                     'date_02'     => $item['qty'],
    //                     'create_date' => date("Y-m-d H:i:s")
    //                 ))->update($this->table_detail);
    //         } else {
    //             $this->db->insert($this->table_detail, $item);
    //         }
    //     }

    //     if ($this->db->trans_status() === FALSE) {
    //         $this->db->trans_rollback();
    //         return false;
    //     } else {
    //         $this->db->trans_commit();
    //         return true;
    //     }
    // }

    public function insert_item()
    {
        return $this->db->query("INSERT INTO mgl_detail_forecast (period, part_number, part_name, job_number)
        SELECT period, part_number, part_name, job_number
        FROM mgl_forecast          
        GROUP BY job_number")->result();
    }

    public function upload_detail($data = null)
    {

        $this->db->set('numbering', 'numbering+1', FALSE)
            ->where('app', 'Subcon')
            ->update($this->table_app);

        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $this->db->insert($this->table_detail, $item);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    // public function upload_detail1($data = null)
    // {

    //     $this->db->set('numbering', 'numbering+1', FALSE)
    //         ->where('app', 'Subcon')
    //         ->update($this->table_app);

    //     if ($data == null) {
    //         return false;
    //     }

    //     $this->db->trans_start();
    //     foreach ($data as $item) {
    //         $check = $this->db->where(array($this->key => $item['period'], 'delivery_number' => $item['delivery_number']))->get($this->table_detail);

    //         if ($check->num_rows()) {
    //             $this->db->update($this->table_detail, $item);
    //         } else {
    //             $this->db->insert($this->table_detail, $item);
    //         }
    //     }

    //     if ($this->db->trans_status() === FALSE) {
    //         $this->db->trans_rollback();
    //         return false;
    //     } else {
    //         $this->db->trans_commit();
    //         return true;
    //     }
    // }

    // public function upload_detail2($data = null, $delivery_date)
    // {
    //     if ($data == null) {
    //         return false;
    //     }

    //     $this->db->trans_start();
    //     foreach ($data as $item) {
    //         $check = $this->db->query("SELECT * FROM mgl_detail_forecast where delivery_date = '" . $delivery_date . "'");
    //         if ($check->num_rows()) {
    //             $this->db->set('numbering', 'numbering+1', FALSE)
    //                 ->where('app', 'Subcon')
    //                 ->update($this->table_app);
    //             $this->db->insert($this->table_detail, $item);
    //         }
    //     }

    //     if ($this->db->trans_status() === FALSE) {
    //         $this->db->trans_rollback();
    //         return false;
    //     } else {
    //         $this->db->trans_commit();
    //         return true;
    //     }
    // }

    public function get_length_date($where)
    {
        $query = $this->db->select('length_date')
            ->where("period = '" . $where . "'")
            ->get($this->table_date);
        $result = $query->row();
        return $result->length_date;
    }

    // public function get_item_detail($delivery_date, $period)
    // {
    //     // return $this->db->query("SELECT *
    //     // FROM mgl_detail_forecast
    //     // WHERE delivery_date = '".$delivery_date."' AND period = '".$period."'")->result();
    //     $query = $this->db->select('*')
    //         ->from('mgl_detail_forecast')
    //         ->where("delivery_date = '" . $delivery_date . "' AND period = '" . $period . "'");
    //     return $query;
    // }

    public function get_po($PO = '')
    {
        $MATNR = "53825-BZ010-00";
        $params = ['RPT' => 'CEK_QTY_PO', "P_EBELN" => $PO, "P_MATNR" => $MATNR];
        $response =  $this->M_sap->getFunction('Z_PUD', $params, [], false);
        return $response;
    }

    public function get_material($TAG = 'LKH-STP')
    {
        $params = ['RPT' => 'PART', 'ACTION' => 'READ', 'PTAG' => $TAG];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }
    
    public function upload_po_number($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))->get($this->table_po_number);

            if ($check->num_rows()) {
                $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))
                    ->set(array(
                        'period'  => $item['period'],
                        'job_number'  => $item['job_number'],
                        'part_number' => $item['part_number'],
                        'part_name'   => $item['part_name'],
                        'po_number'   => $item['po_number'],
                        'update_date' => date("Y-m-d H:i:s"),
                        'user_update'        => $this->user_data->username,
                    ))->update($this->table_po_number);
            } else {
                $this->db->insert($this->table_po_number, $item);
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

    public function get_po_number($period)
    {
        $query = $this->db->select('po_number')
            ->where("period = '".$period."'")
            ->get($this->table_po_number);
        $result = $query->row();
        return $result->po_number;
    }
}
