<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_achievement_welding extends BD_Model
{
	public function __construct()
	{
		parent::__construct();
		$this->load->library('session');
		$this->database = 'db_weld';
		$this->table = 'welding_achievement';
		$this->db = $this->load->database($this->database, TRUE);
		$this->master_table = (object)[
			'welding_schedule' => 'majsf_andon_welding.welding_schedule as mws',
			'attendance' 			 => 'majsf_andon_welding.attendance_achievement',
		];
		$this->inventory = (object)[
			'achievement' => 'majsf_andon_welding.welding_achievement AS main',
		];
	}

	public function get_data($value = "", $key = "", $where = null)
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
		$res = $this->my_db->select("*");
		$this->my_db->group_by('robot_name');
		$this->my_db->order_by('robot_name', 'asc');
		$res = $this->my_db->get($this->table);
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

	public function update_qty_robot($where)
	{
		$this->db->trans_off();
		$this->db->trans_start(TRUE);
		$this->db->query('CALL update_qty_achievement_robot(?,?,?,?,?)', $where);
		$this->db->trans_complete();
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			$client = new Client(new Version2X(config_item('socket_io')));
			$client->initialize();
			try {
				$where['app'] = 'inventory-dashboard';
				$client->emit('robotDataEmit', $where);
			} catch (ServerConnectionFailureException $e) {
			} catch (\Exception $e) {
			}
			$client->close();
			return true;
		}
	}

	public function insert_data($data = null)
	{
		if ($data == null) {
			return false;
		}

		$this->db->trans_start();
		foreach ($data as $item) {
			$check = $this->db->where(array('robot_name' => $data['robot_name'], 'specific' => $data['specific'], 'date' => $data['date'], 'shift' => $data['shift']))->get($this->table);
			if ($check->num_rows()) {
				$this->db->where(array('robot_name' => $data['robot_name'], 'specific' => $data['specific'], 'date' => $data['date'], 'shift' => $data['shift']))
					->set(array(
						'qty_actual'        => $data['qty_actual'],
						'update_date'       => date("Y-m-d H:i:s")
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

	public function get_setting($value = "", $key = "", $where = null)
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
		$res = $this->my_db->select("*");
		$res = $this->my_db->get('wecon_setting');
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : false;
	}

	public function update_setting($data = null)
	{
		if ($data == null) {
			return false;
		}

		$this->db->trans_start();
		foreach ($data as $item) {
			$this->db->set(array(
				'sid'        => $data['sid'],
				'ts'        => $data['ts'],
				'update_date'        => date("Y-m-d H:i:s")
			))->update('wecon_setting');
		}

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			return true;
		}
	}

	public function cek_schedule($where = null)
	{
		if ($where != null) {
			foreach ($where as $key => $value) {
				if ($value == null) {
					$this->db->where($key);
				} else {
					$this->db->where($key, $value);
				}
			}
		}
		// var_dump($where, $this->master_table->welding_schedule);
		$res = $this->db->select('shift, date, patan')->get($this->master_table->welding_schedule);
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->row() : [];
	}

	public function get_display($start, $shift, $line = null)
	{
		$this->db = $this->load->database('db_weld', TRUE);

		$where_line = $line || $line == 'undefined' ? " AND main.line_id =  '" . $line . "'" : "";

		$query = "
    SELECT
        main.*,
        mpn.job_number,
        mpi.information AS keterangan_plan,
        mai.information AS keterangan_actual,
        qi.repair AS ket_repair,
        qi.reject AS ket_reject,
        di.machine AS ket_dt_machines,
        di.jig AS ket_dt_jig,
        di.others AS ket_dt_other,
        di.wip AS ket_dt_wip
    FROM
        welding_achievement AS main
    LEFT JOIN plan_information PI ON PI.achievement_id = main.id
    LEFT JOIN actual_information ai ON ai.achievement_id = main.id
    LEFT JOIN quality_information qi ON qi.achievement_id = main.id
    LEFT JOIN downtime_information di ON di.achievement_id = main.id
    LEFT JOIN master_plan_information mpi ON mpi.id = PI.information_id
    LEFT JOIN master_actual_information mai ON mai.id = ai.information_id
    LEFT JOIN master_part_number mpn ON mpn.part_number = main.part_number
    WHERE main.date = '" . $start . "' AND main.shift =  '" . $shift . "' $where_line
    GROUP BY DATE, shift, line_id, urut
    ";

		$res = $this->db->query($query);
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	public function get_data_schedule($where = null)
	{
		if ($where != null) {
			foreach ($where as $key => $value) {
				if ($value == null) {
					$this->db->where($key);
				} else {
					$this->db->where($key, $value);
				}
			}
		}
		$res = $this->db->select('id, date, patan, shift, time_shift, line_id, urut, urut_plan, part_number, total_process, lotsize, stroke as stroke_plan, uph as uph_plan, tpt, status_plan')
			->get($this->master_table->welding_schedule);
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	public function get_form($where)
	{
		$query = $this->db->select('is_open')
			->where($where)
			->get($this->table);
		$result = $query->row();
		return $result->is_open;
	}
	public function get_user($where)
	{
		$query = $this->db->select('user_open')
			->where($where)
			->get($this->table);
		$result = $query->row();
		return $result->user_open;
	}

	public function get_user_create($date, $shift, $line, $urut)
	{
		$query = $this->db->select('user_create')
			->where('date', $date)
			->where('shift', $shift)
			->where('line_id', $line)
			->where('urut', $urut)
			->get($this->inventory->achievement);
		$result = $query->row();
		return $result ? $result->user_create : '';
	}

	public function get_create_date($date, $shift, $line, $urut)
	{
		$query = $this->db->select('create_date')
			->where('date', $date)
			->where('shift', $shift)
			->where('line_id', $line)
			->where('urut', $urut)
			->get($this->inventory->achievement);
		$result = $query->row();
		return $result ? $result->create_date : '';
	}

	public function 	rut($line, $date, $shift)
	{
		$this->db->select('urut_plan');
		$this->db->where('line_id', $line);
		$this->db->where('date', $date);
		$this->db->where('shift', $shift);
		$this->db->order_by('urut_plan', 'DESC');
		$this->db->limit(1);

		$query = $this->db->get($this->inventory->achievement);
		$result = $query->row();
		return $result->urut_plan;
	}

	public function update_data_achievement($data = null)
	{
		if ($data == null) {
			return false;
		}
		$this->db->trans_start();
		$check = $this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $data['urut']))->get($this->inventory->achievement);
		if ($check->num_rows()) {
			$this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $data['urut']))
				->set(array(
					'time_shift'            => $data['time_shift'],
					'patan'            			=> $data['patan'],
					'additional'            => $data['additional'],
					'part_number'           => $data['part_number'],
					'total_process'         => $data['total_process'],
					'tpt'            				=> $data['tpt'],
					'lotsize'            		=> $data['lotsize'],
					'status_plan'           => $data['status_plan'],
					'uph_plan'            	=> $data['uph_plan'],
					'uph_act'            		=> $data['uph_act'],
					'tpt_actual'            => $data['tpt_actual'],
					'finish_actual'         => $data['finish_actual'],
					'lotsize_actual'        => $data['lotsize_actual'],
					'stroke_act'            => $data['stroke_act'],
					'status'            		=> $data['status'],
					'repair'            		=> $data['repair'],
					'reject'            		=> $data['reject'],
					'dandori'            	  => $data['dandori'],
					'dt_machines'           => $data['dt_machines'],
					'dt_jig'            		=> $data['dt_jig'],
					'dt_other'            	=> $data['dt_other'],
					'dt_wip'            		=> $data['dt_wip'],
					'dt_total'              => $data['dt_total'],
					'idletime'            	=> $data['idletime'],
					'information'           => $data['information'],
					'is_tandem'            	=> $data['is_tandem'],
					'is_running'            => $data['is_running'],
					'is_next'            		=> $data['is_next'],
					'user_update'           => $this->user_data->username,
					'update_date'           => date("Y-m-d H:i:s")
				))->update($this->inventory->achievement);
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

	public function move($data = null)
	{
		$pos_old = $data['urut'];
		$pos_new = $data['move'] == 'down' ? $pos_old++ : $pos_old--;
		$pos_tmp = 99;
		if ($data == null) {
			return false;
		}
		$this->db->trans_start();
		$this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_old))->update($this->table, array('urut' => $pos_tmp));
		$this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_new))->update($this->table, array('urut' => $pos_old));
		$this->db->where(array('date' => $data['date'], 'shift' => $data['shift'], 'line_id' => $data['line_id'], 'urut' => $pos_tmp))->update($this->table, array('urut' => $pos_new));
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			// $this->update_display(false);
			return true;
		}
	}

	public function delete_data($data = null)
	{
		if ($data == null) {
			return false;
		}
		$this->db->trans_start();
		$this->db->where($data);
		$this->db->delete($this->table);
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			// $this->update_display(false);
			return true;
		}
	}

	public function update_data_information($data = null, $key = null, $where = null, $check = null, $table = null)
	{
		$this->database = 'db_weld';
		$this->my_db = $this->load->database($this->database, TRUE);

		$time_information = array(
			'updated_at' => date("Y-m-d H:i:s"),
			'user_updated' => $this->user_data->username,
		);

		switch ($table) {
			case "plan":
				$table = 'plan_information';
				break;
			case "actual":
				$table = 'actual_information';
				break;
			case "dt":
				$table = 'downtime_information';
				break;
			case "quality":
				$table = 'quality_information';
				break;
			case "att":
				$table = 'attendance_achievement';
				break;
			default:
				$table = null;
		}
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

			$data = array_merge($data, $time_information);
			$this->my_db->update($table, $data);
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

	public function check_exist_information($data = null, $check = [], $id = null, $table = null)
	{
		$this->database = 'db_weld';
		$this->my_db = $this->load->database($this->database, TRUE);
		switch ($table) {
			case "plan":
				$table = 'plan_information';
				break;
			case "actual":
				$table = 'actual_information';
				break;
			case "dt":
				$table = 'downtime_information';
				break;
			case "quality":
				$table = 'quality_information';
				break;
			case "att":
				$table = 'attendance_achievement';
				break;
			default:
				$table = null;
		}
		if (!count($check)) {
			return false;
		}
		foreach ($check as $key => $value) {
			// var_dump($check, $key, $check['achievement'], $value);
			$this->my_db->where($key, $data[$key]);
		}
		if ($id != null) {
			$this->my_db->where($this->key . " !=", $id);
		}

		$dt               = $this->my_db->get($table);
		$this->data_exist = $dt->row();
		$this->exist      = $dt->num_rows();

		$this->sql = $this->my_db->last_query();
		if ($this->exist) {
			return true;
		}
		return false;
	}

	public function insert_data_information($data = null, $key = null, $where = null, $check = null, $table = null)
	{
		$this->database = 'db_weld';
		$this->my_db = $this->load->database($this->database, TRUE);

		$time_information = array(
			'created_at'            => date("Y-m-d H:i:s"),
			'user_created'          => $this->user_data->username,
		);
		switch ($table) {
			case "plan":
				$table = 'plan_information';
				break;
			case "actual":
				$table = 'actual_information';
				break;
			case "dt":
				$table = 'downtime_information';
				break;
			case "quality":
				$table = 'quality_information';
				break;
			case "att":
				$table = 'attendance_achievement';
				break;
			default:
				$table = null;
		}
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

			$data = array_merge($data, $time_information);
			$this->my_db->insert($table, $data);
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

	public function check_id($check, $table)
	{
		$this->database = 'db_weld';
		$this->db = $this->load->database($this->database, TRUE);

		switch ($table) {
			case "plan":
				$table = 'master_plan_information';
				break;
			case "actual":
				$table = 'master_actual_information';
				break;
			default:
				$table = null;
		}

		$query = $this->db->select('id')
			->where('information', $check)
			->get($table);
		$result = $query->row();
		return $result->id;
	}

	public function get_display_with_array($start, $shift, $line = null)
	{
		$res = $this->db->query("			
        SELECT dr.*, wa.*
        FROM display_robot AS dr
        LEFT JOIN majsf_andon_welding.welding_achievement wa ON wa.date = dr.date AND wa.shift = dr.shift
        WHERE dr.date = '2024-05-31' AND dr.shift =  '1' AND dr.line_id IN ('SA ROBOT ADM','SA ROBOT HMMI','SA MANUAL')
        GROUP BY dr.DATE,dr.shift,dr.line_id,dr.urut;
        ");
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	public function get_item($value = "", $key = "", $where = null)
	{
		// Memuat database yang diperlukan
		$this->my_db = $this->load->database($this->database, TRUE);

		// Memilih kolom jika properti select diisi
		if ($this->select) {
			$this->my_db->select($this->select);
			$this->select = null;
		}

		// Menambahkan kondisi where berdasarkan key dan value yang diberikan
		if ($key != "" && $value != "") {
			$this->my_db->where($key, $value);
		}

		// Menambahkan kondisi where tambahan jika diberikan
		if ($where != null) {
			foreach ($where as $key => $value) {
				if ($value == null) {
					$this->my_db->where($key);
				} else {
					$this->my_db->where($key, $value);
				}
			}
		}

		// Melakukan query dengan penambahan LEFT JOIN
		$res = $this->my_db
			->select("*, 
            IF(is_tandem='1', 'Tandem', '-') as is_tandem_text, 
						mpn.job_number,
            CASE 
                WHEN additional = '1' THEN 'Additional' 
                WHEN additional = '2' THEN 'Lanjutan' 
                WHEN additional = '3' THEN 'Tarik Patan' 
                ELSE patan
            END AS additional_text, 
            mpi.information keterangan_plan,
            mai.information keterangan_actual,
            qi.`repair` ket_repair,
						main.repair,
						main.reject,
						(main.reject + main.repair + main.lotsize_actual) as total_lotsize,
            qi.reject ket_reject,
            di.machine ket_dt_machines,
            di.jig ket_dt_jig,
            di.`others` ket_dt_other,
            di.wip ket_dt_wip")
			->join('plan_information PI', 'PI.achievement_id = main.id', 'left')
			->join('actual_information ai', 'ai.achievement_id = main.id', 'left')
			->join('quality_information qi', 'qi.achievement_id = main.id', 'left')
			->join('downtime_information di', 'di.achievement_id = main.id', 'left')
			->join('master_plan_information mpi', 'mpi.id = PI.information_id', 'left')
			->join('master_actual_information mai', 'mai.id = ai.information_id', 'left')
			->join('master_part_number mpn', 'mpn.part_number = main.part_number', 'left')
			->group_by('DATE, shift, line_id, urut')
			->get($this->inventory->achievement);

		// Menyimpan query terakhir dan jumlah hasil
		$this->sql = $this->my_db->last_query();
		$this->count = $res->num_rows();

		// Mengembalikan hasil query atau false jika tidak ada hasil
		return ($this->count) ? $res->result() : false;
	}

	public function get_summary($start = null, $end = null)
	{
		if ($start == null || $end == null) {
			return [];
		}
		$res = $this->db->query('CALL achievement_summary(?,?)', array($start, $end));
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	function get_weekly_data($start)
	{
		$end = date('Y-m-d');
		$data = $this->db->query("
		 SELECT  *
	FROM
			achievement_welding
	WHERE
			date BETWEEN '$start' AND '$end' 
	GROUP BY
			line;
			");
		return $data->result();
	}

	public function get_display_kanban_wld($start)
	{

		$res = $this->db->query("			
       		SELECT 
					ZDATE,
					MATNR,
					SUM(ZQTY_SAP) ZQTY_SAP,
					MASTER.line,
					MASTER.job_number,
					model,
					CASE 
							WHEN shift = 1 THEN 
									CASE 
											WHEN additional = '1' THEN 'Additional' 
											WHEN additional = '2' THEN 'Lanjutan' 
											WHEN additional = '3' THEN 'Tarik Patan' 
											ELSE andon.patan
									END
							ELSE andon.patan
					END AS PATAN_SHIFT1,
					CASE 
							WHEN shift = 2 THEN 
									CASE 
											WHEN additional = '1' THEN 'Additional' 
											WHEN additional = '2' THEN 'Lanjutan' 
											WHEN additional = '3' THEN 'Tarik Patan'
											ELSE andon.patan
									END
							ELSE andon.patan
					END AS PATAN_SHIFT2,
					SUM(CASE
									WHEN ZSHIFT = 1 THEN ZQTY_SAP
									ELSE 0
							END) AS ZQTY_SAP_ZSHIFT1,
					SUM(CASE
									WHEN ZSHIFT = 2 THEN ZQTY_SAP
									ELSE 0
							END) AS ZQTY_SAP_ZSHIFT2,
					SUM(CASE
									WHEN shift = 1 THEN andon.lotsize
									ELSE 0
							END) AS PLAN_SHIFT1,
					SUM(CASE
									WHEN shift = 2 THEN andon.lotsize
									ELSE 0
							END) AS PLAN_SHIFT2,
					SUM(CASE
									WHEN shift = 1 THEN andon.lotsize_actual + andon.`repair`
									ELSE 0
							END) AS ACT_SHIFT1,
					SUM(CASE
									WHEN shift = 2 THEN andon.lotsize_actual + andon.`repair`
									ELSE 0
							END) AS ACT_SHIFT2,
					SUM(CASE
									WHEN shift = 1 THEN andon.reject
									ELSE 0
							END) AS NG_SHIFT1,
					SUM(CASE
									WHEN shift = 2 THEN andon.reject
									ELSE 0
							END) AS NG_SHIFT2
			FROM 
					majsf_inventory.achievement_kanban_wld main
			LEFT JOIN 
					majsf_inventory.ms_part_welding MASTER 
					ON MASTER.part_number = main.MATNR
			LEFT JOIN 
					majsf_andon_welding.welding_achievement andon 
					ON andon.date = main.ZDATE 
					AND andon.part_number = main.MATNR
			WHERE 
					ZDATE = '$start'
			GROUP BY 
					ZDATE,
					MATNR,
					LINE
			ORDER BY 
					LINE,
					MATNR;

        ");
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	public function delete_data_information($where, $table)
	{
		switch ($table) {
			case "plan":
				$table = 'plan_information';
				break;
			case "actual":
				$table = 'actual_information';
				break;
			case "dt":
				$table = 'downtime_information';
				break;
			case "quality":
				$table = 'quality_information';
				break;
			case "att":
				$table = 'attendance_achievement';
				break;
			default:
				$table = null;
		}

		$this->db->where($where);
		$this->db->delete($table);
		return $this->db->affected_rows();
	}

	public function get_existing_data($where)
	{
		$this->db->select("CONCAT(date, '|', shift, '|', line_id, '|', urut_plan, '|', part_number) as unique_identifier");
		$this->db->from('welding_achievement');
		$this->db->where('date', $where['date']);
		$this->db->where('shift', $where['shift']);
		$query = $this->db->get();

		return $query->result_array();
	}
	public function get_data_attendance($start, $shift, $line = null)
	{
		$where_line = $line ? " AND line_id =  '" . $line . "'" : "";

		$res = $this->db->query("			
        SELECT DATE, shift, line_id, roles.name_role, standard, present, att.`leave`, sick FROM attendance_achievement att
        LEFT JOIN master_roles roles ON roles.id = att.id_role
        WHERE DATE = '$start' AND shift = '$shift' $where_line
        ");
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	public function check_id_att($check)
	{
		$roles_map = [
			0 => "Foreman",
			1 => "Checkman",
			2 => "Handling",
			3 => "Operator"
		];

		if (!isset($roles_map[$check])) {
			return null;
		}

		$role_name = $roles_map[$check]; // Ambil nama peran berdasarkan key


		$query = $this->db->select('id')
			->where('name_role', $role_name)
			->get('master_roles');

		$result = $query->row();

		return $result ? $result->id : null;
	}

	public function store_data_attendance($data = null)
	{
		if ($data == null) {
			return false;
		}

		$this->db->trans_start();
		$check = $this->db->where(array('date' => $data['date'], 'line_id' => $data['line_id'], 'shift' => $data['shift'], 'id_role' => $data['id_role']))->get($this->master_table->attendance);
		if ($check->num_rows()) {
			$this->db->where(array('date' => $data['date'], 'line_id' => $data['line_id'], 'shift' => $data['shift'], 'id_role' => $data['id_role']))
				->set(array(
					'standard'      => $data['standard'],
					'present'       => $data['present'],
					'leave'         => $data['leave'],
					'sick'          => $data['sick'],
					'user_updated'  => $this->user_data->username,
					'updated_at'    => date("Y-m-d H:i:s")
				))->update($this->master_table->attendance);
		} else {
			$this->db->insert($this->master_table->attendance, $data);
		}

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			return true;
		}
	}

	public function get_display_sap($start, $shift)
	{
		$res = $this->db->query("			
			SELECT main.*, sap.ZQTY_SAP qty_sap FROM welding_achievement main
			LEFT JOIN majsf_inventory.achievement_kanban_wld sap ON sap.ZDATE = main.date AND sap.ZSHIFT = main.shift AND sap.MATNR = main.part_number
			WHERE main.date = '$start' AND main.shift = '$shift'
			GROUP BY main.DATE, main.shift, main.line_id, main.urut
			");
		$this->sql = $this->db->last_query();
		$this->count = $res->num_rows();
		return ($this->count) ? $res->result() : [];
	}

	public function get_data_andon($where)
	{
		$this->db->select("main.*, ms.qty_kbn, ms.part_name, ms.job_number");
		$this->db->from('welding_achievement main');
		$this->db->join('majsf_inventory.ms_data_kanban ms', 'main.part_number = ms.part_number', 'LEFT');
		$this->db->where('date', $where['date']);
		$this->db->where('shift', $where['shift']);
		$this->db->where('main.part_number', $where['part_number']);
		$this->db->group_by('part_number');
		$this->db->order_by('main.status_plan', 'ASC');
		$query = $this->db->get();

		return $query->result_array();
	}

	public function get_data_tag_ok($where)
	{
		$this->db->select("main.*");
		$this->db->from('majsf_inventory.log_print_tag_ok main');
		// $this->db->join('majsf_inventory.ms_data_kanban ms', 'main.part_number = ms.part_number','LEFT');
		$this->db->where('date', $where['date']);
		$this->db->where('shift', $where['shift']);
		$this->db->where('main.part_number', $where['part_number']);
		$query = $this->db->get();

		return $query->result_array();
	}

	public function get_last_range($date, $shift)
	{
		$query = $this->db->select('range')
			->where('shift', $shift)
			->where('date', $date)
			->order_by('range', 'DESC')
			->limit(1)
			->get('majsf_inventory.log_print_tag_ok');
		$result = $query->row();
		return $result ? $result->range : 0;
	}

	public function update_data_tag_ok($data = null, $where = null)
	{
		$table = 'welding_production_tag_ok';
		if ($data == null || $where == null) {
			return false;
		}

		$this->db->trans_start();

		foreach ($where as $k => $v) {
			if (stripos($k, ' LIKE') !== false) {
				$column = trim(str_ireplace('LIKE', '', $k));
				$this->db->like($column, substr($v, 0, 15), 'after');
			}	else {

				$this->db->where($k, $v);
			}
		}
		$this->db->update($table, $data);
		$this->sql = $this->db->last_query();

		// Cek apakah ada perubahan data
		if ($this->db->affected_rows() == 0) {
			$this->db->trans_rollback();
			return false; // Tidak ada perubahan, dianggap gagal
		}

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return false;
		} else {
			$this->db->trans_commit();
			return true;
		}
	}

	public function get_data_ifp($part_number)
	{
		$this->my_db = $this->load->database('db_inv', TRUE);

		$query = $this->my_db->select('*')
			->where('part_number', $part_number)
			->limit(1)
			->get('majsf_inventory.ms_data_ifp');
		$result = $query->result_array();
		return $result ? $result : 0;
	}
	// Menambahkan data additional
	public function insert_data_tag_ok($data = null)
	{
		if ($data == null) {
			return false;
		}

		$this->db->trans_start();

		$check = $this->db->where(array('part_number' => $data['part_number'], 'date' => $data['date'], 'shift' => $data['shift'], 'id_tag_ok' => $data['id_tag_ok']))->get('welding_production_tag_ok');

		if ($check->num_rows() == 0) {
			$this->db->insert('welding_production_tag_ok', $data);
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			return false;
		} else {
			return true;
		}
	}

	public function get_qty_kanban($part_number)
	{
		$query = $this->db->select('*')
			->where('part_number', $part_number)
			->get('majsf_inventory.ms_data_ifp');
		$result = $query->row();
		return $result ? $result : 0;
	}

	
	public function get_data_tag_ok_by_kanban($where)
	{
		$this->db->select("*");
		$this->db->from('majsf_inventory.log_print_tag_ok');
		$this->db->where('id_kanban', $where['id_kanban']);
		$this->db->order_by('date_print', 'DESC');
		$this->db->limit(1);
		$query = $this->db->get();

		return $query->result_array();
	}

	public function get_last_range_tag_ok($date, $shift)
	{
		$query = $this->db->select('id_tag_ok')
			->where('shift', $shift)
			->where('date', $date)
			->order_by('id_tag_ok', 'DESC')
			->limit(1)
			->get('welding_production_tag_ok');
		$result = $query->row();
		return $result ? $result->id_tag_ok : 0;
	}
	public function get_last_range_tag_ok_kanban($date, $shift)
	{
		$query = $this->db->select('id_label')
			->where('shift', $shift)
			->where('date', $date)
			->order_by('id_label', 'DESC')
			->limit(1)
			->get('majsf_inventory.log_print_tag_ok');
		$result = $query->row();
		return $result ? $result->id_label : 0;
	}

	public function getMatchedScheduleFromExcel($excelData)
	{
		$matched = [];
		$notFound = [];

		foreach ($excelData as $row) {
			$query = $this->db
				->where('part_number', $row['part_number'])
				->where('date', $row['date'])
				->where('status_plan', $row['status_plan'])
				->where('line_id', $row['line'])
				->where('shift', $row['shift'])
				->get('welding_schedule');

			if ($query->num_rows() > 0) {
				$data = $query->row_array();

				$data['actual'] = $row['actual'];
				$data['actual_stroke'] = $row['actual_stroke'];
				$data['repair'] = $row['repair'];
				$data['reject'] = $row['reject'];
				$data['total_actual_lotsize'] = $row['total_actual_lotsize'];
				$data['idletime'] = $row['idletime'];
				$data['dandori'] = $row['dandori'];
				$data['downtime_machine'] = $row['downtime_machine'];
				$data['downtime_jig'] = $row['downtime_jig'];
				$data['downtime_other'] = $row['downtime_other'];
				$data['downtime_bahan'] = $row['downtime_bahan'];
				$data['total_downtime'] = $row['total_downtime'];
				$data['tpt_actual'] = $row['tpt_actual'];
				$data['uph_actual'] = $row['uph_actual'];

				$matched[] = $data;
			} else {
				$notFound[] = $row;
			}
		}

		return [
			'matched'   => $matched,
			'not_found' => $notFound
		];
	}


	public function saveOrUpdateAchievement($row)
	{
		$existing = $this->db
			->where('id', $row['id'])
			->get('welding_achievement')
			->row_array();

		if ($existing) {
			return $this->db
				->where('id', $existing['id'])
				->update('welding_achievement', [
					'lotsize_actual'  => $row['actual'],
					'stroke_act' => $row['actual_stroke'],
					'repair' => $row['repair'],
					'reject' => $row['reject'],
					'idletime' => $row['idletime'],
					'dandori' => $row['dandori'],
					'dt_machines' => $row['downtime_machine'],
					'dt_jig' => $row['downtime_jig'],
					'dt_other' => $row['downtime_other'],
					'dt_wip' => $row['downtime_bahan'],
					'dt_total' => $row['total_downtime'],
					'tpt_actual' => $row['tpt_actual'],
					'uph_act' => $row['uph_actual'],
				]);
		} else {
			return $this->db->insert('welding_achievement', [
				'id'           => $row['id'],
				'date'         => $row['date'],
				'shift'        => $row['shift'],
				'time_shift'   => $row['time_shift'],
				'line_id'  	   => $row['line_id'],
				'urut'         => $row['urut'],
				'urut_plan'    => $row['urut_plan'],
				'patan'        => $row['patan'],
				'part_number'  => $row['part_number'],
				'total_process'=> $row['total_process'],
				'tpt'  		   => $row['tpt'],
				'lotsize'      => $row['lotsize'],
				'status_plan'  => $row['status_plan'],
				'stroke_plan'  => $row['stroke'],
				'uph_plan'     => $row['uph'],
				'lotsize_actual' => $row['actual'],
				'stroke_act' => $row['actual_stroke'],
				'repair' => $row['repair'],
				'reject' => $row['reject'],
				'idletime' => $row['idletime'],
				'dandori' => $row['dandori'],
				'dt_machines' => $row['downtime_machine'],
				'dt_jig' => $row['downtime_jig'],
				'dt_other' => $row['downtime_other'],
				'dt_wip' => $row['downtime_bahan'],
				'dt_total' => $row['total_downtime'],
				'tpt_actual' => $row['tpt_actual'],
				'uph_act' => $row['uph_actual'],
				'create_date'  => date('Y-m-d H:i:s')
			]);
		}
	}
}
