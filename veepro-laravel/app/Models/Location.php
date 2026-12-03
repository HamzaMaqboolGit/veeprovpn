<?php

namespace App\Models;

class Location extends VeeproModel
{
    protected $table = 'Location';

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public function country() { return $this->belongsTo(Country::class, 'countryId', 'id'); }
    public function region() { return $this->belongsTo(Region::class, 'regionId', 'id'); }
    public function proxyServers() { return $this->hasMany(ProxyServer::class, 'locationId', 'id'); }
    public function packages() { return $this->belongsToMany(Package::class, 'PackageLocation', 'locationId', 'packageId'); }
}
