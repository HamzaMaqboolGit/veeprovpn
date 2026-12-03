<?php

namespace App\Models;

class AuditLog extends VeeproModel
{
    protected $table = 'AuditLog';
    protected function casts(): array { return ['metadata' => 'array', 'createdAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
