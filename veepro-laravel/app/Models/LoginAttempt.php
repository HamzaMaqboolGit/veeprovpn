<?php

namespace App\Models;

class LoginAttempt extends VeeproModel
{
    protected $table = 'LoginAttempt';
    protected function casts(): array { return ['successful' => 'boolean', 'attemptedAt' => 'datetime', 'failedAt' => 'datetime']; }
}
