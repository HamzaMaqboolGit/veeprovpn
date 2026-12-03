<?php

namespace App\Models;

class BandwidthUsage extends VeeproModel
{
    protected $table = 'BandwidthUsage';

    protected function casts(): array { return ['downloadBytes' => 'integer', 'uploadBytes' => 'integer', 'periodStart' => 'datetime', 'periodEnd' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function records() { return $this->hasMany(UsageRecord::class, 'usageId', 'id'); }
}
