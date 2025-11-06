<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_scan_barcode extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_inv';
        $this->table = 'stocks';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function cek_data($data)
    {
        $query = $this->db->query("SELECT LABST
    FROM majsf_rundown.stocks
    WHERE BISMT = '" . $data . "'");
        $result = $query->row();
        return ($this->count) ? $result->LABST : 0;
    }

    public function cek_job_number($data)
    {
        $query = $this->db->query("SELECT BISMT
    FROM majsf_rundown.stocks
    WHERE BISMT = '" . $data . "'");
        $result = $query->row();
        return ($this->count) ? $result->BISMT : '';
    }

    public function check_data($barcode)
    {
        $query = $this->db->query("SELECT id_kanban
    FROM majsf_inventory.ms_data_kanban
    WHERE id_kanban = '" . $barcode . "'");
        $result = $query->row();
        return !empty($result) ? $result->id_kanban : 1;
    }

    public function check_data_scan($barcode, $date)
    {
        $query = $this->db->query("SELECT barcode
    FROM majsf_inventory.sto_kanban
    WHERE date = '$date' AND barcode = '$barcode' ");
        $result = $query->row();
        return !empty($result) ? $result->barcode : $result->barcode;
    }

    public function insert_data($data)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($data == null) {
            return false;
        } else {
            // if ($check != null) {
            //     if ($this->check_exist($data, $check)) {
            //         return false;
            //     }
            // }
            $this->my_db->trans_start();
            $this->my_db->insert('majsf_inventory.sto_idul_fitri', $data);
            $this->sql = $this->my_db->last_query();
            if ($this->my_db->trans_status() === FALSE) {
                $this->my_db->trans_rollback();
                return false;
            } else {
                $this->my_db->trans_commit();
                return true;
            }
        }
    }

    public function get_data_kanban($value = "", $key = "", $where = null)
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
        $res = $this->my_db->get('majsf_inventory.sto_kanban');
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }

    public function get_part_number($barcode)
    {
        $query = $this->db->query("SELECT part_number
    FROM majsf_inventory.ms_data_kanban
    WHERE id_kanban = '" . $barcode . "'");
        $result = $query->row();
        return !empty($result) ? $result->part_number : '';
    }

    public function get_qty($barcode)
    {
        $query = $this->db->query("SELECT qty_kbn
    FROM majsf_inventory.ms_data_kanban
    WHERE id_kanban = '" . $barcode . "'");
        $result = $query->row();
        return !empty($result) ? $result->qty_kbn : '';
    }

    public function check_data_shipping($barcode)
    {
        $query = $this->db->query("SELECT barcode
        FROM control_prepare.adm_p5
        WHERE barcode = '$barcode'");
        $result = $query->row();
        return !empty($result) ? $result->barcode : '';
    }

    public function check_data_scan_shipping($barcode)
    {
        $query = $this->db->query("SELECT is_scan
        FROM control_prepare.adm_p5
        WHERE  barcode = '$barcode' ");
        $result = $query->row();
        return !empty($result) ? $result->is_scan : '';
    }

    public function get_result_dn($dn)
    {
        return $this->db->query("SELECT COUNT(barcode) kanban, sum(case is_scan when '1' then 1 else 0 END) AS scan, 
        sum(case is_scan when '0' then 1 else 0 END) AS remain 
        FROM majsf_inventory.log_check_dn WHERE barcode LIKE '$dn%'")->result();
    }

    public function get_data_scanned($case_mark)
    {
        $this->database = 'db_mkt';
        $this->my_db = $this->load->database($this->database, TRUE);
        $this->my_db->where('NOMODULE', $case_mark)->order_by('PARTNO');
        $query = $this->my_db->get('content_list');

        return $query->result();
    }

    public function scanned_maj($part_number, $id_label)
    {
        return $this->db->query("UPDATE majsf_inventory.log_print_kanban SET is_scan = '1' WHERE part_number = '$part_number' AND id_label = '$id_label'");
    }

    public function cek_label_maj($scan_maj)
    {
        $query = $this->db->query("SELECT part_number, delivery_date, so_number
    FROM majsf_dashboard.log_e_kanban
    WHERE barcode = '" . $scan_maj . "'");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }
    public function get_tag_ok($id_tag_ok)
    {
        $query = $this->db->query("SELECT *
    FROM majsf_inventory.ms_patan_tag_ok
    WHERE id_tag_ok = '" . $id_tag_ok . "'");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }
    public function get_tag_ok_wld($id_tag_ok)
    {
        $query = $this->db->query("SELECT *
    FROM majsf_andon_welding.welding_production_tag_ok
    WHERE id_tag_ok = '" . $id_tag_ok . "'");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }

    public function get_tag_e_kanban($id_tag_ok)
    {
        $query = $this->db->query("SELECT *
    FROM majsf_inventory.kanban_circulation
    WHERE id_kanban = '" . $id_tag_ok . "'");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }

    public function cek_label_adm($scan_adm)
    {
        return $this->db->query("SELECT * FROM majsf_dashboard.log_e_kanban WHERE part_number = '$scan_adm'")->result();
    }

    public function check_data_dn($dn)
    {
        return $this->db->query("SELECT * FROM majsf_dashboard.log_e_kanban WHERE part_number = '$dn' LIMIT 1")->result();
    }

    public function insert_log($data, $check = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('barcode' => $data['barcode']))->get('majsf_inventory.log_check_dn');

            if ($check->num_rows()) {
                $this->db->where(array('barcode' => $data['barcode']))
                    ->set(array(
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update('majsf_inventory.log_check_dn');
            } else {
                $this->db->insert('majsf_inventory.log_check_dn', $data);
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

    public function update_scan($where)
    {
        if ($where == null) {
            return false;
        }
        $this->db->trans_start();

        $check = $this->db->where(array('NOMODULE' => $where['NOMODULE'], 'PARTNO' => $where['PARTNO'], 'BOXNO' => $where['BOXNO']))->get('majsf_dashboard.content_list');

        if ($check->num_rows()) {
            $this->db->where(array('NOMODULE' => $where['NOMODULE'], 'PARTNO' => $where['PARTNO'], 'BOXNO' => $where['BOXNO']))
                ->set(array(
                    'is_scanned'    => '1',
                    'scan_date'     => date("Y-m-d H:i:s")
                ))->update('majsf_dashboard.content_list');
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function get_kanban_customer($barcode)
    {
        $query = $this->db->query("SELECT *
        FROM control_prepare.adm_p5
        WHERE  barcode = '$barcode' ");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }

    public function get_emanifest($barcode)
    {
        $query = $this->db->query("SELECT *
        FROM e_manifest.emanifest_order
        WHERE  part_number = '$barcode' ");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }

    public function get_kanban_customer_emanifest($kanban_adm)
    {
        if (!$kanban_adm) return false;

        $part = explode("|", $kanban_adm);
        $partnumber = trim($part[0]);

        // Query ke database e_manifest.emanifest_order
        $emanifest_db = $this->load->database('e_manifest', TRUE); // pastikan koneksi 'e_manifest' ada di config

        return $emanifest_db->where('partnumber', $partnumber)
                            ->limit(1)
                            ->get('emanifest_order')
                            ->row();
    }

    public function cek_scanned($where)
    {
        // Pastikan NOMODULE ada di dalam array $where dan escape untuk mencegah SQL injection
        if (isset($where['NOMODULE'])) {
            $this->db->select('is_scanned');
            $this->db->from('majsf_dashboard.content_list');
            $this->db->where('NOMODULE', $where['NOMODULE']);
            $this->db->where('PARTNO', $where['PARTNO']);
            $this->db->where('BOXNO', $where['BOXNO']);
            $query = $this->db->get();

            $result = $query->row();
            return !empty($result) ? $result->is_scanned : '';
        }

        return ''; // Kembalikan string kosong jika NOMODULE tidak diset
    }


    public function cek_module($scan_adm, $module_date)
    {
        $query = $this->db->query("SELECT PARTNO, NOMODULE
    FROM majsf_dashboard.ckd_schedule
    WHERE PARTNO = '" . $scan_adm . "' AND NOMODULE = '" . $module_date . "' ");
        $result = $query->row();
        return !empty($result) ? $result : '';
    }

    // public function update_scan_tag_ok($id_tag_ok)
    // {
    //     if ($id_tag_ok == null) {
    //         return false;
    //     }
    //     $this->db->trans_start();

    //     // Cek di tabel pertama
    //     $check = $this->db->where(array('id_tag_ok' => $id_tag_ok))->get('majsf_andon_welding.welding_production_tag_ok');

    //     if ($check->num_rows()) {
    //         // Jika ada, update di tabel pertama
    //         $this->db->where(array('id_tag_ok' => $id_tag_ok))
    //             ->set(array(
    //                 'is_scanned'    => '1',
    //                 'scan_date'     => date("Y-m-d H:i:s")
    //             ))->update('majsf_andon_welding.welding_production_tag_ok');
    //     } else {
    //         // Kalau nggak ada, cek di tabel kedua
    //         $check_alt = $this->db->where(array('id_tag_ok' => $id_tag_ok))->get('ms_patan_tag_ok');

    //         if ($check_alt->num_rows()) {
    //             // Jika ada, update di tabel kedua
    //             $this->db->where(array('id_tag_ok' => $id_tag_ok))
    //                 ->set(array(
    //                     'is_scanned'    => '1',
    //                     'scan_date'     => date("Y-m-d H:i:s")
    //                 ))->update('ms_patan_tag_ok');
    //         } else {
    //             // Kalau dua-duanya nggak ada, rollback dan return false
    //             $this->db->trans_rollback();
    //             return false;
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

    public function update_scan_tag_ok($id_tag_ok)
    {
        if ($id_tag_ok == null) {
            return false;
        }
        $this->db->trans_start();

        // Cek di tabel pertama
        $check = $this->db->where(array('id_tag_ok' => $id_tag_ok))->get('majsf_andon_welding.welding_production_tag_ok');

        if ($check->num_rows()) {
            // Jika ada, update di tabel pertama
            $this->db->where(array('id_tag_ok' => $id_tag_ok))
                ->set(array(
                    'is_scanned'    => '1',
                    'scan_date'     => date("Y-m-d H:i:s")
                ))->update('majsf_andon_welding.welding_production_tag_ok');
        } else {
            // Kalau nggak ada, cek di tabel kedua
            $check_alt = $this->db->where(array('id_tag_ok' => $id_tag_ok))->get('ms_patan_tag_ok');

            if ($check_alt->num_rows()) {
                // Jika ada, update di tabel kedua
                $this->db->where(array('id_tag_ok' => $id_tag_ok))
                    ->set(array(
                        'is_scanned'    => '1',
                        'scan_date'     => date("Y-m-d H:i:s")
                    ))->update('ms_patan_tag_ok');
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
