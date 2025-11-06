
<?php

class M_ifp extends CI_Model
{
    function __construct()
    {
        parent::__construct();
        $this->db_majsf = $this->load->database('db_majsf', TRUE);
        $this->db_sap = $this->load->database('db_sap', TRUE);
        $this->table = "Z_STOCK";
        $this->working_table = "Z_WORKING_DAYS";

        $this->sap_table = (object)[
            "stock" => "majsf_sap.Z_STOCK",
            "destination" => "majsf_sap.Z_DESTINATIONS"
        ];
    }

    public function customer_name($cs)
    {
        switch ($cs) {
            case "ADMP1":
                $name = "ADM PLANT 1";
                $id = "2210";
                $logo = "adm";
                break;

            case "ADMP4":
                $name = "ADM PLANT 4";
                $id = "2211";
                $logo = "adm";
                break;

            case "ADMP5":
                $name = "ADM PLANT 5";
                $id = "2212";
                $logo = "adm";
                break;

            case "GMR":
                $name = "GAYA MOTOR";
                $id = "2214";
                $logo = "gmr";
                break;

            case "MMKI":
                $name = "MMKI";
                $id = "2225";
                $logo = "mmki";
                break;

            case "HPM":
                $name = "HPM";
                $id = "2230";
                $logo = "hpm";
                break;

            case "MKM":
                $name = "MKM";
                $id = "2220";
                $logo = "mkm";
                break;

            case "UPIN":
                $name = "UPIN";
                $id = "2232";
                $logo = "upin";
                break;

            case "HMMI":
                $name = "HMMI";
                $id = "2233";
                $logo = "hmmi";
                break;
        }

        return $name ? (object) ['id' => $id, 'name' => $name, 'logo' => $logo] : [];
    }


    /**
     * @param int $id EXTWG
     */
    public function inventory($id)
    {
        $this->db_sap->select('*')
            ->group_start()
            ->where(['EXTWG' => $id])
            ->or_where(['EXTWG2' => $id])
            ->or_where(['EXTWG3' => $id])
            ->group_end()
            ->where(['STOCK' => 'IFP']);

        return $this->db_sap->order_by('ZSTRENGTH', 'ASC')->get($this->table)
            ->result();
    }

    public function working_days($period)
    {
        return $this->db_sap->select('PERIOD,ZWD')->where('PERIOD', $period)->get($this->working_table)->row();
    }
}
