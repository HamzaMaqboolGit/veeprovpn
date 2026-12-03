<?php

namespace App\Models;

class Feedback extends VeeproModel
{
    protected $table = 'Feedback';
    protected function casts(): array { return ['reviewed' => 'boolean', 'resolved' => 'boolean', 'createdAt' => 'datetime', 'updatedAt' => 'datetime']; }
}
