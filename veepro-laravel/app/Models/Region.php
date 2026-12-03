<?php

namespace App\Models;

class Region extends VeeproModel
{
    protected $table = 'Region';

    public function country() { return $this->belongsTo(Country::class, 'countryId', 'id'); }
}
