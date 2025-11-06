<?php

class M_table extends CI_Model
{
    public $data = [];

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set("Asia/Jakarta");
        $this->load->library('session');
        $this->database = 'db_lcd_display';
        $this->table    = 'menu';
        $this->key      = 'id';
        $this->select   = '*';
    }

    public function set_params($database = 'db_lcd_display', $table = 'menu', $key = 'id')
    {
        $this->database = $database;
        $this->table = $table;
        $this->key = $key;
    }

    public function get_running_id($key, $running_id, $where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        $this->my_db->like($key, $running_id, 'after');
        $this->my_db->order_by('create_date', 'desc');
        $this->my_db->order_by($key, 'desc');
        if ($where != null) {
            foreach ($where as $k => $v) {
                $this->my_db->where($k, $v);
            }
        }

        $res = $this->my_db->get($this->table);
        $this->sql = $this->my_db->last_query();
        if (!$res->num_rows()) {
            return $running_id . "0001";
        } else {
            $data = $res->row();
            $new_id = (int)substr($data->$key, strlen($running_id)) + 1;
            $len = strlen($new_id);
            for ($i = 4; $i > $len; $i--) {
                $new_id = '0' . $new_id;
            }
            return $running_id . $new_id;
        }
    }
    private function check_exist($data = null, $check = [], $id = null)
    {
        if (!count($check)) {
            return false;
        }
        foreach ($check as $key) {
            $this->my_db->where($key, $data[$key]);
        }
        if ($id != null) {
            $this->my_db->where($this->key . " !=", $id);
        }

        $dt               = $this->my_db->get($this->table);
        $this->data_exist = $dt->row();
        $this->exist      = $dt->num_rows();

        $this->sql = $this->my_db->last_query();
        if ($this->exist) {
            return true;
        }
        return false;
    }
    public function insert($data, $check = null)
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
            $this->my_db->insert($this->table, $data);
            $this->sql = $this->my_db->last_query();
            if ($this->my_db->trans_status() === FALSE) {
                $this->my_db->trans_rollback();
                return false;
            } else {
                $this->my_db->trans_commit();
                $key = $this->key;
                $this->id  = $this->get_data_row($data)->$key;
                return true;
            }
        }
    }
    public function insert_batch($data)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($data == null) {
            return false;
        } else {
            $this->my_db->trans_start();
            $this->my_db->insert_batch($this->table, $data);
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

    public function update_data($data = null, $key = null, $where = null, $check = null)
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
            $this->my_db->update($this->table, $data);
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

    public function get_data($value = "", $key = "", $where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);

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
        $this->my_db->select($this->select);
        $res = $this->my_db->get($this->table);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }

    public function search_data($value = "", $fields = null, $where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);

        if ($fields != null && $value != "") {
            $this->my_db->group_start();
            foreach ($fields as $fields) {
                $this->my_db->or_like($fields, $value, 'both');
            }
            $this->my_db->group_end();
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
        $res         = $this->my_db->get($this->table);
        $this->sql   = $this->my_db->last_query();
        $this->count = $res->num_rows();
        $result      = $res->result();
        return ($this->count) ? $result : false;
    }

    public function get_data_row($where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($where != null) {
            foreach ($where as $key => $value) {
                if ($value == null) {
                    $this->my_db->where($key);
                } else {
                    $this->my_db->where($key, $value);
                }
            }
        } else {
            $this->count = 0;
            return false;
        }

        $this->my_db->select($this->select);
        $res = $this->my_db->get($this->table);
        $this->sql = $this->my_db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : false;
    }

    public function delete($where = null)
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        $this->my_db->trans_start();
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($where != null) {
            foreach ($where as $key => $value) {
                if ($value == null) {
                    $this->my_db->where($key);
                } else {
                    $this->my_db->where($key, $value);
                }
            }
        } else {
            return false;
        }
        $this->my_db->delete($this->table);
        $this->sql = $this->my_db->last_query();
        if ($this->my_db->trans_status() === FALSE) {
            $this->my_db->trans_rollback();
            return false;
        } else {
            $this->my_db->trans_commit();
            return true;
        }
    }
    public function select($select = '')
    {
        $this->my_db = $this->load->database($this->database, TRUE);
        if ($select != '')
            $this->select = $select;
    }
}
