<?php

namespace App\Models;

class UserPreference extends VeeproModel
{
    protected $table = 'UserPreference';
    protected function casts(): array { return ['smartLocation' => 'boolean', 'notifications' => 'boolean', 'darkMode' => 'boolean']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
