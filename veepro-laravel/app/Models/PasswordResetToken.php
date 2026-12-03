<?php

namespace App\Models;

class PasswordResetToken extends VeeproModel
{
    protected $table = 'PasswordResetToken';
    protected function casts(): array { return ['expiresAt' => 'datetime', 'usedAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
