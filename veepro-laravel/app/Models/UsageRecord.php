<?php

namespace App\Models;

class UsageRecord extends VeeproModel
{
    protected $table = 'UsageRecord';
    protected function casts(): array { return ['downloadBytes' => 'integer', 'uploadBytes' => 'integer', 'recordedAt' => 'datetime']; }
    public function usage() { return $this->belongsTo(BandwidthUsage::class, 'usageId', 'id'); }
    public function session() { return $this->belongsTo(ProxySession::class, 'sessionId', 'id'); }
}
