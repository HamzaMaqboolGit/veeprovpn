<?php

namespace App\Models;

class AppearanceSetting extends VeeproModel
{
    protected $table = 'AppearanceSetting';
    protected function casts(): array { return ['tokens' => 'array', 'published' => 'boolean', 'updatedAt' => 'datetime']; }
}
