<?php

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class Excel_ftp
{
    private $ftp_server = '192.168.10.77';
    private $ftp_username = 'WEBAPP';
    private $ftp_password = 'ult1m4t3';
    private $server_file = '';
    private $local_file = '';
    private $row_start = 2;
    private $column = [];
    private $conn_id;
    private $default = false;
    public $min_stock = 0;
    public $max_stock = 0;

    public function config($data)
    {
        $this->ftp_server = $data->ftp_server ?? $this->ftp_server;
        $this->ftp_username = $data->ftp_username ?? $this->ftp_username;
        $this->ftp_password = $data->ftp_password ?? $this->ftp_password;
        $this->server_file = $data->server_file ?? $this->server_file;
        $this->local_file = $data->local_file ?? $this->local_file;
        $this->row_start = $data->row_start ??$this->row_start;
        $this->default = $data->default ??$this->default;
        $this->column = $data->column??[];
    }

    // public function read($kanban = [])
    // {
    //     if ($this->source() == false) return false;
    //     $reader  = new Xlsx();
    //     $spreadsheet  = $reader->load($this->local_file);

    //     $sheet_data   = $spreadsheet->setActiveSheetIndex(0)->toArray();
    //     $list = [];

    //     foreach ($sheet_data as $key => $val) {
    //         if ($key == 0) {
    //             $this->min_stock = $val[0];
    //             $this->max_stock = $val[1];
    //         } elseif ($key > $this->row_start) {
    //             $row = [];
    //             for ($i = 0; $i < count($this->column); $i++) {
    //                 $row[array_keys($this->column)[$i]] = trim($val[$this->column[array_keys($this->column)[$i]]]);
    //             }
    //             $row['ZTANGGAL'] = date('Y-m-d');
    //             $row['ZJAM'] = date('H:i:s');
    //             if ($row['ZSTRENGTH'] == "-??.0" || $row['ZSTRENGTH'] == "-") $row['ZSTRENGTH'] = 0;


    //             if (count($kanban) > 0) {
    //                 foreach ($kanban as $item) {
    //                     if ($item->part_number == trim($row['MATNR'])) {
    //                         $row['LABST'] += $item->qty;
    //                         $row['ZSTRENGTH'] = $row['LABST'] / $row['ZMAJPH'];
    //                         break;
    //                     }
    //                 }
    //             }

    //             $row['ZSTRENGTH'] = round($row['ZSTRENGTH'], 2);

    //             $list[] = (object)$row;
    //         }
    //     }

    //     return $list;
    //     // return (object)[
    //     //     'list' => $list,
    //     //     'min_stock' => $min_stock,
    //     //     'max_stock' => $max_stock
    //     // ];
    //     // unlink($this->local_file);
    // }

    public function source()
    {
        $conn_id = $this->login();
        if (empty(ftp_nlist($conn_id, $this->server_file))) return false;

        if (ftp_get($conn_id, $this->local_file, $this->server_file, FTP_BINARY)) {
            return true;
        } else {
            return false;
        }
    }

    private function login()
    {
        $conn_id = ftp_connect($this->ftp_server);
        $login = ftp_login($conn_id, $this->ftp_username, $this->ftp_password);
        if ($login) {
            $this->conn_id = $conn_id;
            return $conn_id;
        } else {
            return false;
        }
    }

    // public function position()
    // {
    //     $path = explode("/", $this->server_file);
    //     unset($path[count($path) - 1]);
    //     $path = implode("/", $path);
    //     $file_list = ftp_nlist($this->conn_id, $path);
    //     $current = $this->server_file;
    //     $current_pos = array_search($current, $file_list);
    //     $next = $this->filter_file($file_list, $current_pos == count($file_list) - 1 ? 0 : $current_pos + 1);

    //     return (object)[
    //         'current' => $this->generate_url($current),
    //         'next' => $this->generate_url($next),
    //     ];
    // }

    // private function filter_file($array, $i = 0)
    // {
    //     if (strpos($array[$i], '~$') !== false || strpos($array[$i], 'default')) {
    //         if ($i == count($array) - 1) {
    //             $i = 0;
    //         } else {
    //             ++$i;
    //         }
    //         return $this->filter_file($array, $i);
    //     } else {
    //         return $array[$i];
    //     }
    // }

    // private function generate_url($path)
    // {
    //     $type = ['irm-inhouse', 'irm-outhouse', 'wip-inhouse', 'wip-outhouse', 'ifp-inhouse', 'ifp-outhouse'];
    //     $i = 0;

    //     if (strpos($path, 'irm') !== false) {
    //         return str_replace('.xlsx', '', explode('irm', $path)[1]);
    //     }


    //     while (!strpos($path, $type[$i]) !== false) {
    //         $i++;
    //     }

    //     return str_replace('.xlsx', '', explode($type[$i], $path)[1]);
    // }
}
