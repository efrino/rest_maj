<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_item_dn extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database = 'db_majsf';
        $this->table = 'item_dn';
        $this->db = $this->load->database($this->database, TRUE);
    }
}
