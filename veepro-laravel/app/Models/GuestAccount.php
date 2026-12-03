<?php

namespace App\Models;

class GuestAccount extends VeeproModel
{
    protected $table = 'GuestAccount';

    protected function casts(): array { return ['bandwidthAllowanceBytes' => 'integer', 'bandwidthConsumedBytes' => 'integer', 'expiresAt' => 'datetime', 'createdAt' => 'datetime', 'lastActiveAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
    public function package() { return $this->belongsTo(Package::class, 'packageId', 'id'); }
}
