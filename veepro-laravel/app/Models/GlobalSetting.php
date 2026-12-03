<?php

namespace App\Models;

class GlobalSetting extends VeeproModel
{
    protected $table = 'GlobalSetting';
    protected $primaryKey = 'key';
    protected $keyType = 'string';
}
