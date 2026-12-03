<?php

namespace App\Models;

class EmailVerificationToken extends VeeproModel
{
    protected $table = 'EmailVerificationToken';
    protected function casts(): array { return ['expiresAt' => 'datetime', 'usedAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
