<?php

namespace App\Models;

class Country extends VeeproModel
{
    protected $table = 'Country';

    protected function casts(): array { return ['enabled' => 'boolean']; }
}
