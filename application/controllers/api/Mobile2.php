<?php

defined('BASEPATH') or exit('No direct script access allowed');


class Mobile extends BD_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->auth();
        $this->load->model(['M_table', 'M_sap']);
    }
    public function irm_stock_post()
    {
        $data['list_stock'] = [];
        if ($this->post('status') != "" && $this->post('slog') != "") {
            switch ($this->post('status')) {
                case 'O':
                    $where['ZSTRENGTH >'] = '6';
                    break;
                case 'N':
                    $where['ZSTRENGTH '] = '6';
                    break;
                case 'K':
                    $where['ZSTRENGTH >'] = '5';
                    $where['ZSTRENGTH <'] = '6';
                    break;
                case 'B':
                    $where['ZSTRENGTH <='] = '5';
                    break;
            }
            $where['LGORT'] = $this->post('slog');

            $this->db->select("s.*");
            $this->db->select('
				storage_location_name,nama_satuan,
				CASE
					WHEN ZSTRENGTH > 6 THEN "Over Stock"
					WHEN ZSTRENGTH > 5 AND ZSTRENGTH < 6 THEN "Critical"
					WHEN ZSTRENGTH = 6 THEN "Normal"
					WHEN ZSTRENGTH <= 8 THEN "Emergency"
				END as STATUS
			', FALSE);

            $this->db->order_by('ZSTRENGTH');
            $this->db->join('majsf.ms_storage_location sl', 's.LGORT = sl.storage_location_id', 'left');
            $this->db->join('majsf.ms_satuan ms', 'ms.id_satuan = s.UOM', 'left');
            $this->db->where('parent', 'IRM');
            $this->db->where($where);
            $res = $this->db->get("majsf.trn_stock_irm s");
            $data['list_stock'] = $res->result();
        }
        die(json_encode($data));
    }

    public function irm_stock_filter_post($section = 'IRM')
    {
        $data = [
            'slog' => [],
            'status_stock' => [],
        ];
        $this->M_table->set_params('db_majsf', 'ms_storage_location', 'storage_location_id');
        $this->M_table->select('storage_location_id, storage_location_alias');
        $s_log = $this->M_table->get_data('1', 'is_active', ['parent' => $section]);
        if (count($s_log)) {
            $data['slog'] = $s_log;
        }
        $data['status_stock'] = array(
            'ALL',
            'Normal',
            'Emergency',
            'Critical',
            'Over Stock',
        );
        die(json_encode($data));
    }

    public function master_line_post()
    {
        $data = [];
        $this->M_table->set_params('db_majsf', 'ms_line', 'section');
        $line = $this->M_table->get_data('1', 'is_active', ['section' => $this->post('section')]);
        if (count($line)) {
            $data = $line;
        }
        die(json_encode($data));
    }

    public function lkh_post()
    {
        $data = [
            'shift_1' => [],
            'shift_2' => [],
        ];
        if ($this->post('line') == '') {
            sleep(1);
            die(json_encode($data));
        }
        foreach (range(1, 2) as $value) {
            $this->M_table->set_params('db_majsf', 'prod_lkh pl', 'AUFNR');
            $this->M_table->select('AUFNR, PLNBEZ, BISMT, BEHMG, GAMNG, WEMNG, (WEMNG-GAMNG) balance, ((WEMNG/GAMNG)*100) percent, ZREJECT, ZSHIFT');
            $lkh  = $this->M_table->get_data('', '', ['DISPO' => $this->post('line'),     'GSTRP' => $this->post('periode'), 'ZSHIFT' => $value]);
            if (count($lkh)) {
                $data['shift_' . $value] = $lkh;
            }
        }
        die(json_encode($data));
    }

    public function detail_lkh_post()
    {
        $data = [
            'header' => [],
            'data' => [],
        ];
        if ($this->post('AUFNR') == []) {
            die(json_encode($data));
        }
        $this->M_table->set_params('db_majsf', 'prod_lkh', 'section');
        $this->M_table->select('PLNBEZ, GSTRP, ZSHIFT, FEVOR, DISPO, BISMT, update_at');
        $lkh_info = $this->M_table->get_data_row(['AUFNR' => $this->post('AUFNR')]);
        foreach ($lkh_info as $key => $value) {
            $data['header'][$key]     = $value;
        }
        $this->M_table->set_params('db_majsf', 'prod_lkh_detail', 'AUFNR');
        $this->M_table->select('*');
        $dt  = $this->M_table->get_data('', '', [
            'GSTRP' => $lkh_info->GSTRP,
            'ZSHIFT' => $lkh_info->ZSHIFT,
            'PLNBEZ' => $lkh_info->PLNBEZ,
        ]);
        $total = 0;
        if (count($dt)) {
            foreach ($dt as $value) {
                $total += (int)$value->WEMNG;
            }
        }
        $this->M_table->set_params('db_majsf', 'ms_line', 'section');
        $line = $this->M_table->get_data_row(['line_id' => $lkh_info->DISPO]);
        $data['header']['total'] = $total;
        $data['header']['line_desc'] = $line->line_desc;
        $data['data'] = (count($dt)) ? $dt : [];
        die(json_encode($data));
    }

    public function user_quality_post()
    {
        $user = $this->db->query("SELECT username, CONCAT(first_name,' ',last_name) fullname FROM majsf_auth.users u
		LEFT JOIN majsf_auth.users_groups ug ON ug.user_id = u.id
		LEFT JOIN majsf_auth.groups g ON g.id = ug.group_id 
		WHERE g.name = 'quality' order by username");
        die(json_encode($user->result()));
    }
    public function lkh_quality_post()
    {
        $this->db->select('lq.lkh_id, lq.part_number,
		if(DATE_FORMAT(start_time,"%H%i") >= 0715 AND DATE_FORMAT(start_time,"%H%i") < 2000 , 
			DATE_FORMAT(start_time,"%Y-%m-%d") ,
			DATE_FORMAT(DATE_SUB(start_time , INTERVAL 1 DAY),"%Y-%m-%d") 
		) tanggal, job_number, start_time, end_time,
		concat(qty_check,"/",qty_kanban) qty_check,
		SUM(if(lqd.type = "reject",lqd.qty,0)) qty_reject,
		SUM(if(lqd.type = "repair",lqd.qty,0)) qty_repair, is_approve, shift');
        $this->db->from('majsf.lkh_qc lq');
        $this->db->join('majsf.lkh_qc_detail lqd', 'lqd.lkh_id = lq.lkh_id', 'left');
        $this->db->join('majsf.ms_file_wis mfw', 'mfw.part_number = lq.part_number', 'left');
        $this->db->join('majsf_auth.users u', 'lq.user_create = u.username', 'left');
        $this->db->group_by('lq.lkh_id');
        $this->db->group_start();
        $this->db->where('DATE_FORMAT(start_time,"%Y-%m-%d") = ', $this->post('periode'));
        $this->db->or_where('DATE_FORMAT(DATE_SUB(start_time , INTERVAL 1 DAY),"%Y-%m-%d") =', $this->post('periode'));
        $this->db->group_end();
        $this->db->where('u.username', $this->post('nik'));

        $res = $this->db->get();
        die(json_encode($res->result()));
    }

    public function detail_lkh_quality_post()
    {
        if ($this->post('lkh_id') == '') {
            die(json_encode([]));
        }
        $this->db->where('lkh_id', $this->post('lkh_id'));
        $res = $this->db->get('majsf.lkh_qc_detail');
        die(json_encode($res->result()));
    }
    public function customer_post()
    {
        $data = [];
        $this->M_table->set_params('db_majsf', 'ms_customer', 'customer_id');
        $this->M_table->select('customer_id id,customer_name name,customer_logo logo');
        $customer = $this->M_table->get_data('1', 'is_active');
        if (count($customer)) {
            $data = $customer;
        }
        $data = [
            ['id' => 'D101', 'name' => 'ADM PLANT 1', 'logo' => 'adm.png'],
            ['id' => 'D104', 'name' => 'ADM PLANT 4', 'logo' => 'adm.png'],
            ['id' => 'D105', 'name' => 'ADM PLANT 5', 'logo' => 'adm.png'],
        ];
        die(json_encode($data));
    }
    public function delivery_monitoring_post()
    {
        $params = [
            'RPT'      => 'CYCLE',
            'PLANCODE' => $this->post('customer'),
        ];
        $data = [];

        $response =  $this->M_sap->getFunction('Z_FC_GET_DN_CHART', $params, $this->post('set_integer'), false, false);

        if ($response['success']) {
            $data_sap2 = [];
            foreach ($response['data']['ZCHART3'] as $k => $dt_sap) {
                foreach ($dt_sap as $key => $value) {
                    if ($key != 'LFDAT') {
                        $data_sap2[$key][$dt_sap['LFDAT']] = $value;
                    }
                }
            }
            $index = 0;
            $data_final = [];
            foreach ($data_sap2 as $key => $value) {
                $value['TITLE'] = $key;
                $data_final[$index] = $value;
                $index++;
            }
            $data['data_sap'] = $data_final;
        }
        session_destroy();
        die(json_encode($data));
    }
    public function selection_post()
    {
        $params = [
            'RPT'      => $this->post('RPT'),
        ];
        $data = [];

        $response =  $this->M_sap->getFunction($this->post('function'), $params, $this->post('set_integer'), false, false);

        if ($response['success']) {
            $data = $response['data']['ZTBL_SELECTION'];
        }
        session_destroy();
        die(json_encode($data));
    }
    public function ps_list_maintenance_post()
    {
        $new        = $this->get_data_schedule('0');
        $progress   = $this->get_data_schedule('1');
        $close      = $this->get_data_schedule('2');

        $data['new']      = $new ? $new : [];
        $data['progress'] = $progress ? $progress : [];
        $data['close']    = $close ? $close : [];
        die(json_encode($data));
    }
    private function get_data_schedule($status = null)
    {
        $start = $this->post('start');
        $end = $this->post('end');
        if ($start == "" || $end == "") {
            return [];
        }
        $where = array(
            's.is_active'      => '1',
            's.request_status' => '1',
            's.job_status'     => $status,
            's.est_start_checking >='     => $start,
            's.est_start_checking <='     => $end,
        );
        if ($where != null) {
            foreach ($where as $key => $value) {

                if ($value == null) {
                    $this->db->where($key);
                } else {
                    $this->db->where($key, $value);
                }
            }
        }
        $this->db->select('s.schedule_id, s.kanban, s.time_checking, s.duration, s.est_start_checking, s.mp_requirement, mj.job_desc, m.nama_mesin, tj.bobot, tj.cycle');
        $this->db->join('majsf.trn_jobs tj', 'tj.kanban = s.kanban', 'left');
        $this->db->join('majsf.ms_jobs mj', 'mj.job_id = tj.job_id', 'left');
        $this->db->join('majsf.mesin m', 'm.id_mesin = tj.mesin_id', 'left');
        $this->db->where('s.request_status', '1');
        $res = $this->db->get('majsf.trn_schedule s');
        $this->sql = $this->db->last_query();
        $this->count = $res->num_rows();
        return ($this->count) ? $res->result() : false;
    }
    public function ps_power_meter_post()
    {
        $start = $this->post('start');
        $end = $this->post('end');
        if ($start == "" || $end == "") {
            die(json_encode([]));
        }
        $sql = "select *,sum(app_power_total) sum_app_power_total,sum(real_power_total) sum_real_power_total,sum(reactive_power_total) sum_reactive_power_total
        from (
           select * from majsf.power_meters pm 
           WHERE 
           time_stamp >= '{$start}'
           AND time_stamp <= '{$end}'
           GROUP BY gateway_name ,device_name,time_stamp 
       ) pm
       WHERE 
           time_stamp >= '{$start}'
           AND time_stamp <= '{$end}'
       GROUP BY gateway_name ,device_name ";
        $res = $this->db->query($sql);
        die(json_encode($res->result()));
    }
    public function maj_information_post()
    {
        $data = [];
        $data[0] = [
          "post_id" => "0",
          "post_title" => "Proses Input Kanban",
          "post_banner" => "http://".base_url()."/majsf_rest_api/assets/press_3.jpg",
          "post_image" => "http://".base_url()."/majsf_rest_api/assets/press_3.jpg",
          "post_image_thumb" => "http://".base_url()."/majsf_rest_api/assets/press_3.jpg",
          "post_content" => '<div class="detail__body itp_bodycontent_wrapper">
          <div class="detail__body-text itp_bodycontent">
            <strong>Aarhus</strong> -
            <p>
              <a href="https://www.detik.com/tag/mohammad-ahsan">Mohammad Ahsan</a>
              mempunyai kesan tersendiri saat menghadapi Taiwan di laga pamungkas Grup A
              <a href="https://www.detik.com/tag/piala-thomas-2020">Piala Thomas 2020</a
              >. Selain berpasangan dengan Daniel Marthin, aksinya turut diiringi
              dukungan dua suporter cilik.
            </p>
            <p>
              Dukungan suporter kecil itu pun cukup membekas di benaknya. Sampai-sampai
              ia spontan untuk memberikan jersey tandingnya kepada suporter tersebut.
            </p>
            <p>
              "Pas lagi di lapangan dengar saja tapi tidak mencari tahu ini siapa yang
              teriak. Memang lagi fokus di lapangan tapi setelah gantian kami nonton,
              kok suaranya enggak berhenti-berhenti, sampai berapa jam itu. Apalagi
              masih kecil," kata Ahsan dalam perbincangan dengan
              <strong>detikSport</strong>, Kamis (14/10/2021).
            </p>
            <!--s:parallaxindetail-->
            <div class="clearfix"></div>
            <p>
              "Memang sebenarnya tidak ada akses untuk bertemu tapi saat kami akan naik
              bus, mereka ada di dekat situ, jadi foto segala macam. Kami foto sebagai
              ucapan terima kasih buat mereka yang sudah luar biasa mendukung kami,"
              ujarnya.
            </p>
            <p>
              Ahsan mengungkapkan tak banyak waktu yang bisa dimanfaatkan saat bertemu
              dengan suporter tersebut. Sebab, pertemuannya dilakukan mendadak saat tim
              Indonesia akan pulang naik bus.
            </p>
            <p>
              "Ngobrol ya mungkin tinggal di mana, apa lagi liburan atau lagi khusus
              nonton di sini, bertanya soal itu saja sih karena mereka bersama orang
              tuanya juga. Kami juga tak sempat terlalu lama karena ada jadwal langsung
              mau pulang, jadi setelah foto, tanya sekadar, tinggal di mana, sekolah di
              mana," tuturnya.
            </p>
          
            <p>
              "Tadinya malah mau kasih (jersey) besok-besok tapi saat dengar mereka hari
              ini mau ke Swedia ya kita tidak tahu lagi mau ketemu kapan, jadi ya sudah
              spontan kasih, pas lagi ada saja."
            </p>
            <p>
              Menurut pemain ranking 2 dunia itu, dukungan suporter cilik itu cukup
              bermakna baginya dan tim dalam mengobati rasa rindu tanding di "rumah
              sendiri".
            </p>
            <p>
              Bagaimanapun, suporter Indonesia terkenal dengan sorakannya saat mendukung
              Merah Putih ketika bertanding. Tapi imbas pandemi COVID-19 sejumlah
              turnamen terpaksa dibatasi jumlah penontonnya, bahkan ada yang digelar
              tanpa kehadiran suporter.
            </p>
            <p>
              "Ya, pastinya senang ya, jadi tambah semangat, apalagi selama ini sudah
              berapa kali turnamen tak ada penonton, sepi. Tapi dengan adanya mereka
              mengobati rasa rindu kayak main di rumah sendiri, suasana suporter yang
              ramai. Apalagi yang mendukung orang Indonesia dan jauh-jauh dari Jerman ke
              Denmark," dia mengungkapkan.
            </p>
            <p>
              "Pastinya mereka luar biasa ya, dari pagi sampai pertandingan selesai, ya
              saya tak bisa bayangkan, tapi sangat luar biasa lah, masih kecil lagi, dan
              belum menemukan (sosok suporter) lagi yang seperti dia. Apalagi
              perjuangannya tidak dekat lintas negara tapi karena sangat mendukung tim
              Indonesia. Jiwanya sangat tinggi lah buat Indonesia."
            </p>
           
            <p>
              Ahsan lantas berharap banyak masyarakat yang mendukung perjuangan
              Indonesia sampai akhir. Tim Piala Thomas Indonesia saat ini masih menunggu
              lawan di perempatfinal.
            </p>
            <p>
              "Saya harapnya mungkin dia balik lagi, kita tidak tahu. Tapi tetap dukung
              dan doakan saja, mungkin nonton dari rumah atau bagaimana," dia
              mengharapkan.
            </p>
            <p>
              "Kami juga minta dukungan masyarakat Indonesia untuk mendoakan agar
              dilancarkan urusan, bisa menang, sehat-sehat semua dan tidak ada yang
              cedera," imbuhnya.
            </p>
            
         
          </div>
         </div>',
          "post_author" => "Mercy Raya - Sport",
          "post_date" => "2021-10-14",
          "is_banner" => "1",
      ];
        /* $data[0] = [
            "post_id" => "0",
            "post_title" => "Cerita Mohammad Ahsan Saat Bagi Jersey ke Suporter Cilik Piala Thomas",
            "post_banner" => "https://akcdn.detik.net.id/community/media/visual/2021/10/13/mohammad-ahsandaniel-marthin_169.jpeg?w=700&q=90",
            "post_image" => "https://akcdn.detik.net.id/community/media/visual/2021/10/13/mohammad-ahsandaniel-marthin_169.jpeg?w=700&q=90",
            "post_image_thumb" => "https://akcdn.detik.net.id/community/media/visual/2021/10/13/mohammad-ahsandaniel-marthin_169.jpeg?w=700&q=90",
            "post_content" => '<div class="detail__body itp_bodycontent_wrapper">
            <div class="detail__body-text itp_bodycontent">
              <strong>Aarhus</strong> -
              <p>
                <a href="https://www.detik.com/tag/mohammad-ahsan">Mohammad Ahsan</a>
                mempunyai kesan tersendiri saat menghadapi Taiwan di laga pamungkas Grup A
                <a href="https://www.detik.com/tag/piala-thomas-2020">Piala Thomas 2020</a
                >. Selain berpasangan dengan Daniel Marthin, aksinya turut diiringi
                dukungan dua suporter cilik.
              </p>
              <p>
                Dukungan suporter kecil itu pun cukup membekas di benaknya. Sampai-sampai
                ia spontan untuk memberikan jersey tandingnya kepada suporter tersebut.
              </p>
              <p>
                "Pas lagi di lapangan dengar saja tapi tidak mencari tahu ini siapa yang
                teriak. Memang lagi fokus di lapangan tapi setelah gantian kami nonton,
                kok suaranya enggak berhenti-berhenti, sampai berapa jam itu. Apalagi
                masih kecil," kata Ahsan dalam perbincangan dengan
                <strong>detikSport</strong>, Kamis (14/10/2021).
              </p>
              <!--s:parallaxindetail-->
              <div class="clearfix"></div>
              <p>
                "Memang sebenarnya tidak ada akses untuk bertemu tapi saat kami akan naik
                bus, mereka ada di dekat situ, jadi foto segala macam. Kami foto sebagai
                ucapan terima kasih buat mereka yang sudah luar biasa mendukung kami,"
                ujarnya.
              </p>
              <p>
                Ahsan mengungkapkan tak banyak waktu yang bisa dimanfaatkan saat bertemu
                dengan suporter tersebut. Sebab, pertemuannya dilakukan mendadak saat tim
                Indonesia akan pulang naik bus.
              </p>
              <p>
                "Ngobrol ya mungkin tinggal di mana, apa lagi liburan atau lagi khusus
                nonton di sini, bertanya soal itu saja sih karena mereka bersama orang
                tuanya juga. Kami juga tak sempat terlalu lama karena ada jadwal langsung
                mau pulang, jadi setelah foto, tanya sekadar, tinggal di mana, sekolah di
                mana," tuturnya.
              </p>
            
              <p>
                "Tadinya malah mau kasih (jersey) besok-besok tapi saat dengar mereka hari
                ini mau ke Swedia ya kita tidak tahu lagi mau ketemu kapan, jadi ya sudah
                spontan kasih, pas lagi ada saja."
              </p>
              <p>
                Menurut pemain ranking 2 dunia itu, dukungan suporter cilik itu cukup
                bermakna baginya dan tim dalam mengobati rasa rindu tanding di "rumah
                sendiri".
              </p>
              <p>
                Bagaimanapun, suporter Indonesia terkenal dengan sorakannya saat mendukung
                Merah Putih ketika bertanding. Tapi imbas pandemi COVID-19 sejumlah
                turnamen terpaksa dibatasi jumlah penontonnya, bahkan ada yang digelar
                tanpa kehadiran suporter.
              </p>
              <p>
                "Ya, pastinya senang ya, jadi tambah semangat, apalagi selama ini sudah
                berapa kali turnamen tak ada penonton, sepi. Tapi dengan adanya mereka
                mengobati rasa rindu kayak main di rumah sendiri, suasana suporter yang
                ramai. Apalagi yang mendukung orang Indonesia dan jauh-jauh dari Jerman ke
                Denmark," dia mengungkapkan.
              </p>
              <p>
                "Pastinya mereka luar biasa ya, dari pagi sampai pertandingan selesai, ya
                saya tak bisa bayangkan, tapi sangat luar biasa lah, masih kecil lagi, dan
                belum menemukan (sosok suporter) lagi yang seperti dia. Apalagi
                perjuangannya tidak dekat lintas negara tapi karena sangat mendukung tim
                Indonesia. Jiwanya sangat tinggi lah buat Indonesia."
              </p>
             
              <p>
                Ahsan lantas berharap banyak masyarakat yang mendukung perjuangan
                Indonesia sampai akhir. Tim Piala Thomas Indonesia saat ini masih menunggu
                lawan di perempatfinal.
              </p>
              <p>
                "Saya harapnya mungkin dia balik lagi, kita tidak tahu. Tapi tetap dukung
                dan doakan saja, mungkin nonton dari rumah atau bagaimana," dia
                mengharapkan.
              </p>
              <p>
                "Kami juga minta dukungan masyarakat Indonesia untuk mendoakan agar
                dilancarkan urusan, bisa menang, sehat-sehat semua dan tidak ada yang
                cedera," imbuhnya.
              </p>
              
           
            </div>
           </div>',
            "post_author" => "Mercy Raya - Sport",
            "post_date" => "2021-10-14",
            "is_banner" => "1",
        ];
        $data[1] = [
            "post_id" => "1",
            "post_title" => "Drawing Perempatfinal Piala Thomas: Indonesia Vs Malaysia",
            "post_banner" => "https://akcdn.detik.net.id/community/media/visual/2021/10/10/skuad-tim-thomas-2020-tim-thomas-2020_169.jpeg?w=700&q=90",
            "post_image" => "https://akcdn.detik.net.id/community/media/visual/2021/10/10/skuad-tim-thomas-2020-tim-thomas-2020_169.jpeg?w=700&q=90",
            "post_image_thumb" => "https://akcdn.detik.net.id/community/media/visual/2021/10/10/skuad-tim-thomas-2020-tim-thomas-2020_169.jpeg?w=700&q=90",
            "post_content" => '<div class="detail__body itp_bodycontent_wrapper">
            <div class="detail__body-text itp_bodycontent">
              <strong>Jakarta</strong> -
              <p>
                Tim Thomas Indonesia akan berhadapan dengan Malaysia di perempatfinal
                Piala Thomas 2020. Berikut hasil pengundian selengkapnya.
              </p>
              <p>
                Dari hasil pengundian Kamis (14/10) malam WIB, Indonesia yang lolos
                sebagai juara Grup A akan berhadapan dengan Malaysia selaku runner-up Grup
                D.
              </p>
              <p>
                Berikutnya, ada Denmark Vs India. Pemenang partai ini akan hadapi
                Indonesia atau Malaysia di semifinal.
              </p>
          
              <!--e:parallaxindetail-->
              <p>
                Selain itu ada pula partai Thailand Vs China di perempatfinal Piala Thomas
                2020 lainnya. Satu partai lain menghadapkan Korea Selatan Vs Jepang.
              </p>
              <table align="center" class="pic_artikel_sisip_table">
                <tbody>
                  <tr>
                    <td>
                      <div class="pic_artikel_sisip" align="center">
                        <div class="pic">
                          <img
                            src="https://akcdn.detik.net.id/community/media/visual/2021/10/14/piala-thomas.jpeg?w=1420"
                            alt="Piala Thomas"
                            title="Piala Thomas"
                            class="p_img_zoomin img-zoomin"
                          />Bagan fase gugur Piala Thomas 2020. Foto: via BracketHQ
                        </div>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
              <p></p>
          
            </div>
          </div>
          ',
            "post_author" => "Tim detikcom - Sport",
            "post_date" => "2021-10-14",
            "is_banner" => "1",
        ];
        $data[2] = [
            "post_id" => "2",
            "post_title" => "Waktunya Gregoria Mariska Pecah Telur Lawan Ratchanok Intanon    ",
            "post_banner" => "https://akcdn.detik.net.id/community/media/visual/2021/10/11/gregoria-mariska-piala-uber.jpeg?w=700&q=90",
            "post_image" => "https://akcdn.detik.net.id/community/media/visual/2021/10/11/gregoria-mariska-piala-uber.jpeg?w=700&q=90",
            "post_image_thumb" => "https://akcdn.detik.net.id/community/media/visual/2021/10/11/gregoria-mariska-piala-uber.jpeg?w=700&q=90",
            "post_content" => '<div class="detail__body-text itp_bodycontent">
            <strong>Jakarta</strong> - <p>
              <a href="https://www.detik.com/tag/gregoria-mariska-tunjung"
                >Gregoria Mariska Tunjung</a
              >
              berpeluang bertemu Ratchanok Intanon pada laga pembuka perempatfinal
              <a href="https://www.detik.com/tag/piala-uber">Piala Uber 2020. </a>Ini
              waktunya ia pecah telur.
            </p>
            <p>
              Babak 8 besar akan menyajikan pertandingan antara tim putri Indonesia dengan
              Thailand yang berlangsung di Ceres Arena, Aarhus, Kamis (14/10/2021).
            </p>
            <p>
              Indonesia dipastikan menurunkan Gregoria, Putri Kusuma Wardani, dan Ester
              Nurumi Tri Wardoyo. Mereka tak memiliki pilihan lain karena salah satu
              amunisinya, Nandini Putri Arumni, diparkir imbas cedera lutut medial kaki
              kanan.
            </p>
          
            <p>
              <a href="https://www.detik.com/tag/gregoria-mariska-tunjung">Gregoria</a>
              pun berpeluang diturunkan di partai pertama dan lawan yang mungkin dihadapi
              yaitu Ratchanok Intanon di babak knock out nanti.
            </p>
            <p>
              Apalagi sejauh ini Intanon masih belum tampil dalam tiga laga babak
              penyisihan Grup B melawan India, Spanyol, dan Skotlandia.
            </p>
            <p>
              Jika hal itu terjadi, maka laga tersebut menjadi momentum
              <a href="https://www.detik.com/tag/gregoria-mariska-tunjung"
                >Gregoria Mariska</a
              >
              pecah telur. Berkaca dari delapan pertemuan sebelumnya, pemain peringkat 21
              dunia itu kerap gagal menaklukkan Intanon.
            </p>
            <p>
              Bahkan dalam pertemuan terakhir mereka di Olimpiade Tokyo 2020. Gregoria
              kembali dihentikan Intanon usai bermain dua gim dengan skor 12-21, 19-21 di
              putaran pertama.
            </p>
            <p>
              Meskipun begitu, Kabid Binpres PBSI Rionny Mainaky percaya dengan kemampuan
              Gregoria. Selain karena kesiapan atletnya, Gregoria disebut dapat
              mengimbangi pemain peringkat 6 dunia tersebut.
            </p>
            <p>
              "Ratchanok diturunkan atau tidak, Gregoria Mariska siap menghadapi," kata
              Rionny dalam keterangan tertulisnya.
            </p>
            <p>
              "Ingat di Olimpiade Tokyo lalu, di gim kedua Gregoria bisa memberi
              perlawanan kepada Ratchanok," kata Rionny.
            </p>
          </div>
          
          ',
            "post_author" => "Mercy Raya - Sport",
            "post_date" => "2021-10-14",
            "is_banner" => "1",
        ];
        $data[3] = [
            "post_id" => "3",
            "post_title" => "Piala Uber: Putri Menang Cepat, Indonesia 2-0 Prancis",
            "post_banner" => "https://akcdn.detik.net.id/community/media/visual/2021/10/11/putri-kusuma-wardani-piala-uber_169.jpeg?w=700&q=90",
            "post_image" => "https://akcdn.detik.net.id/community/media/visual/2021/10/11/putri-kusuma-wardani-piala-uber_169.jpeg?w=700&q=90",
            "post_image_thumb" => "https://akcdn.detik.net.id/community/media/visual/2021/10/11/putri-kusuma-wardani-piala-uber_169.jpeg?w=700&q=90",
            "post_content" => '<div class="detail__body-text itp_bodycontent">
            <strong>Aarhus</strong> -
            <p>
              <a href="https://www.detik.com/tag/putri-kusuma-wardani"
                >Putri Kusuma Wardani </a
              >membawa Indonesia unggul 2-0 atas Prancis di
              <a href="https://www.detik.com/tag/piala-uber-2021">Piala Uber 2021</a>.
              Putri menang dua set langsung melawan Loonice Huet.
            </p>
            <p>
              Matchday kedua
              <a href="https://www.detik.com/tag/thomas-&amp;-uber-cup"
                >Thomas &amp; Uber Cup 2021 </a
              >Grup A antara<a href="https://www.detik.com/tag/indonesia-vs-prancis">
                Indonesia vs Prancis</a
              >
              menggelar nomor tunggal putri. Putri bersua Huet di di Ceres Arena, Aarhus,
              Senin (11/10/2021) siang WIB.
            </p>
            <p>
              Putri langsung tancap gas di awal pertandingan dan sempat unggul telak 7-0.
              Pebulutangkis rangking 126 dunia itu menutup interval pertama dengan
              keunggulan 11-6.
            </p>
          
            <p>
              Laju
              <a href="https://www.detik.com/tag/putri-kusuma-wardani"
                >Putri Kusuma Wardani </a
              >tak terbendung selepas interval. Smash-smash terukur pebulutangkis 19 tahun
              itu sulit dikembalikan Huet. Putri memenangkan gim pertama dengan skor 21-9.
            </p>
            <p>
              Wakil Indonesia itu tak mengendurkan serangannya dan unggul 8-2 di awal gim
              kedua. Putri menutup interval dengan keunggulan 11-3 atas pebulutangkis
              nomor 75 dunia itu.
            </p>
            <p>
              Gempuran serangan Putri tak kuasa diimbangi Huer selepas interval. Putri
              menuntaskan duel dengan skor 21-8.
            </p>
            <p>
              Putri menyusul keberhasilan
              <a href="https://www.detik.com/tag/gregoria-mariska"
                >Gregoria Mariska Tunjung</a
              >
              yang sebelumnya meraih kemenangan atas Maria Batomene. Atlet badminton
              peringkat 21 dunia itu menang 21-18, 21-13.
            </p>
            
            <p>
              Laga ketiga Indonesia vs Prancis memainkan nomor ganda putri. Pasangan
              Apriyani Rahayu/Putri Syaikah ditantang Margot Lambert/Anne Tran.
            </p>
            <p>
              <a href="https://www.detik.com/tag/piala-uber-2021"
                >Hasil Piala Uber 2021</a
              >
            </p>
            <p>
              <strong>Grup A</strong><br /><a
                href="https://www.detik.com/tag/indonesia-vs-prancis"
                >Indonesia vs Prancis</a
              >
            </p>
            <p>
              <a href="https://www.detik.com/tag/gregoria-mariska-tunjung"
                >Gregoria Mariska Tunjung</a
              >
              vs Maria Batomene: 21-18, 21-13.<br /><a
                href="https://www.detik.com/tag/putri-kusuma-wardani"
                >Putri Kusuma Wardani</a
              >
              vs Loonice Huet: 21-9, 21-8.
            </p>
            
          </div>
          ',
            "post_author" => "Bayu Baskoro - Sport",
            "post_date" => "2021-10-11",
            "is_banner" => '0',
        ]; */
        die(json_encode($data));
    }
}
