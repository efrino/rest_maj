<?php if (!defined('BASEPATH')) exit('No direct script allowed');
ini_set('memory_limit', '-1');

use SAPNWRFC\Connection as SapConnection;
use SAPNWRFC\Exception as SapException;

class M_sap extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->lang->load('sap_lang');
        $this->load->model('M_enc');
        $this->db_majsf     = $this->load->database('db_majsf', TRUE);
        $this->config_sap   = $this->M_enc->config();
        $this->set_interger = ['ZQTY_GR', 'ZREV', 'ZBUDGET', 'ZWBUDGET', 'ZPERIOD', 'ZDIFF'];
    }
    public function getFunction($func, $params, $set_integer = null, $default_messages = true, $encode = true )
    {
        if ($func == null || $params == null) {
            $response = array(
                'success' => false,
                'source'  => substr($this->config_sap['ashost'], 8),
                'message' => "Parameter yang ada kirim tidak lengkap"
            );
            return json_encode($response);
        }
        try {
            $c = new SapConnection($this->config_sap);
            if ($set_integer != null) {
                $this->set_interger = array_merge($set_integer, $this->set_interger);
            }

            $function = $c->getFunction($func);
            foreach ($params as $key => $value) {
                if (in_array($key, $this->set_interger)) {
                    $params[$key] = (int)$value;
                }
            }
            $result = $function->invoke($params);
            array_walk($result, 'trim_value');
            $message = trim($result['MESSAGE']);
            $c->close();
            // var_dump($result);
            if ($message == "") {
                $response = array(
                    'success' => true,
                    'data'    => $result
                );
            } else {
                if ($default_messages) {
                    $messages = $this->lang->line("sap_error")[trim($result['MESSAGE'])];
                } else {
                    $messages = $result['MESSAGE'];
                }
                $response = array(
                    'success' => false,
                    'message' => $messages
                );
            }
        } catch (SapException $ex) {
            $error    = 'Exception: ' . $ex->getMessage() . PHP_EOL;
            $response = array(
                'success'    => false,
                'message'    => "ERROR : {$error}",
                'error_info' => $ex->getErrorInfo()
            );
        }
        $response['params'] = $params;
        $response['source'] = substr($this->config_sap['ashost'], 8);
        if ($encode) {
            $response = json_encode($response);
        }
        
        return $response;
    }

    public function getFunctionArray($data = null, $default_messages = true)
    {
        if ($data == null) {
            $response = array(
                'success' => false,
                'source'  => substr($this->config_sap['ashost'], 8),
                'message' => "Parameter yang ada kirim tidak lengkap"
            );
            session_destroy();
            return json_encode($response);
        }
        try {
            $c = new SapConnection($this->config_sap);

            $function = $c->getFunction($data[0]['function']);
            $baris    = 2;
            foreach ($data as $key => $value) {
                if (isset($value['set_integer'])) {
                    $this->set_interger = array_merge($value['set_integer'], $this->set_interger);
                }
                foreach ($value['params'] as $key => $v) {
                    if (in_array($key, $this->set_interger)) {
                        $value['params'][$key] = (int)$v;
                    }
                }
                $result = $function->invoke($value['params']);
                array_walk($result, 'trim_value');
                $message = trim($result['MESSAGE']);
                if ($message != "") {
                    break;
                }
                $baris++;
            }
            $c->close();
            if ($message == "") {
                $response = array(
                    'success' => true,
                    'data'    => $result
                );
            } else {
                if ($default_messages) {
                    $messages = $this->lang->line("sap_error")[trim($result['MESSAGE'])];
                } else {
                    $messages = $result['MESSAGE'];
                }
                $response = array(
                    'success' => false,
                    'message' => $messages,
                    'baris'   => $baris
                );
            }
        } catch (SapException $ex) {
            $error    = 'Exception: ' . $ex->getMessage() . PHP_EOL;
            $response = array(
                'success'    => false,
                'message'    => "ERROR : {$error}",
                'error_info' => $ex->getErrorInfo(),
                'baris'      => $baris
            );
        }
        $response['params'] = $data[0]['params'];
        $response['source'] = substr($this->config_sap['ashost'], 8);
        if ($response['success']) {
            $response = json_encode($response);
        } else {
            $response = json_encode($response);
        }
        session_destroy();
        return $response;
    }


    public function getFunctionStock($func, $params, $default_messages = true)
    {
        if ($func == null || $params == null) {
            $response = array(
                'success' => false,
                'source'  => substr($this->config_sap['ashost'], 8),
                'message' => "Parameter yang ada kirim tidak lengkap"
            );
            return json_encode($response);
        }
        try {
            $c = new SapConnection($this->config_sap);

            $function = $c->getFunction($func);

            $result = $function->invoke($params);
            array_walk($result, 'trim_value');
            $c->close();
            $response = array(
                'success' => true,
                'data'    => $result
            );
        } catch (SapException $ex) {
            $error    = 'Exception: ' . $ex->getMessage() . PHP_EOL;
            $response = array(
                'success'    => false,
                'message'    => "ERROR : {$error}",
                'error_info' => $ex->getErrorInfo()
            );
        }
        if ($response['success']) {
            $response = json_encode($response);
        } else {
            $response = json_encode($response);
        }
        session_destroy();
        return $response;
    }
}
