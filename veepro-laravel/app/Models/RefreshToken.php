<?php

namespace App\Models;

class RefreshToken extends VeeproModel
{
    protected $table = 'RefreshToken';
    protected function casts(): array { return ['expiresAt' => 'datetime', 'revokedAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
