<?php (defined('BASEPATH')) or exit('No direct script access allowed');

/** Load a module Assets **/
function assets($_filename = [], $extention = null)
{
	if (is_array($_filename))
		foreach ($_filename as $key => $value) {
			$path = "assets/" . $value . ".{$extention}";
			if ($extention == 'css') {
				echo '<link rel="stylesheet" type="text/css" href="' . base_url($path) . '">
			';
			}
			if ($extention == 'js') {
				echo '<script type="text/javascript" src="' . base_url($path) . '" ></script>
			';
			}
		}
}
function is_for(&$recs)
{
	return (bool) isset($recs) && (is_array($recs) && count($recs));
}

function html_to_js_value($html)
{
	$html = explode("\n", $html);
	$js_val = "";
	foreach ($html as $value) {
		$js_val .= $value;
	}
	return $js_val;
}

function show_error_403()
{
	$logout = base_url('auth/logout');
	$home = base_url();
	show_error("Silakan Klik <a href='{$logout}'>LOGOUT </a> untuk keluar / Klik <a href='{$home}'>HOME </a> untuk kembali kehalaman Utama", 403, 'Anda Tidak Berhak Mengakses Halaman ini !!');
}

function show_error_404()
{
	$home = base_url();
	show_error(" Klik <a href='{$home}'>HOME </a> untuk kembali kehalaman Utama", 404, 'Halaman tidak dapat ditemukan !!');
}

function date_helper($format, $value)
{
	if ($value == null || $value == "") {
		return '';
	}
	return date($format, strtotime($value));
}

function check_permission($permission = null)
{
	$accept          = 0;
	$group           = $_SESSION['group'];
	$user_permission = $_SESSION['permission'];
	foreach ($group as $g_value) {
		if ($g_value == 'admin') {
			$accept = 1;
		}
	}

	if (in_array((isset($permission)) ? $permission : "", $user_permission)) {
		$accept = 1;
	}
	if ($permission == null) {
		if (!in_array('plant_service', $group)) {
			$accept = 1;
		}
	}
	if (!$accept) {
		$CI = &get_instance();
		die($CI->load->view('template/errors/error_403', array(), true));
	}
}
function check_permission_bool($permission = null)
{
	$accept          = 0;
	$group           = $_SESSION['group'];
	$user_permission = $_SESSION['permission'];
	foreach ($group as $g_value) {
		if ($g_value == 'admin') {
			$accept = 1;
		}
	}

	if (in_array((isset($permission)) ? $permission : "", $user_permission)) {
		$accept = 1;
	}
	if ($permission == null) {
		if (!in_array('plant_service', $group)) {
			$accept = 1;
		}
	}
	if (!$accept) {
		return false;
	}

	return true;
}

function die_query($query = "KOSONG")
{
	die("<pre>{$query}</pre>");
}
function die_data($data = "KOSONG")
{
	die(json_encode($data));
}
function clear_script_tag($script = "")
{
	$script = str_replace('<script>', '', $script);
	$script = str_replace('</script>', '', $script);
	return $script;
}

function get_duration($start, $end = null)
{
	$end 	  = ($end == null) ? date("Y-m-d H:i:s") : date("Y-m-d H:i:s", strtotime($end));
	$duration = strtotime($end) - strtotime($start);
	return array(
		'start'    => $start,
		'end'      => $end,
		'duration' => $duration,
	);
}

function get_time_format($time)
{
	$hours   = (int)($time / 60 / 60);
	$minutes = (int)($time / 60) - $hours * 60;
	$seconds = (int)$time - $hours * 60 * 60 - $minutes * 60;
	$h = check_time($hours);
	$m = check_time($minutes);
	$s = check_time($seconds);
	if ($hours < 0 || $minutes < 0 || $seconds < 0) {
		return ("-{$h}:{$m}:{$s}");
	}
	return ("{$h}:{$m}:{$s}");
}

function check_time($time)
{
	if ($time < 0) {
		$time = $time * -1;
	}
	if ($time < 10) {
		$time = "0" . $time;
	}
	return $time;
}

function microtime_to_date_format($time = 0, $format = "H:i:s")
{
	if ($time == 0) {
		return "00:00:00";
	}
	$micro = sprintf("%06d", ($time - floor($time)) * 1000000);
	$d = new DateTime(date('Y-m-d H:i:s.' . $micro, $time));
	return $d->format($format);
}

function check_arr_or_obj_key($value = null, $key = null, $default_value = "-")
{
	if (is_object($value)) {
		return isset($value->$key) ? $value->$key : $default_value;
	}

	if (is_array($value)) {
		return isset($value[$key]) ? $value[$key] : $default_value;
	}
}
function microtime_to_hour($microtime)
{
	$hours   = (int)($microtime / 60 / 60);
	$minutes = (int)($microtime / 60) - $hours * 60;
	$hours   = $hours + ($minutes / 60);
	return number_format((float)$hours, 2, '.', '');
}

function check_is_null($value)
{
	return !isset($value) || $value == null || $value == '';
}

function shift_range()
{
	$shift_1_start = "65000"; // 07:15:00
	$shift_2_start = "200000"; // 20:00:00
	$current_time = date('His');

	if ($current_time >= $shift_1_start && $current_time < $shift_2_start) {
		// Shift 1
		$from = date("Y-m-d 06:50:00");
		$to = date("Y-m-d 19:59:59");
	} else {
		// Shift 2
		$kemarin = date('Y-m-d', strtotime("+1 day"));
		$besok = date('Y-m-d', strtotime("+1 day"));
		if (date('His') >= $shift_2_start) {
			// Shift 2 Malam
			$from = date("Y-m-d 20:00:00");
			$to = $besok." 06:49:59";
		} else {
			// Shift 2 Pagi
			$from = $kemarin." 20:00:00";
			$to = date("Y-m-d 06:49:59");
		}
	}
	return (object)['start'=>$from,'end'=>$to];
}

function get_current_shift()
{
	$shift_1 = 65000;
	$shift_2 = 200000;
	$time = (int)date('His');
	if ($time >= $shift_1 && $time < $shift_2) {
		$result = array(
			'date' => date('Y-m-d'),
			'shift' => 1
		);
	} else {
		if ($time >= $shift_2) {
			$result = array(
				'date' => date('Y-m-d'),
				'shift' => 2
			);
		} else {
			$result = array(
				'date' =>  date('Y-m-d',strtotime("-1 day")),
				'shift' => 2
			);
		}
	}
	return $result;
}

function get_current_shift_new()
{
	$shift_1 = 70000;
	$shift_2 = 200000;
	$time = (int)date('His');
	if ($time >= $shift_1 && $time < $shift_2) {
		$result = array(
			'date' => date('Y-m-d'),
			'shift' => 1
		);
	} else {
		if ($time >= $shift_2) {
			$result = array(
				'date' => date('Y-m-d'),
				'shift' => 2
			);
		} else {
			$result = array(
				'date' =>  date('Y-m-d',strtotime("-1 day")),
				'shift' => 2
			);
		}
	}
	return $result;
}

function date_db($value)
{
	$value = explode('-',$value);
	return $value[2].'-'.$value[1].'-'.$value[0];
}
function number_to_alphabet($number)
{
	$number = intval($number);
	if ($number <= 0) {
		return '';
	}
	$alphabet = '';
	while ($number != 0) {
		$p = ($number - 1) % 26;
		$number = intval(($number - $p) / 26);
		$alphabet = chr(65 + $p) . $alphabet;
	}
	return $alphabet;
}