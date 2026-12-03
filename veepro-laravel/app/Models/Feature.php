<?php

namespace App\Models;

class Feature extends VeeproModel
{
    protected $table = 'Feature';

    protected function casts(): array { return ['enabled' => 'boolean']; }

    public function packages() { return $this->belongsToMany(Package::class, 'PackageFeature', 'featureId', 'packageId'); }
}
