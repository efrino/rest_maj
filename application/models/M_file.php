<?php
defined('BASEPATH') or exit('No direct script access allowed');
class M_file extends CI_Model
{
	function __construct()
	{
		parent::__construct();
		date_default_timezone_set("Asia/Jakarta");
	}

	function deleteDir($dir)
	{
		$it = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
		$files = new RecursiveIteratorIterator(
			$it,
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ($files as $file) {
			if ($file->isDir()) {
				rmdir($file->getRealPath());
			} else {
				unlink($file->getRealPath());
			}
		}
		rmdir($dir);
	}

	function change_permission($dir, $permission)
	{
		foreach (glob($dir . '/*') as $file) :
			if (is_dir($file)) {
				$this->change_permission($file, $permission);
			} else {
				chmod($file, $permission);
			}
		endforeach;
		chmod($dir, $permission);
	}

	function upload_image($imagepath, $file_name, $overwrite, $field_name, $date_use = true)
	{
		//validasi image
		if (!file_exists($imagepath)) {
			mkdir($imagepath, 0775);
		}
		$date = "";
		if ($date_use == true) {
			$date = date('Ymd H:i:s');
			$date = str_replace(" ", "_", $date);
			$date = str_replace(":", "_", $date);
		}
		//$imageval = $this->query_model->getQuery('row', '*', 'mssettingimage', array('SettingImageID' => 1));
		$config['upload_path'] = $imagepath;
		$config['allowed_types'] = 'gif|jpg|jpeg|png';
		$config['file_name'] = $file_name . "_" . $date;
		//$config['max_size'] = $imageval->Size;
		//$config['max_width'] = $imageval->Width;
		//$config['max_height'] = $imageval->Height;
		$config['overwrite'] = $overwrite;

		$this->upload->initialize($config);

		if ($this->upload->do_upload($field_name)) {
			$data['data'] = $this->upload->data();
			$data['message'] = false;
			$data['error_flag'] = 0;
		} else {
			$data['data'] = false;
			$data['message'] = $this->upload->display_errors();
			$data['error_flag'] = 1;
		}

		return $data;
	}

	function upload_multiple_image($imagepath, $file_name, $overwrite, $field_name)
	{
		//validasi image
		if (!file_exists($imagepath)) {
			mkdir($imagepath, 0775);
		}

		//$imageval = $this->query_model->getQuery('row', '*', 'mssettingimage', array('SettingImageID' => 1));
		$config['upload_path'] = $imagepath;
		$config['allowed_types'] = 'gif|jpg|jpeg|png';
		//$config['max_size'] = $imageval->Size;
		//$config['max_width'] = $imageval->Width;
		//$config['max_height'] = $imageval->Height;
		$config['multi'] = 'all';

		$this->upload->initialize($config);

		if ($this->upload->do_upload($field_name)) {
			$data['error_flag'] = 0;
			$data['message'] = false;
			$result = $this->upload->data();
			if (isset($result[0])) {
				$data['data'] = $result;
			} else {
				$temp_result[0] = $result;
				$data['data'] = $temp_result;
			}
		} else {
			$data['error_flag'] = 1;
			$data['message'] = $this->upload->display_errors();
			$data['data'] = NULL;
		}

		return $data;
	}

	function upload_file($imagepath, $file_name, $size = false, $overwrite = false, $field_name, $file_extension)
	{
		//validasi image
		if (!file_exists($imagepath)) {
			mkdir($imagepath, 0775);
		}
		$current_time = date("Ymd H:i:s");
		$current_time = str_replace(" ", "_", $current_time);
		$current_time = str_replace(":", "-", $current_time);
		//$imageval = $this->query_model->getQuery('row', '*', 'mssettingfile', array('SettingFileID' => 1));
		$config['upload_path'] = $imagepath;
		$config['allowed_types'] = $file_extension;
		$config['file_name'] = $file_name . "_" . $current_time;
		if ($size != false) {
			$config['max_size'] = $size;
		}
		//$config['max_width'] = $imageval->Width;
		//$config['max_height'] = $imageval->Height;
		$config['overwrite'] = $overwrite;

		$this->upload->initialize($config);

		if ($this->upload->do_upload($field_name)) {
			$data['error_flag'] = 0;
			$data['data'] = $this->upload->data();
			$data['message'] = false;
		} else {
			$data['error_flag'] = 1;
			$data['data'] = false;
			$data['message'] = $this->upload->display_errors();
		}

		return $data;
	}

	function deleteFile($full_path = "", $file_name, $flag = true)
	{
		if ($flag == true) {
			if (file_exists($full_path . $file_name)) {
				unlink($full_path . $file_name);
			}
		}
	}

	//--------------------------IMAGE MANIPULATION-------------------
	function image_resize($image_library, $source_image, $thumb, $ratio, $width = 0, $height = 0, $new_image = "", $raw_name = "", $file_ext = "")
	{
		$result = array();
		$this->load->library('image_lib');

		$config['image_library'] = $image_library;
		$config['source_image'] = $source_image;
		$config['create_thumb'] = $thumb;
		$config['maintain_ratio'] = $ratio;
		if ($width > 0) {
			$config['width'] = $width;
		}
		if ($height > 0) {
			$config['height'] = $height;
		}
		if ($new_image != "") {
			$config['new_image'] = $new_image;
		}

		$this->image_lib->clear();
		$this->image_lib->initialize($config);

		if (!$this->image_lib->resize()) {
			$result['flag'] = 0;
			$result['message'] = $this->image_lib->display_errors();
		} else {
			$result['flag'] = 1;
			if ($raw_name != "" && $file_ext != "") {
				$result['file_name'] = $raw_name . '_thumb' . $file_ext;
			}
		}

		return $result;
	}

	function upload_ftp($filename, $local_dir, $server_dir)
	{
		$ftp_server = "192.168.10.77";
		$ftp_user = "WEBAPP";
		$ftp_pwd = "ult1m4t3";
		$ftp_conn = ftp_connect($ftp_server) or die("Could not connect to $ftp_server");
		$login = ftp_login($ftp_conn, $ftp_user, $ftp_pwd);
		$server_dir = config_item('ftp_path') . $server_dir;
		// $file = $result_upload['data']['file_name'];
		$ftp_dir = 'ftp://' . $ftp_user . ':' . $ftp_pwd . '@' . $ftp_server;
		$new_dir = explode("/", $server_dir);
		$current_dir = '';

		//check directory
		foreach ($new_dir as $key => $value) {
			$current_dir = $current_dir . "/" . $value;
			$check_exist_folder = is_dir($ftp_dir . $current_dir);
			if (!$check_exist_folder) {
				if (ftp_mkdir($ftp_conn, $current_dir)) {
					$response[$key] =  "Successfully created $current_dir";
				} else {
					$response[$key] =  "Error while creating $current_dir";
				}
			}
		}
		// upload file
		if (ftp_put($ftp_conn, $server_dir . "/" . $filename, $local_dir . $filename, FTP_MOREDATA)) {
			ftp_close($ftp_conn);
			unlink($local_dir . $filename);
			return true;
		} else {
			ftp_close($ftp_conn);
			unlink($local_dir . $filename);
			return false;
		}
	}
}
