<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Schedule_ifrm extends BD_Controller
{
  function __construct()
    {
        parent::__construct();
        $this->load->model(['inventory/M_irm']);
        $this->table = '';
    }

    public function prpogr_get()
    {
        try {
            $period = $this->get('period');
            $response = $this->M_irm->get_schedule_prpogr($period);

            // $result = [];

            // foreach ($response as $row) {
            //     $partNo = $row['part_no'];

            //     // kalau group part_no belum ada, buat dulu
            //     if (!isset($result[$partNo])) {
            //         $result[$partNo] = [
            //             'part_no' => $partNo,
            //             'rows' => []
            //         ];
            //     }
            //     // masukkan row tanpa part_no (biar lebih ringkas di bawah)
            //     $rowData = $row;
            //     unset($rowData['part_no']);
            //     $result[$partNo]['rows'][] = $rowData;
            // }

            // // reindex array (supaya dari assoc ke numerik)
            // $nestedData = array_values($result);

            $grouped = [];

            // group by part_no
            foreach ($response as $row) {
                $partNo = $row['part_no'];
                if (!isset($grouped[$partNo])) {
                    $grouped[$partNo] = [];
                }
                $grouped[$partNo][] = $row;
            }

            $result = [];

            foreach ($grouped as $partNo => $rows) {
                $rowCount = count($rows); // total rows per part_no
                foreach ($rows as $index => $row) {
                    if ($index === 0) {
                        $row['rowspan'] = $rowCount; // baris pertama → isi jumlah
                    } else {
                        $row['rowspan'] = 0; // baris berikutnya → kosong
                    }
                    $result[] = $row;
                }
            }

            
            $this->set_response($result, REST_Controller::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function sync_prpogr_sap_get()
    {
        $response = '';
        // $data_sap = $this->M_irm->get_schedule_prpogr_sap(date("YYYYmm"));
        $data_sap = $this->M_irm->get_schedule_prpogr_sap('202405');
        $data_sap = json_decode($data_sap);
        if ($data_sap->success) {
            $table_sap = isset($data_sap->data->ZPLNDPR_RFC) ? $data_sap->data->ZPLNDPR_RFC : [];
            $status = $this->M_irm->insert_schedule_prpogr($table_sap);
            if($status){
                $response['Success'] = true;
                $response['Message'] = 'Update Schedule PR PO GR SAP Success';
            }
        } else {
            $response['Success'] = false;
            $response['Message'] = 'Update Schedule PR PO GR SAP Failed';

        }
        $this->set_response($response, REST_Controller::HTTP_OK);
    }
};