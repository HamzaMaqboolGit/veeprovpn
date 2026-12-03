<?php

namespace App\Models;

class Invoice extends VeeproModel
{
    protected $table = 'Invoice';
    protected function casts(): array { return ['amount' => 'decimal:2', 'issuedAt' => 'datetime', 'paidAt' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class, 'userId', 'id'); }
}
