<?php

namespace App\Models;

class Country extends VeeproModel
{
    protected $table = 'Country';

    protected function casts(): array { return ['enabled' => 'boolean']; }
    public function regions() { return $this->hasMany(Region::class, 'countryId', 'id'); }
    public function locations() { return $this->hasMany(Location::class, 'countryId', 'id'); }
}
