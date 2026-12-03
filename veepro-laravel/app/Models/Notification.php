<?php

namespace App\Models;

class Notification extends VeeproModel
{
    protected $table = 'Notification';
    protected function casts(): array { return ['scheduledAt' => 'datetime', 'expiresAt' => 'datetime', 'createdAt' => 'datetime', 'updatedAt' => 'datetime']; }
}
