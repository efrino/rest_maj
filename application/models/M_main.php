<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_main extends CI_Model
{

	function get_user($q)
	{
		$this->db->where('active', '1');		
		return $this->db->get_where('users', $q);
	}
}
