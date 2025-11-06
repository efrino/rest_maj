<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_display extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_andon';
        $this->table = 'display_management_andon';
        $this->table_data = (object)[
            'main' => 'display_management_andon',
            'list' => 'list_display_andon',
        ];
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_data_andon($parameter)
    {
        $where_line = is_numeric($parameter) ? " main.id =  '" . $parameter . "'" : "short_link = '$parameter'";

        return $this->db->query("SELECT child.*, LIST.link FROM display_management_andon main
            LEFT JOIN list_display_andon child ON child.display_id = main.id
            INNER JOIN list_andon LIST ON LIST.id = child.andon_id
            WHERE $where_line  GROUP BY child.id
            order by child.urut")->result();
    }

    public function check_data($short_link)
    {
        $this->db->where('short_link', $short_link);
        $query = $this->db->get($this->table_data->main);

        return $query->num_rows();
    }


    public function check_list_data($display_id, $andon_id, $parameter)
    {
        $this->db->where('display_id', $display_id);
        $this->db->where('andon_id', $andon_id);
        $this->db->where('parameter', $parameter);
        $query = $this->db->get($this->table_data->list);

        return $query->num_rows();
    }

    public function delete_data($data = null)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $this->db->where($data);
        $this->db->delete($this->table_data->list);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            // $this->update_display(false);
            return true;
        }
    }

    public function move($data = null)
    {
        $pos_old = $data['urut'];
        $pos_new = $data['move'] == 'down' ? $pos_old++ : $pos_old--;
        $pos_tmp = 99;

        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $this->db->where(array('urut' => $pos_old))->update($this->table_data->list, array('urut' => $pos_tmp));
        $this->db->where(array('urut' => $pos_new))->update($this->table_data->list, array('urut' => $pos_old));
        $this->db->where(array('urut' => $pos_tmp))->update($this->table_data->list, array('urut' => $pos_new));
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            // $this->update_display(false);
            return true;
        }
    }

    public function check_order($id)
    {
        $query = $this->db->select('urut')
            ->where('display_id', $id)
            ->order_by('urut', 'DESC')
            ->limit(1)
            ->get($this->table_data->list);

        $result = $query->row();
        return $result ? (int)$result->urut : 0;
    }
}
