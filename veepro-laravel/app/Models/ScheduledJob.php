<?php

namespace App\Models;

class ScheduledJob extends VeeproModel
{
    protected $table = 'ScheduledJob';
    protected function casts(): array { return ['payload' => 'array', 'nextRunAt' => 'datetime', 'lastRunAt' => 'datetime', 'enabled' => 'boolean']; }
}
