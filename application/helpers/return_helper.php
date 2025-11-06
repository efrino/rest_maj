<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function trim_value(&$value)
{
    if(is_array($value)){
        array_walk($value, 'trim_value');
    }else{
        $value = trim($value);
    }
}
