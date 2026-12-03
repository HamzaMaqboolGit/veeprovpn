<?php

namespace App\Models;

class BackgroundJob extends VeeproModel
{
    protected $table = 'BackgroundJob';
    protected function casts(): array { return ['payload' => 'array', 'runAt' => 'datetime', 'completedAt' => 'datetime', 'createdAt' => 'datetime']; }
}
