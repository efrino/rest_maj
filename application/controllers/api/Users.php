<?php defined('BASEPATH') or exit('No direct script access allowed');

class Users extends BD_Controller
{

    function __construct()
    {
        parent::__construct();
        $this->load->library(array('form_validation', 'upload'));
        $this->load->model(['M_users', 'M_enc']);
    }
    public function user_photo_get()
    {
        $user_photo = $this->M_users->get_user_data($this->get('user'), "concat(first_name,' ',last_name) fullname,photo_type,photo_data");
        if ($this->M_users->count) {
            header("Content-type: $user_photo->photo_type");
            echo $user_photo->photo_data;
        }
    }
    public function user_list_get()
    {
        $this->auth('Module.View.ManageUsers');
        $response = $this->M_users->get_user_list();
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function add_data_user_post()
    {
        $this->auth('Module.Create.ManageUsers');
        $_POST = $this->post();
        $this->form_validation->set_data($_POST);
        $tables = $this->config->item('tables', 'ion_auth');
        $identity_column = $this->config->item('identity', 'ion_auth');
        $this->load->model('M_table');
        $this->M_table->set_params('default', 'groups', 'id');
        $user_group_app = [
            'andon-pallet' => 'stamping',
            'inventory-system' => 'logistik',
            'accounting-dashboard' => 'accounting'
        ];
        // $groups_user = [$this->M_table->get_data_row(["name" => $user_group_app[$this->app]])->id];
        $groups_user = ['10'];
        $this->form_validation->set_rules('first_name', $this->lang->line('create_user_validation_fname_label'), 'trim|required');
        $this->form_validation->set_rules('last_name', $this->lang->line('create_user_validation_lname_label'), 'trim|required');
        if ($identity_column !== 'email') {
            $this->form_validation->set_rules('identity', $this->lang->line('create_user_validation_identity_label'), 'trim|required|is_unique[' . $tables['users'] . '.' . $identity_column . ']');
        }
        $this->form_validation->set_rules('password', $this->lang->line('create_user_validation_password_label'), 'required|min_length[' . $this->config->item('min_password_length', 'ion_auth') . ']|matches[password_confirm]');
        $this->form_validation->set_rules('password_confirm', $this->lang->line('create_user_validation_password_confirm_label'), 'required');

        if ($this->form_validation->run() === TRUE) {
            $email = strtolower($this->input->post('identity')) . "@email.com";
            $identity = ($identity_column === 'email') ? $email : $this->input->post('identity');
            $password = $this->input->post('password');

            $additional_data = [
                'first_name'     => $this->input->post('first_name'),
                'last_name'      => $this->input->post('last_name'),
            ];

            if ($this->input->post('photo_data') && $this->input->post('photo_type')) {
                $additional_data['photo_data'] = base64_decode($this->input->post('photo_data'));
                $additional_data['photo_type'] = $this->input->post('photo_type');
            }
        }
        if ($this->form_validation->run() === TRUE && $this->ion_auth->register($identity, $password, $email, $additional_data, $groups_user)) {
            $response = [
                'success' => true,
                'messages' => strip_tags($this->ion_auth->messages())
            ];
        } else {
            $messages = (validation_errors() ? validation_errors() : ($this->ion_auth->errors() ? $this->ion_auth->errors() : $this->session->flashdata('message')));
            $response = [
                'success' => false,
                'messages' => trim(preg_replace('/\s+/', ' ', strip_tags($messages)))
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function user_data_post()
    {
        $this->auth('Module.View.ManageUsers');
        $username = $this->post('username');
        $response = [];
        if (!check_is_null($username)) {
            $response = $this->M_users->get_user_data($username, "first_name,last_name,photo_type,photo_data,sto.sto_group_id group_sto_id, sto.description group");
            if ($this->M_users->count) {
                $response->photo =  ($response->photo_type) ? "data:$response->photo_type;base64," . base64_encode($response->photo_data) : '';
                unset($response->photo_type);
                unset($response->photo_data);
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function user_data_put()
    {
        $this->auth('Module.Update.ManageUsers');
        $_POST = $this->put();
        $this->form_validation->set_data($_POST);
        $username = $this->put('username');
        $this->form_validation->set_rules('first_name', $this->lang->line('edit_user_validation_fname_label'), 'trim|required');
        $this->form_validation->set_rules('last_name', $this->lang->line('edit_user_validation_lname_label'), 'trim|required');

        $user = $this->M_users->get_user_data($username);
        if (isset($_POST) && !empty($_POST)) {

            // update the password if it was posted
            if ($this->input->post('password')) {
                $this->form_validation->set_rules('password', $this->lang->line('edit_user_validation_password_label'), 'required|min_length[' . $this->config->item('min_password_length', 'ion_auth') . ']|matches[password_confirm]');
                $this->form_validation->set_rules('password_confirm', $this->lang->line('edit_user_validation_password_confirm_label'), 'required');
            }

            if ($this->form_validation->run() === TRUE) {
                $data_update = [
                    'first_name'     => $this->input->post('first_name'),
                    'last_name'      => $this->input->post('last_name'),
                    'group_sto_id'   => $this->input->post('group_sto'),
                ];

                if ($this->input->post('photo_data') && $this->input->post('photo_type')) {
                    $data_update['photo_data'] = base64_decode($this->input->post('photo_data'));
                    $data_update['photo_type'] = $this->input->post('photo_type');
                }

                // update the password if it was posted
                if ($this->input->post('password')) {
                    $data_update['password'] = $this->input->post('password');
                }

                // check to see if we are updating the user
                if ($this->ion_auth->update($user->id, $data_update)) {
                    // redirect them back to the admin page if admin, or to the base url if non admin
                    $response = [
                        'success' => true,
                        'messages' => $this->ion_auth->messages()
                    ];
                } else {
                    // redirect them back to the admin page if admin, or to the base url if non admin
                    $response = [
                        'success' => false,
                        'messages' => $this->ion_auth->errors()
                    ];
                }
            } else {
                $response = [
                    'success' => false,
                    'messages' => validation_errors(),
                ];
            }
        } else {
            $response = [
                'success' => false,
                'messages' => "Data Empty",
            ];
        }

        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function user_permission_post()
    {
        $this->auth('Module.Update.ManageUsers');
        $username = $this->post('username');
        $response = [];
        if (!check_is_null($username)) {
            $response = $this->M_users->get_user_permission($username);
            if ($this->M_users->count) {
                $response->permission = unserialize($response->permission);
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
    public function user_permission_put()
    {
        $this->auth('Module.Update.ManageUsers');
        $data_insert = [
            'username'     => $this->put('user'),
            'app'          => $this->app,
            'permission'   => serialize($this->put('permission')),
            'created_at'   => date("Y-m-d H:i:s"),
            'user_created' => $this->session->userdata('identity'),
        ];

        if ($this->M_users->insert_permission($data_insert, ['username', 'app'])) {
            $response = [
                'success'  => true,
                'messages' => "Successfully set permission"
            ];
        } else {
            $data_update = [
                'username'    => $this->put('user'),
                'app'         => $this->app,
                'permission'  => serialize($this->put('permission')),
                'update_at'   => date("Y-m-d H:i:s"),
                'user_update' => $this->session->userdata('identity'),
            ];
            if ($this->M_users->update_permission(
                $data_update,
                $this->put('user'),
                ['username' => $data_update['username'], 'app' => $data_update['app']],
                ['username', 'app']
            )) {
                $response = [
                    'success'  => true,
                    'messages' => "Successfully set permission"
                ];
            } else {

                $response = [
                    'success'  => false,
                    'messages' => 'Failed to set permission'
                ];
            }
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function reset_password_post()
    {
        $_POST = $this->post();
        $this->form_validation->set_data($_POST);

        $this->form_validation->set_rules('old', $this->lang->line('change_password_validation_old_password_label'), 'required');
        $this->form_validation->set_rules('new', $this->lang->line('change_password_validation_new_password_label'), 'required|min_length[' . $this->config->item('min_password_length', 'ion_auth') . ']|matches[new_confirm]');
        $this->form_validation->set_rules('new_confirm', $this->lang->line('change_password_validation_new_password_confirm_label'), 'required');

        if ($this->form_validation->run() === TRUE) {
            $identity = $this->post('username');

            $change = $this->ion_auth->change_password($identity, $this->input->post('old'), $this->input->post('new'));

            if ($change) {
                $response = [
                    'success'  => true,
                    'messages' => $this->ion_auth->messages()
                ];
            } else {
                $response = [
                    'success'  => false,
                    'messages' => $this->ion_auth->errors()
                ];
            }
        } else {
            $response = [
                'success' => false,
                'messages' => validation_errors(),
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function user_unlock_put()
    {
        $this->auth('Module.Update.ManageUsers');
        $username = $this->put('username');
        $user = $this->M_users->get_user_data($username);

        $data_update = [
            'status_lock'  => $this->put('tipe'),
        ];

        // check to see if we are updating the user
        if ($this->ion_auth->update($user->id, $data_update)) {
            // redirect them back to the admin page if admin, or to the base url if non admin
            $response = [
                'success' => true,
                'messages' => 'Account Information Successfully Updated'
            ];
        } else {
            // redirect them back to the admin page if admin, or to the base url if non admin
            $response = [
                'success' => false,
                'messages' => $this->ion_auth->errors()
            ];
        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }

    public function check_user_lock_get()
    {
        $username  = $this->get('username');
        $output = $this->M_users->get_user_lock($username);
        // var_dump($output);
        if($output) {
            $response = [
                'success'  => false,
                'messages' => "User telah terkunci, Silahkan hubungi Dept IT",
            ];
        }
        $this->set_response($output ? $response : [], REST_Controller::HTTP_OK);
    }

    public function lock_user_put()
    {
        $username = $this->put('username');

        $data_update = [
            'status_lock' =>  'LOCK',
        ];
        $user = $this->M_users->get_user_data($username);
        $this->ion_auth->update($user->id, $data_update);
    }

    public function group_sto_data_get()
    {
        $this->auth('Module.View.ManageUsers');
        $response = [];
        $response = $this->M_users->get_group_sto();
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
}
