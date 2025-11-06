<?php

defined('BASEPATH') or exit('No direct script access allowed');

use \Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth extends BD_Controller
{

    function __construct()
    {
        // Construct the parent class
        parent::__construct();
        // Configure limits on our controller methods
        // Ensure you have created the 'limits' table and enabled 'limits' within application/config/rest.php
        $this->methods['users_get']['limit'] = 500; // 500 requests per hour per user/key
        $this->methods['users_post']['limit'] = 100; // 100 requests per hour per user/key
        $this->methods['users_delete']['limit'] = 50; // 50 requests per hour per user/key
        $this->load->model(['M_main', 'M_users']);
        $this->load->library(['ion_auth']);
    }

    public function login_post()
    {
        $u = $this->post('username'); //Username Posted
        $p = $this->post('password'); //Pasword Posted

        $kunci        = $this->config->item('thekey');
        $invalidLogin = ['status' => 'Invalid Login'];  //Respon if login invalid
        
        if ($this->ion_auth->login($u, $p, FALSE)) {
            $white_list_fundown_ifp = ['administrator', 'D.6804'];
            $white_list_fundown_irm = ['administrator', 'D.6804'];
            $white_list_fundown_wip = ['administrator', 'D.6804'];
            $white_list_transaction_stock = ['administrator', 'D.6804', 'M.4245'];
            $date = new DateTime();
            $token['id']       = $u . date("ymdhis");                    //From here
            $token['username'] = $u;
            $token['iat']      = $date->getTimestamp();
            $token['exp']      = $date->getTimestamp() + 60 * 60 * 10;  //To here is to generate token
            $token['features'] = [
                'rundown_ifp'       => in_array($u, $white_list_fundown_ifp) ? true : false,
                'rundown_irm'       => in_array($u, $white_list_fundown_irm) ? true : false,
                'rundown_wip'       => in_array($u, $white_list_fundown_wip) ? true : false,
                'transaction_stock' => in_array($u, $white_list_transaction_stock) ? true : false,
            ];
            $data = $this->M_users->get_user_permission(strtoupper($u));
            $token['authorization'] = [];
            $token['group'] = '';
            if ($this->M_users->count) {
                $token['authorization'] = unserialize($data->permission);
            }
            $user_photo = $this->M_users->get_user_data(strtoupper($u), "id, concat(first_name,' ',last_name) fullname,first_name,last_name,photo_type,photo_data");
            if ($this->M_users->count) {
                $groups = $this->ion_auth->get_users_groups($user_photo->id);
                if ($groups->num_rows()) {
                    $token['group'] = $groups->row()->id;
                }

                $token['first_name'] = $user_photo->first_name;
                $token['last_name'] = $user_photo->last_name;
                $token['fullname'] = $user_photo->fullname;
                $token['photo'] = $user_photo->photo_type ? true:false;
            }
            $output['token']    = JWT::encode($token, $kunci);          //This is the output token
            $output['username'] = $u;
            $this->set_response($output, REST_Controller::HTTP_OK); //This is the respon if success

        } else {

            $this->set_response($invalidLogin, REST_Controller::HTTP_UNAUTHORIZED); //This is the respon if failed

        }
    }

    ////////////////////////////////////////////////////////////////////////////// FAHMI SANTOSO //////////////////////////////////////////////////////////////////////////////////////

    public function current_user_get() {
        $token  = $this->input->get_request_header('Authorization');
        $token = str_replace('Bearer ', '', $token);

        $decoded = JWT::decode($token, $this->config->item('thekey'), array('HS256'));
        $username = $decoded->username;

        $user = $this->M_users->get_permission_quality_database($username);
        $this->set_response($user, 200);
    }

    ////////////////////////////////////////////////////////////////////////////// FAHMI SANTOSO //////////////////////////////////////////////////////////////////////////////////////
}
