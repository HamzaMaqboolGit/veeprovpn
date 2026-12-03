<?php

namespace App\Models;

class Session extends VeeproModel
{
    protected $table = 'Session';
    protected function casts(): array { return ['expiresAt' => 'datetime', 'revokedAt' => 'datetime', 'createdAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
