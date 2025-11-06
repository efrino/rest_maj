<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Display extends BD_Controller
{
  function __construct()
  {
    parent::__construct();
    $this->load->model(['andon/M_display']);
  }

  public function index_get()
  {
    $output = $this->M_display->get_data_dept(null, null, null);
    foreach ($output as $v) {
      $v->photo =  ($v->photo_type) ? "data:$v->photo_type;base64," . base64_encode($v->photo_data) : '';
      unset($v->photo_type);
      unset($v->photo_data);
    }
    $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
  }

  public function dept_get()
  {
    $output = $this->M_display->get_data(null, null, null);
    foreach ($output as $v) {
      $v->photo =  ($v->photo_type) ? "data:$v->photo_type;base64," . base64_encode($v->photo_data) : '';
      unset($v->photo_type);
      unset($v->photo_data);
    }
    $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
  }

  public function dashboard_get()
  {
    $output = $this->M_display->get_dashboard_dept();
    foreach ($output as $v) {
      $v->photo =  ($v->photo_type) ? "data:$v->photo_type;base64," . base64_encode($v->photo_data) : '';
      unset($v->photo_type);
      unset($v->photo_data);
    }
    $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
  }

  public function andon_get()
  {
    $where = array(
      'nama_department' => $this->get('nama_department')
    );
    $output = $this->M_display->get_data_andon(null, null, $this->get('nama_department') ? $where : null);
    foreach ($output as $v) {
      $v->photo =  ($v->photo_type) ? "data:$v->photo_type;base64," . base64_encode($v->photo_data) : '';
      unset($v->photo_type);
      unset($v->photo_data);
    }
    $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
  }

  public function list_dashboard_get()
  {
    $where = array(
      'nama_department' => $this->get('nama_department')
    );
    $output = $this->M_display->get_data_dashboard(null, null, $this->get('nama_department') ? $where : null);
    foreach ($output as $v) {
      $v->photo =  ($v->photo_type) ? "data:$v->photo_type;base64," . base64_encode($v->photo_data) : '';
      unset($v->photo_type);
      unset($v->photo_data);
    }
    $this->set_response($output ? $output : [], REST_Controller::HTTP_OK);
  }


  public function index_put()
  {
    $this->auth('Master.Update.ListAndon');
    $data_update = array(
      'nama_department'       => $this->put('nama_department'),
      'nama_andon'            => $this->put('nama_andon'),
      'deskripsi'             => $this->put('deskripsi'),
      'link'                  => $this->put('link'),
      'is_line'               => $this->put('is_line'),
      'is_running_text'       => $this->put('is_running_text'),
      'is_tipe'               => $this->put('is_tipe'),
      'is_group'              => $this->put('is_group'),
      'is_period'             => $this->put('is_period'),
      'is_supplier'             => $this->put('is_supplier'),
      'is_customer'             => $this->put('is_customer'),
      'update_date'           => date("Y-m-d H:i:s")
    );

    if ($this->put('photo_data') && $this->put('photo_type')) {
      $data_update['photo_data'] = base64_decode($this->put('photo_data'));
      $data_update['photo_type'] = $this->put('photo_type');
    }

    $where = array(
      'id'  =>  $this->put('id'),
    );

    $update = $this->M_display->update_data_andon($data_update, null, $where);
    if ($update) {
      $response = [
        'success'  => true,
        'messages' => "Data has been updated",
      ];
    } else {
      $response['success'] = false;
      $response['messages'] = "Failed to update data";
    }
    $this->set_response($response, REST_Controller::HTTP_OK);
  }

  // Add Data
  public function index_post()
  {
    $this->auth('Master.Create.ListAndon');

    $check = $this->M_display->check_data();
    if ($check <= 0) {
      $data_insert = array(
        'nama_department'     => $this->post('nama_department'),
        'nama_andon'          => $this->post('nama_andon'),
        'deskripsi'           => $this->post('deskripsi'),
        'link'                => $this->post('link'),
        'is_line'             => $this->post('is_line'),
        'is_running_text'     => $this->post('is_running_text'),
        'is_tipe'             => $this->post('is_tipe'),
        'is_group'            => $this->post('is_group'),
        'is_period'           => $this->post('is_period'),
        'is_model'            => $this->post('is_model'),
        'is_supplier'         => $this->post('is_model'),
        'is_customer'         => $this->post('is_model'),
        'create_date'         => date("Y-m-d H:i:s")
      );

      if ($this->post('photo_data') && $this->post('photo_type')) {
        $data_insert['photo_data'] = base64_decode($this->post('photo_data'));
        $data_insert['photo_type'] = $this->post('photo_type');
      }
      $this->M_display->insert_data($data_insert);

      $response = [
        'success'  => true,
        'messages' => "Data has been saved",
      ];
    } else {
      $response = [
        'warning'  => false,
        'messages' => "Data already exist",
      ];
    }

    $this->set_response($response, REST_Controller::HTTP_OK);
  }
  // End Add Data

  // Add Data
  public function department_post()
  {
    $this->auth('Master.Create.ListDepartment');

    $check = $this->M_display->check_data();
    if ($check <= 0) {
      $data_insert = array(
        'nama_department'        => $this->post('nama_department'),
        'create_date' => date("Y-m-d H:i:s")
      );

      if ($this->post('photo_data') && $this->post('photo_type')) {
        $data_insert['photo_data'] = base64_decode($this->post('photo_data'));
        $data_insert['photo_type'] = $this->post('photo_type');
      }
      $this->M_display->insert($data_insert);

      $response = [
        'success'  => true,
        'messages' => "Data has been saved",
      ];
    } else {
      $response = [
        'warning'  => false,
        'messages' => "Data already exist",
      ];
    }

    $this->set_response($response, REST_Controller::HTTP_OK);
  }
  // End Add Data

  public function department_put()
  {
    $this->auth('Master.Update.ListAndon');
    $data_update = array(
      'nama_department'        => $this->put('nama_department'),
      'update_date' => date("Y-m-d H:i:s")
    );

    if ($this->put('photo_data') && $this->put('photo_type')) {
      $data_update['photo_data'] = base64_decode($this->put('photo_data'));
      $data_update['photo_type'] = $this->put('photo_type');
    }

    $where = array(
      'id'  =>  $this->put('id'),
    );

    $update = $this->M_display->update_data($data_update, null, $where);
    if ($update) {
      $response = [
        'success'  => true,
        'messages' => "Data has been updated",
      ];
    } else {
      $response['success'] = false;
      $response['messages'] = "Failed to update data";
    }
    $this->set_response($response, REST_Controller::HTTP_OK);
  }

  // Dashboard
  public function dashboard_put()
  {
    $this->auth('Master.Update.ListDashboard');
    $data_update = array(
      'nama_department'        => $this->put('nama_department'),
      'nama_dashboard'       => $this->put('nama_dashboard'),
      'deskripsi'       => $this->put('deskripsi'),
      'link'       => $this->put('link'),
      'update_date' => date("Y-m-d H:i:s")
    );

    if ($this->put('photo_data') && $this->put('photo_type')) {
      $data_update['photo_data'] = base64_decode($this->put('photo_data'));
      $data_update['photo_type'] = $this->put('photo_type');
    }

    $where = array(
      'id'  =>  $this->put('id'),
    );

    $update = $this->M_display->update_data_dashboard($data_update, null, $where);
    if ($update) {
      $response = [
        'success'  => true,
        'messages' => "Data has been updated",
      ];
    } else {
      $response['success'] = false;
      $response['messages'] = "Failed to update data";
    }
    $this->set_response($response, REST_Controller::HTTP_OK);
  }

  // Add Data
  public function dashboard_post()
  {
    $this->auth('Master.Create.ListDashboard');

    $check = $this->M_display->check_data_dashboard();
    if ($check <= 0) {
      $data_insert = array(
        'nama_department'        => $this->post('nama_department'),
        'nama_dashboard'       => $this->post('nama_dashboard'),
        'deskripsi'       => $this->post('deskripsi'),
        'link'       => $this->post('link'),
        'create_date' => date("Y-m-d H:i:s")
      );

      if ($this->post('photo_data') && $this->post('photo_type')) {
        $data_insert['photo_data'] = base64_decode($this->post('photo_data'));
        $data_insert['photo_type'] = $this->post('photo_type');
      }
      $this->M_display->insert_data_dashboard($data_insert);

      $response = [
        'success'  => true,
        'messages' => "Data has been saved",
      ];
    } else {
      $response = [
        'warning'  => false,
        'messages' => "Data already exist",
      ];
    }

    $this->set_response($response, REST_Controller::HTTP_OK);
  }
  // End Add Data
  
  public function total_cycle_get()
  {
      $output = $this->M_display->get_total_cycle();
      $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
  }

  public function cycle_now_get()
  {
      $output = $this->M_display->get_cycle_now();
      $this->set_response($output ? $output : 0, REST_Controller::HTTP_OK);
  }
}
