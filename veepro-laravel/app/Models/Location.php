<?php

namespace App\Models;

class Location extends VeeproModel
{
    protected $table = 'Location';

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
