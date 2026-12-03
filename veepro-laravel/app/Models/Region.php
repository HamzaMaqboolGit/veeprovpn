<?php

namespace App\Models;

class Region extends VeeproModel
{
    protected $table = 'Region';

    public function country() { return $this->belongsTo(Country::class, 'countryId', 'id'); }
    public function locations() { return $this->hasMany(Location::class, 'regionId', 'id'); }
}
