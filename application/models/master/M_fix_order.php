<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_fix_order extends BD_Model
{
	public function __construct()
	{
		parent::__construct();
		$this->database = 'db_inv';
		$this->table = 'ms_fix_order';
		$this->table_trn = 'trn_fix_order';
		$this->key = 'period';
		$this->db = $this->load->database($this->database, TRUE);
	}

	public function upload_part($data = null)
	{
		if ($data == null) {
			return false;
		}
		$this->db->trans_start();

		foreach ($data as $item) {
			$check = $this->db->where(array($this->key => $item['period'], 'part_number' => $item['part_number']))->get($this->table_trn);

			if ($check->num_rows()) {
				$this->db->delete($this->table_trn, array($this->key  => $item['period']));
			} else {
					$this->db->insert($this->table_trn, $item);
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
