<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_material extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->db_sap = $this->load->database('db_sap', TRUE);
        $this->db_master = $this->load->database('db_master', TRUE);
        $this->t_customer = 'ms_customer';
        $this->t_project = 'ms_project';
        $this->table = 'Z_HARIGAMI';
        $this->doc_table = 'ms_document_quality';
    }

    public function part_number_file()
    {
        $this->db_sap->select("MATNR as FIELD, BISMT as DESC, GROUP_CONCAT(document_type) type")
            ->join('majsf_master.ms_document_quality', 'part_number = MATNR', 'left')
            ->group_by('MATNR')
            ->order_by('ZNOID', 'adc');
        $res = $this->db_sap->order_by('ZNOID', 'ASC')
            ->get("(SELECT MATNR , BISMT, ZNOID FROM majsf_sap.Z_HARIGAMI GROUP BY MATNR) h");
        $this->sql = $this->db_sap->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : [];
    }
    public function part($id, $doc_type = null)
    {
        $child = $this->child($id, 'MATNR,MOTHER_PART,LEVELING_PART,ZNOID', null, $doc_type);
        if ($id && $child) {
            $data['parent'] = $this->parent($id);
            $data['list'] = $this->_sort($child, [$id]);
            return $data;
        }
    }

    public function child($id, $select = "*", $level = null, $doc_type = null)
    {
        $this->db_sap->select($select)
            ->where('MOTHER_PART', $id);

        if ($level) {
            $this->db_sap->like('LEVELING_PART', $level);
        }
        if ($doc_type != null) {
            $this->db_sap->select('IF(document_type<>"",1,0) is_ready');
            $this->db_sap->join('majsf_master.ms_document_quality', "part_number = MATNR AND document_type = '$doc_type'", 'left');
        }
        return  $this->db_sap->order_by('ZNOID', 'ASC')
            ->get($this->table)
            ->result();
    }

    public function parent($id)
    {
        return $this->db_sap->select('MATNR as matnr, MOTHER_PART as mother_part')
            ->like('MATNR', $id, 'after')
            ->get($this->table)->row();
    }

    private function _sort($data, $parent = [])
    {
        $result = [];
        for ($i = 0; $i < count($data); $i++) {
            $parent[substr($data[$i]->LEVELING_PART, -1)] = $data[$i]->MATNR;
            $result[$i] = [
                'mother_part' => $parent[substr($data[$i]->LEVELING_PART, -1) - 1],
                'matnr'       => $data[$i]->MATNR,
                'is_ready'    => (int)$data[$i]->is_ready
            ];
        }
        return $result;
    }

    public function finish_part($project, $doc_type = null)
    {
        $this->db_sap->select('MATNR');
        $this->db_sap->where(['IDPROJECT' => $project, 'LEVELING_PART' => '0']);
        if ($doc_type != null) {
            $this->db_sap->select('document_type, update_date');
            $this->db_sap->join('majsf_master.ms_document_quality', "part_number = MATNR AND document_type = '$doc_type'", 'left');
        }
        $this->db_sap->order_by('MATNR', 'DESC');
        $list = $this->db_sap->get($this->table)->result();

        $data = [];
        foreach ($list as $value) {
            $data[] = ['matnr' => $value->MATNR, 'update_date' => $value->update_date, 'is_ready' => ($value->document_type) ? 1 : 0, 'sub_parts' => $this->child($value->MATNR, 'DISTINCT(MATNR) AS matnr', 1, $doc_type)];
        }
        
        return $data;
    }

    public function fetch_part_number_mother($project = 'SP', $doc_type = 'WIS')
    {
        $this->db_sap->select("ZNOID, MATNR,LEVELING_PART,MOTHER_PART ,IDPROJECT ");
        $this->db_sap->where('IDPROJECT', $project);
        $this->db_sap->where('LEVELING_PART', '0');
        $res =  $this->db_sap->get($this->table);
        $this->sql = $this->db_sap->last_query();
        $this->count = $res->num_rows();
        return $res->result();
    }

    public function fetch_part_number_child($mother_part, $level = 1, $from = null, $to = null, $doc_type = 'WIS')
    {
        $lvl = "";
        for ($i = 0; $i < $level; $i++) {
            $lvl .= ".";
        }
        $level = $lvl . $level;
        $this->db_sap->select("ZNOID, MATNR,LEVELING_PART,MOTHER_PART ,IDPROJECT ");
        $this->db_sap->where('LEVELING_PART', $level);
        $this->db_sap->where('LEFT(MOTHER_PART,LENGTH(MOTHER_PART)-2)', $mother_part);
        if ($from != null) {
            $this->db_sap->where('ZNOID > ', $from);
        }
        if ($to != null) {
            $this->db_sap->where('ZNOID < ', $to);
        }
        $res =  $this->db_sap->get($this->table);
        $this->sql = $this->db_sap->last_query();
        $this->count = $res->num_rows();
        return $res->result();
    }

///////////////////////////////////////////////////////////////////////// FAHMI SANTOSO ////////////////////////////////////////////////////////////////////////////////////////

    public function delete_document_part($matnr, $doc_type) 
    {
        $this->db_master->where('part_number', $matnr);
        $this->db_master->where('document_type', $doc_type);
        return $this->db_master->delete($this->doc_table);
    }

    public function get_existing_document($part_number, $document_type)
    {
        $this->db_master->select('document_location');
        $this->db_master->where('part_number', $part_number);
        $this->db_master->where('document_type', $document_type);
        return $this->db_master->get('ms_document_quality')->row();
    }

    public function delete_existing_document($part_number, $document_type)
    {
        $this->db_master->where('part_number', $part_number);
        $this->db_master->where('document_type', $document_type);
        $this->db_master->delete('ms_document_quality');
    }

    public function update_existing_document($part_number, $document_type, $data_update)
    {
        $this->db_master->where('part_number', $part_number);
        $this->db_master->where('document_type', $document_type);
        $this->db_master->update('ms_document_quality', $data_update);
    }

///////////////////////////////////////////////////////////////////////// FAHMI SANTOSO ////////////////////////////////////////////////////////////////////////////////////////
}
