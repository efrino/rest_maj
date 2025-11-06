<?php if (!defined('BASEPATH')) exit('No direct script allowed');
class M_kanban_circulation extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->database = 'db_inv';
        $this->table = 'kanban_circulation';
        $this->table_error = 'error_messages';
        $this->db = $this->load->database($this->database, TRUE);
    }

    public function get_kanban_wait_sap($MATNR)
    {
        $params = ['RPT' => 'LKH', 'ACTION' => 'CEK_QTY', 'PMATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_LKH', $params, [], false);
        return $response;
    }

    public function insert_kanban_wait($data)
    {
        if ($data == null) {
            return false;
        }
        $this->db->trans_start();
        $check = $this->db->where(array('part_number' => $data['part_number'], 'id_kanban' => $data['id_kanban']))->get($this->table);
        if ($check->num_rows()) {
            $this->db->where(array('part_number' => $data['part_number'], 'id_kanban' => $data['id_kanban']))
                ->set(array(
                    'status'        => $data['status'],
                    'user_updated'      => NULL,
                    'updated_at'        => NULL
                ))->update($this->table);
        } else {
            $this->db->insert($this->table, $data);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }

    public function set_sap_kanban_empty($PKKEY)
    {
        $params = ['RPT' => 'PRESS', 'STATUS' => '2', 'PKKEY' => $PKKEY];
        $response =  $this->M_sap->getFunction('Z_RFC_EMPTY2', $params, [], false);
        return $response;
    }

    public function update_status_kanban($id_kanban, $status_change)
    {
        if ($id_kanban == null) {
            return false;
        }

        switch($status_change){
            case 'FULL':
                $status_value = '5';
                break;
            case 'EMPTY':
                $status_value = '2';
                break;
            default:
                $status_value = '1';
        }

        $this->db->trans_start();

        $data = [
            'status' => $status_value
        ];

        if ($status_value !== '1') {
            $data['user_updated'] = $this->user_data->username;
            $data['updated_at']   = date("Y-m-d H:i:s");
        } else {
            $data['user_updated'] = null;
            $data['updated_at']   = null;
            $data['prod_order']   = null;
        }    

        $this->db->where('id_kanban', $id_kanban)
                ->set($data)
                ->update($this->table);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return false;
        } else {
            $this->db->trans_commit();
            return true;
        }
    }


    public function get_status_kanban($part_number, $status)
    {
        switch($status){
            case 'WAIT' :
                $status = '1';
            break;
            case 'EMPTY' :
                $status = '2';
            break;
            case 'FULL' :
                $status = '5';
            break;
            default:
                $status = '1';
        }
        $query = $this->db->select('*')
            ->where('part_number', $part_number)
            ->where('status', $status)
            ->get($this->table);
        $result = $query->result_array();
        return $result;
    }

    public function get_status_id_kanban($id, $status)
    {
        switch($status){
            case 'WAIT' :
                $status = '1';
            break;
            case 'EMPTY' :
                $status = '2';
            break;
            case 'FULL' :
                $status = '5';
            break;
            default:
                $status = '1';
        }

        $normalized_id = ltrim($id, '0');

        $sql = "SELECT * FROM {$this->table} 
                WHERE TRIM(LEADING '0' FROM id_kanban) = ? 
                AND status = ?";

        $query = $this->db->query($sql, [$normalized_id, $status]);
        return $query->row_array();
    }

    public function set_sap_kanban_full($PKKEY)
    {
        $params = ['RPT' => 'PRESS', 'STATUS' => '5', 'PKKEY' => $PKKEY];
        $response =  $this->M_sap->getFunction('Z_RFC_GET_KANBAN', $params, [], false);
        return $response;
    }

    public function reset_sap_kanban($PKKEY)
    {
        $params = ['RPT' => 'CANCEL_KBN', 'F_PPKEY' => $PKKEY];
        $response =  $this->M_sap->getFunction('Z_QC', $params, [], false);
        return $response;
    }

    public function get_error_status_sap($status)
    {
        $query = $this->db->select('error_message')
            ->where('error_code', $status)
            ->get($this->table_error);
        $result = $query->row();
        return $result->error_message;
    }

    public function get_status_kanban_by_id($id_kanban, $status)
    {
        switch($status){
            case 'WAIT' :
                $status = 1;
            break;
            case 'EMPTY' :
                $status = 2;
            break;
            default:
                $status = 1;
        }

        $query = $this->db->select('*')
            ->where('id_kanban', $id_kanban)
            ->where('status', $status)
            ->get($this->table);
        $result = $query->result_array();
        return $result;
    }

    public function get_data_kanban_sap($MATNR)
    {
        $params = ['RPT' => 'PRINT_KBN', 'MATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_GET_KBN', $params, [], false);
        return $response;
    }

    public function get_data_kanban_additional_sap($PKKEY, $MATNR)
    {
        $params = ['RPT' => 'ANDON', 'ACTION' => 'KANBAN', 'PKKEY' => $PKKEY, 'PMATNR' => $MATNR];
        $response =  $this->M_sap->getFunction('Z_RFC_UPLOAD_DN_ADM', $params, [], false);
        return $response;
    }

    public function set_kanban_to_inuse($PKKEY)
    {
        $params = ['RPT' => 'PRESS', 'STATUS' => '6', 'PKKEY' => $PKKEY, 'LASTDATA' => 'X'];
        $response =  $this->M_sap->getFunction('Z_RFC_GET_KANBAN', $params, [], false);
        return $response;
    }

    public function set_kanban_to_wait($PKKEY)
    {
        $params = ['RPT' => 'WAIT', 'STATUS' => '1', 'PKKEY' => $PKKEY];
        $response =  $this->M_sap->getFunction('Z_RFC_WAIT_V2', $params, [], false);
        return $response;
    }

    public function get_all_kanban($part_number)
    {
        $query = $this->db->select('*')
            ->where('part_number', $part_number)
            ->where('DATE(updated_at)', date("Y-m-d"))
            ->get($this->table);
        $result = $query->result_array();
        return $result;
    }

    public function get_data_kbn_date($part_number, $date)
    {
        $query = $this->db->select($this->table . '.*, ms_data_kanban.identity')
            ->from($this->table)
            ->join('ms_data_kanban', 'ms_data_kanban.id_kanban = ' . $this->table . '.id_kanban')
            ->where($this->table . '.part_number', $part_number)
            ->where('DATE(' . $this->table . '.updated_at)', $date)
            ->where($this->table . '.status', '5')
            ->get();

        return $query->result_array();
    }

    public function update_prod_order($id_kanban, $aufnr)
    {
        $this->db->where('id_kanban', $id_kanban);
        return $this->db->update($this->table, ['prod_order' => $aufnr]);
    }

}
