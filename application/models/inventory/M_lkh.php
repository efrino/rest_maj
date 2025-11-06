<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_lkh extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_sap');
        $this->table = 'lkh_press';
        $this->table_welding = 'lkh_welding';
        $this->database = 'db_inv';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_material($TAG = 'LKH-STP')
    {
        $params = ['RPT' => 'PART', 'ACTION' => 'READ', 'PTAG' => $TAG];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function get_data($TAG = 'LKH-STP', $PERIOD = '', $LINE)
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'READ', 'PTAG' => $TAG, 'PPERIOD' => $PERIOD, 'PLINE' => $LINE];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function get_data_export($TAG = 'LKH-STP', $PERIOD = '')
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'READ_EXPORT', 'PTAG' => $TAG, 'PPERIOD' => $PERIOD];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function get_data_now($TAG = 'LKH-STP', $PERIOD = '')
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'READ_NOW', 'PTAG' => $TAG, 'PPERIOD' => str_replace('-', '', $PERIOD)];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function insert_sap($data = [])
    {
        if ($data) {
            $data['RPT'] = 'LKH';
            $data['ACTION'] = 'CREATE';
            var_dump($data);
            $response =  $this->M_sap->getFunction('Z_RFC_LKH', $data, [], false);
            return json_decode($response);
        }
        return false;
    }

    public function delete_sap($id)
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'DELETE', 'PPRIMARY' => $id];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return json_decode($response);
    }

    public function insert_data($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'part_number' => $data['part_number']))->get($this->table);
            if ($check->num_rows()) {
                $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'part_number' => $data['part_number']))
                    ->set(array(
                        'date'        => $data['date'],
                        'shift'         => $data['shift'],
                        'part_number'       => $data['part_number'],
                        'part_name'        => $data['part_name'],
                        'qty_sap'        => $data['qty_sap'],
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $data);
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

    public function insert_data_welding($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'part_number' => $data['part_number']))->get($this->table_welding);
            if ($check->num_rows()) {
                $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'part_number' => $data['part_number']))
                    ->set(array(
                        'qty_sap'        => $data['qty_sap'],
                        'update_date'     => date("Y-m-d H:i:s")
                    ))->update($this->table_welding);
            } else {
                $this->db->insert($this->table_welding, $data);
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

    public function get_qty($date, $shift)
    {
        return $this->db->query("SELECT act_rh as qty, reject_rh qty_ng,
        part_rh as part_number, date, shift, NOW() as insert_date
        FROM display_achievement_new
        where date ='$date' AND shift = '$shift' AND status = 'FP'
        GROUP BY   part_rh")->result_array();
    }

    public function get_qty_lh($date, $shift)
    {
        return $this->db->query("SELECT act_lh as qty, reject_lh qty_ng,
        part_lh as part_number, date, shift, NOW() as insert_date
        FROM display_achievement_new
        where date ='$date' AND shift = '$shift' AND status = 'FP'
        GROUP BY   part_lh")->result_array();
    }

    public function update_qty($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $item['part_number'], 'date' => $item['date'], 'shift' => $item['shift']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item['part_number'], 'date' => $item['date'], 'shift' => $item['shift']))
                    ->set(array(
                        'qty'  => $item['qty'],
                        'qty_ng'  => $item['qty_ng'],
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $item);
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

    public function update_qty_lh($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $item['part_number'], 'date' => $item['date'], 'shift' => $item['shift']))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item['part_number'], 'date' => $item['date'], 'shift' => $item['shift']))
                    ->set(array(
                        'qty'  => $item['qty'],
                        'qty_ng'  => $item['qty_ng'],
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
            } else {
                $this->db->insert($this->table, $item);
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

    public function update_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        foreach ($data as $item) {
            $zdate = $item->ZDATE;
            $period = substr($zdate, 0, 4);
            $month = substr($zdate, 4, 2);
            $day = substr($zdate, 6, 2);
            $date = $period . '-' . $month . '-' . $day;
            $check = $this->db->where(array('part_number' => $item->MATNR, 'date' => $date, 'shift' => $item->ZSHIFT))->get($this->table);

            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item->MATNR, 'date' => $date, 'shift' => $item->ZSHIFT))
                    ->set(array(
                        'job_number'  => $item->BISMT,
                        'model'  => $item->ZPROJECT,
                        'update_date'       => date("Y-m-d H:i:s"),
                    ))->update($this->table);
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

    public function get_data_line_wld()
    {
        return $this->db->query("SELECT * from ms_part_welding a LEFT JOIN ms_data_kanban b ON a.part_number = b.part_number GROUP BY a.part_number, a.line")->result_array();
    }

    public function update_ms_welding($data = null)
    {
        if ($data == null) {
            return false;
        }

        $this->db->trans_start();
        foreach ($data as $item) {
            $check = $this->db->where(array('part_number' => $item['part_number']))->get($this->table_welding);
            if ($check->num_rows()) {
                $this->db->where(array('part_number' => $item['part_number']))
                    ->set(array(
                        'line'        => $item['line'],
                        'model'       => $item['model'] ? $item['model'] : '-',
                        'job_number'  => $item['job_number'] ? $item['job_number'] : '-',
                        'lotsize'     => $item['lotsize'],
                        'qty_kbn'     => $item['qty_kbn'],
                        'update_date' => date("Y-m-d H:i:s"),
                    ))->update($this->table_welding);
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

    public function get_data_table($date)
    {
        return $this->db->query("SELECT *,
        SUM(CASE
            WHEN shift = '1' THEN qty_sap ELSE 0 END
        ) AS qty_shift_1,
        SUM(CASE
            WHEN shift = '2' THEN qty_sap ELSE 0 END
        ) AS qty_shift_2,
        SUM(CASE
            WHEN shift = '1' THEN plan ELSE 0 END
        ) AS plan_shift_1,
        SUM(CASE
            WHEN shift = '2' THEN plan ELSE 0 END
        ) AS plan_shift_2,
        SUM(CASE
            WHEN shift = '1' THEN qty_ng ELSE 0 END
        ) AS ng_shift_1,
        SUM(CASE
            WHEN shift = '2' THEN qty_ng ELSE 0 END
        ) AS ng_shift_2
        FROM lkh_welding
        WHERE DATE = '$date' and line is null
        GROUP BY part_number")->result_array();
    }

    public function get_data_welding($date, $line)
    {
        $where_line = $line ? " AND line =  '" . $line . "'" : "";
        return $this->db->query("SELECT *,
        SUM(CASE
            WHEN shift = '1' THEN qty_sap ELSE 0 END
        ) AS qty_shift_1,
        SUM(CASE
            WHEN shift = '2' THEN qty_sap ELSE 0 END
        ) AS qty_shift_2,
        SUM(CASE
            WHEN shift = '1' THEN plan ELSE 0 END
        ) AS plan_shift_1,
        SUM(CASE
            WHEN shift = '2' THEN plan ELSE 0 END
        ) AS plan_shift_2,
        SUM(CASE
            WHEN shift = '1' THEN qty_ng ELSE 0 END
        ) AS ng_shift_1,
        SUM(CASE
            WHEN shift = '2' THEN qty_ng ELSE 0 END
        ) AS ng_shift_2
        FROM lkh_welding
        WHERE DATE = '$date' $where_line and line is not null
        GROUP BY part_number order by line, part_number")->result_array();
    }

    public function get_data_so($date)
    {
        $params = ['RPT' => 'RPT_SOMKT', 'ACTION' => 'DATE', 'ZVDATU' => $date];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }
}
