<?php

namespace App\Models;

class UsageQuota extends VeeproModel
{
    protected $table = 'UsageQuota';
    protected function casts(): array { return ['limitBytes' => 'integer', 'resetDay' => 'integer']; }
    public function package() { return $this->belongsTo(Package::class, 'packageId', 'id'); }
}
