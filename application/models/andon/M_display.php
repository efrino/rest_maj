<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_display extends BD_Model
{
  public function __construct()
  {
    parent::__construct();
    $this->database = 'db_andon';
    $this->table = 'list_department';
    $this->db = $this->load->database($this->database, TRUE);
  }

  public function get_data_andon($value = "", $key = "", $where = null)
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
    $res = $this->my_db->get('list_andon');
    $this->sql = $this->my_db->last_query();
    $this->count = $res->num_rows();
    return ($this->count) ? $res->result() : false;
  }

  public function get_data_dashboard($value = "", $key = "", $where = null)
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
    $res = $this->my_db->get('list_dashboard');
    $this->sql = $this->my_db->last_query();
    $this->count = $res->num_rows();
    return ($this->count) ? $res->result() : false;
  }

  public function check_data()
  {
    return $this->db->query("SELECT * FROM list_andon where nama_department='" . $this->input->post('nama_department') . "' and nama_andon='" . $this->input->post('nama_andon') . "'")->num_rows();
  }

  public function insert_data($data, $check = null)
  {
    $this->my_db = $this->load->database($this->database, TRUE);
    if ($data == null) {
      return false;
    } else {
      if ($check != null) {
        if ($this->check_exist($data, $check)) {
          return false;
        }
      }
      $this->my_db->trans_start();
      $this->my_db->insert('list_andon', $data);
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

  public function update_data_andon($data = null, $key = null, $where = null, $check = null)
  {
    $this->my_db = $this->load->database($this->database, TRUE);
    if ($data == null && $key == null && $where == null) {
      return false;
    } else {
      if ($check != null) {
        if ($this->check_exist($data, $check, $key)) {
          return false;
        }
      }
      $this->my_db->trans_start();
      if ($key != null) {
        $this->my_db->where($this->key, $key);
      }
      if ($where != null) {
        foreach ($where as $k => $v) {
          $this->my_db->where($k, $v);
        }
      }
      $this->my_db->update('list_andon', $data);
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

  public function get_dashboard_dept()
  {
    $res = $this->db->query("
      SELECT dp.nama_department, dp.photo_data, dp.photo_type FROM list_department dp
      INNER JOIN list_dashboard db ON db.nama_department = dp.nama_department
      GROUP BY db.nama_department
      ");
    $this->sql = $this->db->last_query();
    $this->count = $res->num_rows();
    return ($this->count) ? $res->result() : [];
  }
  public function get_data_dept()
  {
    $res = $this->db->query("
       SELECT
        dp.nama_department,
        dp.photo_data,
        dp.photo_type,
        COUNT(db.nama_department) jumlah_andon,
        COUNT(da.nama_department) jumlah_aplikasi
      FROM
        list_department dp
        INNER JOIN list_andon db ON db.nama_department = dp.nama_department
        LEFT JOIN list_dashboard da ON da.nama_department = dp.nama_department
      GROUP BY
        db.nama_department
      ");
    $this->sql = $this->db->last_query();
    $this->count = $res->num_rows();
    return ($this->count) ? $res->result() : [];
  }

  public function check_data_dashboard()
  {
    return $this->db->query("SELECT * FROM list_dashboard where nama_department='" . $this->input->post('nama_department') . "' and nama_dashboard='" . $this->input->post('nama_dashboard') . "'")->num_rows();
  }

  public function update_data_dashboard($data = null, $key = null, $where = null, $check = null)
  {
    $this->my_db = $this->load->database($this->database, TRUE);
    if ($data == null && $key == null && $where == null) {
      return false;
    } else {
      if ($check != null) {
        if ($this->check_exist($data, $check, $key)) {
          return false;
        }
      }
      $this->my_db->trans_start();
      if ($key != null) {
        $this->my_db->where($this->key, $key);
      }
      if ($where != null) {
        foreach ($where as $k => $v) {
          $this->my_db->where($k, $v);
        }
      }
      $this->my_db->update('list_dashboard', $data);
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

  public function insert_data_dashboard($data, $check = null)
  {
    $this->my_db = $this->load->database($this->database, TRUE);
    if ($data == null) {
      return false;
    } else {
      if ($check != null) {
        if ($this->check_exist($data, $check)) {
          return false;
        }
      }
      $this->my_db->trans_start();
      $this->my_db->insert('list_dashboard', $data);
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

  public function get_total_cycle()
  {
    $today = date('Ymd');
    $tomorrow = date('Ymd', strtotime('+1 day'));
    $query = $this->db->query("SELECT customer, COUNT(distinct cycle) cylce FROM majsf_inventory.cycle_delivery_sap  WHERE vdatu BETWEEN '$today' AND '$tomorrow' GROUP BY customer");
    $this->sql = $this->db->last_query();
    $this->count = $query->num_rows();
    return ($this->count) ? $query->result() : [];
  }

  public function get_cycle_now()
  {
    $date = date('Ymd');
    $query = $this->db->query("SELECT 
  customers.customer, COALESCE(
  CASE 
  WHEN sap.customer = 'ADM PLANT 5' THEN MIN(cycle)
  WHEN sap.customer = 'ADM PLANT 4' THEN MAX(cycle) END, 
  0
  ) AS cycle_now
  FROM 
  (
  SELECT 'ADM PLANT 5' AS customer UNION ALL
  SELECT 'ADM PLANT 4') AS customers
  LEFT JOIN majsf_inventory.cycle_delivery_sap sap ON sap.customer = customers.customer AND VDATU = '$date' AND HOUR(ETA) = HOUR(CURRENT_TIME())
  GROUP BY 
  customers.customer;
  ");
    $this->sql = $this->db->last_query();
    $this->count = $query->num_rows();
    return ($this->count) ? $query->result() : [];
  }
}
