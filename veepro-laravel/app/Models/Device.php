<?php

namespace App\Models;

class Device extends VeeproModel
{
    protected $table = 'Device';
    protected function casts(): array { return ['lastSeenAt' => 'datetime', 'createdAt' => 'datetime', 'updatedAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
