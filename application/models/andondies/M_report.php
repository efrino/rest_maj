<?php if (!defined('BASEPATH')) exit('No direct script allowed');

class M_report extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->db_dies = $this->load->database('db_dies', TRUE);

    }

    public function rekap_mesin_harian()
    {
        $query = $this->db_dies->query("
            SELECT
                da.id_mesin,
                m2.nama_mesin,
                m2.sinyal,
                SUM( case when (da.id_jobdesk BETWEEN '2' AND '19') then duration_time ELSE 0 end ) as totalRunning,
                SUM( case when (da.id_jobdesk = '1') then duration_time ELSE 0 end ) as totalDandory,
                SUM( case when (id_downtime = '1') then duration_time ELSE 0 end ) as totalTMachine,
                SUM( case when (id_downtime = '5') then duration_time ELSE 0 end ) as totalTTools,
                SUM( case when (da.id_jobdesk BETWEEN '20' AND '22') then duration_time ELSE 0 end )as totalIdle
            FROM
                mesin m2
            LEFT JOIN detailactivity da ON
                m2.id_mesin = da.id_mesin
            WHERE
                MONTH(date) = MONTH(CURRENT_DATE())
                AND YEAR(date) = YEAR(CURRENT_DATE())
                AND DAY(date) = DAY(CURRENT_DATE())
                AND da.id_mesin is not null
            GROUP BY
                da.id_mesin");
            session_destroy();
            return $query->result();
    }
    public function rekap_mesin_bulanan()
    {
        $query = $this->db_dies->query("
        SELECT
            da.id_mesin,
            m2.nama_mesin,
            m2.sinyal,
            SUM( case when (da.id_jobdesk BETWEEN '2' AND '19') then duration_time ELSE 0 end ) as totalRunning,
            SUM( case when (da.id_jobdesk = '1') then duration_time ELSE 0 end ) as totalDandory,
            SUM( case when (id_downtime = '1') then duration_time ELSE 0 end ) as totalTMachine,
            SUM( case when (id_downtime = '5') then duration_time ELSE 0 end ) as totalTTools,
            SUM( case when (da.id_jobdesk BETWEEN '20' AND '22') then duration_time ELSE 0 end )as totalIdle
        FROM
        mesin m2
        LEFT JOIN detailactivity da ON
            m2.id_mesin = da.id_mesin
        WHERE
            MONTH(date) = MONTH(CURRENT_DATE())
            AND YEAR(date) = YEAR(CURRENT_DATE())
            AND da.id_mesin is not null
        GROUP BY
            da.id_mesin");
        session_destroy();
        return $query->result();
    }
}
