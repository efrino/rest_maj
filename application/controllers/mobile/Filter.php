<?php defined('BASEPATH') or exit('No direct script access allowed');

use \Firebase\JWT\JWT;

class Filter extends BD_Controller
{
	public $data = [];

	public function __construct()
	{
		parent::__construct();
		$this->auth();
		$this->load->model('M_sap');
	}
	public function po_delivery_post()
	{
		$response =  $this->M_sap->getFunction('Z_PUD', ['RPT'=> 'S_PGR']);
        die($response);

	}
	
}
