<?php

class M_rundown extends CI_Model
{
    function __construct()
    {
        parent::__construct();
        $this->db_majsf = $this->load->database('db_majsf', TRUE);
        $this->db_sap = $this->load->database('db_sap', TRUE);
        $this->db_wip = $this->load->database('db_wip', TRUE);
        $this->table = 'Z_STOCK';

        $this->rundown_table = (object)[
            'field_setting' => 'majsf_rundown.field_settings',
            'strength_indicator' => 'majsf_rundown.strength_indicators',
            'strength_setting' => 'majsf_rundown.strength_settings',
            'stock' => 'majsf_rundown.stocks',
            'stock_trial' => 'majsf_rundown.stocks_trial',
        ];

        $this->sap_table = (object)[
            'stock' => 'majsf_sap.Z_STOCK',
            "destination" => "majsf_sap.Z_DESTINATIONS",
            'harigami' => 'majsf_sap.Z_HARIGAMI',
            'vendor' => 'majsf_sap.Z_VENDOR'
        ];

        $this->wip_table = (object)[
            'material' => 'majsf_wip.materials'
        ];

        $this->master_table = (object)[
            'line' => 'majsf_master.ms_line',
            'transaction' => 'majsf_master.ms_transaksi',
            'storage' => 'majsf_master.ms_storage_location',
            'field' => 'majsf_master.ms_sap_fields'
        ];
    }

    public function field($type, $reference = false)
    {
        $data = $this->db_majsf->select('id,field_name,display_name,width,position,is_visible')
            ->where('type', $type)->order_by('position', 'ASC')
            ->get($this->rundown_table->field_setting)->result();

        if ($reference) {
            $data = $this->db_majsf->where_not_in('id', array_column((array)$data, 'field_name'))->get($this->master_table->field)->result();
        }

        return $data;
    }

    public function update_field($data)
    {
        return $this->db_majsf->update_batch($this->rundown_table->field_setting, $data, 'id');
    }

    public function insert_field($data)
    {
        $row = $this->db_majsf->select('MAX(position)+1 AS next_pos')->where('type', $data['type'])->get($this->rundown_table->field_setting)->row();
        $data['position'] = $row->next_pos;
        return $this->db_majsf->insert($this->rundown_table->field_setting, $data);
    }

    public function strength($type)
    {
        return $this->db_majsf->select('id,min_str,max_str,limit_str,min_str_vis,max_str_vis')
            ->where('type', $type)->get($this->rundown_table->strength_setting)->row();
    }

    public function strength_indicator($type)
    {
        return $this->db_majsf->select('id,min_str,max_str,color')
            ->where(['type' => $type, 'is_active' => 1])->get($this->rundown_table->strength_indicator)->result();
    }

    public function update_strength($data, $type)
    {
        return $this->db_majsf->update($this->rundown_table->strength_setting, $data, ['type' => $type]);
    }

    public function update_strength_indicator($data)
    {
        return $this->db_majsf->update_batch($this->rundown_table->strength_indicator, $data, 'id');
    }

    public function inventory($type = null, $data)
    {
        if (!$type && !$data) {
            $types = ['IRM INHOUSE', 'IRM OUTHOUSE', 'WIP INHOUSE', 'WIP OUTHOUSE', 'IFP INHOUSE'];

            $data = [];
            foreach ($types as $type) {
                $data[] = $this->count_type($type);
            }
        } elseif ($type && !$data) {
            $data = $this->count_type($type);
        } else {
            $data = $this->rundown($type);
        }

        return $data;
    }

    /**
     * @param string $type ['IRM','WIP INHOUSE','WIP OUTHOUSE', 'IFP OUTHOUSE','IFP INHOUSE']
     */
    public function count_type($type)
    {
        switch ($type) {
            case 'IRM INHOUSE':
                $row = $this->db_majsf->select('COUNT(MATNR) AS total')->where(['MTART' => 'IFRM', 'runout!=' => 'X', 'PROCESS' => 'TBN'])->get($this->rundown_table->stock)->row();
                break;
            case 'IRM OUTHOUSE':
                $row = $this->db_majsf->select('COUNT(MATNR) AS total')->where(['MTART' => 'HALB', 'runout!=' => 'X', 'PROCESS!=' => 'TBN'])->get($this->rundown_table->stock)->row();
                break;
            case 'WIP OUTHOUSE':
                $row = $this->db_majsf->select('COUNT(MATNR) AS total')->where(['MTART' => 'HALB', 'runout!=' => 'X', 'PROCESS!=' => 'TBN'])->get($this->rundown_table->stock)->row();
                break;
            case 'WIP INHOUSE':
                $row = $this->db_majsf->select('COUNT(MATNR) AS total')->where(['is_active' => 1])->get($this->wip_table->material)->row();
                break;
            case 'IFP INHOUSE':
                $row = $this->db_majsf->select('COUNT(MATNR) AS total')->where(['MTART' => 'IFRM', 'runout!=' => 'X'])->get($this->rundown_table->stock)->row();
                break;
        }

        return ['type' => $type, 'total' => $row->total];
    }


    public function rundown($type)
    {
        $con = [];
        switch ($type) {
            case 'IFP-INHOUSE':
                $mtart = "IFRM";
                //old
                //     return  $this->db_sap->query("SELECT `BISMT`, `MATNR`, `MAKTX`, `ZLOC`, `BEHMG`, `ZMAJPH`, `LABST`, `ZSTRENGTH`, `d1`.`EWBEZ` AS `EXTWG`, `d2`.`EWBEZ` AS `EXTWG2`, `d3`.`EWBEZ` AS `EXTWG3`
                // FROM `majsf_sap`.`Z_STOCK` AS `s`
                // LEFT JOIN " . $this->sap_table->destination . " `d1` ON `d1`.`EXTWG`=`s`.`EXTWG`
                // LEFT JOIN " . $this->sap_table->destination . " `d2` ON `d2`.`EXTWG`=`s`.`EXTWG2`
                // LEFT JOIN " . $this->sap_table->destination . " `d3`  ON `d3`.`EXTWG`=`s`.`EXTWG3`
                // WHERE `STOCK` = 'IFP'
                // AND MATNR NOT IN(SELECT MATNR FROM Z_STOCK WHERE STOCK = 'WIP' AND `LGORT` = '2300' AND `LIFNR` != '')
                // ORDER BY `s`.`EXTWG` ASC, `ZSTRENGTH` ASC")->result();

                // ->result();
                break;
            case 'IFP-OUTHOUSE':
                //old
                // return $this->db_sap->query("SELECT s.BISMT, s.MATNR, s.MAKTX, s.ZLOC, s.BEHMG, s.ZMAJPH, s.LABST, s.ZSTRENGTH, `d1`.`EWBEZ` AS `EXTWG`, `d2`.`EWBEZ` AS `EXTWG2`, `d3`.`EWBEZ` AS `EXTWG3`,SORTL
                // FROM `majsf_sap`.`Z_STOCK` AS `s`
                // LEFT JOIN `majsf_sap`.`Z_DESTINATIONS` `d1` ON `d1`.`EXTWG`=`s`.`EXTWG`
                // LEFT JOIN `majsf_sap`.`Z_DESTINATIONS` `d2` ON `d2`.`EXTWG`=`s`.`EXTWG2`
                // LEFT JOIN `majsf_sap`.`Z_DESTINATIONS` `d3` ON `d3`.`EXTWG`=`s`.`EXTWG3`
                // LEFT JOIN `majsf_sap`.`Z_STOCK` `w` ON `w`.`MATNR`=`s`.`MATNR` AND w.STOCK = 'WIP' AND w.LGORT = '2300' AND w.LIFNR != ''
                // LEFT JOIN `majsf_sap`.`Z_VENDOR` `v` ON `v`.`LIFNR`=`w`.`LIFNR`
                // WHERE s.STOCK = 'IFP'

                // AND s.MATNR IN(SELECT MATNR FROM Z_STOCK WHERE STOCK = 'WIP' AND `LGORT` = '2300' AND `LIFNR` != '')
                // ORDER BY `s`.`EXTWG` ASC, `ZSTRENGTH` ASC")->result();
                break;
            case 'IRM-OUTHOUSE':
                $mtart = "IFRM";
                $con = array_merge($con, ['PROCESS!=' => 'TBN']);
                break;
            case 'IRM-INHOUSE':
                $mtart = "IFRM";
                $con = array_merge($con, ['PROCESS' => 'TBN']);
                break;
                //old
                // return $this->db_sap->select('ZNO,MAKTX,BISMT,MATNR,BEHMG,LGORT,MODEL,ZPLNPH,ZTANGGAL,ZJAM,ZLOC,ZBQ,LABST,ZQTY_DELAY,ZQTY_GR,ZSTRENGTH')
                //     ->where(['STOCK' => 'IRM'])->order_by('ZSTRENGTH', 'ASC')
                //     ->get($this->sap_table->stock)
                //     ->result();
            case 'WIP-INHOUSE':
                //old
                // return $this->db_wip->select('DISTINCT(m.MATNR) AS MATNR,m.id,h.MAKTX,h.BISMT,line_alias,m.line_id,sm.LABST,CAST(SUM(s.ZPLNPH*h.MNGKO) AS DECIMAL(10,0)) AS ZPLPNH, IFNULL(CAST(SUM(s.ZPLNPH*h.MNGKO)/16 AS DECIMAL(10,2)) ,0) AS ZMAJPH , IFNULL(CAST((sm.LABST / SUM(s.ZPLNPH*h.MNGKO)) AS DECIMAL(10,2)) ,0) AS ZSTRENGTH,project_id,m.EXTWG,m.EXTWG2,m.EXTWG3')
                //     ->from($this->wip_table->material . ' AS m')
                //     ->join($this->sap_table->harigami . ' h', 'h.MATNR=m.MATNR')
                //     ->join($this->sap_table->stock . ' sm', 'sm.MATNR=m.MATNR')
                //     ->join($this->sap_table->stock . ' s', 's.MATNR=h.MOTHER_PART')
                //     ->join($this->master_table->line . ' l', 'l.line_id=m.line_id')
                //     ->where(['s.STOCK' => 'IFP', 'sm.STOCK' => 'WIP', 'm.is_active' => 1])
                //     ->group_by('m.MATNR')
                //     ->order_by('line_alias', 'ASC')->get()
                //     ->result();

                // $extwg = $this->destination(['destination_name' => $destination])->EXTWG;
                return $this->wip_inhouse_data();
                break;
            case 'WIP-OUTHOUSE':
                $mtart = "HALB";
                //old
                // return $this->db_wip->select('DISTINCT(sm.MATNR),h.MAKTX,h.BISMT, s.MODEL,SORTL,sm.LABST,CAST(SUM(s.ZPLNPH*h.MNGKO)AS DECIMAL(10,0)) AS ZPLPNH,IFNULL(CAST(SUM(s.ZPLNPH*h.MNGKO)/16 AS DECIMAL(10,2)) ,0) AS ZMAJPH, IFNULL(CAST((sm.LABST / SUM(s.ZPLNPH*h.MNGKO)) AS DECIMAL(10,2)) ,0) AS ZSTRENGTH')
                //     ->from($this->sap_table->stock . ' AS sm')
                //     ->join($this->sap_table->harigami . ' h', 'h.MATNR=sm.MATNR')
                //     ->join($this->sap_table->stock . ' s', 's.MATNR=h.MOTHER_PART')
                //     ->join($this->sap_table->vendor . ' v', 'v.LIFNR=sm.LIFNR')
                //     ->where(['s.STOCK' => 'IFP', 'sm.STOCK' => 'WIP', 'sm.LIFNR !=' => ''])
                //     ->group_by('sm.MATNR')
                //     ->order_by('s.MODEL', 'ASC')
                //     ->get()
                //     ->result();
                break;
            default:
                return [];
                break;
        }

        return $this->db_sap->where(array_merge($con, ['MTART' => $mtart]))->get($this->rundown_table->stock)->result();
    }

    public function rundown_all()
    {
        return $this->db_sap->get($this->rundown_table->stock)->result();
    }

    /**
     * @param String $EWBZ ['ADM P1','ADM P4','ADM P5','MKM','MMKI','HPM','HMMI','SUZUKI']
     */
    public function destination($con)
    {
        return $this->db_sap->where($con)->get($this->sap_table->destination)->row();
    }

    public function wip_inhouse_data($extwg = null, $project = null)
    {
        $this->db_wip->select('DISTINCT(m.MATNR) AS MATNR,m.id,sm.ZTANGGAL,sm.ZJAM,m.project_id,h.MAKTX,h.BISMT,line_alias,m.line_id,sm.LABST,
        CAST(SUM(s.ZPLNPH*h.MNGKO) AS DECIMAL(10,0)) AS ZPLNPH, IFNULL(CAST(SUM(s.ZPLNPH*h.MNGKO)/16 AS DECIMAL(10,2)) ,0) AS ZMAJPH , 
        IF(SUM(s.ZPLNPH*h.MNGKO)<1,CAST(sm.LABST AS DECIMAL(10,2)),IFNULL(CAST((sm.LABST / SUM(s.ZPLNPH*h.MNGKO)) AS DECIMAL(10,2)) ,0)) AS ZSTRENGTH,
        CONCAT(sm.ZTANGGAL," ",sm.ZJAM) AS updated_at,m.EXTWG,m.EXTWG2,m.EXTWG3,d1.destination_name AS DEST1, d2.destination_name AS DEST2, d3.destination_name AS DEST3')
            ->from($this->wip_table->material . ' AS m')
            ->join($this->sap_table->harigami . ' h', 'h.MATNR=m.MATNR')
            ->join($this->sap_table->stock . ' sm', 'sm.MATNR=m.MATNR')
            ->join($this->sap_table->stock . ' s', 's.MATNR=h.MOTHER_PART')
            ->join($this->master_table->line . ' l', 'l.line_id=m.line_id', 'LEFT')
            ->join($this->sap_table->destination . ' d1', 'm.EXTWG=d1.EXTWG', 'LEFT')
            ->join($this->sap_table->destination . ' d2', 'm.EXTWG2=d2.EXTWG', 'LEFT')
            ->join($this->sap_table->destination . ' d3', 'm.EXTWG3=d3.EXTWG', 'LEFT')
            // ->where(['s.STOCK' => 'IFP', 'sm.STOCK' => 'WIP', 's.MODEL' => $path])
            ->where(['s.STOCK' => 'IFP', 'sm.STOCK' => 'WIP', 'm.is_active' => 1]);

        if ($extwg && $project) {
            $this->db_wip->like(['project_id' => $project])
                ->group_start()
                ->where('m.EXTWG', $extwg)
                ->or_where('m.EXTWG2', $extwg)
                ->or_where('m.EXTWG3', $extwg)
                ->group_end();
        } elseif ($extwg) {
            $this->db_wip->group_start()
                ->where('m.EXTWG', $extwg)
                ->or_where('m.EXTWG2', $extwg)
                ->or_where('m.EXTWG3', $extwg)
                ->group_end();
        }

        return  $this->db_wip->group_by('m.MATNR')
            ->order_by('ZSTRENGTH', 'ASC')->get()
            ->result();
    }

    public function insert($data)
    {
        return $this->db_majsf->insert($this->wip_table->material, $data);
    }
    public function update($id, $data)
    {
        return $this->db_majsf->update($this->wip_table->material, $data, ['id' => $id]);
    }

    
    public function import_old($data, $matnr)
    {
        $exist = $this->db_majsf->select('matnr')->where_in($matnr)->get($this->rundown_table->stock)->result_array();

        $exist = array_column($exist, 'matnr');
        // die_data($data);

        $insert = [];
        $update = [];
        foreach ($data as $item) {
            if (in_array($item['MATNR'], $exist)) {
                $update[] = array_merge($item, ['updated_at' => date('Y-m-d H:i:s')]);
                $update[] = $item;
            } else {
                $insert[] = $item;
            }
        }

        $this->db_majsf->trans_start();
        $this->db_majsf->trans_complete();
        if ($insert) {
            $this->db_majsf->insert_batch($this->rundown_table->stock, $insert);
        }

        if ($update) {
            $this->db_majsf->update_batch($this->rundown_table->stock, $update, 'MATNR');
        }

        if ($this->db_majsf->trans_status() === true) {
            return ['insert' => $insert, 'update' => $update];
        } else {
            return ['message' => 'Failed to insert/update data. Something went wrong. Please check your source file is correct'];
        }
    }
    public function import_trial($data, $matnr,$sortl,$mtart)
    {
        $exist = $this->db_majsf->select('matnr')->where_in($mtart)->where_in($matnr)->get($this->rundown_table->stock_trial)->result_array();

        $exist = array_column($exist, 'matnr');
        // die_data($data);
        
        $insert = [];
        $update = [];
        foreach ($data as $item) {

            if ($item['runout'] == "") {
                // var_dump($item['MATNR']);
                if (in_array(trim($item['MATNR']), $exist)) {
                    // $update[] = array_merge($item, ['updated_at' => date('Y-m-d H:i:s')]);
                    $update[] = $item;
                } else {
                    // var_dump("insert " . $item['MATNR']);
                    $insert[] = $item;
                }
            } else {
            }
        }

        if ($insert) {
            // var_dump($insert);
            $this->db_majsf->trans_start();
            $status = $this->db_majsf->insert_batch($this->rundown_table->stock_trial, $insert);
            $this->db_majsf->trans_complete();
            // if ($this->db_majsf->trans_status() === FALSE) {
            //     // tampilkan query error
            //     $error = $this->db_majsf->error();
            //     var_dump($error);
            // }
            var_dump('Insert : ' + $status);
            if ($this->db->trans_status() === FALSE) {
                return ['insert' => 'Failed to insert data. Something went wrong. Please check your source file is correct'];
            } else {
                return ['insert' => 'Insert Data Success'];
            }
        }

        if ($update) {
            // var_dump($update);
            $this->db_majsf->trans_start();
            $status = $this->db_majsf->update_batch($this->rundown_table->stock_trial, $update, 'MATNR');
            $this->db_majsf->trans_complete();

            var_dump('Update : ' + $status);
            if ($this->db->trans_status() === FALSE) {
                return ['update' => 'Failed to update data. Something went wrong. Please check your source file is correct'];
            } else {
                return ['update' => 'Update Data Success'];
            }
        }

        // if ($this->db_majsf->trans_status() === false) {
        //     return ['message' => 'Failed to insert/update data. Something went wrong. Please check your source file is correct'];
        // }
    }
    public function import($data, $matnr, $bismt,$mtart)
    {
        $exist = $this->db_majsf->select('matnr')->where('MTART',$mtart[0])->where_in($matnr)->where_in($bismt)->get($this->rundown_table->stock)->result_array();

        
        $exist = array_column($exist, 'matnr');
        // die_data($data);
        
        $insert = [];
        $update = [];
        $updateRunout = [];

        foreach ($data as $item) {
            if (in_array(trim($item['MATNR']), $exist)) {
                    $update[] = array_merge($item, ['updated_at' => date('Y-m-d H:i:s')]);
                    $update[] = $item;
            } else {
                $insert[] = $item;
            }
            // if ($item['runout'] == "") {
            //     if (in_array(trim($item['MATNR']), $exist)) {
            //         $update[] = array_merge($item, ['updated_at' => date('Y-m-d H:i:s')]);
            //         $update[] = $item;
            //     } else {
            //         $insert[] = $item;
            //     }
            // } else {
            //     // kalau ada runout, update hanya kolom runout
            //     if (in_array(trim($item['MATNR']), $exist)) {
            //         $updateRunout[] = [
            //             'MATNR'   => $item['MATNR'],
            //             'runout'  => $item['runout'],
            //             'updated_at' => date('Y-m-d H:i:s')
            //         ];
            //     }
            // }
        }

         // proses insert
        if ($insert) {
            $this->db_majsf->trans_start();
            $this->db_majsf->insert_batch($this->rundown_table->stock, $insert);
            $this->db_majsf->trans_complete();
        }

        // proses update normal
        if ($update) {
            $this->db_majsf->trans_start();
            $this->db_majsf->update_batch($this->rundown_table->stock, $update, 'MATNR');
            $this->db_majsf->trans_complete();
        }

        // proses update runout SELALU dijalankan di akhir
        if ($updateRunout) {
            $this->db_majsf->trans_start();
            $this->db_majsf->update_batch($this->rundown_table->stock, $updateRunout, 'MATNR');
            $this->db_majsf->trans_complete();
        }

        return [
            'insert'  => $insert ? 'Insert Data Success' : 'No insert',
            'update'  => $update ? 'Update Data Success' : 'No update',
            'runout'  => $updateRunout ? 'Runout Update Success' : 'No runout update',
        ];
        // if ($this->db_majsf->trans_status() === false) {
        //     return ['message' => 'Failed to insert/update data. Something went wrong. Please check your source file is correct'];
        // }
    }

    public function get_resume_stock_history($area, $alias=null, $group=null)
    {
        if (!$group) {
            $res['hour'] = $this->db->query("			
                SELECT *, TIME(created_date) as time FROM majsf_rundown.resume_stocks_history WHERE 
                `area` = '".$area."' AND alias_name = '".$alias."'
                AND DATE(created_date) = CURDATE() AND MINUTE(created_date) = '15'
                ORDER BY customer, model, created_date
            ");
            $res['minute'] = $this->db->query("			
                SELECT *, TIME(created_date) as time FROM majsf_rundown.resume_stocks_history WHERE 
                `area` = '".$area."' AND alias_name = '".$alias."'
                AND created_date >=
                    CASE 
                        WHEN MINUTE(NOW()) < 15 
                        THEN DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00'), INTERVAL -1 HOUR)
                        ELSE DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00')
                    END
                AND created_date <
                    CASE 
                        WHEN MINUTE(NOW()) < 15 
                        THEN DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00')
                        ELSE DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00'), INTERVAL 1 HOUR)
                    END
                ORDER BY customer, model, created_date
            ");
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($this->db->last_query());
                var_dump($error);
            }
   
        } else {
            $res['hour'] = $this->db->query("			
                SELECT *, TIME(created_date) as time FROM majsf_rundown.resume_stocks_history WHERE 
                `area` = '".$area."' AND group_name = '".$group."'
                AND DATE(created_date) = CURDATE() AND MINUTE(created_date) = '15'
                ORDER BY customer, model, created_date
            ");
            $res['minute'] = $this->db->query("			
                SELECT *, TIME(created_date) as time FROM majsf_rundown.resume_stocks_history WHERE 
                `area` = '".$area."' AND group_name = '".$group."'
                AND created_date >=
                    CASE 
                        WHEN MINUTE(NOW()) < 15 
                        THEN DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00'), INTERVAL -1 HOUR)
                        ELSE DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00')
                    END
                AND created_date <
                    CASE 
                        WHEN MINUTE(NOW()) < 15 
                        THEN DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00')
                        ELSE DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d %H:15:00'), INTERVAL 1 HOUR)
                    END
                ORDER BY customer, model, created_date
            ");
            $error = $this->db->error(); 

            if ($error['code'] != 0) {
                var_dump($this->db->last_query());
                var_dump($error);
            }
        }
        
        

        $this->sql = $this->db->last_query();
        $this->count = $res['hour']->num_rows();
        $res['hour'] = $res['hour']->result_array();
        $this->count = $res['minute']->num_rows();
        $res['minute'] = $res['minute']->result_array();
        return ($this->count) ? $res : [];
    }
}
