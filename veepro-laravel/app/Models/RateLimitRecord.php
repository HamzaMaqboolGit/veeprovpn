<?php

namespace App\Models;

class RateLimitRecord extends VeeproModel
{
    protected $table = 'RateLimitRecord';
    protected function casts(): array { return ['resetAt' => 'datetime']; }
}
