<?php if (!defined('BASEPATH')) exit('No direct script allowed');

use ElephantIO\Client;
use ElephantIO\Engine\SocketIO\Version2X;
use ElephantIO\Exception\ServerConnectionFailureException;

class M_update_log extends BD_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->database   = 'db_inv';
        $this->table      = 'ms_update_log';
        $this->table_read = 'ms_read_update_log';
        $this->db         = $this->load->database($this->database, TRUE);
    }

    public function get_data_update($date_now)
    {
        $query = $this->db->query("SELECT * 
        FROM ms_update_log t1
        WHERE end_date > '$date_now'");
        $result = $query->result_array();
        return $result;
    }

    public function get_data_report()
    {
        // Mendapatkan tanggal saat ini
        $current_date = date('Y-m-d');

        // Mendapatkan nama hari dalam seminggu
        $current_day = date('l', strtotime($current_date));

        // Menentukan hari Kamis dan Jumat dari minggu saat ini
        if ($current_day == 'Thursday' || $current_day == 'Friday' || $current_day == 'Saturday' || $current_day == 'Sunday') {
            $start_day = date('Y-m-d', strtotime('thursday this week', strtotime($current_date)));
            $end_day = date('Y-m-d', strtotime('friday this week', strtotime($current_date)));
        } else {
            // Menentukan hari Senin dan Rabu dari minggu saat ini
            $start_day = date('Y-m-d', strtotime('monday this week', strtotime($current_date)));
            $end_day = date('Y-m-d', strtotime('wednesday this week', strtotime($current_date)));
        }
        
        // Menambahkan waktu spesifik ke tanggal Kamis dan Jumat
        $start_date = $start_day;
        $end_date = $end_day;
        $start_day = $start_day . ' 07:15:00';
        $end_day = $end_day . ' 20:00:00';
        // Menggunakan variabel tanggal dalam query
        $query = "SELECT DATE, 
                         stakeholder, 
                         pallet_type, 
                         SUM(CASE WHEN pallet_flow = 'IN' THEN qty ELSE 0 END) AS jumlah_in,
                         SUM(CASE WHEN pallet_flow = 'OUT' THEN qty ELSE 0 END) AS jumlah_out, '$start_date' as start, '$end_date' as end
                  FROM registrasi_pallet 
                  WHERE time_shift BETWEEN ? AND ?
                  GROUP BY DATE, stakeholder, pallet_type;";

        // Menjalankan query dengan binding parameter untuk menghindari SQL injection
        $data = $this->db->query($query, array($start_day, $end_day));

        return $data->result();
    }

    public function get_data_report_monthly()
    {

        // Mendapatkan bulan dan tahun saat ini
        $current_month = date('m');
        $current_year = date('Y');

        // Mendapatkan jumlah hari dalam bulan ini
        $days_in_month = cal_days_in_month(CAL_GREGORIAN, $current_month, $current_year);

        // Menentukan rentang tanggal awal dan akhir untuk bulan ini
        $start_date = date('Y-m-01', strtotime("$current_year-$current_month-01"));
        $end_date = date('Y-m-t', strtotime("$current_year-$current_month-$days_in_month"));
        // Menggunakan variabel tanggal dalam query
        $query = "SELECT DATE, 
                     stakeholder, 
                     pallet_type, 
                     SUM(CASE WHEN pallet_flow = 'IN' THEN qty ELSE 0 END) AS jumlah_in,
                     SUM(CASE WHEN pallet_flow = 'OUT' THEN qty ELSE 0 END) AS jumlah_out,
                     '$start_date' as start, '$end_date' as end
              FROM registrasi_pallet 
              WHERE time_shift BETWEEN ? AND ?
              GROUP BY DATE, stakeholder, pallet_type;";
    
        // Menjalankan query dengan binding parameter untuk menghindari SQL injection
        $data = $this->db->query($query, array($start_date, $end_date));

        return $data->result();
    }
}
