<?php

class M_wip extends CI_Model
{
    function __construct()
    {
        parent::__construct();
        $this->db_majsf = $this->load->database('db_majsf', TRUE);
        $this->db_sap = $this->load->database('db_sap', TRUE);
        $this->db_master = $this->load->database('db_master', TRUE);
        $this->db_wip = $this->load->database('db_wip', TRUE);

        $this->wip_table = (object)[
            'material' => 'majsf_wip.materials'
        ];

        $this->master_table = (object)[
            'line' => 'majsf_master.ms_line',
            'transaction' => 'majsf_master.ms_transaksi',
            'storage' => 'majsf_master.ms_storage_location',
        ];

        $this->sap_table = (object)[
            'stock' => 'majsf_sap.Z_STOCK',
            'harigami' => 'majsf_sap.Z_HARIGAMI',
            'vendor' => 'majsf_sap.Z_VENDOR'
        ];

        $this->inventory_table = (object)[
            'mutation' => 'majsf_inventory.inventory_stock',
            'transaction_head' => 'majsf_inventory.trn_transaksi_h',
            'transaction_detail' => 'majsf_inventory.trn_transaksi_d'
        ];
    }

    public function line($line_id)
    {
        return $this->db_master->select('line_id,line_desc')
            ->where(['line_id' => $line_id, 'is_active' => '1'])
            ->get($this->master_table->line)->row();
    }

    public function list_line()
    {
        return $this->db_master->select('line_id,line_desc')
            ->where(['is_active' => '1'])
            ->get($this->master_table->line)->result();
    }

    public function mutation($month, $year, $part_number = null, $sloc = null)
    {
        $month = $month ? $month : date('m');
        $year = $year ? $year : date('Y');
        $this->db_majsf->select('part_number,MAKTX AS part_name,location, storage_location_name as location_name,tahun,bulan,saldo_awal,in,out,k_in,k_out,saldo_akhir')
            ->from($this->inventory_table->mutation . ' AS m')
            ->join($this->master_table->storage . ' s', 'm.location=s.storage_location_id')
            ->join('(' . $this->_listPart() . ') AS p', 'm.part_number=p.MATNR')
            ->where(['bulan' => $month, 'tahun' => $year]);

        if ($part_number && $sloc) {
            return $this->db_majsf->where(['part_number' => $part_number, 'location' => $sloc])->get()->row();
        }
        return $this->db_majsf->get()->result();
    }

    public function mutation_detail($part_number, $sloc, $month, $year)
    {
        $month = $month ? $month : date('m');
        $year = $year ? $year : date('Y');

        $data = $this->db_majsf->select('h.tanggal,h.no_transaksi,h.no_reff,d.keterangan, 
        IF(h.dest_loc = "' . $sloc . '" and t.jenis_transaksi in ("OUT","IN"),d.qty,0) qty_in, 
        IF(h.source_loc = "' . $sloc . '" and t.jenis_transaksi in ("OUT","IN"),d.qty,0) qty_out, 
        IF(h.dest_loc = "' . $sloc . '" and t.jenis_transaksi in ("K_OUT","K_IN"),d.qty,0) k_in, 
        IF(h.source_loc = "' . $sloc . '" and t.jenis_transaksi in ("K_OUT","K_IN"),d.qty,0) k_out')
            ->from($this->inventory_table->transaction_detail . " AS d")
            ->join($this->inventory_table->transaction_head . " h", 'd.no_transaksi=h.no_transaksi')
            ->join($this->master_table->transaction . " t", 'h.kd_transaksi=t.kd_transaksi')
            ->where(['DATE_FORMAT(tanggal,"%m%Y")' => $month . $year, 'd.part_number' => $part_number])
            ->group_start()
            ->where('h.source_loc', $sloc)
            ->or_where('h.dest_loc', $sloc)
            ->group_end()
            ->order_by('h.tanggal,h.create_date')
            ->get()->result();

        return [
            'head' => $this->mutation($month, $year, $part_number, $sloc),
            'details' => $data
        ];
    }

    public function transaction($month, $year, $trx_id = null)
    {
        $month = $month ? $month : date('m');
        $year = $year ? $year : date('Y');
        $this->db_majsf->select('h.no_transaksi,h.tanggal,jenis_transaksi,h.source_loc,h.dest_loc, s.storage_location_name AS source_name, d.storage_location_name as destination_name,h.no_reff,h.ket, h.create_date, IF(IFNULL(hb.no_reff,TRUE) AND jenis_transaksi IN ("IN","OUT"),"1","0") is_batal,hb.no_reff sss')
            ->from($this->inventory_table->transaction_head . ' AS h')
            ->join($this->master_table->storage . ' s', 's.storage_location_id=h.source_loc', 'left')
            ->join($this->master_table->storage . ' d', 'd.storage_location_id=h.dest_loc', 'left')
            ->join($this->master_table->transaction . ' mt', 'mt.kd_transaksi =h.kd_transaksi', 'left')
            ->join($this->inventory_table->transaction_head . ' AS hb', 'hb.no_reff = h.no_transaksi ', 'left')
            ->order_by('h.tanggal,h.create_date')
            ->where(['DATE_FORMAT(h.tanggal,"%m%Y")' => $month . $year]);

        if ($trx_id) {
            return $this->db_majsf->where('h.no_transaksi', $trx_id)->get()->row();
        }

        return $this->db_majsf->get()->result();
    }

    public function transaction_detail($trx_id)
    {
        $data = $this->db_majsf->select('part_number,qty,keterangan,MAKTX AS part_name')
            ->from($this->inventory_table->transaction_detail . ' AS d')
            ->join('(' . $this->_listPart() . ') AS s', 's.MATNR=d.part_number', 'left')
            ->where(['no_transaksi' => $trx_id])->get()->result();

        return [
            'head' => $this->transaction(null, null, $trx_id),
            'details' => $data
        ];
    }

    private function _listPart()
    {
        return $this->db_sap->select('DISTINCT(MATNR) AS MATNR,MAKTX')->from('majsf_sap.Z_STOCK')->get_compiled_select();
    }

    public function delete($id)
    {
        return $this->db_wip->update($this->wip_table->material, ['is_active' => 0], ['id' => $id]);
    }
}
