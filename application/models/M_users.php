<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_users extends BD_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database ='default';
        $this->table ='users';
        $this->key ='username';

        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_user_list()
    {
        $this->db->select("username, concat(first_name,' ',last_name) fullname, status_lock, sto.description, id")
            ->join('groups_sto as sto', 'sto.sto_group_id = u.group_sto_id', 'left')
            ->where_not_in('username', ['administrator',$this->user_data->username])
            ->order_by('username', 'ASC');
        $res = $this->db->get("users u");
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function get_user_permission($username)
    {
        $this->db->select("u.username, concat(first_name,' ',last_name) fullname,permission")
        ->join($this->users_table->permissions.' as up','u.username = up.username AND up.app =\''.$this->app.'\'','left')
        ->where_not_in('u.username', ['administrator'])
        ->where('u.username',$username)
        ->order_by('u.username', 'ASC');
        $res = $this->db->get($this->users_table->users.' as u');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : [];
    }
    public function get_user_data($username, $select = '*')
    {
        $this->db->select($select)
        ->join('groups_sto as sto', 'sto.sto_group_id = u.group_sto_id', 'left')
        ->where('u.username', $username);
        $res = $this->db->get($this->users_table->users.' as u');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->row() : [];
    }
    public function insert_permission($data, $check = null)
    {
        $this->table ='permissions';
        return $this->insert($data, $check);
    }

    public function update_permission($data = null, $key = null, $where = null, $check = null)
    {
        $this->table ='permissions';
        return $this->update_data($data, $key, $where, $check);
    }

    public function get_user_lock($username)
    {
        $query = $this->db->query("SELECT username
    FROM users
    WHERE username = '$username' AND status_lock = 'LOCK'");
        $result = $query->row();
        return !empty($result) ? $result->username : '';
    }
    public function get_group_sto()
    {
        $res = $this->db->get('groups_sto');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result_array() : [];
    }

    ////////////////////////////////////////////////////////////////////////////// FAHMI SANTOSO //////////////////////////////////////////////////////////////////////////////////////

    public function get_permission_quality_database($username)
    {
        $this->table ='permissions';
        $this->db->select('permission_quality_database');
        $this->db->from($this->table);
        $this->db->where('username', $username);
        $query = $this->db->get();

        if ($query->num_rows() > 0) {
            return $query->row()->permission_quality_database;
        } else {
            return null;
        }
    }
    
    ////////////////////////////////////////////////////////////////////////////// FAHMI SANTOSO //////////////////////////////////////////////////////////////////////////////////////
}
