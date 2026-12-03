<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class VeeproModel extends Model
{
    protected $connection = 'mysql';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    public $timestamps = false;
}
