<?php

namespace App\Models;

class FeatureFlag extends VeeproModel
{
    protected $table = 'FeatureFlag';
    protected function casts(): array { return ['enabled' => 'boolean']; }
    public function feature() { return $this->belongsTo(Feature::class, 'featureId', 'id'); }
}
